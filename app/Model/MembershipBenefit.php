<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipBenefit extends Model
{
    use HasFactory;

    protected $fillable = ['branch_id', 'seller_id', 'membership_type', 'description', 'benefit_type', 'cashback_type', 'cashback_amount','is_active'];
     
     
    public function memberships()
    {
        return $this->hasMany(Membership::class, 'membership_benefit_id');
    }

}
