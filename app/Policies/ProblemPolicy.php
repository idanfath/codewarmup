<?php

namespace App\Policies;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Problems are private to their owner. Other users get a 404, so the policy
 * does not reveal whether a problem id exists.
 */
class ProblemPolicy
{
    public function view(User $user, Problem $problem): Response
    {
        return $this->owns($user, $problem);
    }

    public function delete(User $user, Problem $problem): Response
    {
        return $this->owns($user, $problem);
    }

    private function owns(User $user, Problem $problem): Response
    {
        return $problem->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
