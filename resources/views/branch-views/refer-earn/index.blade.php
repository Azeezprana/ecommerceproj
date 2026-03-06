@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('refer-Earn-Add'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    @php($scheduler_wise_banners = \App\CPU\Helpers::get_business_settings('scheduler_wise_banners'))
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-1 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/banner.png')}}" alt="">
                {{\App\CPU\translate('Referral & Earn')}}
            </h2>
        </div>
        <!-- End Page Title -->
        
        <div>
            <form action="{{route('branch.refer-earn.store')}}" method="post" onsubmit="return validation()" enctype="multipart/form-data">
                 @csrf
                <div class="card mb-2">
                    <div class="col-md-12"> 
                        <div class="card-header">
                            <label><strong>Reward for Referrer</strong></label>
                        </div>
                   
                        <div class="card-body">
                           <div class="row">    
                               <input type="hidden" name="user_type" value="referrer">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="title" class="title-color text-capitalizes">{{ \App\CPU\translate('title') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="title" name="title" onchange="generateCouponURL()" class="form-control" maxlength="90">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="referrer" class="title-color text-capitalize">{{\App\CPU\translate('referrer (Existing User)') }}<span class="text-danger">*</span></label>
                                        <select class="js-example-responsive form-control w-100" onchange="referrerSelection();generateCouponURL();" name="referrer" id="referrer">
                                            <option value="" disabled selected hidden>{{\App\CPU\translate('select_referrer_type')}}</option>
                                            <option value="discount_coupon">{{\App\CPU\translate('discount_coupon')}}</option>
                                            <option value="free_delivery_voucher">{{\App\CPU\translate('free_delivery_voucher')}}</option>
                                            <option value="wallet_credit">{{\App\CPU\translate('wallet_credit')}}</option>
                                            <!--<option value="free_product">{{\App\CPU\translate('free_product')}}</option>-->
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4" id="wallet_amount_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="wallet_credit_amount" class="title-color text-capitalize">{{ \App\CPU\translate('wallet_credit_amount') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="wallet_credit_amount" name="wallet_credit_amount" class="form-control" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')" >
                                    </div>
                                </div>
                                
                                <div class="col-md-4" id="free_product_group" style="display:none;">
                                    <div class="form-group">
                                        <label for="free_product" class="title-color text-capitalize">{{\App\CPU\translate('free_product') }}<span class="text-danger">*</span></label>
                                        <select class="js-example-responsive form-control w-100" name="free_product[]" id="free_product" multiple="multiple">
                                            <option value="all">{{ \App\CPU\translate('Select All') }}</option>
                                            @foreach ($products as $p)
                                              <option value="{{$p['id']}}">{{ $p['name'] }}</option>
                                            @endforeach 
                                        </select>
                                    </div>
                                </div>
                                 <div class="col-md-4" id="quantity_group" style="display:none;">
                                     <div class="form-group">
                                        <label for="quantity" class="title-color text-capitalize">{{ \App\CPU\translate('quantity') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="quantity" name="quantity" class="form-control" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>
                                
                            <!--</div>-->
                            <!--<div class="row">-->
                                <div class="col-md-4" id="discount_type_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="discount_type" class="title-color text-capitalize">{{\App\CPU\translate('discount_type') }}<span class="text-danger">*</span></label>
                                        <select class="js-example-responsive form-control w-100" onchange="discountSelection()" name="discount_type" id="discount_type">
                                            <option value="" disabled selected hidden>{{\App\CPU\translate('select_discount_type')}}</option>
                                            <option value="flat">{{\App\CPU\translate('flat')}}</option>
                                            <option value="percentage">{{\App\CPU\translate('percentage')}}</option>
                                        </select>
                                    </div>
                                </div>
                                 <div class="col-md-4" id="discount_value_group" style="display:none;">
                                     <div class="form-group">
                                        <label for="discount_value" class="title-color text-capitalize">{{ \App\CPU\translate('discount_value') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="discount_value" name="discount_value" class="form-control" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>
                                <div class="col-md-4" id="discount_percentage_group" style="display:none;">
                                     <div class="form-group">
                                        <label for="discount_percentage" class="title-color text-capitalize">{{ \App\CPU\translate('discount_percentage') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="discount_percentage" name="discount_percentage" class="form-control" maxlength="2" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>
                                <div class="col-md-4" id="order_limit_group" style="display:none;" hidden>
                                     <div class="form-group">
                                        <label for="order_limit" class="title-color text-capitalize">{{ \App\CPU\translate('promo_limit') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="order_limit" name="order_limit" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="form-control">
                                    </div>
                                </div>
                            <!--</div>-->
                            <!--<div class="row">-->
                                <div class="col-md-4" id="max_discount_per_order_group" style="display: none;" hidden>
                                     <div class="form-group">
                                        <label for="max_discount_per_order" class="title-color text-capitalize">{{ \App\CPU\translate('max_discount_per_order') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="max_discount_per_order" name="max_discount_per_order" class="form-control" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')"> 
                                    </div>
                                </div>
                                 <div class="col-md-4" id="max_discount_per_referrer_group" style="display: none;">
                                     <div class="form-group">
                                        <label for="max_discount_per_referrer" class="title-color text-capitalize">{{ \App\CPU\translate('max_discount_per_referrer') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="max_discount_per_referrer" name="max_discount_per_referrer" class="form-control"  maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>
                                 <div class="col-md-4">
                                     <div class="form-group">
                                        <label for="start_date" class="title-color text-capitalize">{{ \App\CPU\translate('start_date') }}<span class="text-danger">*</span></label>
                                        <input type="date" id="start_date" name="start_date" class="form-control">
                                    </div>
                                </div>
                            <!--</div>-->
                            <!--<div class="row">-->
                                <div class="col-md-4">
                                     <div class="form-group">
                                        <label for="end_date" class="title-color text-capitalize">{{ \App\CPU\translate('end_date') }}<span class="text-danger">*</span></label>
                                        <input type="date" id="end_date" name="end_date" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-4" id="min_order_amount_group">
                                     <div class="form-group">
                                        <label for="minimum_order_amount" class="title-color text-capitalize">{{ \App\CPU\translate('minimum_order_amount') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="minimum_order_amount" name="minimum_order_amount" class="form-control" onchange="validateMinOrderAmount()" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                     <div class="form-group">
                                        <label for="max_referrals_per_customer" class="title-color text-capitalize">{{ \App\CPU\translate('max_referrals_per_customer') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="max_referrals_per_customer" name="max_referrals_per_customer" class="form-control" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    </div>
                                </div>  
                                <div class="col-md-4" hidden>
                                     <div class="form-group"> 
                                        <input type="text" id="refer_earn_url" name="refer_earn_url" class="form-control">
                                    </div>
                                     <div class="form-group"> 
                                        <input type="text" id="refer_code" name="refer_code" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                 <div class="card">
                    <div class="col-md-12"> 
                        <div class="card-header">
                            <label><strong>Reward for Referee</strong></label>
                        </div>
                   
                        <div class="card-body">
                            <div class="row">
                                <input type="hidden" name="user_type" value="referee">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <input type="checkbox"  id="checkbox" name="checkbox" onchange="toggleRefereeFields()" style="transform: scale(1.4); margin-right: 5px;">
                                       <label for="enable_referee_reward" class="title-color text-capitalize"><strong>{{ \App\CPU\translate('enable_referee_reward') }}</strong></label>
                                    </div>
                                </div>
                            </div> 
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="referree" class="title-color text-capitalize">{{\App\CPU\translate('referree (New User)') }}<span class="text-danger">*</span></label>
                                        <select class="js-example-responsive form-control w-100" onchange="refferreeSelection()" name="referree" id="referree" disabled>
                                            <option value="" disabled selected hidden>{{\App\CPU\translate('select_referrer_type')}}</option>
                                            <option value="discount_coupon">{{\App\CPU\translate('discount_coupon')}}</option>
                                            <option value="free_delivery_voucher">{{\App\CPU\translate('free_delivery_voucher')}}</option>
                                            <option value="wallet_credit">{{\App\CPU\translate('wallet_credit')}}</option>
                                            <!--<option value="free_product">{{\App\CPU\translate('free_product')}}</option>-->
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4" id="referee_wallet_credit_amount_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="referee_wallet_credit_amount" class="title-color text-capitalize">{{ \App\CPU\translate('wallet_credit_amount') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="referee_wallet_credit_amount" name="referee_wallet_credit_amount" oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="7" class="form-control" disabled>
                                    </div>
                                </div>
                                <div class="col-md-4" id="referee_free_product_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="referee_free_product" class="title-color text-capitalize">{{\App\CPU\translate('free_product') }}<span class="text-danger">*</span></label>
                                        <select class="js-example-responsive form-control w-100 select2" name="referee_free_product[]" multiple="multiple"  id="referee_free_product" disabled>
                                            <option value="all">{{ \App\CPU\translate('Select All') }}</option>
                                                @foreach ($products as $p)
                                                    <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                                                @endforeach 
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4" id="referee_quantity_group" style="display:none;">
                                     <div class="form-group">
                                        <label for="referee_quantity" class="title-color text-capitalize">{{ \App\CPU\translate('referee_quantity') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="referee_quantity" name="referee_quantity" class="form-control" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')" disabled>
                                    </div>
                                </div>
                            <!--</div>-->
                            <!--<div class="row">-->
                                <div class="col-md-4" id="referee_order_limit_group" style="display:none;" hidden> 
                                     <div class="form-group">
                                        <label for="referee_order_limit" class="title-color text-capitalize">{{ \App\CPU\translate('promo_limit') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="referee_order_limit" name="referee_order_limit" maxlength="7" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="form-control" disabled>
                                    </div>
                                </div>
                                 <div class="col-md-4" id="referee_discount_type_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="referee_discount_type" class="title-color text-capitalize">{{\App\CPU\translate('discount_type') }}</label>
                                        <select class="js-example-responsive form-control w-100" onchange="discountSelection()" name="referee_discount_type" id="referee_discount_type" disabled>
                                            <option value="" disabled selected hidden>{{\App\CPU\translate('select_discount_type')}}</option>
                                            <option value="flat">{{\App\CPU\translate('flat')}}</option>
                                            <option value="percentage">{{\App\CPU\translate('percentage')}}</option>
                                        </select>
                                    </div>
                                </div>
                                 <div class="col-md-4" id="referee_discount_value_group" style="display: none;">
                                     <div class="form-group">
                                        <label for="referee_discount_value" class="title-color text-capitalize">{{ \App\CPU\translate('discount_value') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="referee_discount_value" name="referee_discount_value" class="form-control" maxlength="11" oninput="this.value = this.value.replace(/[^0-9]/g, '')" disabled>
                                    </div>
                                </div>
                                 <div class="col-md-4" id="referee_discount_percentage_group" style="display: none;">
                                     <div class="form-group">
                                        <label for="referee_discount_percentage" class="title-color text-capitalize">{{ \App\CPU\translate('discount_percentage') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="referee_discount_percentage" name="referee_discount_percentage" class="form-control" maxlength="2" oninput="this.value = this.value.replace(/[^0-9]/g, '')" disabled>
                                    </div>
                                </div>
                            <!--</div>-->
                            <!--<div class="row">-->
                                 <div class="col-md-4" id="referee_min_order_amount_group">
                                     <div class="form-group">
                                        <label for="referee_min_order_amount" class="title-color text-capitalize">{{ \App\CPU\translate('min_order_amount') }}<span class="text-danger">*</span></label>
                                        <input type="text" id="referee_min_order_amount" name="referee_min_order_amount" oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="7" class="form-control" disabled>
                                    </div>
                                </div> 
                                <!-- <div class="col-md-4">-->
                                <!--     <div class="form-group">-->
                                <!--        <label for="referee_start_date" class="title-color text-capitalize">{{ \App\CPU\translate('start_date') }}<span class="text-danger">*</span></label>-->
                                <!--        <input type="date" id="referee_start_date" name="referee_start_date" class="form-control" disabled>-->
                                <!--    </div>-->
                                <!--</div>-->
                                <!--<div class="col-md-4">-->
                                <!--     <div class="form-group">-->
                                <!--        <label for="referee_end_date" class="title-color text-capitalize">{{ \App\CPU\translate('end_date') }}<span class="text-danger">*</span></label>-->
                                <!--        <input type="date" id="referee_end_date" name="referee_end_date" class="form-control" disabled>-->
                                <!--    </div>-->
                                <!--</div>-->
                            </div>
                        </div>
                    </div>
                     <div class="col-12 d-flex justify-content-end flex-wrap gap-10 mb-2">
                         <button class="btn btn-secondary cancel px-4" type="reset">{{ \App\CPU\translate('reset')}}</button>
                         <!--<button id="add" type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('save')}}</button>-->
                          <button id="add" type="submit" class="btn btn--primary px-4">
                                <span class="btn-text">{{ \App\CPU\translate('save') }}</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            </button>
                    </div>
                </div>
            </form>
        </div>  
    </div>
@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>




<script>
    function validation()
    {
        debugger;
        let title = document.getElementById('title').value; 
        let referrer = document.getElementById('referrer').value; 
        let walletCreditAmount = document.getElementById('wallet_credit_amount').value; 
        let freeProduct = document.getElementById('free_product').value;
        let quantity = document.getElementById('quantity').value;
        // let orderLimit = document.getElementById('order_limit').value; 
        let discountType = document.getElementById('discount_type').value; 
        let discountValue = document.getElementById('discount_value').value; 
        let discountPercentage = document.getElementById('discount_percentage').value;
        // let maxDiscountPerOrder = document.getElementById('max_discount_per_order').value;
        let maxDiscountPerReferrer = document.getElementById('max_discount_per_referrer').value; 
        let startDate = document.getElementById('start_date').value; 
        let endDate = document.getElementById('end_date').value; 
        let minimumOrderAmount = document.getElementById('minimum_order_amount').value;
        let maxReferralsPerCustomer = document.getElementById('max_referrals_per_customer').value; 
        
        let referree = document.getElementById('referree').value; 
        let refereeWalletCreditAmount = document.getElementById('referee_wallet_credit_amount').value; 
        let refereeFreeProduct = document.getElementById('referee_free_product').value;
        let refereeQuantity = document.getElementById('referee_quantity').value; 
        // let refereeOrderLimit = document.getElementById('referee_order_limit').value; 
        let refereeDiscountType = document.getElementById('referee_discount_type').value; 
        let refereeDiscountValue = document.getElementById('referee_discount_value').value; 
        let refereeDiscountPercentage = document.getElementById('referee_discount_percentage').value;
        let refereeMinOrderAmount = document.getElementById('referee_min_order_amount').value;
        // let refereeStartDate = document.getElementById('referee_start_date').value; 
        // let refereeEndDate = document.getElementById('referee_end_date').value;  
        
        let checkboxEnabled = document.getElementById('checkbox').checked;

        if(!title){
            Swal.fire({
                icon: 'warning',
                title: 'Title',
                text: 'Please enter Title.',
            });
            return false; 
        }

        // if (!checkboxEnabled) {
            if(!referrer){
                Swal.fire({
                    icon: 'warning',
                    title: 'Referrer',
                    text: 'Please select Referrer Type.',
                });
                return false;
            }

            if(referrer=='discount_coupon')
            {
                if(!discountType){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Discount Type',
                        text: 'Please select Discount Type.',
                    });
                    return false; 
                } else if(discountType == 'flat'){
                    if(!discountValue){
                        Swal.fire({
                            icon: 'warning',
                            title: 'Discount Value',
                            text: 'Please enter Discount Value.',
                        });
                        return false; 
                    }
                } else if(discountType == 'percentage'){
                    if(!discountPercentage){
                        Swal.fire({
                            icon: 'warning',
                            title: 'Discount Percentage',
                            text: 'Please enter Discount Percentage.',
                        });
                        return false; 
                    }
                }

                // if(!orderLimit){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter Promo Limit.',
                //     });
                //     return false; 
                // } else if (orderLimit == 0) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter a valid Promo Limit greater than 0.',
                //     });
                //     return false;
                // } 
                //  if(!maxDiscountPerOrder) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Max Discount Per Order',
                //         text: 'Please enter Max Discount Per Order.',
                //     });
                //     return false; 
                // } 
                // else if(!maxDiscountPerReferrer) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Max Discount Per Referrer',
                //         text: 'Please enter Max Discount Per Referrer.',
                //     });
                //     return false; 
                // } 
                else if(!startDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Start Date',
                        text: 'Please select Start Date.',
                    });
                    return false; 
                } else if(!endDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'End Date',
                        text: 'Please select End Date.',
                    });
                    return false; 
                }  else if(!minimumOrderAmount){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Minimum Order Amount',
                        text: 'Please enter Minimum Order Amount.',
                    });
                    return false; 
                }  else if(!maxReferralsPerCustomer){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Max Referrals Per Customer',
                        text: 'Please enter Max Referrals Per Customer.',
                    });
                    return false; 
                } 
            }

            if(referrer=='wallet_credit')
            {
                if(!walletCreditAmount){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Wallet Credit Amount',
                        text: 'Please enter Wallet Credit Amount.',
                    });
                    return false; 
                } else if(!startDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Start Date',
                        text: 'Please select Start Date.',
                    });
                    return false; 
                } else if(!endDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'End Date',
                        text: 'Please select End Date.',
                    });
                    return false; 
                } 
                // else if(!minimumOrderAmount){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Minimum Order Amount',
                //         text: 'Please enter Minimum Order Amount.',
                //     });
                //     return false; 
                // }
                else if(!maxReferralsPerCustomer){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Max Referrals Per Customer',
                        text: 'Please enter Max Referrals Per Customer.',
                    });
                    return false; 
                } 
            }

            if(referrer=='free_product')
            {
                if(!freeProduct){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Free Product',
                        text: 'Please enter Free Product.',
                    });
                    return false; 
                }else if(!quantity){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Quantity',
                        text: 'Please enter Quantity.',
                    });
                    return false; 
                }
                // else if(!orderLimit){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter Promo Limit.',
                //     });
                //     return false; 
                // } else if (orderLimit == 0) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter a valid Promo Limit greater than 0.',
                //     });
                //     return false;
                // }
                else if(!startDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Start Date',
                        text: 'Please select Start Date.',
                    });
                    return false; 
                } else if(!endDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'End Date',
                        text: 'Please select End Date.',
                    });
                    return false; 
                }  else if(!minimumOrderAmount){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Minimum Order Amount',
                        text: 'Please enter Minimum Order Amount.',
                    });
                    return false; 
                }  else if(!maxReferralsPerCustomer){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Max Referrals Per Customer',
                        text: 'Please enter Max Referrals Per Customer.',
                    });
                    return false; 
                } 
            }

            if(referrer=='free_delivery_voucher')
            {
                // if(!orderLimit){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter Promo Limit.',
                //     });
                //     return false; 
                // } else if (orderLimit == 0) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter a valid Promo Limit greater than 0.',
                //     });
                //     return false;
                // } else
                if(!startDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Start Date',
                        text: 'Please select Start Date.',
                    });
                    return false; 
                } else if(!endDate){
                    Swal.fire({
                        icon: 'warning',
                        title: 'End Date',
                        text: 'Please select End Date.',
                    });
                    return false; 
                } 
                // else if(!minimumOrderAmount){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Minimum Order Amount',
                //         text: 'Please enter Minimum Order Amount.',
                //     });
                //     return false; 
                // } 
                else if(!maxReferralsPerCustomer){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Max Referrals Per Customer',
                        text: 'Please enter Max Referrals Per Customer.',
                    });
                    return false; 
                }   
            }
        // }

        if(checkboxEnabled) {
            if(!referree){
                Swal.fire({
                   icon: 'warning',
                   title: 'Referree',
                   text: 'Please select Referree Type.',
                });
                return false;
            }

            if(referree=='discount_coupon')
            {
                // if(!refereeOrderLimit){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Promo Limit',
                //         text: 'Please enter Referee Promo Limit.',
                //     });
                //     return false; 
                // } else if (refereeOrderLimit == 0) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter a valid Referee Promo Limit greater than 0.',
                //     });
                //     return false;
                // }
                // else
                if(!refereeDiscountType){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Referee Discount Type',
                        text: 'Please select Discount Type.',
                    });
                    return false; 
                } else if(refereeDiscountType == 'flat'){
                    if(!refereeDiscountValue){
                        Swal.fire({
                            icon: 'warning',
                            title: 'Referee Discount Value',
                            text: 'Please enter Referee Discount Value.',
                        });
                        return false; 
                    }
                } else if(refereeDiscountType == 'percentage'){
                    if(!refereeDiscountPercentage){
                        Swal.fire({
                            icon: 'warning',
                            title: 'Referee Discount Percentage',
                            text: 'Please enter Referee Discount Percentage.',
                        });
                        return false; 
                    }
                }  
                if(!refereeMinOrderAmount){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Referee Min Order Amount',
                        text: 'Please enter Referee Min Order Amount.',
                    });
                    return false; 
                } 
                // else if(!refereeStartDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Start Date',
                //         text: 'Please select Referee Start Date.',
                //     });
                //     return false; 
                // } else if(!refereeEndDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee End Date',
                //         text: 'Please select Referee End Date.',
                //     });
                //     return false; 
                // }  
            }

            if(referree=='wallet_credit')
            {
                if(!refereeWalletCreditAmount){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Referee Wallet Credit Amount',
                        text: 'Please enter Referee Wallet Credit Amount.',
                    });
                    return false; 
                }
                // else if(!refereeMinOrderAmount){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Min Order Amount',
                //         text: 'Please enter Referee Min Order Amount.',
                //     });
                //     return false; 
                // }
                // else if(!refereeStartDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Start Date',
                //         text: 'Please select Referee Start Date.',
                //     });
                //     return false; 
                // } else if(!refereeEndDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee End Date',
                //         text: 'Please select Referee End Date.',
                //     });
                //     return false; 
                // }
            }

            if(referree=='free_product')
            {
                if(!refereeFreeProduct){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Referee Free Product',
                        text: 'Please select Referee Free Product.',
                    });
                    return false; 
                } else if(!refereeQuantity){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Referee Quantity',
                        text: 'Please enter Referee Quantity.',
                    });
                    return false; 
                } 
                // else if(!refereeOrderLimit){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Promo Limit',
                //         text: 'Please enter Referee Promo Limit.',
                //     });
                //     return false; 
                // } else if (refereeOrderLimit == 0) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter a valid Referee Promo Limit greater than 0.',
                //     });
                //     return false;
                // } 
                else if(!refereeMinOrderAmount){
                    Swal.fire({
                        icon: 'warning',
                        title: 'Referee Min Order Amount',
                        text: 'Please enter Referee Min Order Amount.',
                    });
                    return false; 
                } 
                // else if(!refereeStartDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Start Date',
                //         text: 'Please select Referee Start Date.',
                //     });
                //     return false; 
                // } else if(!refereeEndDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee End Date',
                //         text: 'Please select Referee End Date.',
                //     });
                //     return false; 
                // }
            }

            if(referree=='free_delivery_voucher')
            {
                // if(!refereeOrderLimit){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Promo Limit',
                //         text: 'Please enter Referee Promo Limit.',
                //     });
                //     return false; 
                // } else if (refereeOrderLimit == 0) {
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Promo Limit',
                //         text: 'Please enter a valid Referee Promo Limit greater than 0.',
                //     });
                //     return false;
                // } else 
                // if(!refereeMinOrderAmount){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Min Order Amount',
                //         text: 'Please enter Referee Min Order Amount.',
                //     });
                //     return false; 
                // } 
                // else if(!refereeStartDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee Start Date',
                //         text: 'Please select Referee Start Date.',
                //     });
                //     return false; 
                // } else if(!refereeEndDate){
                //     Swal.fire({
                //         icon: 'warning',
                //         title: 'Referee End Date',
                //         text: 'Please select Referee End Date.',
                //     });
                //     return false; 
                // }
            }
        }

        return true;
    }
