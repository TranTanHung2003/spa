<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SpaDataController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'appointments' => Appointment::orderBy('date')->orderBy('start_time')->get()->map(fn (Appointment $item) => $this->appointmentData($item)),
            'customers' => Customer::orderBy('name')->get()->map(fn (Customer $item) => $this->customerData($item)),
            'services' => Service::orderBy('name')->get()->map(fn (Service $item) => $this->serviceData($item)),
            'staff' => StaffMember::orderBy('name')->get()->map(fn (StaffMember $item) => $this->staffData($item)),
        ]);
    }

    public function importLocalData(Request $request): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $data = $request->validate([
            'customers' => ['present', 'array', 'max:5000'],
            'customers.*.id' => ['required', 'string', 'max:80'],
            'customers.*.folio' => ['nullable', 'string', 'max:255'],
            'customers.*.name' => ['nullable', 'string', 'max:255'],
            'customers.*.checkIn' => ['nullable', 'date'],
            'customers.*.checkOut' => ['nullable', 'date'],
            'appointments' => ['present', 'array', 'max:10000'],
            'appointments.*.id' => ['required', 'string', 'max:80'],
            'appointments.*.date' => ['required', 'date'],
            'appointments.*.start' => ['required', 'date_format:H:i'],
            'appointments.*.end' => ['required', 'date_format:H:i'],
            'appointments.*.customer' => ['nullable', 'string', 'max:255'],
            'appointments.*.folio' => ['nullable', 'string', 'max:255'],
            'appointments.*.room' => ['nullable', 'string', 'max:255'],
            'appointments.*.voucher' => ['nullable', 'string', 'max:255'],
            'appointments.*.checkIn' => ['nullable', 'date'],
            'appointments.*.checkOut' => ['nullable', 'date'],
            'appointments.*.service' => ['required', 'string', 'max:255'],
            'appointments.*.staff' => ['required', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($data) {
            foreach ($data['customers'] as $item) {
                $attributes = [
                    'folio' => $item['folio'] ?? null,
                    'name' => $item['name'] ?: 'Khách chưa ghi tên',
                    'check_in' => $item['checkIn'] ?? null,
                    'check_out' => $item['checkOut'] ?? null,
                ];
                $customer = Customer::find($item['id']);
                if (! $customer && $attributes['folio']) {
                    $customer = Customer::where('folio', $attributes['folio'])->first();
                }
                if ($customer) {
                    $customer->update($attributes);
                } else {
                    Customer::create(['id' => $item['id'], ...$attributes]);
                }
            }

            foreach ($data['appointments'] as $item) {
                $service = $this->resolveService($item['service']);
                $staff = $this->resolveStaff($item['staff']);
                $customer = $this->resolveCustomer(
                    $item['customer'] ?? '',
                    $item['folio'] ?? '',
                    $item['checkIn'] ?? null,
                    $item['checkOut'] ?? null,
                );

                Appointment::updateOrCreate(
                    ['id' => $item['id']],
                    [
                        'customer_id' => $customer?->id,
                        'service_id' => $service->id,
                        'staff_member_id' => $staff->id,
                        'customer_name' => $item['customer'] ?? '',
                        'service_name' => $service->name,
                        'staff_name' => $staff->name,
                        'staff_color' => $staff->color,
                        'date' => $item['date'],
                        'start_time' => $item['start'],
                        'end_time' => $item['end'],
                        'folio' => $item['folio'] ?? null,
                        'room' => $item['room'] ?? null,
                        'voucher' => $item['voucher'] ?? null,
                        'check_in' => $item['checkIn'] ?? null,
                        'check_out' => $item['checkOut'] ?? null,
                    ],
                );
            }

            return ['appointments' => count($data['appointments']), 'customers' => count($data['customers'])];
        });

        return response()->json($result);
    }

    public function storeAppointment(Request $request): JsonResponse
    {
        return $this->saveAppointment($request, new Appointment);
    }

    public function updateAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);

        return $this->saveAppointment($request, $appointment);
    }

    public function destroyAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $appointment->delete();

        return response()->json(['success' => true]);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $data = $this->validateCustomer($request);
        $customer = Customer::create(['id' => $data['id'] ?? (string) str()->uuid(), ...$this->customerAttributes($data)]);

        return response()->json($this->customerData($customer), 201);
    }

    public function updateCustomer(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $data = $this->validateCustomer($request, $customer);
        $customer->update($this->customerAttributes($data));
        Appointment::where('customer_id', $customer->id)->update([
            'folio' => $customer->folio,
            'customer_name' => $customer->name,
            'check_in' => $customer->check_in,
            'check_out' => $customer->check_out,
        ]);

        return response()->json($this->customerData($customer->fresh()));
    }

    public function storeService(Request $request): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $service = Service::create($this->validateService($request));

        return response()->json($this->serviceData($service), 201);
    }

    public function updateService(Request $request, Service $service): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $service->update($this->validateService($request, $service));
        Appointment::where('service_id', $service->id)->update(['service_name' => $service->name]);

        return response()->json($this->serviceData($service->fresh()));
    }

    public function storeStaff(Request $request): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $staff = StaffMember::create($this->validateStaff($request));

        return response()->json($this->staffData($staff), 201);
    }

    public function updateStaff(Request $request, StaffMember $staff): JsonResponse
    {
        $this->authorizeSpaDataManagement($request);
        $staff->update($this->validateStaff($request, $staff));
        Appointment::where('staff_member_id', $staff->id)->update([
            'staff_name' => $staff->name,
            'staff_color' => $staff->color,
        ]);

        return response()->json($this->staffData($staff->fresh()));
    }

    private function saveAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $created = ! $appointment->exists;
        $data = $request->validate([
            'id' => ['nullable', 'string', 'max:80'],
            'customerId' => ['nullable', 'string', 'exists:customers,id'],
            'service' => ['required', 'integer', 'exists:services,id'],
            'staff' => ['required', 'integer', 'exists:staff_members,id'],
            'date' => ['required', 'date'],
            'start' => ['required', 'date_format:H:i', 'after_or_equal:08:00', 'before:20:00'],
            'end' => ['required', 'date_format:H:i', 'after:start', 'before_or_equal:20:00'],
            'customer' => ['nullable', 'string', 'max:255'],
            'folio' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'voucher' => ['nullable', 'string', 'max:255'],
            'checkIn' => ['nullable', 'date'],
            'checkOut' => ['nullable', 'date'],
        ]);
        $service = Service::findOrFail($data['service']);
        $staff = StaffMember::findOrFail($data['staff']);

        return DB::transaction(function () use ($appointment, $created, $data, $service, $staff) {
            $overlap = Appointment::where('staff_member_id', $staff->id)
                ->where('date', $data['date'])
                ->where('start_time', '<', $data['end'])
                ->where('end_time', '>', $data['start'])
                ->when($appointment->exists, fn ($query) => $query->where('id', '!=', $appointment->id))
                ->lockForUpdate()
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['staff' => 'Người thực hiện đã có lịch trong khung giờ này.']);
            }

            $start = $this->minutesFromTime($data['start']);
            $end = $this->minutesFromTime($data['end']);
            for ($slotStart = intdiv($start, 30) * 30; $slotStart < $end; $slotStart += 30) {
                $slotEnd = $slotStart + 30;
                $bookings = Appointment::where('date', $data['date'])
                    ->where('start_time', '<', sprintf('%02d:%02d', intdiv($slotEnd, 60), $slotEnd % 60))
                    ->where('end_time', '>', sprintf('%02d:%02d', intdiv($slotStart, 60), $slotStart % 60))
                    ->when($appointment->exists, fn ($query) => $query->where('id', '!=', $appointment->id))
                    ->lockForUpdate()
                    ->count();
                if ($bookings >= 10) {
                    throw ValidationException::withMessages(['start' => 'Khung giờ đã đủ 10 lịch hẹn. Vui lòng chọn giờ khác.']);
                }
            }

            $customer = $this->resolveCustomer(
                $data['customer'] ?? '',
                $data['folio'] ?? '',
                $data['checkIn'] ?? null,
                $data['checkOut'] ?? null,
                $data['customerId'] ?? null,
            );
            $appointment->fill([
                'id' => $appointment->exists ? $appointment->id : ($data['id'] ?? (string) str()->uuid()),
                'customer_id' => $customer?->id,
                'service_id' => $service->id,
                'staff_member_id' => $staff->id,
                'customer_name' => $data['customer'] ?? '',
                'service_name' => $service->name,
                'staff_name' => $staff->name,
                'staff_color' => $staff->color,
                'date' => $data['date'],
                'start_time' => $data['start'],
                'end_time' => $data['end'],
                'folio' => $data['folio'] ?? null,
                'room' => $data['room'] ?? null,
                'voucher' => $data['voucher'] ?? null,
                'check_in' => $data['checkIn'] ?? null,
                'check_out' => $data['checkOut'] ?? null,
            ])->save();

            return response()->json($this->appointmentData($appointment->fresh()), $created ? 201 : 200);
        });
    }

    private function authorizeSpaDataManagement(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && $user->canManageSpaData(),
            403,
            'Tài khoản này chỉ có quyền tạo lịch hẹn.',
        );
    }

    private function resolveCustomer(string $name, string $folio, ?string $checkIn, ?string $checkOut, ?string $customerId = null): ?Customer
    {
        $name = trim($name);
        $folio = trim($folio);
        if ($customerId) {
            $customer = Customer::find($customerId);
            if ($customer) {
                if ($folio && Customer::where('folio', $folio)->where('id', '!=', $customer->id)->exists()) {
                    throw ValidationException::withMessages(['folio' => 'Số folio này đã được sử dụng cho khách hàng khác.']);
                }
                $customer->update([
                    'name' => $name ?: $customer->name,
                    'folio' => $folio ?: $customer->folio,
                    'check_in' => $checkIn ?: $customer->check_in,
                    'check_out' => $checkOut ?: $customer->check_out,
                ]);

                return $customer->fresh();
            }
        }

        if (! $name && ! $folio) {
            return null;
        }

        $customer = $folio
            ? Customer::firstOrNew(['folio' => $folio], ['id' => (string) str()->uuid()])
            : Customer::where('name', $name)->first() ?? new Customer(['id' => (string) str()->uuid()]);
        $customer->name = $name ?: ($customer->name ?: 'Khách chưa ghi tên');
        $customer->folio = $folio ?: $customer->folio;
        $customer->check_in = $checkIn ?: $customer->check_in;
        $customer->check_out = $checkOut ?: $customer->check_out;
        $customer->save();

        return $customer;
    }

    private function resolveService(string $value): Service
    {
        return is_numeric($value)
            ? Service::findOrFail($value)
            : Service::firstOrCreate(['name' => $value], ['duration_minutes' => 60, 'is_active' => true]);
    }

    private function resolveStaff(string $value): StaffMember
    {
        if (is_numeric($value)) {
            return StaffMember::findOrFail($value);
        }

        $existing = StaffMember::where('name', $value)->first()
            ?? StaffMember::where('name', 'like', $value.'%')->orderBy('id')->first();
        if ($existing) {
            return $existing;
        }

        $colors = ['#9a7abe', '#d39479', '#72a58f', '#7195b5'];
        $index = StaffMember::count() % count($colors);

        return StaffMember::firstOrCreate(
            ['name' => $value],
            ['color' => $colors[$index], 'is_active' => true],
        );
    }

    private function validateCustomer(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'id' => ['nullable', 'string', 'max:80'],
            'folio' => ['nullable', 'string', 'max:255', Rule::unique('customers', 'folio')->ignore($customer?->id)],
            'name' => ['required', 'string', 'max:255'],
            'checkIn' => ['nullable', 'date'],
            'checkOut' => ['nullable', 'date'],
        ]);
    }

    private function customerAttributes(array $data): array
    {
        return [
            'folio' => $data['folio'] ?? null,
            'name' => $data['name'],
            'check_in' => $data['checkIn'] ?? null,
            'check_out' => $data['checkOut'] ?? null,
        ];
    }

    private function validateService(Request $request, ?Service $service = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('services', 'name')->ignore($service?->id)],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function validateStaff(Request $request, ?StaffMember $staff = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('staff_members', 'name')->ignore($staff?->id)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function appointmentData(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'customerId' => $appointment->customer_id,
            'date' => $appointment->date->format('Y-m-d'),
            'start' => substr($appointment->start_time, 0, 5),
            'end' => substr($appointment->end_time, 0, 5),
            'service' => (string) ($appointment->service_id ?? $appointment->service_name),
            'serviceName' => $appointment->service_name,
            'staff' => (string) ($appointment->staff_member_id ?? $appointment->staff_name),
            'staffName' => $appointment->staff_name,
            'staffColor' => $appointment->staff_color,
            'customer' => $appointment->customer_name,
            'folio' => $appointment->folio,
            'room' => $appointment->room,
            'voucher' => $appointment->voucher,
            'checkIn' => $appointment->check_in?->format('Y-m-d'),
            'checkOut' => $appointment->check_out?->format('Y-m-d'),
        ];
    }

    private function customerData(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'folio' => $customer->folio,
            'name' => $customer->name,
            'checkIn' => $customer->check_in?->format('Y-m-d'),
            'checkOut' => $customer->check_out?->format('Y-m-d'),
        ];
    }

    private function serviceData(Service $service): array
    {
        return [
            'id' => (string) $service->id,
            'name' => $service->name,
            'durationMinutes' => $service->duration_minutes,
            'isActive' => $service->is_active,
        ];
    }

    private function staffData(StaffMember $staff): array
    {
        return [
            'id' => (string) $staff->id,
            'name' => $staff->name,
            'color' => $staff->color,
            'isActive' => $staff->is_active,
        ];
    }

    private function minutesFromTime(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }
}
