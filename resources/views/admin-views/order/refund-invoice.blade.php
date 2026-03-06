<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{\App\CPU\translate('invoice')}}</title>
    <meta http-equiv="Content-Type" content="text/html;"/>
    <meta charset="UTF-8">
    <style media="all">
        * {
            margin: 0;
            padding: 0;
            line-height: 1.3;
            font-family: sans-serif;
            color: #333542;
        }

        /* IE 6 */
        * html .footer {
            position: absolute;
            top: expression((0-(footer.offsetHeight)+(document.documentElement.clientHeight ? document.documentElement.clientHeight : document.body.clientHeight)+(ignoreMe = document.documentElement.scrollTop ? document.documentElement.scrollTop : document.body.scrollTop))+'px');
        }

        body {
            font-size: .75rem;
        }

        img {
            max-width: 100%;
        }

        .customers {
            font-family: Arial, Helvetica, sans-serif;
            border-collapse: collapse;
            width: 100%;
        }
        table {
            width: 100%;
        }

        table thead th {
            padding: 8px;
            font-size: 11px;
            text-align: left;
        }

        table tbody th,
        table tbody td {
            padding: 8px;
            /*font-size: 11px;*/
        }

        table.fz-12 thead th {
            font-size: 12px;
        }

        table.fz-12 tbody th,
        table.fz-12 tbody td {
            font-size: 12px;
        }

        table.customers thead th {
            background-color: #333;
            color: #fff;
        }

        table.customers tbody th,
        table.customers tbody td {
            background-color: white;
        }

        table.calc-table th {
            text-align: left;
        }

        table.calc-table td {
            text-align: right;
        }
        table.calc-table td.text-left {
            text-align: left;
        }

        .table-total {
            font-family: Arial, Helvetica, sans-serif;
        }


        .text-left {
            text-align: left !important;
        }

        .pb-2 {
            padding-bottom: 8px !important;
        }

        .pb-3 {
            padding-bottom: 16px !important;
        }

        .text-right {
            text-align: right !important;
        }

        table th.text-right {
            text-align: right !important;
        }

        @media print {
            table th.text-right {
                text-align: right !important;
            }
        }

        .content-position {
            padding: 2px 4px;
        }

        .content-position-y {
            padding: 0px 4px;
        }

        .text-white {
            color: white !important;
        }

        .bs-0 {
            border-spacing: 0;
        }
        .text-center {
            text-align: center;
        }
        .mb-1 {
            margin-bottom: 4px !important;
        }
        .mb-2 {
            margin-bottom: 8px !important;
        }
        .mb-4 {
            margin-bottom: 24px !important;
        }
        .mb-30 {
            margin-bottom: 3px !important;
        }
        .px-10 {
            padding-left: 10px;
            padding-right: 10px;
        }
        .fz-14 {
            font-size: 14px;
        }
        .fz-12 {
            font-size: 12px;
        }
        .fz-10 {
            font-size: 10px;
        }
        .font-normal {
            font-weight: 400;
        }
        .font-weight-normal {
            font-weight: normal;
        }
        .border-dashed-top {
            border-top: 1px dashed #ddd;
        }
        .font-weight-bold {
            font-weight: 700;
        }
        .bg-light {
            background-color: #F7F7F7;
        }
        .py-30 {
            padding-top: 30px;
            padding-bottom: 30px;
        }
        .py-4 {
            padding-top: 24px;
            padding-bottom: 24px;
        }
        .d-flex {
            display: flex;
        }
        .gap-2 {
            gap: 8px;
        }
        .flex-wrap {
            flex-wrap: wrap;
        }
        .align-items-center {
            align-items: center;
        }
        .justify-content-center {
            justify-content: center;
        }
        a {
            color: rgba(0, 128, 245, 1);
        }
        .p-1 {
            padding: 4px !important;
        }
        .h2 {
            font-size: 1.5em;
            margin-block-start: 0.83em;
            margin-block-end: 0.83em;
            margin-inline-start: 0px;
            margin-inline-end: 0px;
            font-weight: bold;
        }

        .h4 {
            margin-block-start: 1.33em;
            margin-block-end: 1.33em;
            margin-inline-start: 0px;
            margin-inline-end: 0px;
            font-weight: bold;
        }
        
        .s1 {
            color: #333;
            font-family: "Arial Black", sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 10pt;
        }

        .p,
        p {
            color: #333;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
            margin: 0pt;
        }

        .s2 {
            color: black;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 28pt;
        }

        .s3 {
            color: #333;
            font-family: "Arial Black", sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 8pt;
        }

        .s4 {
            color: #333;
            font-family: "Arial Black", sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 12pt;
        }

        .s5 {
            color: #333;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 10pt;
        }

        .s6 {
            color: #333;
            font-family: "Arial Black", sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
        }

        .s7 {
            color: #333;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
        }

        .s8 {
            color: #333;
            font-family: "Times New Roman", serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 10pt;
        }

        .s9 {
            color: black;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
        }

        .s10 {
            color: #333;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 8pt;
        }

        .s11 {
            color: black;
            font-family: "Arial Black", sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
        }

        .s12 {
            color: #FFF;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
        }

        .s13 {
            color: #333;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 8pt;
        }
        
        .s14 {
            color: #333;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 8pt;
        }

    </style>
