@extends('layouts.app')

@section('title', 'Edit ' . $invoice->number)

@section('content')
    @include('invoices._form', [
        'action' => route('invoices.update', $invoice),
        'method' => 'PUT',
        'cancelUrl' => route('invoices.show', $invoice),
    ])
@endsection
