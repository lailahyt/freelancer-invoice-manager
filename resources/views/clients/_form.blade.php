{{-- Shared by the add and edit pages. $method is POST for a new client and PUT for an existing one. --}}
<form method="POST" action="{{ $action }}" class="form-stack" data-prevent-double-submit>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-field name="name" label="Name" :value="$client->name" required maxlength="120" autocomplete="off" />

    <x-field name="email" label="Email" type="email" :value="$client->email" maxlength="255" help="Optional."
        autocomplete="off" />

    <x-field name="company" label="Company" :value="$client->company" maxlength="120" help="Optional." autocomplete="off" />

    <x-field name="address" label="Address" type="textarea" rows="3" :value="$client->address" maxlength="500"
        help="Optional." />

    <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-loading-label="Saving…">Save</button>
        <a href="{{ route('clients.index') }}" class="btn btn-outline-primary">Cancel</a>
    </div>
</form>
