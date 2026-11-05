<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUsers;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Support\Like;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    use ManagesUsers;

    public function index(Request $request): Response
    {
        [$search, $status] = $this->searchAndStatus($request);

        $customers = User::query()
            ->customers()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->revenue()], 'total')
            ->when($search !== '', fn ($q) => Like::search($q, $search, ['name', 'email']))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'status' => $u->status->value,
                'created_at' => $u->created_at?->toIso8601String(),
                'orders_count' => $u->orders_count,
                'total_spent' => Money::decimal($u->getAttribute('total_spent')),
            ]);

        return Inertia::render('admin/customers/Index', [
            'customers' => $customers,
            'filters' => $this->filtersProp($search, $status),
        ]);
    }

    public function show(User $customer): Response
    {
        $orders = $customer->orders()
            ->latest()
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'number' => $o->number,
                'status' => $o->status->value,
                'payment_status' => $o->payment_status->value,
                'total' => $o->total,
                'created_at' => $o->created_at?->toIso8601String(),
            ]);

        $totalSpent = $customer->orders()->revenue()->sum('total');

        return Inertia::render('admin/customers/Show', [
            'user' => $this->userData($customer),
            'orders' => $orders,
            'total_spent' => Money::decimal($totalSpent),
        ]);
    }

    protected function resource(): string
    {
        return 'customers';
    }

    protected function roleLabel(): string
    {
        return 'Customer';
    }
}
