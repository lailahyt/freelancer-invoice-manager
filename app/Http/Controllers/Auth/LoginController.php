<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
     * The laravel/ui trait provides the login form, "remember me", the logout action
     * and login throttling (5 failed attempts per minute for each email and IP address).
     * Its own login() is renamed so we can type-hint our FormRequest on login().
     */
    use AuthenticatesUsers {
        login as private loginThroughTrait;
    }

    /**
     * Where to redirect users after login.
     */
    protected string $redirectTo = '/dashboard';

    /**
     * Handle a login request. Input is validated by LoginRequest.
     */
    public function login(LoginRequest $request)
    {
        return $this->loginThroughTrait($request);
    }

    /**
     * Validation already happened in LoginRequest, so the trait's own check is skipped.
     */
    protected function validateLogin(Request $request): void
    {
        //
    }
}
