<?php

namespace App\Http\Controllers\Web;

use App\CPU\CustomerManager;
use App\CPU\Helpers;
use App\CPU\ImageManager;
use App\CPU\OrderManager;
use App\Http\Controllers\Controller;
use App\Model\DeliveryCountryCode;
use App\Model\DeliveryMan;
use App\Model\DeliveryZipCode;
use App\Model\Order;
use App\Model\OrderDetail;
use App\Model\Product;
use App\Model\Review;
use App\Model\Seller;
use App\Model\ShippingAddress;
use App\Model\SupportTicket;
use App\Model\Wishlist;
use App\Model\RefundRequest;
use App\Traits\CommonTrait;
use App\User;
use Barryvdh\DomPDF\Facade as PDF;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use function App\CPU\translate;
use App\CPU\Convert;
use App\Model\ProductCompare;
use App\CPU\BackEndHelper;
use App\Model\BusinessSetting;
use function React\Promise\all;
use App\Model\CancellationReason;

class UserProfileController extends Controller
{
    use CommonTrait;

    public function __construct(
        private Order $order,
        private Seller $seller,
        private Product $product,
        private Review $review,
        private DeliveryMan $deliver_man,
        private ProductCompare $compare,
        private Wishlist $wishlist,
    )
    {

    }

    public function user_profile(Request $request)
    {
        $wishlists = $this->wishlist->whereHas('wishlistProduct', function ($q) {
            return $q;
        })->where('customer_id', auth('customer')->id())->count();
        $total_order = $this->order->where('customer_id', auth('customer')->id())->count();
        $total_loyalty_point = auth('customer')->user()->loyalty_point;
        $total_wallet_balance = auth('customer')->user()->wallet_balance;
        $addresses = ShippingAddress::where('customer_id', auth('customer')->id())->get();
        $customer_detail = User::where('id', auth('customer')->id())->first();

        return view(VIEW_FILE_NAMES['user_profile'], compact('customer_detail', 'addresses', 'wishlists', 'total_order', 'total_loyalty_point', 'total_wallet_balance'));
    }

    public function user_account(Request $request)
    {
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $customerDetail = User::where('id', auth('customer')->id())->first();
        return view(VIEW_FILE_NAMES['user_account'], compact('customerDetail'));

    }
    public function user_update(Request $request)
    {
        $request->validate([
            'f_name' => 'required',
            'l_name' => 'required',
        ], [
            'f_name.required' => 'First name is required',
            'l_name.required' => 'Last name is required',
        ]);
        if ($request->password) {
            $request->validate([
                'password' => 'required|min:6|same:confirm_password'
            ]);
        }

        $image = $request->file('image');

        if ($image != null) {
            $imageName = ImageManager::update('profile/', auth('customer')->user()->image, 'png', $request->file('image'));
        } else {
            $imageName = auth('customer')->user()->image;
        }

        User::where('id', auth('customer')->id())->update([
            'image' => $imageName,
        ]);
        
        $phone = $request->country_code.$request->phone;
        $userDetails = [
            'f_name' => $request->f_name,
            'l_name' => $request->l_name,
            'phone' => $phone,
            'password' => strlen($request->password) > 5 ? bcrypt($request->password) : auth('customer')->user()->password,
        ];
        if (auth('customer')->check()) {
            User::where(['id' => auth('customer')->id()])->update($userDetails);
            Toastr::info(translate('updated_successfully'));
            return redirect()->back();
        } else {
            return redirect()->back();
        }
    }

    public function account_address_add()
    {
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');
        $default_location = Helpers::get_business_settings('default_location');

        $countries = $country_restrict_status ? $this->get_delivery_country_array() : COUNTRIES;

        $zip_codes = $zip_restrict_status ? DeliveryZipCode::all() : 0;

        return view(VIEW_FILE_NAMES['account_address_add'], compact('countries', 'zip_restrict_status', 'zip_codes', 'default_location'));
    }

    public function account_delete($id)
    {
        if (auth('customer')->id() == $id) {
            $user = User::find($id);
            auth()->guard('customer')->logout();

            ImageManager::delete('/profile/' . $user['image']);
            session()->forget('wish_list');

            $user->delete();
            Toastr::info(translate('Your_account_deleted_successfully!!'));
            return redirect()->route('home');
        } else {
            Toastr::warning('access_denied!!');
        }

    }

