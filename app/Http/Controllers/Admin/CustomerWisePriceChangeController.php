<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\CustomerType;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use App\CPU\Helpers;
use App\Model\Branch;
use App\User;
use App\Model\Admin;
use App\Model\Product;
use Illuminate\Support\Facades\DB;
use App\Model\CustomerPriceMaster;
use App\Model\CustomerPriceCustomer;
use App\Model\CustomerPriceDetails;
use App\Model\CustomerIndividualPrice;


class CustomerWisePriceChangeController extends Controller
{
    public function index()
    {
        $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
        // $branches = Branch::active()->get();
        
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());

        // Protect against unauthorized access
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }
        
        // // Determine branch access
        // $branchAccess = $admin->branch_access ?? '';

        // // Fetch branches based on access level
        // $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
        //     ? Branch::all()
        //     : Branch::whereIn('id', explode(',', $branchAccess))->get();
        
        
        $branchAccess = $branch_id == 'all' ? ($admin->branch_access ?? '') : $branch_id;

        // Fetch branches based on access level
        $branches = ($branchAccess === 'all')
            ? Branch::active()->get()
            : Branch::active()->whereIn('id', explode(',', $branchAccess))->get();  
        $types = CustomerType::latest()->where('status',1)->get();
        return view('admin-views.customer-wise-price-change.index', compact('types','branches','country_code'));
    }
    
    
    public function get_users(Request $request)
    {
        try {
            // Validate
            if (!$request->cwp_customer_type_name) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Customer type is required.'
                ], 400);
            }
    
            // Fetch Users
            $users = User::where('user_type', $request->cwp_customer_type_name)
                        ->select('id', 'f_name', 'phone')
                        ->get();
    
            return response()->json($users);
    
        } catch (\Exception $e) {
    
            \Log::error('Get Users Error: '.$e->getMessage());
    
            return response()->json([
                'status' => 'error',
                'message' => 'Server error: '.$e->getMessage()
            ], 500);
        }
    }
    
    // public function get_products(Request $request)
    // {
    //     try {
    //         $type = $request->type ?? 'in_house'; // in_house or seller
    //         $branch_id = $request->branch_id;
    
    //         $products = Product::with(['attributes'])
    //             ->when($request->search, function ($q) use ($request) {
    //                 $q->where(function ($query) use ($request) {
    //                     $query->where('name', 'like', "%{$request->search}%")
    //                           ->orWhere('code', 'like', "%{$request->search}%");
    //                 });
    //             })
    
    //             // In-house or seller products
    //             ->when($type === 'in_house', function ($q) {
    //                 $q->where('added_by', 'admin');
    //             })
    //             ->when($type !== 'in_house', function ($q) use ($request) {
    //                 $q->where('added_by', 'seller')
    //                   ->where('request_status', $request->status);
    //             })
    
    //             // Branch filter
    //             ->when($branch_id !== 'all', function ($q) use ($branch_id) {
    //                 $q->where('branch_id', $branch_id);
    //             })
    
    //             // Price check
    //             ->where('mrp_price', '!=', 0)
    
    //             // Variation checks
    //             ->whereNotNull('variation')
    //             ->where('variation', '==', '[]')
    
                
    
                
    
    //             ->select('id', 'code', 'name')
    //             ->latest()
    //             ->paginate(Helpers::pagination_limit());
    
    //         return response()->json($products);
    
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    public function get_products(Request $request)
    {
        try {
            $query = Product::query();
    
            // Search filter
            if ($request->search) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', "%{$request->search}%")
                      ->orWhere('code', 'like', "%{$request->search}%");
                });
            }
    
            $products = $query->select('id', 'code', 'name')
                ->where('branch_id', $request->branch_id)
                ->where('free_product_status', 0)
                ->active()
                ->where('mrp_price', '!=', 0)
    
                // ❌ NO variation OR NO choice options
                ->where(function ($q) {
                    $q->whereNull('variation')
                      ->orWhere('variation', '[]')
                      ->orWhereNull('choice_options')
                      ->orWhere('choice_options', '[]');
                })
    
                ->orderBy('id', 'DESC')
                ->paginate(Helpers::pagination_limit());
    
            return response()->json($products);
    
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    
    
    public function getProductDetails(Request $request)
    {
        try {
    
            // Validate request
            if (!$request->ids || !is_array($request->ids)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Invalid product ID list.'
                ], 400);
            }
    
            $ids = $request->ids;
    
            // Fetch product information
            $products = Product::whereIn('id', $ids)
                ->select('id', 'code', 'name', 'mrp_price', 'unit_price','purchase_price')
                ->get();
    
            if ($products->isEmpty()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'No products found for given IDs.'
                ], 404);
            }
    
            return response()->json([
                'status'   => 'success',
                'products' => $products
            ], 200);
    
        } catch (\Exception $e) {
    
            // Log error for debugging
            \Log::error('getProductDetails Error: ' . $e->getMessage());
    
            return response()->json([
                'status'  => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }
    
    
    // public function store(Request $request)
    // {
        
    //     DB::beginTransaction();
    
    //     try {
    
    //         // 1️⃣ Create MASTER
    //         $master = CustomerPriceMaster::create([
    //             'branch_id'        => $request->branch_id,
    //             'customer_type_id' => $request->customer_type_id,
    //             'created_by'       => auth('admin')->id(),
    //             'status'           => 1
    //         ]);
    
    //         // 2️⃣ Save CUSTOMERS
    //         foreach ($request->customers as $customerId) {
    //             CustomerPriceCustomer::create([
    //                 'master_id'   => $master->id,
    //                 'customer_id' => $customerId
    //             ]);
    //         }
    
    //         // 3️⃣ Save PRODUCT PRICE DETAILS
    //         foreach ($request->products as $p) {
    //             CustomerPriceDetails::create([
    //                 'master_id'           => $master->id,
    //                 'product_id'          => $p['product_id'],
    //                 'mrp_price'           => $p['mrp_price'],
    //                 'cost_price'          => $p['cost_price'],
    //                 'sale_price'          => $p['sale_price'],
    //                 'customer_sale_price' => $p['customer_sale_price'],
    //                 'is_active'           => $p['is_active']
    //             ]);
    //         }
    
    //         DB::commit();
    
    //         return response()->json([
    //             'status'  => 'success',
    //             'message' => 'Customer wise prices saved successfully!'
    //         ]);
    
    //     } catch (\Exception $e) {
    
    //         DB::rollBack();
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    //customer type wise
    // public function store(Request $request)
    // {
    //     DB::beginTransaction();
    
    //     try {
    //         /* ---------- Validate ---------- */
    //         $request->validate([
    //             'branch_id'        => 'required|integer',
    //             'customer_type_id' => 'required|integer',
    //             'customers'        => 'required|array|min:1',
    //             'products'         => 'required|array|min:1',
    //         ]);
    
    //         /* ---------- MASTER ---------- */
    //         $master = CustomerPriceMaster::firstOrCreate(
    //             [
    //                 'branch_id'        => $request->branch_id,
    //                 'customer_type_id' => $request->customer_type_id,
    //             ],
    //             [
    //                 'created_by' => auth('admin')->id(),
    //                 'status'     => 1
    //             ]
    //         );
    
    //         /* ---------- CUSTOMER MAPPING (ADD ONLY) ---------- */
    //         foreach ($request->customers as $customerId) {
    //             CustomerPriceCustomer::firstOrCreate([
    //                 'master_id'   => $master->id,
    //                 'customer_id' => $customerId
    //             ]);
    //         }
    
    //         /* ---------- PRODUCT PRICE DETAILS ---------- */
    //         foreach ($request->products as $p) {
    
    //             $detail = CustomerPriceDetails::firstOrNew([
    //                 'master_id'  => $master->id,
    //                 'product_id' => $p['product_id'],
    //             ]);
    
    //             $detail->mrp_price           = $p['mrp_price'];
    //             $detail->cost_price          = $p['cost_price'];
    //             $detail->sale_price          = $p['sale_price'];
    //             $detail->customer_sale_price = $p['customer_sale_price'];
    //             $detail->is_active           = $p['is_active'];
    //             $detail->save();
    //         }
    
    //         DB::commit();
    
    //         return response()->json([
    //             'status'  => 'success',
    //             'message' => 'Customer-wise pricing saved successfully!'
    //         ]);
    
    //     } catch (\Exception $e) {
    
    //         DB::rollBack();
    
    //         return response()->json([
    //             'status'  => 'error',
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    //customer wise price
    public function store(Request $request)
    {
        DB::beginTransaction();
    
        try {
    
            /* ----------------------------------
               1) VALIDATION
            ---------------------------------- */
            $request->validate([
                'branch_id'        => 'required|integer',
                'customer_type_id' => 'required|integer',
                'customers'        => 'required|array|min:1',
                'products'         => 'required|array|min:1',
            ]);
    
    
            /* ----------------------------------
               2) CREATE OR GET MASTER RECORD
            ---------------------------------- */
            $master = CustomerPriceMaster::firstOrCreate(
                [
                    'branch_id'        => $request->branch_id,
                    'customer_type_id' => $request->customer_type_id,
                ],
                [
                    'created_by' => auth('admin')->id(),
                    'status'     => 1
                ]
            );
    
    
            /* ----------------------------------
               3) UPDATE ONLY SELECTED CUSTOMERS
               (DO NOT DELETE OTHER CUSTOMERS)
            ---------------------------------- */
            foreach ($request->customers as $customerId) {
    
                CustomerPriceCustomer::firstOrCreate([
                    'master_id'   => $master->id,
                    'customer_id' => $customerId
                ]);
            }
    
    
            /* ----------------------------------
               4) UPDATE PRODUCT PRICES 
                  FOR EACH CUSTOMER INDIVIDUALLY
            ---------------------------------- */
            foreach ($request->products as $p) {
    
                $productId = $p['product_id'];
    
                // Save base product prices if needed
                CustomerPriceDetails::updateOrCreate(
                    [
                        'master_id'  => $master->id,
                        'product_id' => $productId
                    ],
                    [
                        'mrp_price'  => $p['mrp_price'],
                        'cost_price' => $p['cost_price'],
                        'sale_price' => $p['sale_price'],
                    ]
                );
    
                /* ----------------------------------
                   Save INDIVIDUAL CUSTOMER PRICE
                ---------------------------------- */
                foreach ($request->customers as $customerId) {
    
                    CustomerIndividualPrice::updateOrCreate(
                        [
                            'master_id'   => $master->id,
                            'customer_id' => $customerId,
                            'product_id'  => $productId
                        ],
                        [
                            'customer_sale_price' => $p['customer_sale_price'],
                            'is_active'           => $p['is_active']
                        ]
                    );
                }
            }
    
    
            /* ----------------------------------
               5) COMMIT
            ---------------------------------- */
            DB::commit();
    
            return response()->json([
                'status'  => 'success',
                'message' => 'Customer-wise pricing saved successfully!'
            ]);
    
        } catch (\Exception $e) {
    
            DB::rollBack();
    
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }





}