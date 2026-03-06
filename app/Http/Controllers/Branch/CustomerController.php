<?php

namespace App\Http\Controllers\Branch;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\Order;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Model\Subscription;
use App\Model\BusinessSetting;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Model\CorporateUser;
use App\Model\DairyRoute;
use App\Model\CustomerType;

class CustomerController extends Controller
{
    public function customer_list(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $customers = User::with(['orders'])
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('f_name', 'like', "%{$value}%")
                            ->orWhere('l_name', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%");
                    }
                });
            $query_param = ['search' => $request['search']];
        } else {
            $customers = User::with(['orders']);
        }
        $customers = $customers->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        
        foreach ($customers as $customer) {
            $corporateUser = CorporateUser::where('customer_id', $customer->id)
                ->orderBy('created_at', 'desc')
                ->first();
    
            $customer->corporate_name = $corporateUser ? $corporateUser->corporate_name : ($customer->user_type ?? NULL);
        }
        
        $customer_types = CustomerType::active()->get();
        
        $remove_flag = Helpers::get_business_settings('remove_flag') ?? 0;
        return view('branch-views.customer.list', compact('customers', 'search','customer_types', 'remove_flag'));
    }
    
    public function add_new(Request $request){
        try{
            
            $is_distribution=Helpers::get_business_settings('is_distribution_app');
            $telephone_codes = TELEPHONE_CODES;
            $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
            $customer_types = CustomerType::active()->get();
            return view('branch-views.customer.add-new',compact('telephone_codes','is_distribution','country_code','customer_types'));

        } catch (\Exception $exception) {

            Toastr::error('Something Went Wrong: ' . $exception->getMessage());
            return back();
            
        }  
    }

    

    

    public function create_customer(Request $request){
        
        try{
            
            $request->validate([
                'f_name'            => 'required',
                'email'             => 'required|email|unique:users',
                'phone'             => 'unique:users',
                'password'          => 'required|min:8|same:confirm_password'
            ], [
                'f_name.required'   => 'First name is required',
            ]);


            $user = User::create([
                'f_name'            => $request['f_name'],
                'l_name'            => $request['l_name'],
                'email'             => $request['email'],
                'phone'             => $request['country_code'].$request['phone'],
                'country_code'      => $request['country_code'],
                'is_active'         => 1,
                'checked'           => 0,
                'password'          => bcrypt($request['password']),
                'decrypt_password'  => $request['password'],
                'route_id'          => $request['route_type'],
                'priority'          => $request['priority'],
                // ✅ USER TYPE (FIX)
                'user_sale_type'    => $request->user_type_id ?? 0,   // ID
                'user_type'         => $request->user_type_name ?? NULL, // NAME
            ]);

            Toastr::success('Customer Created Successfully ...!');
            return redirect()->route('branch.customer.list');
            
        } catch (\Exception $exception) {
            
            Toastr::error('Something Went Wrong: ' . $exception->getMessage());
            return back();
            
        }
    }

    public function status_update(Request $request)
    {
        User::where(['id' => $request['id']])->update([
            'is_active' => $request['status']
        ]);

        DB::table('oauth_access_tokens')
            ->where('user_id', $request['id'])
            ->delete();

        return response()->json([], 200);
    }

    public function view(Request $request, $id)
    {

        $customer = User::find($id);
        if (isset($customer)) {
            $query_param = [];
            $search = $request['search'];
            $orders = Order::where(['customer_id' => $id]);
            if ($request->has('search')) {

                $orders = $orders->where('id', 'like', "%{$search}%");
                $query_param = ['search' => $request['search']];
            }
            $orders = $orders->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
            return view('branch-views.customer.customer-view', compact('customer', 'orders', 'search'));
        }
        Toastr::error('Customer not found!');
        return back();
    }

    public function delete($id)
    {
        $customer = User::find($id);
        $customer->delete();
        Toastr::success('Customer deleted successfully!');
        return back();
    }

    public function subscriber_list(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        if ($request->has('search')) {
            $subscription_list = Subscription::where('email','like', "%{$search}%");

            $query_param = ['search' => $request['search']];
        } else {
        $subscription_list = new Subscription;
        }
        $subscription_list = $subscription_list->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
        return view('branch-views.customer.subscriber-list',compact('subscription_list','search'));
    }

    public function customer_settings()
    {
        $data = BusinessSetting::where('type','like','wallet_%')->orWhere('type','like','loyalty_point_%')->get();
        $data = array_column($data->toArray(), 'value','type');

        return view('branch-views.customer.customer-settings', compact('data'));
    }

    // public function customer_update_settings(Request $request)
    // {
    //     if (env('APP_MODE') == 'demo') {
    //         Toastr::info(\App\CPU\translate('update_option_is_disable_for_demo'));
    //         return back();
    //     }

    //     $request->validate([
    //         'add_fund_bonus'=>'nullable|numeric|max:100|min:0',
    //         'loyalty_point_exchange_rate'=>'nullable|numeric',
    //     ]);
    //     BusinessSetting::updateOrInsert(['type' => 'wallet_status'], [
    //         'value' => $request['customer_wallet']??0
    //     ]);
    //     BusinessSetting::updateOrInsert(['type' => 'loyalty_point_status'], [
    //         'value' => $request['customer_loyalty_point']??0
    //     ]);
    //     BusinessSetting::updateOrInsert(['type' => 'wallet_add_refund'], [
    //         'value' => $request['refund_to_wallet']??0
    //     ]);
    //     BusinessSetting::updateOrInsert(['type' => 'loyalty_point_exchange_rate'], [
    //         'value' => $request['loyalty_point_exchange_rate']??0
    //     ]);
    //     BusinessSetting::updateOrInsert(['type' => 'loyalty_point_item_purchase_point'], [
    //         'value' => $request['item_purchase_point']??0
    //     ]);
    //     BusinessSetting::updateOrInsert(['type' => 'loyalty_point_minimum_point'], [
    //         'value' => $request['minimun_transfer_point']??0
    //     ]);

    //     Toastr::success(\App\CPU\translate('customer_settings_updated_successfully'));
    //     return back();
    // }
    
    public function customer_update_settings(Request $request)
    {
        if (env('APP_MODE') == 'demo') {
            Toastr::info(\App\CPU\translate('update_option_is_disable_for_demo'));
            return back();
        }

        $request->validate([
            'add_fund_bonus'=>'nullable|numeric|max:100|min:0',
            'loyalty_point_exchange_rate'=>'nullable|numeric',
        ]);
        BusinessSetting::updateOrInsert(['type' => 'wallet_status'], [
            'value' => $request['customer_wallet']??0
        ]);
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_status'], [
            'value' => $request['customer_loyalty_point']??0
        ]);
        BusinessSetting::updateOrInsert(['type' => 'wallet_add_refund'], [
            'value' => $request['refund_to_wallet']??0
        ]);
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_exchange_rate'], [
            'value' => $request['loyalty_point_exchange_rate']??0
        ]);
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_item_purchase_point'], [
            'value' => $request['item_purchase_point']??0
        ]);
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_minimum_point'], [
            'value' => $request['minimun_transfer_point']??0
        ]);
        
        
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_bill_value_active'], [
            'value' => $request['loyalty_point_bill_value_active'] == true ? 1 : 0
        ]);
        
        
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_item_order_amount'], [
            'value' => $request['loyalty_point_item_order_amount']??0
        ]);
        
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_accumulate_rupees_spent'], [
            'value' => $request['loyalty_point_accumulate_rupees_spent']??0
        ]);
        
        BusinessSetting::updateOrInsert(['type' => 'loyalty_point_accumulate_points_earned'], [
            'value' => $request['loyalty_point_accumulate_points_earned']??0
        ]);

        Toastr::success(\App\CPU\translate('customer_settings_updated_successfully'));
        return back();
    }

    public function get_customers(Request $request){
        $key = explode(' ', $request['q']);
        $data = User::where('id','!=',0)->
        where(function ($q) use ($key) {
            foreach ($key as $value) {
                $q->orWhere('f_name', 'like', "%{$value}%")
                ->orWhere('l_name', 'like', "%{$value}%")
                ->orWhere('phone', 'like', "%{$value}%");
            }
        })
        ->limit(8)
        ->get([DB::raw('id, CONCAT(f_name, " ", l_name, " (", phone ,")") as text')]);
        if($request->all) $data[]=(object)['id'=>false, 'text'=>trans('messages.all')];


        return response()->json($data);
    }


    /**
     * Export product list by excel
     * @param Request $request
     * @param $type
     */
    public function export(Request $request){

        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $customers = User::with(['orders'])
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('f_name', 'like', "%{$value}%")
                            ->orWhere('l_name', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%");
                    }
                });
        } else {
            $customers = User::with(['orders']);
        }
                  $items = $customers->latest()->get([
                'id',
                'name',
                'f_name',
                'l_name',
                'phone',
                'image',
                'email',
                'created_at',
                'updated_at',
                'street_address',
                'country',
                'city',
                'zip',
                'house_no',
                'apartment_no',
                'is_active',
                'payment_card_last_four',
                'payment_card_brand',
                'payment_card_fawry_token',
                'login_medium',
                'social_id',
                'is_phone_verified',
                'is_email_verified',
                'wallet_balance',
                'loyalty_point',
            ]);


      return (new FastExcel($items))->download('customer_list.xlsx', function ($user) {
          
           $corporateUser = CorporateUser::where('customer_id', $user->id)
                ->orderBy('created_at', 'desc') // Get the latest
                ->first();
            
            $corporate_name = $corporateUser ? $corporateUser->corporate_name : ($user->user_type ?? NULL);
          
            return [
                'Customer Code' => $user->id,
                'Customer Type' => $corporate_name,
                'Name' => $user->name,
                'First Name' => $user->f_name,
                'Last Name' => $user->l_name,
                'Phone' => $user->phone,
                'Image' => $user->image,
                'Email' => $user->email,
                'Date' => $user->created_at->format('Y-m-d h:i A'),
                // 'Updated At' => $user->updated_at,
                // 'Street Address' => $user->street_address,
                // 'Country' => $user->country,
                // 'City' => $user->city,
                // 'Zip' => $user->zip,
                // 'House No' => $user->house_no,
                // 'Apartment No' => $user->apartment_no,
                'Is Active' => $user->is_active,
                // 'Payment Card Last Four' => $user->payment_card_last_four,
                // 'Payment Card Brand' => $user->payment_card_brand,
                // 'Payment Card Fawry Token' => $user->payment_card_fawry_token,
                // 'Login Medium' => $user->login_medium,
                // 'Social ID' => $user->social_id,
                // 'Is Phone Verified' => $user->is_phone_verified,
                // 'Is Email Verified' => $user->is_email_verified,
                'Wallet Balance' => $user->wallet_balance,
                'Loyalty Point' => $user->loyalty_point,
               
                'Total Orders' => $user->orders()->count(), 
            ];
        });

    }
    
    
    public function edit_customer(Request $request,$id){

        try{

            $customer = User::find($id);
            $corporate_customer = CorporateUser::where('customer_id', $id)
                ->orderBy('created_at', 'desc')
                ->first();

            if (isset($customer)) {

                $telephone_codes = TELEPHONE_CODES;

                $is_distribution=Helpers::get_business_settings('is_distribution_app');

               
                $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
                $customer_types = CustomerType::active()->get();
                return view('branch-views.customer.edit',compact('customer','telephone_codes','is_distribution','corporate_customer', 'country_code','customer_types'));

            }

            Toastr::error('Customer not found!');

            return back();

        } catch (\Exception $exception) {

            Toastr::error('Something Went Wrong: ' . $exception->getMessage());

            return back();

        }

        

    }

    

    public function update_customer(Request $request, $id)
    {

        try {

            $customer = User::findOrFail($id); // Safer than find()
            
            // Validate input
            $request->validate([
                'f_name'            => 'required',
                'email'             => 'required|email|unique:users,email,' . $id,
                'phone'             => 'nullable|unique:users,phone,' . $id,
                'dob'               => 'nullable|date',
            ], [
                'f_name.required'   => 'First name is required',
            ]);

    

            if (Helpers::get_business_settings('is_distribution_app') == 1) {
                $request->validate([
                    'business_name'     => 'required',
                    'shop_address'      => 'required',
                ]);
            }

            // Update fields
            $customer->f_name               = $request->f_name;
            $customer->l_name               = $request->l_name;
            $customer->email                = $request->email;
            $customer->phone                = $request->country_code.$request->phone;
            $customer->country_code         = $request->country_code;
            $customer->shop_address         = $request->shop_address ?? null;
            $customer->business_name        = $request->business_name ?? null;
            $customer->route_id             = $request->route_type;
            $customer->priority             = $request->priority;
            
            // ✅ USER TYPE (FIXED)
            $customer->user_sale_type = $request->user_type_id;   // ID
            $customer->user_type      = $request->user_type_name; // NAME
            
            // Update password if it's different
            if ($request->password != $customer->password) {
                
                $customer->password         = bcrypt($request->password);
                $customer->decrypt_password = $request->password;
                
            }
            
            $customer->save();
            
            Toastr::success('Customer Updated Successfully!');
            return redirect()->route('branch.customer.list');

        } catch (\Exception $exception) {
            
            Toastr::error('Something went wrong: ' . $exception->getMessage());
            return back();
            
        }
    }
    
    public function store(Request $request){

        try{

            

            if($request['route_name']==""||$request['route_name']==null){

                Toastr::warning('Route Name is required!');
                return back();

            }

            

            $data=DairyRoute::where(['route'=>$request['route_name'],'branch_id'=>$request['branch_id']??1])->get();

            if($data->count()==0){

                $dp = new DairyRoute();
                $dp->route=$request['route_name'];
                $dp->branch_id=$request['branch_id'] ?? 1;
                $dp->status=1;
                $dp->created_at=date('Y-m-d H:i:s',strtotime(now()));
                $dp->updated_at=date('Y-m-d H:i:s',strtotime(now()));
                $dp->save();

                Toastr::success('Route Added Successfully');
                return back();

            }else{

                Toastr::warning('Route name already existed with this branch !');
                return back();
            }

        } catch (\Exception $exception) {

            Toastr::error('Something Went Wrong: ' . $exception->getMessage());
            return back();

        }
    }
}
// class CustomerController extends Controller
// {
//     public function customer_list(Request $request)
//     {
//         $query_param = [];
//         $search = $request['search'];
//         if ($request->has('search')) {
//             $key = explode(' ', $request['search']);
//             $customers = User::with(['orders'])
//                 ->where(function ($q) use ($key) {
//                     foreach ($key as $value) {
//                         $q->orWhere('f_name', 'like', "%{$value}%")
//                             ->orWhere('l_name', 'like', "%{$value}%")
//                             ->orWhere('phone', 'like', "%{$value}%")
//                             ->orWhere('email', 'like', "%{$value}%");
//                     }
//                 });
//             $query_param = ['search' => $request['search']];
//         } else {
//             $customers = User::with(['orders']);
//         }
//         $customers = $customers->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
//         return view('branch-views.customer.list', compact('customers', 'search'));
//     }

