<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = getenv('NEOVA_ADMIN_EMAIL');
        if ($email && ! User::withTrashed()->where('email', $email)->exists()) {
            $name = getenv('NEOVA_ADMIN_NAME');
            $hash = getenv('NEOVA_ADMIN_HASH');
            if (! $name || ! $hash || ! password_get_info($hash)['algo']) {
                throw new \RuntimeException('Provide the initial administrator name and password hash.');
            }
            User::forceCreate([
                'name' => $name,
                'email' => $email,
                'username' => str($email)->before('@')->lower()->toString(),
                'email_verified_at' => now(),
                'role' => 'admin',
                'password' => $hash,
            ]);
        }

        foreach (explode('|', 'پاپ|رپ فارسی|هیپ‌هاپ|الکترونیک|راک|سنتی|تلفیقی|بی‌کلام|کلاسیک|جاز|آر اند بی|امبینت') as $name) {
            Genre::firstOrCreate(['name' => $name]);
        }
    }
}
