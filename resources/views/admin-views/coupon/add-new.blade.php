@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Coupon Add'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/coupon_setup.png')}}" alt="">
                {{\App\CPU\translate('coupon_setup')}}
            </h2>
        </div>
        <!-- End Page Title -->
        
        <!-- Inlile Menu -->
        @include('admin-views.coupon.coupon-settings-inline-menu')
        <!-- End Inlile Menu -->
        @if(session()->get('admin_branch_id') != 'all')
        <!-- Content Row -->
        <div class="row">
            <div class="col-sm-12 col-lg-12 mb-3 mb-lg-2">
                <div class="card">
                    <div class="card-body">
                        <form id="couponForm" action="{{route('admin.coupon.store-coupon')}}" method="post">
                            @csrf

                            <div class="row">
                                <div class="col-md-6 col-lg-4 form-group">
                                    <label for="coupon_type" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('coupon_type')}}<span class="text-danger">*</span></label>
                                    <select class="form-control" id="coupon_type" name="coupon_type">
                                        <option disabled selected>{{\App\CPU\translate('Select_coupon_type')}}</option>
                                        <option value="discount_on_purchase">{{\App\CPU\translate('Discount_on_Purchase')}}</option>
                                        <option value="free_delivery">{{\App\CPU\translate('Free_Delivery')}}</option>
                                        <option value="first_order">{{\App\CPU\translate('First_Order')}}</option>
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-4 form-group">
                                    <label for="title" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('coupon_title')}}<span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" value="{{ old('title') }}" id="title"
                                           placeholder="{{\App\CPU\translate('Title')}}">
                                </div>
                                <div class="col-md-6 col-lg-4 form-group">
                                    <div class="d-flex justify-content-between">
                                        <label for="code" class="title-color font-weight-medium text-capitalize">{{\App\CPU\translate('coupon_code')}}<span class="text-danger">*</span></label>
                                        <a href="javascript:void(0)" class="float-right c1 fz-12" onclick="generateCode()">{{\App\CPU\translate('generate_code')}}</a>
                                    </div>
                                    <input type="text" name="code"
                                           class="form-control" id="code"
                                           placeholder="{{\App\CPU\translate('Ex')}}: EID100" required>
                                </div>
                                
                                @if($prompt_membership_flag == 0)
                                <div class="col-md-6 col-lg-4 form-group first_order">
                                    <label for="coupon_bearer" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('coupon_bearer')}}<span class="text-danger">*</span></label>
                                    <select class="form-control" name="coupon_bearer" id="coupon_bearer" >
                                        <option disabled selected>{{\App\CPU\translate('Select_coupon_bearer')}}</option>
                                        <option value="seller">{{\App\CPU\translate('seller')}}</option>
                                        <option value="inhouse">{{\App\CPU\translate('admin')}}</option>
                                    </select>
                                </div>
                                @endif
                                
                                @if($prompt_membership_flag == 0)
                                <div class="col-md-6 col-lg-4 form-group coupon_by first_order">
                                    <label for="seller_wise_coupon" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('seller')}}<span class="text-danger">*</span></label>
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control" name="seller_id" id="seller_wise_coupon">
                                        <option disabled selected>{{\App\CPU\translate('select_seller')}}</option>
                                    </select>
                                </div>
                                @endif
                                
                                @if(App\CPU\Helpers::get_business_settings('country_code') != 'IN')
                                <div class="col-md-6 col-lg-4 form-group">
                                    <label for="corporate_id" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('customer_type')}}</label>
                                    <select class="form-control" id="corporate_id" name="corporate_id" onchange="toggleCustomerField()" required>
                                        <option disabled selected>{{\App\CPU\translate('Select_customer_type')}}</option>
                                        @foreach($corporate_coupons as $corporate)
                                            <option value="{{$corporate->id}}">{{$corporate->corporate_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif
                                <div id="customer_section" class="col-md-6 col-lg-4 form-group coupon_type first_order">
                                    <label for="customer_id" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('customer')}}<span class="text-danger">*</span></label>
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control" name="customer_id" id="customer_id">
                                        <option value="" disabled selected>{{\App\CPU\translate('Select_customer')}}</option>
                                        @if($prompt_membership_flag == 0)                                            
                                        <option value="0">{{\App\CPU\translate('all_customer')}}</option>
                                        @endif
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->f_name. ' '. $customer->l_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                
                                @if($prompt_membership_flag == 1)
                                <div id="membership_customer_section" class="col-md-6 col-lg-4 form-group coupon_type first_order">
                                    <label for="membership_customer_id" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('membership_customers')}}</label>
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control" name="membership_customer_id" id="membership_customer_id">
                                        <option value="" disabled selected>{{\App\CPU\translate('Select_customer')}}</option>
                                        <!--<option value="0">{{\App\CPU\translate('all_customer')}}</option>-->
                                        @foreach($membership_customers as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->f_name. ' '. $customer->l_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif
                                
                                <div class="col-md-6 col-lg-4 form-group first_order">
                                    <label
                                        for="coupon_limit" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('limit')}} {{\App\CPU\translate('for')}} {{\App\CPU\translate('same')}} {{\App\CPU\translate('user')}}<span class="text-danger">*</span></label>
                                    <input type="number" name="limit" value="{{ old('limit') }}" min="0" id="coupon_limit" class="form-control"
                                           placeholder="{{\App\CPU\translate('EX')}}: 10">
                                </div>
                                <div class="col-md-6 col-lg-4 form-group free_delivery">
                                    <label for="discount_type" class="title-color font-weight-medium d-flex">
                                        {{ \App\CPU\translate('discount_type') }}<span class="text-danger">*</span>
                                    </label>
                                    <select id="discount_type" class="form-control w-100" name="discount_type" onchange="handleDiscountTypeChange()">
                                        <option value="amount">{{ \App\CPU\translate('Amount') }}</option>
                                        <option value="percentage">{{ \App\CPU\translate('Percentage (%)') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-4 form-group free_delivery">
                                    <label for="discount" id="discount_label" class="title-color font-weight-medium d-flex">
                                        {{ \App\CPU\translate('Discount Amount') }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" name="discount" id="discount" class="form-control"
                                        placeholder="Ex: 500" oninput="validateDiscountInput(this)" onblur="formatDiscountValue(this)">
                                </div>
                                <div class="col-md-6 col-lg-4 form-group">
                                    <label for="min_purchase" class="title-color font-weight-medium d-flex">
                                        {{ \App\CPU\translate('minimum_purchase') }}<span class="text-danger">*</span>
                                    </label>
                                    <input type="number" name="min_purchase" id="min_purchase" class="form-control"
                                        placeholder="Ex: 100" oninput="validateDecimalInput(this, 6, 2)" onblur="formatDecimalValue(this)">
                                </div>
                                <div class="col-md-6 col-lg-4 form-group free_delivery" id="max-discount">
                                    <label for="max_discount" class="title-color font-weight-medium d-flex">
                                        {{ \App\CPU\translate('maximum_discount') }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" name="max_discount" id="max_discount" class="form-control"
                                        placeholder="Ex: 5000" oninput="validateDecimalInput(this, 6, 2)" onblur="formatDecimalValue(this)">
                                </div>
                                <div class="col-md-6 col-lg-4 form-group">
                                    <label for="start_date" class="title-color font-weight-medium d-flex">
                                        {{ \App\CPU\translate('start_date') }}<span class="text-danger">*</span>
                                    </label>
                                    <input id="start_date" type="date" name="start_date" class="form-control">
                                </div>
                                <div class="col-md-6 col-lg-4 form-group">
                                    <label for="expire_date" class="title-color font-weight-medium d-flex">
                                        {{ \App\CPU\translate('expire_date') }}<span class="text-danger">*</span>
                                    </label>
                                    <input id="expire_date" type="date" name="expire_date" class="form-control">
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-end flex-wrap gap-10">
                                <button type="reset" class="btn btn-secondary px-4">{{\App\CPU\translate('reset')}}</button>
                                <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Submit')}}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
        <div class="row mt-20">
            <div class="col-md-12">
                <div class="card">
                    <div class="px-3 py-4">
                        <div class="row justify-content-between align-items-center flex-grow-1">
                            <div class="col-sm-4 col-md-6 col-lg-8 mb-2 mb-sm-0">
                                <h5 class="mb-0 text-capitalize d-flex gap-2">
                                    {{\App\CPU\translate('coupon_list')}}
                                    <span class="badge badge-soft-dark radius-50 fz-12 ml-1">{{ $cou->total() }}</span>
                                </h5>
                            </div>
                            <div class="col-sm-8 col-md-6 col-lg-4">
                                <!-- Search -->
                                <form action="{{ url()->current() }}" method="GET">
                                    <div class="input-group input-group-merge input-group-custom">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text">
                                                <i class="tio-search"></i>
                                            </div>
                                        </div>
                                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                                               placeholder="{{\App\CPU\translate('Search by Title or Code or Discount Type')}}"
                                               value="{{ $search }}" aria-label="Search orders" required>
                                        <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                                    </div>
                                </form>
                                <!-- End Search -->
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="datatable"
                                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table {{ Session::get('direction') === 'rtl' ? 'text-right' : 'text-left' }}">
                            <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th>{{\App\CPU\translate('SL')}}</th>
                                <th>{{\App\CPU\translate('Branch')}}</th>
                                <th>{{\App\CPU\translate('coupon')}}</th>
                                <th>{{\App\CPU\translate('coupon_type')}}</th>
                                <th>{{\App\CPU\translate('customer_type')}}</th>
                                <th>{{\App\CPU\translate('Duration')}}</th>
                                <th>{{\App\CPU\translate('user_limit')}}</th>
                                <th>{{\App\CPU\translate('discount_bearer')}}</th>
                                <th>{{\App\CPU\translate('Status')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Action')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($cou as $k=>$c)
                                <tr>
                                    <td >{{$cou->firstItem() + $k}}</td>
                                    <td class="text-center">
                                        @if(isset($c['branch']) && $c['branch']->name)
                                            <span class="badge bg-success text-white">
                                                {{ str_replace('_', ' ', $c['branch']->name) }}
                                            </span>
                                        @else
                                            <span class="badge bg-danger text-white">No Branch</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{substr($c['title'],0,20)}}</div>
                                        <strong>{{\App\CPU\translate('code')}}: {{$c['code']}}</strong>
                                    </td>
                                    <td class="text-capitalize">{{\App\CPU\translate(str_replace('_',' ',$c['coupon_type']))}}</td>
                                    <td class="text-capitalize">{{\App\CPU\translate(str_replace('_',' ',$c['corporate_type']))}}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span>{{date('d M, y',strtotime($c['start_date']))}} - </span>
                                            <span>{{date('d M, y',strtotime($c['expire_date']))}}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span>{{\App\CPU\translate('Limit')}}: <strong>{{ $c['limit'] }},</strong></span>
                                        <span class="ml-1">{{\App\CPU\translate('Used')}}: <strong>{{ $c['order_count'] }}</strong></span>
                                    </td>
                                    <td>{{ $c['coupon_bearer'] == 'inhouse' ? 'admin':$c['coupon_bearer'] }}</td>
                                    <td>
                                        <label class="switcher">
                                            <input type="checkbox" class="switcher_input"
                                                    onclick="location.href='{{route('admin.coupon.status',[$c['id'],$c->status?0:1])}}'"
                                                    class="toggle-switch-input" {{$c->status?'checked':''}}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-10 justify-content-center">
                                            <button class="btn btn-outline--primary square-btn btn-sm mr-1" onclick="get_details(this)" data-id="{{ $c['id'] }}" data-toggle="modal" data-target="#exampleModalCenter">
                                                <img src="{{asset('/public/assets/back-end/img/eye.svg')}}" class="svg" alt="">
                                            </button>
                                            @php
                                                $isActive = strtotime($c['start_date']) > strtotime(now());
                                            @endphp
                                    
                                            <a class="btn btn-outline--primary btn-sm edit {{ $isActive ? '' : 'disabled' }}"
                                                href="{{ $isActive ? route('admin.coupon.update', [$c['id']]) : 'javascript:void(0)' }}"
                                                title="{{ \App\CPU\translate('Edit') }}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            @if($remove_flag == 0)
                                            <a class="btn btn-outline-danger btn-sm delete {{ $isActive ? '' : 'disabled' }}"
                                                href="{{ $isActive ? 'javascript:' : 'javascript:void(0)' }}"
                                                @if($isActive)
                                                    onclick="form_alert('coupon-{{ $c['id'] }}','Want to delete this coupon ?')"
                                                @endif
                                                title="{{ \App\CPU\translate('delete') }}">
                                                <i class="tio-delete"></i>
                                            </a>
                                            @endif
                                            <form action="{{ route('admin.coupon.delete', [$c['id']]) }}"
                                                method="post" id="coupon-{{ $c['id'] }}">
                                                @csrf
                                                @method('delete')
                                            </form>
                                        </div>

                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="modal fade" id="quick-view" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered coupon-details" role="document">
                                <div class="modal-content" id="quick-view-modal">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {{$cou->links()}}
                        </div>
                    </div>

                    @if(count($cou)==0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg"
                                 alt="Image Description">
                            <p class="mb-0">{{\App\CPU\translate('No data to show')}}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
<script>

    $(document).ready(function() {
            generateCode();

            $('#discount_percent').hide();
            let discount_type = $('#discount_type').val();
            if (discount_type == 'amount') {
                $('#max-discount').hide()
            } else if (discount_type == 'percentage') {
                $('#max-discount').show()
            }

            $('#start_date').attr('min',(new Date()).toISOString().split('T')[0]);
            $('#expire_date').attr('min',(new Date()).toISOString().split('T')[0]);
        });

        $("#start_date").on("change", function () {
            $('#expire_date').attr('min',$(this).val());
        });

        $("#expire_date").on("change", function () {
            $('#start_date').attr('max',$(this).val());
        });

        function get_details(t){
            let id = $(t).data('id')

            $.ajax({
                type: 'GET',
                url: '{{route('admin.coupon.quick-view-details')}}',
                data: {
                    id: id
                },
                beforeSend: function () {
                    $('#loading').show();
                },
                success: function (data) {
                    $('#loading').hide();
                    $('#quick-view').modal('show');
                    $('#quick-view-modal').empty().html(data.view);
                }
            });
        }

        function checkDiscountType(val) {
            if (val === 'amount') {
                $('#max-discount').hide();
                $('#discount_label').text("{{\App\CPU\translate('Discount Amount')}}"); // Full label text for Amount
            } else if (val === 'percentage') {
                $('#max-discount').show();
                $('#discount_label').text("{{\App\CPU\translate('Discount %')}}"); // Full label text for Percentage
            }
        }

        function  generateCode(){
            let code = Math.random().toString(36).substring(2,12);
            $('#code').val(code)
        }


</script>

    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    <script>
        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>

    <!-- Page level plugins -->
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.js"></script>

    <!-- Page level custom scripts -->
    <script src="{{asset('public/assets/back-end')}}/js/demo/datatables-demo.js"></script>

<script>
    $('#discount_type').on('change', function (){
        let type = $('#discount_type').val();
        if(type === 'amount'){
            $('#discount').attr({
                'placeholder': 'Ex: 500',
                "max":"1000000"
            });
            $('#discount_percent').hide();
        }else if(type === 'percentage'){
            $('#discount').attr({
                "max":"100",
                "placeholder":"Ex: 10%"
            });
            $('#discount_percent').show();
        }
    });
    $('#coupon_bearer').on('change', function (){
        let coupon_bearer = $('#coupon_bearer').val();
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
            }
        });
        $.ajax({
            type: 'POST',
            url: '{{route('admin.coupon.ajax-get-seller')}}',
            data: {
                coupon_bearer: coupon_bearer
            },
            success: function (result) {
                $("#seller_wise_coupon").html(result);
            }
        });
    });

    // $('#coupon_type').on('change', function (){
    //     let discount_type = $('#discount_type').val();
    //     let type = $('#coupon_type').val();

    //     if(type === 'free_delivery'){
    //         if (discount_type === 'amount') {
    //             $('.first_order').show();
    //             $('.free_delivery').hide();
    //         } else if (discount_type === 'percentage') {
    //             $('.first_order').show();
    //             $('.free_delivery').hide();
    //         }
    //     }else if(type === 'first_order'){
    //         if (discount_type === 'amount') {
    //             $('.free_delivery').show();
    //             $('.first_order').hide();
    //             $('#max-discount').hide()
    //         } else if (discount_type === 'percentage') {
    //             $('.free_delivery').show();
    //             $('.first_order').hide();
    //             $('#max-discount').show()
    //         }
    //     }else{
    //         if (discount_type === 'amount') {
    //             $('.first_order').show();
    //             $('.free_delivery').show();
    //             $('#max-discount').hide()
    //         } else if (discount_type === 'percentage') {
    //             $('.first_order').show();
    //             $('.free_delivery').show();
    //             $('#max-discount').show()
    //         }
    //     }
    // });
    
    $('#coupon_type').on('change', function () {
        let discount_type = $('#discount_type').val();
        let type = $('#coupon_type').val();
    
        // ✅ Clear all related field values when coupon type changes
        $('#title, #code, #discount, #coupon_limit, #min_purchase, #max_discount').val('');
        $('#coupon_bearer, #seller_wise_coupon, select[name="customer_id"]').val('').trigger('change');
    
        // ✅ Reset placeholders & defaults
        $('#discount').attr({
            'placeholder': 'Ex: 0',
            'max': discount_type === 'percentage' ? '99.99' : '1000000'
        });
        $('#discount').val('0'); // reset discount to 0
        $('#discount_type').val('amount'); // reset type if needed
    
        // ✅ Logic to show/hide related fields
        if (type === 'free_delivery') {
            $('.first_order').show();
            $('.free_delivery').hide();
            $('#max-discount').hide();
        } else if (type === 'first_order') {
            $('.free_delivery').show();
            $('.first_order').hide();
            if (discount_type === 'percentage') {
                $('#max-discount').show();
            } else {
                $('#max-discount').hide();
            }
        } else {
            $('.first_order').show();
            $('.free_delivery').show();
            if (discount_type === 'percentage') {
                $('#max-discount').show();
            } else {
                $('#max-discount').hide();
            }
        }
    });
</script>
@if ($errors->any())
    <script>
        let errorMessage = '';
        @foreach ($errors->all() as $error)
            errorMessage += '{{ $error }}\n';
        @endforeach

        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: errorMessage,
            confirmButtonText: 'OK'
        });
    </script>
@endif
<script>
    function toggleCustomerField() {
        const corporateId = document.getElementById('corporate_id').value;
        const customerSection = document.getElementById('customer_section');
        const customerSelect = document.querySelector('select[name="customer_id"]');

        if (corporateId) {
            // Hide the customer section
            customerSection.style.display = 'none';

            // Automatically select "All Customer"
            customerSelect.value = "0";
        } else {
            // Show the customer section
            customerSection.style.display = 'block';

            // Reset selection if needed
            customerSelect.value = "";
        }
    }
    
    /* ---------- Real-time input validation ---------- */
    function validateIntegerInput(input, maxDigits) {
        input.value = input.value.replace(/\D/g, '');
        if (input.value.length > maxDigits) {
            input.value = input.value.slice(0, maxDigits);
        }
    }
    
    function formatDiscountValue(input) {
        let value = input.value.trim();
        if (!value || isNaN(value)) return;
        input.value = parseFloat(value).toFixed(2);
    }
    
    
    function validateDiscountInput(input) {
        const discountType = document.getElementById('discount_type')?.value || 'amount';
        const start = input.selectionStart; // Save cursor position
        const end = input.selectionEnd;
    
        let value = input.value;
        const originalLength = value.length;
    
        // Remove invalid chars
        value = value.replace(/[^0-9.]/g, '');
    
        // Ensure only one decimal point
        const parts = value.split('.');
        if (parts.length > 2) value = parts[0] + '.' + parts[1];
    
        let [integer, decimal] = value.split('.');
    
        // Handle ".5" → "0.5"
        if (integer === '' && decimal !== undefined) integer = '0';
    
        // Limit digits
        if (integer && integer.length > 6) integer = integer.slice(0, 6);
        if (decimal && decimal.length > 2) decimal = decimal.slice(0, 2);
    
        // Recombine
        value = decimal !== undefined ? `${integer}.${decimal}` : integer;
    
        // Limit by discount type
        let num = parseFloat(value);
        if (discountType === 'percentage' && num > 99.99) num = 99.99;
        if (discountType === 'amount' && num > 999999.99) num = 999999.99;
    
        const newValue = isNaN(num) ? value : num.toString();
    
        // Only update if changed to avoid unnecessary cursor reset
        if (input.value !== newValue) {
            input.value = newValue;
    
            // Restore cursor position (smartly adjusted)
            const newLength = newValue.length;
            const diff = newLength - originalLength;
            input.setSelectionRange(start + diff, end + diff);
        }
    }
    
    
    /**
     * ✅ Universal Decimal Validation (for discount, min_purchase, max_discount)
     * Allows up to `maxDigitsBefore` digits before decimal
     * and up to `maxDigitsAfter` digits after decimal
     */
    function validateDecimalInput(input, maxDigitsBefore = 6, maxDigitsAfter = 2) {
        const start = input.selectionStart; // keep cursor position
        const end = input.selectionEnd;
        const originalLength = input.value.length;
    
        let value = input.value.replace(/[^0-9.]/g, ''); // only digits and decimal
    
        // prevent multiple decimals
        const parts = value.split('.');
        if (parts.length > 2) value = parts[0] + '.' + parts[1];
    
        let integer = parts[0];
        let decimal = parts[1] ?? '';
    
        // limit digits
        if (integer.length > maxDigitsBefore) integer = integer.slice(0, maxDigitsBefore);
        if (decimal.length > maxDigitsAfter) decimal = decimal.slice(0, maxDigitsAfter);
    
        // recombine
        value = decimal ? `${integer}.${decimal}` : integer;
    
        // limit max numeric value
        const numericValue = parseFloat(value);
        if (numericValue > 999999.99) value = '999999.99';
    
        // update only if changed
        if (input.value !== value) {
            input.value = value;
    
            // restore cursor position smartly
            const diff = value.length - originalLength;
            input.setSelectionRange(start + diff, end + diff);
        }
    }
    
    /**
     * ✅ Format final value to two decimals on blur (like 10 → 10.00)
     */
    function formatDecimalValue(input) {
        if (input.value === '' || isNaN(input.value)) return;
        input.value = parseFloat(input.value).toFixed(2);
    }
    
    
    
    
    /* ---------- Change label when discount type switches ---------- */
    // function handleDiscountTypeChange() {
    //     const type = document.getElementById('discount_type').value;
    //     const label = document.getElementById('discount_label');
    //     const input = document.getElementById('discount');
    
    //     if (type === 'percentage') {
    //         label.textContent = "{{ \App\CPU\translate('Percentage (%)') }}";
    //         input.placeholder = "{{ \App\CPU\translate('Ex: 10.50') }}";
    //     } else {
    //         label.textContent = "{{ \App\CPU\translate('Discount Amount ($)') }}";
    //         input.placeholder = "{{ \App\CPU\translate('Ex: 500') }}";
    //     }
    // }
    function handleDiscountTypeChange() {
        const type = $('#discount_type').val();
        const label = $('#discount_label');
        const input = $('#discount');
    
        if (type === 'percentage') {
            label.text("{{ \App\CPU\translate('Percentage (%)') }}");
            input.attr({
                "placeholder": "{{ \App\CPU\translate('Ex: 10.50') }}",
                "max": "99.99"
            });
            input.val('0'); // ✅ Properly reset visible value
            $('#max-discount').show();
        } else {
            label.text("{{ \App\CPU\translate('Discount Amount ($)') }}");
            input.attr({
                "placeholder": "{{ \App\CPU\translate('Ex: 500') }}",
                "max": "1000000"
            });
            input.val('0'); // ✅ Properly reset visible value
            $('#max-discount').hide();
        }
    }
    
    /* ----------------- Frontend Validation ----------------- */
     document.getElementById('couponForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const form = this;
    
        const couponType = $('#coupon_type').val();
        const title = $('#title').val().trim();
        const code = $('#code').val().trim();
        const bearer = $('#coupon_bearer').val() || '';
        const limit = $('#coupon_limit').val().trim();
        const discount = $('#discount').val().trim();
        const discountType = $('#discount_type').val();
        const minPurchase = $('#min_purchase').val().trim();
        const startDate = $('#start_date').val();
        const expireDate = $('#expire_date').val();
    
        const codePattern = /^[A-Za-z0-9]+$/;
        const integerPattern = /^[0-9]+$/;
        const decimalPattern = /^[0-9]+(\.[0-9]{1,2})?$/;
    
        function showError(msg) {
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: msg,
                confirmButtonText: 'OK'
            });
        }
    
        // ✅ Check if the prompt_membership_flag is enabled (this flag can be set dynamically from your backend)
        const promptMembershipFlag = {{ $prompt_membership_flag ?? 0 }};  // Assuming flag is available in the view
    
        // Basic checks
        if (!couponType) return showError('Please select Coupon Type.');
        if (!title) return showError('Coupon Title is required.');
        if (title.length > 50) return showError('Coupon Title cannot exceed 50 characters.');
        if (!code) return showError('Coupon Code is required.');
        if (!codePattern.test(code)) return showError('Coupon Code should not contain special characters.');
        if (code.length > 20) return showError('Coupon Code cannot exceed 20 characters.');
    
        // Bearer rules only if prompt_membership_flag is 0 (disabled)
        if (couponType === 'discount_on_purchase' || couponType === 'free_delivery') {
            if (promptMembershipFlag === 0) { // Only apply this validation when flag is off
                if (!bearer) return showError('Please select Coupon Bearer.');
                if (bearer === 'seller' && !$('#seller_wise_coupon').val()) return showError('Please select Seller.');
            }
    
            // Validate customer only if the flag is enabled and neither is selected
            const customerId = $('select[name="customer_id"]').val();
            const membershipCustomerId = $('select[name="membership_customer_id"]').val();
    
            if (promptMembershipFlag === 1) {
                if (!customerId && !membershipCustomerId) {
                    return showError('Please select Customer or Membership Customer.');
                }
            } else {
                if (!customerId) return showError('Please select Customer.');
            }
    
            if (!limit) return showError('Limit for same user is required.');
            if (!integerPattern.test(limit)) return showError('Limit must be a whole number.');
            if (parseInt(limit) < 1 || parseInt(limit) > 999) return showError('Limit must be between 1 and 999.');
        }
    
        // Discount logic
        if (couponType === 'discount_on_purchase' || couponType === 'first_order') {
            if (!discountType) return showError('Discount Type is required.');
            if (!discount) return showError('Discount Amount is required.');
            if (!decimalPattern.test(discount)) return showError('Discount Amount should be numeric with up to 2 decimals.');
    
            if (discountType === 'percentage') {
                if (Number(discount) <= 0 || Number(discount) > 100) return showError('Discount percentage must be between 1 and 100.');
            } else {
                if (Number(discount) <= 0) return showError('Discount amount must be greater than zero.');
                if (Number(discount) > 999999.99) return showError('Discount cannot exceed 6 digits.');
            }
    
            const maxDiscountEl = $('input[name="max_discount"]');
            if (maxDiscountEl.is(':visible')) {
                const maxD = maxDiscountEl.val().trim();
                if (maxD && !decimalPattern.test(maxD)) return showError('Maximum Discount should be numeric and may contain up to 2 decimals.');
            }
        }
    
        // Min purchase
        if (!minPurchase) return showError('Minimum Purchase is required.');
        if (!decimalPattern.test(minPurchase)) return showError('Minimum Purchase should be numeric.');
        if (parseFloat(minPurchase) <= 0) return showError('Minimum Purchase must be greater than zero.');
    
        // Dates
        if (!startDate) return showError('Start Date is required.');
        if (!expireDate) return showError('Expire Date is required.');
        if (new Date(startDate) > new Date(expireDate)) return showError('Expire Date must be after Start Date.');
    
        // ✅ All good → proceed to confirmation
        submitCouponForm(form);
    });


    
    /* ----------------- AJAX Submit with Laravel Validation ----------------- */
    function submitCouponForm(form) {
        Swal.fire({
            title: '{{ \App\CPU\translate('Are you sure?') }}',
            text: '{{ \App\CPU\translate('Want to add this coupon?') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#377dff',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '{{ \App\CPU\translate('Yes') }}',
            cancelButtonText: '{{ \App\CPU\translate('No') }}',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                let formData = new FormData(form);
    
                $.ajax({
                    url: form.action,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Saving...',
                            text: 'Please wait a moment.',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function(response) {
                        Swal.close();
                        toastr.success('{{ \App\CPU\translate('Coupon added successfully!') }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
    
                        // Optionally reset form
                        $('#couponForm')[0].reset();
                        setTimeout(() => {
                            location.reload();
                        }, 1000); // 5000ms = 5 seconds
                    },
                    error: function(xhr) {
                        Swal.close();
                        if (xhr.status === 422) {
                            // Laravel validation errors or single error
                            const response = xhr.responseJSON;
                    
                            if (response.errors) {
                                Object.keys(response.errors).forEach(key => {
                                    toastr.error(response.errors[key][0], {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                                });
                            } else if (response.error) {
                                // Handle single error message (like "All Branches" error)
                                toastr.error(response.error, {
                                    CloseButton: true,
                                    ProgressBar: true
                                });
                            } else {
                                toastr.error('Validation failed. Please check inputs.', {
                                    CloseButton: true,
                                    ProgressBar: true
                                });
                            }
                        } else {
                            toastr.error('An unexpected error occurred. Please try again.', {
                                CloseButton: true,
                                ProgressBar: true
                            });
                        }
                    }
                });
            }
        });
    }
</script>
<script>
$(document).ready(function () {
    const $regular = $('#customer_id');
    const $member  = $('#membership_customer_id');

    // Only apply this rule when membership dropdown exists (flag == 1)
    if ($member.length) {

        // When Regular selected => clear Membership
        $regular.on('change', function () {
            const val = $(this).val();
            if (val && val !== '') {
                $member.val(null).trigger('change'); // select2 clear
            }
        });

        // When Membership selected => clear Regular
        $member.on('change', function () {
            const val = $(this).val();
            if (val && val !== '') {
                $regular.val(null).trigger('change'); // select2 clear
            }
        });

        // Validate on submit: at least one must be selected
        $('#couponForm').on('submit', function (e) {
            const regularVal = $regular.val();
            const memberVal  = $member.val();

            const regularSelected = regularVal && regularVal !== '';
            const memberSelected  = memberVal && memberVal !== '';

            if (!regularSelected && !memberSelected) {
                e.preventDefault();
                alert('Please select either Regular Customer or Membership Customer.');
                return false;
            }
        });
    }
});
</script>

@endpush
