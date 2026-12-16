<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    /**
     * Log in as the demo account created by DemoSeeder.
     * Nobody can create a demo account from the register form, because is_demo is not fillable.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $demoUser = User::query()
            ->where('is_demo', true)
            ->orderBy('id')
            ->first();

        if ($demoUser === null) {
            return redirect()
                ->route('login')
                ->with('error', 'The demo account is not available right now.');
        }

        Auth::login($demoUser);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
