<?php

namespace App\Policies\API\V1;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function view(User $user, Message $message): bool
    {
        return $message->conversation->participants()->where('user_id', $user->id)->exists();
    }

    public function markRead(User $user, Message $message): bool
    {
        // receiver(s) in the conversation can mark as read
        return $this->view($user, $message);
    }
}