<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Every logged-in user has a client list. The list itself only contains their own clients.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the owner can change a client.
     */
    public function update(User $user, Client $client): bool
    {
        return (int) $client->user_id === (int) $user->id;
    }

    /**
     * Only the owner can delete a client.
     */
    public function delete(User $user, Client $client): bool
    {
        return (int) $client->user_id === (int) $user->id;
    }
}
