<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Convert;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Coupon;
use App\Model\Seller;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use function App\CPU\translate;
use App\Model\CorporateCoupon;
use App\Model\CustomerType;

class CorporateCouponController extends Controller
{
    public function add_new(Request $request)
    {
        $search = $request->input('search');
    
        $corporate_coupons = CorporateCoupon::when($search, function ($query, $search) {
                return $query->where('corporate_name', 'like', '%' . $search . '%');
            })
            ->latest('id')
            ->paginate(Helpers::pagination_limit());
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('admin-views.coupon.corporate-add-new', compact('corporate_coupons', 'search', 'remove_flag'));
    }
    
    
    // public function storeCorporateCoupon(Request $request)
    // {
    //     $request->validate([
    //         'corporate_name' => [
    //             'required',
    //             'string',
    //             'min:3',
    //             'max:600',
    //             'unique:corporate_coupons,corporate_name',
    //             'regex:/^[a-zA-Z0-9&\-\s]+$/'
    //         ],
    //         'email' => [
    //             'required',
    //             'email',
    //             'min:6',
    //             'max:100',
    //             'unique:corporate_coupons,email'
    //         ],
    //         'country' => ['required', 'string'],
    //         'city' => ['required', 'string'],
    //         'area' => ['required', 'string'],
    //         'address' => ['required', 'string', 'min:10', 'max:250'],
    //         'contact_person' => [
    //             'required',
    //             'string',
    //             'min:3',
    //             'max:50',
    //             'regex:/^[A-Za-z\s]+$/'
    //         ],
    //         'mobile_number' => [
    //             'required',
    //             'string',
    //             'regex:/^(\d{10}|\d{9})$/'
    //         ],
    //         // 'estimated_employees' => [
    //         //     'nullable',
    //         //     'integer',
    //         //     'min:1',
    //         //     'max:99999'
    //         // ],
    //         'discount_type' => [
    //             'required',
    //             'in:percentage,amount'
    //         ],
    //         'discount_amount' => [
    //             'required',
    //             'numeric',
    //             function ($attribute, $value, $fail) use ($request) {
    //                 if ($request->discount_type === 'percentage' && $value > 100) {
    //                     $fail('Percentage discount cannot exceed 100.');
    //                 }
    //                 if ($request->discount_type === 'amount' && $value > 9999) {
    //                     $fail('Flat discount cannot exceed 9999.');
    //                 }
    //             }
    //         ],
    //         'coupon_url' => [
    //             'required',
    //             'string',
    //             'min:10',
    //             'max:255',
    //             'url',
    //             'unique:corporate_coupons,coupon_url',
    //             'regex:/^https?:\/\/.*$/'
    //         ],
    //         // 'other_details' => [
    //         //     'nullable',
    //         //     'string',
    //         //     'max:500',
    //         //     'regex:/^[^<>{}]*$/'
    //         // ],
    //     ]);

    
    //     DB::table('corporate_coupons')->insert([
    //         'corporate_name' => $request->corporate_name,
    //         'email' => $request->email,
    //         'country' => $request->country,
    //         'city' => $request->city,
    //         'area' => $request->area,
    //         'address' => $request->address,
    //         'contact_person' => $request->contact_person,
    //         'mobile_number' => $request->mobile_number,
    //         'estimated_employees' => $request->estimated_employees??'',
    //         'discount_type' => $request->discount_type,
    //         'discount_amount' => $request->discount_amount,
    //         'coupon_url' => $request->coupon_url,
    //         'other_details' => $request->other_details??'',
    //         'created_at' => now(),
    //         'updated_at' => now(),
    //     ]);
        
    //     $request->customer_type = $request->corporate_name;
        
    //      $request->validate([
    //         'customer_type' => 'required|unique:customer_types,customer_type'
    //     ]);

    //     CustomerType::create([
    //         'customer_type' => $request->customer_type,
    //         'status'        => 1,
    //     ]);
        
        
    //     Toastr::success('Corporate coupon created successfully!');
    //     return redirect()->back()->with('success', 'Corporate coupon created successfully!');
    // }
    
