@extends('layouts.app')

@section('title', 'Payment Status')
@section('page-title', 'Payment status')
@section('page-description', 'Payment status is confirmed by a secure PayHere server notification.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/fees/css/fees.css') }}">
@endpush

@section('content')
    <section class="module-form-card payment-checkout-card">
        <div class="module-form-heading"><span class="form-mark"><x-ui-icon :name="$payment->status === 'paid' ? 'check' : 'document'" /></span><div><h2>{{ $payment->invoice->description }}</h2><p>Payment order {{ $payment->order_id }}</p></div></div>
        <div class="payment-amount"><span>Status</span><strong class="{{ $payment->status === 'paid' ? 'text-success' : 'text-warning' }}">{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</strong></div>
        <p class="form-hint mt-3">{{ $payment->status === 'pending' ? 'The gateway is still processing the payment. Refresh this page or check your fee history shortly.' : 'Your fee balance is calculated from verified payment notifications.' }}</p>
        <div class="module-form-actions"><a href="{{ route('fees.index') }}" class="btn btn-primary px-4">Return to fee register</a></div>
    </section>
@endsection
