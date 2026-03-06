<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class TimeSlot extends Model
{
    protected $casts = [
        'status'     => 'integer',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    protected $fillable = ['start_time', 'end_time'];
    public function scopeActive($query)
    {
        return $query->where('status', '=', 1);
    }
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
