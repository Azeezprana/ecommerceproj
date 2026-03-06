@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Happy Hours Product'))
@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
        <h2 class="h1 mb-0 text-capitalize">
            <img src="{{asset('/public/assets/back-end/img/inhouse-product-list.png')}}" class="mb-1 mr-1" alt="">
            {{\App\CPU\translate('Add_new_product')}}
        </h2>
        <a class="btn btn--primary" href="{{route('admin.deal.happyhour')}}">
            <i class="tio-chevron-left"></i>
            {{\App\CPU\translate('back')}}
        </a>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0 text-capitalize">{{$deal['title']}}</h3>
                </div>
                <div class="card-body">
                    <form action="{{route('admin.deal.add-product-happy-hour',[$deal['id']])}}" onsubmit="return add_product()" method="post">
                        @csrf
                        <div class="form-group">
                            <div class="row">
                               <div class="col-md-4">
                                    <div class="wrapper">
                                        <label for="product_id" class="title-color text-capitalize">
                                            {{ \App\CPU\translate('Add new product') }}
                                        </label>

                                        {{-- AJAX Select2 --}}
                                        <select name="product_id[]" id="product_id" multiple style="width:100%;"
                                                onchange="handleDiscountType()"
                                                class="form-control">
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="title-color">{{ \App\CPU\translate('Discount_Type') }}</label>
                                    <select class="form-control" name="discount_type" id="discount_type" onchange="adjustDiscountInput()">
                                        <option value="flat">{{ \App\CPU\translate('Amount') }}</option>
                                        <option value="percent">{{ \App\CPU\translate('Percentage(%)') }}</option>
                                        <option value="Offer_price" id="offer_price_option">{{ \App\CPU\translate('offer_price') }}</option>
                                    </select>
                                </div>

                                <div class="col-md-4 form-group" id="discount_group" style="display: none;">
                                    <label id="discount_label" class="title-color">{{ \App\CPU\translate('Discount Amount') }}</label>
                                    <input type="text" id="discount" name="discount" oninput="discountValidation()"
                                           placeholder="{{ \App\CPU\translate('Discount') }}"
                                           class="form-control">
                                    <small class="form-text text-muted" id="discountHelp">Max 2 digits (0-99) only.</small>
                                </div>

                                <div class="col-md-4" id="offer_price_group" style="display: none;">
                                    <label for="offer_price" class="title-color text-capitalize">
                                        {{ \App\CPU\translate('offer_Price') }}
                                    </label>
                                    <input type="text"
                                           class="form-control"
                                           name="offer_price"
                                           id="offer_price"
                                           oninput="discountValidation()"
                                           placeholder="{{ \App\CPU\translate('(max offer price 999.99)') }}" disabled>
                                </div>

                                <div class="col-md-4" id="product_price_group" style="display: none;">
                                    <label id="product_price" for="name" class="title-color text-capitalize" style="display: none;">
                                        {{ \App\CPU\translate('Product_Price') }}
                                    </label>

                                    <div id="selected_product_display" style="margin-top: 10px;"></div>
                                    <input type="hidden" id="product_price_input" name="product_price">
                                </div>

                                <div class="col-md-4" id="max_order_quantity_group">
                                    <label id="max_order_quantity_label" for="max_order_quantity_input" class="title-color text-capitalize">
                                        {{ \App\CPU\translate('max_order_quantity') }}
                                    </label>
                                    <input type="number"
                                           id="max_order_quantity"
                                           name="max_order_quantity"
                                           class="form-control"
                                           placeholder="{{ \App\CPU\translate('enter_max_order_quantity') }}"
                                           min="1"
                                           oninput="validateMaxQty(this)" />
                                </div>

                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('add')}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="card">
                <div class="px-3 py-4">
                    <h5 class="mb-0 text-capitalize">
                        {{ \App\CPU\translate('Product')}} {{ \App\CPU\translate('Table')}}
                        <span class="badge badge-soft-dark radius-50 fz-12 ml-1">{{ $products->total() }}</span>
                    </h5>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100" cellspacing="0">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th>{{ \App\CPU\translate('SL') }}</th>
                                <th>{{ \App\CPU\translate('name') }}</th>
                                <th>{{ \App\CPU\translate('price') }}</th>
                                <th>{{ \App\CPU\translate('Discount') }}</th>
                                <th>{{ \App\CPU\translate('Final Price') }}</th>
                                <th>{{ \App\CPU\translate('maximum_order_quantity')}}</th>
                                <th>{{ \App\CPU\translate('action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $k => $de_p)
                                @php
                                    $sl = $products->firstItem() + $k;
                                    $unit_price = \App\CPU\BackEndHelper::usd_to_currency($de_p['unit_price']);
                                    $happy_hour_product_info = App\Model\HappyHourProduct::where([
                                        'happy_hour_id' => $deal->id,
                                        'product_id' => $de_p['id']
                                    ])->first();

                                    $discount_value = $happy_hour_product_info->discount ?? 0;
                                    $discount_type = $happy_hour_product_info->discount_type ?? 'flat';

                                    if ($discount_type == 'percent') {
                                        $final_price = $unit_price - (($unit_price * $discount_value) / 100);
                                    } else {
                                        $final_price = $unit_price - $discount_value;
                                    }
                                @endphp

                                <tr>
                                    <td>{{ $sl }}</td>
                                    <td>
                                        <a href="#" target="_blank" class="font-weight-semibold title-color hover-c1">
                                            {{ $de_p['name'] }}
                                        </a>
                                    </td>
                                    <td>{{ number_format((float)$unit_price, 2, '.', '') }}</td>
                                    <td>
                                        {{ number_format((float)$discount_value, 2, '.', '') }}
                                        @if($discount_type == 'percent') % @endif
                                    </td>
                                    <td>{{ number_format((float)$final_price, 2, '.', '') }}</td>
                                    <td>{{ $happy_hour_product_info->max_order_qty }}</td>
                                    <td>
                                        <a title="{{ trans('Delete') }}" class="btn btn-outline-danger btn-sm delete" id="{{ $de_p['id'] }}">
                                            <i class="tio-delete"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <table>
                        <tfoot>
                            {!! $products->links() !!}
                        </tfoot>
                    </table>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // existing (kept)
    $(".js-example-theme-single").select2({ theme: "classic" });
    $(".js-example-responsive").select2({ width: 'resolve' });

    $(document).on('change', '.status', function () {
        var id = $(this).attr("id");
        var status = $(this).prop("checked") ? 1 : 0;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
            }
        });

        $.ajax({
            url: "{{route('admin.deal.status-update')}}",
            method: 'POST',
            data: { id: id, status: status },
            success: function () {
                toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
            }
        });
    });

    $(document).on('click', '.delete', function () {
        var id = $(this).attr("id");

        Swal.fire({
            title: "{{\App\CPU\translate('Are_you_sure_remove_this_product')}}?",
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{\App\CPU\translate('Yes')}}, {{\App\CPU\translate('delete_it')}}!',
            type: 'warning',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    }
                });
                $.ajax({
                    url: "{{route('admin.deal.delete-happy-product')}}",
                    method: 'POST',
                    data: {id: id},
                    success: function () {
                        toastr.success('{{\App\CPU\translate('product_removed_successfully')}}');
                        location.reload();
                    }
                });
            }
        })
    });
