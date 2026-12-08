<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiCategory extends Model
{
    protected $fillable = [
        'name', 'slug', 'icon', 'description', 'sort_order', 'status',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(ApiService::class, 'category_id');
    }
}