    public function storeCorporateCoupon(Request $request)
    {
        /* --------------------------------------------------
           1) VALIDATE CORPORATE COUPON FORM
        -------------------------------------------------- */
        $request->validate([
            'corporate_name' => [
                'required', 'string', 'min:3', 'max:600',
                'unique:corporate_coupons,corporate_name',
                'regex:/^[a-zA-Z0-9&\-\s]+$/'
            ],
            'email' => [
                'required', 'email', 'min:6', 'max:100',
                'unique:corporate_coupons,email'
            ],
            'country' => ['required', 'string'],
            'city' => ['required', 'string'],
            'area' => ['required', 'string'],
            'address' => ['required','string','min:10','max:250'],
            'contact_person' => [
                'required','string','min:3','max:50',
                'regex:/^[A-Za-z\s]+$/'
            ],
            'mobile_number' => [
                'required','string',
                'regex:/^(\d{9}|\d{10})$/'
            ],
            'discount_type' => ['required','in:percentage,amount'],
            'discount_amount' => [
                'required','numeric',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->discount_type === 'percentage' && $value > 100) {
                        $fail('Percentage discount cannot exceed 100.');
                    }
                    if ($request->discount_type === 'amount' && $value > 9999) {
                        $fail('Flat discount cannot exceed 9999.');
                    }
                }
            ],
            'coupon_url' => [
                'required','string','min:10','max:255','url',
                'unique:corporate_coupons,coupon_url',
                'regex:/^https?:\/\/.*$/'
            ],
        ]);
    
        /* --------------------------------------------------
           2) VALIDATE CUSTOMER TYPE BEFORE INSERT
        -------------------------------------------------- */
        $request->validate([
            'corporate_name' => 'unique:customer_types,customer_type'
        ], [
            'corporate_name.unique' => 'Customer type already exists under Customer Types table.'
        ]);
    
        DB::beginTransaction();
    
        try {
    
            /* --------------------------------------------------
               3) SAVE CORPORATE COUPON
            -------------------------------------------------- */
            $couponId = DB::table('corporate_coupons')->insertGetId([
                'corporate_name'      => $request->corporate_name,
                'email'               => $request->email,
                'country'             => $request->country,
                'city'                => $request->city,
                'area'                => $request->area,
                'address'             => $request->address,
                'contact_person'      => $request->contact_person,
                'mobile_number'       => $request->mobile_number,
                'estimated_employees' => $request->estimated_employees ?? '',
                'discount_type'       => $request->discount_type,
                'discount_amount'     => $request->discount_amount,
                'coupon_url'          => $request->coupon_url,
                'other_details'       => $request->other_details ?? '',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
    
            /* --------------------------------------------------
               4) ADD CORPORATE NAME AS CUSTOMER TYPE
            -------------------------------------------------- */
            CustomerType::create([
                'customer_type' => $request->corporate_name,
                'status'        => 1
            ]);
    
            DB::commit();
    
            Toastr::success('Corporate coupon created successfully!');
            return redirect()->back();
    
        } catch (\Exception $e) {
    
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    
    
    // public function updateCorporateCoupon(Request $request, $id)
    // {
    //     $request->validate([
    //         'corporate_name' => 'required|string|max:255',
    //         'email' => 'required|email',
    //         'country' => 'required|string',
    //         'city' => 'required|string',
    //         'area' => 'required|string',
    //         'address' => 'required|string',
    //         'contact_person' => 'required|string',
    //         'mobile_number' => 'required|string',
    //         'estimated_employees' => 'required|numeric|min:1',
    //         'discount_type' => 'required|in:percentage,amount',
    //         'discount_amount' => 'required|numeric|min:0',
    //         'coupon_url' => 'required|string|unique:corporate_coupons,coupon_url,' . $id,
    //         'other_details' => 'nullable|string',
    //     ]);
    
    //     $coupon = CorporateCoupon::findOrFail($id);
    //     $corporate_name = $coupon->corporate_name;
    //     $coupon->update([
    //         'corporate_name' => $request->corporate_name,
    //         'email' => $request->email,
    //         'country' => $request->country,
    //         'city' => $request->city,
    //         'area' => $request->area,
    //         'address' => $request->address,
    //         'contact_person' => $request->contact_person,
    //         'mobile_number' => $request->mobile_number,
    //         'estimated_employees' => $request->estimated_employees,
    //         'discount_type' => $request->discount_type,
    //         'discount_amount' => $request->discount_amount,
    //         'coupon_url' => $request->coupon_url,
    //         'other_details' => $request->other_details,
    //     ]);
        
    //     CustomerType::find('customer_type',$coupon->$corporate_name);
    //     CustomerType::update([
    //             'customer_type' => $request->corporate_name,
    //             'status'        => 1
    //         ]);
        
    //     Toastr::success('Corporate coupon updated successfully!');
    //     return redirect()->back()->with('success', 'Corporate coupon updated successfully!');
    // }
    
    public function updateCorporateCoupon(Request $request, $id)
    {
        /* -------------------------------------------------
           1) VALIDATE INPUT
        ------------------------------------------------- */
        $request->validate([
            'corporate_name' => [
                'required', 'string', 'min:3', 'max:600',
                Rule::unique('corporate_coupons', 'corporate_name')->ignore($id),
                'regex:/^[a-zA-Z0-9&\-\s]+$/'
            ],
            'email' => [
                'required', 'email', 'min:6', 'max:100',
                Rule::unique('corporate_coupons', 'email')->ignore($id),
            ],
            'country' => ['required', 'string'],
            'city'    => ['required', 'string'],
            'area'    => ['required', 'string'],
            'address' => ['required', 'string', 'min:10', 'max:250'],
    
            'contact_person' => [
                'required', 'string', 'min:3', 'max:50',
                'regex:/^[A-Za-z\s]+$/'
            ],
    
            'mobile_number' => [
                'required', 'string',
                'regex:/^(\d{9}|\d{10})$/'
            ],
    
            'estimated_employees' => ['nullable', 'integer', 'min:1'],
    
            'discount_type' => ['required', 'in:percentage,amount'],
    
            'discount_amount' => [
                'required', 'numeric',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->discount_type === 'percentage' && $value > 100) {
                        $fail('Percentage discount cannot exceed 100.');
                    }
                    if ($request->discount_type === 'amount' && $value > 9999) {
                        $fail('Flat discount cannot exceed 9999.');
                    }
                }
            ],
    
            'coupon_url' => [
                'required', 'string', 'min:10', 'max:255', 'url',
                Rule::unique('corporate_coupons', 'coupon_url')->ignore($id),
                'regex:/^https?:\/\/.*$/'
            ],
    
            'other_details' => ['nullable', 'string', 'max:500'],
        ]);
    
    
        DB::beginTransaction();
    
        try {
    
            /* -------------------------------------------------
               2) FETCH COUPON
            ------------------------------------------------- */
            $coupon = CorporateCoupon::findOrFail($id);
            $oldName = $coupon->corporate_name;  // store old customer type name
    
    
            /* -------------------------------------------------
               3) UPDATE COUPON
            ------------------------------------------------- */
            $coupon->update([
                'corporate_name'      => $request->corporate_name,
                'email'               => $request->email,
                'country'             => $request->country,
                'city'                => $request->city,
                'area'                => $request->area,
                'address'             => $request->address,
                'contact_person'      => $request->contact_person,
                'mobile_number'       => $request->mobile_number,
                'estimated_employees' => $request->estimated_employees,
                'discount_type'       => $request->discount_type,
                'discount_amount'     => $request->discount_amount,
                'coupon_url'          => $request->coupon_url,
                'other_details'       => $request->other_details,
            ]);
    
    
            /* -------------------------------------------------
               4) UPDATE CUSTOMER TYPE
                  - Only if name changed
            ------------------------------------------------- */
            if ($oldName !== $request->corporate_name) {
    
                // Check if the new customer type already exists
                $request->validate([
                    'corporate_name' => 'unique:customer_types,customer_type'
                ]);
    
                $customerType = CustomerType::where('customer_type', $oldName)->first();
    
                if ($customerType) {
                    $customerType->update([
                        'customer_type' => $request->corporate_name
                    ]);
                } else {
                    // If not exists, create new
                    CustomerType::create([
                        'customer_type' => $request->corporate_name,
                        'status'        => 1
                    ]);
                }
            }
    
    
            DB::commit();
    
            Toastr::success('Corporate coupon updated successfully!');
            return back();
    
        } catch (\Exception $e) {
    
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    
    
    public function corporate_status(Request $request)
    {
        $coupon = CorporateCoupon::where(['id' => $request['id']])->first();
        $success = 1;

        if ($request['status'] == 1) {
                $coupon->status = $request['status'];
        } else {
            $coupon->status = $request['status'];
        }
        $coupon->save();
        return response()->json([
            'success' => $success,
        ], 200);
    }
    
    
}