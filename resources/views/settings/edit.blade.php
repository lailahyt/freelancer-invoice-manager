@extends('layouts.app')

@section('title', 'Business Settings')

@section('content')
    <x-card title="Business profile">
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="form-stack"
            data-prevent-double-submit>
            @csrf
            @method('PUT')

            <x-field name="business_name" label="Business name" :value="$user->business_name"
                help="Shown on your invoices. If you leave it empty, your name is used." />

            <x-field name="business_address" label="Business address" type="textarea" rows="3" :value="$user->business_address" />

            <x-field name="payment_notes" label="Payment notes" type="textarea" rows="4" :value="$user->payment_notes"
                help="Printed on new invoices, for example how to pay you. Existing invoices keep their own copy." />

            <div class="logo-field">
                @if ($user->logoUrl())
                    <div class="logo-current">
                        <span class="form-label">Current logo</span>
                        <img src="{{ $user->logoUrl() }}" alt="Your business logo" class="logo-preview">

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo"
                                value="1" @checked(old('remove_logo'))>
                            <label class="form-check-label" for="remove_logo">Remove logo</label>
                        </div>
                    </div>
                @endif

                <x-field name="logo" :label="$user->logoUrl() ? 'Replace logo' : 'Logo'" type="file" accept="image/png,image/jpeg"
                    help="JPG or PNG, up to 1 MB." />
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-label="Saving…">Save changes</button>
            </div>
        </form>
    </x-card>

    {{-- On phones the sidebar is gone, so Logout lives here. It opens the same confirmation as the sidebar. --}}
    <div class="d-lg-none">
        <div class="settings-logout">
            <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal"
                data-bs-target="#logout-confirm">Logout</button>
        </div>
    </div>
@endsection
