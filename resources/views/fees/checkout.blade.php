@extends('layouts.app')

@section('title', 'Pay Fee Invoice')
@section('page-title', 'Secure fee payment')
@section('page-description', 'You will be redirected to PayHere to securely complete payment.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/fees/css/fees.css') }}">
@endpush

@section('content')
    <section class="module-form-card payment-checkout-card">
        <div class="module-form-heading"><span class="form-mark">LKR</span><div><h2>{{ $invoice->description }}</h2><p>Invoice #INV-{{ str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }} · {{ $invoice->term ?: 'University fees' }}</p></div></div>
        <div class="payment-amount"><span>Amount due</span><strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong></div>
        <div class="quiz-instructions">The university records a payment only after PayHere sends a verified server notification. Do not close this page until PayHere redirects you back.</div>
        <form action="{{ $checkoutUrl }}" method="POST" class="module-form-actions">
            <input type="hidden" name="merchant_id" value="{{ $merchantId }}">
            <input type="hidden" name="return_url" value="{{ route('fees.payments.return', $payment) }}">
            <input type="hidden" name="cancel_url" value="{{ route('fees.payments.cancel', $payment) }}">
            <input type="hidden" name="notify_url" value="{{ $notifyUrl }}">
            <input type="hidden" name="order_id" value="{{ $payment->order_id }}">
            <input type="hidden" name="items" value="{{ $invoice->description }}">
            <input type="hidden" name="currency" value="{{ $payment->currency }}">
            <input type="hidden" name="amount" value="{{ number_format((float) $payment->amount, 2, '.', '') }}">
            <input type="hidden" name="first_name" value="{{ $customer['first_name'] }}">
            <input type="hidden" name="last_name" value="{{ $customer['last_name'] }}">
            <input type="hidden" name="email" value="{{ $customer['email'] }}">
            <input type="hidden" name="phone" value="{{ $customer['phone'] }}">
            <input type="hidden" name="address" value="{{ $customer['address'] }}">
            <input type="hidden" name="city" value="{{ $customer['city'] }}">
            <input type="hidden" name="country" value="{{ $customer['country'] }}">
            <input type="hidden" name="hash" value="{{ $hash }}">
            <a href="{{ route('fees.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">Continue to PayHere</button>
        </form>
    </section>
@endsection
