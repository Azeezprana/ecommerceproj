<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CorporateUser extends Model
{
    use HasFactory;

    protected $table = 'corporate_users';

    protected $primaryKey = 'id';
    
    // Enable Laravel's automatic timestamps
    public $timestamps = true;

    protected $fillable = [
        'customer_id',
        'corporate_id',
        'corporate_name',
    ];

    // Optional relationships
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function corporate()
    {
        return $this->belongsTo(CorporateCoupon::class, 'corporate_id');
    }
}