//     public function status_update(Request $request)
//     {
//         User::where(['id' => $request['id']])->update([
//             'is_active' => $request['status']
//         ]);

//         DB::table('oauth_access_tokens')
//             ->where('user_id', $request['id'])
//             ->delete();

//         return response()->json([], 200);
//     }

//     public function view(Request $request, $id)
//     {

//         $customer = User::find($id);
//         if (isset($customer)) {
//             $query_param = [];
//             $search = $request['search'];
//             $orders = Order::where(['customer_id' => $id]);
//             if ($request->has('search')) {

//                 $orders = $orders->where('id', 'like', "%{$search}%");
//                 $query_param = ['search' => $request['search']];
//             }
//             $orders = $orders->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
//             return view('branch-views.customer.customer-view', compact('customer', 'orders', 'search'));
//         }
//         Toastr::error('Customer not found!');
//         return back();
//     }

//     public function delete($id)
//     {
//         $customer = User::find($id);
//         $customer->delete();
//         Toastr::success('Customer deleted successfully!');
//         return back();
//     }

//     public function subscriber_list(Request $request)
//     {
//         $query_param = [];
//         $search = $request['search'];
//         if ($request->has('search')) {
//             $subscription_list = Subscription::where('email','like', "%{$search}%");

//             $query_param = ['search' => $request['search']];
//         } else {
//         $subscription_list = new Subscription;
//         }
//         $subscription_list = $subscription_list->latest()->paginate(Helpers::pagination_limit())->appends($query_param);
//         return view('branch-views.customer.subscriber-list',compact('subscription_list','search'));
//     }