    public function account_address()
    {
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');

        $countries = $country_restrict_status ? $this->get_delivery_country_array() : COUNTRIES;
        $zip_codes = $zip_restrict_status ? DeliveryZipCode::all() : 0;

        if (auth('customer')->check()) {
            $shippingAddresses = \App\Model\ShippingAddress::where('customer_id', auth('customer')->id())->get();
            return view('web-views.users-profile.account-address', compact('shippingAddresses', 'country_restrict_status', 'zip_restrict_status', 'countries', 'zip_codes'));
        } else {
            return redirect()->route('home');
        }
    }

    public function address_store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'phone' => 'required',
            'city' => 'required',
            'area' => 'required',
            'country' => 'required',
            'address' => 'required',
        ]);
        
        
        $country_code = $request->country;
        if(strtolower($country_code) == 'india'){
            $request->validate([
                'zip' => 'required',
            ]);
        }
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');

        $country_exist = self::delivery_country_exist_check($request->country);
        $zipcode_exist = self::delivery_zipcode_exist_check($request->zip);

        if ($country_restrict_status && !$country_exist) {
            Toastr::error(translate('Delivery_unavailable_in_this_country!'));
            return back();
        }

        if ($zip_restrict_status && !$zipcode_exist) {
            Toastr::error(translate('Delivery_unavailable_in_this_zip_code_area!'));
            return back();
        }

        $address = [
            'customer_id' => auth('customer')->check() ? auth('customer')->id() : null,
            'contact_person_name' => $request->name,
            'address_type' => $request->addressAs,
            'address' => $request->address,
            'city' => $request->city,
            'area' => $request->area,
            'zip' => $request->zip,
            'country' => $request->country,
            'phone' => $request->phone,
            'is_billing' => $request->is_billing,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        DB::table('shipping_addresses')->insert($address);

        Toastr::success(translate('address_added_successfully!'));
        return back();
    }

    public function address_edit(Request $request, $id)
    {
        $shippingAddress = ShippingAddress::where('customer_id', auth('customer')->id())->find($id);
        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');

        if ($country_restrict_status) {
            $delivery_countries = self::get_delivery_country_array();
        } else {
            $delivery_countries = 0;
        }
        if ($zip_restrict_status) {
            $delivery_zipcodes = DeliveryZipCode::all();
        } else {
            $delivery_zipcodes = 0;
        }
        if (isset($shippingAddress)) {
            return view(VIEW_FILE_NAMES['account_address_edit'], compact('shippingAddress', 'country_restrict_status', 'zip_restrict_status', 'delivery_countries', 'delivery_zipcodes'));
        } else {
            Toastr::warning(translate('access_denied'));
            return back();
        }
    }

    public function address_update(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'phone' => 'required',
            'city' => 'required',
            'area' => 'required',
            'country' => 'required',
            'address' => 'required',
        ]);
        
        $country_code = $request->country;
        if(strtolower($country_code) == 'india'){
            $request->validate([
                'zip' => 'required',
            ]);
        }

        $country_restrict_status = Helpers::get_business_settings('delivery_country_restriction');
        $zip_restrict_status = Helpers::get_business_settings('delivery_zip_code_area_restriction');

        $country_exist = self::delivery_country_exist_check($request->country);
        $zipcode_exist = self::delivery_zipcode_exist_check($request->zip);

        if ($country_restrict_status && !$country_exist) {
            Toastr::error(translate('Delivery_unavailable_in_this_country!'));
            return back();
        }

        if ($zip_restrict_status && !$zipcode_exist) {
            Toastr::error(translate('Delivery_unavailable_in_this_zip_code_area!'));
            return back();
        }


        $updateAddress = [
            'contact_person_name' => $request->name,
            'address_type' => $request->addressAs,
            'address' => $request->address,
            'city' => $request->city,
            'area' => $request->area,
            'zip' => $request->zip,
            'country' => $request->country,
            'phone' => $request->phone,
            'is_billing' => $request->is_billing,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'created_at' => now(),
            'updated_at' => now(),
        ];
       
        if (auth('customer')->check()) {
            ShippingAddress::where('id', $request->id)->update($updateAddress);
            Toastr::success(translate('Data_updated_successfully!'));
            return redirect()->back();
        } else {
            Toastr::error(translate('Insufficient_permission!'));
            return redirect()->back();
        }
    }

    public function address_delete(Request $request)
    {
        if (auth('customer')->check()) {
            ShippingAddress::destroy($request->id);
            return redirect()->back();
        } else {
            return redirect()->back();
        }
    }

    public function account_payment()
    {
        if (auth('customer')->check()) {
            return view('web-views.users-profile.account-payment');

        } else {
            return redirect()->route('home');
        }

    }

    public function account_oder(Request $request)
    {
        $order_by = $request->order_by ?? 'desc';
        if(theme_root_path() == 'theme_fashion'){
            $show_order = $request->show_order ?? 'ongoing';

            $array = ['pending','confirmed','out_for_delivery','processing'];
            $orders = $this->order
                ->where(['customer_id'=> auth('customer')->id()])
                ->when($show_order == 'ongoing', function($query) use($array){
                    $query->whereIn('order_status',$array);
                })
                ->when($show_order == 'previous', function($query) use($array){
                    $query->whereNotIn('order_status',$array);
                })
                ->when($request['search'], function($query) use($request){
                        $query->where('id', 'like', "%{$request['search']}%");
                })
                ->orderBy('id', $order_by)->paginate(10)->appends(['show_order'=>$show_order, 'search'=>$request->search]);
        }else{
            $orders = Order::where('customer_id', auth('customer')->id())
                ->orderBy('id', $order_by)
                ->paginate(15);
        }
        $cancellation_reasons_flag = BusinessSetting::where('type', 'cancellation_reasons')->first()->value;
        return view(VIEW_FILE_NAMES['account_orders'], compact('orders', 'order_by', 'cancellation_reasons_flag'));
    }

    public function account_order_details(Request $request)
    {
        $order = $this->order
                    ->with([
                        'details.product',
                        'details.reviews' => function ($query) use ($request) {
                            $query->where('order_id', $request->id);
                        },
                        'delivery_man_review'
                    ])
                    ->where('customer_id', auth('customer')->id())
                    ->find($request->id);
                    
        $refund_day_limit = \App\CPU\Helpers::get_business_settings('refund_day_limit');
        $current_date = \Carbon\Carbon::now();
        if($order){
            $cancellation_reasons_flag = BusinessSetting::where('type', 'cancellation_reasons')->first()->value;
            return view(VIEW_FILE_NAMES['account_order_details'], compact('order', 'refund_day_limit', 'current_date', 'cancellation_reasons_flag'));
        }

        Toastr::warning('Invalid order');
        return redirect('account-oder');
    }

    public function account_order_details_seller_info(Request $request)
    {
        $order = $this->order->with(['seller.shop'])->find($request->id);
        $product_ids = $this->product->where(['added_by' => $order->seller_is , 'user_id'=>$order->seller_id])->pluck('id');
        $rating = $this->review->whereIn('product_id', $product_ids);
        $avg_rating = $rating->avg('rating') ?? 0 ;
        $rating_percentage = round(($avg_rating * 100) / 5);
        $rating_count = $rating->count();
        $product_count = $this->product->where(['added_by' => $order->seller_is , 'user_id'=>$order->seller_id])->active()->count();

        return view(VIEW_FILE_NAMES['seller_info'], compact('avg_rating', 'product_count', 'rating_count', 'order', 'rating_percentage'));

    }

    public function account_order_details_delivery_man_info(Request $request)
    {
        $order = $this->order->with(['delivery_man.rating', 'delivery_man'=>function($query){
                return $query->withCount('review');
            }])
            ->find($request->id);
        $delivered_count = $this->order->where(['order_status' => 'delivered', 'delivery_man_id' => $order->delivery_man_id, 'delivery_type' => 'self_delivery'])->count();

        return view(VIEW_FILE_NAMES['delivery_man_info'], compact('delivered_count', 'order'));
    }


    public function account_wishlist()
    {
        if (auth('customer')->check()) {
            $wishlists = Wishlist::where('customer_id', auth('customer')->id())->get();
            return view('web-views.products.wishlist', compact('wishlists'));
        } else {
            return redirect()->route('home');
        }
    }

    public function account_tickets()
    {
        if (auth('customer')->check()) {
            $supportTickets = null;
            if(theme_root_path() != 'default') {
                $supportTickets = SupportTicket::where('customer_id', auth('customer')->id())->latest()->paginate(10);
            }
            return view(VIEW_FILE_NAMES['account_tickets'], compact('supportTickets'));
        } else {
            return redirect()->route('home');
        }
    }

    public function ticket_submit(Request $request)
    {
        $ticket = [
            'subject' => $request['ticket_subject'],
            'type' => $request['ticket_type'],
            'customer_id' => auth('customer')->check() ? auth('customer')->id() : null,
            'priority' => $request['ticket_priority'],
            'description' => $request['ticket_description'],
            'created_at' => now(),
            'updated_at' => now(),
        ];
        DB::table('support_tickets')->insert($ticket);
        return back();
    }

    public function single_ticket(Request $request)
    {
        $ticket = SupportTicket::where('id', $request->id)->first();
        return view(VIEW_FILE_NAMES['ticket_view'], compact('ticket'));
    }

    public function comment_submit(Request $request, $id)
    {
        $request->validate([
            'comment' => 'required',
        ], [
            'comment.required' => 'Type something',
        ]);

        DB::table('support_tickets')->where(['id' => $id])->update([
            'status' => 'open',
            'updated_at' => now(),
        ]);

        DB::table('support_ticket_convs')->insert([
            'customer_message' => $request->comment,
            'support_ticket_id' => $id,
            'position' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back();
    }

    public function support_ticket_close($id)
    {
        DB::table('support_tickets')->where(['id' => $id])->update([
            'status' => 'close',
            'updated_at' => now(),
        ]);
        Toastr::success('Ticket closed!');
        return redirect('/account-tickets');
    }

    public function account_transaction()
    {
        $customer_id = auth('customer')->id();
        $customer_type = 'customer';
        if (auth('customer')->check()) {
            $transactionHistory = CustomerManager::user_transactions($customer_id, $customer_type);
            return view('web-views.users-profile.account-transaction', compact('transactionHistory'));
        } else {
            return redirect()->route('home');
        }
    }

    public function support_ticket_delete(Request $request)
    {

        if (auth('customer')->check()) {
            $support = SupportTicket::find($request->id);
            $support->delete();
            return redirect()->back();
        } else {
            return redirect()->back();
        }

    }

    public function account_wallet_history($user_id, $user_type = 'customer')
    {
        $customer_id = auth('customer')->id();
        if (auth('customer')->check()) {
            $wallerHistory = CustomerManager::user_wallet_histories($customer_id);
            return view('web-views.users-profile.account-wallet', compact('wallerHistory'));
        } else {
            return redirect()->route('home');
        }

    }

    public function track_order()
    {
        return view(VIEW_FILE_NAMES['tracking-page']);
    }
    public function track_order_wise_result(Request $request)
    {
        
        if (auth('customer')->check()) {
            
            $orderDetails = Order::where('id', $request['order_id'])->where('customer_id', (auth('customer')->id()))->whereHas('details', function ($query) use($request) {
                $query->where('order_id', $request['order_id']);
            })->first();
            
            return view(VIEW_FILE_NAMES['track_order_wise_result'], compact('orderDetails'));
        }
    }

    // public function track_order_result(Request $request)
    // {
    //     $user = auth('customer')->user();
    //     $orderDetails = null;
    
    //     if ($user) {
    //         // If authenticated, fetch order by ID and match with authenticated user's ID
    //         $orderDetails = Order::where('id', $request->order_id)
    //             ->where('customer_id', $user->id)
    //             ->first();
    //     } else {
    //         // If not authenticated, match order using phone number via User table
    //         $orderDetails = Order::where('id', $request->order_id)->first();
    //     }
    
    //     if ($orderDetails) {
    //         return view(VIEW_FILE_NAMES['track_order'], compact('orderDetails'));
    //     }
    
    //     Toastr::error(translate('Invalid Order ID or Phone Number'));
    //     return redirect()->route('track-order.index');
    // }
    
    public function track_order_result(Request $request)
    {
        $order_id = $request->input('order_id');
        $phone_number = $request->input('phone_number');
        $from_order_details = $request->input('from_order_details');
    
        $orderDetails = null;
    
        $user = auth('customer')->user();
        $orderDetails = Order::where('id', $order_id)
                    ->whereHas('details', function ($query) use ($order_id) {
                        $query->where('order_id', $order_id);
                    })
                    ->first();
        // Case 1: Guest user (not logged in)
        if (!$user) {
            $user = User::where('phone', $phone_number)->first();
            
            if ($user) {
                // Try to get order using customer_id from user
                $orderDetails = Order::where('id', $order_id)
                    ->whereHas('details', function ($query) use ($user) {
                        $query->where('customer_id', $user->id);
                    })
                    ->first();
            }
    
            // Fallback: match only order_id if user not found
            if (!$user || !$orderDetails) {
                $orderDetails = Order::where('id', $order_id)
                    ->whereHas('details', function ($query) use ($order_id) {
                        $query->where('order_id', $order_id);
                    })
                    ->first();
            }
        } 
        // Case 2: Logged-in user
        else {
            // Ensure phone number matches
            if ($user->phone == $phone_number || $from_order_details == 1) {
                $orderDetails = Order::where('id', $order_id)
                    ->where('customer_id', $user->id)
                    ->whereHas('details', function ($query) use ($order_id) {
                        $query->where('order_id', $order_id);
                    })
                    ->first();
            }else{
                $orderDetails = Order::where('id', $order_id)
                    ->whereHas('details', function ($query) use ($order_id) {
                        $query->where('order_id', $order_id);
                    })
                    ->first();
            }
        }
    
        // Show order details or return error
        if ($orderDetails) {
            return view(VIEW_FILE_NAMES['track_order'], compact('orderDetails'));
        }
    
        Toastr::error(translate('Invalid Order Id or Phone Number'));
        return redirect()->route('track-order.index');
    }


    public function track_last_order()
    {
        $orderDetails = OrderManager::track_order(Order::where('customer_id', auth('customer')->id())->latest()->first()->id);

        if ($orderDetails != null) {
            return view('web-views.order.tracking', compact('orderDetails'));
        } else {
            return redirect()->route('track-order.index')->with('Error', \App\CPU\translate('Invalid Order Id or Phone Number'));
        }

    }

    public function order_cancel($id)
    {
        $order = Order::where(['id' => $id])->first();
        if (($order['payment_method'] == 'cash_on_delivery' || $order['payment_method'] == 'adcb') && ($order['order_status'] == 'pending' || $order['order_status'] == 'confirmed' || $order['order_status'] == 'processing')) {
            OrderManager::stock_update_on_order_status_change($order, 'canceled');
            if($order['payment_method'] == 'adcb'){
                // Refund only the ADCB-paid portion
                $online_amount = $order['order_amount'] - $order['wallet_amount_paid'];
                $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                
                $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($online_amount),$transaction_ref);
                
                if($refund_status == "APPROVED"){
                    
                    Toastr::success(translate('amount_refuned_successfully'));
                    
                    // Also refund wallet amount if applicable
                    if ($order['wallet_amount_paid'] > 0) {
                        CustomerManager::create_wallet_transaction(
                            $order->customer_id,
                            $order->wallet_amount_paid,
                            'add_fund_by_admin',
                            'cancelled_by_customer',
                            $id
                        );
            
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                    
                }else{
                    
                   Toastr::error(translate($refund_status)); 
                }
            }
            // Cash on Delivery logic
            if ($order['payment_method'] == 'cash_on_delivery' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                if ($order['wallet_amount_paid'] > 0 && $order['payment_status'] == 'unpaid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->wallet_amount_paid,
                        'add_fund_by_admin',
                        'cancelled_by_customer',
                        $id
                    );
            
                    Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                }
            
                if ($order['payment_status'] == 'paid') {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->order_amount,
                        'add_fund_by_admin',
                        'cancelled_by_customer',
                        $id
                    );
            
                    Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                }
            }


            Order::where(['id' => $id])->update([
                'order_status' => 'canceled'
            ]);
            Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'canceled');
            $user = User::find($order->customer_id);
            $fcm_token_customer = isset($user) ? $user->cm_firebase_token : null;
            $value2 = Helpers::order_status_update_message('out_for_delivery') . " ID: " . $order['id'];
            if(!empty($fcm_token_customer)) {
                try {
                    if ($value2 != null) {
                        $data2 = [
                            'title' => translate('order'),
                            'description' => $value2,
                            'order_id' => $order->id,
                            'image' => '',
                        ];
    
                        Helpers::send_push_notif_to_device($fcm_token_customer, $data2);
                    }
                } catch (\Exception $e) {
                    Toastr::warning(\App\CPU\translate('Push notification failed for Customer!'));
                }
            }
            Toastr::success(translate('successfully_canceled'));
            return back();
        }
        Toastr::error(translate('status_not_changable_now'));
        return back();
    }

    public function refund_request(Request $request, $id)
    {
        $order_details = OrderDetail::find($id);
        $user = auth('customer')->user();

        $wallet_status = Helpers::get_business_settings('wallet_status');
        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
        if ($loyalty_point_status == 1) {
            $loyalty_point = CustomerManager::count_loyalty_point_for_amount($id);

            if ($user->loyalty_point < $loyalty_point) {
                Toastr::warning(translate('you have not sufficient loyalty point to refund this order!!'));
                return back();
            }
        }

        return view('web-views.users-profile.refund-request', compact('order_details'));
    }

    public function store_refund(Request $request)
    {
        $request->validate([
            'order_details_id' => 'required',
            'amount' => 'required',
            'refund_reason' => 'required'

        ]);
        $order_details = OrderDetail::find($request->order_details_id);
        $user = auth('customer')->user();


        $loyalty_point_status = Helpers::get_business_settings('loyalty_point_status');
        if ($loyalty_point_status == 1) {
            $loyalty_point = CustomerManager::count_loyalty_point_for_amount($request->order_details_id);

            if ($user->loyalty_point < $loyalty_point) {
                Toastr::warning(translate('you have not sufficient loyalty point to refund this order!!'));
                return back();
            }
        }
        $refund_request = new RefundRequest;
        $refund_request->order_details_id = $request->order_details_id;
        $refund_request->customer_id = auth('customer')->id();
        $refund_request->status = 'pending';
        $refund_request->amount = $request->amount;
        $refund_request->product_id = $order_details->product_id;
        $refund_request->order_id = $order_details->order_id;
        $refund_request->refund_reason = $request->refund_reason;
        $refund_request->branch_id = $order_details->branch_id ?? 1;

        if ($request->file('images')) {
            foreach ($request->file('images') as $img) {
                $product_images[] = ImageManager::upload('refund/', 'png', $img);
            }
            $refund_request->images = json_encode($product_images);
        }
        $refund_request->save();

        $order_details->refund_request = 1;
        $order_details->save();
        Helpers::brand_master_order_status_messages($order_details->order_id, auth('customer')->id(), 'refund_request');
        Toastr::success(translate('refund_requested_successful!!'));
        return redirect()->route('account-order-details', ['id' => $order_details->order_id]);
    }

    public function generate_invoice($id)
    {
        
        $company_phone =BusinessSetting::where('type', 'company_phone')->first()->value;
        $company_email =BusinessSetting::where('type', 'company_email')->first()->value;
        $company_name =BusinessSetting::where('type', 'company_name')->first()->value;
        $company_web_logo =BusinessSetting::where('type', 'company_web_logo')->first()->value;
        $company_address =BusinessSetting::where('type', 'shop_address')->first()->value;
        $company_state =BusinessSetting::where('type', 'company_state')->first()->value;
        $company_city =BusinessSetting::where('type', 'company_city')->first()->value;
        $company_gst =BusinessSetting::where('type', 'company_gst_number')->first()->value;
        $company_fssai =BusinessSetting::where('type', 'company_fssai_number')->first()->value;
        $country_code =BusinessSetting::where('type', 'country_code')->first()->value;
        
        $order = Order::with('seller')->with('shipping')->where('id', $id)->first();
        $seller = Seller::find($order->details->first()->seller_id);
        $data["email"] = $order->customer["email"];
        $data["order"] = $order;
        
        //$mpdf_view = \View::make(VIEW_FILE_NAMES['order_invoice'], compact('order'));
        $mpdf_view = \View::make(VIEW_FILE_NAMES['nrtc_order_invoice'], compact('order', 'seller', 'company_phone', 'company_name', 'company_email', 'company_web_logo', 'company_address', 'company_state', 'company_city', 'company_gst', 'company_fssai', 'country_code'));
        Helpers::gen_mpdf($mpdf_view, 'order_invoice_', $order->id);
    }

    public function refund_details($id)
    {
        $order_details = OrderDetail::find($id);
        $refund = RefundRequest::where('customer_id', auth('customer')->id())
            ->where('order_details_id', $order_details->id)->first();
        $product = $this->product->find($order_details->product_id);
        $order = $this->order->find($order_details->order_id);

        if($product) {
            return view(VIEW_FILE_NAMES['refund_details'], compact('order_details', 'refund', 'product', 'order'));
        }

        Toastr::error(translate('product_not_found'));
        return redirect()->back();
    }

    public function submit_review(Request $request, $id)
    {
        $order_details = OrderDetail::where(['id' => $id])->whereHas('order', function ($q) {
            $q->where(['customer_id' => auth('customer')->id(), 'payment_status' => 'paid']);
        })->first();

        if (!$order_details) {
            Toastr::error(translate('Invalid order!'));
            return redirect('/');
        }

        return view('web-views.users-profile.submit-review', compact('order_details'));

    }
    
    public function order_cancel_reason(Request $request) {
        try {
            // Validate if order exists
            $order = Order::where('id', $request->order_id)->first();
            if (!$order) {
                Toastr::error(translate('Order not found!'));
                return back();
            }
    
            // Check if the order is cancelable
            if (($order->payment_method == 'cash_on_delivery' || $order->payment_method == 'adcb') &&
                in_array($order->order_status, ['pending', 'confirmed', 'processing'])) {
                
                // Update stock on order cancellation
                OrderManager::stock_update_on_order_status_change($order, 'canceled');
    
                // Handle ADCB payment refund
                // if ($order->payment_method == 'adcb') {
                //     $transaction_ref = str_replace("ADCB_", "", $order->transaction_ref);
                //     $refund_status = Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($order->order_amount), $transaction_ref);
    
                //     if ($refund_status == "APPROVED") {
                //         Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'refund_proceed');
                //         Toastr::success(translate('Amount refunded successfully'));
                //     } else {
                //         Toastr::error(translate($refund_status));
                //     }
                // }
                
                if($order['payment_method'] == 'adcb'){
                    // Refund only the ADCB-paid portion
                    $online_amount = $order['order_amount'] - $order['wallet_amount_paid'];
                    $transaction_ref = str_replace("ADCB_", "", $order['transaction_ref']);
                    
                    $refund_status=Helpers::adcb_refund_callback(BackEndHelper::usd_to_currency($online_amount),$transaction_ref);
                    
                    if($refund_status == "APPROVED"){
                        
                        Toastr::success(translate('amount_refuned_successfully'));
                        
                        // Also refund wallet amount if applicable
                        if ($order['wallet_amount_paid'] > 0) {
                            CustomerManager::create_wallet_transaction(
                                $order->customer_id,
                                $order->wallet_amount_paid,
                                'add_fund_by_admin',
                                'cancelled_by_customer',
                                $request->order_id
                            );
                
                            Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                        }
                        
                    }else{
                        
                       Toastr::error(translate($refund_status)); 
                    }
                }
                // Cash on Delivery logic
                if ($order['payment_method'] == 'cash_on_delivery' && !in_array($order['order_status'], ['canceled', 'failed', 'returned'])) {
                    if ($order['wallet_amount_paid'] > 0 && $order['payment_status'] == 'unpaid') {
                        CustomerManager::create_wallet_transaction(
                            $order->customer_id,
                            $order->wallet_amount_paid,
                            'add_fund_by_admin',
                            'cancelled_by_customer',
                            $request->order_id
                        );
                
                        Toastr::success(translate('partial_amount_refuned_to_your_wallet_successfully'));
                    }
                
                    if ($order['payment_status'] == 'paid') {
                        CustomerManager::create_wallet_transaction(
                            $order->customer_id,
                            $order->order_amount,
                            'add_fund_by_admin',
                            'cancelled_by_customer',
                            $request->order_id
                        );
                
                        Toastr::success(translate('amount_refuned_to_your_wallet_successfully'));
                    }
                }
                $cancel_reason_id =0;
                $cancel_reason=NULL;
                // Process cancellation reason
                if ($request->reason == 0) {
                    if (empty($request->enter_reason)) {
                        Toastr::error(translate('Please enter a reason for cancellation!'));
                        return back();
                    }
    
                    $cancel_reason_id = 0;
                    $cancel_reason = $request->enter_reason;
                } else {
                    $reason = CancellationReason::find($request->reason);
                    if (!$reason) {
                        Toastr::error(translate('Invalid cancellation reason!'));
                        return back();
                    }
    
                    $cancel_reason_id = $reason->id;
                    $cancel_reason = $reason->reason;
                }
                
                // Update order status
                $order->order_status = 'canceled';
                $order->cancel_reason_id = $cancel_reason_id;
                $order->cancel_reason = $cancel_reason;
                $order->save();
    
                // Notify the customer
                Helpers::brand_master_order_status_messages($order->id, $order->customer_id, 'canceled');
    
                Toastr::success(translate('Successfully canceled'));
                return back();
            }
    
            Toastr::error(translate('Status not changeable now'));
            return back();
        } catch (\Exception $ex) {
            Toastr::error(translate('An error occurred while canceling the order'));
            return back();
        }
    }
    
    
    public function self_pick_up_order_cancel()
    {
        $orders = Order::where('shipping_delivery_type', 'self_pickup')
            ->whereNotIn('order_status', ['delivered', 'canceled', 'returned', 'failed','picked_up'])
            ->where('created_at', '<=', Carbon::now()->subHours(48))
            // ->where('created_at', '<=', Carbon::now()->subMinutes(2))
            ->get();
    
        if ($orders->isEmpty()) {
            error_log("[" . date('Y-m-d H:i:s') . "] No eligible self-pickup orders found for cancellation." . PHP_EOL, 3, storage_path('logs/selfPickupCancelLog.txt'));
    
            return response()->json([
                'status' => 0,
                'data' => 'Not Found',
                'message' => 'No eligible orders found for cancellation'
            ], 200);
        }
    
        foreach ($orders as $order) {
            
            DB::beginTransaction();
            
            try {
                if ($order->payment_method == 'cash_on_delivery') {
                    Order::where('id', $order->id)->update(['order_status' => 'canceled']);
                    Helpers::brand_master_order_status_messages(
                        $order->id,
                        $order->customer_id,
                        'self_pick_up_unpaid_order_cancel'
                    );
                } else {
                    CustomerManager::create_wallet_transaction(
                        $order->customer_id,
                        $order->order_amount,
                        'add_fund_by_admin',
                        'self_pickup_refund',
                        $order->id
                    );
    
                    OrderManager::stock_update_on_order_status_change($order, 'canceled');
                    Order::where('id', $order->id)->update(['order_status' => 'canceled']);
    
                    Helpers::brand_master_order_status_messages(
                        $order->id,
                        $order->customer_id,
                        'self_pick_up_paid_order_cancel'
                    );
                }
    
                // ✅ Log successful cancellation
                error_log("[" . date('Y-m-d H:i:s') . "] Self-pickup Order Canceled: Order ID {$order->id}, Customer ID {$order->customer_id}, Payment Method: {$order->payment_method}" . PHP_EOL, 3, storage_path('logs/selfPickupCancelLog.txt'));
    
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
    
                // ❌ Log failure
                error_log("[" . date('Y-m-d H:i:s') . "] Error canceling Order ID {$order->id}: {$e->getMessage()}" . PHP_EOL, 3, storage_path('logs/selfPickupCancelLog.txt'));
            }
        }
    
        return response()->json([
            'status' => 1,
            'data' => $orders,
            'message' => 'Successfully canceled eligible self-pickup orders'
        ], 200);
    }
    
    
    public function rate_order(Request $request)
    {
        $originalId = $request->customer_id;
        $modifiedId = substr($originalId, 0, -4);
        $order = $this->order
                    ->with([
                        'delivery_man',
                        'details.product',
                        'details.reviews' => function ($query) use ($request) {
                            $query->where('order_id', $request->order_id);
                        },
                        'delivery_man_review' => function($query) use($request){
                            $query->where('order_id', $request->order_id)->whereNotNull('delivery_man_id');
                        },
                    ])
                    ->where(['customer_id'=> $modifiedId,'order_status'=>'delivered'])
                    ->find($request->order_id);
        
        // return $order;
        $current_date = \Carbon\Carbon::now();
        if($order){
            
            return view(VIEW_FILE_NAMES['rate_order'], compact('order', 'current_date'));
        }

        Toastr::warning('Invalid order');
        return redirect('account-oder');
    }


}
