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

        // Tài khoản tạo lịch hẹn: chỉ đặt mật khẩu khi chưa tồn tại
        $creator = User::firstOrNew(['email' => 'spa@noh.com']);
        $creator->name = $creator->name ?: 'Elys Beauty';
        $creator->role = User::ROLE_APPOINTMENT_CREATOR;
        if (! $creator->exists) {
            $creator->password = env('SEED_SPA_PASSWORD', 'doi-ngay-sau-khi-dang-nhap');
        }
        $creator->save();

        // Tài khoản admin: chỉ đặt mật khẩu khi chưa tồn tại
        $admin = User::firstOrNew(['email' => 'spm@noh.com']);
        $admin->name = $admin->name ?: 'SPM';
        $admin->role = User::ROLE_ADMIN;
        if (! $admin->exists) {
            $admin->password = env('SEED_SPM_PASSWORD', 'doi-ngay-sau-khi-dang-nhap');
        }
        $admin->save();

        // Tài khoản test: không tạo trên production
        if (! app()->isProduction()) {
            User::updateOrCreate(
                ['email' => 'test@example.com'],
                [
                    'name' => 'Test User',
                    'password' => 'password',
                ]
            );
        }
    }
}
