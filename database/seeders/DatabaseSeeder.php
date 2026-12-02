<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::updateOrCreate(
            ['email' => 'spa@noh.com'],
            [
                'name' => 'Elys Beauty',
                'password' => 'NOH.dng@23',
                'role' => User::ROLE_APPOINTMENT_CREATOR,
            ],
        );

        $fullAccessUser = User::firstOrNew(['email' => 'spm@noh.com']);
        $fullAccessUser->name = $fullAccessUser->name ?: 'SPM';
        $fullAccessUser->role = User::ROLE_ADMIN;
        if (! $fullAccessUser->exists) {
            $fullAccessUser->password = 'NOH.NOH';
        }
        $fullAccessUser->save();

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
            ],
        );
    }
}
