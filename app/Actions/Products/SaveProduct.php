<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SaveProduct
{
    private const DISK = 'public';

    /**
     * Create or update a product. Input is assumed already validated.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Product $product = null): Product
    {
        $newPaths = [];

        try {
            $saved = DB::transaction(function () use ($data, $product, &$newPaths) {
                $product ??= new Product;

                $product->fill([
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'category_id' => $data['category_id'] ?? null,
                    'seller_id' => array_key_exists('seller_id', $data) ? $data['seller_id'] : $product->seller_id,
                    'sku' => $data['sku'],
                    'price' => $data['price'],
                    'stock' => $data['stock'],
                    'status' => $data['status'],
                ]);

                if (! $product->exists || $product->isDirty('name')) {
                    $product->slug = $this->uniqueSlug($data['name'], $product);
                }

                $current = $product->images ?? [];
                $removed = array_values(array_intersect($data['remove_images'] ?? [], $current));
                $current = array_values(array_diff($current, $removed));

                /** @var array<int, UploadedFile> $uploads */
                $uploads = $data['images'] ?? [];
                foreach ($uploads as $upload) {
                    $path = $upload->store('products', self::DISK);
                    if ($path === false) {
                        throw new \RuntimeException('Failed to store product image.');
                    }
                    $newPaths[] = $path;
                    $current[] = $path;
                }

                $product->images = $current;
                $product->save();

                return [$product, $removed];
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($newPaths);

            throw $e;
        }

        [$product, $removed] = $saved;
        // Only delete files once the DB write has committed.
        Storage::disk(self::DISK)->delete($removed);

        return $product;
    }

    private function uniqueSlug(string $name, Product $product): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($product->exists, fn ($q) => $q->whereKeyNot($product->getKey()))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
