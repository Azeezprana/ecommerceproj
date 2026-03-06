<?php

namespace App\Model;

use App\CPU\Helpers;
use App\Model\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class OrderValuePromo extends Model
{
    
   protected $casts = [
        'title'        => 'string',   
            
        'status'       => 'integer',   
        'start_time'   => 'datetime',   
        'end_time'     => 'datetime',   
        'created_at'   => 'datetime',  
        'updated_at'   => 'datetime',  
        'order_value'  => 'double',     
        'order_limit'  => 'integer',   
    ];
    
    public function getProductsAttribute()
    {
        $ids = json_decode($this->product_id, true);
        return Product::whereIn('id', $ids)->get();
    }
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}

 