</script>

 

<script> 
    
    function referrerSelection() {
        debugger;
        const referrer = document.getElementById('referrer').value;
        const walletAmountGroup = document.getElementById('wallet_amount_group');
        const freeProductGroup = document.getElementById('free_product_group');
        const quantity = document.getElementById('quantity_group');
        const discountTypeGroup = document.getElementById('discount_type_group');
        const discountValueGroup = document.getElementById('discount_value_group');
        const discountPercentageGroup = document.getElementById('discount_percentage_group');
        // const maxDiscountPerOrderGroup = document.getElementById('max_discount_per_order_group');
        const maxDiscountPerReferrerGroup = document.getElementById('max_discount_per_referrer_group'); 
        // const orderLimitGroup = document.getElementById('order_limit_group');
        const minOrderAmountGroup = document.getElementById('min_order_amount_group');
        
        walletAmountGroup.style.display = 'none';
        freeProductGroup.style.display = 'none';
        discountTypeGroup.style.display = 'none';
        discountValueGroup.style.display = 'none';
        discountPercentageGroup.style.display = 'none';
        // maxDiscountPerOrderGroup.style.display = 'none';
        maxDiscountPerReferrerGroup.style.display = 'none'; 
        quantity.style.display = 'none'; 
        // orderLimitGroup.style.display = 'none';
 
        document.getElementById('wallet_credit_amount').value = '';
        document.getElementById('free_product').value = '';
        document.getElementById('discount_type').value = '';
        document.getElementById('discount_value').value = '';
        document.getElementById('discount_percentage').value = '';
        // document.getElementById('max_discount_per_order').value = '';
        document.getElementById('max_discount_per_referrer').value = ''; 
        document.getElementById('quantity_group').value = ''; 
        // document.getElementById('order_limit_group').value = ''; 
        
 
      if (referrer === 'discount_coupon') {
            discountTypeGroup.style.display = 'block';
            // maxDiscountPerOrderGroup.style.display = 'block';
            // orderLimitGroup.style.display = 'none';
            // maxDiscountPerReferrerGroup.style.display = 'block';
            minOrderAmountGroup.style.display = 'block';
        }  
        if (referrer === 'wallet_credit') {
            walletAmountGroup.style.display = 'block';
            minOrderAmountGroup.style.display = 'none';
            // If you want to hide order limit for wallet_credit
            // orderLimitGroup.style.display = 'none';
        } 
        if (referrer === 'free_delivery_voucher') { 
            minOrderAmountGroup.style.display = 'none'; 
        }
        
        if (referrer === 'free_product') {
            freeProductGroup.style.display = 'block';
            minOrderAmountGroup.style.display = 'block';
            quantity.style.display = 'block';
            // orderLimitGroup.style.display = 'block';
        }

         
    }
    
    
    
    function refferreeSelection() {
        const referree = document.getElementById('referree').value;
        const refereeWalletCreditAmountGroup = document.getElementById('referee_wallet_credit_amount_group');
        const refereeFreeProductGroup = document.getElementById('referee_free_product_group');
        const refereeQuantity = document.getElementById('referee_quantity_group');
        const refereeDiscountTypeGroup = document.getElementById('referee_discount_type_group');
        const refereeDiscountValueGroup = document.getElementById('referee_discount_value_group');
        const refereeDiscountPercentageGroup = document.getElementById('referee_discount_percentage_group'); 
        // const refereeOrderLimitGroup = document.getElementById('referee_order_limit_group');
        const referreeMinOrderAmountGroup = document.getElementById('referee_min_order_amount_group');
 
        refereeWalletCreditAmountGroup.style.display = 'none';
        refereeFreeProductGroup.style.display = 'none';
        refereeDiscountTypeGroup.style.display = 'none';
        refereeDiscountValueGroup.style.display = 'none';
        refereeDiscountPercentageGroup.style.display = 'none'; 
        refereeQuantity.style.display = 'none'; 
     
        
        document.getElementById('referee_wallet_credit_amount_group').value = '';
        document.getElementById('referee_free_product_group').value = '';
        document.getElementById('referee_discount_type').value = '';
        document.getElementById('referee_discount_value').value = '';
        document.getElementById('referee_discount_percentage').value = ''; 
        document.getElementById('quantity_group').value = '';
        document.getElementById('referee_quantity_group').value = '';

        if (referree === 'discount_coupon') { 
            refereeDiscountTypeGroup.style.display = 'block'; 
            referreeMinOrderAmountGroup.style.display = 'block';
            // refereeOrderLimitGroup.style.display = 'none';
            // refereeMaxDiscountPerOrderGroup.style.display = 'block';
        }   
        if (referree === 'wallet_credit') { 
            refereeWalletCreditAmountGroup.style.display = 'block';
            referreeMinOrderAmountGroup.style.display = 'none';
            // refereeMaxDiscountPerOrderGroup.style.display = 'block'; 
            // refereeOrderLimitGroup.style.display = 'none';
        }
         if (referree === 'free_delivery_voucher') { 
            referreeMinOrderAmountGroup.style.display = 'none'; 
        }
        // else{
        //     // refereeOrderLimitGroup.style.display = 'block'
        //     referreeMinOrderAmountGroup.style.display = 'block';
        // }
        if (referree === 'free_product') { 
            refereeFreeProductGroup.style.display = 'block'; 
            refereeQuantity.style.display = 'block';
            referreeMinOrderAmountGroup.style.display = 'block';
            // refereeMaxDiscountPerOrderGroup.style.display = 'block';
            // refereeOrderLimitGroup.style.display = 'block'
        } 
    }
     


