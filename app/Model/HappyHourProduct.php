<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class HappyHourProduct extends Model
{ 
    protected $table = 'happy_hours_products';
 
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function happy_hours_deal(){
        return $this->belongsTo(HappyHour::class)->where(['deal_type'=>'happy_hours','status'=>1]);
    }
    
    public function happyHour()
    {
        return $this->belongsTo(HappyHour::class);
    }

    public function feature_deal(){
        return $this->belongsTo(HappyHour::class, 'happy_hour_id', 'id')->where(['deal_type'=>'feature_deal','status'=>1]);
    }
}
