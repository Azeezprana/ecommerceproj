@extends('layouts.back-end.app')


@section('title', \App\CPU\translate('Order Detail Report'))

@push('css_or_js')

@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Order Detail Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Order ') }}
                                        {{ \App\CPU\translate('Detail ') }} {{ \App\CPU\translate('Report') }}</h1>
                                </div>

                                <div class="row align-items-center">
                                    <div class="d-flex col-auto">
                                        <h5 class="text-muted {{ Session::get('direction') === 'rtl' ? 'ml-1' : 'mr-1' }}">
                                            {{ \App\CPU\translate('Admin') }}
                                            :</h5>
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
                        <form action="{{ route('admin.report.order-detail-report') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1"
                                            class="title-color">{{ \App\CPU\translate('Show data by date range') }}</label>
                                    </div>
                                </div>
                                
                                <div class="col-sm-6 col-lg-4">
                                    <div class="mb-3">
                                        <input type="date" value="{{ $from }}" name="from" id="from_date"
                                            class="form-control" required>

                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="mb-3">
                                        <input type="date" name="to" value="{{ $to }}" id="to_date"
                                            class="form-control" required>

                                    </div>
                                </div>
                                <div class="col-lg-4">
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
                                href="{{ route('admin.report.order-detail-report-export', ['from' => $from, 'to' => $to]) }}">
                                <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}"
                                    alt="">
                                {{ \App\CPU\translate('Excel') }}
                            </a>
                        </li>
                    </ul>
                </div>
                </br>
        <!-- Table -->
        <div class="table-responsive datatable-custom">
            <table
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead thead-50 text-capitalize" style="background-color: var(--c1);color: #fff;">
                    <tr>
                        <th>{{ \App\CPU\translate('SL') }}</th>
                        <th>{{ \App\CPU\translate('Branch Name') }}</th>
                        <th>{{ \App\CPU\translate('Order ID') }}</th>
                        <th>{{ \App\CPU\translate('Order Date') }}</th>
                        <th>{{ \App\CPU\translate('Customer Name') }}</th>
                        @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                        <th>{{ \App\CPU\translate('Membership ID') }}</th>
                        @endif
                        <th>{{ \App\CPU\translate('Email') }}</th>
                        <th>{{ \App\CPU\translate('Phone') }}</th>
                        <th>{{ \App\CPU\translate('Product Code') }}</th>
                        <th>{{ \App\CPU\translate('Product Name') }}</th>
                        <th>{{ \App\CPU\translate('Category Name') }}</th>
                        <th>{{ \App\CPU\translate('Quantity') }}</th>
                        <th>{{ \App\CPU\translate('Sale Price') }}</th>
                        <th>{{ \App\CPU\translate('Product Discount') }}</th>
                        <th>{{ \App\CPU\translate('Item Value') }}</th>
                        <th>{{ \App\CPU\translate('Coupon Code') }}</th>
                        <th>{{ \App\CPU\translate('Coupon Discount') }}</th>
                        <th>{{ \App\CPU\translate('Delivery Charge') }}</th>
                        <th>{{ \App\CPU\translate('Tax') }}</th>
                        <th>{{ \App\CPU\translate('Order Amount') }}</th>
                        <th>{{ \App\CPU\translate('Wallet Payment mode') }}</th>
                        <th>{{ \App\CPU\translate('Partial Amount') }}</th>
                        <th>{{ \App\CPU\translate('Payment Method') }}</th>
                        <th>{{ \App\CPU\translate('Status') }}</th>
                        <th>{{ \App\CPU\translate('Cancelled By') }}</th>
                        
                    </tr>
                </thead>
                <tbody style="background:white;">
                    @foreach ($order_data as $key => $detail)
                        <tr>
                            <td>{{ $order_data->firstItem() + $key }}</td>
                            <td class="text-center">
                                @if(isset($detail->BranchName))
                                    <span class="badge bg-success text-white">
                                        {{ str_replace('_', ' ', $detail->BranchName) }}
                                    </span>
                                @else
                                    <span class="badge bg-danger text-white">No Branch</span>
                                @endif
                            </td>
                            <td>{{ $detail->order_id }}</td>
                            <td>{{ date('d M Y h:i A', strtotime($detail->order_date)) }}</td>
                            <td>{{ $detail->customer_name }}</td>
                            @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                            <td>{{ $detail->prompt_membership_id }}</td>
                            @endif
                            <td>{{ $detail->email }}</td>
                            <td>{{ $detail->phone }}</td>
                            <td>{{ $detail->product_code }}</td>
                            <td>{{ $detail->product_name }}</td>
                            <td>{{ $detail->category_id }}</td>
                            <td>{{ $detail->qty }}</td>
                            <td>{{ number_format($detail->sale_price,2) }}</td>
                            <td>{{ number_format($detail->discount,2) }}</td>
                            <td>{{ number_format($detail->item_value,2) }}</td>
                            <td>{{ !empty($detail->coupon_code) && $detail->coupon_code != 0 ? $detail->coupon_code : '' }}</td>
                            <td>{{ number_format($detail->coupon_discount,2) }}</td>
                            <td>{{ number_format($detail->shipping_cost,2) }}</td>
                            <td>{{ number_format($detail->tax,2) }}</td>
                            <td>{{ number_format($detail->order_amount_calc,2) }}</td>
                            <td>{{ number_format($detail->wallet,2) }}</td>
                            <td>{{ number_format($detail->partial_amount,2) }}</td>
                            <td>{{ $detail->Payment_Method }}</td>
                            <td>{{ $detail->Status }}</td>
                            <td>
                                @php
                                    $cancelledBy = $detail->cancelledBy ? json_decode($detail->cancelledBy, true) : null;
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
                        </tr>
                    @endforeach
                </tbody>

            </table>
        </div>
        <!-- End Table -->
        <div class="table-responsive mt-4">
            <div class="d-flex justify-content-lg-end">
                <!-- Pagination -->
                {!! $order_data->links() !!}

            </div>
        </div>
        <!-- End Pagination -->
        @if (count($order_data) === 0)
            <div class="text-center p-4">
                <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- Table -->
    </div>

@endsection
