<?php

namespace App\Policies;

use App\Models\Attempt;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Attempts are private like their problems: others get a 404. */
class AttemptPolicy
{
    public function view(User $user, Attempt $attempt): Response
    {
        return $this->owns($user, $attempt);
    }

    public function update(User $user, Attempt $attempt): Response
    {
        return $this->owns($user, $attempt);
    }

    private function owns(User $user, Attempt $attempt): Response
    {
        return $attempt->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
