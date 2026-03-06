<?php

namespace App\Model;

use App\CPU\Helpers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class Brand extends Model
{

    protected $casts = [
        'status' => 'integer',
        'brand_products_count' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function scopeActive(){
        return $this->where('status',1);
    }

    public function brandProducts()
    {
        return $this->hasMany(Product::class)->active();
    }
    
    public function branchProducts()
    {
        return $this->hasMany(Product::class, 'brand_id', 'id')
            ->where('branch_id', session()->get('branch_id') ?? 1)
            ->active();
    }

    public function brandAllProducts(){
        return $this->hasMany(Product::class);
    }

    public function translations()
    {
        return $this->morphMany('App\Model\Translation', 'translationable');
    }

    public function getNameAttribute($name)
    {
        if (strpos(url()->current(), '/admin') || strpos(url()->current(), '/seller')) {
            return $name;
        }

        return $this->translations[0]->value??$name;
    }

    public function getDefaultNameAttribute()
    {
        return $this->translations[0]->value ?? $this->name;
    }

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope('translate', function (Builder $builder) {
            $builder->with(['translations' => function ($query) {
                if (strpos(url()->current(), '/api')){
                    return $query->where('locale', App::getLocale());
                }else{
                    return $query->where('locale', Helpers::default_lang());
                }
            }]);
        });
    }
    
    // Brand.php
    public function orderDetails()
    {
        return $this->hasManyThrough(
            OrderDetail::class,
            Product::class, 
            'brand_id',
            'product_id', 
            'id', 
            'id' 
        );
    }
}
