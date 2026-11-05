<?php

namespace Database\Seeders;

use App\Actions\Orders\ChangeOrderStatus;
use App\Actions\Orders\PayOrder;
use App\Actions\Orders\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DemoSeeder extends Seeder
{
    private const ORDER_COUNT = 100;

    private const CATEGORIES = ['Electronics', 'Home & Kitchen', 'Books', 'Clothing', 'Toys & Games', 'Sports'];

    public function run(): void
    {
        mt_srand(20261101);
        fake()->seed(20261101);

        $sellers = User::factory()->seller()->count(5)->create();
        $base = Carbon::now();
        $customers = $this->createCustomers($base);
        $categories = collect(self::CATEGORIES)->map(
            fn (string $name) => Category::factory()->create(['name' => $name, 'slug' => str($name)->slug()->toString()])
        );

        $this->createProducts($sellers, $categories);
        $this->createOrders($customers, $base);
        $this->thinOutStock();
    }

    /**
     * @return Collection<int, User>
     */
    private function createCustomers(Carbon $base)
    {
        return collect(range(1, 20))->map(function () use ($base) {
            $joined = $base->copy()->subDays(mt_rand(0, 60))->subMinutes(mt_rand(0, 1439));

            return User::factory()->customer()->create(['created_at' => $joined, 'updated_at' => $joined]);
        });
    }

    /**
     * @param  Collection<int, User>  $sellers
     * @param  Collection<int, Category>  $categories
     */
    private function createProducts($sellers, $categories): void
    {
        // 45 seller-owned products spread across the sellers, then 5 admin-owned (no seller).
        foreach (range(0, 49) as $i) {
            Product::factory()->create([
                'seller_id' => $i < 45 ? $sellers[$i % 5]->id : null,
                'category_id' => $categories[mt_rand(0, $categories->count() - 1)]->id,
                'stock' => mt_rand(200, 400), // enough headroom for ~100 orders
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $customers
     */
    private function createOrders(Collection $customers, Carbon $base): void
    {
        $cart = app(Cart::class);
        $products = Product::all();

        try {
            for ($i = 0; $i < self::ORDER_COUNT; $i++) {
                $day = $base->copy()->subDays(mt_rand(0, 59))->setTime(mt_rand(8, 21), mt_rand(0, 59));
                if ($day->greaterThan($base)) {
                    $day = $base->copy();
                }
                Carbon::setTestNow($day);

                $customer = $customers[mt_rand(0, $customers->count() - 1)];
                foreach ($this->pick($products, mt_rand(1, 3)) as $product) {
                    $cart->add($customer, $product, mt_rand(1, 3));
                }

                $order = app(PlaceOrder::class)->handle($customer);
                $roll = mt_rand(1, 100);

                if ($roll <= 10) {
                    continue; // pending
                }
                if ($roll <= 12) {
                    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled); // pending -> cancelled

                    continue;
                }

                $order = app(PayOrder::class)->handle($order);

                if ($roll <= 15) {
                    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled); // paid -> cancelled
                } elseif ($roll <= 30) {
                    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Completed);
                }
                // otherwise stays paid
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /** Leave a few products low and out of stock so the dashboard panels have data. */
    private function thinOutStock(): void
    {
        $products = $this->pick(Product::all(), 8);

        foreach ($products as $index => $product) {
            $product->update(['stock' => $index < 3 ? 0 : mt_rand(1, 5)]);
        }
    }

    /**
     * Pick $count distinct items using mt_rand, so the seeded RNG keeps runs reproducible.
     *
     * @param  Collection<int, Product>  $items
     * @return Collection<int, Product>
     */
    private function pick($items, int $count)
    {
        $pool = $items->values()->all();
        $picked = [];

        while (count($picked) < $count && $pool !== []) {
            $index = mt_rand(0, count($pool) - 1);
            $picked[] = $pool[$index];
            array_splice($pool, $index, 1);
        }

        return collect($picked);
    }
}
