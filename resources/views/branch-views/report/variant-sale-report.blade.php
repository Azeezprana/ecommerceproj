@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Variant Wise Report'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Variant Sale Report') }}
            </h2>
        </div>
        <!-- End Page Title -->

        <div class="card mb-3">
            <div class="card-body">
                <div class="media align-items-center gap-3">
                    <div class="avatar avatar-xl">
                        <img class="avatar-img" src="{{ asset('public/assets/back-end') }}/svg/illustrations/order.png"
                            alt="Image Description">
                    </div>
                    <div class="media-body">
                        <div class="row align-items-center">
                            <div class="col-md mb-1 mb-md-0 d-block"
                                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                <div>
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Variant Wise ') }}
                                        {{ \App\CPU\translate('Report') }} {{ \App\CPU\translate('Overview') }}
                                    </h1>
                                </div>

                                <div class="row align-items-center">
                                    <div class="d-flex col-auto">
                                        <h5 class="text-muted {{ Session::get('direction') === 'rtl' ? 'ml-1' : 'mr-1' }}">
                                            {{ \App\CPU\translate('Admin') }}
                                            :
                                        </h5>
                                        <h5 class="text-muted">{{ auth('branch')->user()->name }}</h5>
                                    </div>


                                </div>
                            </div>

                            <div class="col-lg-auto">
                                <div class="d-flex">
                                    <a class="btn btn-icon btn--primary rounded-circle"
                                        href="{{ route('branch.dashboard') }}">
                                        <i class="tio-home-outlined"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <div class="card mb-3">
                    <div class="card-body">
                        <form action="{{ route('branch.report.variant-sale-report') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-3">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1" class="title-color"
                                            style="font-weight: bold;">{{ \App\CPU\translate('Report Type') }}</label>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1" class="title-color"
                                            style="font-weight: bold;">{{ \App\CPU\translate('Start Date') }}</label>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1" class="title-color"
                                            style="font-weight: bold;">{{ \App\CPU\translate('End Date') }}</label>
                                    </div>
                                </div>
                                <div class="col-3">
                                </div>

                                <div class="col-sm-6 col-lg-3">
                                    <select name="product_id[]" id="multisalesProductSelect" multiple style="width: 100%;"
                                        class="js-example-basic-multiple js-states js-example-responsive form-control">
                                        <option value="all">Select All</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}" {{ in_array($product->id, (array) $productid) ? 'selected' : '' }}>
                                                {{ $product->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-3">
                                        <input type="date" name="from" value="{{ $from }}" id="from_date"
                                            class="form-control">

                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-3">
                                        <input type="date" name="to" value="{{ $to }}" id="to_date" class="form-control">

                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="mb-3">
                                        <button type="submit"
                                            class="btn btn--primary btn-block">{{ \App\CPU\translate('Show') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12 col-md-12 col-lg-12 d-flex justify-content-sm-end">
            <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                <i class="tio-download-to"></i>
                {{ \App\CPU\translate('export') }}
                <i class="tio-chevron-down"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-right">
                <li>
                    <a type="submit" class="dropdown-item d-flex align-items-center gap-2"
                        href="{{ route('branch.report.variant-sale-report-export', ['from' => $from, 'to' => $to, 'product_id' => $productid]) }}">
                        <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}" alt="">
                        {{ \App\CPU\translate('Excel') }}
                    </a>
                </li>
            </ul>
        </div>

        </br>

        <!-- Table -->
        @if(isset($variantSales) && count($variantSales) > 0)
            <div class="table-responsive datatable-custom">
                <table
                    class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                    style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Date Range</th>
                            <th>Branch Name</th>
                            <th>Product Name</th>
                            <th>Product ID</th>
                            <th>Attribute Name 1</th>
                            <th>Attribute Name 2</th>
                            <th>Attribute Name 3</th>
                            <th>Variant Name 1</th>
                            <th>Variant Name 2</th>
                            <th>Variant Name 3</th>
                            <th>MRP</th>
                            <th>Sale Price</th>
                            <th>Qty</th>
                            <th>Discount</th>
                            <th>Total Price</th>
                            <th>Tax (%)</th>
                            <th>Tax Amount</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($variantSales as $index => $sale)
                        <tr>
                            <td>{{ ($variantSales->currentPage() - 1) * $variantSales->perPage() + $index + 1 }}</td>
                            <td>{{ $sale['DateRange'] }}</td>
                            <td class="text-center">
                                @if(isset($sale['BranchName']))
                                    <span class="badge bg-success text-white">
                                        {{ str_replace('_', ' ', $sale['BranchName']) }}
                                    </span>
                                @else
                                    <span class="badge bg-danger text-white">No Branch</span>
                                @endif
                            </td>
                            
                            <td>{{ $sale['ProductName'] }}</td>
                            <td>{{ $sale['ProductSKU'] }}</td>
                            <td>{{ $sale['AttributeName1'] }}</td>
                            <td>{{ $sale['AttributeName2'] }}</td>
                            <td>{{ $sale['AttributeName3'] }}</td>
                            <td>{{ $sale['VariantName1'] }}</td>
                            <td>{{ $sale['VariantName2'] }}</td>
                            <td>{{ $sale['VariantName3'] }}</td>
                            <td>{{ $sale['MRP'] }}</td>
                            <td>{{ $sale['SalePrice'] }}</td>
                            <td>{{ $sale['Qty'] }}</td>
                            <td>{{ $sale['Discount'] }}</td>
                            <td>{{ $sale['TotalPrice'] }}</td>
                            <td>{{ $sale['TaxPercent'] }}</td>
                            <td>{{ $sale['TaxAmt'] }}</td>
                            <td>{{ $sale['TotalSales'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <!-- End Table -->
            <div class="table-responsive mt-4">
                <div class="d-flex justify-content-lg-end">
                    <!-- Pagination -->
                    {!! $variantSales->links() !!}
                </div>
            </div>
        @endif
        <!-- End Pagination -->

        <!-- Table -->

    </div>

@endsection


@push('script')
    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    <script>
        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });

        // Call the dataTables jQuery plugin
        $(document).ready(function () {
            $('#dataTable').DataTable();
        });

        $(document).on('change', '.status', function () {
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
                url: "{{route('branch.deal.status-update')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                }
            });
        });
    </script>
    <script>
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
                        url: "{{route('branch.deal.delete-happy-product')}}",
                        method: 'POST',
                        data: { id: id },
                        success: function (data) {
                            toastr.success('{{\App\CPU\translate('product_removed_successfully')}}');
                            location.reload();
                        }
                    });
                }
            })
        });
    </script>
    <script>
        $('#multisalesProductSelect').select2({
            placeholder: 'Select Product',
            closeOnSelect: false // Keep the dropdown open after selecting an option
        });
    </script>
    <script>
        function adjustDiscountInput() {
            const discountType = document.getElementById('discount_type').value;
            const discountInput = document.getElementById('discount');
            const discountLabel = document.getElementById('discount_label');
            const discountHelp = document.getElementById('discountHelp');
            discountInput.value = '';

            if (discountType === 'percent') {
                // Change label to "Discount Percentage" and restrict to 2 digits
                discountLabel.textContent = '{{ \App\CPU\translate('Discount Percentage') }}';
                discountInput.setAttribute('placeholder', 'Enter percentage (0-99)');
                discountHelp.textContent = 'Max 2 digits (0-99) only.';
                discountInput.oninput = function () {
                    // Enforce 2 digits for percentage
                    if (this.value.length > 2) {
                        this.value = this.value.slice(0, 2);
                    }
                };
            } else if (discountType === 'flat') {
                // Change label to "Discount Amount" and allow 3 digits with decimals
                discountLabel.textContent = '{{ \App\CPU\translate('Discount Amount') }}';
                discountInput.setAttribute('placeholder', 'Enter amount (max 999999.99)');
                discountHelp.textContent = 'Max 6 digits with up to 2 decimals (e.g. 999999.99).';
                discountInput.oninput = function () {
                    // Enforce 3 digits with decimals for amount
                    const regex = /^\d{0,6}(\.\d{0,2})?$/;
                    if (!regex.test(this.value)) {
                        this.value = this.value.slice(0, this.value.length - 1);  // Remove last invalid character
                    }
                };
            }
        }

        // Call the function once on page load to initialize the state
        adjustDiscountInput();
    </script>
    <script>
    const today = new Date().toISOString().split('T')[0];

    // Set max attribute to today for both inputs
    document.getElementById('from_date').setAttribute('max', today);
    document.getElementById('to_date').setAttribute('max', today);

    document.getElementById('from_date').addEventListener('change', function () {
        const fromDate = new Date(this.value);
        const toInput = document.getElementById('to_date');

        if (isNaN(fromDate.getTime())) return;

        // Set "to date" minimum = selected "from date"
        toInput.min = this.value;

        // Set "to date" maximum = 3 months from "from date" or today (whichever is earlier)
        let maxDate = new Date(fromDate);
        maxDate.setMonth(maxDate.getMonth() + 3);

        // Ensure maxDate is not in the future
        const finalMax = maxDate > new Date() ? new Date() : maxDate;

        toInput.max = finalMax.toISOString().split('T')[0];
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const form = document.querySelector('form');
            const reportType = document.getElementById('report_type');
            const fromDate = document.getElementById('from_date');
            const toDate = document.getElementById('to_date');

            form.addEventListener("submit", function (e) {
                if (!reportType.value || reportType.value === '0') {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Report Type Required',
                        text: 'Please select a report type!',
                    });
                    return;
                }

                if (!fromDate.value) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'From Date Missing',
                        text: 'Please select the starting date!',
                    });
                    return;
                }

                if (!toDate.value) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'To Date Missing',
                        text: 'Please select the ending date!',
                    });
                    return;
                }

                if (new Date(fromDate.value) > new Date(toDate.value)) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Date Range',
                        text: 'From date cannot be later than To date.',
                    });
                    return;
                }
            });
        });
    </script>

@endpush