</head>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<body>
@php
    use App\Model\BusinessSetting;
    $company_phone =BusinessSetting::where('type', 'company_phone')->first()->value;
    $company_email =BusinessSetting::where('type', 'company_email')->first()->value;
    $company_name =BusinessSetting::where('type', 'company_name')->first()->value;
    $company_city =BusinessSetting::where('type', 'company_city')->first()->value;
    $company_state =BusinessSetting::where('type', 'company_state')->first()->value;
    $company_shop_address =BusinessSetting::where('type', 'shop_address')->first()->value;
    $company_gst_number =BusinessSetting::where('type', 'company_gst_number')->first()->value;
    $company_fssai_number =BusinessSetting::where('type', 'company_fssai_number')->first()->value;
    $company_web_logo =BusinessSetting::where('type', 'company_web_logo')->first()->value;
    $company_mobile_logo =BusinessSetting::where('type', 'company_mobile_logo')->first()->value;
    $is_distribution_app =BusinessSetting::where('type', 'is_distribution_app')->first()->value ?? 0;
@endphp
<div class="first">
    
    <table class="content-position mb-30">
        <tr>
            <th class="p-0 text-left">
                <img width="111" src="{{asset("storage/app/public/company/$company_web_logo")}}" alt="">
            </th>
            <th class="p-0 text-right s2">
                {{\App\CPU\translate('REFUND_INVOICE')}}
            </th>
        </tr>
        <tr>
            <th class="p-0 text-left">
                <p class="s1" style="padding-top: 2pt;text-indent: 0pt;"><b>{{ $order->seller_is == 'admin' ? $company_name : (isset($order->seller->shop) ? $order->seller->shop->name : \App\CPU\translate('not_found')) }}<b></p>
                <p style="text-indent: 0pt;text-align: left;">{{\App\CPU\translate('Office ')}}{{\App\CPU\translate($company_shop_address)}}</p>
                <p style="padding-top: 1pt;padding-left: 8pt;text-indent: -2pt;line-height: 114%;">
                    {{\App\CPU\translate($company_city)}} , {{\App\CPU\translate($company_state)}} , {{\App\CPU\translate('INDIA')}}.</p>
                <p style="text-indent: 0pt;line-height: 10pt;">{{\App\CPU\translate('GST')}} {{isset($company_gst_number)?$company_gst_number:""}}</p>
                <p style="text-indent: 0pt;line-height: 10pt;">{{\App\CPU\translate('Email')}} {{ isset($company_email) ? $company_email: '' }}</p>
                <p style="text-indent: 0pt;line-height: 10pt;">{{\App\CPU\translate('Phone')}} {{ isset($company_phone) ? $company_phone : '' }}</p>
            </th>
            <th class="p-0 text-right s2">
                <p class="s1" style="padding-top: 1pt;text-indent: 0pt;"># REFUND-INV-{{$order->id}}</p>
                <p class="s5" style="text-indent: 0pt;">{{\App\CPU\translate('Invoice Date')}} : <span class="s7">{{now()}}</span>
                </p>
                <p style="padding-top: 1pt;text-indent: 0pt;text-align: left;">
                    <br />
                </p>
                <!--<p class="s3" style="text-indent: 0pt;line-height: 11pt;">{{\App\CPU\translate('Balance_Due')}}</p>-->
                <!--<p class="s4" style="text-indent: 0pt;line-height: 17pt;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order['order_amount']))}}</p>-->
                <p style="padding-top: 5pt;text-indent: 0pt;">
                    <br />
                </p>
            </th>
        </tr>
        <tr>
            @if ($order->order_type == 'default_type')
                <th class="p-0 text-left">
                    @if ($is_distribution_app)
                        @if ($order->billingAddress)
                         <p class="s5" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('Bill To :')}}</b></p>
                         <p class="s6" style="text-indent: 0pt;">{{$order->store_business_name !=null? $order->store_business_name :\App\CPU\translate('name_not_found')}}</p>
                         @if(isset(App\User::where('id',$order->store_user_id)->first()->gst_number))
                            <p style="text-indent: 0pt;line-height: 114%;">
                               GST  {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->gst_number: '' }}</p>
                        @endif
                        @if(isset(App\User::where('id',$order->store_user_id)->first()->fssai_number))
                            <p style="text-indent: 0pt;line-height: 114%;">
                               FSSAI  {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->fssai_number: '' }}</p>
                        @endif

                         <p style="text-indent: 0pt;line-height: 114%;">
                             {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->email: '' }}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->billingAddress ? $order->billingAddress['phone'] : ""}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->billingAddress ? $order->billingAddress['address'] : ""}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->billingAddress ? $order->billingAddress['city'] : ""}} {{$order->billingAddress ? $order->billingAddress['zip'] : ""}}</p>
                        @endif
                    @else
                        @if ($order->billingAddress)
                         <p class="s5" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('Bill To :')}}</b></p>
                         <p class="s6" style="text-indent: 0pt;">{{$order->billingAddress ? $order->billingAddress['contact_person_name'] : ""}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->billingAddress ? $order->billingAddress['phone'] : ""}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->billingAddress ? $order->billingAddress['address'] : ""}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->billingAddress ? $order->billingAddress['city'] : ""}} {{$order->billingAddress ? $order->billingAddress['zip'] : ""}}</p>
                        @endif
                    @endif
                </th>
                <th class="p-0 text-right">
                    @if ($is_distribution_app)
                        @if ($order->shippingAddress)
                             <p class="s5" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('Ship To :')}}</b></p>
                             <p class="s6" style="text-indent: 0pt;">
                                 {{$order->store_business_name !=null? $order->store_business_name :\App\CPU\translate('name_not_found')}}
                                 </p>
                            @if(isset(App\User::where('id',$order->store_user_id)->first()->gst_number))
                                <p style="text-indent: 0pt;line-height: 114%;">
                                   GST  {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->gst_number: '' }}</p>
                            @endif
                            @if(isset(App\User::where('id',$order->store_user_id)->first()->fssai_number))
                                <p style="text-indent: 0pt;line-height: 114%;">
                                   FSSAI  {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->fssai_number: '' }}</p>
                            @endif

                             <p style="text-indent: 0pt;line-height: 114%;">
                                 {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->email: '' }}</p>
                             <p style="text-indent: 0pt;line-height: 114%;">
                                 {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->phone: '' }}</p>
                             <p style="text-indent: 0pt;line-height: 114%;">
                                 {{$order->shippingAddress ? $order->shippingAddress['address'] : ""}}</p>
                             <p style="text-indent: 0pt;line-height: 114%;">{{$order->shippingAddress ? $order->shippingAddress['city'] : ""}} {{$order->shippingAddress ? $order->shippingAddress['zip'] : ""}}</p>
                            @else
                            <p class="s5" style="padding-top: 0pt;text-indent: 0pt;">{{\App\CPU\translate('Customer Info :')}}</p>
                            <p class="s6" style="text-indent: 0pt;">{{$order->store_business_name !=null? $order->store_business_name :\App\CPU\translate('name_not_found')}}</p>
                                @if (isset($order->customer) && $order->customer['id']!=0)
                                <p style="text-indent: 0pt;line-height: 114%;">{{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->email: '' }}</p>
                                 <p style="text-indent: 0pt;line-height: 114%;">{{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->phone: '' }}</p>
                                @endif
                            @endif
                    @else
                        @if ($order->shippingAddress)
                         <p class="s5" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('Ship To :')}}</b></p>
                         <p class="s6" style="text-indent: 0pt;">
                             {{$order->customer !=null? $order->customer['f_name'].' '.$order->customer['l_name']:\App\CPU\translate('name_not_found')}}
                             </p>
                        <p style="text-indent: 0pt;line-height: 114%;">
                            {{$order->customer !=null? $order->customer['fssai_number']:\App\CPU\translate('fssai_number_not_found')}}</p>
                        <p style="text-indent: 0pt;line-height: 114%;">
                             {{$order->customer !=null? $order->customer['gst_number']:\App\CPU\translate('gst_number_not_found')}}</p>
                             {{ isset($order->store_user_id) ? App\User::where('id',$order->store_user_id)->first()->gst_number: '' }}
                         <p style="text-indent: 0pt;line-height: 114%;">
                             {{$order->customer !=null? $order->customer['email']:\App\CPU\translate('email_not_found')}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">
                             {{$order->customer !=null? $order->customer['phone']:\App\CPU\translate('phone_not_found')}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">
                             {{$order->shippingAddress ? $order->shippingAddress['address'] : ""}}</p>
                         <p style="text-indent: 0pt;line-height: 114%;">{{$order->shippingAddress ? $order->shippingAddress['city'] : ""}} {{$order->shippingAddress ? $order->shippingAddress['zip'] : ""}}</p>
                        @else
                        <p class="s5" style="padding-top: 0pt;text-indent: 0pt;">{{\App\CPU\translate('Customer Info :')}}</p>
                        <p class="s6" style="text-indent: 0pt;">{{$order->customer !=null? $order->customer['f_name'].' '.$order->customer['l_name']:\App\CPU\translate('name_not_found')}}</p>
                            @if (isset($order->customer) && $order->customer['id']!=0)
                            <p style="text-indent: 0pt;line-height: 114%;">{{$order->customer !=null? $order->customer['email']:\App\CPU\translate('email_not_found')}}</p>
                             <p style="text-indent: 0pt;line-height: 114%;">{{$order->customer !=null? $order->customer['phone']:\App\CPU\translate('phone_not_found')}}</p>
                            @endif
                        @endif
                    @endif
                    
                </th>
            @else
            
                <td class="text-center" valign="top">
                    <span class="h2" style="margin: 0px;">{{\App\CPU\translate('POS_order')}} </span>
    
                </td>
            @endif
        </tr>
        @if($is_distribution_app)
        <tr>
            <th class="p-0 text-left">
                 <p class="s14" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('Delivery Person : ')}}</b>{{ isset($order->delivery_man_id) ? App\Model\DeliveryMan::where('id',$order->delivery_man_id)->first()->f_name??'': '' }}</p>
                  <p class="s14" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('Vehicle number : ')}}</b></p>
            </th>
            <th class="p-0 text-right">
                 <p class="s14" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('SALES MAN : ')}}</b>{{$order->customer !=null? $order->customer['f_name'].' '.$order->customer['l_name']:\App\CPU\translate('name_not_found')}}</p>
                  <p class="s14" style="padding-top: 0pt;text-indent: 0pt;"><b>{{\App\CPU\translate('AREA :')}}</b>{{ isset($order->dairy_route_id) ? App\Model\DairyRoute::where('id',$order->dairy_route_id)->first()->route: '' }}</p>
            </th>
        </tr>
        @endif
    </table>
    
    
