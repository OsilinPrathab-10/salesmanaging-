<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_c2c',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_c2c' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('products.is_active', true);
    }

    /**
     * Scope to order products by display_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('products.display_order', 'asc');
    }

    /**
     * Get the documents associated with this product
     */
    public function documents()
    {
        return $this->hasMany(ProductDocument::class);
    }

    /**
     * Get all leads associated with this product
     */
    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Get sales users assigned to this product
     */
    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'user_products')->withTimestamps();
    }
}
