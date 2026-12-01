<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ChatifySupportSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => config('spa.support_email')],
            [
                'name' => 'Hỗ trợ Elys Beauty',
                'password' => Hash::make(Str::random(64)),
            ],
        );
    }
}
