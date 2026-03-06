@extends('layouts.back-end.app-branch')


@section('title', \App\CPU\translate('Delivery Report'))

@push('css_or_js')

@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Delivery Manager Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Delivery ') }}
                                        {{ \App\CPU\translate('Manager Report') }} {{ \App\CPU\translate('Overview') }}</h1>
                                </div>

                                <div class="row align-items-center">
                                    <div class="d-flex col-auto">
                                        <h5 class="text-muted {{ Session::get('direction') === 'rtl' ? 'ml-1' : 'mr-1' }}">
                                            {{ \App\CPU\translate('Admin') }}
                                            :</h5>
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
                        <form action="{{ route('branch.report.delivery-manager-report') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1"
                                            class="title-color">{{ \App\CPU\translate('Show data by date range') }}</label>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <?php
                                   
                                    $delivery_man = \App\Model\DeliveryMan::where('is_active', 1)->get();
                                    ?>
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                        name="delivery_man_id" id="delivery_man_id">
                                        <option value="0" selected disabled>{{ \App\CPU\translate('Select Delivery Person') }}
                                        </option>
                                        <option value="all" {{ $delivery_man_id == 'all' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('all') }}
                                        </option>
                                        @foreach ($delivery_man as $dm)
                                            <option value="{{ $dm['id'] }}"
                                                {{ $dm['id'] == $delivery_man_id ? 'selected' : '' }}>
                                                {{ $dm['f_name'] }}{{ ' ' }}{{ $dm['l_name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-3">
                                        <input type="date" value="{{ $from }}" name="from" id="from_date"
                                            class="form-control" required>

                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-3">
                                        <input type="date" name="to" value="{{ $to }}" id="to_date"
                                            class="form-control" required>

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


                        <div class="col-md-12 pt-4">
                            <div class="report--data">
                                <div class="row g-3">
                                    <div class="col-sm-4">
                                        <div class="order--card h-100">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6
                                                    class="card-subtitle d-flex justify-content-between m-0 align-items-center">
                                                    <span>{{ \App\CPU\translate('total orders') }}</span>
                                                </h6>
                                                <span class="card-title text-success"
                                                    id="order_count">{{ $order_data->total() }}</span>
                                            </div>
                                        </div>

                                    </div>
                                    <div class="col-sm-4">
                                        <div class="order--card h-100">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6
                                                    class="card-subtitle d-flex justify-content-between m-0 align-items-center">
                                                    <span>{{ \App\CPU\translate('total item qty') }}</span>
                                                </h6>
                                                <span class="card-title text-success"
                                                    id="item_count">{{ $total_qty }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="order--card h-100">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6
                                                    class="card-subtitle d-flex justify-content-between m-0 align-items-center">
                                                    <span>{{ \App\CPU\translate('total amount') }}</span>
                                                </h6>
                                                <span class="card-title text-success"
                                                    id="order_amount">{{ \App\CPU\Helpers::set_symbol($total_sold) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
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
                                href="{{ route('branch.report.delivery-manager-report-export', ['from' => $from, 'to' => $to, 'delivery_man_id' => $delivery_man_id]) }}">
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
                        <th>{{ \App\CPU\translate('order_date') }}</th>
                        <th>{{ \App\CPU\translate('order_type') }}</th>
                        <th>{{ \App\CPU\translate('delivery_date_time') }}</th>
                        <th>{{ \App\CPU\translate('slot_time') }}</th>
                        <th>{{ \App\CPU\translate('order_id') }}</th>
                        <th>{{ \App\CPU\translate('order_status') }}</th>
                        <th>{{ \App\CPU\translate('payment_status') }}</th>
                        <th>{{ \App\CPU\translate('product_codes') }}</th>
                        <th>{{ \App\CPU\translate('product_names') }}</th>
                        <th>{{ \App\CPU\translate('quantities') }}</th>
                        <th>{{ \App\CPU\translate('sale_prices') }}</th>
                        <th>{{ \App\CPU\translate('platform_charges') }}</th>
                        <th>{{ \App\CPU\translate('total_price') }}</th>
                        <th>{{ \App\CPU\translate('shipping_cost') }}</th>
                        <th>{{ \App\CPU\translate('discount_amount') }}</th>
                        <th>{{ \App\CPU\translate('order_amount') }}</th>
                        <th>{{ \App\CPU\translate('customer_name') }}</th>
                        <th>{{ \App\CPU\translate('customer_mobile') }}</th>
                        <th>{{ \App\CPU\translate('customer_type') }}</th>
                        <th>{{ \App\CPU\translate('payment_method') }}</th>
                        <th>{{ \App\CPU\translate('amount_received') }}</th>
                        <th>{{ \App\CPU\translate('delivery_man') }}</th>
                        <th>{{ \App\CPU\translate('out_for_delivery_time') }}</th>
                        <th>{{ \App\CPU\translate('delivery_completed_time') }}</th>
                        <th>{{ \App\CPU\translate('completed_in') }}</th>
                        <th>{{ \App\CPU\translate('delivery_status_comment') }}</th>
                    </tr>
                </thead>
                <tbody style="background:white;">
                    @foreach($transformed_orders as $key => $data)
                    <tr>
                        <td>{{ $order_data->firstItem() + $key }}</td>
                        <td class="text-center">
                            @if(isset($data['branch_name']) && $data['branch_name'])
                                <span class="badge bg-success text-white">
                                    {{ str_replace('_', ' ', $data['branch_name']) }}
                                </span>
                            @else
                                <span class="badge bg-danger text-white">No Branch</span>
                            @endif
                        </td>
                        <td>{{ $data['createdAt']->format('d M Y') }} <br> {{ $data['createdAt']->format('H:i A') }}</td>
                        <td>{{ $data['orderType'] }}</td>
                        <td>{{ $data['deliveryCompletedDate']->format('d M Y H:i:s A') }}</td>
                        <td>{{ $data['slotDisplay'] }}</td>
                        <td><a href="{{ route('admin.orders.details', ['id' => $data['order']->id]) }}">{{ $data['order']->id }}</a></td>
                        <td>{{ \App\CPU\translate($data['order']->order_status) }}</td>
                        <td>{{ \App\CPU\translate($data['order']->payment_status) }}</td>
                        <td>{{ $data['codes'] }}</td>
                        <td>
                            @php
                                $skuList = is_array($data['skuNames']) ? $data['skuNames'] : explode(',', $data['skuNames']);
                            @endphp
                        
                            @foreach($skuList as $index => $sku)
                                {{ trim($sku) }}@if($index !== count($skuList) - 1),@endif<br>
                            @endforeach
                        </td>
                        <td>{{ $data['quantities'] }}</td>
                        <td>{{ $data['salePrices'] }}</td>
                        <td>{{ \App\CPU\Helpers::set_symbol($data['order']->platform_charges) }}</td>
                        <td>{{ $data['formattedTotalPrice'] }}</td>
                        <td>{{ \App\CPU\Helpers::set_symbol($data['order']->shipping_cost) }}</td>
                        <td>{{ \App\CPU\Helpers::set_symbol($data['order']->discount_amount) }}</td>
                        <td>{{ \App\CPU\Helpers::set_symbol($data['order']->order_amount) }}</td>
                        <td>{{ $data['customerName'] }}</td>
                        <td>{{ $data['mobileNumber'] }}</td>
                        <td>APP</td>
                        <td>{{ $data['order']->payment_method }}</td>
                        <td>{{ \App\CPU\Helpers::set_symbol($data['order']->order_amount) }}</td>
                        <td>{{ $data['riderName'] }}</td>
                        <td>{{ $data['outForDeliveryDate']->format('d M Y H:i:s A') }}</td>
                        <td>{{ $data['deliveryCompletedDate']->format('d M Y H:i:s A') }}</td>
                        <td>{{ $data['diffInMinutes'] }} min</td>
                        <td>{{ $data['delayMessage'] }}</td>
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
                <img class="mb-3 w-120px" src="{{ asset('public/assets/branch/svg/illustrations/sorry.svg') }}"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- Table -->
    </div>

@endsection