</div>
@php
/* ============================
   SAFETY & INITIALIZATION
============================ */
$orderDetails   = $order->details ?? collect();
$refundDetails  = $order->refund_details ?? collect();

/* ============================
   1️⃣ TOTAL PRODUCT PRICE
   (Used for coupon distribution)
============================ */
$total_product_price = 0;

foreach ($orderDetails as $or_d) {
    $item_subtotal =
        ($or_d->price * $or_d->qty)
        - $or_d->discount
        + $or_d->tax;

    $total_product_price += $item_subtotal;
}

/* ============================
   TOTALS
============================ */
$taxable_amount = 0;
$total_tax = 0;
$total_discount_on_product = 0;
$sub_total = 0;
$item_coupon = 0;
@endphp

<div class="content-position-y">
<table class="customers bs-0">
    <thead>
        <tr>
            <th>#</th>
            <th>SKU Description</th>
            <th>HSN</th>
            <th>Pcs Qty</th>
            <th>Rate</th>
            <th>Taxable</th>
            <th>Tax</th>
            <th>Discount</th>
            <th class="text-right">Amount</th>
        </tr>
    </thead>

    <tbody>
    @if($refundDetails->count() > 0)

        @foreach($refundDetails as $key => $details)

            @php
            /* ============================
               UNIT VALUES
            ============================ */
            $qty        = $details->qty ?? 1;
            $refund_qty = $details->refund_qty ?? 0;

            $unit_price    = $details->price;
            $unit_discount = $details->discount / $qty;
            $unit_tax      = $details->tax / $qty;

            /* ============================
               2️⃣ REFUND SUBTOTAL (NO COUPON)
            ============================ */
            $item_subtotal =
                ($unit_price * $refund_qty)
                - ($unit_discount * $refund_qty)
                + ($unit_tax * $refund_qty);

            /* ============================
               3️⃣ PRODUCT TOTAL (FOR COUPON)
            ============================ */
            $product_total =
                ($details->price * $details->qty)
                - $details->discount
                + $details->tax;

            /* ============================
               4️⃣ PRODUCT COUPON SHARE
            ============================ */
            $product_coupon_discount =
                ($total_product_price > 0)
                    ? ($order->discount_amount * $product_total) / $total_product_price
                    : 0;

            /* ============================
               5️⃣ PER UNIT → REFUND QTY
            ============================ */
            $per_unit_coupon =
                ($details->qty > 0)
                    ? $product_coupon_discount / $details->qty
                    : 0;

            $refund_coupon = round($per_unit_coupon * $refund_qty, 2);

            /* ============================
               6️⃣ FINAL ITEM TOTAL
            ============================ */
            $item_total = round($item_subtotal - $refund_coupon, 2);

            /* ============================
               TOTAL ACCUMULATION
            ============================ */
            $taxable_amount += ($unit_price * $refund_qty);
            $total_tax += ($unit_tax * $refund_qty);
            $total_discount_on_product += ($unit_discount * $refund_qty);
            $item_coupon += $refund_coupon;
            $sub_total += $item_total;
            @endphp

            <tr>
                <td>{{ $key + 1 }}</td>
                <td>{{ $details->product->name ?? '-' }}</td>
                <td>{{ $details->product->hsn_code ?? '-' }}</td>
                <td>{{ $refund_qty }}</td>
                <td>{{ \App\CPU\BackEndHelper::set_symbol($unit_price) }}</td>
                <td>{{ \App\CPU\BackEndHelper::set_symbol($unit_price * $refund_qty) }}</td>
                <td>{{ \App\CPU\BackEndHelper::set_symbol($unit_tax * $refund_qty) }}</td>
                <td>{{ \App\CPU\BackEndHelper::set_symbol($unit_discount * $refund_qty) }}</td>
                <td class="text-right">
                    {{ \App\CPU\BackEndHelper::set_symbol($item_total) }}
                </td>
            </tr>

        @endforeach

    @else
        <tr>
            <td colspan="9" class="text-center">No refund items found</td>
        </tr>
    @endif
    </tbody>
