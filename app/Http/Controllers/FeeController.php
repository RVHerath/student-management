<?php

namespace App\Http\Controllers;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FeeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $canManage = $user->hasPermission('finance.manage');

        if (! $canManage) {
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
        }

        $invoices = FeeInvoice::with(['student.user', 'payments' => fn ($query) => $query->latest()])
            ->when(! $canManage, fn ($query) => $query->where('student_id', $user->student->id))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('description', 'like', $like)
                        ->orWhere('term', 'like', $like)
                        ->orWhere('id', 'like', $like)
                        ->orWhereHas('student', function ($studentQuery) use ($like) {
                            $studentQuery->where('reg_no', 'like', $like)
                                ->orWhere('name', 'like', $like)
                                ->orWhereHas('user', fn ($userQuery) => $userQuery
                                    ->where('name', 'like', $like)
                                    ->orWhere('email', 'like', $like));
                        })
                        ->orWhereHas('payments', fn ($paymentQuery) => $paymentQuery
                            ->where('order_id', 'like', $like)
                            ->orWhere('status', 'like', $like));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('fees.index', [
            'invoices' => $invoices,
            'canManage' => $canManage,
            'search' => $search,
            'students' => $canManage
                ? Student::with('user')->where('status', 'active')->orderBy('reg_no')->get()
                : collect(),
            'currency' => config('services.payhere.currency', 'LKR'),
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
            'currency' => config('services.payhere.currency', 'LKR'),
        ]);

        return redirect()->route('fees.index')->with('success', 'Student fee invoice created.');
    }

    public function checkout(FeeInvoice $feeInvoice)
    {
        abort_unless(auth()->user()->student?->id === $feeInvoice->student_id, 403);
        abort_if(
            empty(config('services.payhere.merchant_id')) || empty(config('services.payhere.merchant_secret')),
            503,
            'PayHere is not configured. Add the merchant ID and secret to the server environment first.'
        );

        $payment = DB::transaction(function () use ($feeInvoice) {
            $invoice = FeeInvoice::lockForUpdate()->findOrFail($feeInvoice->id);
            $paidAmount = $invoice->payments()->where('status', 'paid')->sum('amount');
            $balance = round((float) $invoice->amount - (float) $paidAmount, 2);
            abort_if($balance <= 0, 422, 'This invoice has already been paid.');

            $pending = $invoice->payments()
                ->where('status', 'pending')
                ->where('created_at', '>=', now()->subHours(2))
                ->latest()
                ->first();

            if ($pending) {
                return $pending;
            }

            return $invoice->payments()->create([
                'order_id' => 'SH'.$invoice->id.Str::upper(Str::random(12)),
                'amount' => $balance,
                'currency' => $invoice->currency,
                'provider' => 'payhere',
                'status' => 'pending',
            ]);
        });

        $student = $feeInvoice->student()->with('user')->firstOrFail();
        $nameParts = preg_split('/\s+/', trim($student->user?->name ?? $student->name), 2) ?: [];
        $customer = [
            'first_name' => $nameParts[0] ?? 'Student',
            'last_name' => $nameParts[1] ?? '-',
            'email' => $student->user?->email ?? $student->email,
            'phone' => $student->phone,
            'address' => $student->Address,
            'city' => config('services.payhere.city', 'Colombo'),
            'country' => config('services.payhere.country', 'Sri Lanka'),
        ];

        foreach (['email', 'phone', 'address'] as $requiredField) {
            if (blank($customer[$requiredField])) {
                return redirect()->route('fees.index')->withErrors([
                    'customer' => 'Update the student profile with an email, phone number, and address before payment.',
                ]);
            }
        }

        $amount = number_format((float) $payment->amount, 2, '.', '');
        $currency = $payment->currency;
        $merchantId = (string) config('services.payhere.merchant_id');
        $merchantSecret = (string) config('services.payhere.merchant_secret');
        $hashedSecret = strtoupper(md5($merchantSecret));
        $hash = strtoupper(md5($merchantId.$payment->order_id.$amount.$currency.$hashedSecret));

        return view('fees.checkout', [
            'payment' => $payment,
            'invoice' => $feeInvoice,
            'customer' => $customer,
            'hash' => $hash,
            'merchantId' => $merchantId,
            'checkoutUrl' => config('services.payhere.mode') === 'live'
                ? 'https://www.payhere.lk/pay/checkout'
                : 'https://sandbox.payhere.lk/pay/checkout',
            'notifyUrl' => config('services.payhere.notify_url') ?: route('payments.payhere.notify'),
        ]);
    }

    public function returnFromGateway(FeePayment $payment)
    {
        $this->authorizePayment($payment);

        return view('fees.payment-status', compact('payment'));
    }

    public function cancelFromGateway(FeePayment $payment)
    {
        $this->authorizePayment($payment);

        return view('fees.payment-status', compact('payment'));
    }

    public function notifyPayHere(Request $request)
    {
        $validated = $request->validate([
            'merchant_id' => ['required', 'string'],
            'order_id' => ['required', 'string', 'max:40'],
            'payment_id' => ['required', 'string', 'max:255'],
            'payhere_amount' => ['required', 'numeric'],
            'payhere_currency' => ['required', 'string', 'size:3'],
            'status_code' => ['required', 'integer'],
            'md5sig' => ['required', 'string', 'size:32'],
            'method' => ['nullable', 'string', 'max:30'],
        ]);

        $merchantId = (string) config('services.payhere.merchant_id');
        $merchantSecret = (string) config('services.payhere.merchant_secret');
        if ($merchantId === '' || $merchantSecret === '' || ! hash_equals($merchantId, $validated['merchant_id'])) {
            Log::warning('PayHere callback rejected: merchant configuration mismatch.', [
                'order_id' => $validated['order_id'],
            ]);
            abort(400, 'Invalid payment notification.');
        }

        $hashedSecret = strtoupper(md5($merchantSecret));
        $expectedSignature = strtoupper(md5(
            $validated['merchant_id']
            .$validated['order_id']
            .number_format((float) $validated['payhere_amount'], 2, '.', '')
            .$validated['payhere_currency']
            .$validated['status_code']
            .$hashedSecret
        ));

        if (! hash_equals($expectedSignature, strtoupper($validated['md5sig']))) {
            Log::warning('PayHere callback rejected: signature verification failed.', [
                'order_id' => $validated['order_id'],
            ]);
            abort(400, 'Invalid payment notification signature.');
        }

        $payment = FeePayment::where('order_id', $validated['order_id'])->firstOrFail();
        if (
            $payment->currency !== $validated['payhere_currency']
            || number_format((float) $payment->amount, 2, '.', '')
                !== number_format((float) $validated['payhere_amount'], 2, '.', '')
        ) {
            Log::warning('PayHere callback rejected: payment amount or currency mismatch.', [
                'order_id' => $validated['order_id'],
            ]);
            abort(400, 'Payment notification does not match the invoice.');
        }

        DB::transaction(function () use ($payment, $validated) {
            $payment = FeePayment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'paid' && $validated['status_code'] !== -3) {
                return;
            }

            $status = match ((int) $validated['status_code']) {
                2 => 'paid',
                0 => 'pending',
                -1 => 'cancelled',
                -2 => 'failed',
                -3 => 'charged_back',
                default => 'failed',
            };

            $payment->update([
                'provider_payment_id' => $validated['payment_id'],
                'status' => $status,
                'method' => $validated['method'] ?? null,
                'paid_at' => $status === 'paid' ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);
        });

        return response('OK', 200);
    }

    private function authorizePayment(FeePayment $payment): void
    {
        abort_unless(auth()->user()->student?->id === $payment->invoice->student_id, 403);
    }
}
