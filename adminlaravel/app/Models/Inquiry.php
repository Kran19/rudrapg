<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'branch_id',
        'prospect_name',
        'phone',
        'source',
        'inquiry_at',
        'next_follow_up_at',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'inquiry_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function followUps()
    {
        return $this->hasMany(InquiryFollowUp::class)->latest('followed_up_at');
    }
}
