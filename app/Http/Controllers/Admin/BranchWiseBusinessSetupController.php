<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\ExpressDelivery;
use App\Model\FreeShippingMinOrderAmount;
use App\Model\PlatformFeeSettings;
use App\Model\FreeProductDeleteIconBranchwise;
use App\Model\Admin;
use App\Model\Branch;
use Illuminate\Support\Facades\Validator;
use Brian2694\Toastr\Facades\Toastr; 
use Illuminate\Support\Facades\DB;

class BranchWiseBusinessSetupController extends Controller
{
    /**
     * Show the edit page
     */
    public function index(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $admin = Admin::find(auth('admin')->id());
    
        if (!$admin) {
            abort(403, 'Unauthorized access');
        }
    
        // $branchAccess = $admin->branch_access ?? '';
            
        if ($branch_id === 'all') {
            // Super admin or all-access: show only MAIN branch (ID 1)
            $branches = Branch::where('id', 1)->get();
            $branch_id = 1; // Force main branch
        } else {
            // Regular admin: show only their assigned branch
            $branches = Branch::where('id', $branch_id)->get();
        }

        // Express
        $express = ExpressDelivery::with('branch')->orderByDesc('created_at')
                    ->when($branch_id !== 'all', fn ($query) => $query->where('branch_id', $branch_id))
                    ->paginate(10);


        // Free Shipping
        $freeShipping = FreeShippingMinOrderAmount::with('branch')->orderByDesc('created_at')
                    ->when($branch_id !== 'all', fn ($query) => $query->where('branch_id', $branch_id))->paginate(10);

        // Platform Fee
        $platform = PlatformFeeSettings::with('branch')->orderByDesc('created_at')
                    ->when($branch_id !== 'all', fn ($query) => $query->where('branch_id', $branch_id))->paginate(10);
        $freeproductdeleteicon = FreeProductDeleteIconBranchwise::with('branch')
                    ->when($branch_id !== 'all', fn ($query) => $query->where('branch_id', $branch_id))->paginate(10);
        return view('admin-views.business-settings.branchwise-business-setup', [
            'branches'       => $branches,
            'express_list'         => $express,
            'free_shipping_list'    => $freeShipping,
            'platform_fee_list'        => $platform,
            'freeproductdeleteicon' => $freeproductdeleteicon,
            'selected_branch_id'  => $branch_id,
        ]);
    }

    /**
     * Save all business settings (Express + Free Shipping + Platform Fee)
     */
    public function store(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            // Required Branch
            'branch_id' => 'required|integer',
    
            // Express - now required to be 0 or 1
            'express_delivery' => 'required|in:0,1',
    
            // Conditionally required express delivery times if express_delivery = 1
            'express_order_start_time' => 'required_if:express_delivery,1|nullable|date_format:H:i',
            'express_order_end_time'   => 'required_if:express_delivery,1|nullable|date_format:H:i',
    
            // Timeline should be min 5 if set and required if express_delivery is on
            'delivery_order_timeline_in_minutes' => 'required_if:express_delivery,1|nullable|integer',
    
            // Numeric fields with regex to enforce max 5 digits and up to 3 decimals
            'express_delivery_amount' => [
                'required_if:express_delivery,1',
                'numeric',
                'min:0',
                'regex:/^\d{1,5}(\.\d{1,3})?$/'
            ],
    
            // Free shipping with same numeric restriction
            'free_delivery_order_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'regex:/^\d{1,5}(\.\d{1,3})?$/'
            ],
    
