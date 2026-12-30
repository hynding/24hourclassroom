<?php

namespace App\Models;

use App\Enums\Role;
use App\Filament\CamisPanel\PanelAccess;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // canAccessPanel(): only an admin opens the camis panel at /panel.
    use PanelAccess;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
        'deactivated_at',
        'connect_code',
        'guardian_look',
        'guardian_look_by',
    ];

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
            'role' => Role::class,
            'look' => \App\Enums\Palette::class,
            'guardian_look' => \App\Enums\Palette::class,
            'deactivated_at' => 'datetime',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * A shareable code that lets someone send this user a connection request
     * without the user being publicly listed. No 0/O/1/I, so it survives being
     * read aloud; 32^10 values, so it cannot be walked like an id.
     */
    public static function newConnectCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('connect_code', $code)->exists());

        return $code;
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')->withTimestamps();
    }

    /** The follow rows themselves, which the admin panel lists and removes. */
    public function followsMade(): HasMany
    {
        return $this->hasMany(Follow::class, 'follower_id');
    }

    public function followsReceived(): HasMany
    {
        return $this->hasMany(Follow::class, 'followed_id');
    }

    /** Connections this account asked for, and the ones asked of it (the panel lists both). */
    public function connectionsMade(): HasMany
    {
        return $this->hasMany(Connection::class, 'requester_id');
    }

    public function connectionsReceived(): HasMany
    {
        return $this->hasMany(Connection::class, 'addressee_id');
    }

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function integration(): HasOne
    {
        return $this->hasOne(Integration::class);
    }

    public function generations(): HasMany
    {
        return $this->hasMany(Generation::class);
    }
}