</table>
</div>




<?php
if ($order['extra_discount_type'] == 'percent') {
    $extra_discount = ($sub_total / 100) * $order['extra_discount'];
} else {
    $extra_discount = $order['extra_discount'];
}

?>
@php($shipping=$order['shipping_cost'])
<div class="content-position-y">
    <table class="fz-12">
        <tr>
            <th class="text-left" style="width: 60%">
                
                
            </th>

            <th class="calc-table">
                <table>
                    <tbody>
                    <tr>
                        <td class="p-1 text-left"><b>{{\App\CPU\translate('total_taxable_amount')}}</b></td>
                        <td class="p-1 text-right">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($taxable_amount))}}</td>

                    </tr>
                    <tr>
                        <td class="p-1 text-left"><b>{{\App\CPU\translate('tax_amount')}}</b></td>
                        <td class="p-1 text-right">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_tax))}}</td>

                    </tr>
                    <tr>
                        <td class="p-1 text-left"><b>{{\App\CPU\translate('discount_amount')}}</b></td>
                        <td class="p-1 text-right">- {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_discount_on_product))}}</td>

                    </tr>
                    
                    
                    
                    @if($item_coupon>0)
                    <tr>
                        <td class="p-1 text-left"><b>{{\App\CPU\translate('coupon_discount')}}</b></td>
                        <td class="p-1 text-right">
                            - {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($item_coupon))}}</td>
                    </tr>
                   @endif
                    @if ($order->order_type != 'default_type')
                        <tr>
                            <td class="p-1 text-left"><b>{{\App\CPU\translate('extra_discount')}}</b></td>
                            <td class="p-1 text-right">
                                - {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($extra_discount))}}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="border-dashed-top font-weight-bold text-left"><b>{{\App\CPU\translate('total')}}</b></td>
                        <td class="border-dashed-top font-weight-bold text-right">
                            {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($sub_total- $extra_discount))}}
                        </td>
                    </tr>
                    </tbody>
                </table>
            </th>
        </tr>
    </table>
    
    <p class="s5" style="padding-left: 5pt;text-indent: 0pt;text-align: left;">Tax Summary</p>
    <p style="text-indent: 0pt;text-align: left;">
        <br />
    </p>
    <div>
        <div class="content-position-y">
            <table class="customers bs-0">
                <?php
                     use Illuminate\Support\Facades\DB;

                        $results = DB::table('order_details')
                                    ->select(DB::raw('SUM(price * refund_qty) as taxable_amount'), DB::raw('SUM((tax/qty)*refund_qty) as tax_amount'), 'tax_perc')
                                    ->where('order_id', '=', $order->id)
                                    ->where('refund_request', '=', 4)
                                    ->groupBy('tax_perc')
                                    ->get();
                        $total_taxable_amount=0;
                        $total_tax_amount=0;
                     ?>
                 <thead>
                     <tr>
                         <th bgcolor="#333">
                             <p class="s12" style="padding-left: 7pt;text-indent: 0pt;text-align: left;"><b>{{\App\CPU\translate('Tax(%)')}}</b></p>
                         </th>
                         <th bgcolor="#333">
                             <p class="s12" style="padding-right: 5pt;text-indent: 0pt;text-align: right;"><b>{{\App\CPU\translate('Taxable Amount')}}</b> </p>
                         </th>
                         <th bgcolor="#333">
                             <p class="s12" style="padding-right: 5pt;text-indent: 0pt;text-align: right;"><b>{{\App\CPU\translate('VAT / Tax')}}</b> </p>
                         </th>
                         <!--<th bgcolor="#333">-->
                         <!--    <p class="s12" style="padding-right: 5pt;text-indent: 0pt;text-align: right;"><b>{{\App\CPU\translate('CGST')}}</b> </p>-->
                         <!--</th>-->
                         <!--<th bgcolor="#333">-->
                         <!--    <p class="s12" style="padding-right: 5pt;text-indent: 0pt;text-align: right;"><b>{{\App\CPU\translate('SGST')}}</b> </p>-->
                         <!--</th>-->
                     </tr>
                 </thead>
                 <tbody>
                     @foreach($results as $tax_info)
                     <tr>
                         <td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">
                             <p class="s9" style="padding-top: 8pt;padding-left: 7pt;text-indent: 0pt;text-align: left;">
                                {{$tax_info->tax_perc}}%</p>
                         </td>
                         <td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">
                              <p class="s9" style="padding-top: 8pt;padding-right: 7pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($tax_info->taxable_amount))}}</p>
                         </td>
                         <td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">
                              <p class="s9" style="padding-top: 8pt;padding-right: 7pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($tax_info->tax_amount))}}</p>
                         </td>
                         <!--<td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">-->
                         <!--     <p class="s9" style="padding-top: 8pt;padding-right: 7pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($tax_info->tax_amount/2))}}</p>-->
                         <!--</td>-->
                         <!--<td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">-->
                         <!--     <p class="s9" style="padding-top: 8pt;padding-right: 7pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($tax_info->tax_amount/2))}}</p>-->
                         <!--</td>-->
                     </tr>
                     <?php
                     $total_taxable_amount+=$tax_info->taxable_amount;
                     $total_tax_amount+=$tax_info->tax_amount;
                     ?>
                     @endforeach
                     <tr>
                         <td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">
                             <p class="s11" style="padding-top: 7pt;padding-left: 7pt;text-indent: 0pt;text-align: left;">Total</p>
                         </td>
                         <td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">
                             <p class="s11" style="padding-top: 7pt;padding-right: 5pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_taxable_amount))}}</p>
                         </td>
                         <td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">
                             <p class="s11" style="padding-top: 7pt;padding-right: 5pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_tax_amount))}}</p>
                         </td>
                         <!--<td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">-->
                         <!--    <p class="s11" style="padding-top: 7pt;padding-right: 5pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_tax_amount/2))}}</p>-->
                         <!--</td>-->
                         <!--<td style="border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC">-->
                         <!--    <p class="s11" style="padding-top: 7pt;padding-right: 7pt;text-indent: 0pt;text-align: right;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_tax_amount/2))}}</p>-->
                         <!--</td>-->
                     </tr>
                 </tbody>
            </table>
            <p style="text-indent: 0pt;text-align: left;">
                    <br />
                </p>
                <p class="s5" style="padding-left: 5pt;text-indent: 0pt;text-align: left;">Notes</p>
                <p class="s13" style="padding-top: 6pt;padding-left: 5pt;text-indent: 0pt;line-height: 113%;text-align: left;">Thank you
                    for your business Team {{ $order->seller_is == 'admin' ? $company_name : (isset($order->seller->shop) ? $order->seller->shop->name : \App\CPU\translate('not_found')) }}</p>
                <p style="text-indent: 0pt;text-align: left;">
                    <br />
                </p>
                <p class="s5" style="padding-left: 5pt;text-indent: 0pt;text-align: left;">Terms &amp; Conditions</p>
                <p class="s13" style="padding-top: 6pt;padding-left: 5pt;text-indent: 0pt;text-align: left;">This is a system-generated
                    refund invoice &amp; need no signature. Avoid printing &amp; save paper, unless it is necessary.</p>
        </div>
    </div>
</div>

</body>
</html>