            // Platform fee percentage between 0 and 100 with numeric restrictions
            'platform_percentage' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
                'regex:/^\d{1,5}(\.\d{1,3})?$/'
            ],
        ], [
            // Custom messages if needed
            'express_delivery.required' => 'Express delivery status is required.',
            'express_order_start_time.required_if' => 'Start time is required when express delivery is on.',
            'express_order_end_time.required_if' => 'End time is required when express delivery is on.',
            'delivery_order_timeline_in_minutes.min' => 'Minimum timeline is 5 minutes.',
            'express_delivery_amount.regex' => 'Enter an Express delivery amount of 0 or more.',
            'free_delivery_order_amount.regex' => 'Free delivery amount must be a valid number up to 5 digits and 3 decimals.',
            'platform_percentage.regex' => 'Invalid Platform Charges.'
        ]);
        if ($request->express_delivery == 1 && 
            $request->delivery_order_timeline_in_minutes !== null &&
            $request->delivery_order_timeline_in_minutes < 5) {
        
            $validator->after(function ($validator) {
                $validator->errors()->add(
                    'delivery_order_timeline_in_minutes',
                    'Delivery timeline must be at least 5 minutes when express delivery is enabled.'
                );
            });
        }


    
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
    
        try {
            $branch_id = $request->branch_id;
    
            // If express delivery off, reset dependent fields to defaults
            if ($request->express_delivery == 0) {
                $express_delivery_amount = 0;
                $delivery_order_timeline_in_minutes = 0;
                $express_order_start_time = '';
                $express_order_end_time = '';
            } else {
                $express_delivery_amount = $request->express_delivery_amount ?? 0;
                $delivery_order_timeline_in_minutes = $request->delivery_order_timeline_in_minutes ?? 5;
                $express_order_start_time = $request->express_order_start_time ?? '';
                $express_order_end_time = $request->express_order_end_time ?? '';
            }
    
            ExpressDelivery::updateOrCreate(
                ['branch_id' => $branch_id],
                [
                    'express_delivery' => $request->express_delivery,
                    'express_delivery_amount' => $express_delivery_amount,
                    'delivery_order_timeline_in_minutes' => $delivery_order_timeline_in_minutes,
                    'express_order_start_time' => $express_order_start_time,
                    'express_order_end_time' => $express_order_end_time,
                ]
            );
    
            FreeShippingMinOrderAmount::updateOrCreate(
                ['branch_id' => $branch_id],
                [
                    'free_delivery_order_amount' => $request->free_delivery_order_amount ?? 0,
                ]
            );
    
            PlatformFeeSettings::updateOrCreate(
                ['branch_id' => $branch_id],
                [
                    'platform_percentage' => $request->platform_percentage ?? 0,
                ]
            );
    
            DB::table('free_product_delete_icon_branchwise')->updateOrInsert(
                ['branch_id' => $branch_id],   // condition
                [
                    'free_product_delete_icon' => $request->free_product_delete_icon,
                  
                ]
            );

           
            // DB::table('free_product_delete_icon_branchwise')
            //     ->where('branch_id', $branch_id)
            //     ->update([
            //         'free_product_delete_icon' => $request->free_product_delete_icon
            //         ]);
               
            Toastr::success('Added successfully!');
    
            return back()->with('success', 'Branch-wise business settings updated successfully.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
    
    public function getBranchSettings(Request $request)
    {
        try {
            if (!$request->branch_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch ID not provided.'
                ], 400);
            }
    
            $branch_id = $request->branch_id;
    
            $express = ExpressDelivery::where('branch_id', $branch_id)->first();
            $freeShipping = FreeShippingMinOrderAmount::where('branch_id', $branch_id)->first();
            $platform = PlatformFeeSettings::where('branch_id', $branch_id)->first();
            $freeproductdeleteicon = FreeProductDeleteIconBranchwise::where('branch_id', $branch_id)->first();
    
            return response()->json([
                'success' => true,
                'branch_id' => $branch_id,
                'express' => [
                    'express_delivery' => $express->express_delivery ?? 0,
                    'express_delivery_amount' => $express->express_delivery_amount ?? 0,
                    'delivery_order_timeline_in_minutes' => $express->delivery_order_timeline_in_minutes ?? 0,
                    'express_order_start_time' => $express->express_order_start_time ?? '',
                    'express_order_end_time' => $express->express_order_end_time ?? '',
                ],
                'freeShipping' => [
                    'free_delivery_order_amount' => $freeShipping->free_delivery_order_amount ?? 0,
                ],
                'platform' => [
                    'platform_percentage' => $platform->platform_percentage ?? 0,
                ],
                'freeproductdeleteicon' => [
                    'freeproductdeleteicon' => $freeproductdeleteicon->free_product_delete_icon ?? 0,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong: ' . $e->getMessage(),
            ], 500);
        }
    }



}
