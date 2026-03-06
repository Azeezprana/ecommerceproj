<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice</title>
    <style media="all">
    
        body {
            font-family: 'Times New Roman', serif;
        }
        .invoice-box {
            width: 100%;
        }
        
        
        
        .details, .footer {
            width: 100%;
            margin-top: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid black;
        }
        
        .title{
           color: green;
        }
        
        .details {
            border: 1px solid #000;
        }
        
        
        .product-details table {
            font-size: 12px;
        }
        
        .product-details th, .product-details td {
            border: 1px solid black;
            font-size: 12px !important;
            text-align: left !important;
        }
        
    </style>
</head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
@php
use Illuminate\Support\Str;
$prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
@endphp
<body>
    <div class="invoice-box">
        <div class="header">
            <table width="100%" cellspacing="0" cellpadding="5" style="border-collapse: collapse; border: none; font-family: 'Times New Roman', serif;">
                <tr>
                    <td align="left" valign="top" width="70%" style="border: none; font-size: 12px; line-height: 1.4;">
                        
                        <h2 class="title" style="margin: 0; padding-bottom: 5px; font-size: 16px;">{{\App\CPU\translate('TAX INVOICE')}}</h2>
                        <!--company Name-->
                        <p style="margin: 0; font-weight: bold;">
                            {{ $order->seller_is == 'admin' ? $company_name : (isset($order->seller->shop) ? $order->seller->shop->name : \App\CPU\translate('not_found')) }}</p>
                        @if($prompt_membership_flag == 1)
                            <p style="margin: 0;">
                                Sold by: Sahakar Mall</p>
                        @endif
                        @if($order->branch_id == 1 || !($order->branch))
                            <!--company address-->
                            @if($prompt_membership_flag == 0)
                            <p style="margin: 0;">
                                {{ $order->seller_is == 'admin' ? $company_address : (isset($order->seller->shop) ? $order->seller->shop->address : \App\CPU\translate('not_found')) }}</p>
                            @endif
                                
                            <!--company city & state -->
                            @if($order->seller_is == 'admin')
                            <p style="margin: 0;">{{ $company_city ?? \App\CPU\translate('not_found') }}, {{ $company_state ?? \App\CPU\translate('not_found') }}</p>
                            @endif
                            
                            @if($prompt_membership_flag == 0)
                                <!--company phone-->
                                @if($order['seller_is']!='admin' && isset($order['seller']) && $order['seller']->phone != null)
                                    <p style="margin: 0;">Phone: {{ $order['seller']->phone }}</p>
                                @else
                                    @if(Str::contains($company_name, 'NRTC'))
                                    <p style="margin: 0;">Toll Free No: 800 NRTC (67823)</p>
                                    @else
                                    <p style="margin: 0;">Phone: {{ $company_phone }}</p>
                                    @endif
                                @endif
                            
                                <!--company email-->
                                @if($order['seller_is']!='admin' && isset($order['seller']) && $order['seller']->email != null)
                                <p style="margin: 0;">Email: {{ $order['seller']->email }}</p>
                                @else
                                <p style="margin: 0;">Email: {{ $company_email }}</p>
                                @endif
                            @endif
                        @else
                           {{-- Branch Address Info --}}
                            @php
                                $branch = $order->branch;
                            @endphp
                        
                            <p style="margin: 0;">
                                {{ $branch->street_address ?? '' }}
                                @if($branch->street_address_line_2)
                                    , {{ $branch->street_address_line_2 }}
                                @endif
                            </p>
                            <p style="margin: 0;">
                                {{ $branch->city ?? '' }},
                                {{ $branch->state ?? '' }},
                                {{ $branch->country ?? '' }} - {{ $branch->zip_code ?? '' }}
                            </p>
                            <p style="margin: 0;">
                                Lat: {{ $branch->latitude ?? 'N/A' }},
                                Long: {{ $branch->longitude ?? 'N/A' }}
                            </p>
                            @if($prompt_membership_flag == 0)
                            <p style="margin: 0;">Phone: {{ $branch->phone ?? '' }}</p>
                            <p style="margin: 0;">Email: {{ $branch->email ?? '' }}</p>
                             <p style="margin: 0;">Toll Free No: 800 NRTC (67823)</p>
                             @endif
                        
                            

                        @endif
                        
                        @if($prompt_membership_flag == 0)
                            <!--company gst-->
                            @if($order['seller_is']!='admin' && isset($order['seller']) && $order['seller']->gst != null)
                                <p style="margin: 0;">{{\App\CPU\translate('GST')}}: {{ $order['seller']->gst }}</p>
                            @else
                                <p style="margin: 0;">
                                    @if($country_code == 'AE')
                                    {{\App\CPU\translate('TRN')}}: @else  {{\App\CPU\translate('TRN')}}: @endif {{ $company_gst }}</p>
                            @endif
                        @endif
                        
                    </td>
                    <td align="right" valign="top" width="30%" style="border: none;">
                        <img src="{{asset("storage/app/public/company/$company_web_logo")}}"
                             onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                             alt="Company Logo"
                             width="100"
                             height="100">
                    </td>
                </tr>
            </table>
        </div>
    





        
        <div class="details">
            <table width="100%" cellspacing="0" cellpadding="5" style="border-collapse: collapse; border: none; font-family: 'Times New Roman', serif;">
                <tr>
                    <!--shipping address-->
                    <td align="left" valign="top" width="30%" style="border: none; font-size: 12px; line-height: 1.4;">
                        @php
                            if ($prompt_membership_flag == 1) {
                                $shipping = \App\Model\GramsathiAddress::where('employee_id', auth('admin')->id())
                                    ->where('is_default', 1)->first()
                                    ?? \App\Model\GramsathiAddress::where('employee_id', auth('admin')->id())
                                        ->orderBy('created_at', 'desc')->first();
                            } else {
                                $decodedShipping = json_decode($order['shipping_address_data']);
                                $shipping = !empty($decodedShipping) ? $decodedShipping : $order->shippingAddress;
                            }
                        @endphp
                        
                        {{-- Customer Info --}}
                        @if($prompt_membership_flag == 1)
                        <p style="margin: 0; font-weight: bold;">
                                {{ \App\CPU\translate('Billing Address') }}
                            </p>
                        @endif
                        <p style="margin: 0; font-weight: bold;">
                            {{ $shipping->contact_person_name
                                ?? ($order->customer
                                    ? $order->customer['f_name'].' '.$order->customer['l_name']
                                    : \App\CPU\translate('name_not_found')) }},
                        </p>
                        
                        {{-- Shipping Address --}}
                        @if (!empty($shipping))
                            <p style="margin: 0;">{{ $shipping->apartment_number ?? '' }}</p>
                            <p style="margin: 0;">{{ $shipping->apartment_name ?? '' }}</p>
                            <p style="margin: 0;">{{ $shipping->landmark ?? '' }}</p>
                            <p style="margin: 0;">{{ $shipping->address ?? '' }}</p>
                            <p style="margin: 0;">{{ $shipping->city ?? '' }}</p>
                        @endif
                        
                         @if ($prompt_membership_flag == 1)
                            <p style="margin: 0;">
                                Email: {{ $shipping->email ?? \App\CPU\translate('email_not_found') }}
                            </p>
                            <p style="margin: 0;">
                                Phone: {{ $shipping->phone ?? \App\CPU\translate('phone_not_found') }}
                            </p>
                        @elseif ($order->customer && $order->customer['id'] != 0)
                            <p style="margin: 0;">
                                Email: {{ $order->customer['email'] ?? \App\CPU\translate('email_not_found') }}
                            </p>
                            <p style="margin: 0;">
                                Phone: {{ $order->customer['phone'] ?? \App\CPU\translate('phone_not_found') }}
                            </p>
                        @endif
                        <p style="margin: 0;">Special Instructions: {{$order->order_note ?? ''}}</p>
                    </td>
                    <td align="left" valign="top" width="30%" style="border: none; font-size: 12px; line-height: 1.4;">
                        @php
                            $billing = null;
                            if ($prompt_membership_flag == 1 && !empty($order->billing_address_data)) {
                                $billing = json_decode($order->billing_address_data);
                            }
                        @endphp
                    
                        @if ($prompt_membership_flag == 1 && !empty($billing))
                            <p style="margin: 0; font-weight: bold;">
                                {{ \App\CPU\translate('Shipping Address') }}
                            </p>
                    
                            <p style="margin: 0; font-weight: bold;">
                                {{ $billing->contact_person_name ?? \App\CPU\translate('name_not_found') }}
                            </p>
                    
                            <p style="margin: 0;">{{ $billing->apartment_number ?? '' }}</p>
                            <p style="margin: 0;">{{ $billing->apartment_name ?? '' }}</p>
                            <p style="margin: 0;">{{ $billing->landmark ?? '' }}</p>
                            <p style="margin: 0;">{{ $billing->address ?? '' }}</p>
                            <p style="margin: 0;">{{ $billing->city ?? '' }}</p>
                            <p style="margin: 0;">Phone: {{ $billing->phone ?? \App\CPU\translate('phone_not_found') }}</p>
                        @endif
                    </td>
                    <td align="left" valign="top" width="20%" style="border: none; font-size: 12px; line-height: 1.6;">
                        <p style="margin: 0;">Invoice No:</p> 
                        <p style="margin: 0;">Invoice Date:</p>
                        @if ($prompt_membership_flag == 0)
                        <p style="margin: 0;">Delivery Date:</p>
                        <p style="margin: 0;">Emirate:</p>
                        <p style="margin: 0;">Zone:</p>
                        <p style="margin: 0;">Order Type:</p>
                        @endif
                        <p style="margin: 0;">Mode Of Payment:</p>
                    </td>
                    
                     <td align="left" valign="top" width="20%" style="border: none; font-size: 12px; line-height: 1.6;">
                        <p style="margin: 0; font-weight: bold;">{{ $order->id }}</p>
                        <p style="margin: 0; font-weight: bold;">{{ $order->created_at ?  date('d-M-Y H:i', strtotime($order->created_at)) : ($order->created_at ? date('d-M-Y H:i', strtotime($order->created_at)) : 'No Date')}}</p>
                        <?php $shipping = json_decode($order->shipping_address_data, true) ?? $order->shippingAddress; ?>
                        @if ($prompt_membership_flag == 0)
                        <p style="margin: 0; font-weight: bold;">{{ $order->delivery_date ?  date('d-M-Y', strtotime($order->delivery_date)) : ($order->expected_delivery_date ? date('d-M-Y', strtotime($order->expected_delivery_date)) : 'No Date')}}</p>
                        <p style="margin: 0; font-weight: bold;">{{$shipping['city'] ?? "No City Found"}}</p>
                        <p style="margin: 0; font-weight: bold;">{{$shipping['area'] ?? "No Area Found"}}</p>
                        <p style="margin: 0; font-weight: bold;">@if($order->shipping_delivery_type !=null||$order->shipping_delivery_type !="") 
                            {{ \App\CPU\translate(
                            $order->express_order == 1 
                                ? 'Express Delivery'
                                : ($prompt_membership_flag == 1 && $order->shipping_delivery_type == 'delivery' 
                                    ? 'Home Delivery' 
                                    : $order->shipping_delivery_type)
                        ) }} @endif</p>
                        @endif
                       <p style="margin: 0; font-weight: bold;">@if($prompt_membership_flag == 1 && $order->payment_method == 'cash_on_delivery')
                            {{ \App\CPU\translate('Credit') }}
                            @elseif(in_array($order->payment_method, ['cash_on_delivery', 'pay_by_wallet']))
                                {{ strtoupper(\App\CPU\translate($order->payment_method)) }}
                            @else
                                {{ \App\CPU\translate('Online') }}
                            @endif
                        </p>
                    </td>
                </tr>
            </table>
            
            
        </div>
        
        <br>
        @php
            $subtotal=0;
            $total=0;
            $sub_total=0;
            $total_tax=0;
            $total_shipping_cost=0;
            $total_discount_on_product=0;
            $ext_discount=0;
        @endphp
        <div class="product-details">
            <table width="100%" cellspacing="0" cellpadding="5" style="font-family: 'Times New Roman', serif;">
                <thead style="display: table-header-group;">
                    <tr style="text-align:left;border-:none; font-size: 12px !important; line-height: 1.4 !important; font-weight: bold !important; ">
                        <th>{{\App\CPU\translate('SL')}}</th>
                        <th>{{\App\CPU\translate('Description')}}</th>
                        @if($prompt_membership_flag == 0)<th>{{\App\CPU\translate('Origin')}}</th>@endif
                        <th>{{\App\CPU\translate('UOM')}}</th>
                        <th>{{\App\CPU\translate('Price')}}</th>
                        <th>{{\App\CPU\translate('Qty')}}</th>
                        <th>{{\App\CPU\translate('Total')}}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->details as $key=>$details)
                    @php $subtotal=($details['price'])*$details->qty @endphp
                    <tr align="left" style="border-bottom:none; font-size: 12px  !important; line-height: 1.4 !important;">
                        <td>{{$key+1}}</td>
                        <td>{{$details['product']?$details['product']->name:''}}
                            @if($details['variant'])
                            <br>
                            {{\App\CPU\translate('variation')}} : {{$details['variant']}}
                            @endif
                            <br>
                            @if(!empty($details->order_note) && $details->order_note != null && $details->order_note != 'null')
                                 <strong><span style="color: red;">{{ \App\CPU\translate('Note') }} :</span></strong> {{ $details->order_note }}
                            @endif
                        </td>
                        @if($prompt_membership_flag == 0)<td>{{$details['product'] ? $details['product']->origin : '' }}</td>@endif
                        <td>{{$details['product']?$details['product']->unit:''}}</td>
                        <td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details['price']))}}</td>
                        <td>{{$details->qty}}</td>
                        <td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($subtotal))}}</td>
                    </tr>
                    @php
                        $sub_total+=$details['price']*$details['qty'];
                        $total_tax+=$details['tax'];
                        $total_shipping_cost+=$details->shipping ? $details->shipping->cost :0;
                        $total_discount_on_product+=$details['discount'];
                        $total+=$subtotal;
                    @endphp
                    @endforeach
                </tbody>
                
                
            </table>
        </div>
        <?php
            if ($order['extra_discount_type'] == 'percent') {
                $ext_discount = ($sub_total / 100) * $order['extra_discount'];
            } else {
                $ext_discount = $order['extra_discount'];
            }
        ?>
        @php($shipping=$order['shipping_cost'])
        <br>
        <div class="calculations">
            <table width="100%" cellspacing="0" cellpadding="5" style="border-collapse: collapse; font-family: 'Times New Roman', serif;">
                <tr>
                    <td width="60%" style="font-size: 12px;"></td>
                    <td width="20%" style="font-size: 12px; font-weight: bold; text-align: left;border-right:none;">{{ \App\CPU\translate('Tax Amount') }}</td>
                    <td width="20%" style="border-left:none;"></td>
                </tr>
                <tr>
                    <td width="60%" style="font-size: 12px;">
                        <table cellspacing="0" cellpadding="5" width="100%" style="border-collapse: collapse; font-size: 12px; text-align: left;">
                            <tr>
                                <th style="border: 1px solid black; padding: 5px;">{{ \App\CPU\translate('Payment Method') }}</th>
                                <th style="border: 1px solid black; padding: 5px;">{{ \App\CPU\translate('Amount') }}</th>
                            </tr>
                            <tr>
                                <td style="border: 1px solid black; padding: 5px;">
                                    @if($prompt_membership_flag == 0 && in_array($order->payment_method, ['cash_on_delivery', 'pay_by_wallet']))
                                        {{ strtoupper(\App\CPU\translate($order->payment_method)) }}
                                    @else
                                        {{ \App\CPU\translate('Online') }}
                                    @endif
                                </td>
                                <td style="border: 1px solid black; padding: 5px;">
                                    {{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->order_amount - $order->wallet_amount_paid - $order->loyalty_amount_paid)) }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2" style="border: none; padding-top: 10px;">
                                    <p style="margin: 0;">{{ \App\CPU\translate('Contact') }}: 800 67823</p>
                                    <p style="margin: 0;">{{ \App\CPU\translate('Email') }}: {{ $company_email }}</p>
                                    <p style="margin: 0;">{{ url('/') }}</p>
                                    <p style="margin: 10px 0 0; font-size: 10px;"><strong>* This is a system-generated Invoice, no signature required</strong></p>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="20%" style="font-size: 12px; vertical-align: top;">
                        <p style="margin: 0;">{{ \App\CPU\translate('Subtotal') }} @if($prompt_membership_flag == 0 )({{ \App\CPU\translate('Excl. VAT') }})@endif</p>
                        <p style="margin: 0;">{{ \App\CPU\translate('Discount On Product') }}</p>
                        <p style="margin: 0;">{{ \App\CPU\translate('Coupon/Vouchers') }}</p>
                        @if ($order->order_type == 'POS')
                            <p style="margin: 0;">{{ \App\CPU\translate('Extra Discount') }}</p>
                        @endif
                        @if($prompt_membership_flag == 0)<p style="margin: 0;">{{ \App\CPU\translate('Shipping') }}</p>@endif
                        <p style="margin: 0;">{{ \App\CPU\translate('Tax') }} @if($prompt_membership_flag == 1 )({{ \App\CPU\translate('Inc. All taxes') }})@endif</p>
                        <p style="margin: 0;">{{ \App\CPU\translate('Platform Fee') }}</p>
                        <p style="margin: 0;">{{ \App\CPU\translate($prompt_membership_flag == 1 ? 'Credit' : 'Wallet') }}</p>
                        <p style="margin: 0;">{{ \App\CPU\translate('Reward Points') }}</p>
                        @if($order->payment_status == 'unpaid')
                        <p style="margin: 0; font-weight: bold;">{{ \App\CPU\translate('Total Due') }}</p>
                        @endif
                        <p style="margin: 0; font-weight: bold;">{{ \App\CPU\translate('Total Order Amount') }}</p>
                    </td>
                    <td width="20%" style="text-align: right; font-size: 12px; vertical-align: top;">
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($sub_total)) }}</p>
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_discount_on_product)) }} (-)</p>
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->discount_amount)) }} (-)</p>
                        @if ($order->order_type == 'POS')
                            <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($ext_discount)) }} (-)</p>
                        @endif
                        @if($prompt_membership_flag == 0)<p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->order_type == 'default_type' ? $shipping : 0)) }}</p>@endif
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_tax)) }}</p>
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->platform_charges)) }}</p>
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->wallet_amount_paid)) }} (-)</p>
                        <p style="margin: 0;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->loyalty_amount_paid)) }} (-)</p>
                        @if($order->payment_status == 'unpaid')
                            <p style="margin: 0; font-weight: bold;">
                                
                                 @if($order->payment_method != 'offline_payment')
                                    {{ \App\CPU\BackEndHelper::set_symbol(
                                        \App\CPU\BackEndHelper::usd_to_currency( 
                                             $sub_total - $total_discount_on_product - $order->discount_amount +$shipping+ $total_tax - $order->wallet_amount_paid - $order->loyalty_amount_paid  + $order->platform_charges
                                        )
                                    ) }}
                                @else
                                    {{ \App\CPU\BackEndHelper::set_symbol(
                                        \App\CPU\BackEndHelper::usd_to_currency(0)
                                    ) }}
                                @endif
                            </p>  
                         @endif
                        <p style="margin: 0; font-weight: bold;">{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->order_amount)) }}</p>
                    </td>
                </tr>
            </table>
        </div>


        <!--<div class="footer">-->
        <!--    <p style="margin: 0;font-size: 10px;">-->
        <!--    {{\App\CPU\translate('Note: If you require any assistance or have feedback or suggestions about our site you Can email us at ')}} -->
        <!--    <a href="mail::to({{ $company_email }})">{{ $company_email }}</a> </p>-->
        <!--    <p style="margin: 0;font-size: 10px;">{{\App\CPU\translate('Phone')}}: {{ $company_phone }}</p>-->
        <!--    <p style="margin: 0;font-size: 10px;">{{\App\CPU\translate('Email')}}: {{$company_email}}</p>-->
        <!--    <p style="margin: 0;font-size: 10px;">{{url('/')}}</p>-->
        <!--    <p style="margin: 0;font-size: 10px;">{{\App\CPU\translate('All_copy_right_reserved_©_'.date('Y').'_').$company_name}}</p>-->
        <!--    <br>-->
        <!--    <p style="margin: 0;font-size: 10px;"><strong>* This is System generated Invoice, no signature required</strong></p>-->
        <!--</div>-->
    </div>
</body>
</html>
