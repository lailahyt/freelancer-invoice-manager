@extends('layouts.app')

@section('title', 'Clients')

@section('content')
    <x-card>
        <x-empty-state title="No clients yet" message="Clients you add will appear here." />
    </x-card>
@endsection
