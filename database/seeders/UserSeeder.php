<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's sample authors.
     *
     * Every seeded account uses the documented development password
     * "password", which the User model's hashed cast stores securely.
     */
    public function run(): void
    {
        $authors = [
            ['name' => 'Adaeze Okafor', 'email' => 'adaeze.okafor@example.com'],
            ['name' => 'Tunde Balogun', 'email' => 'tunde.balogun@example.com'],
            ['name' => 'Chiamaka Eze', 'email' => 'chiamaka.eze@example.com'],
            ['name' => 'Ibrahim Musa', 'email' => 'ibrahim.musa@example.com'],
            ['name' => 'Funmilayo Adeyemi', 'email' => 'funmilayo.adeyemi@example.com'],
            ['name' => 'David Osei', 'email' => 'david.osei@example.com'],
        ];

        foreach ($authors as $author) {
            // Email is unique, so an existing sample account is reused.
            $user = User::firstOrCreate(
                ['email' => $author['email']],
                [
                    'name' => $author['name'],
                    'password' => 'password',
                ],
            );

            // email_verified_at is intentionally not mass assignable.
            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }
    }
}
