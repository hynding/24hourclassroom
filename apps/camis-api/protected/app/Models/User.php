<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Palette;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * The app's own user (camis scaffolds it and leaves it to the app), with the old API's columns.
 *
 * Two pairs are kept in step so the domain code reads what it always read while camis's
 * accounts (Strapi's users-permissions) read their own:
 *
 * - `role` (Role) is the account's one Spatie role: setting either sets the other. camis's
 *   endpoint grants follow the Spatie role; the domain code branches on `role`.
 * - `deactivated_at` is camis's `blocked` (a blocked account cannot sign in or use a token).
 *   A verified address (`email_verified_at`, the old verification mail's) also confirms the
 *   account for camis; camis's own `confirmed` never verifies one.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles {
        assignRole as private spatieAssignRole;
    }

    /** Strapi keeps a user's timestamps to the millisecond, as a Strapi API style app does. */
    public function getDateFormat(): string
    {
        return trait_exists(\App\Models\Concerns\HasMillisecondTimestamps::class) ? 'Y-m-d H:i:s.v' : parent::getDateFormat();
    }

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'deactivated_at',
        'connect_code',
        'guardian_look',
        'guardian_look_by',
        // camis's account columns: the old payloads (GET /api/user) never carried them, and its
        // own routes write their answers field by field.
        'username',
        'document_id',
        'provider',
        'reset_password_token',
        'confirmation_token',
        'confirmed',
        'blocked',
        'roles',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => 'teacher',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'look' => Palette::class,
            'guardian_look' => Palette::class,
            'deactivated_at' => 'datetime',
            'confirmed' => 'boolean',
            'blocked' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('deactivated_at')) {
                $user->blocked = $user->deactivated_at !== null;
            } elseif ($user->isDirty('blocked')) {
                $user->deactivated_at = $user->blocked ? ($user->deactivated_at ?? now()) : null;
            }
            // One way only: camis confirms every sign-up (its email confirmation is off, so an
            // account signs in before it verifies, as before), which must not verify the address.
            if ($user->isDirty('email_verified_at') && $user->email_verified_at !== null) {
                $user->confirmed = true;
            }
        });
        static::saved(function (User $user): void {
            if (($user->wasChanged('role') || $user->wasRecentlyCreated) && self::roleExists($user->role)) {
                $user->syncRoles([$user->role->value]);
            }
        });
    }

    /**
     * camis gives a new account its role through Spatie: the role column follows. An account
     * holds one role, so assigning one replaces the default the account was made with.
     * (Spatie's own syncRoles calls assignRole, so both are written here, on its assignRole.)
     */
    public function assignRole(...$roles): static
    {
        if ($this->exists) {
            $this->roles()->detach();
            $this->setRelation('roles', collect());
        }
        $this->spatieAssignRole(...$roles);
        $this->followSpatieRole();

        return $this;
    }

    public function syncRoles(...$roles): static
    {
        return $this->assignRole(...$roles);
    }

    /** A database whose roles were never seeded (a bare test) keeps the column alone. */
    private static function roleExists(Role $role): bool
    {
        $model = config('permission.models.role');

        return $model::query()->where('name', $role->value)->exists();
    }

    private function followSpatieRole(): void
    {
        $names = $this->roles()->pluck('name')->all();
        foreach (Role::cases() as $role) {
            if (in_array($role->value, $names, true) && $this->role !== $role) {
                $this->forceFill(['role' => $role])->saveQuietly();

                return;
            }
        }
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
