<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'name',
        'description',
        'photo_path',
        'item_type',
        'stock',
        'weight_grams',
        'original_price',
        'floor_price',
        'current_price',
        'is_donation',
        'is_mystery',
        'diet_tags',
        'allergens',
        'freshness_checked_at',
        'freshness_checklist',
        'pickup_start',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'weight_grams' => 'integer',
            'original_price' => 'integer',
            'floor_price' => 'integer',
            'current_price' => 'integer',
            'is_donation' => 'boolean',
            'is_mystery' => 'boolean',
            'diet_tags' => 'array',
            'allergens' => 'array',
            'freshness_checked_at' => 'datetime',
            'freshness_checklist' => 'array',
            'pickup_start' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}