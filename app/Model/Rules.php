<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Rules extends Model
{
    
    public $timestamps = false;
    
    protected $fillable = ['name', 'type'];

    public function conditions()
    {
        return $this->hasMany(RuleConditions::class, 'rule_id');
    }
}
