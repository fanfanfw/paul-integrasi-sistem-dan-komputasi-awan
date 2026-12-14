<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = ['sku', 'qty', 'reseller_name', 'status', 'expires_at', 'user_id'];

    protected $hidden = ['user_id'];

    public function scopeVisibleTo(Builder $query, object $session): Builder
    {
        return $query->when($session->role === 'staf', fn (Builder $rows) => $rows->where('user_id', (int) $session->sub));
    }

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