//     public function customer_settings()
//     {
//         $data = BusinessSetting::where('type','like','wallet_%')->orWhere('type','like','loyalty_point_%')->get();
//         $data = array_column($data->toArray(), 'value','type');

//         return view('branch-views.customer.customer-settings', compact('data'));
//     }

//     public function customer_update_settings(Request $request)
//     {
//         if (env('APP_MODE') == 'demo') {
//             Toastr::info(\App\CPU\translate('update_option_is_disable_for_demo'));
//             return back();
//         }

//         $request->validate([
//             'add_fund_bonus'=>'nullable|numeric|max:100|min:0',
//             'loyalty_point_exchange_rate'=>'nullable|numeric',
//         ]);
//         BusinessSetting::updateOrInsert(['type' => 'wallet_status'], [
//             'value' => $request['customer_wallet']??0
//         ]);
//         BusinessSetting::updateOrInsert(['type' => 'loyalty_point_status'], [
//             'value' => $request['customer_loyalty_point']??0
//         ]);
//         BusinessSetting::updateOrInsert(['type' => 'wallet_add_refund'], [
//             'value' => $request['refund_to_wallet']??0
//         ]);
//         BusinessSetting::updateOrInsert(['type' => 'loyalty_point_exchange_rate'], [
//             'value' => $request['loyalty_point_exchange_rate']??0
//         ]);
//         BusinessSetting::updateOrInsert(['type' => 'loyalty_point_item_purchase_point'], [
//             'value' => $request['item_purchase_point']??0
//         ]);
//         BusinessSetting::updateOrInsert(['type' => 'loyalty_point_minimum_point'], [
//             'value' => $request['minimun_transfer_point']??0
//         ]);

