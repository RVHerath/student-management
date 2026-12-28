<?php

namespace App\Http\Controllers;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class FeeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $canManage = $user->hasPermission('finance.manage');

        if (! $canManage) {
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
        }

        $invoices = FeeInvoice::with(['student.user', 'payments' => fn ($query) => $query->latest()])
            ->when(! $canManage, fn ($query) => $query->where('student_id', $user->student->id))
            ->latest()
            ->paginate(12);

        return view('fees.index', [
            'invoices' => $invoices,
            'canManage' => $canManage,
            'students' => $canManage
                ? Student::with('user')->where('status', 'active')->orderBy('reg_no')->get()
                : collect(),
            'currency' => config('services.bank_transfer.currency', 'LKR'),
        ]);
    }

    public function storeInvoice(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('status', 'active')],
            'description' => ['required', 'string', 'max:255'],
            'term' => ['nullable', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'due_date' => ['nullable', 'date'],
        ]);

        FeeInvoice::create([
            ...$validated,
            'created_by' => auth()->id(),
            'currency' => config('services.bank_transfer.currency', 'LKR'),
        ]);

        return redirect()->route('fees.index')->with('success', 'Student fee invoice created.');
    }

    public function checkout(FeeInvoice $feeInvoice)
    {
        abort_unless(auth()->user()->student?->id === $feeInvoice->student_id, 403);

        $payment = DB::transaction(function () use ($feeInvoice) {
            $invoice = FeeInvoice::lockForUpdate()->findOrFail($feeInvoice->id);
            $paidAmount = $invoice->payments()->where('status', 'paid')->sum('amount');
            $balance = round((float) $invoice->amount - (float) $paidAmount, 2);
            abort_if($balance <= 0, 422, 'This invoice has already been paid.');

            $pending = $invoice->payments()
                ->where('provider', 'bank_transfer')
                ->where('status', 'pending')
                ->latest()
                ->first();

            if ($pending) {
                return $pending;
            }

            return $invoice->payments()->create([
                'order_id' => 'SH'.$invoice->id.Str::upper(Str::random(12)),
                'amount' => $balance,
                'currency' => $invoice->currency,
                'provider' => 'bank_transfer',
                'method' => 'Bank transfer',
                'status' => 'pending',
            ]);
        });

        return view('fees.bank-transfer', [
            'payment' => $payment,
            'invoice' => $feeInvoice,
            'bankDetails' => config('services.bank_transfer'),
        ]);
    }

    public function uploadReceipt(Request $request, FeePayment $payment)
    {
        $this->authorizePayment($payment);
        abort_unless($payment->provider === 'bank_transfer', 404);

        $validated = $request->validate([
            'receipt' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bank_reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $payment, $validated) {
            $lockedPayment = FeePayment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($lockedPayment->provider === 'bank_transfer', 404);
            abort_unless($lockedPayment->status === 'pending', 422, 'This payment is no longer pending.');
            abort_if($lockedPayment->receipt_path, 422, 'A receipt has already been submitted for this payment.');

            $receiptPath = $request->file('receipt')->store('fee-receipts', 'local');
            if ($receiptPath === false) {
                throw new RuntimeException('The payment receipt could not be saved.');
            }

            $lockedPayment->update([
                'receipt_path' => $receiptPath,
                'bank_reference' => $validated['bank_reference'] ?? null,
            ]);
        });

        return redirect()
            ->route('fees.payments.show', $payment)
            ->with('success', 'Your bank transfer receipt has been submitted for review.');
    }

    public function reviewReceipt(Request $request, FeePayment $payment)
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_note' => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($payment, $validated, $request) {
            $invoice = FeeInvoice::query()->lockForUpdate()->findOrFail($payment->fee_invoice_id);
            $lockedPayment = FeePayment::query()->lockForUpdate()->findOrFail($payment->id);

            abort_unless(
                $lockedPayment->provider === 'bank_transfer'
                    && $lockedPayment->status === 'pending'
                    && $lockedPayment->receipt_path,
                422,
                'This receipt is not awaiting review.'
            );

            $approved = $validated['decision'] === 'approve';
            if ($approved) {
                $paidAmount = $invoice->payments()->where('status', 'paid')->sum('amount');
                $balance = round((float) $invoice->amount - (float) $paidAmount, 2);
                abort_if(
                    $balance <= 0 || (float) $lockedPayment->amount > $balance,
                    422,
                    'The invoice balance has changed; this receipt cannot be approved.'
                );
            }

            $lockedPayment->update([
                'status' => $approved ? 'paid' : 'failed',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'] ?? null,
                'paid_at' => $approved ? now() : null,
            ]);
        });

        return redirect()->route('fees.index')->with(
            'success',
            $validated['decision'] === 'approve'
                ? 'Bank transfer receipt approved.'
                : 'Bank transfer receipt rejected.'
        );
    }

    public function showPayment(FeePayment $payment)
    {
        $this->authorizePayment($payment);

        return view('fees.payment-status', compact('payment'));
    }

    public function downloadReceipt(FeePayment $payment)
    {
        $user = auth()->user();
        abort_unless(
            $user->hasPermission('finance.manage')
                || $user->student?->id === $payment->invoice->student_id,
            403
        );

        abort_unless(
            $payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path),
            404
        );

        return Storage::disk('local')->download($payment->receipt_path);
    }

    private function authorizePayment(FeePayment $payment): void
    {
        abort_unless(auth()->user()->student?->id === $payment->invoice->student_id, 403);
    }
}
