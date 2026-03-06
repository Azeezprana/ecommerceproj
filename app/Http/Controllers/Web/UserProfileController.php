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
use App\Model\ReplaceableRequest;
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
use App\Model\SupportReason;
use App\CPU\sms_module;
use Illuminate\Support\Facades\Validator;
use App\Model\ReplacementReason;
use App\Model\RefundStatus;
use Google\Auth\OAuth2;
use App\Model\Branch;
use App\CPU\WMSIntegration;
use App\Model\Seo;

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
            'country_code' => $request->country_code,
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
            // 'area' => 'required',
            'country' => 'required',
            'address' => 'required',
            'apartment_number' => 'required',
            'apartment_name' => 'required'
        ]);
        
        
        $country_code = $request->country;
        if(strtolower($country_code) == 'india'){
            $request->validate([
                'zip' => 'required',
            ]);
        }
        
        if(strtolower($country_code) != 'india'){
            $request->validate([
                'area' => 'required',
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
        
        if (
            empty($request->latitude) || empty($request->longitude) ||
            $request->latitude == 0 || $request->longitude == 0 ||
            $request->latitude == 0.0 || $request->longitude == 0.0
        ) {
            Toastr::error(translate('Please choose the address location on map!'));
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
            'apartment_number' => $request->apartment_number,
            'flat_no' => $request->apartment_number,
            'falt_no' => $request->apartment_number,
            'apartment_name' => $request->apartment_name,
            'landmark'=> $request->landmark,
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
            // 'area' => 'required',
            'country' => 'required',
            'address' => 'required',
            'apartment_number' => 'required',
            'apartment_name' => 'required'
        ]);
        
        
        
        $country_code = $request->country;
        if(strtolower($country_code) == 'india'){
            $request->validate([
                'zip' => 'required',
            ]);
        }
        
        if(strtolower($country_code) != 'india'){
            $request->validate([
                'area' => 'required',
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
        
        if (
            empty($request->latitude) || empty($request->longitude) ||
            $request->latitude == 0 || $request->longitude == 0 ||
            $request->latitude == 0.0 || $request->longitude == 0.0
        ) {
            Toastr::error(translate('Please choose the address location on map!'));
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
            'apartment_number' => $request->apartment_number,
            'flat_no' => $request->apartment_number,
            'falt_no' => $request->apartment_number,
            'apartment_name' => $request->apartment_name,
            'landmark'=> $request->landmark,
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
        $replacement_day_limit = \App\CPU\Helpers::get_business_settings('replacement_day_limit');
        $current_date = \Carbon\Carbon::now();
        if($order){
            $cancellation_reasons_flag = BusinessSetting::where('type', 'cancellation_reasons')->first()->value;
            return view(VIEW_FILE_NAMES['account_order_details'], compact('order', 'refund_day_limit', 'replacement_day_limit', 'current_date', 'cancellation_reasons_flag'));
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
        
        $seo = Seo::where('meta_type', 'footer_support_ticket')->first();
        
        $meta_title = $seo->meta_title ?? translate('support_ticket');
        $meta_description = $seo->meta_description ?? '';
        
        $branch_id = session()->get('branch_id') ?? 1;
        if (auth('customer')->check()) {
            $supportTickets = null;
            if(theme_root_path() != 'default') {
                $supportTickets = SupportTicket::where('customer_id', auth('customer')->id())->where('branch_id', $branch_id)->latest()->paginate(10);
                $support_reasons = SupportReason::where('branch_id', $branch_id)->active()->latest()->get();
            }
            return view(VIEW_FILE_NAMES['account_tickets'], compact('supportTickets','support_reasons', 'meta_title', 'meta_description'));
        } else {
            return redirect()->route('home');
        }
    }

    // public function ticket_submit(Request $request)
    // {
    //     $ticket = [
    //         'subject' => $request['ticket_subject'],
    //         'type' => $request['ticket_type'],
    //         'customer_id' => auth('customer')->check() ? auth('customer')->id() : null,
    //         'priority' => $request['ticket_priority'],
    //         'description' => $request['ticket_description'],
    //         'created_at' => now(),
    //         'updated_at' => now(),
    //     ];
    //     DB::table('support_tickets')->insert($ticket);
    //     return back();
    // }
    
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
            'status'     => 'pending',
            'platform'  => 'web'
        ];
    
        $ticket_id = DB::table('support_tickets')->insertGetId($ticket); // get inserted ID
        $user = User::find(auth('customer')->id());
    
       sms_module::send_support_ticket(
            $user->phone,
            null, // OTP is not needed for support ticket
            'Support_ticket',
            $ticket_id,
            auth('customer')->id()
        );
        
        $notifySent = CustomerManager::sendSupportTicketNotification(
            "New Support Ticket",
            "A new support ticket has been submitted by a customer."
        );
        
        return back();
    }

    public function single_ticket(Request $request)
    {
        // if(auth('customer')->check()){
            
        // }else{
        //     Toastr::warning('please login with your credentials');
        //     return redirect()->route('home');
        // }
        $ticket = SupportTicket::where('id', $request->id)->first();
        $user = User::find($ticket->customer_id);
        return view(VIEW_FILE_NAMES['ticket_view'], compact('ticket','user'));
        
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

    // public function support_ticket_close($id)
    // {
    //     DB::table('support_tickets')->where(['id' => $id])->update([
    //         'status' => 'close',
    //         'updated_at' => now(),
    //     ]);
    //     Toastr::success('Ticket closed!');
    //     return redirect('/account-tickets');
    // }
    
    public function support_ticket_close($id)
    {
        DB::table('support_tickets')->where(['id' => $id])->update([
            'status' => 'close',
            'updated_at' => now(),
        ]);
        
        $user = User::find(auth('customer')->id());
        
        sms_module::send_support_ticket(
            $user->phone,
            null, // OTP is not needed for support ticket
            'Support_ticket_close_by_admin',
            $id,
            auth('customer')->id()
        );
       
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

            try {

                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update_on_cancel_order($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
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
            $customer = auth('customer')->user();

            if ($customer) {
                $cancelledBy = [
                    'id'   => $customer->id,
                    'name' => !empty($customer->name) ? $customer->name : $customer->f_name,
                    'email' => !empty($customer->email) ? $customer->email : '',
                    'role' => "Customer",
                ];
                $order->cancelled_by = json_encode($cancelledBy);
                $order->save();
                OrderManager::addCancelledHistory($order->id, json_encode($cancelledBy));
            }
            
            try {

                $prana_tenant_id = Helpers::get_business_settings('prana_tenantId') ?? '';
            
                // Fetch branch safely
                $branch = Branch::where('id', $order->branch_id)->first();
                $loc_code = $branch->loc_code ?? '';
            
                // Update inventory
                WMSIntegration::Inventory_Update_on_cancel_order($prana_tenant_id, $order->id, $loc_code);
            
                // Correct function call (removed trailing comma)
                WMSIntegration::bb_inventory_update($order->id, $loc_code);
            
            } catch (\Exception $ex) {
            
                // Always log errors instead of silently ignoring
                error_log(
                    "[" . date('Y-m-d H:i:s') . "] inventory_update_error: " . $ex->getMessage() . PHP_EOL,
                    3,
                    storage_path("logs/inventory_update.log")
                );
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
    
    public function createRefundForm(Request $request)
    {
        $branch_id = session()->get('branch_id') ?? 1;
        if(auth('customer')->check()){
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
            $refund_reasons = ReplacementReason::where(['status'=>1,'type'=>'refund'])->where('branch_id', $branch_id)->get();
            $current_date = \Carbon\Carbon::now();
            $replacement_day_limit = \App\CPU\Helpers::get_business_settings('replacement_day_limit');
            $replacement_reasons = ReplacementReason::where(['status'=>1,'type'=>'replacement'])->where('branch_id', $branch_id)->get();
        
            return view(VIEW_FILE_NAMES['create_refund'], compact('order','refund_reasons','refund_day_limit', 'replacement_reasons', 'replacement_day_limit','current_date'));
        } else {
            return redirect()->route('home');
        }
    }
    
    
    
    public function partialStoreRefund(Request $request)
    {
        try {
            // ---- Normalize inputs (support both array-style and scalar inputs) ----
            $orderDetailsInput = $request->input('order_details_id');
    
            if (is_array($orderDetailsInput)) {
                $keys = array_keys($orderDetailsInput);
                $detailId = $keys[0] ?? (count($orderDetailsInput) ? reset($orderDetailsInput) : null);
            } else {
                $detailId = $orderDetailsInput;
            }
    
            if (empty($detailId)) {
                return response()->json(['success' => false, 'message' => 'Order detail id missing.'], 422);
            }
    
            // refund_qty normalization
            $rq = $request->input('refund_qty');
            $refundQty = is_array($rq) ? ($rq[$detailId] ?? reset($rq)) : $rq;
    
            // refund_reason normalization
            $rr = $request->input('refund_reason');
            $refundReason = is_array($rr) ? ($rr[$detailId] ?? reset($rr)) : $rr;
    
            // ---- If refund_reason is "Other", replace with refund_reason_other ----
            if ($refundReason === "Other") {
                $rro = $request->input('refund_reason_other');
                $refundReasonOther = is_array($rro) ? ($rro[$detailId] ?? reset($rro)) : $rro;
    
                if (empty($refundReasonOther)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please specify your reason.'
                    ], 422);
                }
    
                $refundReason = $refundReasonOther;
            }
    
            // amount normalization
            $am = $request->input('amount');
            $amount = is_array($am) ? ($am[$detailId] ?? reset($am)) : $am;
    
            // ---- Validate normalized payload ----
            $payload = [
                'order_details_id' => $detailId,
                'refund_qty'       => $refundQty,
                'refund_reason'    => $refundReason, // already fixed if "Other"
                'amount'           => $amount,
            ];
            
            $messages = [
                'order_details_id.required' => 'Order detail is required.',
                'order_details_id.exists'   => 'The selected order item is invalid.',
                'refund_qty.required'       => 'Please enter the quantity you want to refund.',
                'refund_qty.integer'        => 'Refund quantity must be a number.',
                'refund_qty.min'            => 'Refund quantity must be at least 1.',
                'refund_reason.required'    => 'Please select a reason for your refund.',
                'refund_reason.string'      => 'Refund reason must be valid text.',
                'refund_reason.max'         => 'Refund reason may not be greater than 200 characters.',
                'amount.required'           => 'Refund amount is required.',
                'amount.numeric'            => 'Refund amount must be a valid number.',
                'amount.min'                => 'Refund amount cannot be negative.',
            ];
    
            $validator = Validator::make($payload, [
                'order_details_id' => 'required|exists:order_details,id',
                'refund_qty'       => 'required|integer|min:1',
                'refund_reason'    => 'required|string|max:200',
                'amount'           => 'required|numeric|min:0',
                'images' => 'nullable',
                'images.*' => 'file|mimes:jpeg,jpg,png,webp,avif|max:2048',
                "images.$detailId.*" => 'file|mimes:jpeg,jpg,png,webp,avif|max:2048',
            ], $messages);
    
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }
    
            // ---- Load models ----
            $orderDetail = OrderDetail::findOrFail($detailId);
            $order = Order::findOrFail($orderDetail->order_id);
    
            // Prevent over-refund
            if ($payload['refund_qty'] > $orderDetail->qty) {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund quantity cannot exceed purchased quantity.'
                ], 422);
            }
    
            // ---- Handle images ----
            $uploadedImages = [];
            if ($request->hasFile("images.$detailId")) {
                foreach ($request->file("images.$detailId") as $f) {
                    $uploadedImages[] = ImageManager::upload('refund/', 'png', $f);
                }
            } elseif ($request->hasFile('images')) {
                $files = $request->file('images');
                if (is_array($files)) {
                    foreach ($files as $f) {
                        $uploadedImages[] = ImageManager::upload('refund/', 'png', $f);
                    }
                } else {
                    $uploadedImages[] = ImageManager::upload('refund/', 'png', $files);
                }
            }
    
            // ---- Create RefundRequest ----
            $refundRequest = new RefundRequest();
            $refundRequest->order_details_id = $orderDetail->id;
            $refundRequest->customer_id      = auth('customer')->id();
            $refundRequest->amount           = $payload['amount'];
            $refundRequest->refund_reason    = $payload['refund_reason']; // already replaced "Other"
            $refundRequest->order_id         = $order->id;
            $refundRequest->product_id       = $orderDetail->product_id;
            $refundRequest->status           = 'pending';
            $refundRequest->branch_id        = $order->branch_id ?? null;
            $refundRequest->images           = $uploadedImages ? json_encode($uploadedImages) : null;
            $refundRequest->save();
    
            // ---- Update order detail ----
            $orderDetail->refund_request = 1;
            $orderDetail->refund_qty = $payload['refund_qty'];
            $orderDetail->save();
    
            return response()->json([
                'success' => true,
                'message' => 'Refund request submitted successfully!'
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. ' . $e->getMessage()
            ], 500);
        }
    }
    
    
    public function partialStoreRefundOrReplacement(Request $request)
    {
        try {
    
            // ================================
            // Normalize Order Detail ID
            // ================================
            $orderDetailsInput = $request->input('order_details_id');
    
            $detailId = is_array($orderDetailsInput)
                ? array_key_first($orderDetailsInput)
                : $orderDetailsInput;
    
            if (!$detailId) {
                admin_log(
                    'REFUND_REPLACEMENT_FAILED',
                    'Order detail id missing',
                    'refund_replacement'
                );
    
                return response()->json([
                    'success' => false,
                    'message' => 'Order detail id missing.'
                ], 422);
            }
    
            admin_log(
                'REFUND_REPLACEMENT_INIT',
                "Request started for OrderDetail ID {$detailId}",
                'refund_replacement'
            );
    
            // ================================
            // Validate request type
            // ================================
            $requestType = data_get($request->request_type, $detailId);
    
            if (!$requestType) {
                admin_log(
                    'REFUND_REPLACEMENT_REQUEST_TYPE_MISSING',
                    "Request type missing for OrderDetail ID {$detailId}",
                    'refund_replacement'
                );
    
                return response()->json([
                    'success' => false,
                    'message' => 'Please choose either Refund or Replacement.'
                ], 422);
            }
    
            // ================================
            // Normalize Inputs
            // ================================
            $refundQty = data_get($request->refund_qty, $detailId);
            $amount    = data_get($request->amount, $detailId);
    
            // ================================
            // Load Models
            // ================================
            $orderDetail = OrderDetail::findOrFail($detailId);
            $order       = Order::findOrFail($orderDetail->order_id);
    
            if ($refundQty > $orderDetail->qty) {
                admin_log(
                    'REFUND_REPLACEMENT_QTY_EXCEEDED',
                    "OrderDetail ID {$detailId}, Qty {$refundQty}",
                    'refund_replacement'
                );
    
                return response()->json([
                    'success' => false,
                    'message' => 'Quantity cannot exceed purchased quantity.'
                ], 422);
            }
    
            // ================================
            // Handle Images (Common)
            // ================================
            $uploadedImages = [];
    
            if ($request->hasFile("images.$detailId")) {
                foreach ($request->file("images.$detailId") as $file) {
                    $uploadedImages[] = ImageManager::upload(
                        $requestType === 'refund' ? 'refund/' : 'replacement/',
                        'png',
                        $file
                    );
                }
            }
    
            // =====================================================
            // ===================== REFUND ========================
            // =====================================================
            if ($requestType === 'refund') {
    
                $refundReason = data_get($request->refund_reason, $detailId);
    
                if ($refundReason === 'Other') {
                    $refundReason = data_get($request->refund_reason_other, $detailId);
                    if(empty($refundReason)){
                        return response()->json([
                            'success' => false,
                            'message' => 'Please specify your reason.'
                        ], 422);
                    }
                }
    
                $payload = [
                    'order_details_id' => $detailId,
                    'refund_qty'       => $refundQty,
                    'refund_reason'    => $refundReason,
                    'amount'           => $amount,
                ];
    
                $messages = [
                    'order_details_id.required' => 'Order detail is required.',
                    'order_details_id.exists'   => 'The selected order item is invalid.',
                    'refund_qty.required'       => 'Please enter the quantity you want to refund.',
                    'refund_qty.integer'        => 'Refund quantity must be a number.',
                    'refund_qty.min'            => 'Refund quantity must be at least 1.',
                    'refund_reason.required'    => 'Please select a reason for your refund.',
                    'refund_reason.string'      => 'Refund reason must be valid text.',
                    'refund_reason.max'         => 'Refund reason may not be greater than 200 characters.',
                    'amount.required'           => 'Refund amount is required.',
                    'amount.numeric'            => 'Refund amount must be a valid number.',
                    'amount.min'                => 'Refund amount cannot be negative.',
                ];
    
                $validator = Validator::make($payload, [
                    'order_details_id' => 'required|exists:order_details,id',
                    'refund_qty'       => 'required|integer|min:1',
                    'refund_reason'    => 'required|string|max:200',
                    'amount'           => 'required|numeric|min:0',
                ], $messages);
    
                if ($validator->fails()) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first()
                    ], 422);
                }
                
                
                // ---- Create RefundRequest ----
                $refundRequest = new RefundRequest();
                $refundRequest->order_details_id = $orderDetail->id;
                $refundRequest->customer_id      = auth('customer')->id();
                $refundRequest->amount           = $amount;
                $refundRequest->refund_reason    = $refundReason; // already replaced "Other"
                $refundRequest->order_id         = $order->id;
                $refundRequest->product_id       = $orderDetail->product_id;
                $refundRequest->status           = 'pending';
                $refundRequest->branch_id        = $order->branch_id ?? null;
                $refundRequest->images           = $uploadedImages ? json_encode($uploadedImages) : null;
                $refundRequest->save();
        
                // ---- Update order detail ----
                $orderDetail->refund_request = 1;
                $orderDetail->refund_qty = $refundQty;
                $orderDetail->save();
    
                // RefundRequest::create([
                //     'order_details_id' => $orderDetail->id,
                //     'order_id'         => $order->id,
                //     'product_id'       => $orderDetail->product_id,
                //     'customer_id'      => auth('customer')->id(),
                //     'refund_reason'    => $refundReason,
                //     'amount'           => $amount,
                //     'status'           => 'pending',
                //     'branch_id'        => $order->branch_id,
                //     'images'           => $uploadedImages ? json_encode($uploadedImages) : null,
                // ]);
    
                // $orderDetail->update([
                //     'refund_request' => 1,
                //     'refund_qty'     => $refundQty,
                // ]);
    
                admin_log(
                    'REFUND_REQUEST_CREATED',
                    "OrderDetail ID {$detailId}, Qty {$refundQty}, Amount {$amount}",
                    'refund_replacement'
                );
    
                return response()->json([
                    'success' => true,
                    'message' => 'Refund request submitted successfully!'
                ]);
            }
    
            // =====================================================
            // =================== REPLACEMENT =====================
            // =====================================================
            if ($requestType === 'replacement') {
    
                if (!data_get($request->agree_terms, $detailId)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please accept the terms & conditions.'
                    ], 422);
                }
    
                $replacementReason = data_get($request->replacement_reason, $detailId);
    
                if ($replacementReason === 'Other') {
                    $replacementReason = data_get($request->replacement_reason_other, $detailId);
                    if(empty($replacementReason)){
                        return response()->json([
                            'success' => false,
                            'message' => 'Please specify your reason.'
                        ], 422);
                    }
                }
    
                $payload = [
                    'order_details_id'   => $detailId,
                    'replacement_qty'    => $refundQty,
                    'replacement_reason' => $replacementReason,
                    'amount'             => $amount,
                ];
    
                $messages = [
                    'replacement_qty.required'    => 'Please enter the quantity you want to replace.',
                    'replacement_qty.integer'     => 'Replacement quantity must be a number.',
                    'replacement_qty.min'         => 'Replacement quantity must be at least 1.',
                    'replacement_reason.required' => 'Please select a replacement reason.',
                    'amount.required'             => 'Replacement amount is required.',
                ];
    
                $validator = Validator::make($payload, [
                    'order_details_id'   => 'required|exists:order_details,id',
                    'replacement_qty'    => 'required|integer|min:1',
                    'replacement_reason' => 'required|string|max:200',
                    'amount'             => 'required|numeric|min:0',
                ], $messages);
    
                if ($validator->fails()) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first()
                    ], 422);
                }
    
                // Stock check (unchanged)
                $product = Product::active()->find($orderDetail->product_id);
    
                if (!$product || $product->current_stock < $refundQty) {
                    return response()->json([
                        'success' => false,
                        'message' => translate('sorry_stock_is_not_available, you_can_choose_refund_request !')
                    ]);
                }
    
                // ReplaceableRequest::create([
                //     'order_details_id'   => $orderDetail->id,
                //     'order_id'           => $order->id,
                //     'product_id'         => $orderDetail->product_id,
                //     'customer_id'        => auth('customer')->id(),
                //     'replaceable_reason' => $replacementReason,
                //     'amount'             => $amount,
                //     'status'             => 'pending',
                //     'branch_id'          => $order->branch_id,
                //     'images'             => $uploadedImages ? json_encode($uploadedImages) : null,
                // ]);
    
                // $orderDetail->update([
                //     'replaceable_or_exchangeable_status' => 1,
                //     'replacement_qty' => $refundQty,
                // ]);
                
                // ---- Create RefundRequest ----
                $refundRequest = new ReplaceableRequest();
                $refundRequest->order_details_id = $orderDetail->id;
                $refundRequest->customer_id      = auth('customer')->id();
                $refundRequest->amount           = $amount;
                $refundRequest->replaceable_reason = $replacementReason; // already replaced "Other"
                $refundRequest->order_id         = $order->id;
                $refundRequest->product_id       = $orderDetail->product_id;
                $refundRequest->status           = 'pending';
                $refundRequest->branch_id        = $order->branch_id ?? null;
                $refundRequest->images           = $uploadedImages ? json_encode($uploadedImages) : null;
                $refundRequest->save();
        
                // ---- Update order detail ----
                $orderDetail->replaceable_or_exchangeable_status = 1;
                $orderDetail->replacement_qty = $refundQty;
                $orderDetail->save();
    
                admin_log(
                    'REPLACEMENT_REQUEST_CREATED',
                    "OrderDetail ID {$detailId}, Qty {$refundQty}, Amount {$amount}",
                    'refund_replacement'
                );
    
                return response()->json([
                    'success' => true,
                    'message' => 'Replacement request submitted successfully!'
                ]);
            }
    
        } catch (\Throwable $e) {
    
            admin_log(
                'REFUND_REPLACEMENT_EXCEPTION',
                $e->getMessage(),
                'refund_replacement'
            );
    
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again.'
            ], 500);
        }
    }





    
    
    public function cancelRefund(Request $request)
    {
        try {
            // Find order detail
            $order_details = OrderDetail::findOrFail($request->id);
    
            // Find refund request
            $refund = RefundRequest::where('id', $request->refund_id)
                ->where('customer_id', auth('customer')->id()) // ensure refund belongs to customer
                ->firstOrFail();
            
            $user = User::find(auth('customer')->id());
            $customer_name = $user->f_name ?? '' . ' ' . $user->l_name ?? '';
            // Create refund status history
            $refund_status = new RefundStatus();
            $refund_status->refund_request_id = $refund->id;
            $refund_status->change_by = 'customer';
            $refund_status->change_by_id = auth('customer')->id();
            $refund_status->status = 'cancelled';
            $refund_status->message = 'Cancelled by Customer: ' . $customer_name;
    
            // Update order detail
            $order_details->refund_request = 3; // 3 = cancelled
            $order_details->save();
    
            // Update refund request
            $refund->status = 'cancelled';
            $refund->change_by = 'customer';
            $refund->rejected_note = 'Cancelled by Customer: ' . $customer_name;
            $refund->save();
    
            // Save status log
            $refund_status->save();
    
            Toastr::success(translate('Refund cancelled successfully!'));
            return back();
    
        } catch (\Exception $e) {
            Toastr::error(translate($e->getMessage()));
            return back();
        }
    }
    
    
    public function refund_generate_invoice($id)
    {
        try{
            $order = Order::with('seller')->with('shipping')->with('refund_details')->where('id', $id)->first();
            $data["email"] = $order->customer !=null?$order->customer["email"]:\App\CPU\translate('email_not_found');
            $data["client_name"] = $order->customer !=null? $order->customer["f_name"] . ' ' . $order->customer["l_name"]:\App\CPU\translate('customer_not_found');
            $data["order"] = $order;
            $mpdf_view = \View::make(VIEW_FILE_NAMES['order_refund_invoice'], compact('order'));
            Helpers::gen_mpdf($mpdf_view, 'refund_invoice_', $order->id);
        }catch (\Exception $exception) {
            Toastr::error($exception->getMessage());
            return back();
        }
    }


}
