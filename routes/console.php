<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('tienda:admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error("No hay una cuenta con el correo {$email}. Créala primero en la tienda.");

        return 1;
    }
    $user->forceFill(['is_admin' => true])->save();
    $this->info("{$email} ahora es administrador.");
})->purpose('Convierte en administrador una cuenta que ya existe');
