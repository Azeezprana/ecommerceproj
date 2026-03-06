<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformFeeSettings extends Model
{
    protected $table = 'platform_fee_settings';

    protected $fillable = [
        'branch_id',
        'platform_percentage',
        'status'
    ];
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
