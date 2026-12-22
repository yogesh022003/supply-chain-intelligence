<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLES = ['manager' => 'Manager', 'invoice_team' => 'Invoice team', 'production_team' => 'Production team'];

    protected $attributes = ['role' => 'invoice_team'];

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function canAccessWorkspace(string $workspace): bool
    {
        return match ($workspace) {
            'scgence' => $this->isManager(),
            'invoice' => in_array($this->role, ['manager', 'invoice_team'], true),
            'production' => in_array($this->role, ['manager', 'production_team'], true),
            default => false,
        };
    }

    public function canReviewInvoices(): bool
    {
        return $this->canAccessWorkspace('invoice');
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            'manager' => 'overview', 'invoice_team' => 'dashboard', 'production_team' => 'production.factory',
            default => 'login',
        };
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? 'Unassigned';
    }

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
}