</script>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date'); 
    
        const today = new Date();
        const maxStart = new Date(today);
        maxStart.setMonth(today.getMonth() + 1);
    
        const todayStr = today.toISOString().split('T')[0];
        const maxStartStr = maxStart.toISOString().split('T')[0];
    
     
        startDate.setAttribute('min', todayStr);
        startDate.setAttribute('max', maxStartStr);
    
        // When start date changes
        startDate.addEventListener('change', function () {
            const selectedStart = new Date(this.value);
    
            // End date minimum: 1 day after selected start date
            const minEnd = new Date(selectedStart);
            minEnd.setDate(minEnd.getDate() + 1);
    
            // End date maximum: 1 month after selected start date
            const maxEnd = new Date(selectedStart);
            maxEnd.setMonth(maxEnd.getMonth() + 1);
    
            const minEndStr = minEnd.toISOString().split('T')[0];
            const maxEndStr = maxEnd.toISOString().split('T')[0];
    
            endDate.setAttribute('min', minEndStr);
            endDate.setAttribute('max', maxEndStr);
            endDate.value = ''; // reset end date if already selected
        });
    });
</script>


<script>
    document.addEventListener('DOMContentLoaded', function () { 
        const refereeStartDate = document.getElementById('referee_start_date');
        const refereeEndDate = document.getElementById('referee_end_date');
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');

        function updateRefereeStartDateLimits() {
            if (startDate.value && endDate.value) {
                refereeStartDate.setAttribute('min', startDate.value);
                refereeStartDate.setAttribute('max', endDate.value);
                refereeStartDate.value = '';
                refereeEndDate.value = '';
                refereeEndDate.removeAttribute('min');
                refereeEndDate.removeAttribute('max');
            }
        }

        function updateRefereeEndDateLimits() {
            if (refereeStartDate.value && endDate.value) {
                refereeEndDate.setAttribute('min', refereeStartDate.value);
                refereeEndDate.setAttribute('max', endDate.value);
                refereeEndDate.value = '';
            }
        }

        startDate.addEventListener('change', updateRefereeStartDateLimits);
        endDate.addEventListener('change', updateRefereeStartDateLimits);
        refereeStartDate.addEventListener('change', updateRefereeEndDateLimits);
    });