</script>

<script>
    // ✅ Select2 AJAX (kept)
    $('#product_id').select2({
        placeholder: 'Search product...',
        minimumInputLength: 2,
        ajax: {
            url: "{{ route('admin.deal.select2') }}",
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return { q: params.term, page: params.page || 1 };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;
                return {
                    results: data.results,
                    pagination: { more: data.more }
                };
            },
            cache: true
        }
    });

    // ✅ keep same behavior: show price when single selected
    $('#product_id').on('select2:select', function (e) {
        const item = e.params.data;
        if (item && item.unit_price != null) {
            $('#product_price_group').show();
            $('#product_price').show();
            $('#selected_product_display').html(`<input type="text" class="form-control" value="${item.unit_price}" disabled>`);
            $('#product_price_input').val(item.unit_price);
        }
        handleDiscountType();
    });

    $('#product_id').on('select2:unselect', function () {
        const selected = $('#product_id').select2('data');

        if (selected.length === 1 && selected[0].unit_price != null) {
            $('#product_price_group').show();
            $('#product_price').show();
            $('#selected_product_display').html(`<input type="text" class="form-control" value="${selected[0].unit_price}" disabled>`);
            $('#product_price_input').val(selected[0].unit_price);
        } else if (selected.length === 0) {
            $('#product_price_group').hide();
            $('#product_price').hide();
            $('#selected_product_display').html('');
            $('#product_price_input').val('');
        } else {
            // multiple selected
            $('#product_price_group').hide();
            $('#product_price').hide();
            $('#selected_product_display').html('');
            $('#product_price_input').val('');
        }

        handleDiscountType();
    });

    // also handle change event for safety (does not remove existing logic)
    $('#product_id').on('change', function () {
        handleDiscountType();
    });
</script>

