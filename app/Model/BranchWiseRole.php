<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class BranchWiseRole extends Model
{
    protected $casts = [
        'status'     => 'integer',

        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    public function scopeActive($query)
    {
        return $query->where('status', '=', 1);
    }
    
    public function role(){
        return $this->belongsTo(BranchWiseRole::class,'id','branch_id');
    }
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
