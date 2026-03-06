@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Edit Role'))
@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/add-new-seller.png')}}" alt="">
                {{\App\CPU\translate('Role_Update')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Content Row -->
        <div class="card">
            <div class="card-body">
                <form id="submit-create-role" action="{{route('admin.custom-role.update',[$role['id']])}}" method="post"
                      style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                    @csrf
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group mb-4">
                                <label for="name" class="title-color">{{\App\CPU\translate('role_name')}}</label>
                                <input type="text" name="name" value="{{$role['name']}}" class="form-control" id="name"
                                       aria-describedby="emailHelp"
                                       placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('Store')}}">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-4 flex-wrap">
                        <label for="module" class="title-color mb-0">{{\App\CPU\translate('module_permission')}}
                            : </label>
                        <div class="form-group d-flex gap-2">
                            <input type="checkbox" id="select_all">
                            <label class="title-color mb-0"
                                   for="select_all">{{\App\CPU\translate('Select_All')}}</label>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group form-check">
                                <input type="checkbox" name="modules[]" value="dashboard"
                                       class="form-check-input module-permission"
                                       id="dashboard" {{in_array('dashboard',(array)json_decode($role['module_access']))?'checked':''}}>
                                <label class="form-check-label"
                                       style="{{Session::get('direction') === "rtl" ? 'margin-right: 1.25rem;' : ''}};"
                                       for="order">{{\App\CPU\translate('Dashboard')}}</label>
                            </div>
                        </div>
                        <!--<div class="col-lg-3 col-sm-6">-->
                        <!--    <div class="form-group form-check">-->
                        <!--        <input type="checkbox" class="form-check-input module-permission" name="modules[]"-->
                        <!--               {{in_array('pos_management',(array)json_decode($role['module_access']))?'checked':''}} value="pos_management"-->
                        <!--               id="pos_management">-->
                        <!--        <label class="title-color mb-0"-->
                        <!--               style="{{Session::get('direction') === "rtl" ? 'margin-right: 1.25rem;' : ''}};"-->
                        <!--               for="pos_management">{{\App\CPU\translate('pos_management')}}</label>-->
                        <!--    </div>-->
                        <!--</div>-->
                        
                        
                        @php
                            $userPermissions = json_decode($role['module_access'], true) ?? [];
                        @endphp
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="order_management" id="order"
                                        {{ in_array('order_management', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="order">
                                        {{ \App\CPU\translate('Order_Management') }}
                                    </label>
                                </div>
                        
                                <!-- Order Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="order-sub-permissions" 
                                    style="display: {{ in_array('order_management', $userPermissions ?? []) ? 'block' : 'none' }};">
                        
                                    <!-- Orders -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="orders" id="order_orders"
                                            {{ in_array('orders', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="order_orders">{{ \App\CPU\translate('Orders') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="order-status-sub-permissions"
                                        style="display: {{ in_array('orders', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="pending" id="order_pending" 
                                                   
                                                   {{ in_array('pending', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_pending">{{ \App\CPU\translate('Pending') }}</label>
                                        </div>
                                        
                                        @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0 == 1)
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="approved" id="order_approved" 
                                                   
                                                   {{ in_array('approved', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_approved">{{ \App\CPU\translate('Approved') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="rejected" id="order_rejected" 
                                                   
                                                   {{ in_array('rejected', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_rejected">{{ \App\CPU\translate('Rejected') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="partially_approved" id="order_partially_approved" 
                                                   
                                                   {{ in_array('rejected', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_partially_approved">{{ \App\CPU\translate('partially_approved') }}</label>
                                        </div>
                                        @endif
                                
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="confirmed" id="order_confirmed" 
                                                   
                                                   {{ in_array('confirmed', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_confirmed">{{ \App\CPU\translate('Confirmed') }}</label>
                                        </div>
                                
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="processing" id="order_processing" 
                                                   
                                                   {{ in_array('processing', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_processing">{{ \App\CPU\translate('Processing') }}</label>
                                        </div>
                                
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="picking" id="order_picking" 
                                                   
                                                   {{ in_array('picking', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_picking">{{ \App\CPU\translate('Picking') }}</label>
                                        </div>
                                
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="hold" id="order_hold" 
                                                   
                                                   {{ in_array('hold', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_hold">{{ \App\CPU\translate('Hold') }}</label>
                                        </div>
                                
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="picking_completed" id="order_picking_completed" 
                                                   
                                                   {{ in_array('picking_completed', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_picking_completed">{{ \App\CPU\translate('Picking_Completed') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="picking_completed" id="order_picking_completed" 
                                                   
                                                   {{ in_array('picking_completed', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_picking_completed">{{ \App\CPU\translate('Picking_Completed') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="out_for_delivery" id="order_out_for_delivery" 
                                                   
                                                   {{ in_array('out_for_delivery', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_out_for_delivery">{{ \App\CPU\translate('out_for_delivery') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="delivered" id="order_delivered" 
                                                   
                                                   {{ in_array('delivered', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_delivered">{{ \App\CPU\translate('delivered') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="returned" id="order_returned" 
                                                   
                                                   {{ in_array('returned', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_returned">{{ \App\CPU\translate('returned') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="failed_to_delivery" id="order_failed_to_delivery" 
                                                   
                                                   {{ in_array('failed_to_delivery', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_failed_to_delivery">{{ \App\CPU\translate('failed_to_delivery') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="cancelled" id="order_cancelled" 
                                                   
                                                   {{ in_array('cancelled', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_cancelled">{{ \App\CPU\translate('cancelled') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="payment_status" id="payment_status" 
                                                   
                                                   {{ in_array('payment_status', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="payment_status">{{ \App\CPU\translate('payment_Status') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="order_transfer" id="order_transfer" 
                                                   
                                                   {{ in_array('order_transfer', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="order_transfer">{{ \App\CPU\translate('order_transfer') }}</label>
                                        </div>
                                    </div>
                                    
                                    </br>
                                    
                                    <!-- Refund Requests -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="refund_requests" id="order_refund_requests"
                                            {{ in_array('refund_requests', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="order_refund_requests">{{ \App\CPU\translate('Refund_Requests') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="refund-sub-permissions"
                                        style="display: {{ in_array('refund_requests', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="refund_pending" id="refund_pending"
                                                {{ in_array('refund_pending', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="refund_pending">{{ \App\CPU\translate('Pending') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="refund_approved" id="refund_approved"
                                                {{ in_array('refund_approved', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="refund_approved">{{ \App\CPU\translate('Approved') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="refund_refunded" id="refund_refunded"
                                                {{ in_array('refund_refunded', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="refund_refunded">{{ \App\CPU\translate('Refunded') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="refund_rejected" id="refund_rejected"
                                                {{ in_array('refund_rejected', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="refund_rejected">{{ \App\CPU\translate('Rejected') }}</label>
                                        </div>
                                    </div>
                        
                                </div>
                            </div>
                        </div>


                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="product_management" id="product"
                                        {{ in_array('product_management', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="product">
                                        {{ \App\CPU\translate('Product_Management') }}
                                    </label>
                                </div>
                                <!-- Order Sub-Permissions -->
                                <div class="sub-permissions mt-2 ms-4" id="product-sub-permissions" 
                                    style="display: {{ in_array('product_management', $userPermissions ?? []) ? 'block' : 'none' }};">
                        
                                    <!-- categories -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="category_setup" id="product_category_setup"
                                            {{ in_array('category_setup', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="product_category_setup">{{ \App\CPU\translate('category_setup') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="category-sub-permissions"
                                        style="display: {{ in_array('category_setup', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="categories" id="product_categories"    
                                                   {{ in_array('categories', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="product_categories">{{ \App\CPU\translate('categories') }}</label>
                                        </div>
                                
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="sub_categories" id="product_sub_categories" 
                                                   {{ in_array('sub_categories', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="product_sub_categories">{{ \App\CPU\translate('sub_categories') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="sub_sub_categories" id="product_sub_sub_categories" 
                                                   {{ in_array('sub_sub_categories', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="product_sub_sub_categories">{{ \App\CPU\translate('sub_sub_categories') }}</label>
                                        </div>
                                        
                                    </div>
                                    
                                    </br>
                                    <!-- Brands -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="brands" id="product_brands"
                                            {{ in_array('brands', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="product_brands">{{ \App\CPU\translate('brands') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="brands-sub-permissions"
                                        style="display: {{ in_array('brands', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="add_brand" id="add_brand"
                                                {{ in_array('add_brand', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="add_brand">{{ \App\CPU\translate('add_brand') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="brand_list" id="brand_list"
                                                {{ in_array('brand_list', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="brand_list">{{ \App\CPU\translate('brand_list') }}</label>
                                        </div>
                                    </div>
                                    
                                    </br>
                                    <!-- Attributes -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="attributes" id="product_attributes"
                                            {{ in_array('attributes', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="product_attributes">{{ \App\CPU\translate('attributes') }}</label>
                                    </div>
                                    
                                    </br>
                                    <!-- Inhouse Products -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="inhouse_products" id="product_inhouse"
                                            {{ in_array('inhouse_products', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="product_inhouse">{{ \App\CPU\translate('inhouse_products') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="inhouse-products-sub-permissions"
                                        style="display: {{ in_array('inhouse_products', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="products" id="products"
                                                {{ in_array('products', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="products">{{ \App\CPU\translate('products') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="bulk_import" id="bulk_import"
                                                {{ in_array('bulk_import', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="bulk_import">{{ \App\CPU\translate('bulk_import') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="sale_price_change" id="sale_price_change"
                                                {{ in_array('sale_price_change', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="sale_price_change">{{ \App\CPU\translate('sale_price_change') }}</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="attribute_price_change" id="attribute_price_change"
                                                {{ in_array('attribute_price_change', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="attribute_price_change">{{ \App\CPU\translate('attribute_price_change') }}</label>
                                        </div>
                                    </div>
                        
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="promotion_management" id="promotion"
                                        {{ in_array('promotion_management', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="promotion">
                                        {{ \App\CPU\translate('Promotion_Management') }}
                                    </label>
                                </div>
                                
                                <div class="sub-permissions mt-2 ms-4" id="promotion-sub-permissions" 
                                    style="display: {{ in_array('promotion_management', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    
                                    <!-- banners -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="banners" id="banners"
                                            {{ in_array('banners', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="banners">{{ \App\CPU\translate('banners') }}</label>
                                    </div>
                                    </br>
                                    <!-- offers & Deals -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="offers_and_deals" id="offers_and_deals"
                                            {{ in_array('offers_and_deals', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="offers_and_deals">{{ \App\CPU\translate('offers_and_deals') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="offers-and-deals-sub-permissions"
                                        style="display: {{ in_array('offers_and_deals', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="coupon" id="promotion_coupon"    
                                                   {{ in_array('coupon', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="promotion_coupon">{{ \App\CPU\translate('coupon') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="flash_deals" id="promotion_flash_deals"    
                                                   {{ in_array('flash_deals', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="promotion_flash_deals">{{ \App\CPU\translate('deal_of_the_day') }}</label>
                                        </div>
                                        
                                        <!--<div class="form-check">-->
                                        <!--    <input type="checkbox" name="modules[]" value="deal_of_the_day" id="promotion_deal_of_the_day"    -->
                                        <!--           {{ in_array('deal_of_the_day', $userPermissions) ? 'checked' : '' }}>-->
                                        <!--    <label class="form-check-label" for="promotion_deal_of_the_day">{{ \App\CPU\translate('deal_of_the_day') }}</label>-->
                                        <!--</div>-->
                                        
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="featured_deal" id="promotion_featured_deal"    
                                                   {{ in_array('featured_deal', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="promotion_featured_deal">{{ \App\CPU\translate('featured_deal') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="happy_hours" id="promotion_happy_hours"
                                            {{ in_array('happy_hours', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="promotion_happy_hours">{{ \App\CPU\translate('happy_hours') }}</label>
                                        </div>
                                        
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="order_value_promo" id="promotion_order_value_promo"
                                            {{ in_array('order_value_promo', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="promotion_order_value_promo">{{ \App\CPU\translate('order_value_promo') }}</label>
                                        </div>
                                        
                                        
                                        
                                    </div>
                                    
                                    </br>
                                    <!-- push notifications -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="push_notification" id="push_notification"
                                            {{ in_array('push_notification', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="push_notification">{{ \App\CPU\translate('push_notification') }}</label>
                                    </div>
                                    </br>
                                    <!-- announcements -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="announcements" id="announcements"
                                            {{ in_array('announcements', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="announcements">{{ \App\CPU\translate('announcements') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="payment_transaction_management" id="payment_transaction_management"
                                        {{ in_array('payment_transaction_management', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="payment_transaction_management">
                                        {{ \App\CPU\translate('Payment_Transactions') }}
                                    </label>
                                </div>
                                
                                <div class="sub-permissions mt-2 ms-4" id="payment-transaction-management-sub-permissions" 
                                    style="display: {{ in_array('payment_transaction_management', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    
                                    <!-- payments -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="payments" id="payments"
                                            {{ in_array('payments', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="payments">{{ \App\CPU\translate('payments') }}</label>
                                    </div>
                        
                                    <div class="sub-permissions ms-4 mt-2" id="payments-sub-permissions"
                                        style="display: {{ in_array('payments', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="acdb_payment" id="acdb_payment"    
                                                   {{ in_array('acdb_payment', $userPermissions) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="acdb_payment">{{ \App\CPU\translate('ACDB_Payment') }}</label>
                                        </div>
                                        
                                    </div>
                                    
                                    
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="support_section" id="support_section"
                                        {{ in_array('support_section', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="support_section">
                                        {{ \App\CPU\translate('Help_&_Support_Section') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="support-section-sub-permissions" 
                                    style="display: {{ in_array('support_section', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    <!-- messages  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="messages" id="messages"
                                            {{ in_array('messages', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="messages">{{ \App\CPU\translate('messages') }}</label>
                                    </div>
                                    </br>
                                    <!-- support ticket -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="support_ticket" id="support_ticket"
                                            {{ in_array('support_ticket', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="support_ticket">{{ \App\CPU\translate('support_ticket') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="report" id="report_section"
                                        {{ in_array('report', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="report_section">
                                        {{ \App\CPU\translate('reports_and_analytics') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="report-section-sub-permissions" 
                                    style="display: {{ in_array('report', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    
                                    <!-- sales & transaction reports -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="sales_and_transaction_report" id="sales_and_transaction_report_section"
                                            {{ in_array('sales_and_transaction_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="sales_and_transaction_report_section">{{ \App\CPU\translate('sales_&_Transaction_Report') }}</label>
                                    </div>
                                    
                                    <div class="sub-permissions ms-4 mt-2" id="sales-and-transaction-reports-sub-permissions"
                                        style="display: {{ in_array('sales_and_transaction_report', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <!-- earning report  -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="earning_report" id="earning_report"
                                                {{ in_array('earning_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="earning_report">{{ \App\CPU\translate('earning_report') }}</label>
                                        </div>
                                        
                                        <!-- inhouse_sales_report  -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="inhouse_sales_report" id="inhouse_sales_report"
                                                {{ in_array('inhouse_sales_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="inhouse_sales_report">{{ \App\CPU\translate('inhouse_sales_report') }}</label>
                                        </div>
                                        
                                        <!-- transaction_report  -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="transaction_report" id="transaction_report"
                                                {{ in_array('transaction_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="transaction_report">{{ \App\CPU\translate('transaction_report') }}</label>
                                        </div>
                                    </div>
                                    </br>
                                    <!-- product report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="product_report" id="product_report"
                                            {{ in_array('product_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="product_report">{{ \App\CPU\translate('product_report') }}</label>
                                    </div>
                                    </br>
                                    <!-- order report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="order_report" id="order_report"
                                            {{ in_array('order_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="order_report">{{ \App\CPU\translate('order_report') }}</label>
                                    </div>
                                    </br>
                                    <!-- picker report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="picker_report" id="picker_report"
                                            {{ in_array('picker_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="picker_report">{{ \App\CPU\translate('picker_report') }}</label>
                                    </div>
                                    </br>
                                    <!-- delivery manager report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_manager_report" id="delivery_manager_report"
                                            {{ in_array('delivery_manager_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="delivery_manager_report">{{ \App\CPU\translate('delivery_manager_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- offers_and_deals_report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="offers_and_deals_report" id="offers_and_deals_report"
                                            {{ in_array('offers_and_deals_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="offers_and_deals_report">{{ \App\CPU\translate('offers_and_deals_report') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- media_sales_report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="media_sales_report" id="media_sales_report"
                                            {{ in_array('media_sales_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="media_sales_report">{{ \App\CPU\translate('media_sales_report') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- abondoned_cart_report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="abondoned_cart_report" id="abondoned_cart_report"
                                            {{ in_array('abondoned_cart_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="abondoned_cart_report">{{ \App\CPU\translate('abondoned_cart_report') }}</label>
                                    </div>
                                    
                                    <br/>
                                    <!-- profit_margin_report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="profit_margin_report" id="profit_margin_report"
                                            {{ in_array('profit_margin_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="profit_margin_report">{{ \App\CPU\translate('profit_margin_report') }}</label>
                                    </div>
                                    <br/>
                                    <!-- non_completed_orders_report  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="non_completed_orders_report" id="non_completed_orders_report"
                                            {{ in_array('non_completed_orders_report', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="non_completed_orders_report">{{ \App\CPU\translate('non_completed_orders') }}</label>
                                    </div>
                                    
                                    
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="user_section" id="user_section"
                                        {{ in_array('user_section', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="user_section">
                                        {{ \App\CPU\translate('user_management') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="user-section-sub-permissions" 
                                    style="display: {{ in_array('user_section', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    <!-- customers -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="customers" id="customers"
                                            {{ in_array('customers', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="customers">{{ \App\CPU\translate('customers') }}</label>
                                    </div>
                                    <div class="sub-permissions ms-4 mt-2" id="customers-sub-permissions"
                                        style="display: {{ in_array('customers', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <!-- customer_list -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_list" id="customer_list"
                                                {{ in_array('customer_list', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="customer_list">{{ \App\CPU\translate('customer_list') }}</label>
                                        </div>
                                        
                                        <!-- customer_reviews -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_reviews" id="customer_reviews"
                                                {{ in_array('customer_reviews', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="customer_reviews">{{ \App\CPU\translate('customer_reviews') }}</label>
                                        </div>
                                        
                                        
                                        <!-- customer_wallet -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_wallet" id="customer_wallet"
                                                {{ in_array('customer_wallet', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="customer_wallet">
                                                {{ \App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1 ? \App\CPU\translate('credit_limit') : \App\CPU\translate('customer_wallet') }}
                                            </label>
                                        </div>
                                        
                                        <!-- customer_loyality -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="customer_loyality" id="customer_loyality"
                                                {{ in_array('customer_loyality', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="customer_loyality">{{ \App\CPU\translate('customer_loyality_points') }}</label>
                                        </div>
                                    </div>
                                    
                                    
                                    </br>
                                    <!-- Delivery Man -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man" id="delivery_man"
                                            {{ in_array('delivery_man', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="delivery_man">{{ \App\CPU\translate('delivery_man') }}</label>
                                    </div>
                                    <div class="sub-permissions ms-4 mt-2" id="delivery-man-sub-permissions"
                                        style="display: {{ in_array('delivery_man', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <!-- add_delivery_man -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="add_delivery_man" id="add_delivery_man"
                                                {{ in_array('add_delivery_man', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="add_delivery_man">{{ \App\CPU\translate('add_delivery_man') }}</label>
                                        </div>
                                        
                                        <!-- delivery_man_list -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_list" id="delivery_man_list"
                                                {{ in_array('delivery_man_list', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="delivery_man_list">{{ \App\CPU\translate('delivery_man_list') }}</label>
                                        </div>
                                        
                                        
                                        <!-- delivery_man_chat -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_chat" id="delivery_man_chat"
                                                {{ in_array('delivery_man_chat', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="delivery_man_chat">{{ \App\CPU\translate('delivery_man_chat') }}</label>
                                        </div>
                                        
                                        <!-- delivery_man_withdraws -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_withdraws" id="delivery_man_withdraws"
                                                {{ in_array('delivery_man_withdraws', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="delivery_man_withdraws">{{ \App\CPU\translate('delivery_man_withdraws') }}</label>
                                        </div>
                                        
                                        <!-- delivery_man_emergency_contact -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="delivery_man_emergency_contact" id="delivery_man_emergency_contact"
                                                {{ in_array('delivery_man_emergency_contact', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="delivery_man_emergency_contact">{{ \App\CPU\translate('emergency_contact') }}</label>
                                        </div>
                                    </div>
                                    
                                    </br>
                                    <!-- Picker Man -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="picker_man" id="picker_man"
                                            {{ in_array('picker_man', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="picker_man">{{ \App\CPU\translate('picker_man') }}</label>
                                    </div>
                                    <div class="sub-permissions ms-4 mt-2" id="picker-man-sub-permissions"
                                        style="display: {{ in_array('picker_man', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <!-- add_picker_man -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="add_picker_man" id="add_picker_man"
                                                {{ in_array('add_picker_man', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="add_picker_man">{{ \App\CPU\translate('add_picker_man') }}</label>
                                        </div>
                                        
                                        <!-- picker_man_list -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="picker_man_list" id="picker_man_list"
                                                {{ in_array('picker_man_list', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="picker_man_list">{{ \App\CPU\translate('picker_man_list') }}</label>
                                        </div>
                                        
                                    </div>
                                    
                                    </br>
                                    <!-- Employee setup -->
                                    <!--<div class="form-check">-->
                                    <!--    <input type="checkbox" class="sub-module-permission" name="modules[]" value="employee_setup" id="employee_setup"-->
                                    <!--        {{ in_array('employee_setup', $userPermissions ?? []) ? 'checked' : '' }}>-->
                                    <!--    <label class="form-check-label" for="employee_setup">{{ \App\CPU\translate('employee_setup') }}</label>-->
                                    <!--</div>-->
                                    <!--<div class="sub-permissions ms-4 mt-2" id="employee-sub-permissions"-->
                                    <!--    style="display: {{ in_array('employee_setup', $userPermissions ?? []) ? 'block' : 'none' }};">-->
                                        <!-- employee_role_setup -->
                                    <!--    <div class="form-check">-->
                                    <!--        <input type="checkbox" class="sub-module-permission" name="modules[]" value="employee_role_setup" id="employee_role_setup"-->
                                    <!--            {{ in_array('employee_role_setup', $userPermissions ?? []) ? 'checked' : '' }}>-->
                                    <!--        <label class="form-check-label" for="employee_role_setup">{{ \App\CPU\translate('employee_role_setup') }}</label>-->
                                    <!--    </div>-->
                                        
                                        <!-- employees -->
                                    <!--    <div class="form-check">-->
                                    <!--        <input type="checkbox" class="sub-module-permission" name="modules[]" value="employees" id="employees"-->
                                    <!--            {{ in_array('employees', $userPermissions ?? []) ? 'checked' : '' }}>-->
                                    <!--        <label class="form-check-label" for="employees">{{ \App\CPU\translate('employees') }}</label>-->
                                    <!--    </div>-->
                                        
                                    <!--</div>-->
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group form-check">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="system_settings" id="system_settings"
                                        {{ in_array('system_settings', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="system_settings">
                                        {{ \App\CPU\translate('System_Settings') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="system-settings-sub-permissions" 
                                    style="display: {{ in_array('system_settings', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    <!-- business_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="business_setup" id="business_setup"
                                            {{ in_array('business_setup', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="business_setup">{{ \App\CPU\translate('business_setup') }}</label>
                                    </div>
                                    </br>
                                    <!-- area creation module -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="area_creation_module" id="area_creation_module"
                                            {{ in_array('area_creation_module', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="area_creation_module">{{ \App\CPU\translate('area_creation_module') }}</label>
                                    </div>
                                    </br>
                                    <!-- third_party -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="third_party" id="third_party"
                                            {{ in_array('third_party', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="third_party">{{ \App\CPU\translate('third_party') }}</label>
                                    </div>
                                    </br>
                                    <!-- pages_&_media_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="pages_and_media_setup" id="pages_and_media_setup"
                                            {{ in_array('pages_and_media_setup', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="pages_and_media_setup">{{ \App\CPU\translate('pages_and_media_setup') }}</label>
                                    </div>
                                    
                                    <div class="sub-permissions ms-4 mt-2" id="pages-and-media-sub-permissions"
                                        style="display: {{ in_array('pages_and_media_setup', $userPermissions ?? []) ? 'block' : 'none' }};">
                                        <!-- pages -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="pages" id="pages"
                                                {{ in_array('pages', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="pages">{{ \App\CPU\translate('pages') }}</label>
                                        </div>
                                        
                                        <!-- social media links -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="social_media_links" id="social_media_links"
                                                {{ in_array('social_media_links', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="social_media_links">{{ \App\CPU\translate('social_media_links') }}</label>
                                        </div>
                                        
                                        <!-- gallery -->
                                        <div class="form-check">
                                            <input type="checkbox" class="sub-module-permission" name="modules[]" value="gallery" id="gallery"
                                                {{ in_array('gallery', $userPermissions ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="gallery">{{ \App\CPU\translate('gallery') }}</label>
                                        </div>
                                    </div>
                                    </br>
                                    <!-- system_setup -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="system_setup" id="system_setup"
                                            {{ in_array('system_setup', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="system_setup">{{ \App\CPU\translate('system_setup') }}</label>
                                    </div>
                                    
                                    
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group">
                                <div class="d-flex gap-2">
                                    <input type="checkbox" class="module-permission" name="modules[]" value="excel_upload_management" id="excel_upload_management"
                                        {{ in_array('excel_upload_management', $userPermissions ?? []) ? 'checked' : '' }}>
                                    <label class="title-color mb-0" for="excel_upload_management">
                                        {{ \App\CPU\translate('Excel Upload Management') }}
                                    </label>
                                </div>
                                <div class="sub-permissions mt-2 ms-4" id="excel-upload-management-sub-permissions" 
                                    style="display: {{ in_array('excel_upload_management', $userPermissions ?? []) ? 'block' : 'none' }};">
                                    <!-- messages  -->
                                    <div class="form-check">
                                        <input type="checkbox" class="sub-module-permission" name="modules[]" value="area_creation_excel_upload" id="area_creation_excel_upload"
                                            {{ in_array('area_creation_excel_upload', $userPermissions ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="area_creation_excel_upload">{{ \App\CPU\translate('area_creation_excel_upload') }}</label>
                                    </div>
                                    </br>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3">
                        <button type="reset" class="btn btn-secondary">{{\App\CPU\translate('reset')}}</button>
                        <button type="submit" class="btn btn--primary">{{\App\CPU\translate('update')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>

        $('#submit-create-role').on('submit', function (e) {

            var fields = $("input[name='modules[]']").serializeArray();
            if (fields.length === 0) {
                toastr.warning('{{ \App\CPU\translate('select_minimum_one_selection_box') }}', {
                    CloseButton: true,
                    ProgressBar: true
                });
                return false;
            } else {
                $('#submit-create-role').submit();
            }
        });
    </script>

    <script>
        // $("#select_all").on('change', function () {
        //     if ($("#select_all").is(":checked") === true) {
        //         console.log($("#select_all").is(":checked"));
        //         $(".module-permission").prop("checked", true);
        //     } else {
        //         $(".module-permission").removeAttr("checked");
        //     }
        // });
    </script>
    <script>
        // document.addEventListener("DOMContentLoaded", function () {
        //     let orderCheckbox = document.getElementById("order");
        //     let subPermissionsDiv = document.getElementById("order-sub-permissions");
        
        //     function toggleSubPermissions() {
        //         if (orderCheckbox.checked) {
        //             subPermissionsDiv.style.display = "block";
        //         } else {
        //             subPermissionsDiv.style.display = "none";
        //             let subPermissions = subPermissionsDiv.querySelectorAll(".sub-module-permission");
        //             subPermissions.forEach(sub => sub.checked = false);
        //         }
        //     }
        
        //     // Initial check in edit mode
        //     toggleSubPermissions();
        
        //     // Toggle on change
        //     orderCheckbox.addEventListener("change", toggleSubPermissions);
        // });
        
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
        
            // Select All Functionality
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


        </script>
@endpush
