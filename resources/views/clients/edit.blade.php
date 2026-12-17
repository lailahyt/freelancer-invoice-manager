@extends('layouts.app')

@section('title', 'Edit client')

@section('content')
    <x-card title="Client details">
        @include('clients._form', [
            'client' => $client,
            'action' => route('clients.update', $client),
            'method' => 'PUT',
        ])
    </x-card>
@endsection
