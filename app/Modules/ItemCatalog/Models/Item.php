<?php

namespace App\Modules\ItemCatalog\Models;

use App\Modules\IdentityAccess\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $table = 'items';

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'category',
        'condition',
        'description',
        'price',
        'photo_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'item_id');
    }
}
