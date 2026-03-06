<?php

namespace App\Model;

use Illuminate\Foundation\Auth\User as Authenticatable;


class Village extends Authenticatable
{
    
    protected $fillable = [
        'name',
        'status',
    ];

    
}
