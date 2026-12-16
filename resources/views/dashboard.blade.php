@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <main class="container py-5">
        <h1>Dashboard coming soon</h1>
        <p class="text-body-secondary">Signed in as {{ auth()->user()->name }}.</p>

        <form method="POST" action="{{ route('logout') }}" data-prevent-double-submit>
            @csrf

            <button type="submit" class="btn btn-outline-primary">Logout</button>
        </form>
    </main>
@endsection
