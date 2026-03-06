<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use App\CPU\Helpers;
use Illuminate\Support\Facades\Auth;

class Product extends Model
{
    protected $fillable = [
        // other fields...
        'refundable_status',
        'replaceable_or_exchangeable',
    ];
    protected $casts = [
        'user_id' => 'integer',
        'brand_id' => 'integer',
        'min_qty' => 'integer',
        'published' => 'integer',
        'tax' => 'float',
        'unit_price' => 'float',
        'status' => 'integer',
        'discount' => 'float',
        'current_stock' => 'integer',
        'free_shipping' => 'integer',
        'featured_status' => 'integer',
        'refundable' => 'integer',
        'featured' => 'integer',
        'flash_deal' => 'integer',
        'seller_id' => 'integer',
        'purchase_price' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'shipping_cost' => 'float',
        'multiply_qty' => 'integer',
        'temp_shipping_cost' => 'float',
        'is_shipping_cost_updated' => 'integer'
    ];

    // =================== Relationships ===================
    public function translations()
    {
        return $this->morphMany('App\Model\Translation', 'translationable');
    }

    public function stocks()
    {
        return $this->hasMany(ProductStock::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class, 'seller_id');
    }

    public function seller()
    {
        return $this->belongsTo(Seller::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function rating()
    {
        return $this->hasMany(Review::class)
            ->select(DB::raw('AVG(rating) as average, product_id'))
            ->whereNull('delivery_man_id')
            ->groupBy('product_id');
    }

    public function order_details()
    {
        return $this->hasMany(OrderDetail::class, 'product_id');
    }

    public function order_delivered()
    {
        return $this->hasMany(OrderDetail::class, 'product_id')
            ->where('delivery_status', 'delivered');
    }

    public function wish_list()
    {
        return $this->hasMany(Wishlist::class, 'product_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function flash_deal_product()
    {
        return $this->hasMany(FlashDealProduct::class);
    }

    public function happy_hours_deal_product()
    {
        return $this->hasMany(HappyHourProduct::class);
    }

    public function compare_list()
    {
        return $this->hasMany(ProductCompare::class);
    }

    public function attributes()
    {
        return $this->belongsTo(Attribute::class);
    }

    // =================== Accessors ===================
    public function getNameAttribute($name)
    {
        $currentUrl = url()->current();
        if (str_contains($currentUrl, '/admin') || str_contains($currentUrl, '/seller')) {
            return $name;
        }
    
        return $this->translations[0]->value ?? $name;
    }
    
    public function getDetailsAttribute($detail)
    {
        $currentUrl = url()->current();
        if (str_contains($currentUrl, '/admin') || str_contains($currentUrl, '/seller')) {
            return $detail;
        }
    
        return $this->translations[1]->value ?? $detail;
    }


    // =================== Scopes ===================
    // public function scopeActive($query)
    // {
    //     $digital_product_setting = Helpers::get_business_settings('digital_product');
    //     $product_type = $digital_product_setting ? ['digital','physical'] : ['physical'];

    //     return $query->withCount(['reviews' => function($q){
    //                 $q->where('status', 1);
    //             }])
    //             ->where('status', 1)
    //             ->where('free_product_status', 0)
    //             ->whereIn('product_type', $product_type)
    //             ->where(function($q){
    //                 $q->whereHas('brand', function($q2){
    //                     $q2->where('status',1);
    //                 })->orWhereNull('brand_id');
    //             })
    //             ->where(function($q){
    //                 $q->whereHas('seller', function($q2){
    //                     $q2->where('status','approved');
    //                 })->orWhere(function($q3){
    //                     $q3->where('added_by','admin')->where('status',1);
    //                 });
    //             });
    // }
    
    public function scopeActive($query)
    {
        $digital_product_setting = Helpers::get_business_settings('digital_product');
        $product_type = $digital_product_setting ? ['digital','physical'] : ['physical'];
    
        return $query
            ->withCount(['reviews' => function ($q) {
                $q->where('reviews.status', 1);
            }])
    
            ->where('products.status', 1)
            ->where('products.free_product_status', 0)
            ->whereIn('products.product_type', $product_type)
    
            ->where(function ($q) {
                $q->whereHas('brand', function ($q2) {
                    $q2->where('brands.status', 1);
                })->orWhereNull('products.brand_id');
            })
    
            ->where(function ($q) {
                $q->whereHas('seller', function ($q2) {
                    $q2->where('sellers.status', 'approved');
                })->orWhere(function ($q3) {
                    $q3->where('products.added_by', 'admin')
                       ->where('products.status', 1);
                });
            });
    }


    public function scopeSellerApproved($query)
    {
        return $query->whereHas('seller', function($q){
                    $q->where('status','approved');
                })->orWhere(function($q){
                    $q->where('added_by','admin')->where('status',1);
                });
    }

    public function scopeStatus($query)
    {
        return $query->where('featured_status', 1);
    }

    // =================== Global Scope ===================
    // protected static function boot()
    // {
    //     $startTime = microtime(true);
    //     error_log("[" . date('Y-m-d H:i:s') . "] Method boot started" . PHP_EOL, 3, storage_path('logs/product.txt'));
    //     parent::boot();
        
        

    //     static::addGlobalScope('translate', function (Builder $builder) {
    //         $builder->with([
    //             'translations' => function ($query) {
    //                 if (str_contains(url()->current(), '/api')) {
    //                     return $query->where('locale', App::getLocale());
    //                 } else {
    //                     return $query->where('locale', Helpers::default_lang());
    //                 }
    //             }
    //         ])->withCount(['reviews' => function($q){
    //             $q->where('status', 1);
    //         }]);
    //     });
        
    //     $endTime = microtime(true);
    //     $duration = round($endTime - $startTime, 4);
    //     error_log("[" . date('Y-m-d H:i:s') . "] Method boot finished in {$duration} seconds" . PHP_EOL, 3, storage_path('logs/product.txt'));
    // }
    
    protected static function boot()
    {
        $requestId = uniqid('req_', true);  // Generate unique request ID per request
    
        $startTime = microtime(true);
        error_log("[$requestId] [" . date('Y-m-d H:i:s') . "] Method boot started" . PHP_EOL, 3, storage_path('logs/product.txt'));
    
        parent::boot();
    
        static::addGlobalScope('translate', function (Builder $builder) use ($requestId) {
            $builder->with([
                'translations' => function ($query) {
                    if (str_contains(url()->current(), '/api')) {
                        return $query->where('locale', App::getLocale());
                    } else {
                        return $query->where('locale', Helpers::default_lang());
                    }
                }
            ])->withCount(['reviews' => function($q){
                $q->where('status', 1);
            }]);
        });
    
        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 4);
    
        error_log("[$requestId] [" . date('Y-m-d H:i:s') . "] Method boot finished in {$duration} seconds" . PHP_EOL, 3, storage_path('logs/product.txt'));
    }
    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
    
    public function masterProduct()
    {
        return $this->belongsTo(Product::class, 'master_product_id');
    }

    public function branchReplicas()
    {
        return $this->hasMany(Product::class, 'master_product_id');
    }
    
    
    // public function scopeWithCustomerPrice($query, $branchId, $customerId = null)
    // {
    //     // Guest user → no joins, just return unit price
    //     if (!$customerId) {
    //         return $query->addSelect('products.*');
    //     }
    
    //     return $query
    //         ->leftJoin('customer_price_master as cpm', function ($join) use ($branchId) {
    //             $join->on('cpm.branch_id', '=', 'products.branch_id')
    //                  ->where('cpm.status', 1)
    //                  ->where('cpm.branch_id', $branchId);
    //         })
    
    //         ->leftJoin('customer_price_customers as cpc', function ($join) use ($customerId) {
    //             $join->on('cpc.master_id', '=', 'cpm.id')
    //                  ->where('cpc.customer_id', $customerId);
    //         })
    
    //         ->leftJoin('customer_individual_prices as cip', function ($join) use ($customerId) {
    //             $join->on('cip.master_id', '=', 'cpm.id')
    //                  ->on('cip.product_id', '=', 'products.id')
    //                  ->where('cip.customer_id', $customerId)
    //                  ->where('cip.is_active', 1);
    //         })
    
    //         ->addSelect([
    //             'products.*',
    //             DB::raw('COALESCE(cip.customer_sale_price, products.unit_price) as final_price')
    //         ]);
    // }
    
    // public function scopeWithCustomerPrice($query, $branchId, $customerId = null)
    // {
    //     // 👤 Guest user → no joins, no discount
    //     if (!$customerId) {
    //         return $query->addSelect([
    //             'products.*',
    //             DB::raw('products.unit_price as final_price'),
    //             DB::raw('0 as final_discount')
    //         ]);
    //     }
    
    //     return $query
    //         ->leftJoin('customer_price_master as cpm', function ($join) use ($branchId) {
    //             $join->on('cpm.branch_id', '=', 'products.branch_id')
    //                  ->where('cpm.status', 1)
    //                  ->where('cpm.branch_id', $branchId);
    //         })
    
    //         ->leftJoin('customer_price_customers as cpc', function ($join) use ($customerId) {
    //             $join->on('cpc.master_id', '=', 'cpm.id')
    //                  ->where('cpc.customer_id', $customerId);
    //         })
    
    //         ->leftJoin('customer_individual_prices as cip', function ($join) use ($customerId) {
    //             $join->on('cip.master_id', '=', 'cpm.id')
    //                  ->on('cip.product_id', '=', 'products.id')
    //                  ->where('cip.customer_id', $customerId)
    //                  ->where('cip.is_active', 1);
    //         })
    
    //         ->addSelect([
    //             'products.*',
    
    //             // ✅ Final price
    //             DB::raw('COALESCE(cip.customer_sale_price, products.unit_price) as final_price'),
    
    //             // ✅ Discount flag (true if customer price applied)
    //             DB::raw('
    //                 CASE 
    //                     WHEN cip.customer_sale_price IS NOT NULL 
    //                     THEN 1 
    //                     ELSE 0 
    //                 END as final_discount
    //             ')
    //         ]);
    // }
    
    
    // public function scopeWithCustomerPrice($query, $branchId, $customerId = null)
    // {
    //     // 👤 Guest user → no joins, no discount
    //     if (empty($customerId)) {
    //         return $query->addSelect([
    //             'products.*',
    //             DB::raw('products.unit_price as final_price'),
    //             DB::raw('0 as final_discount')
    //         ]);
    //     }
    
    //     return $query
    //         // 🔹 Customer price master (1 per branch)
    //         ->leftJoin('customer_price_master as cpm', function ($join) use ($branchId) {
    //             $join->on('cpm.branch_id', '=', 'products.branch_id')
    //                  ->where('cpm.status', 1)
    //                  ->where('cpm.branch_id', $branchId);
    //         })
    
    //         // 🔹 Ensure customer belongs to price master (1 row)
    //         ->leftJoin('customer_price_customers as cpc', function ($join) use ($customerId) {
    //             $join->on('cpc.master_id', '=', 'cpm.id')
    //                  ->where('cpc.customer_id', $customerId);
    //         })
    
    //         // 🔹 ONLY ONE PRICE PER PRODUCT (subquery prevents duplicates)
    //         ->leftJoinSub(
    //             DB::table('customer_individual_prices')
    //                 ->selectRaw('
    //                     product_id,
    //                     master_id,
    //                     MIN(customer_sale_price) as customer_sale_price
    //                 ')
    //                 ->where('customer_id', $customerId)
    //                 ->where('is_active', 1)
    //                 ->groupBy('product_id', 'master_id'),
    //             'cip',
    //             function ($join) {
    //                 $join->on('cip.master_id', '=', 'cpm.id')
    //                      ->on('cip.product_id', '=', 'products.id');
    //             }
    //         )
    
    //         ->addSelect([
    //             'products.*',
    
    //             // ✅ Final price
    //             DB::raw('COALESCE(cip.customer_sale_price, products.unit_price) as final_price'),
    
    //             // ✅ Discount flag
    //             DB::raw('
    //                 CASE 
    //                     WHEN cip.customer_sale_price IS NOT NULL 
    //                     THEN 1 
    //                     ELSE 0 
    //                 END as final_discount
    //             ')
    //         ])
    
    //         // 🔐 Prevent accidental duplication
    //         ->groupBy('products.id');
    // }
    
    public function scopeWithCustomerPrice($query, $branchId, $customerId = null)
    {
        // Guest user
        if (empty($customerId)) {
            return $query->addSelect([
                'products.*',
                DB::raw('products.unit_price AS final_price'),
                DB::raw('0 AS final_discount'),
            ]);
        }
    
        return $query->addSelect([
            'products.*',
    
            // ✅ Price fallback GUARANTEED
            DB::raw("
                COALESCE(
                    (
                        SELECT cip.customer_sale_price
                        FROM customer_individual_prices cip
                        WHERE cip.product_id = products.id
                          AND cip.customer_id = {$customerId}
                          AND cip.is_active = 1
                        LIMIT 1
                    ),
                    products.unit_price
                ) AS final_price
            "),
    
            DB::raw("
                IF(
                    EXISTS (
                        SELECT 1
                        FROM customer_individual_prices cip
                        WHERE cip.product_id = products.id
                          AND cip.customer_id = {$customerId}
                          AND cip.is_active = 1
                    ),
                    1,
                    0
                ) AS final_discount
            "),
        ]);
    }


    
    
    

}
