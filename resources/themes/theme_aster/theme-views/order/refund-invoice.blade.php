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
    $is_distribution_app =BusinessSetting::where('type', 'is_distribution_app')->first()->value;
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
<div>
    <div class="content-position-y">
        <table class="customers bs-0">
            <thead>
            <tr>
                <th>{{\App\CPU\translate('#')}}</th>
                <th>{{\App\CPU\translate('SKU_Description')}}</th>
                <th>{{\App\CPU\translate('HSN_Code')}}</th>
                @if($is_distribution_app)
                <th>
                    {{\App\CPU\translate('Case_Qty')}}
                </th>
                @endif
                <th>
                    {{\App\CPU\translate('Pcs_Qty')}}
                </th>
                <th>{{\App\CPU\translate('MRP')}}</th>
                <th>
                    {{\App\CPU\translate('rate')}}
                </th>
                
                <th>
                    {{\App\CPU\translate('taxable ')}}{{\App\CPU\translate('amount')}}
                </th>
                <th>
                    {{\App\CPU\translate('tax')}}
                </th>
                <th>
                    {{\App\CPU\translate('discount')}}
                </th>
                <th class="text-right">
                    {{\App\CPU\translate('amount')}}
                </th>
            </tr>
            </thead>
            @php
                $subtotal=0;
                $total=0;
                $sub_total=0;
                $total_tax=0;
                $total_shipping_cost=0;
                $total_discount_on_product=0;
                $extra_discount=0;
                $taxable_amount=0;
                $total_cases=0;
                $t_tot_cases=0;
                $total_qty=0;
                $t_tot_qty=0;
            @endphp
            <tbody>
            @foreach($order->refund_details as $key=>$details)
                @php $subtotal=($details['price'])*$details->refund_qty @endphp
                <?php
                    
                    Illuminate\Support\Facades\DB::table('order_details')
                    ->where('id', $details['id'])
                    ->update(['tax_perc' => $details['product'] ? $details['product']->tax : null]);
                ?>
                <tr>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;"><p>{{$key+1}}</p></td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important">
                        <p class="s9" style="text-indent: 0pt;">
                        {{$details['product']?$details['product']->name:''}}
                        @if($details['variant'])
                            <br>
                            {{\App\CPU\translate('variation')}} : {{$details['variant']}}
                        @endif
                        </p>
                    </td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;"><p>
                        @if(isset($details['product']->hsn_code))
                        {{$details['product']->hsn_code}}
                        @endif</p>
                    </td>
                    @if($is_distribution_app)
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                        
                        <div>
                            @if(isset($details['case_inner_qty']) && ($details['case_inner_qty']>1))
                                @php
                                    $result = $details->refund_qty / $details['case_inner_qty'];
                                @endphp
                                @if($details->refund_qty % $details['case_inner_qty'] === 0)
                                    {{ $result }}
                                    @php
                                    $t_tot_cases=$result;
                                    @endphp
                                @else
                                    0
                                @endif
                            @else
                                @if(isset($details['product']->unit_value) && ($details['product']->unit_value>1))
                                    @php
                                        $result = $details->refund_qty / $details['product']->unit_value;
                                    @endphp
                                    @if($details->refund_qty % $details['product']->unit_value === 0)
                                        {{ $result }}
                                        @php
                                        $t_tot_cases=$result;
                                        @endphp
                                    @else
                                        0
                                    @endif
                                @else
                                   0
                                @endif
                            @endif
                        </div>
                        <div>{{\App\CPU\translate('case')}}</div>
                    </td>
                    @endif
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                        
                        <div>{{\App\CPU\BackEndHelper::usd_to_currency($details->refund_qty)}}</div>
                        <div>{{\App\CPU\translate('pcs')}}</div>
                    </td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                        @if(isset($details['product']->purchase_price))
                         {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details['product']->purchase_price))}}
                        @endif</td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details['price']))}}</td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details->refund_qty*$details['price']))}}</td>
                    
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                        <div>
                            {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency(($details['tax']/$details['qty'])*$details['refund_qty']))}}
                        </div>
                        <div>
                            {{$details['product']?$details['product']->tax:''}}{{'.00%'}}
                        </div>
                    </td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details['discount']))}}</td>
                    <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details['price']*$details->refund_qty+(($details['tax']/$details['qty'])*$details['refund_qty'])-(($details['discount']/$details['qty'])*$details['refund_qty'])))}}</td>
                
                    
                   
                </tr>

                @php
                    $taxable_amount+=$details['price']*$details->refund_qty;
                    $sub_total+=$details['price']*$details->refund_qty+(($details['tax']/$details['qty'])*$details['refund_qty'])-(($details['discount']/$details['qty'])*$details['refund_qty']);
                    $total_tax+=(($details['tax']/$details['qty'])*$details->refund_qty);
                    $total_shipping_cost+=0;
                    $total_discount_on_product+=(($details['discount']/$details['qty'])*$details['refund_qty']);
                    $total+=$subtotal;
                    $total_qty+=$details->refund_qty;
                    $total_cases+=$t_tot_cases;
                @endphp
            @endforeach
            <tr>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    
                </td>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    
                </td>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    
                </td>
                 @if($is_distribution_app)
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    
                </td>
                @endif
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    
                </td>
                
                <td colspan="2" style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    <b>{{\App\CPU\translate('sub_total')}} : </b>
                </td>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                     {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($taxable_amount))}}
                </td>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_tax))}}
                </td>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total_discount_on_product))}}
                </td>
                <td style="border-top-style:solid;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#ACACAC;border-top-width:1pt;border-top-color:#ACACAC !important;">
                    <p>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($sub_total))}}</p>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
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
                    
                    
                    
                    @if($order->discount_amount>0)
                    <tr>
                        <td class="p-1 text-left"><b>{{\App\CPU\translate('coupon_discount')}}</b></td>
                        <td class="p-1 text-right">
                            - {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->discount_amount))}}</td>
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
                            {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($taxable_amount+$total_tax-$total_discount_on_product??0-$order->discount_amount??0-$extra_discount??0))}}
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