</script>


<script>
    function discountSelection() {
        const discountType = document.getElementById('discount_type').value;
        const refereeDiscountType = document.getElementById('referee_discount_type').value;

        const discountValueGroup = document.getElementById('discount_value_group');
        const discountPercentageGroup = document.getElementById('discount_percentage_group');
        const refereeDiscountValueGroup = document.getElementById('referee_discount_value_group');
        const refereeDiscountPercentageGroup = document.getElementById('referee_discount_percentage_group');
        

        // Referrer side
        if (discountType === 'flat') {
            discountValueGroup.style.display = 'block';
            discountPercentageGroup.style.display = 'none';
        } else if (discountType === 'percentage') {
            discountValueGroup.style.display = 'none';
            discountPercentageGroup.style.display = 'block';
        } else {
            discountValueGroup.style.display = 'none';
            discountPercentageGroup.style.display = 'none';
        }

        // Referee side
        if (refereeDiscountType === 'flat') {
            refereeDiscountValueGroup.style.display = 'block';
            refereeDiscountPercentageGroup.style.display = 'none';
        } else if (refereeDiscountType === 'percentage') {
            refereeDiscountValueGroup.style.display = 'none';
            refereeDiscountPercentageGroup.style.display = 'block';
        } else {
            refereeDiscountValueGroup.style.display = 'none';
            refereeDiscountPercentageGroup.style.display = 'none';
        }
    }
