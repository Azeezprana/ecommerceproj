@extends('layouts.back-end.app-branch')
@section('title', \App\CPU\translate('Coupon Edit'))
@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize">
            <img src="{{asset('/public/assets/back-end/img/coupon_setup.png')}}" class="mb-1 mr-1" alt="">
            {{\App\CPU\translate('coupon_update')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">

                <div class="card-body">
                    <form id="couponEditForm" action="{{route('branch.coupon.update',[$c['id']])}}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 col-lg-4 form-group">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('coupon_type') }}<span class="text-danger">*</span>
                                </label>
                                <select class="form-control" id="coupon_type" name="coupon_type">
                                    <option disabled>{{ \App\CPU\translate('Select Coupon Type') }}</option>
                                    <option value="discount_on_purchase" {{ $c['coupon_type']=='discount_on_purchase'?'selected':'' }}>
                                        {{ \App\CPU\translate('Discount on Purchase') }}
                                    </option>
                                    <option value="free_delivery" {{ $c['coupon_type']=='free_delivery'?'selected':'' }}>
                                        {{ \App\CPU\translate('Free Delivery') }}
                                    </option>
                                    <option value="first_order" {{ $c['coupon_type']=='first_order'?'selected':'' }}>
                                        {{ \App\CPU\translate('First Order') }}
                                    </option>
                                </select>
                            </div>

                            <!-- Title -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('coupon_title') }}<span class="text-danger">*</span>
                                </label>
                                <input type="text" name="title" id="title" class="form-control"
                                    value="{{ $c['title'] }}" maxlength="50"
                                    placeholder="{{ \App\CPU\translate('Title') }}">
                            </div>

                            <!-- Code -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <div class="d-flex justify-content-between">
                                    <label class="title-color text-capitalize">
                                        {{ \App\CPU\translate('coupon_code') }}<span class="text-danger">*</span>
                                    </label>
                                    <a href="javascript:void(0)" onclick="generateCode()" class="float-right">
                                        {{ \App\CPU\translate('generate_code') }}
                                    </a>
                                </div>
                                <input type="text" name="code" id="code" value="{{ $c['code'] }}"
                                    class="form-control" maxlength="20"
                                    placeholder="{{ \App\CPU\translate('Ex') }}: EID100" required>
                            </div>

                            <!-- Coupon Bearer -->
                            <div class="col-md-6 col-lg-4 form-group first_order">
                                <label class="title-color font-weight-medium d-flex">
                                    {{ \App\CPU\translate('coupon_bearer') }}<span class="text-danger">*</span>
                                </label>
                                <select class="form-control" name="coupon_bearer" id="coupon_bearer">
                                    <option disabled selected>{{ \App\CPU\translate('Select_coupon_bearer') }}</option>
                                    <option value="seller" {{ $c['coupon_bearer']=='seller'?'selected':'' }}>
                                        {{ \App\CPU\translate('seller') }}
                                    </option>
                                    <option value="inhouse" {{ $c['coupon_bearer']=='inhouse'?'selected':'' }}>
                                        {{ \App\CPU\translate('admin') }}
                                    </option>
                                </select>
                            </div>

                            <!-- Seller -->
                            <div class="col-md-6 col-lg-4 form-group coupon_by first_order">
                                <label class="title-color font-weight-medium d-flex">
                                    {{ \App\CPU\translate('seller') }}
                                </label>
                                <select class="form-control" name="seller_id" id="seller_wise_coupon">
                                    <option disabled selected>{{ \App\CPU\translate('select_seller') }}</option>
                                    <option value="0" {{ $c['seller_id']=='0'?'selected':'' }}>
                                        {{ \App\CPU\translate('all_seller') }}
                                    </option>
                                    @if($c['coupon_bearer'] == 'inhouse')
                                        <option value="inhouse" {{ is_null($c['seller_id'])?'selected':'' }}>
                                            {{ \App\CPU\translate('inhouse') }}
                                        </option>
                                    @endif
                                    @foreach($sellers as $seller)
                                        <option value="{{ $seller->id }}" {{ $c['seller_id']==$seller->id?'selected':'' }}>
                                            {{ $seller->shop->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @if(App\CPU\Helpers::get_business_settings('country_code') != 'IN')
                             <div class="col-md-6 col-lg-4 form-group">
                                <label for="name" class="title-color font-weight-medium d-flex">{{\App\CPU\translate('customer_type')}}</label>
                                <select class="form-control" id="corporate_id" name="corporate_id" required>
                                    <option disabled selected>{{\App\CPU\translate('Select_customer_type')}}</option>
                                    @foreach($corporate_coupons as $corporate)
                                        <option value="{{$corporate->id}}" {{$c['corporate_id']==$corporate->id?'selected':''}}>{{$corporate->corporate_name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <!-- Customer -->
                            <div class="col-md-6 col-lg-4 form-group coupon_type first_order">
                                <label class="title-color font-weight-medium d-flex">
                                    {{ \App\CPU\translate('customer') }}<span class="text-danger">*</span>
                                </label>
                                <select class="js-example-basic-multiple js-states js-example-responsive form-control" name="customer_id">
                                    <option disabled>{{ \App\CPU\translate('Select_customer') }}</option>
                                    <option value="0" {{ $c['customer_id']=='0'?'selected':'' }}>
                                        {{ \App\CPU\translate('all_customer') }}
                                    </option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $c['customer_id']==$customer->id ? 'selected':'' }}>
                                            {{ $customer->f_name . ' ' . $customer->l_name }} ( {{ $customer->email ?? ''}} )
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Limit -->
                            <div class="col-md-6 col-lg-4 form-group first_order">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('limit for same user') }}<span class="text-danger">*</span>
                                </label>
                                <input type="text" name="limit" id="coupon_limit" value="{{ $c['limit'] }}" 
                                    class="form-control" oninput="validateIntegerInput(this,3)"
                                    placeholder="{{ \App\CPU\translate('Ex') }}: 10">
                            </div>

                            <!-- Discount Type -->
                            <div class="col-md-6 col-lg-4 form-group free_delivery">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('discount_type') }}<span class="text-danger">*</span>
                                </label>
                                <select id="discount_type" class="form-control" name="discount_type"
                                    onchange="handleDiscountTypeChange()">
                                    <option value="amount" {{ $c['discount_type']=='amount'?'selected':'' }}>
                                        {{ \App\CPU\translate('Amount') }}
                                    </option>
                                    <option value="percentage" {{ $c['discount_type']=='percentage'?'selected':'' }}>
                                        {{ \App\CPU\translate('percentage (%)') }}
                                    </option>
                                </select>
                            </div>

                            <!-- Discount -->
                            <div class="col-md-6 col-lg-4 form-group free_delivery">
                                <label id="discount_label" class="title-color text-capitalize">
                                    {{ $c['discount_type']=='percentage' ? \App\CPU\translate('Percentage (%)') : \App\CPU\translate('Discount Amount') }} <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="discount" id="discount"
                                    class="form-control"
                                    value="{{ $c['discount'] }}"
                                    oninput="validateDiscountInput(this)" onblur="formatDiscountValue(this)"
                                    placeholder="{{ \App\CPU\translate('Ex: 500') }}">
                            </div>

                            <!-- Minimum Purchase -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('minimum_purchase') }}<span class="text-danger">*</span>
                                </label>
                                <input type="number" name="min_purchase" id="min_purchase"
                                    class="form-control"
                                    value="{{ $c['min_purchase'] }}"
                                    oninput="validateDiscountInput(this, 6)"
                                    placeholder="{{ \App\CPU\translate('Ex: 100') }}">
                            </div>

                            <!-- Max Discount -->
                            <div class="col-md-6 col-lg-4 form-group free_delivery" id="max-discount">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('maximum_discount') }} <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="max_discount" id="max_discount"
                                    class="form-control"
                                    value="{{ $c['max_discount'] }}"
                                    oninput="validateDiscountInput(this, 6)"
                                    placeholder="{{ \App\CPU\translate('Ex: 5000') }}">
                            </div>

                            <!-- Dates -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('start_date') }}<span class="text-danger">*</span>
                                </label>
                                <input type="date" name="start_date" id="start_date"
                                    class="form-control"
                                    value="{{ date('Y-m-d', strtotime($c['start_date'])) }}">
                            </div>

                            <div class="col-md-6 col-lg-4 form-group">
                                <label class="title-color text-capitalize">
                                    {{ \App\CPU\translate('expire_date') }}<span class="text-danger">*</span>
                                </label>
                                <input type="date" name="expire_date" id="expire_date"
                                    class="form-control"
                                    value="{{ date('Y-m-d', strtotime($c['expire_date'])) }}">
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end flex-wrap gap-10">
                            <button type="reset" class="btn btn-secondary px-4">{{\App\CPU\translate('reset')}}</button>
                            <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Update')}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
    <!-- Select2 -->
    <script src="{{ asset('public/assets/back-end/js/select2.min.js') }}"></script>

    <script>
        /* ------------------------ INITIALIZATION ------------------------ */
        $(document).ready(function() {
            const discount_type = $('#discount_type').val();

            // Show/hide max-discount based on initial state
            if (discount_type === 'amount') {
                $('#max-discount').hide();
            } else if (discount_type === 'percentage') {
                $('#max-discount').show();
            }

            // Set min date for start/expire
            $('#start_date').attr('min', (new Date()).toISOString().split('T')[0]);
            $('#expire_date').attr('min', (new Date()).toISOString().split('T')[0]);

            // Initialize select2
            $(".js-example-responsive").select2({ width: 'resolve' });

            // Field visibility logic
            field_show_hide();
        });

        // Date picker sync
        $("#start_date").on("change", function () {
            $('#expire_date').attr('min', $(this).val());
        });

        $("#expire_date").on("change", function () {
            $('#start_date').attr('max', $(this).val());
        });

        /* ------------------------ DYNAMIC FIELD VISIBILITY ------------------------ */
        function field_show_hide() {
            const discount_type = $('#discount_type').val();
            const type = $('#coupon_type').val();

            if (type === 'free_delivery') {
                $('.first_order').show();
                $('.free_delivery').hide();
            } else if (type === 'first_order') {
                $('.free_delivery').show();
                $('.first_order').hide();
                discount_type === 'percentage' ? $('#max-discount').show() : $('#max-discount').hide();
            } else {
                $('.first_order').show();
                $('.free_delivery').show();
                discount_type === 'percentage' ? $('#max-discount').show() : $('#max-discount').hide();
            }
        }

        // On change coupon type
        $('#coupon_type').on('change', field_show_hide);

        /* ------------------------ DISCOUNT TYPE TOGGLE ------------------------ */
      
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
       
       


        $('#discount_type').on('change', handleDiscountTypeChange);

        /* ------------------------ AJAX SELLER FETCH ------------------------ */
        $('#coupon_bearer').on('change', function() {
            const coupon_bearer = $(this).val();

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });

            $.ajax({
                type: 'POST',
                url: '{{ route('branch.coupon.ajax-get-seller') }}',
                data: { coupon_bearer: coupon_bearer },
                success: function(result) {
                    $("#seller_wise_coupon").html(result);
                }
            });
        });

        /* ------------------------ CODE GENERATOR ------------------------ */
        function generateCode() {
            const code = Math.random().toString(36).substring(2, 12).toUpperCase();
            $('#code').val(code);
        }

        /* ------------------------ ONINPUT VALIDATIONS ------------------------ */

        // Limit integer digits
        function validateIntegerInput(input, maxDigits) {
            input.value = input.value.replace(/\D/g, '');
            if (input.value.length > maxDigits) input.value = input.value.slice(0, maxDigits);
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
        
        function validateDecimal(input, maxLength, decimalPlaces) {
            const regex = new RegExp(`^\\d{0,${maxLength - decimalPlaces - 1}}(\\.\\d{0,${decimalPlaces}})?$`);
            if (!regex.test(input.value)) {
                input.value = input.value.slice(0, -1);
            }
        }

        /* ------------------------ FORM VALIDATION ON SUBMIT ------------------------ */
        document.getElementById('couponEditForm').addEventListener('submit', function(e) {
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

            // Basic checks
            if (!couponType) return showError('Please select Coupon Type.');
            if (!title) return showError('Coupon Title is required.');
            if (title.length > 50) return showError('Coupon Title cannot exceed 50 characters.');
            if (!code) return showError('Coupon Code is required.');
            if (!codePattern.test(code)) return showError('Coupon Code should not contain special characters.');
            if (code.length > 20) return showError('Coupon Code cannot exceed 20 characters.');

            // Bearer rules
            if (couponType === 'discount_on_purchase' || couponType === 'free_delivery') {
                if (!bearer) return showError('Please select Coupon Bearer.');
                if (bearer === 'seller' && !$('#seller_wise_coupon').val()) return showError('Please select Seller.');
                if (!$('select[name="customer_id"]').val()) return showError('Please select Customer.');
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

            // ✅ All good → submit form
            form.submit();
        });
    </script>
@endpush
