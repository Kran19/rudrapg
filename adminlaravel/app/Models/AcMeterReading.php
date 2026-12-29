<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcMeterReading extends Model
{
    protected $fillable = [
        'branch_id',
        'room_id',
        'billing_month',
        'prev_reading',
        'curr_reading',
        'units',
        'rate_per_unit',
        'total_amount',
        'resident_count',
        'per_person_amount',
        'paid_amount',
        'pending_amount',
        'status',
        'recorded_by',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
