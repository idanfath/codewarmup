<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final class RegisterUserAction
{
    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function execute(array $data): User
    {
        $payload = Arr::only($data, ['name', 'email', 'password']);
        $payload['email'] = Str::lower(trim((string) $payload['email']));
        $payload['terms_accepted_at'] = now();

        $user = User::create($payload);

        $user->sendEmailVerificationNotification();

        return $user;
    }
}
