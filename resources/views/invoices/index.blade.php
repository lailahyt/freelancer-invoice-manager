@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
    <x-card>
        <x-empty-state title="No invoices yet" message="Invoices you create will appear here." />
    </x-card>
@endsection
