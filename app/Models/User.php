<?php

namespace App\Models;

use App\Enums\RoleEnum;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable, Prunable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'role' => RoleEnum::class,
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Check if the user has a specific role.
     */
    public function hasRole(RoleEnum $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === RoleEnum::Admin;
    }

    /**
     * Check if the user is an editor.
     */
    public function isEditor(): bool
    {
        return $this->role === RoleEnum::Editor;
    }

    /**
     * Get the role label for display.
     */
    public function roleLabel(): string
    {
        return $this->role?->label() ?? 'User';
    }

    /**
     * Determine if the user can access the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() || $this->isEditor();
    }

    /**
     * Get the prunable model query.
     *
     * Soft-deleted users will be permanently removed after the configured number of days.
     * This helps with GDPR compliance and data retention policies.
     */
    public function prunable(): Builder
    {
        $days = config('app.prune.soft_deleted_after_days', 30);

        return static::onlyTrashed()
            ->where('deleted_at', '<=', now()->subDays($days));
    }

    /**
     * Prepare the model for pruning (permanent deletion).
     *
     * This method is called before the model is permanently deleted.
     * Use it to clean up related data, files, and log the action.
     */
    protected function pruning(): void
    {
        // Log the permanent deletion for audit trail
        \Log::info('User permanently deleted (pruned)', [
            'id' => $this->id,
            'deleted_at' => $this->deleted_at?->toDateTimeString(),
            'pruned_at' => now()->toDateTimeString(),
        ]);

        // Delete user's Sanctum tokens
        $this->tokens()->forceDelete();

        // Future: Add cleanup for user-related data
        // Example: $this->posts()->forceDelete();
        // Example: Storage::deleteDirectory("users/{$this->id}");
    }
}