</script>

<script>
    $(document).ready(function () {
        $('#free_product').select2({
            placeholder: "{{ \App\CPU\translate('select_type') }}",
            width: 'resolve'
        });

        $('#free_product').on('change', function () {
            const selected = $(this).val();

            if (selected && selected.includes('all')) {
                // Select all options except "all"
                const allOptions = $('#free_product option').not('[value="all"]').map(function () {
                    return $(this).val();
                }).get();

                $('#free_product').val(allOptions).trigger('change');
            }
        });
    });
</script>

<script>
    $(document).ready(function () {
        $('#referee_free_product').select2({
            placeholder: "{{ \App\CPU\translate('select_type') }}",
            width: 'resolve'
        });

        $('#referee_free_product').on('change', function () {
            const selected = $(this).val();

            if (selected && selected.includes('all')) {
                const allOptions = $('#referee_free_product option').not('[value="all"]').map(function () {
                    return $(this).val();
                }).get();

                $('#referee_free_product').val(allOptions).trigger('change');
            }
        });
    });
</script>


<script>
    function toggleRefereeFields() {
        debugger;
        const isChecked = document.getElementById('checkbox').checked;
         
        // Manually toggle each field
        document.getElementById('referree').disabled = !isChecked;
        document.getElementById('referee_wallet_credit_amount').disabled = !isChecked;
        document.getElementById('referee_free_product').disabled = !isChecked;
        document.getElementById('referee_quantity').disabled = !isChecked;
        // document.getElementById('referee_order_limit').disabled = !isChecked;
        document.getElementById('referee_discount_type').disabled = !isChecked;
        document.getElementById('referee_discount_value').disabled = !isChecked;
        document.getElementById('referee_discount_percentage').disabled = !isChecked;
        document.getElementById('referee_min_order_amount').disabled = !isChecked;
        // document.getElementById('referee_start_date').disabled = !isChecked;
        // document.getElementById('referee_end_date').disabled = !isChecked;
    }
