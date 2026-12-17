<?php

namespace App\Http\Requests\Clients;

use App\Models\Client;

class UpdateClientRequest extends StoreClientRequest
{
    /**
     * Same rules as creating a client. Only the owner may change it.
     */
    public function authorize(): bool
    {
        $client = $this->route('client');

        return $client instanceof Client
            && ($this->user()?->can('update', $client) ?? false);
    }
}
