@extends('layouts.back-end.app')
@php($prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0)
@section('title', \App\CPU\translate('Create Role'))
@push('css_or_js')
    <!-- Custom styles for this page -->
    <link href="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/add-new-seller.png')}}" alt="">
                {{\App\CPU\translate($prompt_membership_flag == 1 ? 'Gramasathi_Role_Setup' : 'Employee_Role_Setup')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Content Row -->
        <div class="card">
            <div class="card-body">
                <form id="submit-create-role" method="post" action="{{route('admin.custom-role.store')}}"
                        style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                    @csrf
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group mb-4">
                                <label for="name" class="title-color">{{\App\CPU\translate('role_name')}}</label>
                                <input type="text" name="name" class="form-control" id="name"
                                    aria-describedby="emailHelp"
                                    placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('Store')}}" required>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-4 flex-wrap">
                        <label for="name" class="title-color font-weight-bold mb-0">{{\App\CPU\translate('module_permission')}} </label>
                        <div class="form-group d-flex gap-2">
                            <input type="checkbox" id="select_all">
                            <label class="title-color mb-0" for="select_all">{{\App\CPU\translate('Select All')}}</label>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group d-flex gap-2">
                                <input type="checkbox" name="modules[]" value="dashboard" class="module-permission" id="dashboard">
                                <label class="title-color mb-0" style="{{Session::get('direction') === "rtl" ? 'margin-right: 1.25rem;' : ''}};"
                                        for="dashboard">{{\App\CPU\translate('Dashboard')}}</label>
                            </div>
                        </div>
                        <!--<div class="col-sm-6 col-lg-3" hidden>-->
                        <!--    <div class="form-group d-flex gap-2">-->
                        <!--        <input type="checkbox" name="modules[]" value="pos_management"-->
                        <!--               id="pos_management">-->
                        <!--        <label class="title-color mb-0" style="{{Session::get('direction') === "rtl" ? 'margin-right: 1.25rem;' : ''}};"-->
                        <!--               for="pos_management">{{\App\CPU\translate('pos_management')}}</label>-->
                        <!--    </div>-->
                        <!--</div>-->
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="order_management" id="order">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="order">
                                        {{ \App\CPU\translate('Order_Management') }}
                                    </label>
                                </div>
                        
                                <!-- Order Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="order-sub-permissions" style="display: none;">
                                    <!-- Orders -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="orders" id="order_orders">
                                        <label class="form-check-label" for="order_orders">{{ \App\CPU\translate('Orders') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="order-status-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="pending" id="order_pending">
                                            <label class="form-check-label" for="order_pending">{{ \App\CPU\translate('Pending') }}</label>
                                        </div>
                                        @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0 == 1)
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="approved" id="order_approved">
                                            <label class="form-check-label" for="order_approved">{{ \App\CPU\translate('Approved') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="rejected" id="order_rejected">
                                            <label class="form-check-label" for="order_rejected">{{ \App\CPU\translate('Rejected') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="partially_approved" id="order_partially_approved">
                                            <label class="form-check-label" for="order_partially_approved">{{ \App\CPU\translate('Partially_Approved') }}</label>
                                        </div>
                                        @endif
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="confirmed" id="order_confirmed">
                                            <label class="form-check-label" for="order_confirmed">{{ \App\CPU\translate('Confirmed') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="processing" id="order_processing">
                                            <label class="form-check-label" for="order_processing">{{ \App\CPU\translate('Processing') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="picking" id="order_picking">
                                            <label class="form-check-label" for="order_picking">{{ \App\CPU\translate('Picking') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="hold" id="order_hold">
                                            <label class="form-check-label" for="order_hold">{{ \App\CPU\translate('Hold') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="picking_completed" id="order_picking_completed">
                                            <label class="form-check-label" for="order_picking_completed">{{ \App\CPU\translate('Picking_Completed') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="out_for_delivery" id="order_out_for_delivery">
                                            <label class="form-check-label" for="order_out_for_delivery">{{ \App\CPU\translate('out_for_delivery') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivered" id="order_delivered">
                                            <label class="form-check-label" for="order_delivered">{{ \App\CPU\translate('delivered') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="returned" id="order_returned">
                                            <label class="form-check-label" for="order_returned">{{ \App\CPU\translate('returned') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="failed_to_delivery" id="order_failed_to_delivered">
                                            <label class="form-check-label" for="order_failed_to_delivered">{{ \App\CPU\translate('failed_to_delivery') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="cancelled" id="order_cancelled">
                                            <label class="form-check-label" for="order_cancelled">{{ \App\CPU\translate('cancelled') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="payment_status" id="payment_status">
                                            <label class="form-check-label" for="payment_status">{{ \App\CPU\translate('payment_Status') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="order_transfer" id="order_transfer">
                                            <label class="form-check-label" for="order_transfer">{{ \App\CPU\translate('order_transfer') }}</label>
                                        </div>
                                    </div>
                                    
                                    <br/>
                                    <!-- Refund Requests -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="refund_requests" id="order_refund_requests">
                                        <label class="form-check-label" for="order_refund_requests">{{ \App\CPU\translate('Refund_Requests') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="refund-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="refund_pending" id="refund_pending">
                                            <label class="form-check-label" for="refund_pending">{{ \App\CPU\translate('Pending') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="refund_approved" id="refund_approved">
                                            <label class="form-check-label" for="refund_approved">{{ \App\CPU\translate('Approved') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="refund_refunded" id="refund_refunded">
                                            <label class="form-check-label" for="refund_refunded">{{ \App\CPU\translate('Refunded') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="refund_rejected" id="refund_rejected">
                                            <label class="form-check-label" for="refund_rejected">{{ \App\CPU\translate('Rejected') }}</label>
                                        </div>
                                    </div>
                        
                                </div>
                            </div>
                        </div>

                        

                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="product_management" id="product">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="product">
                                        {{ \App\CPU\translate('Product_Management') }}
                                    </label>
                                </div>
                                <!-- product Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="product-sub-permissions" style="display: none;">
                                    <!-- categories -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="category_setup" id="product_category_setup">
                                        <label class="form-check-label" for="product_category_setup">{{ \App\CPU\translate('product_category_setup') }}</label>
                                    </div>
                                    <!-- categories sub permission -->
                                    <div class="sub-permissions ms-4 mt-2" id="category-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="categories" id="product_categories">
                                            <label class="form-check-label" for="product_categories">{{ \App\CPU\translate('categories') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="sub_categories" id="product_sub_categories">
                                            <label class="form-check-label" for="product_sub_categories">{{ \App\CPU\translate('sub_categories') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="sub_sub_categories" id="product_sub_sub_categories">
                                            <label class="form-check-label" for="product_sub_sub_categories">{{ \App\CPU\translate('sub_sub_categories') }}</label>
                                        </div>
                                    </div>
                                    
                                    <br/>
                                    
                                    <!-- brands -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="brands" id="product_brands">
                                        <label class="form-check-label" for="product_brands">{{ \App\CPU\translate('brands') }}</label>
                                    </div>
                                    <!-- brands sub permission -->
                                    <div class="sub-permissions ms-4 mt-2" id="brands-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="add_brand" id="add_brand">
                                            <label class="form-check-label" for="add_brand">{{ \App\CPU\translate('add_brand') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="brand_list" id="brand_list">
                                            <label class="form-check-label" for="brand_list">{{ \App\CPU\translate('brand_list') }}</label>
                                        </div>
                                    </div>
                                    
                                    <br/>
                                    <!-- Attributes -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="attributes" id="product_attributes">
                                        <label class="form-check-label" for="product_attributes">{{ \App\CPU\translate('attributes') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- Inhouse Products -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="inhouse_products" id="product_inhouse">
                                        <label class="form-check-label" for="product_inhouse">{{ \App\CPU\translate('inhouse_products') }}</label>
                                    </div>
                                    
                                    <!-- inhouse sub permission -->
                                    <div class="sub-permissions ms-4 mt-2" id="inhouse-products-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="products" id="products">
                                            <label class="form-check-label" for="products">{{ \App\CPU\translate('products') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="bulk_import" id="bulk_import">
                                            <label class="form-check-label" for="bulk_import">{{ \App\CPU\translate('bulk_import') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="sale_price_change" id="sale_price_change">
                                            <label class="form-check-label" for="sale_price_change">{{ \App\CPU\translate('sale_price_change') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="attribute_price_change" id="attribute_price_change">
                                            <label class="form-check-label" for="attribute_price_change">{{ \App\CPU\translate('attribute_price_change') }}</label>
                                        </div>
                                    </div>
                                    
                                    
                                    
                                </div>
                                
                                
                                
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="promotion_management" id="promotion">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="promotion">
                                        {{ \App\CPU\translate('Promotion_Management') }}
                                    </label>
                                </div>
                                <!-- promotion_management Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="promotion-sub-permissions" style="display: none;">
                                    <!-- banners -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="banners" id="banners">
                                        <label class="form-check-label" for="banners">{{ \App\CPU\translate('banners') }}</label>
                                    </div>
                                    <br/>
                                    <!-- offers & Deals -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="offers_and_deals" id="offers_and_deals">
                                        <label class="form-check-label" for="offers_and_deals">{{ \App\CPU\translate('offers_and_deals') }}</label>
                                    </div>
                                    
                                    <!-- offers-and-deals-sub-permissions -->
                                    <div class="sub-permissions ms-4 mt-2" id="offers-and-deals-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="coupon" id="promotion_coupon">
                                            <label class="form-check-label" for="promotion_coupon">{{ \App\CPU\translate('coupon') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="flash_deals" id="promotion_flash_deals">
                                            <label class="form-check-label" for="promotion_flash_deals">{{ \App\CPU\translate('deal_of_the_day') }}</label>
                                        </div>
                                        <!--<div class="form-check">-->
                                        <!--    <input type="checkbox" class="sub-module-permission" name="modules[]" value="deal_of_the_day" id="promotion_deal_of_the_day">-->
                                        <!--    <label class="form-check-label" for="promotion_deal_of_the_day">{{ \App\CPU\translate('deal_of_the_day') }}</label>-->
                                        <!--</div>-->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="featured_deal" id="promotion_featured_deal">
                                            <label class="form-check-label" for="promotion_featured_deal">{{ \App\CPU\translate('featured_deal') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="happy_hours" id="promotion_happy_hours">
                                            <label class="form-check-label" for="promotion_happy_hours">{{ \App\CPU\translate('happy_hours') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="order_value_promo" id="promotion_order_value_promo">
                                            <label class="form-check-label" for="promotion_order_value_promo">{{ \App\CPU\translate('order_value_promo') }}</label>
                                        </div>
                                        
                                    </div>
                                    <br/>
                                    <!-- push notifications -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="push_notification" id="push_notification">
                                        <label class="form-check-label" for="push_notification">{{ \App\CPU\translate('push_notification') }}</label>
                                    </div>
                                    <br/>
                                    <!-- announcements -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="announcements" id="announcements">
                                        <label class="form-check-label" for="announcements">{{ \App\CPU\translate('announcements') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="payment_transaction_management" id="payment_transaction_management">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="payment_transaction_management">
                                        {{ \App\CPU\translate('Payment_Transactions') }}
                                    </label>
                                </div>
                                <!-- payment_transaction_management Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="payment-transaction-management-sub-permissions" style="display: none;">
                                    <!-- payments -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="payments" id="payments">
                                        <label class="form-check-label" for="payments">{{ \App\CPU\translate('payments') }}</label>
                                    </div>
                                    
                                    <!-- payments-sub-permissions -->
                                    <div class="sub-permissions ms-4 mt-2" id="payments-sub-permissions" style="display: none;">
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="acdb_payment" id="acdb_payment">
                                            <label class="form-check-label" for="acdb_payment">{{ \App\CPU\translate('ACDB_Payment') }}</label>
                                        </div>
                                    </div>
                                   
                                    
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="support_section" id="support_section">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="support_section">
                                        {{ \App\CPU\translate('Help_&_Support_Section') }}
                                    </label>
                                </div>
                                <!-- support_management Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="support-section-sub-permissions" style="display: none;">
                                    <!-- messages -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="messages" id="messages">
                                        <label class="form-check-label" for="messages">{{ \App\CPU\translate('messages') }}</label>
                                    </div>
                                    <br/>
                                    <!-- support ticket -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="support_ticket" id="support_ticket">
                                        <label class="form-check-label" for="support_ticket">{{ \App\CPU\translate('support_ticket') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="report" id="report_section">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="report_section">
                                        {{ \App\CPU\translate('Reports_&_Analytics') }}
                                    </label>
                                </div>
                                <!-- report_management Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="report-section-sub-permissions" style="display: none;">
                                    <!-- sales_and_transaction_report_section -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="sales_and_transaction_report" id="sales_and_transaction_report_section">
                                        <label class="form-check-label" for="sales_and_transaction_report_section">{{ \App\CPU\translate('sales_&_Transaction_Report') }}</label>
                                    </div>
                                    
                                    <!-- sales-and-transaction-reports-sub-permissions -->
                                    <div class="sub-permissions ms-4 mt-2" id="sales-and-transaction-reports-sub-permissions" style="display: none;">
                                        <!-- earning_report -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="earning_report" id="earning_report">
                                            <label class="form-check-label" for="earning_report">{{ \App\CPU\translate('earning_report') }}</label>
                                        </div>
                                        <!-- inhouse_sales_report -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="inhouse_sales_report" id="inhouse_sales_report">
                                            <label class="form-check-label" for="inhouse_sales_report">{{ \App\CPU\translate('inhouse_sales_report') }}</label>
                                        </div>
                                        
                                        <!-- transaction_report -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="transaction_report" id="transaction_report">
                                            <label class="form-check-label" for="transaction_report">{{ \App\CPU\translate('transaction_report') }}</label>
                                        </div>
                                    </div>
                                    <br/>
                                    <!-- product report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="product_report" id="product_report">
                                        <label class="form-check-label" for="product_report">{{ \App\CPU\translate('product_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- order report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="order_report" id="order_report">
                                        <label class="form-check-label" for="order_report">{{ \App\CPU\translate('order_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- picker report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="picker_report" id="picker_report">
                                        <label class="form-check-label" for="picker_report">{{ \App\CPU\translate('picker_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- delivery manager report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_manager_report" id="delivery_manager_report">
                                        <label class="form-check-label" for="delivery_manager_report">{{ \App\CPU\translate('delivery_manager_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- offers and deals report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="offers_and_deals_report" id="offers_and_deals_report">
                                        <label class="form-check-label" for="offers_and_deals_report">{{ \App\CPU\translate('offers_and_deals_report') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- media sales report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="media_sales_report" id="media_sales_report">
                                        <label class="form-check-label" for="media_sales_report">{{ \App\CPU\translate('media_sales_report') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- Abandoned cart report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="abondoned_cart_report" id="abondoned_cart_report">
                                        <label class="form-check-label" for="abondoned_cart_report">{{ \App\CPU\translate('abondoned_cart_report') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- profit margin report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="profit_margin_report" id="profit_margin_report">
                                        <label class="form-check-label" for="profit_margin_report">{{ \App\CPU\translate('profit_margin_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- non completed orders report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="non_completed_orders_report" id="non_completed_orders_report">
                                        <label class="form-check-label" for="non_completed_orders_report">{{ \App\CPU\translate('non_completed_orders') }}</label>
                                    </div>
                                        
                                        
                                </div>
                                
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="user_section" id="user_section">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="user_section">
                                        {{ \App\CPU\translate('User_Management') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="user-section-sub-permissions" style="display: none;">
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="customers" id="customers">
                                        <label class="form-check-label" for="customers">{{ \App\CPU\translate('customers') }}</label>
                                    </div>
                                    <div class="sub-permissions ms-4 mt-2" id="customers-sub-permissions" style="display: none;">
                                        <!-- customer_list -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_list" id="customer_list">
                                            <label class="form-check-label" for="customer_list">{{ \App\CPU\translate('customer_list') }}</label>
                                        </div>
                                        
                                        <!-- customer_reviews -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_reviews" id="customer_reviews">
                                            <label class="form-check-label" for="customer_reviews">{{ \App\CPU\translate('customer_reviews') }}</label>
                                        </div>
                                        
                                        
                                        <!-- customer_wallet -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_wallet" id="customer_wallet">
                                            <label class="form-check-label" for="customer_wallet">{{ \App\CPU\translate('customer_wallet') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_wallet" id="customer_wallet">
                                            <label class="form-check-label" for="customer_wallet">
                                                {{ \App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1 ? \App\CPU\translate('credit_limit') : \App\CPU\translate('customer_wallet') }}
                                            </label>
                                        </div>


                                        <!-- customer_loyality -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_loyality" id="customer_loyality">
                                            <label class="form-check-label" for="customer_loyality">{{ \App\CPU\translate('customer_loyality_points') }}</label>
                                        </div>
                                    </div>
                                    
                                    <br/>
                                    
                                    <!-- Delivery Man -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man" id="delivery_man">
                                        <label class="form-check-label" for="delivery_man">{{ \App\CPU\translate('delivery_man') }}</label>
                                    </div>
                                    <div class="sub-permissions ms-4 mt-2" id="delivery-man-sub-permissions"
                                        style="display: none;">
                                        <!-- add_delivery_man -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="add_delivery_man" id="add_delivery_man">
                                            <label class="form-check-label" for="add_delivery_man">{{ \App\CPU\translate('add_delivery_man') }}</label>
                                        </div>
                                        
                                        <!-- delivery_man_list -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_list" id="delivery_man_list">
                                            <label class="form-check-label" for="delivery_man_list">{{ \App\CPU\translate('delivery_man_list') }}</label>
                                        </div>
                                        
                                        
                                        <!-- delivery_man_chat -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_chat" id="delivery_man_chat">
                                            <label class="form-check-label" for="delivery_man_chat">{{ \App\CPU\translate('delivery_man_chat') }}</label>
                                        </div>
                                        
                                        <!-- delivery_man_withdraws -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_withdraws" id="delivery_man_withdraws">
                                            <label class="form-check-label" for="delivery_man_withdraws">{{ \App\CPU\translate('delivery_man_withdraws') }}</label>
                                        </div>
                                        
                                        <!-- delivery_man_emergency_contact -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_emergency_contact" id="delivery_man_emergency_contact"
                                                >
                                            <label class="form-check-label" for="delivery_man_emergency_contact">{{ \App\CPU\translate('emergency_contact') }}</label>
                                        </div>
                                    </div>
                                    
                                    <br/>
                                    <!-- Picker Man -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="picker_man" id="picker_man">
                                        <label class="form-check-label" for="picker_man">{{ \App\CPU\translate('picker_man') }}</label>
                                    </div>
                                    <div class="sub-permissions ms-4 mt-2" id="picker-man-sub-permissions"
                                        style="display: none;">
                                        <!-- add_picker_man -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="add_picker_man" id="add_picker_man">
                                            <label class="form-check-label" for="add_picker_man">{{ \App\CPU\translate('add_picker_man') }}</label>
                                        </div>
                                        
                                        <!-- picker_man_list -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="picker_man_list" id="picker_man_list">
                                            <label class="form-check-label" for="picker_man_list">{{ \App\CPU\translate('picker_man_list') }}</label>
                                        </div>
                                        
                                    </div>
                                    
                                    
                                    <!-- Employee setup -->
                                    <!--<div class="form-check">-->
                                    <!--    <input type="checkbox" class="sub-module-permission" name="modules[]" value="employee_setup" id="employee_setup">-->
                                    <!--    <label class="form-check-label" for="employee_setup">{{ \App\CPU\translate('employee_setup') }}</label>-->
                                    <!--</div>-->
                                    <!--<div class="sub-permissions ms-4 mt-2" id="employee-sub-permissions" style="display: none;">-->
                                        <!-- employee_role_setup -->
                                    <!--    <div class="form-check">-->
                                    <!--        <input type="checkbox" class="sub-module-permission" name="modules[]" value="employee_role_setup" id="employee_role_setup">-->
                                    <!--        <label class="form-check-label" for="employee_role_setup">{{ \App\CPU\translate('employee_role_setup') }}</label>-->
                                    <!--    </div>-->
                                        
                                        <!-- employees -->
                                    <!--    <div class="form-check">-->
                                    <!--        <input type="checkbox" class="sub-module-permission" name="modules[]" value="employees" id="employees">-->
                                    <!--        <label class="form-check-label" for="employees">{{ \App\CPU\translate('employees') }}</label>-->
                                    <!--    </div>-->
                                        
                                    <!--</div>-->
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="system_settings" id="system_settings">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="system_settings">
                                        {{ \App\CPU\translate('System_Settings') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="system-settings-sub-permissions" 
                                    style="display: none;">
                                    <!-- business_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="business_setup" id="business_setup">
                                        <label class="form-check-label" for="business_setup">{{ \App\CPU\translate('business_setup') }}</label>
                                    </div>
                                    <br/>
                                    <!-- area creation -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="area_creation_module" id="area_creation_module">
                                        <label class="form-check-label" for="area_creation_module">{{ \App\CPU\translate('area_creation_module') }}</label>
                                    </div>
                                    <br/>
                                    <!-- third_party -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="third_party" id="third_party">
                                        <label class="form-check-label" for="third_party">{{ \App\CPU\translate('third_party') }}</label>
                                    </div>
                                    <br/>
                                    <!-- pages_&_media_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="pages_and_media_setup" id="pages_and_media_setup">
                                        <label class="form-check-label" for="pages_and_media_setup">{{ \App\CPU\translate('pages_and_media_setup') }}</label>
                                    </div>
                                    
                                    <div class="sub-permissions ms-4 mt-2" id="pages-and-media-sub-permissions"
                                        style="display:none;">
                                        <!-- pages -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="pages" id="pages">
                                            <label class="form-check-label" for="pages">{{ \App\CPU\translate('pages') }}</label>
                                        </div>
                                        
                                        <!-- social media links -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="social_media_links" id="social_media_links">
                                            <label class="form-check-label" for="social_media_links">{{ \App\CPU\translate('social_media_links') }}</label>
                                        </div>
                                        
                                        <!-- gallery -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="gallery" id="gallery">
                                            <label class="form-check-label" for="gallery">{{ \App\CPU\translate('gallery') }}</label>
                                        </div>
                                    </div>
                                    <br/>
                                    <!-- system_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="system_setup" id="system_setup">
                                        <label class="form-check-label" for="system_setup">{{ \App\CPU\translate('system_setup') }}</label>
                                    </div>
                                    
                                    
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="excel_upload_management" id="excel_upload_management">
                                    <label class="title-color mb-0" 
                                           style="{{ Session::get('direction') === 'rtl' ? 'margin-right: 1.25rem;' : '' }};" 
                                           for="excel_upload">
                                        {{ \App\CPU\translate('Excel Upload Management') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="excel-upload-management-sub-permissions" 
                                    style="display: none;">
                                    <!-- business_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="area_creation_excel_upload" id="area_creation_excel_upload">
                                        <label class="form-check-label" for="area_creation_excel_upload">{{ \App\CPU\translate('area_creation_excel_upload') }}</label>
                                    </div>
                                    
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn--primary">{{\App\CPU\translate('Submit')}}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-3">
            <div class="px-3 py-4">
                <div class="row justify-content-between align-items-center flex-grow-1">
                    <div class="col-md-4 col-lg-6 mb-2 mb-sm-0">
                        <h5 class="d-flex align-items-center gap-2">
                            {{\App\CPU\translate($prompt_membership_flag == 1 ? 'Gramasathi Roles' : 'Employee Roles')}}
                            <span class="badge badge-soft-dark radius-50 fz-12 ml-1">{{ count($rl) }}</span>
                        </h5>
                    </div>
                    <div class="col-md-8 col-lg-6 d-flex flex-wrap flex-sm-nowrap justify-content-sm-end gap-3">
                        <!-- Search -->
                        <form action="{{url()->current()}}?search={{$search}}" method="GET">
                            <div class="input-group input-group-merge input-group-custom">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">
                                        <i class="tio-search"></i>
                                    </div>
                                </div>
                                <input id="datatableSearch_" type="search" name="search" class="form-control" placeholder="{{\App\CPU\translate('search_role')}}"
                                        value="{{$search}}">
                                <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                            </div>
                        </form>
                        <!-- End Search -->
                        <div class="">
                            <button type="button" class="btn btn-outline--primary text-nowrap" data-toggle="dropdown">
                                <i class="tio-download-to"></i>
                                {{\App\CPU\translate('export')}}
                                <i class="tio-chevron-down"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a class="dropdown-item" href="{{route('admin.custom-role.export')}}">{{\App\CPU\translate('excel')}}</a></li>
                                <div class="dropdown-divider"></div>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pb-3">
                <div class="table-responsive">
                    <table class="table table-hover table-borderless table-thead-bordered table-align-middle card-table" cellspacing="0"
                            style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                        <thead class="thead-light thead-50 text-capitalize table-nowrap">
                            <tr>
                                <th>{{\App\CPU\translate('SL')}}</th>
                                <th>{{\App\CPU\translate('role_name')}}</th>
                                <th>{{\App\CPU\translate('modules')}}</th>
                                <th>{{\App\CPU\translate('created_at')}}</th>
                                <th>{{\App\CPU\translate('status')}}</th>
                                <th class="text-center">{{\App\CPU\translate('action')}}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($rl as $k=>$r)
                            <tr>
                                <td>{{$k+1}}</td>
                                <td>{{$r['name']}}</td>
                                <td class="text-capitalize">
                                    @if($r['module_access']!=null)
                                        @foreach((array)json_decode($r['module_access']) as $m)
                                            @if($m == 'report')
                                                {{\App\CPU\translate('reports_and_analytics')}} <br>
                                            @elseif($m == 'user_section')
                                                {{\App\CPU\translate('user_management')}} <br>
                                            @elseif($m == 'support_section')
                                                {{\App\CPU\translate('Help_&_Support_Section')}} <br>
                                            @else
                                                {{\App\CPU\translate(str_replace('_',' ',$m))}} <br>
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                                <td>{{date('d-M-y',strtotime($r['created_at']))}}</td>
                                <td>
                                    <label class="switcher">
                                        <input type="checkbox" class="switcher_input employee-role-status"
                                                id="{{$r['id']}}" {{$r['status'] == 1?'checked':''}}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>
                                <td>
                                    <div class="d-flex gap-2 justify-content-center">
                                        <a href="{{route('admin.custom-role.update',[$r['id']])}}"
                                            class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{\App\CPU\translate('Edit') }}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        <a href="#"
                                            class="btn btn-outline-danger btn-sm delete"
                                            title="{{\App\CPU\translate('Delete') }}" id="{{$r['id']}}">
                                            <i class="tio-delete"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <!-- Page level plugins -->
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <!-- Page level custom scripts -->
    <script>
        $(document).ready(function () {
            $('#dataTable').DataTable();
        });

        $(document).on('click', '.delete', function () {
            var id = $(this).attr("id");
            Swal.fire({
                title: '{{ \App\CPU\translate('Are_you_sure_delete_this_role')}}?',
                text: "{{ \App\CPU\translate('You_will_not_be_able_to_revert_this')}}!",
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{ \App\CPU\translate('Yes')}}, {{ \App\CPU\translate('delete_it')}}!',
                cancelButtonText: "{{ \App\CPU\translate('cancel')}}",
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "{{route('admin.custom-role.delete')}}",
                        method: 'POST',
                        data: {id: id},
                        success: function () {
                            toastr.success('{{ \App\CPU\translate('Role_deleted_successfully')}}');
                            location.reload();
                        }
                    });
                }
            })
        });
    </script>
    <script>

        $('#submit-create-role').on('submit',function(e){

            var fields = $("input[name='modules[]']").serializeArray();
            if (fields.length === 0)
            {
                toastr.warning('{{ \App\CPU\translate('select_minimum_one_selection_box') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                return false;
            }else{
                $('#submit-create-role').submit();
            }
        });
    </script>
    <script>
        $(document).on('change', '.employee-role-status', function () {
            var id = $(this).attr("id");
            if ($(this).prop("checked") == true) {
                var status = 1;
            } else if ($(this).prop("checked") == false) {
                var status = 0;
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('admin.custom-role.employee-role-status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function (data) {
                    if(data.success == true) {
                        toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    }
                }
            });
        });
    </script>

    <script>
        // $("#select_all").on('change', function (){
        //     if($("#select_all").is(":checked") === true){
        //         console.log($("#select_all").is(":checked"));
        //         $(".module-permission").prop("checked", true);
        //     }else{
        //         $(".module-permission").removeAttr("checked");
        //     }
        // });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            function toggleSubPermissions(parentId, subPermissionsId) {
                let parentCheckbox = document.getElementById(parentId);
                let subPermissionsDiv = document.getElementById(subPermissionsId);
                
                parentCheckbox.addEventListener("change", function() {
                    if (this.checked) {
                        subPermissionsDiv.style.display = "block";
                        subPermissionsDiv.querySelectorAll("input[type='checkbox']").forEach(sub => {
                            sub.checked = true;
                            let subSubId = sub.getAttribute("id") + "-sub-permissions";
                            let subSubDiv = document.getElementById(subSubId);
                            if (subSubDiv) subSubDiv.style.display = "block";
                        });
                    } else {
                        subPermissionsDiv.style.display = "none";
                        subPermissionsDiv.querySelectorAll("input[type='checkbox']").forEach(sub => {
                            sub.checked = false;
                            let subSubId = sub.getAttribute("id") + "-sub-permissions";
                            let subSubDiv = document.getElementById(subSubId);
                            if (subSubDiv) subSubDiv.style.display = "none";
                        });
                    }
                });
            }
        
            // Select All Functionality
            function toggleAllPermissions(selectAllId) {
                let selectAllCheckbox = document.getElementById(selectAllId);
                
                selectAllCheckbox.addEventListener("change", function() {
                    let allCheckboxes = document.querySelectorAll("input[type='checkbox']");
                    allCheckboxes.forEach(checkbox => {
                        checkbox.checked = this.checked;
                        
                        // Show/hide sub-permission divs based on the main selection
                        let subPermissionsDiv = document.getElementById(checkbox.getAttribute("id") + "-sub-permissions");
                        if (subPermissionsDiv) {
                            subPermissionsDiv.style.display = this.checked ? "block" : "none";
                        }
                    });
                });
            }
        
            // Attach Select All
            toggleAllPermissions("select_all");
        
            // Attach toggle functionality to specific permissions
            toggleSubPermissions("order", "order-sub-permissions");
            toggleSubPermissions("order_refund_requests", "refund-sub-permissions");
            toggleSubPermissions("order_orders", "order-status-sub-permissions");
            toggleSubPermissions("product", "product-sub-permissions");
            toggleSubPermissions("product_category_setup", "category-sub-permissions");
            toggleSubPermissions("product_brands", "brands-sub-permissions");
            toggleSubPermissions("product_inhouse", "inhouse-products-sub-permissions");
            toggleSubPermissions("promotion", "promotion-sub-permissions");
            toggleSubPermissions("offers_and_deals", "offers-and-deals-sub-permissions");
            toggleSubPermissions("payment_transaction_management", "payment-transaction-management-sub-permissions");
            toggleSubPermissions("payments", "payments-sub-permissions");
            toggleSubPermissions("support_section", "support-section-sub-permissions");
            toggleSubPermissions("report_section", "report-section-sub-permissions");
            toggleSubPermissions("sales_and_transaction_report_section", "sales-and-transaction-reports-sub-permissions");
            toggleSubPermissions("user_section", "user-section-sub-permissions");
            toggleSubPermissions("customers", "customers-sub-permissions");
            toggleSubPermissions("delivery_man", "delivery-man-sub-permissions");
            toggleSubPermissions("picker_man", "picker-man-sub-permissions");
            toggleSubPermissions("system_settings", "system-settings-sub-permissions");
            toggleSubPermissions("pages_and_media_setup", "pages-and-media-sub-permissions");
            toggleSubPermissions("excel_upload_management", "excel-upload-management-sub-permissions");
        });

        // document.addEventListener("DOMContentLoaded", function() {
        //     function toggleSubPermissions(parentId, subPermissionsId) {
        //         let parentCheckbox = document.getElementById(parentId);
        //         let subPermissionsDiv = document.getElementById(subPermissionsId);
                
        //         parentCheckbox.addEventListener("change", function() {
        //             if (this.checked) {
        //                 subPermissionsDiv.style.display = "block";
        //             } else {
        //                 subPermissionsDiv.style.display = "none";
        //                 subPermissionsDiv.querySelectorAll("input[type='checkbox']").forEach(sub => {
        //                     sub.checked = false;
        //                     let subSubId = sub.getAttribute("id") + "-sub-permissions";
        //                     let subSubDiv = document.getElementById(subSubId);
        //                     if (subSubDiv) subSubDiv.style.display = "none";
        //                 });
        //             }
        //         });
        //     }
        
        //     toggleSubPermissions("order", "order-sub-permissions");
        //     toggleSubPermissions("order_refund_requests", "refund-sub-permissions");
        //     toggleSubPermissions("order_orders", "order-status-sub-permissions");
        //     //toggleSubPermissions("order_shipping", "shipping-sub-permissions");
            
        //     toggleSubPermissions("product", "product-sub-permissions");
        //     toggleSubPermissions("product_category_setup", "category-sub-permissions");
        //     toggleSubPermissions("product_brands", "brands-sub-permissions");
        //     toggleSubPermissions("product_inhouse", "inhouse-products-sub-permissions");
            
        //     toggleSubPermissions("promotion", "promotion-sub-permissions");
        //     toggleSubPermissions("offers_and_deals", "offers-and-deals-sub-permissions");
            
        //     toggleSubPermissions("payment_transaction_management", "payment-transaction-management-sub-permissions");
        //     toggleSubPermissions("payments", "payments-sub-permissions");
            
        //     toggleSubPermissions("support_section", "support-section-sub-permissions");
            
            
        //     toggleSubPermissions("report_section", "report-section-sub-permissions");
        //     toggleSubPermissions("sales_and_transaction_report_section", "sales-and-transaction-reports-sub-permissions");
            
            
        //     toggleSubPermissions("user_section", "user-section-sub-permissions");
        //     toggleSubPermissions("customers", "customers-sub-permissions");
        //     toggleSubPermissions("delivery_man", "delivery-man-sub-permissions");
        //     toggleSubPermissions("picker_man", "picker-man-sub-permissions");
        //     //toggleSubPermissions("employee_setup", "employee-sub-permissions");
            
            
        //     toggleSubPermissions("system_settings", "system-settings-sub-permissions");
        //     toggleSubPermissions("pages_and_media_setup", "pages-and-media-sub-permissions");
        // });
        // document.addEventListener("DOMContentLoaded", function () {
        //     let orderCheckbox = document.getElementById("order");
        //     let subPermissionsDiv = document.getElementById("order-sub-permissions");
        
        //     orderCheckbox.addEventListener("change", function () {
        //         if (this.checked) {
        //             subPermissionsDiv.style.display = "block";
        //         } else {
        //             subPermissionsDiv.style.display = "none";
        //             let subPermissions = subPermissionsDiv.querySelectorAll(".sub-module-permission");
        //             subPermissions.forEach(sub => sub.checked = false);
        //         }
        //     });
        // });
        </script>

@endpush
