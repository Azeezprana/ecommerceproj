<?php

namespace App\Model;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Branch extends Authenticatable
{
    use Notifiable;

    protected $casts = [
        'coverage' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
    
    public function scopeActive($query)
    {
        return $query->where('status', '=', 1);
    }
    
    public function products()
    {
        return $this->hasMany(Product::class, 'branch_id');
    }
    
    public function role(){
        return $this->belongsTo(BranchWiseRole::class,'id','branch_id');
    }
    
    /**
     * Branch has many Areas
     */
    public function areas()
    {
        return $this->hasMany(Area::class, 'branch_id');
    }
    
}
