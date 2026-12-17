@extends('layouts.app')

@section('title', 'Add client')

@section('content')
    <x-card title="Client details">
        @include('clients._form', [
            'client' => $client,
            'action' => route('clients.store'),
            'method' => 'POST',
        ])
    </x-card>
@endsection
