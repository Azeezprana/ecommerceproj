<?php

namespace App\Http\Controllers\Admin;

use App\CPU\BackEndHelper;
use App\CPU\Convert;
use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Coupon;
use App\Model\Branch;
use App\Model\Seller;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use function App\CPU\translate;
use App\Model\CorporateCoupon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class CouponController extends Controller
{
    public function add_new(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $query_param = [];
        $search = $request['search'];
        $cou = Coupon::with('branch')->where(['added_by' => 'admin'])
            ->when(isset($request['search']) && !empty($request['search']), function ($query) use ($search) {
                    $key = explode(' ', $search);
                    foreach ($key as $value) {
                        $query->where('title', 'like', "%{$value}%")
                            ->orWhere('code', 'like', "%{$value}%")
                            ->orWhere('discount_type', 'like', "%{$value}%");
                    }
            })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->withCount('order')->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        $corporate_coupons = CorporateCoupon::where('status',1)->get();
        $sellers = Seller::with('shop')->approved()->get();
        $customers = User::where('id', '<>', '0')->get();
        $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        $membership_customers = User::where('id', '<>', '0')
            ->whereNotNull('prompt_membership_id')
            ->where('prompt_membership_id', '!=', '')
            ->get();
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('admin-views.coupon.add-new', compact('cou', 'customers', 'sellers', 'search','corporate_coupons','prompt_membership_flag', 'membership_customers', 'remove_flag'));
    }

    public function store(Request $request)
    {
         
        $branch_id = session()->get('admin_branch_id') ?? 1;
    
        // 🔹 Prevent adding coupon in "All Branches"
        if ($branch_id == 'all') {
            $message = 'Please switch to a specific branch before adding a coupon!';
            return $request->ajax()
                ? response()->json(['error' => $message], 422)
                : back()->withErrors(['branch' => $message]);
        }
    
        // ✅ NEW: read membership flag
        $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
        /* ============================================================
           ✅ ADDED: Membership customer -> map to regular customer_id
           ✅ ADDED: Ensure ONLY ONE is selected (regular OR membership)
           (No existing code removed)
        ============================================================ */
        $regularCustomerId = $request->input('customer_id');
        $membershipCustomerId = $request->input('membership_customer_id');
    
        // If membership selected, treat it as normal customer_id while saving
        if (!empty($membershipCustomerId) && $membershipCustomerId !== '0') {
            $request->merge(['customer_id' => $membershipCustomerId]);
        }
    
        // Optional safety: if both selected, reject
        $regularSelected = !empty($regularCustomerId) && $regularCustomerId !== '0';
        $membershipSelected = !empty($membershipCustomerId) && $membershipCustomerId !== '0';
    
        if (in_array($request->coupon_type, ['discount_on_purchase', 'free_delivery'])) {
            if ($regularSelected && $membershipSelected) {
                $message = 'Please select only one: Regular Customer OR Membership Customer!';
                return $request->ajax()
                    ? response()->json(['error' => $message], 422)
                    : back()->withErrors(['customer_id' => $message]);
            }
        }
        /* ===================== END ADDED BLOCK ===================== */
    
        /* ============================================================
           ✅ UPDATED: Build validation rules conditionally
           - When prompt_membership_flag == 1:
             remove coupon_bearer + seller_id validation
           (No existing validations removed globally; only conditional)
        ============================================================ */
        $rules = [
            'coupon_type' => 'required',
        
            // These two will be conditionally added when flag is 0
            // 'coupon_bearer' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            // 'seller_id' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
        
            'customer_id' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            'limit' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            'discount_type' => 'required_if:coupon_type,discount_on_purchase,first_order',
            'discount' => 'required_if:coupon_type,discount_on_purchase,first_order',
            'min_purchase' => 'required',
            'code' => [
                'required',
                'alpha_num',
                'max:20',
                Rule::unique('coupons')->where(fn($q) => $q->where('branch_id', $branch_id)),
            ],
            'title' => 'required',
            'start_date' => 'required',
            'expire_date' => 'required',
        ];
    
        // ✅ add coupon_bearer + seller_id validations only when flag is OFF (0)
        if ((int)$prompt_membership_flag === 0) {
            $rules['coupon_bearer'] = 'required_if:coupon_type,discount_on_purchase,free_delivery';
            $rules['seller_id'] = 'required_if:coupon_type,discount_on_purchase,free_delivery';
        }
    
        $messages = [
            'coupon_bearer.required_if' => translate('coupon_bearer_is_required!'),
            'seller_id.required_if' => translate('select_seller_is_required!'),
            'customer_id.required_if' => translate('select_customer_is_required!'),
            'limit.required_if' => translate('limit_for_same_user_is_required!'),
            'discount_type.required_if' => translate('discount_type_is_required!'),
            'discount.required_if' => translate('discount_amount_is_required!'),
            'min_purchase.required' => translate('minimum_purchase_is_required!'),
        ];
    
        $validator = Validator::make($request->all(), $rules, $messages);
    
        // If validation fails
        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }
    
        /* ============================================================
           ✅ ADDED: After validator success, ensure at least ONE is selected
           (Because membership field isn't part of validator)
        ============================================================ */
        if ((int)$prompt_membership_flag === 1) {
    
            $customerIdAfterMerge = $request->input('customer_id');
            $customerSelected = !empty($customerIdAfterMerge) && $customerIdAfterMerge !== '0';
        
            if (
                in_array($request->coupon_type, ['discount_on_purchase', 'free_delivery']) &&
                !$customerSelected
            ) {
                $message = 'Please select either Regular Customer or Membership Customer!';
                return $request->ajax()
                    ? response()->json(['error' => $message], 422)
                    : back()->withErrors(['customer_id' => $message]);
            }
        }
        /* ===================== END ADDED BLOCK ===================== */
    
        /* ----------------- Logical Validations ----------------- */
        if ($request->discount_type == 'amount' && $request->discount > $request->min_purchase) {
            $message = 'The minimum purchase amount must be greater than discount amount';
            return $request->ajax()
                ? response()->json(['error' => $message], 422)
                : back()->withErrors(['discount' => $message]);
        }
    
        if ($request->discount_type === 'percentage' && $request->discount > 100) {
            $message = 'Discount percentage cannot exceed 100%!';
            return $request->ajax()
                ? response()->json(['error' => $message], 422)
                : back()->withErrors(['discount' => $message]);
        }
    
        if (!empty($request->limit) && (!is_numeric($request->limit) || $request->limit <= 0)) {
            $message = 'Limit must be a positive number!';
            return $request->ajax()
                ? response()->json(['error' => $message], 422)
                : back()->withErrors(['limit' => $message]);
        }
    
        $branches = ($branch_id === 'all')
            ? Branch::pluck('id')->toArray()
            : [$branch_id];
    
        foreach ($branches as $branch) {
            /* ----------------- Save Coupon ----------------- */
            $coupon = new Coupon();
            $coupon->branch_id = $branch;
            $coupon->coupon_type = $request->coupon_type;
            $coupon->title = $request->title;
            $coupon->code = $request->code;
            $coupon->start_date = $request->start_date;
            $coupon->expire_date = $request->expire_date;
            $coupon->status = 1;
            $coupon->min_purchase = Convert::usd($request->min_purchase);
    
            if (in_array($request->coupon_type, ['discount_on_purchase', 'free_delivery'])) {
    
                // ✅ ADDED: only set bearer/seller when flag is OFF
                if ((int)$prompt_membership_flag === 0) {
                    $coupon->coupon_bearer = $request->coupon_bearer;
                    $coupon->seller_id = $request->seller_id == 'inhouse' ? null : $request->seller_id;
                } else {
                    // ✅ NEW: set default values when membership flag is enabled
                    $coupon->coupon_bearer = 'inhouse'; // Default to 'Admin'
                    $coupon->seller_id = 'inhouse'; // Default to 'Inhouse'
                }
    
                // ✅ membership id already merged into customer_id above
                $coupon->customer_id = $prompt_membership_flag ? 
                        ($request->membership_customer_id ?? $request->customer_id) 
                        : $request->customer_id;
                $coupon->limit = $request->limit;
            }
    
            if (in_array($request->coupon_type, ['discount_on_purchase', 'first_order'])) {
                $coupon->discount_type = $request->discount_type;
                $coupon->customer_id = (
                    $prompt_membership_flag ? 
                        ($request->membership_customer_id ?? $request->customer_id) 
                        : ($request->customer_id ?? 0)
                    );
                $coupon->discount = $request->discount_type == 'amount'
                    ? Convert::usd($request->discount)
                    : $request->discount;
                $coupon->max_discount = Convert::usd($request->max_discount ?? $request->discount);
            }
    
            $coupon->corporate_id = $request->corporate_id;
    
            if (!empty($request->corporate_id)) {
                $corporate = CorporateCoupon::find($request->corporate_id);
                $coupon->corporate_type = $corporate ? $corporate->corporate_name : null;
            } else {
                $coupon->corporate_type = null;
            }
         
    
            $coupon->save();
        }
    
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Coupon added successfully!'
            ], 200);
        }
    
        Toastr::success('Coupon added successfully!');
        return back();
    }

    public function edit($id)
    {
        $sellers = Seller::with('shop')->approved()->get();
        $customers = User::where('id', '<>', '0')->get();
        $c = Coupon::where(['added_by' => 'admin'])->find($id);
        $corporate_coupons = CorporateCoupon::where('status',1)->get();
        if(!$c){
            Toastr::error('Invalid Coupon!');
            return redirect()->route('admin.coupon.add-new');
        }
        
        $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        return view('admin-views.coupon.edit', compact('c', 'customers', 'sellers','corporate_coupons','prompt_membership_flag'));
    }

    public function update(Request $request, $id)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        // 🔹 Prevent adding coupon in "All Branches"
        if ($branch_id == 'all') {
            Toastr::error('Please switch to a specific branch before updating a coupon!');
            return redirect()->back();
        }
        
        // ✅ NEW: read membership flag
        $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
        /* ============================================================
           ✅ ADDED: Membership customer -> map to regular customer_id
           ✅ ADDED: Ensure ONLY ONE is selected (regular OR membership)
           (No existing code removed)
        ============================================================ */
        $regularCustomerId = $request->input('customer_id');
        $membershipCustomerId = $request->input('membership_customer_id');
    
        // If membership selected, treat it as normal customer_id while saving
        if (!empty($membershipCustomerId) && $membershipCustomerId !== '0') {
            $request->merge(['customer_id' => $membershipCustomerId]);
        }
    
        // Optional safety: if both selected, reject
        $regularSelected = !empty($regularCustomerId) && $regularCustomerId !== '0';
        $membershipSelected = !empty($membershipCustomerId) && $membershipCustomerId !== '0';
    
        if (in_array($request->coupon_type, ['discount_on_purchase', 'free_delivery'])) {
            if ($regularSelected && $membershipSelected) {
                Toastr::error('Please select only one: Regular Customer OR Membership Customer!');
                return redirect()->back()->withErrors(['customer_id' => 'Please select only one: Regular Customer OR Membership Customer!']);
            }
        }
        /* ===================== END ADDED BLOCK ===================== */
    
        $request->validate([
            'coupon_type' => 'required',
            // Remove coupon_bearer validation if flag is enabled
            'coupon_bearer' => ($prompt_membership_flag == 0) ? 'required_if:coupon_type,discount_on_purchase,free_delivery' : 'nullable',
            'seller_id' => ($prompt_membership_flag == 0) ? 'required_if:coupon_type,discount_on_purchase,free_delivery' : 'nullable',
            'customer_id' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            'limit' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            'discount_type' => 'required_if:coupon_type,discount_on_purchase,first_order',
            'discount' => 'required_if:coupon_type,discount_on_purchase,first_order',
            'min_purchase' => 'required',
            'code' => [
                'required',
                'alpha_num',
                'max:20',
                Rule::unique('coupons')->where(function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })->ignore($id),
            ],
            'title' => [
                'required',
                'alpha_num',
                'max:50',
                Rule::unique('coupons', 'title')->ignore($request->id),
            ],
            'start_date' => 'required',
            'expire_date' => 'required',
        ], [
            'coupon_bearer.required_if' => translate('coupon_bearer_is_required!'),
            'seller_id.required_if' => translate('select_seller_is_required!'),
            'customer_id.required_if' => translate('select_customer_is_required!'),
            'limit.required_if' => translate('limit_for_same_user_is_required!'),
            'discount_type.required_if' => translate('discount_type_is_required!'),
            'discount.required_if' => translate('discount_amount_is_required!'),
            'min_purchase.required' => translate('minimum_purchase_is_required!'),
        ]);
    
        if ($request->discount_type == 'amount' && $request->discount > $request->min_purchase) {
            Toastr::error('The minimum purchase amount must be greater than discount amount');
            return redirect()->back();
        }
    
        if (strtotime($request->start_date) > strtotime($request->expire_date)) {
            Toastr::error('Start date must be before expiry date!');
            return back();
        }
    
        if ($request->discount_type === 'percentage' && $request->discount > 100) {
            Toastr::error('Discount percentage cannot exceed 100%!');
            return back();
        }
    
        if (!empty($request->limit) && (!is_numeric($request->limit) || $request->limit <= 0)) {
            Toastr::error('Limit must be a positive number!');
            return back();
        }
    
        $coupon = Coupon::where(['added_by' => 'admin'])->find($id);
        if ($coupon->branch_id != $branch_id) {
            Toastr::error('You can only update coupons belonging to your current branch.');
            return back();
        }
        $coupon->branch_id = $branch_id;
        $coupon->coupon_type = $request->coupon_type;
        $coupon->title = $request->title;
        $coupon->code = $request->code;
        $coupon->start_date = $request->start_date;
        $coupon->expire_date = $request->expire_date;
        $coupon->min_purchase = Convert::usd($request->min_purchase);
    
        // Set default values for coupon_bearer and seller_id based on the flag
        if ($prompt_membership_flag == 0) {
            $coupon->coupon_bearer = $request->coupon_bearer;
            $coupon->seller_id = $request->seller_id == 'inhouse' ? NULL : $request->seller_id;
        } else {
            // When the flag is enabled, set defaults
            $coupon->coupon_bearer = 'inhouse'; // Default to 'Admin'
            $coupon->seller_id = 'inhouse'; // Default to 'Inhouse'
        }
    
        // Assign the customer_id based on the flag
        $coupon->customer_id = $prompt_membership_flag ? 
            ($request->membership_customer_id ?? $request->customer_id) 
            : $request->customer_id;
    
        $coupon->limit = $request->limit;
        $coupon->discount_type = $request->discount_type;
        $coupon->discount = $request->discount_type == 'amount' ? Convert::usd($request->discount) : $request['discount'];
        $coupon->max_discount = Convert::usd($request->max_discount != null ? $request->max_discount : $request->discount);
    
        // For other coupon types (free_delivery, first_order)
        if ($request->coupon_type == 'free_delivery') {
            $coupon->coupon_bearer = $request->coupon_bearer;
            $coupon->seller_id = $request->seller_id == 'inhouse' ? NULL : $request->seller_id;
            $coupon->customer_id = $request->customer_id;
            $coupon->limit = $request->limit;
            $coupon->discount_type = 'percentage';
            $coupon->discount = 0;
            $coupon->max_discount = 0;
        }
    
        if ($request->coupon_type == 'first_order') {
            $coupon->coupon_bearer = 'inhouse';
            $coupon->seller_id = NULL;
            $coupon->customer_id = 0;
            $coupon->limit = 0;
        }
    
        $coupon->corporate_id = $request->corporate_id;
    
        if (!empty($request->corporate_id)) {
            $corporate = CorporateCoupon::find($request->corporate_id);
            $coupon->corporate_type = $corporate ? $corporate->corporate_name : null;
        } else {
            $coupon->corporate_type = null;
        }
    
        $coupon->save();
    
        Toastr::success('Coupon updated successfully!');
        return back();
    }

    public function status(Request $request)
    {
        $coupon = Coupon::where(['added_by' => 'admin'])->find($request->id);
        $coupon->status = $request->status;
        $coupon->save();
        Toastr::success('Coupon status updated!');
        return back();
    }

    public function quick_view_details(Request $request)
    {
        $coupon = Coupon::where(['added_by' => 'admin'])->find($request->id);

        return response()->json([
            'view' => view('admin-views.coupon.details-quick-view', compact('coupon'))->render(),
        ]);
    }

    public function delete($id)
    {
        $coupon = Coupon::where(['added_by' => 'admin'])->find($id);
        $coupon->delete();
        Toastr::success('Coupon deleted successfully!');
        return back();
    }

    public function ajax_get_seller(Request $request)
    {
        $sellers = Seller::with('shop')->approved()->get();
        $output='<option value="" disabled selected>Select Seller</option>';
        $output.='<option value="0">All Seller</option>';
        if($request->coupon_bearer == 'inhouse') {
            $output .= '<option value="inhouse">Inhouse</option>';
        }
        foreach($sellers as $seller)
        {
            $output .= '<option value="'.$seller->id.'">'.$seller->shop->name.'</option>';
        }
        echo $output;
    }
}
