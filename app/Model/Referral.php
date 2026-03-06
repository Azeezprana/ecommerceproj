<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    protected $table = 'referrals'; // Ensure correct table name

    protected $fillable = [
        'referrer_user_id',
        'referee_user_id',
        'referral_code',
        'reward_type',
        'reward_value',
    ];

    protected $casts = [
        'referrer_user_id' => 'integer',
        'referee_user_id'  => 'integer',
        'referral_code'    => 'string',
        'reward_type'      => 'string',
        'reward_value'     => 'string',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];
}