</script>

<script>
    
    const APP_URL = "{{ rtrim(config('app.url'), '/') }}";

    function generateCouponURL() {
        const name = document.querySelector('input[name="title"]').value.trim();
        const refererr_name = document.getElementById('referrer').value.trim();

        if (name) {
            const slug = name.replace(/[^a-zA-Z0-9 ]/g, '') // remove special characters from name
                             .replace(/\s+/g, '-')
                             .toLowerCase();
            const ref = refererr_name.replace(/\s+/g, '-');

            const randomCode = Math.random().toString(36).slice(2, 10); // generates 6-8 alphanumeric characters

            document.getElementById('refer_earn_url').value = `${APP_URL}/refer-earn/${slug}/${ref}-${randomCode}`;
            document.getElementById('refer_code').value = randomCode;
        } else {
            alert('Please enter Name to generate URL');
        }
    }
   
</script> 


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function validateMinOrderAmount() {
        debugger;
        const discountType = document.getElementById('discount_type').value;
        const discountVal = parseFloat(document.getElementById('discount_value').value) || 0;
        const minOrderVal = parseFloat(document.getElementById('minimum_order_amount').value) || 0;
        // const maxDiscountPerOrder = parseFloat(document.getElementById('max_discount_per_order').value) || 0;
        // const maxDiscountPerReferrer = parseFloat(document.getElementById('max_discount_per_referrer').value) || 0;
 
        if (discountType === 'flat' && minOrderVal <= discountVal) {
            Swal.fire({
                icon: 'error',
                title: 'Minimum Order Amount',
                text: 'Minimum order amount must be greater than the discount value.',
            });

            // Optionally, clear the input and focus
            document.getElementById('minimum_order_amount').value = '';
            document.getElementById('minimum_order_amount').focus();
        }  
    }
