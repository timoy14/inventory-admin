<?php

namespace App\Actions\Users;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetUserStatus
{
    public function handle(User $user, UserStatus $status): User
    {
        if ($user->isAdmin()) {
            throw new \InvalidArgumentException('Admin accounts cannot have their status changed.');
        }

        return DB::transaction(function () use ($user, $status) {
            $user->forceFill(['status' => $status])->save();

            if ($status === UserStatus::Suspended) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }
}