//         Toastr::success(\App\CPU\translate('customer_settings_updated_successfully'));
//         return back();
//     }

//     public function get_customers(Request $request){
//         $key = explode(' ', $request['q']);
//         $data = User::where('id','!=',0)->
//         where(function ($q) use ($key) {
//             foreach ($key as $value) {
//                 $q->orWhere('f_name', 'like', "%{$value}%")
//                 ->orWhere('l_name', 'like', "%{$value}%")
//                 ->orWhere('phone', 'like', "%{$value}%");
//             }
//         })
//         ->limit(8)
//         ->get([DB::raw('id, CONCAT(f_name, " ", l_name, " (", phone ,")") as text')]);
//         if($request->all) $data[]=(object)['id'=>false, 'text'=>trans('messages.all')];


//         return response()->json($data);
//     }


//     /**
//      * Export product list by excel
//      * @param Request $request
//      * @param $type
//      */
//     public function export(Request $request){

//         if ($request->has('search')) {
//             $key = explode(' ', $request['search']);
//             $customers = User::with(['orders'])
//                 ->where(function ($q) use ($key) {
//                     foreach ($key as $value) {
//                         $q->orWhere('f_name', 'like', "%{$value}%")
//                             ->orWhere('l_name', 'like', "%{$value}%")
//                             ->orWhere('phone', 'like', "%{$value}%")
//                             ->orWhere('email', 'like', "%{$value}%");
//                     }
//                 });
//         } else {
//             $customers = User::with(['orders']);
//         }
//                   $items = $customers->latest()->get([
//                 'id',
//                 'name',
//                 'f_name',
//                 'l_name',
//                 'phone',
//                 'image',
//                 'email',
//                 'created_at',
//                 'updated_at',
//                 'street_address',
//                 'country',
//                 'city',
//                 'zip',
//                 'house_no',
//                 'apartment_no',
//                 'is_active',
//                 'payment_card_last_four',
//                 'payment_card_brand',
//                 'payment_card_fawry_token',
//                 'login_medium',
//                 'social_id',
//                 'is_phone_verified',
//                 'is_email_verified',
//                 'wallet_balance',
//                 'loyalty_point',
//             ]);