<script>
    // ✅ Optimized but same logic (no option loops)
    function adjustDiscountInput() {
        const discountType = document.getElementById('discount_type').value;

        const discountInput = document.getElementById('discount');
        const discountLabel = document.getElementById('discount_label');
        const discountHelp = document.getElementById('discountHelp');

        const offPrice = document.getElementById('offer_price');
        const offerPriceGroup = document.getElementById('offer_price_group');

        const discountGroup = document.getElementById('discount_group');
        const productPriceGroup = document.getElementById('product_price_group');

        discountInput.value = '';

        if (discountType === 'percent') {
            offerPriceGroup.style.display = 'none';
            productPriceGroup.style.display = 'none';
            discountGroup.style.display = 'block';

            discountInput.disabled = false;
            discountLabel.textContent = '{{ \App\CPU\translate('Discount Percentage') }}';
            discountInput.setAttribute('placeholder', 'Enter percentage (0-99)');
            discountHelp.textContent = 'Max 2 digits (0-99) only.';

            discountInput.oninput = function () {
                if (this.value.length > 2) {
                    this.value = this.value.slice(0, 2);
                }
                discountValidation();
            };
        }
        else if (discountType === 'flat') {
            offerPriceGroup.style.display = 'none';
            productPriceGroup.style.display = 'none';
            discountGroup.style.display = 'block';

            discountInput.disabled = false;
            discountLabel.textContent = '{{ \App\CPU\translate('Discount Amount') }}';
            discountInput.setAttribute('placeholder', 'Enter amount (max 999999.99)');
            discountHelp.textContent = 'Max 6 digits with up to 2 decimals (e.g. 999999.99).';

            discountInput.oninput = function () {
                discountValidation();
            };
        }
        else if (discountType === 'Offer_price') {
            offerPriceGroup.style.display = 'block';
            productPriceGroup.style.display = 'block';
            discountGroup.style.display = 'none';

            discountInput.disabled = true;
            discountInput.value = '';

            offPrice.disabled = false;
            offPrice.value = '';
            offPrice.oninput = function () {
                discountValidation();
            };
        }

        // keep your rule enforcement
        handleDiscountType();
    }

    // init
    adjustDiscountInput();
</script>

<script>
    // ✅ Optimized but same logic (works for AJAX select2)
    function handleDiscountType() {
        const offerPriceOption = document.getElementById('offer_price_option');
        const discountTypeEl = document.getElementById('discount_type');

        // if select2 ajax is active, take selected items from select2 data
        const isSelect2 = !!$('#product_id').data('select2');
        let selectedCount = 0;

        if (isSelect2) {
            selectedCount = $('#product_id').select2('data').length;
        } else {
            const productSelect = document.getElementById('product_id');
            selectedCount = productSelect.selectedOptions.length;
        }

        if (selectedCount > 1) {
            offerPriceOption.disabled = true;
            if (discountTypeEl.value === 'Offer_price') {
                discountTypeEl.value = 'flat';
                adjustDiscountInput();
            }
        } else {
            offerPriceOption.disabled = false;
        }
    }
</script>

<script>
    function add_product() {
        const product = document.getElementById('product_id').value;
        const discountType = document.getElementById('discount_type').value;
        const discount = document.getElementById('discount').value;
        const offerPrice = document.getElementById('offer_price').value;

        if (!product) {
            Swal.fire({ icon: 'warning', title: 'Required!', text: 'Please select a product.', confirmButtonText: 'OK' });
            return false;
        }

        if (!discountType) {
            Swal.fire({ icon: 'warning', title: 'Required!', text: 'Please select a discount type.', confirmButtonText: 'OK' });
            return false;
        }

        if ((discountType === 'flat') && !discount) {
            Swal.fire({ icon: 'warning', title: 'Required!', text: 'Please enter a discount amount.', confirmButtonText: 'OK' });
            return false;
        }
        
        if ((discountType === 'percent') && !discount) {
            Swal.fire({ icon: 'warning', title: 'Required!', text: 'Please enter a discount percentage.', confirmButtonText: 'OK' });
            return false;
        }

        if (discountType === 'Offer_price' && !offerPrice) {
            Swal.fire({ icon: 'warning', title: 'Required!', text: 'Please enter an offer price.', confirmButtonText: 'OK' });
            return false;
        }

        return true;
    }
</script>

<script>
    function discountValidation() {
        const discountType = document.getElementById('discount_type').value;
        const discountInput = document.getElementById('discount');
        const offerPriceInput = document.getElementById('offer_price');

        let value = discountInput.value;
        let offerValue = offerPriceInput.value;

        if (discountType === 'flat') {
            const match = value.match(/^(\d{0,6})(\.\d{0,2})?/);
            value = match ? (match[1] + (match[2] || '')) : '';
            if (parseFloat(value) >= 1000) {
                discountInput.value = '999.99';
            } else {
                discountInput.value = value;
            }
        } else if (discountType === 'Offer_price') {
            const match = offerValue.match(/^(\d{0,6})(\.\d{0,2})?/);
            offerValue = match ? (match[1] + (match[2] || '')) : '';
            if (parseFloat(offerValue) >= 1000) {
                offerPriceInput.value = '999.99';
            } else {
                offerPriceInput.value = offerValue;
            }
        } else if (discountType === 'percent') {
            const match = value.match(/^(\d{0,2})/);
            value = match ? match[1] : '';
            if (parseInt(value) >= 100) {
                discountInput.value = '99';
            } else {
                discountInput.value = value;
            }
        }
    }
</script>

<script>
    function validateMaxQty(input) {
        input.value = input.value.replace(/[^0-9]/g, '');
        if (input.value.startsWith('-')) {
            input.value = input.value.replace('-', '');
        }
        if (input.value.length > 4) {
            input.value = input.value.slice(0, 4);
        }
    }
</script>
@endpush
