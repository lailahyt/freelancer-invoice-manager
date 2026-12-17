<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

// Business profile fields, next_invoice_number and is_demo are not fillable on purpose:
// they are only changed by server code, never by mass assignment from a form.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'next_invoice_number' => 'integer',
            'is_demo' => 'boolean',
        ];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Name shown in the sidebar and on invoices: the business name, or the user's name.
     */
    public function displayName(): string
    {
        return filled($this->business_name) ? $this->business_name : $this->name;
    }

    /**
     * Up to two capital letters of the display name, for the avatar circle.
     */
    public function initials(): string
    {
        $letters = Str::of($this->displayName())
            ->squish()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn(string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : '?';
    }

    /**
     * Public URL of the logo, or null when there is none.
     * asset() follows the host of the current request, so it also works on 127.0.0.1.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }
}
