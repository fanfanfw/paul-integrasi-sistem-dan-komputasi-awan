<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $primaryKey = 'sku';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['sku', 'name', 'size', 'price', 'stock_a', 'stock_b', 'min_stock_a'];

    protected $appends = ['available'];

    protected function available(): Attribute
    {
        return Attribute::get(fn (): int => $this->stock_a + $this->stock_b - $this->reserved_qty);
    }
}
