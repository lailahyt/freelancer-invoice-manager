<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Temporary placeholder. The real dashboard is built in a later stage.
     */
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
