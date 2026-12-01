<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'customer_id',
        'service_id',
        'staff_member_id',
        'customer_name',
        'service_name',
        'staff_name',
        'staff_color',
        'date',
        'start_time',
        'end_time',
        'folio',
        'room',
        'voucher',
        'check_in',
        'check_out',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'check_in' => 'date:Y-m-d',
            'check_out' => 'date:Y-m-d',
        ];
    }
}
