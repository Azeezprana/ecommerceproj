@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Non Completed Orders Report'))

@push('css_or_js')

@endpush()

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Non Completed Orders Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Non Completed Orders ') }}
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
                        <form action="{{ route('branch.report.non-completed-orders-report') }}" method="post">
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
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                        name="report_id" id="report_id">
                                        <option value="0" selected disabled>---{{ \App\CPU\translate('Select') }}---
                                        </option>
                                        <option value="unpaid" {{ $reportId == 'unpaid' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('unpaid') }}
                                        </option>
                                        <option value="delivered" {{ $reportId == 'delivered' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('delivered') }}
                                        </option>
                                        <option value="returned" {{ $reportId == 'returned' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('returned') }}
                                        </option>
                                        <option value="refund" {{ $reportId == 'refund' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('refund') }}
                                        </option>
                                        <option value="cancelled" {{ $reportId == 'cancelled' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('cancelled') }}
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

        <div class="col-sm-12 col-md-12 col-lg-12 d-flex justify-content-sm-end">
            <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                <i class="tio-download-to"></i>
                {{ \App\CPU\translate('export') }}
                <i class="tio-chevron-down"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-right">
                <li>
                    <a type="submit" class="dropdown-item d-flex align-items-center gap-2"
                        href="{{ route('branch.report.non-completed-orders-report-export', ['from' => $from, 'to' => $to, 'report_id' => $reportId]) }}">
                        <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}" alt="">
                        {{ \App\CPU\translate('Excel') }}
                    </a>
                </li>
            </ul>
        </div>

        </br>

        @php
            $currency = \App\CPU\BackEndHelper::currency_symbol();
        @endphp
        
        @if(isset($orders) && count($orders) > 0)
            <div class="table-responsive datatable-custom">
                <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                       style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                    <thead>
                        @switch($reportId)
                            @case('unpaid')
                                <tr>
                                    <th>S.No</th>
                                    <th>Branch Name</th>
                                    <th>Order ID</th>
                                    <th>Customer Name</th>
                                    <th>Order Date</th>
                                    <th>Order Status</th>
                                    <th>Payment Status</th>
                                    <th>Payment Mode</th>
                                    <th>Total Amount</th>
                                    <th>Amount Paid</th>
                                    <th>Due Amount</th>
                                    <!--<th>Total Amount ({{ $currency }})</th>-->
                                    <!--<th>Amount Paid ({{ $currency }})</th>-->
                                    <!--<th>Due Amount ({{ $currency }})</th>-->
                                    <th>Delivery Address</th>
                                    <th>Contact Number</th>
                                    <th>Email ID</th>
                                    <!--<th>Remarks</th>-->
                                </tr>
                                @break
                            @case('delivered')
                                <tr>
                                    <th>S.No</th>
                                    <th>Branch Name</th>
                                    <th>Order ID</th>
                                    <th>Customer Name</th>
                                    <th>Order Date</th>
                                    <th>Delivery Date</th>
                                    <th>Delivery Status</th>
                                    <th>Payment Mode</th>
                                    <!--<th>Total Amount ({{ $currency }})</th>-->
                                    <th>Total Amount</th>
                                    <th>Delivery Address</th>
                                </tr>
                                @break
                            @case('cancelled')
                                <tr>
                                    <th>S.No</th>
                                    <th>Branch Name</th>
                                    <th>Order ID</th>
                                    <th>Customer Name</th>
                                    <th>Order Date</th>
                                    <th>Cancellation Date</th>
                                    <th>Product Name</th>
                                    <th>Quantity</th>
                                    <!--<th>Order Amount ({{ $currency }})</th>-->
                                    <th>Order Amount</th>
                                    <th>Payment Method</th>
                                    <th>Cancellation Reason</th>
                                    <th>Order Status</th>
                                    <th>Cancelled By</th>
                                </tr>
                                @break
                            @case('refund')
                                <tr>
                                    <th>S.No</th>
                                    <th>Branch Name</th>
                                    <th>Order ID</th>
                                    <th>Customer Name</th>
                                    <th>Product Name</th>
                                    <th>Product SKU</th>
                                    <th>Order Date</th>
                                    <th>Refund Date</th>
                                    <th>Order Status</th>
                                    <th>Refund Status</th>
                                    <th>Payment Mode</th>
                                    <th>Total Amount</th>
                                    <th>Refund Amount</th>
                                    <!--<th>Total Amount ({{ $currency }})</th>-->
                                    <!--<th>Refund Amount ({{ $currency }})</th>-->
                                    <th>Refund Reason</th>
                                    <th>Contact Number</th>
                                    <th>Email ID</th>
                                </tr>
                                @break
                            @case('returned')
                                <tr>
                                    <th>S.No</th>
                                    <th>Branch Name</th>
                                    <th>Order ID</th>
                                    <th>Customer Name</th>
                                    <th>Product Name</th>
                                    <th>Product SKU</th>
                                    <th>Return Reason</th>
                                    <th>Return Date</th>
                                    <th>Order Date</th>
                                    <th>Refund Status</th>
                                    <th>Quantity Returned</th>
                                    <th>Payment Method</th>
                                    <th>Order Amount</th>
                                    <th>Refund Amount</th>
                                    <!--<th>Order Amount ({{ $currency }})</th>-->
                                    <!--<th>Refund Amount ({{ $currency }})</th>-->
                                    <th>Return Status</th>
                                </tr>
                                @break
                        @endswitch
                    </thead>
        
                    <tbody>
                        @foreach($orders as $index => $sale)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="text-center">
                                    @if(isset($sale) && $sale->BranchName)
                                        <span class="badge bg-success text-white">
                                            {{ str_replace('_', ' ', $sale->BranchName) }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">No Branch</span>
                                    @endif
                                </td>
                                @switch($reportId)
                                    @case('unpaid')
                                    
                                        <td>{{ $sale->OrderID }}</td>
                                        <td>{{ $sale->CustomerName }}</td>
                                        <td>{{ $sale->OrderDate }}</td>
                                        <td>{{ $sale->OrderStatus }}</td>
                                        <td>{{ $sale->PaymentStatus }}</td>
                                        <td>{{ $sale->paymentMode }}</td>
                                        <td>{{ number_format($sale->TotalAmt, 2) }}</td>
                                        <td>{{ number_format($sale->AmtPaid, 2) }}</td>
                                        <td>{{ number_format($sale->DueAmt, 2) }}</td>
                                        <td>{{ $sale->DeliveryAddress }}</td>
                                        <td>{{ $sale->contactNo }}</td>
                                        <td>{{ $sale->emailId }}</td>
                                        <!--<td>{{ $sale->remarks }}</td>-->
                                        @break
                                    @case('delivered')
                                        <td>{{ $sale->OrderID }}</td>
                                        <td>{{ $sale->CustomerName }}</td>
                                        <td>{{ $sale->OrderDate }}</td>
                                        <td>{{ $sale->DeliDate }}</td>
                                        <td>{{ $sale->DeliveryStatus }}</td>
                                        <td>{{ $sale->paymentMode }}</td>
                                        <!--<td>{{ $currency }}{{ $sale->TotalAmt }}</td>-->
                                        <td>{{ number_format($sale->TotalAmt, 2) }}</td>
                                        <td>{{ $sale->DeliveryAddress }}</td>
                                        @break
                                    @case('cancelled')
                                        <td>{{ $sale->OrderID }}</td>
                                        <td>{{ $sale->CustomerName }}</td>
                                        <td>{{ $sale->OrderDate }}</td>
                                        <td>{{ $sale->CancelDate }}</td>
                                        <td>{{ $sale->productName }}</td>
                                        <td>{{ $sale->Qty }}</td>
                                        <td>{{ number_format($sale->OrderAmt, 2) }}</td>
                                        <td>{{ $sale->paymentMode }}</td>
                                        <td style="min-width: 400px; max-width: 600px; word-break: break-word; white-space: normal; line-height: 1.5;">{{ $sale->cancelReason }}</td>
                                        <td>{{ $sale->orderStatus }}</td>
                                        <td>
                                            @php
                                                $cancelledBy = $sale->cancelledBy ? json_decode($sale->cancelledBy, true) : null;
                                            @endphp

                                            @if($cancelledBy)
                                                <div>{{ $cancelledBy['role'] ?? '' }} ({{ $cancelledBy['name'] ?? '' }})</div>
                                                @if(!empty($cancelledBy['email']))
                                                    <div class="text-success font-weight-bold">{{ $cancelledBy['email'] }}</div>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        @break
                                    @case('refund')
                                        <td>{{ $sale->OrderID }}</td>
                                        <td>{{ $sale->CustomerName }}</td>
                                        <td>{{ $sale->productName }}</td>
                                        <td>{{ $sale->productID }}</td>
                                        <td>{{ $sale->orderDate }}</td>
                                        <td>{{ $sale->refundDate }}</td>
                                        <td>{{ $sale->orderStatus }}</td>
                                        <td>{{ $sale->refundStatus }}</td>
                                        <td>{{ $sale->paymentMode }}</td>
                                        <td>{{ number_format($sale->TotalAmt, 2) }}</td>
                                        <td>{{ number_format($sale->RefundAmt, 2) }}</td>
                                        <td style="min-width: 400px; max-width: 600px; word-break: break-word; white-space: normal; line-height: 1.5;">{{ $sale->refundReason }}</td>
                                        <td>{{ $sale->contactNo }}</td>
                                        <td>{{ $sale->emailId }}</td>
                                        @break
                                    @case('returned')
                                        <td>{{ $sale->OrderID }}</td>
                                        <td>{{ $sale->CustomerName }}</td>
                                        <td>{{ $sale->productName }}</td>
                                        <td>{{ $sale->productSKU }}</td>
                                        <td style="min-width: 400px; max-width: 600px; word-break: break-word; white-space: normal; line-height: 1.5;">{{ $sale->refundReason }}</td>
                                        <td>{{ $sale->returnDate }}</td>
                                        <td>{{ $sale->OrderDate }}</td>
                                        <td>{{ $sale->RefundStatus }}</td>
                                        <td>{{ $sale->QuantityReturned }}</td>
                                        <td>{{ $sale->paymentMode }}</td>
                                        <!--<td>{{ $currency }}{{ $sale->OrderAmount }}</td>-->
                                        <!--<td>{{ $currency }}{{ $sale->RefundAmount }}</td>-->
                                        <td>{{ number_format($sale->OrderAmount, 2) }}</td>
                                        <td>{{ number_format($sale->RefundAmount, 2) }}</td>
                                        <td>{{ $sale->returnStatus }}</td>
                                        @break
                                @endswitch
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        
            <div class="table-responsive mt-4">
                <div class="d-flex justify-content-lg-end">
                    {!! $orders->links() !!}
                </div>
            </div>
        @endif


    </div>

@endsection
@push('script_2')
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
            const reportType = document.getElementById('report_id');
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