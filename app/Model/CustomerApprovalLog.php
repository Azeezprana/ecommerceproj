<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CustomerApprovalLog extends Model
{
    // The table associated with the model
    protected $table = 'customer_approval_logs';

    // The attributes that are mass assignable
    protected $fillable = [
        'user_id', 
        'action', 
        'remarks'
    ];

    // The timestamps are enabled by default, but if not, you can disable them like so
    // public $timestamps = false;

    /**
     * Relationship to User
     * If you want to get the user who was approved/rejected
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
