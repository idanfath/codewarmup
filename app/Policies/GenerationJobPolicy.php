<?php

namespace App\Policies;

use App\Models\GenerationJob;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Generations are private: others get a 404. */
class GenerationJobPolicy
{
    public function view(User $user, GenerationJob $generation): Response
    {
        return $generation->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, GenerationJob $generation): Response
    {
        return $this->view($user, $generation);
    }
}
