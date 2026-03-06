<?php

namespace App\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeletedFreeProduct extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'deleted_free_products';
    protected $fillable = ['customer_id', 'product_id', 'promo_id'];
}