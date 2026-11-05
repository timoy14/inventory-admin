<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\UserStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $seller_id
 * @property int|null $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $sku
 * @property numeric-string $price
 * @property int $stock
 * @property list<string>|null $images
 * @property ProductStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'images' => 'array',
            'status' => ProductStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Active products whose seller (if any) is active.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ProductStatus::Active)
            ->where(function (Builder $q) {
                $q->whereNull('seller_id')
                    ->orWhereHas('seller', fn (Builder $s) => $s->where('status', UserStatus::Active));
            });
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query, int $threshold): void
    {
        $query->where('stock', '>', 0)->where('stock', '<=', $threshold);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeOutOfStock(Builder $query): void
    {
        $query->where('stock', 0);
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        return array_map(
            fn (string $path) => Storage::disk('public')->url($path),
            $this->images ?? [],
        );
    }
}
