<?php

namespace App\Model;

use App\CPU\Helpers;
use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    public function membership_benefit(){
        return $this->belongsTo(MembershipBenefit::class,'membership_benefit_id');
    }
    
    public function branch(){
        return $this->belongsTo(Branch::class,'branch_id');
    }
}
