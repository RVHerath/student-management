@extends('layouts.app')

@section('title', 'Bank Transfer Payment')
@section('page-title', 'Pay by bank transfer')
@section('page-description', 'Transfer the due amount to the university account and upload your receipt for verification.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/fees/css/fees.css') }}">
@endpush

@section('content')
    <section class="module-form-card payment-checkout-card">
        <div class="module-form-heading"><span class="form-mark">BANK</span><div><h2>{{ $invoice->description }}</h2><p>Invoice #INV-{{ str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }} · {{ $invoice->term ?: 'University fees' }}</p></div></div>
        <div class="payment-amount"><span>Amount to transfer</span><strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong></div>

        @if(blank($bankDetails['bank_name']) || blank($bankDetails['account_number']))
            <div class="alert alert-warning">The university bank account details have not been configured. Contact the finance office before making a transfer.</div>
        @endif

        <dl class="row">
            <dt class="col-sm-4">Bank</dt><dd class="col-sm-8">{{ $bankDetails['bank_name'] ?: 'Not configured' }}</dd>
            <dt class="col-sm-4">Account name</dt><dd class="col-sm-8">{{ $bankDetails['account_name'] ?: 'Not configured' }}</dd>
            <dt class="col-sm-4">Account number</dt><dd class="col-sm-8">{{ $bankDetails['account_number'] ?: 'Not configured' }}</dd>
            <dt class="col-sm-4">Branch</dt><dd class="col-sm-8">{{ $bankDetails['branch'] ?: 'Not configured' }}</dd>
        </dl>

        @if($payment->receipt_path)
            <div class="alert alert-info">Your receipt has been received and is awaiting finance review.</div>
            <p>Bank reference: {{ $payment->bank_reference ?: 'Not provided' }}</p>
            <a href="{{ route('fees.payments.receipt', $payment) }}">Download your submitted receipt</a>
        @else
            <p class="quiz-instructions">After completing the bank transfer, upload the bank receipt. Your invoice is marked paid only after finance staff approve it. Accepted formats: PDF, JPG, or PNG (up to 5 MB).</p>
            <form action="{{ route('fees.payments.receipt.store', $payment) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="bank_reference">Bank transaction reference (optional)</label>
                    <input class="form-control" id="bank_reference" name="bank_reference" value="{{ old('bank_reference') }}" maxlength="100">
                    @error('bank_reference')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="receipt">Payment receipt</label>
                    <input class="form-control" id="receipt" name="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                    @error('receipt')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="module-form-actions">
                    <a href="{{ route('fees.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button class="btn btn-primary px-4" type="submit">Submit receipt for review</button>
                </div>
            </form>
        @endif
    </section>
@endsection
