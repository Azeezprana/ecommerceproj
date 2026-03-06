<?php

namespace App\Http\Controllers\Admin;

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
use App\Model\Village;
use App\Model\CustomerApprovalLog;
use Illuminate\Support\Arr;
use App\CPU\CustomerManager;


class CustomerController extends Controller
{
    public function customer_list(Request $request)
    {
        $query_param = [];
        $search = $request['search'];
        $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag');
        
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $customers = User::with(['orders'])
                ->where('approval_status', '!=', 0)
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
            $customers = User::with(['orders'])
                        ->where('approval_status', '!=', 0);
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
        return view('admin-views.customer.list', compact('customers', 'search','customer_types','prompt_membership_flag','remove_flag'));
    }
    
    public function add_new(Request $request){
        try{
            
            $is_distribution=Helpers::get_business_settings('is_distribution_app');
            $telephone_codes = TELEPHONE_CODES;
            $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
            $customer_types = CustomerType::active()->get();
            return view('admin-views.customer.add-new',compact('telephone_codes','is_distribution','country_code','customer_types'));

        } catch (\Exception $exception) {

            Toastr::error('Something Went Wrong: ' . $exception->getMessage());
            return back();
            
        }  
    }

    

    public function create_customer(Request $request)
    {
        try {
            // Get the prompt_membership_flag setting
            $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
            // Initialize validation rules
            $validationRules = [
                'f_name'            => 'required',
                'email'             => 'required|email|unique:users',
                'phone'             => 'unique:users',
                'password'          => 'required|min:8|same:confirm_password',
            ];
    
            // If the prompt_membership_flag is enabled, validate village_id and prompt_membership_id
            if ($prompt_membership_flag == 1) {
                $validationRules['village_id'] = 'required|exists:villages,id';
                $validationRules['prompt_membership_id'] = 'nullable|max:20'; // Allow empty but limit to 20 characters
            }
    
            // Validation messages
            $validationMessages = [
                'f_name.required'   => 'First name is required',
                'village_id.required' => 'Village selection is required',
                'prompt_membership_id.max' => 'Membership ID should be up to 20 characters',
            ];
    
            // Validate the request
            $request->validate($validationRules, $validationMessages);
    
            // Create the customer, save village_id and prompt_membership_id conditionally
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
                // Save the fields conditionally based on the flag
                'prompt_membership_id'     => $prompt_membership_flag == 1 ? $request['prompt_membership_id'] : '',
                'village_id'        => $prompt_membership_flag == 1 ? $request['village_id'] : '',
                'route_id'          => $request['route_type'],
                'priority'          => $request['priority'],
                'user_sale_type'    => $request->user_type_id ?? 0,   // ID
                'user_type'         => $request->user_type_name ?? NULL, // NAME
            ]);
    
