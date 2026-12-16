<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, string $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('admin', function (User $user) {
    return $user->isAdmin() && $user->is_active;
});
