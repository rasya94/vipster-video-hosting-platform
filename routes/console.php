<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:admin {email} {--remove}', function (string $email) {
    $user = User::where('email', $email)->first();
    if (! $user) {
        return $this->error("No user with email {$email}.");
    }

    $user->forceFill(['is_admin' => ! $this->option('remove')])->save();
    $this->info($user->name.($user->is_admin ? ' is now an admin.' : ' is no longer an admin.'));
})->purpose('Make a user an admin (or take it away with --remove)');
