<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class AdminActivityLog extends Model
{
    protected $table = 'admin_activity_logs';

    protected $fillable = [
        'admin_id',
        'action',
        'module',
        'description',
        'ip_address'
    ];
}
