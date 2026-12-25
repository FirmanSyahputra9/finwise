<?php

namespace App\Models;

use App\Notifications\FinwiseVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $display_name
 */
#[Fillable(['name', 'email', 'password', 'profile_photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new FinwiseVerifyEmail);
    }

    /** @return MorphMany<DatabaseNotification, $this> */
    public function notifications(): MorphMany
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable')->latest();
    }

    /** @return HasMany<PushSubscription, $this> */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** @return HasMany<MobilePushToken, $this> */
    public function mobilePushTokens(): HasMany
    {
        return $this->hasMany(MobilePushToken::class);
    }

    /** @return HasOne<BloomFantasySave, $this> */
    public function bloomFantasySave(): HasOne
    {
        return $this->hasOne(BloomFantasySave::class);
    }

    /** @return HasOne<MagangHubConnection, $this> */
    public function magangHubConnection(): HasOne
    {
        return $this->hasOne(MagangHubConnection::class);
    }

    public function profileId(): string
    {
        $createdAt = $this->created_at;

        if (! $createdAt || ! $this->getKey()) {
            return 'N/A';
        }

        $second = $createdAt->copy()->startOfSecond();
        $sequence = static::query()
            ->where('created_at', '>=', $second)
            ->where('created_at', '<', $second->copy()->addSecond())
            ->where('id', '<=', $this->getKey())
            ->count();

        return $createdAt->format('siHdmy').$sequence;
    }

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

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
