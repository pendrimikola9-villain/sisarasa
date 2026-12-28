<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_item_id',
        'buyer_id',
        'store_id',
        'pickup_code',
        'quantity',
        'unit_price',
        'total_price',
        'original_total_price',
        'saved_weight_grams',
        'status',
        'expires_at',
        'picked_up_at',
        'notes',
        'is_byoc',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'total_price' => 'integer',
            'original_total_price' => 'integer',
            'saved_weight_grams' => 'integer',
            'expires_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'is_byoc' => 'boolean',
        ];
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}