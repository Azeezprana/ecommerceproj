<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $fillable = [
        'branch_id',
        'area_name',
        'latitude',
        'longitude',
        'coverage',
        'status',
    ];

    /**
     * Area belongs to Branch
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