</script>


<script>
    function validateMaxDiscountPerReferrerAmount() {
        debugger;
        const discountType = document.getElementById('discount_type').value;
        const discountVal = parseFloat(document.getElementById('discount_value').value) || 0;
        // const minOrderVal = parseFloat(document.getElementById('minimum_order_amount').value) || 0;
        // const maxDiscountPerOrder = parseFloat(document.getElementById('max_discount_per_order').value) || 0;
        const maxDiscountPerReferrer = parseFloat(document.getElementById('max_discount_per_referrer').value) || 0;
 
        if (discountType === 'flat' && discountVal >= maxDiscountPerReferrer) {
            Swal.fire({
                icon: 'error',
                title: 'Maximum Discount Per Reffer',
                text: 'Maximum Discount Per Reffer amount must be greater than the discount value.',
            });

            // Optionally, clear the input and focus
            document.getElementById('max_discount_per_referrer').value = '';
            document.getElementById('max_discount_per_referrer').focus();
        } 
        //  if (discountType === 'percentage' && minOrderVal <= maxDiscountPerReferrer) {
        //     Swal.fire({
        //         icon: 'error',
        //         title: 'Invalid Minimum Order Amount',
        //         text: 'For percentage discount, the minimum order amount must be greater than the max discount per Referer.',
        //     });

        //     // Clear and refocus
        //     document.getElementById('minimum_order_amount').value = '';
        //     document.getElementById('minimum_order_amount').focus();
        // }
    }
</script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const form = document.querySelector("form");
            const addBtn = document.getElementById("add");
            const btnText = addBtn.querySelector(".btn-text");
            const spinner = addBtn.querySelector(".spinner-border");
        
            form.addEventListener("submit", function() {
                addBtn.disabled = true; // Prevent multiple clicks
                btnText.textContent = "{{ \App\CPU\translate('saving...') }}";
                spinner.classList.remove("d-none"); // Show spinner
            });
        });
    
    </script>

@endpush
 
