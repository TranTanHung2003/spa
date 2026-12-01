<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->string('id', 80)->primary();
            $table->string('folio')->nullable()->unique();
            $table->string('name');
            $table->date('check_in')->nullable();
            $table->date('check_out')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 7)->default('#7352a3');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->string('id', 80)->primary();
            $table->string('customer_id', 80)->nullable();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->default('');
            $table->string('service_name');
            $table->string('staff_name');
            $table->string('staff_color', 7)->default('#686570');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('folio')->nullable();
            $table->string('room')->nullable();
            $table->string('voucher')->nullable();
            $table->date('check_in')->nullable();
            $table->date('check_out')->nullable();
            $table->timestamps();
            $table->index(['date', 'start_time']);
        });

        DB::table('staff_members')->insert([
            ['name' => 'Mai Nguyễn', 'color' => '#9a7abe', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Hương Lê', 'color' => '#d39479', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Vy Phạm', 'color' => '#72a58f', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Linh Đỗ', 'color' => '#7195b5', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('staff_members');
        Schema::dropIfExists('services');
        Schema::dropIfExists('customers');
    }
};
