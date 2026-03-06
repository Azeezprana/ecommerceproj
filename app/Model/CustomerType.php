<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CustomerType extends Model
{
    protected $fillable = [
        'customer_type',
        'status'
    ];
    
    public function scopeActive($query)
    {
        return $query->where('status', '=', 1);
    }
}
