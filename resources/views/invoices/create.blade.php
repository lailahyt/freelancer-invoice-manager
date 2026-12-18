@extends('layouts.app')

@section('title', 'New invoice')

@section('content')
    @include('invoices._form', [
        'action' => route('invoices.store'),
        'method' => 'POST',
        'cancelUrl' => route('invoices.index'),
    ])
@endsection
