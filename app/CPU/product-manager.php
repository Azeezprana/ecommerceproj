<?php

namespace App\CPU;

use App\Model\ProductCompare;
use App\Model\Review;
use App\Model\Product;
use App\Model\OrderDetail;
use App\Model\Translation;
use App\Model\ShippingMethod;
use App\Model\Wishlist;
use \App\Model\RecentlyViewedProduct;
use Illuminate\Support\Facades\DB;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use App\Model\ShippingType;
use App\Model\CategoryShippingCost;
use Illuminate\Support\Facades\Storage;

class ProductManager
{
    public static function get_product($id, $user_id = 0)
    {
        $product = Product::find($id);
        return Product::active()->withCustomerPrice($product->branch_id, $user_id)->with(['rating', 'seller.shop','tags'])->where('products.id', $id)->first();
    }

    public static function get_latest_products($limit = 10, $offset = 1, $branch_id = 1, $user_id = 0)
    {
        $paginator = Product::query()
            ->withCustomerPrice($branch_id, $user_id)
            ->active()
            ->with([
                'rating',
                'tags',
                'seller.shop'
            ])
            ->where('products.branch_id', $branch_id)
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->latest('products.id')
            ->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $paginator->items(),
        ];
    }

    public static function get_featured_products($limit = 10, $offset = 1, $branch_id = 1, $user_id = 0)
    {
        if (!$branch_id) {
            $branch_id = 1;
        }
    
        $paginator = Product::query()
            ->withCustomerPrice($branch_id, $user_id)
            ->active()
            ->with([
                'rating',
                'tags'
            ])
            ->where('products.featured', 1)
            ->where('products.branch_id', $branch_id)
            ->withCount(['order_details'])
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->orderBy('order_details_count', 'DESC')
            ->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $paginator->items(),
        ];
    }

    public static function get_top_rated_products($limit = 10, $offset = 1, $branch_id = 1, $user_id = 0)
    {
        $branch_id = $branch_id ?? 1;
    
        $paginator = Product::query()
            ->withCustomerPrice($branch_id, $user_id)
            ->active()
            ->with([
                'rating',
                'tags'
            ])
            ->where('products.branch_id', $branch_id)
            ->withCount(['reviews'])
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->orderBy('reviews_count', 'DESC')
            ->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $paginator->items(),
        ];
    }

    
    // public static function get_recent_order_products($limit = 10, $offset = 1, $user_id)
    // {
        
    //     $products = Product::with(['reviews'])
    //     ->active()
    //         ->whereIn('id', function ($query) use ($user_id) {
    //             $query->select('product_id')
    //                 ->from('order_details')
    //                 ->where('customer_id', $user_id);
    //         })
    //     ->withCount(['order_details'])
    //     ->orderByRaw('(current_stock > 0) DESC')
    //     ->orderBy('order_details_count', 'DESC')
    //     ->get(); // ✅ get all instead of paginate()
            
    //      return [
    //             'total_size' => $products->count(),
    //             'limit' => $products->count(), // optional, for consistency
    //             'offset' => 1, // optional
    //             'products' => $products,
    //         ];
    // }
    
    
    public static function get_recent_order_products($limit = 10, $offset = 1, $user_id = 0, $branch_id = 1)
    {
        $products = Product::query()
            ->withCustomerPrice($branch_id, $user_id)
            ->active()
            ->with(['reviews'])
            ->where('products.branch_id', $branch_id)
            ->whereIn('products.id', function ($query) use ($user_id) {
                $query->select('product_id')
                    ->from('order_details')
                    ->where('customer_id', $user_id);
            })
            ->withCount(['order_details'])
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->orderBy('order_details_count', 'DESC')
            ->get();
    
        return [
            'total_size' => $products->count(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $products,
        ];
    }



    public static function get_best_selling_products($limit = 10, $offset = 1, $branch_id = 1, $user_id = 0)
    {
        $paginator = OrderDetail::query()
            ->select('product_id', DB::raw('COUNT(product_id) as count'))
            ->whereHas('product', function ($query) use ($branch_id, $user_id) {
                $query->active()
                      ->where('products.branch_id', $branch_id)
                      ->withCustomerPrice($branch_id, $user_id);
            })
            ->groupBy('product_id')
            ->orderByRaw('(MAX(products.current_stock) > 0) DESC')
            ->orderBy('count', 'DESC')
            ->with([
                'product' => function ($query) use ($branch_id, $user_id) {
                    $query->active()
                          ->where('products.branch_id', $branch_id)
                          ->withCustomerPrice($branch_id, $user_id)
                          ->with('rating');
                }
            ])
            ->paginate($limit, ['*'], 'page', $offset);
    
        $data = [];
        foreach ($paginator as $order) {
            if ($order->product) {
                $data[] = $order->product;
            }
        }
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $data,
        ];
    }


    public static function get_related_products($product_id, $branch_id =1, $user_id = 0)
    {
        $product = Product::find($product_id);
    
        if (!$product) {
            return collect(); // safe fallback
        }
    
        return Product::query()
            ->active()
            ->with(['rating', 'tags'])
            ->withCustomerPrice($branch_id, $user_id)
            ->where('products.branch_id', $branch_id)
            ->where('products.category_ids', $product->category_ids)
            ->where('products.id', '!=', $product->id)
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->limit(10)
            ->get();
    }


    // public static function search_products($name, $category='all', $limit = 10, $offset = 1)
    // {
    //     /*$key = explode(' ', $name);*/
    //     $key = [base64_decode($name)];

    //     $paginator = Product::active()->with(['rating','tags'])->where(function ($q) use ($key) {
    //         foreach ($key as $value) {
    //             $q->orWhere('name', 'like', "%{$value}%")
    //             ->orWhereHas('tags',function($query)use($key){
    //                 $query->where(function($q)use($key){
    //                     foreach ($key as $value) {
    //                         $q->where('tag', 'like', "%{$value}%");
    //                     }
    //                 });
    //             });
    //         }
    //     });

    //     if (isset($category) && $category != 'all') {
    //         $products = $paginator->get();
    //         $product_ids = [];
    //         foreach ($products as $product) {
    //             foreach (json_decode($product['category_ids'], true) as $category_id) {
    //                 if ($category_id['id'] == $category) {
    //                     array_push($product_ids, $product['id']);
    //                 }
    //             }
    //         }
    //         $query = $paginator->whereIn('id', $product_ids);
    //     }else{
    //         $query = $paginator;
    //     }

    //     $fetched = $query->paginate($limit, ['*'], 'page', $offset);

    //     return [
    //         'total_size' => $fetched->total(),
    //         'limit' => (int)$limit,
    //         'offset' => (int)$offset,
    //         'products' => $fetched->items()
    //     ];
    // }
    
    // public static function search_products(
    //     $name,
    //     $category = 'all',
    //     $limit = 10,
    //     $offset = 1,
    //     $branchId,
    //     $user_id = 0
    // ) {
    //     // Decode search key
    //     $key = [base64_decode($name)];
    
    //     $paginator = Product::query()
    //         ->active()
    //         ->withCustomerPrice($branchId, $user_id)
    //         ->with(['rating', 'tags'])
    //         ->where('products.branch_id', $branchId)
    //         ->where(function ($q) use ($key) {
    //             foreach ($key as $value) {
    //                 $q->orWhere('products.name', 'like', "%{$value}%")
    //                   ->orWhereHas('tags', function ($query) use ($value) {
    //                       $query->where('tag', 'like', "%{$value}%");
    //                   });
    //             }
    //         });
    
    //     // Category filter (keeping your logic)
    //     if (isset($category) && $category !== 'all') {
    //         $products = $paginator->get();
    //         $product_ids = [];
    
    //         foreach ($products as $product) {
    //             $categoryIds = json_decode($product->category_ids, true) ?? [];
    //             foreach ($categoryIds as $cat) {
    //                 if (($cat['id'] ?? null) == $category) {
    //                     $product_ids[] = $product->id;
    //                 }
    //             }
    //         }
    
    //         $query = $paginator->whereIn('products.id', $product_ids);
    //     } else {
    //         $query = $paginator;
    //     }
    
    //     $fetched = $query->paginate($limit, ['*'], 'page', $offset);
    
    //     return [
    //         'total_size' => $fetched->total(),
    //         'limit'      => (int) $limit,
    //         'offset'     => (int) $offset,
    //         'products'   => $fetched->items(),
    //     ];
    // }
    
    public static function search_products(
        $name,
        $category = 'all',
        $limit = 10,
        $offset = 1,
        $branchId = 1,
        $user_id = 0
    ) {
        // Decode search keyword
        $keyword = trim(base64_decode($name));
    
        // 🔹 Admin-controlled search mode
        $searchMode = Helpers::get_business_settings('product_search_mode') ?? 0;
    
        $pattern = $searchMode == 1
            ? "{$keyword}%"
            : "%{$keyword}%";
    
        $paginator = Product::query()
            ->active()
            ->withCustomerPrice($branchId, $user_id)
            ->with(['rating', 'tags'])
            ->where('products.branch_id', $branchId)
            ->where(function ($q) use ($pattern) {
                $q->where('products.name', 'like', $pattern)
                  ->orWhereHas('tags', function ($query) use ($pattern) {
                      $query->where('tag', 'like', $pattern);
                  });
            });
    
        /* -----------------------------
         | CATEGORY FILTER
         |------------------------------ */
        if (isset($category) && $category !== 'all') {
            $products = $paginator->get();
            $product_ids = [];
    
            foreach ($products as $product) {
                $categoryIds = json_decode($product->category_ids, true) ?? [];
    
                foreach ($categoryIds as $cat) {
                    if (($cat['id'] ?? null) == $category) {
                        $product_ids[] = $product->id;
                        break;
                    }
                }
            }
    
            $query = $paginator->whereIn('products.id', $product_ids);
        } else {
            $query = $paginator;
        }
    
        /* -----------------------------
         | PAGINATION
         |------------------------------ */
        //$fetched = $query->paginate($limit, ['*'], 'page', $offset);
        $fetched = $query->get();
    
        return [
            'total_size' => $fetched->count(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $fetched,
        ];
    }


    
    // public static function search_products_web($name, $category='all', $limit = 10, $offset = 1)
    // {

    //     $key = explode(' ', $name);
    //     $key = [$name];
    //     $paginator = Product::active()->with(['rating','tags'])->where(function ($q) use ($key) {
    //         foreach ($key as $value) {
    //             $q->orWhere('name', 'like', "%{$value}%")
    //                 ->orWhereHas('tags',function($query)use($value){
    //                     $query->where('tag', 'like', "%{$value}%");
    //                 });
    //         }
    //     });

    //     if (isset($category) && $category != 'all') {
    //         $products = $paginator->get();
    //         $product_ids = [];
    //         foreach ($products as $product) {
    //             foreach (json_decode($product['category_ids'], true) as $category_id) {
    //                 if ($category_id['id'] == $category) {
    //                     array_push($product_ids, $product['id']);
    //                 }
    //             }
    //         }
    //         $query = $paginator->whereIn('id', $product_ids);
    //     }else{
    //         $query = $paginator;
    //     }

    //     $fetched = $query->paginate($limit, ['*'], 'page', $offset);

    //     return [
    //         'total_size' => $fetched->total(),
    //         'limit' => (int)$limit,
    //         'offset' => (int)$offset,
    //         'products' => $fetched->items()
    //     ];
    // }
    
    // public static function search_products_web(
    //     $name,
    //     $category = 'all',
    //     $limit = 10,
    //     $offset = 1,
    //     $user_id = 0
    // ) {
    //     $key = [$name];
    //     $branch_id = session()->get('branch_id') ?? 1;
    //     $user_id = auth('customer')->check() ? auth('customer')->id() : $user_id;
    //     $products = Product::query()
    //         ->active()
    //         ->withCustomerPrice($branch_id, $user_id)
    //         ->with(['rating', 'tags'])
    //         ->where('products.branch_id', $branch_id)
    //         ->where(function ($q) use ($key) {
    //             foreach ($key as $value) {
    //                 $q->orWhere('products.name', 'like', "%{$value}%")
    //                   ->orWhereHas('tags', function ($query) use ($value) {
    //                       $query->where('tag', 'like', "%{$value}%");
    //                   });
    //             }
    //         })
    
    //         // ⭐ Prioritize tag matches
    //         ->withCount([
    //             'tags as tag_match_count' => function ($query) use ($key) {
    //                 $query->where(function ($q2) use ($key) {
    //                     foreach ($key as $value) {
    //                         $q2->orWhere('tag', 'like', "%{$value}%");
    //                     }
    //                 });
    //             }
    //         ])
    //         ->orderByDesc('tag_match_count');
    
    //     // Category filter (kept same logic)
    //     if ($category !== 'all') {
    //         $product_ids = [];
    
    //         foreach ($products->get() as $product) {
    //             $categoryIds = json_decode($product->category_ids, true) ?? [];
    //             foreach ($categoryIds as $cat) {
    //                 if (($cat['id'] ?? null) == $category) {
    //                     $product_ids[] = $product->id;
    //                     break;
    //                 }
    //             }
    //         }
    
    //         $products = $products->whereIn('products.id', $product_ids);
    //     }
    
    //     $fetched = $products->paginate($limit, ['*'], 'page', $offset);
    
    //     return [
    //         'total_size' => $fetched->total(),
    //         'limit'      => (int) $limit,
    //         'offset'     => (int) $offset,
    //         'products'   => $fetched->items(),
    //     ];
    // }
    
    public static function search_products_web(
        $name,
        $category = 'all',
        $limit = 10,
        $offset = 1,
        $user_id = 0
    ) {
        $branch_id = session()->get('branch_id') ?? 1;
        $user_id   = auth('customer')->check() ? auth('customer')->id() : $user_id;
    
        // 🔹 Admin-controlled search mode
        // 0 = contains, 1 = starts_with
        $searchMode = Helpers::get_business_settings('product_search_mode') ?? 0;
    
        $pattern = $searchMode == 1
            ? "{$name}%"
            : "%{$name}%";
    
        $products = Product::query()
            ->active()
            ->withCustomerPrice($branch_id, $user_id)
            ->with(['rating', 'tags'])
            ->where('products.branch_id', $branch_id)
    
            // 🔍 NAME + TAG SEARCH
            ->where(function ($q) use ($pattern) {
                $q->where('products.name', 'like', $pattern)
                  ->orWhereHas('tags', function ($query) use ($pattern) {
                      $query->where('tag', 'like', $pattern);
                  });
            })
    
            // ⭐ PRIORITIZE TAG MATCHES
            ->withCount([
                'tags as tag_match_count' => function ($query) use ($pattern) {
                    $query->where('tag', 'like', $pattern);
                }
            ])
            ->orderByDesc('tag_match_count');
    
        /* -----------------------------
         | CATEGORY FILTER
         |------------------------------ */
        if ($category !== 'all') {
            $productIds = [];
    
            foreach ($products->get() as $product) {
                $categoryIds = json_decode($product->category_ids, true) ?? [];
    
                foreach ($categoryIds as $cat) {
                    if (($cat['id'] ?? null) == $category) {
                        $productIds[] = $product->id;
                        break;
                    }
                }
            }
    
            $products = $products->whereIn('products.id', $productIds);
        }
    
        $fetched = $products->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $fetched->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $fetched->items(),
        ];
    }



    // public static function translated_product_search(
    //     $name,
    //     $category = 'all',
    //     $limit = 10,
    //     $offset = 1,
    //     $branchId,
    //     $user_id = 0
    // ) {
    //     $name = base64_decode($name);
    
    //     // Get translated product IDs
    //     $translatedProductIds = Translation::where('translationable_type', 'App\Model\Product')
    //         ->where('key', 'name')
    //         ->where('value', 'like', "%{$name}%")
    //         ->pluck('translationable_id');
    
    //     $paginator = Product::query()
    //         ->active()
    //         ->withCustomerPrice($branchId, $user_id)
    //         ->with('tags')
    //         ->whereIn('products.id', $translatedProductIds)
    //         ->where('products.branch_id', $branchId);
    
    //     // Category filter (same logic, safer)
    //     if ($category !== 'all') {
    //         $filteredIds = [];
    
    //         foreach ($paginator->get() as $product) {
    //             $categoryIds = json_decode($product->category_ids, true) ?? [];
    //             foreach ($categoryIds as $cat) {
    //                 if (($cat['id'] ?? null) == $category) {
    //                     $filteredIds[] = $product->id;
    //                     break;
    //                 }
    //             }
    //         }
    
    //         $paginator->whereIn('products.id', $filteredIds);
    //     }
    
    //     $fetched = $paginator->paginate($limit, ['*'], 'page', $offset);
    
    //     return [
    //         'total_size' => $fetched->total(),
    //         'limit'      => (int) $limit,
    //         'offset'     => (int) $offset,
    //         'products'   => $fetched->items(),
    //     ];
    // }
    
    public static function translated_product_search(
        $name,
        $category = 'all',
        $limit = 10,
        $offset = 1,
        $branchId = 1,
        $user_id = 0
    ) {
        // Decode search keyword
        $keyword = trim(base64_decode($name));
    
        // 🔹 Admin-controlled search mode
        $searchMode = Helpers::get_business_settings('product_search_mode') ?? 0;
    
        $pattern = $searchMode == 1
            ? "{$keyword}%"
            : "%{$keyword}%";
    
        /* -----------------------------
         | TRANSLATION MATCH
         |------------------------------ */
        $translatedProductIds = Translation::where(
                'translationable_type',
                'App\Model\Product'
            )
            ->where('key', 'name')
            ->where('value', 'like', $pattern)
            ->pluck('translationable_id');
    
        /* -----------------------------
         | BASE PRODUCT QUERY
         |------------------------------ */
        $paginator = Product::query()
            ->active()
            ->withCustomerPrice($branchId, $user_id)
            ->with('tags')
            ->where('products.branch_id', $branchId)
            ->whereIn('products.id', $translatedProductIds);
    
        /* -----------------------------
         | CATEGORY FILTER
         |------------------------------ */
        if ($category !== 'all') {
            $filteredIds = [];
    
            foreach ($paginator->get() as $product) {
                $categoryIds = json_decode($product->category_ids, true) ?? [];
    
                foreach ($categoryIds as $cat) {
                    if (($cat['id'] ?? null) == $category) {
                        $filteredIds[] = $product->id;
                        break;
                    }
                }
            }
    
            $paginator->whereIn('products.id', $filteredIds);
        }
    
        /* -----------------------------
         | PAGINATION
         |------------------------------ */
        $fetched = $paginator->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $fetched->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $fetched->items(),
        ];
    }



    // public static function translated_product_search_web(
    //     $name,
    //     $category = 'all',
    //     $limit = 10,
    //     $offset = 1,
    //     $user_id = 0
    // ) {
    //     $branch_id = session()->get('branch_id') ?? 1;
    //     $user_id = auth('customer')->check() ? auth('customer')->id() : $user_id;
    //     // Search key
    //     $key = [$name];
    
    //     // Get translated product IDs
    //     $translatedProductIds = Translation::where('translationable_type', 'App\Model\Product')
    //         ->where('key', 'name')
    //         ->where(function ($q) use ($key) {
    //             foreach ($key as $value) {
    //                 $q->orWhere('value', 'like', "%{$value}%");
    //             }
    //         })
    //         ->pluck('translationable_id');
    
    //     // Base query
    //     $paginator = Product::query()
    //         ->active()
    //         ->withCustomerPrice($branch_id, $user_id)
    //         ->with('tags')
    //         ->where('products.branch_id', $branch_id)
    //         ->whereIn('products.id', $translatedProductIds);
    
    //     // Category filter (same logic, safer)
    //     if ($category !== 'all') {
    //         $filteredIds = [];
    
    //         foreach ($paginator->get() as $product) {
    //             $categoryIds = json_decode($product->category_ids, true) ?? [];
    //             foreach ($categoryIds as $cat) {
    //                 if (($cat['id'] ?? null) == $category) {
    //                     $filteredIds[] = $product->id;
    //                     break;
    //                 }
    //             }
    //         }
    
    //         $paginator->whereIn('products.id', $filteredIds);
    //     }
    
    //     $fetched = $paginator->paginate($limit, ['*'], 'page', $offset);
    
    //     return [
    //         'total_size' => $fetched->total(),
    //         'limit'      => (int) $limit,
    //         'offset'     => (int) $offset,
    //         'products'   => $fetched->items(),
    //     ];
    // }
    
    public static function translated_product_search_web(
        $name,
        $category = 'all',
        $limit = 10,
        $offset = 1,
        $user_id = 0
    ) {
        $branch_id = session()->get('branch_id') ?? 1;
        $user_id   = auth('customer')->check() ? auth('customer')->id() : $user_id;
    
        // 🔹 Admin search mode
        // 0 = contains, 1 = starts_with
        $searchMode = Helpers::get_business_settings('product_search_mode') ?? 0;
    
        $pattern = $searchMode == 1
            ? "{$name}%"
            : "%{$name}%";
    
        /* --------------------------------
         | GET TRANSLATED PRODUCT IDS
         |--------------------------------- */
        $translatedProductIds = Translation::where(
                'translationable_type',
                'App\Model\Product'
            )
            ->where('key', 'name')
            ->where('value', 'like', $pattern)
            ->pluck('translationable_id');
    
        /* --------------------------------
         | BASE PRODUCT QUERY
         |--------------------------------- */
        $products = Product::query()
            ->active()
            ->withCustomerPrice($branch_id, $user_id)
            ->with(['tags'])
            ->where('products.branch_id', $branch_id)
            ->whereIn('products.id', $translatedProductIds);
    
        /* --------------------------------
         | CATEGORY FILTER (UNCHANGED LOGIC)
         |--------------------------------- */
        if ($category !== 'all') {
            $filteredIds = [];
    
            foreach ($products->get() as $product) {
                $categoryIds = json_decode($product->category_ids, true) ?? [];
    
                foreach ($categoryIds as $cat) {
                    if (($cat['id'] ?? null) == $category) {
                        $filteredIds[] = $product->id;
                        break;
                    }
                }
            }
    
            $products->whereIn('products.id', $filteredIds);
        }
    
        /* --------------------------------
         | PAGINATION
         |--------------------------------- */
        $fetched = $products->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $fetched->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $fetched->items(),
        ];
    }



    public static function product_image_path($image_type)
    {
        $path = '';
        if ($image_type == 'thumbnail') {
            $path = asset('storage/app/public/product/thumbnail');
        } elseif ($image_type == 'product') {
            $path = asset('storage/app/public/product');
        }
        return $path;
    }

    public static function get_product_review($id)
    {
        $reviews = Review::where('product_id', $id)
            ->where('status', 1)->get();
        return $reviews;
    }

    public static function get_rating($reviews)
    {
        $rating5 = 0;
        $rating4 = 0;
        $rating3 = 0;
        $rating2 = 0;
        $rating1 = 0;
        foreach ($reviews as $key => $review) {
            if ($review->rating == 5) {
                $rating5 += 1;
            }
            if ($review->rating == 4) {
                $rating4 += 1;
            }
            if ($review->rating == 3) {
                $rating3 += 1;
            }
            if ($review->rating == 2) {
                $rating2 += 1;
            }
            if ($review->rating == 1) {
                $rating1 += 1;
            }
        }
        return [$rating5, $rating4, $rating3, $rating2, $rating1];
    }

    public static function get_overall_rating($reviews)
    {
        $totalRating = count($reviews);
        $rating = 0;
        foreach ($reviews as $key => $review) {
            $rating += $review->rating;
        }
        if ($totalRating == 0) {
            $overallRating = 0;
        } else {
            $overallRating = number_format($rating / $totalRating, 2);
        }

        return [$overallRating, $totalRating];
    }

    public static function get_shipping_methods($product)
    {
        if ($product['added_by'] == 'seller') {
            $methods = ShippingMethod::where(['creator_id' => $product['user_id']])->where(['status' => 1])->get();
            if ($methods->count() == 0) {
                $methods = ShippingMethod::where(['creator_type' => 'admin'])->where(['status' => 1])->get();
            }
        } else {
            $methods = ShippingMethod::where(['creator_type' => 'admin'])->where(['status' => 1])->get();
        }

        return $methods;
    }

    public static function get_seller_products($seller_id, $request)
    {
        $limit     = $request['limit'] ?? 10;
        $offset    = $request['offset'] ?? 1;
        $user_id   = $request['user_id'] ?? 0;
        $branch_id = $request['branch_id'] ?? (session()->get('branch_id') ?? 1);
    
        $paginator = Product::query()
            ->active()
            ->withCustomerPrice($branch_id, $user_id)
            ->with(['rating', 'tags'])
            ->where('products.branch_id', $branch_id)
            ->where('products.user_id', $seller_id)
            ->where('products.added_by', 'seller')
    
            // 🔍 Search
            ->when(!empty($request->search), function ($query) use ($request) {
                $key = explode(' ', $request->search);
                foreach ($key as $value) {
                    $query->where('products.name', 'like', "%{$value}%");
                }
            })
    
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $paginator->items(),
        ];
    }


    public static function get_seller_all_products(
        $seller_id,
        $limit = 10,
        $offset = 1,
        $branch_id = 1,
        $user_id = 0
    ) {
        $paginator = Product::query()
            ->active()
            ->withCustomerPrice($branch_id, $user_id)
            ->with(['rating', 'tags'])
            ->where('products.branch_id', $branch_id)
            ->where('products.user_id', $seller_id)
            ->where('products.added_by', 'seller')
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $paginator->items(),
        ];
    }


    public static function get_discounted_product(
        $limit = 10,
        $offset = 1,
        $branch_id = 1,
        $user_id = 0
    ) {
        $branch_id = $branch_id ?? 1;
    
        $paginator = Product::query()
            ->active()
            ->withCustomerPrice($branch_id, $user_id)
            ->with(['rating', 'tags'])
            ->where('products.branch_id', $branch_id)
            ->where('products.discount', '!=', 0)
            ->orderByRaw('(products.current_stock > 0) DESC')
            ->latest()
            ->paginate($limit, ['*'], 'page', $offset);
    
        return [
            'total_size' => $paginator->total(),
            'limit'      => (int) $limit,
            'offset'     => (int) $offset,
            'products'   => $paginator->items(),
        ];
    }

    public static function export_product_reviews($data)
    {
        $storage = [];
        foreach ($data as $item) {
            $storage[] = [
                'product' => $item->product['name'] ?? '',
                'customer' => isset($item->customer) ? $item->customer->f_name .' '. $item->customer->l_name : '' ,
                'comment' => $item->comment,
                'rating' => $item->rating
            ];
        }
        return $storage;
    }

