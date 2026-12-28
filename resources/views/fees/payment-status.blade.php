@extends('layouts.app')

@section('title', 'Payment Status')
@section('page-title', 'Payment status')
@section('page-description', 'Bank transfer receipts are checked by finance staff before payments are confirmed.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/fees/css/fees.css') }}">
@endpush

@section('content')
    <section class="module-form-card payment-checkout-card">
        <div class="module-form-heading"><span class="form-mark"><x-ui-icon :name="$payment->status === 'paid' ? 'check' : 'document'" /></span><div><h2>{{ $payment->invoice->description }}</h2><p>Payment order {{ $payment->order_id }}</p></div></div>
        <div class="payment-amount"><span>Status</span><strong class="{{ $payment->status === 'paid' ? 'text-success' : 'text-warning' }}">
            {{ $payment->status === 'failed' && $payment->reviewed_at ? 'Rejected' : ucfirst(str_replace('_', ' ', $payment->status)) }}
        </strong></div>
        <p class="form-hint mt-3">
            @if($payment->status === 'pending' && $payment->receipt_path)
                Your receipt is awaiting finance review.
            @elseif($payment->status === 'pending')
                Upload your bank receipt to submit this payment for review.
            @elseif($payment->status === 'failed')
                The receipt was rejected. {{ $payment->review_note }}
            @else
                The bank transfer has been verified and applied to your fee balance.
            @endif
        </p>
        @if($payment->receipt_path)
            <a href="{{ route('fees.payments.receipt', $payment) }}">Download submitted receipt</a>
        @endif
        <div class="module-form-actions"><a href="{{ route('fees.index') }}" class="btn btn-primary px-4">Return to fee register</a></div>
    </section>
@endsection
