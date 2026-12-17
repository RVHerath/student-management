@extends('layouts.app')

@section('title', 'Fees & Payments')
@section('page-title', $canManage ? 'Fees & payments' : 'My fees & payments')
@section('page-description', $canManage ? 'Create student fee invoices and review payment histories.' : 'Review your fee balances and pay outstanding invoices securely.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/fees/css/fees.css') }}">
@endpush

@section('content')
    @if($canManage)
        <section class="module-form-card fee-create-card">
            <div class="module-form-heading"><span class="form-mark">08</span><div><h2>Create a fee invoice</h2><p>Invoices are charged in {{ $currency }} and can be paid online through PayHere.</p></div></div>
            <form action="{{ route('fees.store') }}" method="POST">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3"><label class="form-label" for="student_id">Student</label><select class="form-select" name="student_id" id="student_id" required><option value="">Select a student</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->reg_no }} · {{ $student->user->name ?? $student->name }}</option>@endforeach</select></div>
                    <div class="col-lg-3"><label class="form-label" for="description">Fee description</label><input class="form-control" name="description" id="description" value="{{ old('description') }}" maxlength="255" required></div>
                    <div class="col-lg-2"><label class="form-label" for="term">Academic term</label><input class="form-control" name="term" id="term" value="{{ old('term') }}" maxlength="30" placeholder="2026/2027 S1"></div>
                    <div class="col-lg-2"><label class="form-label" for="amount">Amount ({{ $currency }})</label><input class="form-control" type="number" name="amount" id="amount" value="{{ old('amount') }}" min="0.01" step="0.01" required></div>
                    <div class="col-lg-2"><label class="form-label" for="due_date">Due date</label><input class="form-control" type="date" name="due_date" id="due_date" value="{{ old('due_date') }}"></div>
                </div>
                <div class="module-form-actions"><button class="btn btn-primary px-4" type="submit">Create invoice</button></div>
            </form>
        </section>
    @endif

    <section class="student-section module-panel mt-4">
        <div class="section-header">
            <div><h2>{{ $canManage ? 'Student fee register' : 'Your invoices' }}</h2><p>Outstanding balances update only after a verified PayHere payment callback.</p></div>
            <form action="{{ route('fees.index') }}" method="GET" class="module-search">
                <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search invoice, student, or payment">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                @if($search)<a class="btn btn-outline-secondary" href="{{ route('fees.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr>@if($canManage)<th>Student</th>@endif<th>Invoice</th><th>Term</th><th>Due date</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Payment history</th>@if(!$canManage)<th class="text-end">Action</th>@endif</tr></thead>
                <tbody>
                @forelse($invoices as $invoice)
                    @php($paid = (float) $invoice->payments->where('status', 'paid')->sum('amount'))
                    @php($balance = max(0, (float) $invoice->amount - $paid))
                    <tr>
                        @if($canManage)
                            <td>
                                <span class="person-cell">
                                    <x-profile-avatar :user="$invoice->student->user" :name="$invoice->student->user->name ?? $invoice->student->name" size="sm" />
                                    <span>
                                        <strong>{{ $invoice->student->user->name ?? $invoice->student->name }}</strong>
                                        <small class="d-block text-muted">{{ $invoice->student->reg_no }}</small>
                                    </span>
                                </span>
                            </td>
                        @endif
                        <td><strong>{{ $invoice->description }}</strong><span class="d-block text-muted small">#INV-{{ str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }}</span></td>
                        <td>{{ $invoice->term ?: '—' }}</td>
                        <td>{{ $invoice->due_date?->format('M d, Y') ?? '—' }}</td>
                        <td>{{ $invoice->currency }} {{ number_format((float) $invoice->amount, 2) }}</td>
                        <td>{{ $invoice->currency }} {{ number_format($paid, 2) }}</td>
                        <td><strong class="{{ $balance > 0 ? 'text-warning' : 'text-success' }}">{{ $invoice->currency }} {{ number_format($balance, 2) }}</strong></td>
                        <td>
                            <details class="payment-history">
                                <summary>{{ $invoice->payments->count() }} payment(s)</summary>
                                @forelse($invoice->payments as $payment)
                                    <div class="payment-history-row"><span>{{ $payment->order_id }} · {{ $payment->created_at->format('M d, Y') }}</span><strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong><span class="status-pill {{ $payment->status === 'paid' ? 'is-active' : 'is-inactive' }}">{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</span></div>
                                @empty<p class="text-muted small mb-0 mt-2">No payment attempts.</p>@endforelse
                            </details>
                        </td>
                        @if(!$canManage)
                            <td class="text-end">@if($balance > 0)<form action="{{ route('fees.checkout', $invoice) }}" method="POST">@csrf<button class="btn btn-sm btn-primary" type="submit">Pay with PayHere</button></form>@else<span class="status-pill is-active">Paid</span>@endif</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManage ? 8 : 8 }}"><div class="module-empty"><strong>No fee invoices</strong><span>Invoices issued to your account will appear here.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $invoices->links() }}</div>
    </section>
@endsection