//    public static function get_wishlist_status($data)
//    {
//        $wishlist = Wishlist::where('customer_id', Auth::guard('customer')->user()->id ?? 0)->where('product_id', $data)->first();
//        $result = $wishlist ? 1 : 0;
//        return $result;
//    }
//    public static function get_compare_list_status($data)
//    {
//        $wishlist = ProductCompare::where('user_id', Auth::guard('customer')->user()->id ?? 0)->where('product_id', $data)->first();
//        $result = $wishlist ? 1 : 0;
//        return $result;
//    }

    public static function get_user_total_product($added_by, $user_id = 0)
    {
        $total_product = Product::active()->where(['added_by'=>$added_by, 'user_id'=>$user_id])->count();
        return $total_product;
    }

    public static function get_products_rating_quantity($products)
    {
        $rating5 = 0;
        $rating4 = 0;
        $rating3 = 0;
        $rating2 = 0;
        $rating1 = 0;

        foreach ($products as $product)
        {
            $review = Review::where(['product_id'=>$product])->avg('rating');
            if($review == 5)
            {
                $rating5 += 1;
            }else if($review >= 4 && $review < 5)
            {
                $rating4 += 1;
            }else if($review >= 3 && $review < 4)
            {
                $rating3 += 1;
            }else if($review >= 2 && $review < 3)
            {
                $rating2 += 1;
            }else if($review >= 1 && $review < 2)
            {
                $rating1 += 1;
            }
        }

        return [$rating5, $rating4, $rating3, $rating2, $rating1];
    }

    public static function get_products_delivery_charge($product, $quantity)
    {
        $delivery_cost = 0;
        $shipping_model = Helpers::get_business_settings('shipping_method');
        $shipping_type = "";

        if($shipping_model == "inhouse_shipping"){
            $shipping_type = ShippingType::where(['seller_id'=>0])->first();
            if($shipping_type->shipping_type == "category_wise"){
                $cat_id = $product->category_id;
                $CategoryShippingCost = CategoryShippingCost::where(['seller_id'=>0,'category_id'=>$cat_id])->first();
                $delivery_cost = $CategoryShippingCost ?
                        ($CategoryShippingCost->multiply_qty != 0 ? ($CategoryShippingCost->cost * $quantity) : $CategoryShippingCost->cost)
                    : 0;

            }elseif($shipping_type->shipping_type == "product_wise"){
                $delivery_cost = $product->multiply_qty != 0 ? ($product->shipping_cost * $quantity) : $product->shipping_cost;
            }
        }elseif($shipping_model == "sellerwise_shipping"){

            if($product->added_by == "admin")
            {
                $shipping_type = ShippingType::where('seller_id','=',0)->first();
            }else{
                $shipping_type = ShippingType::where('seller_id','!=',0)->where(['seller_id'=>$product->user_id])->first();
            }
            if($shipping_type)
            {
                $shipping_type = $shipping_type ?? ShippingType::where('seller_id','=',0)->first();
                if($shipping_type->shipping_type == "category_wise"){
                    $cat_id = $product->category_id;
                    if($product->added_by == "admin")
                    {
                        $CategoryShippingCost = CategoryShippingCost::where(['seller_id'=>0,'category_id'=>$cat_id])->first();
                    }else{
                        $CategoryShippingCost = CategoryShippingCost::where(['seller_id'=>$product->user_id,'category_id'=>$cat_id])->first();
                    }

                    $delivery_cost = $CategoryShippingCost ?
                        ($CategoryShippingCost->multiply_qty != 0 ? ($CategoryShippingCost->cost * $quantity) : $CategoryShippingCost->cost)
                    : 0;
                }elseif($shipping_type->shipping_type == "product_wise"){
                    $delivery_cost = $product->multiply_qty != 0 ? ($product->shipping_cost * $quantity) : $product->shipping_cost;
                }
            }
        }
        $data = [
            'delivery_cost'=>$delivery_cost,
            'shipping_type'=>$shipping_type->shipping_type ?? '',
        ];
        return $data;
    }

    public static function get_colors_form_products($user_id = 0, $branch_id = 1)
    {
        $colors_merge = [];
    
        $colors_collection = Product::query()
            ->active()
            ->withCustomerPrice($branch_id, $user_id)
            ->where('products.branch_id', $branch_id)
            ->where('products.colors', '!=', '[]')
            ->pluck('products.colors')
            ->unique()
            ->toArray();
    
        foreach ($colors_collection as $color_json) {
            $color_array = json_decode($color_json, true) ?? [];
            $colors_merge = array_merge($colors_merge, $color_array);
        }
    
        return array_values(array_unique($colors_merge));
    }

    
    
    public static function updateResolvedDiscount($product)
    {
        $now = now();
    
        try {
    
            // Flash Deal
            $flashDealProduct = \App\Model\FlashDealProduct::where('product_id', $product->id)
                ->whereHas('flashDeal', function ($query) use ($now) {
                    $query->where('status', 1)
                          ->where('deal_type', 'flash_deal')
                          ->whereDate('start_date', '<=', $now)
                          ->whereDate('end_date', '>=', $now)
                          ->whereTime('temp_start_time', '<=', $now->toTimeString())
                          ->whereTime('temp_end_time', '>=', $now->toTimeString());
                })->first();
    
            if ($flashDealProduct) {
    
                $product->resolved_discount_json = json_encode([
                    'discount' => $flashDealProduct->discount,
                    'discount_type' => $flashDealProduct->discount_type == 'Amount' ? 'flat' : 'percent',
                    'max_order_qty' => $flashDealProduct->max_order_qty,
                    'start_date' => $flashDealProduct->flashDeal->start_date,
                    'end_date' => $flashDealProduct->flashDeal->end_date,
                ]);
    
                $product->save();
    
                Storage::append(
                    'logs/discount_log_' . date('Y_m_d') . '.log',
                    "[" . date('Y-m-d H:i:s') . "] Product {$product->id} → Flash Deal discount applied."
                );
    
                return;
            }
    
            // Feature Deal
            $featureDealProduct = \App\Model\FlashDealProduct::where('product_id', $product->id)
                ->whereHas('flashDeal', function ($query) use ($now) {
                    $query->where('status', 1)
                          ->where('deal_type', 'feature_deal')
                          ->whereDate('start_date', '<=', $now)
                          ->whereDate('end_date', '>=', $now)
                          ->whereTime('temp_start_time', '<=', $now->toTimeString())
                          ->whereTime('temp_end_time', '>=', $now->toTimeString());
                })->first();
    
            if ($featureDealProduct) {
    
                $product->resolved_discount_json = json_encode([
                    'discount' => $featureDealProduct->discount,
                    'discount_type' => $featureDealProduct->discount_type == 'Amount' ? 'flat' : 'percent',
                    'max_order_qty' => $featureDealProduct->max_order_qty,
                    'start_date' => $featureDealProduct->flashDeal->start_date,
                    'end_date' => $featureDealProduct->flashDeal->end_date,
                ]);
    
                $product->save();
    
                Storage::append(
                    'logs/discount_log_' . date('Y_m_d') . '.log',
                    "[" . date('Y-m-d H:i:s') . "] Product {$product->id} → Feature Deal discount applied."
                );
    
                return;
            }
    
            // Happy Hour
            $happyHourProduct = \App\Model\HappyHourProduct::where('product_id', $product->id)
                ->whereHas('happyHour', function ($query) use ($now) {
                    $query->where('status', 1)
                          ->whereDate('start_time', '<=', $now)
                          ->whereDate('end_time', '>=', $now)
                          ->whereTime('start_time', '<=', $now->toTimeString())
                          ->whereTime('end_time', '>=', $now->toTimeString());
                })->first();
    
            if ($happyHourProduct) {
    
                $product->resolved_discount_json = json_encode([
                    'discount' => $happyHourProduct->discount,
                    'discount_type' => strtolower($happyHourProduct->discount_type) == 'flat' ? 'flat' : 'percent',
                    'max_order_qty' => $happyHourProduct->max_order_qty,
                    'start_date' => $happyHourProduct->happyHour->start_time,
                    'end_date' => $happyHourProduct->happyHour->end_time,
                ]);
    
                $product->save();
    
                Storage::append(
                    'logs/discount_log_' . date('Y_m_d') . '.log',
                    "[" . date('Y-m-d H:i:s') . "] Product {$product->id} → Happy Hour discount applied."
                );
    
                return;
            }
    
            // Fallback → product discount
            $product->resolved_discount_json = json_encode([
                'discount' => $product->discount,
                'discount_type' => strtolower($product->discount_type) == 'flat' ? 'flat' : 'percent',
                'max_order_qty' => $product->max_order_qty ?? 0,
                'start_date' => null,
                'end_date' => null,
            ]);
    
            $product->save();
    
            Storage::append(
                'logs/discount_log_' . date('Y_m_d') . '.log',
                "[" . date('Y-m-d H:i:s') . "] Product {$product->id} → Default product discount applied."
            );
    
        } catch (\Exception $e) {
    
            Storage::append(
                'logs/discount_log_' . date('Y_m_d') . '.log',
                "[" . date('Y-m-d H:i:s') . "] Product {$product->id} → ERROR: " . $e->getMessage()
            );
        }
    }
    
    // public static function offline_rvp_to_db(): bool
    // {
    //     // Ensure user is logged in
    //     if (!auth('customer')->check()) {
    //         return false;
    //     }
    
    //     $recent = session()->get('recently_viewed_products', []);
    
    //     if (empty($recent) || !is_array($recent)) {
    //         return true; // nothing to sync
    //     }
    
    //     foreach ($recent as $productId) {
    
    //         // Skip invalid IDs
    //         if (!is_numeric($productId)) {
    //             continue;
    //         }
    
    //         RecentlyViewedProduct::updateOrCreate(
    //             [
    //                 'user_id'    => auth('customer')->id(),
    //                 'product_id' => (int) $productId,
    //             ],
    //             [
    //                 'viewed_at' => now(),
    //             ]
    //         );
    //     }
    
    //     // Keep only last 10 in DB
    //     RecentlyViewedProduct::where('user_id', auth('customer')->id())
    //         ->orderBy('viewed_at', 'desc')
    //         ->skip(10)
    //         ->delete();
    
    //     // Clear session after sync
    //     session()->forget('recently_viewed_products');
    
    //     return true;
    //     // if (!auth('customer')->check()) {
    //     //     return;
    //     // }
    
    //     // $userId = auth('customer')->id();
    
    //     // // 1️⃣ Guest session data
    //     // $sessionIds = session()->get('recently_viewed_products', []);
    //     // $sessionIds = is_array($sessionIds) ? $sessionIds : [];
    
    //     // // 2️⃣ Existing DB data
    //     // $dbIds = RecentlyViewedProduct::where('user_id', $userId)
    //     //     ->orderBy('viewed_at', 'desc')
    //     //     ->limit(10)
    //     //     ->pluck('product_id')
    //     //     ->toArray();
    
    //     // // 3️⃣ Merge (SESSION FIRST = higher priority)
    //     // $merged = array_unique(array_merge($sessionIds, $dbIds));
    
    //     // // 4️⃣ Limit to 10
    //     // $merged = array_slice($merged, 0, 10);
    
    //     // // 5️⃣ Save merged list to DB
    //     // foreach ($merged as $productId) {
    //     //     RecentlyViewedProduct::updateOrCreate(
    //     //         [
    //     //             'user_id'    => $userId,
    //     //             'product_id' => (int) $productId,
    //     //         ],
    //     //         [
    //     //             'viewed_at' => now(),
    //     //         ]
    //     //     );
    //     // }
    
    //     // // 6️⃣ Cleanup DB (keep only 10)
    //     // RecentlyViewedProduct::where('user_id', $userId)
    //     //     ->orderBy('viewed_at', 'desc')
    //     //     ->skip(10)
    //     //     ->delete();
    
    //     // // 7️⃣ Save merged list back to SESSION
    //     // session()->put('recently_viewed_products', $merged);
    // }

    
    // public static function db_to_offline_rvp(): bool
    // {
    //     if (!auth('customer')->check()) {
    //         return false;
    //     }
    
    //     $ids = RecentlyViewedProduct::where('user_id', auth('customer')->id())
    //         ->orderBy('viewed_at', 'desc')
    //         ->limit(10)
    //         ->pluck('product_id')
    //         ->toArray();
    
    //     session()->put('recently_viewed_products', $ids);
    
    //     return true;
    // }
    
    /**
     * SESSION → DB (LOGOUT)
     */
    public static function offline_rvp_to_db(): bool
    {
        if (!auth('customer')->check()) {
            return false;
        }

        $recent = session()->get('recently_viewed_products', []);
        if (empty($recent) || !is_array($recent)) {
            return true;
        }

        $userId = auth('customer')->id();

        foreach ($recent as $productId) {
            if (!is_numeric($productId)) continue;

            RecentlyViewedProduct::updateOrCreate(
                [
                    'user_id'    => $userId,
                    'product_id' => (int) $productId,
                ],
                ['viewed_at' => now()]
            );
        }

        RecentlyViewedProduct::where('user_id', $userId)
            ->orderBy('viewed_at', 'desc')
            ->skip(10)
            ->delete();

        return true;
    }

    /**
     * SESSION + DB → MERGE (LOGIN)
     */
    public static function merge_rvp_on_login(): bool
    {
        if (!auth('customer')->check()) {
            return false;
        }

        $userId = auth('customer')->id();

        $sessionIds = session()->get('recently_viewed_products', []);
        $sessionIds = is_array($sessionIds) ? $sessionIds : [];

        $dbIds = RecentlyViewedProduct::where('user_id', $userId)
            ->orderBy('viewed_at', 'desc')
            ->limit(10)
            ->pluck('product_id')
            ->toArray();

        $merged = array_unique(array_merge($sessionIds, $dbIds));
        $merged = array_slice(array_map('intval', $merged), 0, 10);

        foreach ($merged as $productId) {
            RecentlyViewedProduct::updateOrCreate(
                [
                    'user_id'    => $userId,
                    'product_id' => $productId,
                ],
                ['viewed_at' => now()]
            );
        }

        RecentlyViewedProduct::where('user_id', $userId)
            ->orderBy('viewed_at', 'desc')
            ->skip(10)
            ->delete();

        session()->put('recently_viewed_products', $merged);

        return true;
    }

}