            // Success message
            Toastr::success('Customer Created Successfully ...!');
            return redirect()->route('admin.customer.list');
    
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Return with errors if validation fails
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $exception) {
            // General error handling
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
            return view('admin-views.customer.customer-view', compact('customer', 'orders', 'search'));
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
        return view('admin-views.customer.subscriber-list',compact('subscription_list','search'));
    }

    public function customer_settings()
    {
        $data = BusinessSetting::where('type','like','wallet_%')->orWhere('type','like','loyalty_point_%')->get();
        $data = array_column($data->toArray(), 'value','type');

        return view('admin-views.customer.customer-settings', compact('data'));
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
    // public function export(Request $request)
    // {
    //     // Check the prompt_membership_flag
    //     $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        
    //     // Fetch customers with relationships
    //     if ($request->has('search')) {
    //         $key = explode(' ', $request['search']);
    //         $customers = User::with(['orders', 'village']) // Include village relation if flag is on
    //             ->where(function ($q) use ($key) {
    //                 foreach ($key as $value) {
    //                     $q->orWhere('f_name', 'like', "%{$value}%")
    //                         ->orWhere('l_name', 'like', "%{$value}%")
    //                         ->orWhere('phone', 'like', "%{$value}%")
    //                         ->orWhere('email', 'like', "%{$value}%");
    //                 }
    //             });
    //     } else {
    //         $customers = User::with(['orders', 'village']);
    //     }
    
    //     // Fetch the customer data
    //     $items = $customers->latest()->get([
    //         'id',
    //         'f_name',
    //         'l_name',
    //         'phone',
    //         'image',
    //         'email',
    //         'created_at',
    //         'is_active',
    //         'wallet_balance',
    //         'loyalty_point',
    //         'prompt_membership_id',
    //         'village_id' // Ensure you are including village_id
    //     ]);
        
    //     // Return Excel file
    //     return (new FastExcel($items))->download('customer_list.xlsx', function ($user) use ($prompt_membership_flag) {
    //         // Access the village name from the relation (if exists)
    //         $village_name = $user->village ? $user->village->name : 'N/A'; // Default to 'N/A' if village is null
            
    //         // Get the corporate name (if exists)
    //         $corporateUser = CorporateUser::where('customer_id', $user->id)
    //             ->orderBy('created_at', 'desc') // Get the latest
    //             ->first();
    //         $corporate_name = $corporateUser ? $corporateUser->corporate_name : null;
    
    //         // Initialize the data for the Excel columns
    //         $columns = [
    //             'Customer Code' => $user->id,
    //             'Customer Type' => $corporate_name,
    //             'Name' => $user->f_name . ' ' . $user->l_name, // Combining first and last name
    //             'Phone' => $user->phone,
    //             'Image' => $user->image,
    //             'Email' => $user->email,
    //             'Date' => $user->created_at->format('Y-m-d h:i A'),
    //             'Is Active' => $user->is_active,
    //             'Wallet Balance' => $user->wallet_balance,
    //             'Loyalty Point' => $user->loyalty_point,
    //             'Total Orders' => $user->orders()->count()
    //         ];
    
    //         // Add village name and membership id to columns if the flag is enabled
    //         if ($prompt_membership_flag) {
    //             $columns['Village Name'] = $village_name; // Add village name
    //             $columns['Membership ID'] = $user->prompt_membership_id ?? ''; // Include Membership ID
    //         }
    
    //         return $columns;
    //     });
    // }
    
    
    public function export(Request $request)
    {
        // Check the prompt_membership_flag
        $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
        
        // Fetch customers with relationships
        if ($request->has('search')) {
            $key = explode(' ', $request['search']);
            $customers = User::with(['orders', 'village']) // Include village relation if flag is on
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('f_name', 'like', "%{$value}%")
                            ->orWhere('l_name', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%");
                    }
                });
        } else {
            $customers = User::with(['orders', 'village']);
        }
    
        // Fetch the customer data
        $items = $customers->latest()->get([
            'id',
            'f_name',
            'l_name',
            'phone',
            'image',
            'email',
            'created_at',
            'is_active',
            'wallet_balance',
            'loyalty_point',
            'prompt_membership_id',
            'village_id',
            'street_address'
        ]);
        
        // Return Excel file
        return (new FastExcel($items))->download('customer_list.xlsx', function ($user) use ($prompt_membership_flag) {
            // Access the village name from the relation (if exists)
            $village_name = $user->village ? $user->village->name : 'N/A'; // Default to 'N/A' if village is null
            
            // Get the corporate name (if exists)
            $corporateUser = CorporateUser::where('customer_id', $user->id)
                ->orderBy('created_at', 'desc') // Get the latest
                ->first();
            $corporate_name = $corporateUser ? $corporateUser->corporate_name : null;
    
            // ✅ KEEP YOUR OLD OUTPUT EXACTLY WHEN FLAG IS OFF
            // Initialize the data for the Excel columns
            $columns = [
                'Customer Code' => $user->id,
                'Customer Type' => $corporate_name,
                'Name' => $user->f_name . ' ' . $user->l_name, // Combining first and last name
                'Phone' => $user->phone,
                'Image' => $user->image,
                'Email' => $user->email,
                'Date' => $user->created_at->format('Y-m-d h:i A'),
                'Is Active' => $user->is_active,
                'Wallet Balance' => $user->wallet_balance,
                'Loyalty Point' => $user->loyalty_point,
                'Total Orders' => $user->orders()->count()
            ];
    
            // ✅ ONLY IF FLAG ENABLED → export in your required order
            if ($prompt_membership_flag) {
    
                // Put membership/village values (same values you already used)
                $membershipId = $user->prompt_membership_id ?? '';
                $dateValue    = $user->created_at->format('Y-m-d h:i A');
    
                // Build a NEW array in required order (no logic change, only order)
                $orderedColumns = [
                    'Date'          => $dateValue,
                    'Customer Code' => $user->id,
                    'Membership ID' => $membershipId,
                    'Name'          => $user->f_name . ' ' . $user->l_name,
                    'First Name'    => $user->f_name,
                    'Last Name'     => $user->l_name,
                    'Phone'         => $user->phone,
                    // If you have address column in your table, replace 'street_address' key accordingly
                    'Address'       => $user->street_address ?? '',
                    'Village'       => $village_name,
                    'Email'         => $user->email,
                    'Credit Balance'=> $user->wallet_balance,
                    'Total Orders'  => $user->orders()->count(),
                    'Is Active'     => $user->is_active,
                ];
    
                return $orderedColumns;
            }
    
            // ✅ FLAG OFF → return original columns as-is (unchanged)
            return $columns;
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
                
                return view('admin-views.customer.edit',compact('customer','telephone_codes','is_distribution','corporate_customer', 'country_code', 'customer_types'));

            }

            Toastr::error('Customer not found!');

            return back();

        } catch (\Exception $exception) {

            Toastr::error('Something Went Wrong: ' . $exception->getMessage());

            return back();

        }

        

    }

    

    // public function update_customer(Request $request, $id)
    // {

    //     try {

    //         $customer = User::findOrFail($id); // Safer than find()
            
    //         // Validate input
    //         $request->validate([
    //             'f_name'            => 'required',
    //             'email'             => 'required|email|unique:users,email,' . $id,
    //             'phone'             => 'nullable|unique:users,phone,' . $id,
    //             'dob'               => 'nullable|date',
    //         ], [
    //             'f_name.required'   => 'First name is required',
    //         ]);

    

    //         if (Helpers::get_business_settings('is_distribution_app') == 1) {
    //             $request->validate([
    //                 'business_name'     => 'required',
    //                 'shop_address'      => 'required',
    //             ]);
    //         }

    //         // Update fields
    //         $customer->f_name               = $request->f_name;
    //         $customer->l_name               = $request->l_name;
    //         $customer->email                = $request->email;
    //         $customer->phone                = $request->country_code.$request->phone;
    //         $customer->country_code         = $request->country_code;
    //         $customer->shop_address         = $request->shop_address ?? null;
    //         $customer->business_name        = $request->business_name ?? null;
    //         $customer->route_id             = $request->route_type;
    //         $customer->priority             = $request->priority;
    //         $customer->user_type            = $request->user_type;
            
    //         // Update password if it's different
    //         if ($request->password != $customer->password) {
                
    //             $customer->password         = bcrypt($request->password);
    //             $customer->decrypt_password = $request->password;
                
    //         }
            
    //         $customer->save();
            
    //         Toastr::success('Customer Updated Successfully!');
    //         return redirect()->route('admin.customer.list');

    //     } catch (\Exception $exception) {
            
    //         Toastr::error('Something went wrong: ' . $exception->getMessage());
    //         return back();
            
    //     }
    // }
    
    public function update_customer(Request $request, $id)
    {
        try {
            // Get the prompt_membership_flag setting
            $prompt_membership_flag = Helpers::get_business_settings('prompt_membership_flag') ?? 0;
    
            // Initialize validation rules
            $validationRules = [
                'f_name' => 'required',
                'email'  => 'required|email|unique:users,email,' . $id,
                'phone'  => 'nullable|unique:users,phone,' . $id,
                'dob'    => 'nullable|date',
            ];
    
            // Validation messages
            $validationMessages = [
                'f_name.required'            => 'First name is required',
                'village_id.required'        => 'Village selection is required',
                'prompt_membership_id.max'   => 'Membership ID should be up to 20 characters',
            ];
    
            // If the prompt_membership_flag is enabled
            if ($prompt_membership_flag == 1) {
                $validationRules['prompt_membership_id'] =
                    'nullable|max:20|unique:users,prompt_membership_id,' . $id;
                $validationRules['village_id'] = 'required|exists:villages,id';
            }
    
            // Apply validation
            $request->validate($validationRules, $validationMessages);
    
            // Additional checks for distribution app
            if (Helpers::get_business_settings('is_distribution_app') == 1) {
                $request->validate([
                    'business_name' => 'required',
                    'shop_address'  => 'required',
                ]);
            }
    
            // Retrieve the customer
            $customer = User::findOrFail($id);
    
            // Update prompt_membership_id
            if ($prompt_membership_flag == 1 && !empty($request->prompt_membership_id)) {
                $customer->prompt_membership_id = $request->prompt_membership_id;
            }
    
            // Update basic fields
            $customer->f_name        = $request->f_name;
            $customer->l_name        = $request->l_name;
            $customer->email         = $request->email;
            $customer->country_code  = $request->country_code;
            $customer->phone         = $request->phone
                ? $request->country_code . $request->phone
                : null;
    
            $customer->shop_address  = $request->shop_address ?? null;
            $customer->business_name = $request->business_name ?? null;
            $customer->route_id      = $request->route_type;
            $customer->priority      = $request->priority;
    
            // User type info
            $customer->user_sale_type = $request->user_type_id ?? 0;
            $customer->user_type      = $request->user_type_name ?? null;
    
            // Update password if provided
            if (!empty($request->password)) {
                $customer->password         = bcrypt($request->password);
                $customer->decrypt_password = $request->password;
            }
    
            // Update village_id
            if ($prompt_membership_flag == 1 && !empty($request->village_id)) {
                $customer->village_id = $request->village_id;
            }
    
            // Save
            $customer->save();
    
            Toastr::success('Customer Updated Successfully!');
            return redirect()->route('admin.customer.list');
    
        } catch (\Illuminate\Validation\ValidationException $e) {
    
            // ✅ FIXED: flatten validation errors properly
            Toastr::error(
                'Validation Error: ' . implode(', ', Arr::flatten($e->errors()))
            );
    
            return back()->withErrors($e->errors())->withInput();
    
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
    
    public function pending_approval(Request $request)
    {
        // Initialize the query parameters for pagination
        $query_param = [];
        $search = $request['search'];
    
        // Check if search term exists in the request
        if ($request->has('search')) {
            // Split the search term into individual words
            $key = explode(' ', $request['search']);
    
            // Query the customers who are pending or rejected and match any search criteria
            $customers = User::with('village') // Eager load the village relationship
                ->whereIn('approval_status', [0, 2]) // Only customers with 'pending' or 'rejected' status
                ->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        // Match by first name, last name, phone, or email
                        $q->orWhere('f_name', 'like', "%{$value}%")
                            ->orWhere('l_name', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%")
                            ->orWhere('prompt_membership_id', 'like', "%{$value}%")
                            ->orWhere('id', 'like', "%{$value}%");
                    }
                })
                ->orderByRaw("FIELD(approval_status, 0) DESC") // Order by 'pending' (0) first
                ->orderBy('created_at', 'desc')  
                ->paginate(10); // Pagination
    
            // Add search to query parameters for pagination
            $query_param = ['search' => $request['search']];
        } else {
            // If no search term is provided, simply get the pending or rejected customers
            $customers = User::with('village') // Eager load the village relationship
                ->whereIn('approval_status', [0, 2]) // Only customers with 'pending' or 'rejected' status
                ->orderByRaw("FIELD(approval_status, 0) DESC") // Order by 'pending' (0) first
                ->orderBy('created_at', 'desc')  
                ->paginate(10);
        }
    
        // Get the total count of pending and rejected customers (ignoring pagination)
        $totalPendingRejected = User::whereIn('approval_status', [0, 2])->count();
    
        // Return the view with the customers, search query, and total count
        return view('admin-views.customer.pending-list', compact('customers', 'search', 'totalPendingRejected'));
    }


    
    public function approve_customers(Request $request)
    {
        // Get the selected customer IDs from the request
        $customerIds = $request->input('customer_ids');
        
        if (empty($customerIds)) {
            return response()->json(['message' => 'No customers selected for approval'], 400);
        }
    
        try {
            // Loop through each selected customer ID to approve them
            foreach ($customerIds as $customerId) {
                // Find the user by ID
                $user = User::find($customerId);
    
                if (!$user) {
                    return response()->json(['message' => "User with ID $customerId not found"], 404);
                }
    
                // Create approval log
                CustomerApprovalLog::create([
                    'user_id' => $customerId,
                    'action' => 'approve',
                    'remarks' => null, // No remarks for approval
                ]);
    
                // Update the customer's approval status
                $user->approval_status = 1; // Approved
                $user->save();
                
                $msgsent = CustomerManager::sendCustomerApproveWhatsapp($user->phone);   
                
                $fcm_token = isset($user) ? $user->cm_firebase_token : null;
                
                if(!empty($fcm_token)) {
                    try {
                        
                        $data = [
                            'title' => translate('Customer'),
                            'description' => 'Approved',
                            'order_id' => '',
                            'image' => '',
                        ];
                        Helpers::send_push_notif_to_device($fcm_token, $data);
                        
                    } catch (\Exception $e) {
                    }
                }

            }
    
            // Return success response with a custom message
            return response()->json(['message' => 'Selected customers approved successfully.'], 200);
        } catch (\Exception $e) {
            // Log the exception
            \Log::error("Error approving customers: " . $e->getMessage());
    
            // Return an internal server error response
            return response()->json(['message' => 'Something went wrong, please try again later.'], 500);
        }
    }


        
    public function reject_customers(Request $request)
    {
        $customerIds = $request->input('customer_ids'); // Get selected customer IDs
        $rejectionReason = $request->input('rejection_reason'); // Get rejection reason
    
        if (empty($customerIds)) {
            return response()->json(['message' => 'No customers selected for rejection'], 400);
        }
    
        if (empty($rejectionReason)) {
            return response()->json(['message' => 'Rejection reason is required'], 400);
        }
    
        try {
            foreach ($customerIds as $customerId) {
                // Create rejection log
                CustomerApprovalLog::create([
                    'user_id' => $customerId, // The user being rejected
                    'action' => 'reject', // Action can be 'approve' or 'reject'
                    'remarks' => $rejectionReason, // Add rejection reason as remarks
                ]);
    
                // Update the customer approval status to rejected
                $user = User::find($customerId);
                $user->approval_status = 2; // Set as rejected
                $user->rejection_reason = $rejectionReason;
                $user->save();
                
                $msgsent = CustomerManager::sendCustomerRejectWhatsapp($user->phone, $rejectionReason);   
                
                $fcm_token = isset($user) ? $user->cm_firebase_token : null;
                
                if(!empty($fcm_token)) {
                    try {
                            $data = [
                                'title' => translate('Customer'),
                                'description' => 'Rejected',
                                'order_id' => '',
                                'image' => '',
                            ];
                            Helpers::send_push_notif_to_device($fcm_token, $data);
                        
                    } catch (\Exception $e) {
                    }
                }
            }
    
            return response()->json(['message' => 'Selected customers rejected successfully.']);
        } catch (\Exception $e) {
            // Log the exception
            \Log::error("Error rejecting customers: " . $e->getMessage());
            
            // Return an internal server error response
            return response()->json(['message' => 'Something went wrong, please try again later.'], 500);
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
//         return view('admin-views.customer.list', compact('customers', 'search'));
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
//             return view('admin-views.customer.customer-view', compact('customer', 'orders', 'search'));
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
//         return view('admin-views.customer.subscriber-list',compact('subscription_list','search'));
//     }

//     public function customer_settings()
//     {
//         $data = BusinessSetting::where('type','like','wallet_%')->orWhere('type','like','loyalty_point_%')->get();
//         $data = array_column($data->toArray(), 'value','type');

//         return view('admin-views.customer.customer-settings', compact('data'));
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
