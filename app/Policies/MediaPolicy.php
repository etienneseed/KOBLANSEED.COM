<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    /**
     * Public approved media is visible to everyone; anything else only to its owner and administrators.
     */
    public function view(?User $user, Media $media): bool
    {
        return $media->isPubliclyVisible()
            || ($user !== null && ($user->id === $media->user_id || $user->is_admin));
    }

    public function update(User $user, Media $media): bool
    {
        return $user->id === $media->user_id;
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->id === $media->user_id;
    }
}
