<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpaDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_data_api_requires_spa_login(): void
    {
        $this->getJson('/api/data')->assertUnauthorized();
    }

    public function test_services_staff_customers_and_appointments_are_saved_in_database(): void
    {
        $this->actingAs(User::factory()->create());
        $service = $this->createService();
        $staff = StaffMember::firstOrFail();

        $customer = $this->postJson('/api/customers', [
            'folio' => 'FOLIO-100',
            'name' => 'Nguyễn Minh Anh',
            'checkIn' => '2026-11-16',
            'checkOut' => '2026-11-18',
        ])->assertCreated()->assertJsonPath('folio', 'FOLIO-100');

        $this->postJson('/api/appointments', [
            'customerId' => $customer->json('id'),
            'service' => (string) $service->id,
            'staff' => (string) $staff->id,
            'date' => '2026-11-17',
            'start' => '10:00',
            'end' => '11:00',
            'customer' => 'Nguyễn Minh Anh',
            'folio' => 'FOLIO-100',
            'room' => '02',
            'voucher' => 'WELCOME',
            'checkIn' => '2026-11-16',
            'checkOut' => '2026-11-18',
        ])->assertCreated()->assertJsonPath('serviceName', $service->name);

        $this->getJson('/api/data')
            ->assertOk()
            ->assertJsonPath('appointments.0.customer', 'Nguyễn Minh Anh')
            ->assertJsonPath('appointments.0.staffName', $staff->name)
            ->assertJsonPath('appointments.0.room', '02')
            ->assertJsonPath('customers.0.folio', 'FOLIO-100');

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame('FOLIO-100', Customer::firstOrFail()->folio);
        $this->assertSame('2026-11-17', Appointment::firstOrFail()->date->format('Y-m-d'));
    }

    public function test_service_and_staff_changes_are_reflected_in_existing_appointment_snapshots(): void
    {
        $this->actingAs(User::factory()->create());
        $service = $this->createService();
        $staff = StaffMember::firstOrFail();

        $this->postJson('/api/appointments', [
            'service' => (string) $service->id,
            'staff' => (string) $staff->id,
            'date' => '2026-11-17',
            'start' => '10:00',
            'end' => '11:00',
        ])->assertCreated();

        $this->putJson("/api/services/{$service->id}", [
            'name' => 'Massage mới',
            'duration_minutes' => 90,
            'is_active' => true,
        ])->assertOk();
        $this->putJson("/api/staff/{$staff->id}", [
            'name' => 'Nhân viên mới',
            'color' => '#123456',
            'is_active' => true,
        ])->assertOk();

        $this->assertDatabaseHas('appointments', [
            'service_name' => 'Massage mới',
            'staff_name' => 'Nhân viên mới',
            'staff_color' => '#123456',
        ]);
    }

    public function test_legacy_browser_data_import_maps_existing_staff_and_services(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/import-local', [
            'customers' => [[
                'id' => 'legacy-customer-1',
                'folio' => 'LEGACY-1',
                'name' => 'Khách cũ',
                'checkIn' => '2026-11-16',
                'checkOut' => '2026-11-17',
            ]],
            'appointments' => [[
                'id' => 'legacy-appointment-1',
                'date' => '2026-11-16',
                'start' => '09:00',
                'end' => '10:00',
                'customer' => 'Khách cũ',
                'customerId' => 'legacy-customer-1',
                'folio' => 'LEGACY-1',
                'service' => 'Chăm sóc da',
                'staff' => 'Mai',
            ]],
        ])->assertOk()->assertJsonPath('appointments', 1);

        $this->assertDatabaseCount('services', 1);
        $this->assertDatabaseCount('staff_members', 4);
        $this->assertDatabaseHas('appointments', [
            'id' => 'legacy-appointment-1',
            'service_name' => 'Chăm sóc da',
            'staff_name' => 'Mai Nguyễn',
        ]);
    }

    public function test_database_rejects_overlapping_appointments_for_the_same_staff(): void
    {
        $this->actingAs(User::factory()->create());
        $service = $this->createService();
        $staff = StaffMember::firstOrFail();
        $appointment = [
            'service' => (string) $service->id,
            'staff' => (string) $staff->id,
            'date' => '2026-11-17',
            'start' => '10:00',
            'end' => '11:00',
        ];

        $this->postJson('/api/appointments', $appointment)->assertCreated();
        $this->postJson('/api/appointments', $appointment)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('staff');
    }

    public function test_service_and_staff_management_create_database_records(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/services', [
            'name' => 'Chăm sóc chuyên sâu',
            'duration_minutes' => 90,
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('durationMinutes', 90);

        $this->postJson('/api/staff', [
            'name' => 'Nhân viên mới',
            'color' => '#123456',
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('color', '#123456');

        $this->assertDatabaseHas('services', ['name' => 'Chăm sóc chuyên sâu']);
        $this->assertDatabaseHas('staff_members', ['name' => 'Nhân viên mới', 'color' => '#123456']);
    }

    public function test_appointment_creator_can_create_but_cannot_edit_or_delete_spa_data(): void
    {
        $appointmentCreator = User::factory()->create([
            'email' => 'spa@noh.com',
            'role' => User::ROLE_APPOINTMENT_CREATOR,
        ]);
        $admin = User::factory()->create();
        $service = $this->createService();
        $staff = StaffMember::firstOrFail();
        $appointmentData = [
            'service' => (string) $service->id,
            'staff' => (string) $staff->id,
            'date' => '2026-11-17',
            'start' => '10:00',
            'end' => '11:00',
        ];

        $this->actingAs($appointmentCreator)
            ->postJson('/api/appointments', $appointmentData)
            ->assertCreated();

        $appointment = Appointment::firstOrFail();
        $this->putJson("/api/appointments/{$appointment->id}", [
            ...$appointmentData,
            'start' => '11:00',
            'end' => '12:00',
        ])->assertForbidden();
        $this->deleteJson("/api/appointments/{$appointment->id}")->assertForbidden();
        $this->postJson('/api/services', [
            'name' => 'Dịch vụ không được phép',
            'duration_minutes' => 60,
            'is_active' => true,
        ])->assertForbidden();
        $this->postJson('/api/import-local', [
            'appointments' => [],
            'customers' => [],
        ])->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
        ]);
        $this->assertSame('10:00', substr($appointment->fresh()->start_time, 0, 5));
        $this->assertDatabaseMissing('services', ['name' => 'Dịch vụ không được phép']);

        $this->actingAs($admin)
            ->putJson("/api/appointments/{$appointment->id}", [
                ...$appointmentData,
                'start' => '11:00',
                'end' => '12:00',
            ])
            ->assertOk();
        $this->deleteJson("/api/appointments/{$appointment->id}")->assertOk();
    }

    private function createService(): Service
    {
        return Service::create([
            'name' => 'Dịch vụ kiểm thử',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
    }
}
