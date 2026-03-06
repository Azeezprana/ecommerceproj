<?php

namespace App\Model;


use App\User;
use Illuminate\Database\Eloquent\Model;

class AdcbWalletPaymentTransactions extends Model
{
    protected $casts = [
        
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
   

}
