<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Actions\Users\SetUserStatus;
use App\Enums\UserStatus;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shared admin flow for role-scoped user resources (customers, sellers).
 * The route-bound model is resolved by type, so the method parameter name is free.
 */
trait ManagesUsers
{
    /** Plural resource name used in route names and Inertia page paths, e.g. "customers". */
    abstract protected function resource(): string;

    /** Singular, capitalised label used in flash messages, e.g. "Customer". */
    abstract protected function roleLabel(): string;

    public function edit(User $user): Response
    {
        return Inertia::render("admin/{$this->resource()}/Edit", ['user' => $this->userData($user)]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->validated());

        return to_route("admin.{$this->resource()}.show", $user)->with('success', $this->roleLabel().' updated.');
    }

    public function status(Request $request, User $user, SetUserStatus $setStatus): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)]]);

        $setStatus->handle($user, UserStatus::from($data['status']));

        return back()->with('success', $this->roleLabel().($data['status'] === 'suspended' ? ' suspended.' : ' activated.'));
    }

    /**
     * Parsed list filters: the trimmed search term ('' when absent) and a valid status value or null.
     *
     * @return array{0: string, 1: string|null}
     */
    protected function searchAndStatus(Request $request): array
    {
        return [
            trim((string) $request->query('search', '')),
            UserStatus::tryFrom((string) $request->query('status'))?->value,
        ];
    }

    /**
     * @return array{search: string|null, status: string|null}
     */
    protected function filtersProp(string $search, ?string $status): array
    {
        return ['search' => $search === '' ? null : $search, 'status' => $status];
    }

    /**
     * Role-specific fields merged into userData() after the phone.
     *
     * @return array<string, mixed>
     */
    protected function extraUserData(User $user): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            ...$this->extraUserData($user),
            'status' => $user->status->value,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
