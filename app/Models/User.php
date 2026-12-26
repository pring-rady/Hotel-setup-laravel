<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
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
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class, 'owner_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOwner(): bool
    {
        return in_array($this->role, ['owner', 'seller'], true);
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * @return Collection<int, string>
     */
    public static function adminEmails(): Collection
    {
        return static::query()
            ->where('role', 'admin')
            ->pluck('email')
            ->filter()
            ->map(fn (string $email) => strtolower(trim($email)))
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    public static function ownerEmails(): Collection
    {
        $configured = config('mail.owner_email');
        $emails = collect();

        if (is_string($configured) && trim($configured) !== '') {
            $emails->push(strtolower(trim($configured)));
        }

        $ownerRoleEmails = static::query()
            ->where('role', 'owner')
            ->pluck('email');

        if ($emails->isEmpty() && $ownerRoleEmails->isEmpty()) {
            $ownerRoleEmails = static::query()
                ->where('role', 'seller')
                ->pluck('email');
        }

        return $emails
            ->merge($ownerRoleEmails)
            ->filter()
            ->map(fn (string $email) => strtolower(trim($email)))
            ->unique()
            ->values();
    }
}
