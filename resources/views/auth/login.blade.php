@extends('layouts.auth')

@section('title', 'Sign in')
@section('tagline', 'Sign in to your account')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="auth-fields" data-prevent-double-submit>
        @csrf

        <x-input-line name="email" type="email" label="Email" icon="envelope" autocomplete="username" required />
        <x-input-line name="password" type="password" label="Password" icon="lock" autocomplete="current-password"
            required />

        <div class="form-check checkbox-remember">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn btn-auth">
            <span class="btn-auth-icon" aria-hidden="true"><x-icon name="arrow-right" /></span>
            <span class="btn-auth-label">Sign in</span>
        </button>
    </form>

    <form method="POST" action="{{ route('demo.login') }}" data-prevent-double-submit>
        @csrf

        <button type="submit" class="btn btn-auth-secondary">Try demo account</button>
    </form>

    <p class="auth-switch">
        <a href="{{ route('register') }}">Create an account</a>
    </p>
@endsection
