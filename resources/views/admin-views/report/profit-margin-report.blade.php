@extends('layouts.back-end.app')


@section('title', \App\CPU\translate('Profit Margin Report'))

@push('css_or_js')
@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Profit Margin Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Profit Margin ') }}
                                        {{ \App\CPU\translate('Report') }}
                                    </h1>
                                </div>

                                <div class="row align-items-center">
                                    <div class="d-flex col-auto">
                                        <h5 class="text-muted {{ Session::get('direction') === 'rtl' ? 'ml-1' : 'mr-1' }}">
                                            {{ \App\CPU\translate('Admin') }}
                                            :
                                        </h5>
                                        <h5 class="text-muted">{{ auth('admin')->user()->name }}</h5>
                                    </div>


                                </div>
                            </div>

                            <div class="col-lg-auto">
                                <div class="d-flex">
                                    <a class="btn btn-icon btn--primary rounded-circle"
                                        href="{{ route('admin.dashboard') }}">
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
                        <form action="{{ route('admin.report.profit-margin-report') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-3">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1" class="title-color"
                                            style="font-weight: bold;">{{ \App\CPU\translate('Report Type') }}</label>
                                    </div>
                                </div>
                                <div class="col-9">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1" class="title-color"
                                            style="font-weight: bold;">{{ \App\CPU\translate('Select Date Range') }}</label>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                        name="report_type" id="report_type">
                                        <option value="0" selected disabled>---{{ \App\CPU\translate('Select') }}---
                                        </option>
                                        <option value="product" {{ $reportType == 'product' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('product') }}
                                        </option>
                                        <option value="category" {{ $reportType == 'category' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('category') }}
                                        </option>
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

        

        

        @if(isset($results) && count($results) > 0)
            <div class="card">
                <div class="card-body">
            
                    <div class="row mb-3">
                        <!-- Count -->
                        <div class="col-md-6 d-flex align-items-center">
                            <span class="text-muted">
                                {{ \App\CPU\translate('Showing') }}
                                {{ $results->firstItem() }} 
                                {{ \App\CPU\translate('to') }} 
                                {{ $results->lastItem() }} 
                                {{ \App\CPU\translate('of') }} 
                                {{ $results->total() }} 
                                {{ \App\CPU\translate('entries') }}
                            </span>
                        </div>
            
                        <!-- Export Button -->
                        <div class="col-md-6 d-flex justify-content-end">
                            <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                                <i class="tio-download-to"></i>
                                {{ \App\CPU\translate('export') }}
                                <i class="tio-chevron-down"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li>
                                    <a type="submit" class="dropdown-item d-flex align-items-center gap-2"
                                        href="{{ route('admin.report.profit-margin-report-export', ['from' => $from, 'to' => $to, 'report_type' => $reportType]) }}">
                                        <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}" alt="">
                                        {{ \App\CPU\translate('Excel') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
            
                    <div class="table-responsive datatable-custom">
                        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                            style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                            <thead class="thead-light thead-50 text-capitalize">
                                @if($reportType == 'product')
                                    <tr>
                                        <th>{{ \App\CPU\translate('Branch Name') }}</th>
                                        <th>{{ \App\CPU\translate('Order ID') }}</th>
                                        <th>{{ \App\CPU\translate('SKU Code') }}</th>
                                        @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                            <th>{{\App\CPU\translate('customer')}} {{\App\CPU\translate('info')}}</th>
                                            <th>{{\App\CPU\translate('Village')}}</th>
                                            <th>{{\App\CPU\translate('Gramasathi')}}</th>
                                        @endif
                                        <th>{{ \App\CPU\translate('Product Name') }}</th>
                                        <th>{{ \App\CPU\translate('Category') }}</th>
                                        <th>{{ \App\CPU\translate('Qty') }}</th>
                                        <th>{{ \App\CPU\translate('Sale Price') }}</th>
                                        <th>{{ \App\CPU\translate('Product Discount') }}</th>
                                        <th>{{ \App\CPU\translate('Net Sale Price') }}</th>
                                        <th>{{ \App\CPU\translate('Tax Value') }}</th>
                                        <th>{{ \App\CPU\translate('Price With Tax') }}</th>
                                        <th>{{ \App\CPU\translate('Net Cost') }}</th>
                                        <th>{{ \App\CPU\translate('Gross Profit') }}</th>
                                        <th>{{ \App\CPU\translate('Profit Margin %') }}</th>
                                    </tr>
                                @else
                                    <tr>
                                        <th>{{ \App\CPU\translate('Branch Name') }}</th>
                                        @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                            <th>{{\App\CPU\translate('customer')}} {{\App\CPU\translate('info')}}</th>
                                            <th>{{\App\CPU\translate('Village')}}</th>
                                            <th>{{\App\CPU\translate('Gramasathi')}}</th>
                                        @endif
                                        <th>{{ \App\CPU\translate('Category') }}</th>
                                        <th>{{ \App\CPU\translate('Qty') }}</th>
                                        <th>{{ \App\CPU\translate('Gross Sales') }}</th>
                                        <th>{{ \App\CPU\translate('Product Discount') }}</th>
                                        <th>{{ \App\CPU\translate('Net Sales') }}</th>
                                        <th>{{ \App\CPU\translate('Tax Value') }}</th>
                                        <th>{{ \App\CPU\translate('Sales With Tax') }}</th>
                                        <th>{{ \App\CPU\translate('Cost Value') }}</th>
                                        <th>{{ \App\CPU\translate('Profit') }}</th>
                                        <th>{{ \App\CPU\translate('Profit Margin %') }}</th>
                                    </tr>
                                @endif
                            </thead>
                            <tbody>
                                @foreach ($results as $key => $details)
                                    @if($reportType === 'product')
                                        <tr>
                                            <td class="text-center">
                                                @if(isset($details->BranchName))
                                                    <span class="badge bg-success text-white">
                                                        {{ str_replace('_', ' ', $details->BranchName) }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger text-white">No Branch</span>
                                                @endif
                                            </td>
                                            <td>{{ $details->order_id }}</td>
                                            <td>{{ $details->sku_code }}</td>
                                            @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                                <td>{{ $details->customer_name ?? '-' }}<br>{{ $details->customer_phone ?? '' }}</td>
                                                <td>{{ $details->village_name ?? '-' }}</td>  {{-- Village --}}
                                                <td>{{ $details->gramsaathi_name ?? '-' }}</td>  {{-- Gramsaathi --}}
                                            @endif
                                            <td>{{ $details->product_name }}</td>
                                            <td>{{ $details->category_name }}</td>
                                            <td>{{ $details->qty }}</td>
                                            <td>{{ $details->sale_price }}</td>
                                            <td>{{ $details->discount }}</td>
                                            <td>{{ $details->net_price }}</td>
                                            <td>{{ $details->tax_value }}</td>
                                            <td>{{ $details->price_with_tax }}</td>
                                            <td>{{ $details->total_cost }}</td>
                                            <td>{{ $details->gross_profit }}</td>
                                            <td>{{ $details->profit_margin }}</td>
                                        </tr>
                                    @elseif($reportType === 'category')
                                        <tr>
                                            <td class="text-center">
                                                @if(isset($details->BranchName))
                                                    <span class="badge bg-success text-white">
                                                        {{ str_replace('_', ' ', $details->BranchName) }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger text-white">No Branch</span>
                                                @endif
                                            </td>
                                            @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                                <td>{{ $details->customer_name ?? '-' }}<br>{{ $details->customer_phone ?? '' }}</td>
                                                <td>{{ $details->village_name ?? '-' }}</td>  {{-- Village --}}
                                                <td>{{ $details->gramsaathi_name ?? '-' }}</td>  {{-- Gramsaathi --}}
                                            @endif
                                            <td>{{ $details->category_name }}</td>
                                            <td>{{ $details->total_qty }}</td>
                                            <td>{{ $details->gross_value }}</td>
                                            <td>{{ $details->discount }}</td>
                                            <td>{{ $details->net_price }}</td>
                                            <td>{{ $details->tax_value }}</td>
                                            <td>{{ $details->price_with_tax }}</td>
                                            <td>{{ $details->total_cost }}</td>
                                            <td>{{ $details->profit }}</td>
                                            <td>{{ $details->gross_profit }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
            
                    <!-- Pagination + Count -->
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div>
                            <span class="text-muted">
                                {{ \App\CPU\translate('Showing') }}
                                {{ $results->firstItem() }} 
                                {{ \App\CPU\translate('to') }} 
                                {{ $results->lastItem() }} 
                                {{ \App\CPU\translate('of') }} 
                                {{ $results->total() }} 
                                {{ \App\CPU\translate('entries') }}
                            </span>
                        </div>
                        <div>
                            {!! $results->links() !!}
                        </div>
                    </div>
            
                </div>
            </div>
            @endif



    </div>

@endsection

@push('script_2')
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
@endpush