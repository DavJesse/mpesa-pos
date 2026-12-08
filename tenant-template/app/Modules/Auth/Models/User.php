<?php

namespace App\Modules\Auth\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Modules\Branches\Models\Branch;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, UsesUuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_id',
        'branch_id',
        'pos_pin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'pos_pin',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Safe computed attributes exposed in JSON responses.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'has_pos_pin',
    ];

    public function getHasPosPinAttribute(): bool
    {
        return !empty($this->attributes['pos_pin']);
    }

    protected static function newFactory()
    {
        return \Database\Factories\UserFactory::new();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function role()
    {
        return $this->belongsTo(\App\Modules\Auth\Models\Role::class);
    }

    public function isAdmin(): bool
    {
        if ($this->role && is_object($this->role)) {
            return $this->role->name === 'admin';
        }
        return ($this->getAttributes()['role'] ?? '') === 'admin';
    }

    public function isManager(): bool
    {
        if ($this->role && is_object($this->role)) {
            return $this->role->name === 'manager';
        }
        return ($this->getAttributes()['role'] ?? '') === 'manager';
    }

    public function isTeller(): bool
    {
        if ($this->role && is_object($this->role)) {
            return $this->role->name === 'teller';
        }
        return ($this->getAttributes()['role'] ?? '') === 'teller';
    }
}
