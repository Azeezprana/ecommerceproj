<?php

namespace App\Model;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class PickerMan extends Authenticatable
{
    use Notifiable;

    public function orders(){
        return $this->hasMany(Order::class,'picker_man_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
    
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }





}
