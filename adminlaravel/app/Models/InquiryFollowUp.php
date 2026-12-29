<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InquiryFollowUp extends Model
{
    protected $fillable = [
        'inquiry_id',
        'followed_up_at',
        'next_follow_up_at',
        'status',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'followed_up_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
    ];

    public function inquiry()
    {
        return $this->belongsTo(Inquiry::class);
    }
}
