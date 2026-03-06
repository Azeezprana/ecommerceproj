<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class RuleConditions extends Model
{
    
    public $timestamps = false;

    protected $fillable = ['rule_id', 'field_name', 'operator', 'value'];

    public function rule()
    {
        return $this->belongsTo(Rules::class, 'rule_id');
    }
}
