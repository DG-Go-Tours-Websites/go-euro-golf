<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An IP address locked out of the admin login (automatically after repeated failures, or by an administrator). */
class BlockedIp extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['blocked_until' => 'datetime', 'notified_at' => 'datetime', 'permanent' => 'boolean'];
    }

    public function isActive(): bool
    {
        return $this->permanent || ($this->blocked_until && $this->blocked_until->isFuture());
    }

    public function scopeActive($query)
    {
        return $query->where(fn ($q) => $q->where('permanent', true)->orWhere('blocked_until', '>', now()));
    }
}
