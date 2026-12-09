<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Strictly authorize private WebSocket channels. Only active SUPER_ADMIN
| accounts may subscribe to the live Active Sessions monitor stream.
|
*/

Broadcast::channel('super-admin.sessions', function ($user) {
    return $user
        && strtoupper(trim((string) ($user->status ?? ''))) === 'ACTIVE'
        && strtoupper(trim((string) ($user->role ?? ''))) === 'SUPER_ADMIN';
});
