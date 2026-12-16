@extends('layouts.auth')

@section('title', 'Create account')
@section('tagline', 'Create your account')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="auth-fields" data-prevent-double-submit>
        @csrf

        <x-input-line name="name" label="Name" icon="user" autocomplete="name" required />
        <x-input-line name="email" type="email" label="Email" icon="envelope" autocomplete="email" required />
        <x-input-line name="password" type="password" label="Password" icon="lock" autocomplete="new-password"
            required />
        <x-input-line name="password_confirmation" type="password" label="Confirm password" icon="lock"
            autocomplete="new-password" required />

        <button type="submit" class="btn btn-auth">
            <span class="btn-auth-icon" aria-hidden="true"><x-icon name="arrow-right" /></span>
            <span class="btn-auth-label">Create account</span>
        </button>
    </form>

    <p class="auth-switch">
        Already have an account? <a href="{{ route('login') }}">Sign in</a>
    </p>
@endsection
