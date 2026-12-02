<?php

use App\Models\Admin;
use App\Models\PortalUser;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function ($user, $id) {
    return $user instanceof Admin && (int) $user->id === (int) $id;
}, ['guards' => ['web']]);

Broadcast::channel('portal-user.{id}', function ($user, $id) {
    return $user instanceof PortalUser && (int) $user->id === (int) $id;
}, ['guards' => ['portal']]);

Broadcast::channel('role.{role}', function ($user, $role) {
    $userRole = $user instanceof PortalUser ? 'user' : 'admin';

    return $userRole === $role;
}, ['guards' => ['web', 'portal']]);

Broadcast::channel('admin.resources', function ($user) {
    return $user instanceof Admin;
}, ['guards' => ['web']]);

Broadcast::channel('admin.hadkifayah', function ($user) {
    return $user instanceof Admin;
}, ['guards' => ['web']]);
