<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBusinessSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BusinessSettingsController extends Controller
{
    /**
     * Show the business profile form of the logged-in user.
     */
    public function edit(Request $request): View
    {
        return view('settings.edit', ['user' => $request->user()]);
    }

    /**
     * Save the business profile of the logged-in user.
     * No user id comes from the request, so nobody can change another user's profile.
     */
    public function update(UpdateBusinessSettingsRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldLogoPath = $user->logo_path;

        if ($request->hasFile('logo')) {
            // store() picks a random file name and the extension from the real file type.
            $newLogoPath = $request->file('logo')->store('logos', 'public');

            if ($newLogoPath === false) {
                return back()
                    ->withInput()
                    ->with('error', 'The logo could not be saved. Please try again.');
            }

            $user->logo_path = $newLogoPath;
        } elseif ($request->boolean('remove_logo')) {
            $user->logo_path = null;
        }

        // These fields are not mass assignable on purpose, so they are set one by one.
        $user->business_name = $validated['business_name'] ?? null;
        $user->business_address = $validated['business_address'] ?? null;
        $user->payment_notes = $validated['payment_notes'] ?? null;
        $user->save();

        // Delete the old file only after the new data is saved.
        if ($oldLogoPath !== null && $oldLogoPath !== $user->logo_path) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Business settings saved.');
    }
}
