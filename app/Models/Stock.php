<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Stock movement log (positive = added, negative = removed). */
class Stock extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'quantity', 'type', 'reason', 'user_id'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
