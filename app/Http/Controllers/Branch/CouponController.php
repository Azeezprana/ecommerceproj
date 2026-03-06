<?php

namespace App\Http\Controllers\Branch;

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
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class CouponController extends Controller
{
    public function add_new(Request $request)
    {
        $branch_id = auth('branch')->id() ?? 1;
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
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('branch-views.coupon.add-new', compact('cou', 'customers', 'sellers', 'search','corporate_coupons', 'remove_flag'));
    }

    public function store(Request $request)
    {
        $branch_id = auth('branch')->id() ?? 1;
    
        // Prevent adding coupon in "All Branches"
        if ($branch_id == 'all') {
            return response()->json([
                'error' => 'Please switch to a specific branch before adding a coupon!'
            ], 422);
        }
    
        $validator = Validator::make($request->all(), [
            'coupon_type' => 'required',
            'coupon_bearer' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            'seller_id' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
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
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }
    
        // Business validations
        if ($request->discount_type == 'amount' && $request->discount > $request->min_purchase) {
            return response()->json([
                'error' => 'The minimum purchase amount must be greater than discount amount'
            ], 422);
        }
    
        if (strtotime($request->start_date) > strtotime($request->expire_date)) {
            return response()->json([
                'error' => 'Start date must be before expiry date!'
            ], 422);
        }
    
        if ($request->discount_type === 'percentage' && $request->discount > 100) {
            return response()->json([
                'error' => 'Discount percentage cannot exceed 100%!'
            ], 422);
        }
    
        if (!empty($request->limit) && (!is_numeric($request->limit) || $request->limit <= 0)) {
            return response()->json([
                'error' => 'Limit must be a positive number!'
            ], 422);
        }
        
        try{
            
        
        // Save coupon
        $coupon = new Coupon();
        $coupon->branch_id = $branch_id;
        $coupon->coupon_type = $request->coupon_type;
        $coupon->title = $request->title;
        $coupon->code = $request->code;
        $coupon->start_date = $request->start_date;
        $coupon->expire_date = $request->expire_date;
        $coupon->status = 1;
        $coupon->min_purchase = Convert::usd($request->min_purchase);
    
        if ($request->coupon_type == 'discount_on_purchase' || $request->coupon_type == 'free_delivery') {
            $coupon->coupon_bearer = $request->coupon_bearer;
            $coupon->seller_id = $request->seller_id == 'inhouse' ? null : $request->seller_id;
            $coupon->customer_id = $request->customer_id;
            $coupon->limit = $request->limit;
        }
    
        if ($request->coupon_type == 'discount_on_purchase' || $request->coupon_type == 'first_order') {
            $coupon->discount_type = $request->discount_type;
            $coupon->customer_id = 0;
            $coupon->discount = $request->discount_type == 'amount'
                ? Convert::usd($request->discount)
                : $request->discount;
    
            $coupon->max_discount = Convert::usd(
                $request->max_discount != null ? $request->max_discount : $request->discount
            );
        }
    
        $coupon->corporate_id = $request->corporate_id;
    
        if (!empty($request->corporate_id)) {
            $corporate = CorporateCoupon::find($request->corporate_id);
            $coupon->corporate_type = $corporate ? $corporate->corporate_name : null;
        }
    
        $coupon->save();
    
        return response()->json([
            'success' => true,
            'message' => 'Coupon added successfully!'
        ]);
        } catch(\Exeption $ex){
            return response()->json([
                'error' => $ex->get_message()
            ], 422);
        }
    }

    public function edit($id)
    {
        $sellers = Seller::with('shop')->approved()->get();
        $customers = User::where('id', '<>', '0')->get();
        $c = Coupon::where(['added_by' => 'admin'])->find($id);
        $corporate_coupons = CorporateCoupon::where('status',1)->get();
        if(!$c){
            Toastr::error('Invalid Coupon!');
            return redirect()->route('branch.coupon.add-new');
        }
        return view('branch-views.coupon.edit', compact('c', 'customers', 'sellers','corporate_coupons'));
    }

    public function update(Request $request, $id)
    {
        $branch_id = auth('branch')->id() ?? 1;
        // 🔹 Prevent adding coupon in "All Branches"
        if ($branch_id == 'all') {
            Toastr::error('Please switch to a specific branch before updating a coupon!');
            return redirect()->back();
        }
        $request->validate([
            'coupon_type' => 'required',
            'coupon_bearer' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
            'seller_id' => 'required_if:coupon_type,discount_on_purchase,free_delivery',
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

        if($request->discount_type == 'amount' && $request->discount > $request->min_purchase){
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
        $coupon->branch_id = $branch_id;
        $coupon->coupon_type = $request->coupon_type;
        $coupon->title = $request->title;
        $coupon->code = $request->code;
        $coupon->start_date = $request->start_date;
        $coupon->expire_date = $request->expire_date;
        $coupon->min_purchase = Convert::usd($request->min_purchase);

        if ($request->coupon_type == 'discount_on_purchase') {
            $coupon->coupon_bearer = $request->coupon_bearer;
            $coupon->seller_id = $request->seller_id == 'inhouse' ? NULL : $request->seller_id;
            $coupon->customer_id = $request->customer_id;
            $coupon->limit = $request->limit;
            $coupon->discount_type = $request->discount_type;
            $coupon->discount = $request->discount_type == 'amount' ? Convert::usd($request->discount) : $request['discount'];
            $coupon->max_discount = Convert::usd($request->max_discount != null ? $request->max_discount : $request->discount);
        } elseif ($request->coupon_type == 'free_delivery') {
            $coupon->coupon_bearer = $request->coupon_bearer;
            $coupon->seller_id = $request->seller_id == 'inhouse' ? NULL : $request->seller_id;
            $coupon->customer_id = $request->customer_id;
            $coupon->limit = $request->limit;

            $coupon->discount_type = 'percentage';
            $coupon->discount = 0;
            $coupon->max_discount = 0;
        } elseif ($request->coupon_type == 'first_order') {
            $coupon->discount_type = $request->discount_type;
            $coupon->discount = $request->discount_type == 'amount' ? Convert::usd($request->discount) : $request['discount'];
            $coupon->max_discount = Convert::usd($request->max_discount != null ? $request->max_discount : $request->discount);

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
            'view' => view('branch-views.coupon.details-quick-view', compact('coupon'))->render(),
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