//       return (new FastExcel($items))->download('customer_list.xlsx', function ($user) {
//             return [
//                 'ID' => $user->id,
//                 'Name' => $user->name,
//                 'First Name' => $user->f_name,
//                 'Last Name' => $user->l_name,
//                 'Phone' => $user->phone,
//                 'Image' => $user->image,
//                 'Email' => $user->email,
//                 'Created At' => $user->created_at,
//                 'Updated At' => $user->updated_at,
//                 'Street Address' => $user->street_address,
//                 'Country' => $user->country,
//                 'City' => $user->city,
//                 'Zip' => $user->zip,
//                 'House No' => $user->house_no,
//                 'Apartment No' => $user->apartment_no,
//                 'Is Active' => $user->is_active,
//                 'Payment Card Last Four' => $user->payment_card_last_four,
//                 'Payment Card Brand' => $user->payment_card_brand,
//                 'Payment Card Fawry Token' => $user->payment_card_fawry_token,
//                 'Login Medium' => $user->login_medium,
//                 'Social ID' => $user->social_id,
//                 'Is Phone Verified' => $user->is_phone_verified,
//                 'Is Email Verified' => $user->is_email_verified,
//                 'Wallet Balance' => $user->wallet_balance,
//                 'Loyalty Point' => $user->loyalty_point,
//             ];
//         });

//     }
// }
