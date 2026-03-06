<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class NotifyMe extends Model
{
    // Explicit table name
    protected $table = 'notify_me';

    // Allow mass assignment for these fields
    protected $fillable = [
        'product_id',
        'customer_id',
        'variant_skucode',
        'notified'
    ]; 
    public $timestamps = true;  
}