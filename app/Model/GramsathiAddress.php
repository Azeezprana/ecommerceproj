<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class GramsathiAddress extends Model
{
    protected $table = 'gramsathi_addresses';
    protected $guarded = [];
    protected $casts = [
        'customer_id' => 'integer',
        'is_billing' => 'integer',
    ];
}
