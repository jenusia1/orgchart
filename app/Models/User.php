<?php

namespace App\Models;

use App\Models\RBAC\Role;
use App\Models\Schema\Employee;
use App\Models\Schema\Schema;
use App\Models\Tariff\Subscription;
use App\Notifications\CustomResetPassword;
use App\Notifications\CustomVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'firstname',
        'lastname',
        'middlename',
        'email',
        'password',
        'active',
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
        ];
    }

    public function getFullNameAttribute(): string
    {
        return implode(' ', [$this->lastname, $this->firstname, $this->middlename]);
    }

    public function roles ()
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole($role): bool
    {
        if (is_string($role)) {
            return $this->roles->contains('name', $role);
        }
        return (bool) $role->intersect($this->roles)->count();
    }

    public function hasPermission(string $permission): bool
    {
        foreach ($this->roles as $role) {
            if ($role->permissions->contains('name', $permission)) {
                return true;
            }
        }
        return false;
    }

    public function isConstructor()
    {
        return $this->hasRole('constructor');
    }

    public function isEmployee()
    {
        return $this->hasRole('employee');
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new CustomVerifyEmail());
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPassword($token));
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active');
    }

    public function getTariffAttribute()
    {
        return $this->subscription?->tariff;
    }

    public function canCreateDepartment(): bool
    {
        $tariff = $this->tariff;
        if (!$tariff || !$tariff->editable) return false;

        $currentCount = Schema::where('user_id', $this->id)->first()?->departments()->count() ?? 0;
        return $currentCount < $tariff->max_departments;
    }

    public function canInvite(): bool
    {
        $tariff = $this->tariff;
        if (!$tariff) return false;

        $schema = $this->schemas()->first();
        if (!$schema) return true;

        $invitedCount = Employee::where('schema_id', $schema->id)
            ->whereNotNull('user_id')
            ->count();

        return $invitedCount < $tariff->max_invites;
    }

}
