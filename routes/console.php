<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cinema:admin {email}', function (): void {
    $user = User::where('email', strtolower($this->argument('email')))->firstOrFail();
    if ($this->confirm("Grant administrator access to {$user->email} (ID {$user->id})?")) {
        $user->role = 'admin';
        $user->save();
    }
});
