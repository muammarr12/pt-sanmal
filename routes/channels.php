<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the broadcast channels that your application
| supports. The given channel authorization callbacks are used to check
| if an authenticated user can listen to the channel.
|
*/

// Private channel per user untuk notifikasi
Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return (int) $user->id === $id;
});

// Private channel per karyawan untuk event kehadiran
Broadcast::channel('attendance.{employeeId}', function (User $user, int $employeeId) {
    return (int) $user->id === $employeeId;
});

// Private channel per karyawan untuk event lembur
Broadcast::channel('overtime.{employeeId}', function (User $user, int $employeeId) {
    return (int) $user->id === $employeeId;
});
