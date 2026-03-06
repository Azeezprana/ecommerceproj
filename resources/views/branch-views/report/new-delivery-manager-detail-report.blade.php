@extends('layouts.back-end.app-branch')


@section('title', \App\CPU\translate('Delivery Detail Report'))

@push('css_or_js')
@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Delivery Manager Detail Report') }}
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
                                        {{ \App\CPU\translate('Manager Detail Report') }} {{ \App\CPU\translate('Overview') }}</h1>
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
                        <form action="{{ route('branch.report.delivery-manager-detail-report') }}" method="post">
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
                                                {{ $dm['f_name']??'' }}{{ ' ' }}{{ $dm['l_name']??'' }}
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


                        <!--<div class="col-md-12 pt-4">-->
                        <!--    <div class="report--data">-->
                        <!--        <div class="row g-3">-->
                        <!--            <div class="col-sm-4">-->
                        <!--                <div class="order--card h-100">-->
                        <!--                    <div class="d-flex justify-content-between align-items-center">-->
                        <!--                        <h6-->
                        <!--                            class="card-subtitle d-flex justify-content-between m-0 align-items-center">-->
                        <!--                            <span>{{ \App\CPU\translate('total orders') }}</span>-->
                        <!--                        </h6>-->
                        <!--                        <span class="card-title text-success"-->
                        <!--                            id="order_count">{{ count($orders) }}</span>-->
                        <!--                    </div>-->
                        <!--                </div>-->

                        <!--            </div>-->
                        <!--            <div class="col-sm-4">-->
                        <!--                <div class="order--card h-100">-->
                        <!--                    <div class="d-flex justify-content-between align-items-center">-->
                        <!--                        <h6-->
                        <!--                            class="card-subtitle d-flex justify-content-between m-0 align-items-center">-->
                        <!--                            <span>{{ \App\CPU\translate('total item qty') }}</span>-->
                        <!--                        </h6>-->
                        <!--                        <span class="card-title text-success"-->
                        <!--                            id="item_count">{{ $total_qty }}</span>-->
                        <!--                    </div>-->
                        <!--                </div>-->
                        <!--            </div>-->
                        <!--            <div class="col-sm-4">-->
                        <!--                <div class="order--card h-100">-->
                        <!--                    <div class="d-flex justify-content-between align-items-center">-->
                        <!--                        <h6-->
                        <!--                            class="card-subtitle d-flex justify-content-between m-0 align-items-center">-->
                        <!--                            <span>{{ \App\CPU\translate('total amount') }}</span>-->
                        <!--                        </h6>-->
                        <!--                        <span class="card-title text-success"-->
                        <!--                            id="order_amount">{{ \App\CPU\Helpers::set_symbol($total_sold) }}</span>-->
                        <!--                    </div>-->
                        <!--                </div>-->
                        <!--            </div>-->
                        <!--        </div>-->
                        <!--    </div>-->
                        <!--</div>-->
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
                                href="{{ route('branch.report.delivery-manager-detail-report-export', ['from' => $from, 'to' => $to, 'delivery_man_id' => $delivery_man_id]) }}">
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
                <!--<thead class="thead-light thead-50 text-capitalize">-->
                <thead class="thead thead-50 text-capitalize"  style="background-color: var(--c1);color: #fff;">
                    <tr>
                        <th class="">{{ \App\CPU\translate('SL') }}</th>
                        <th>{{ \App\CPU\translate('order_date') }}</th>
                        <th>{{ \App\CPU\translate('branch_name') }}</th>
                        <th>{{ \App\CPU\translate('order_type') }}</th>
                        <th>{{ \App\CPU\translate('delivery_date') }}</th>
                        <th>{{ \App\CPU\translate('slot_timings') }}</th>
                        <th>{{ \App\CPU\translate('order_id') }}</th>
                        <th>{{ \App\CPU\translate('order_status') }}</th>
                        <th>{{ \App\CPU\translate('payment_status') }}</th>
                        <th>{{ \App\CPU\translate('sku_code') }}</th>
                        <th>{{ \App\CPU\translate('sku_long_name') }}</th>
                        <th>{{ \App\CPU\translate('sold_qty') }}</th>
                        <th>{{ \App\CPU\translate('sale_price') }}</th>
                        <th>{{ \App\CPU\translate('smoke_&_termiric') }}</th>
                        <th>{{ \App\CPU\translate('delivery_charges') }}</th>
                        <th>{{ \App\CPU\translate('discount_amount') }}</th>
                        <th>{{ \App\CPU\translate('net_sales') }}</th>
                        <th>{{ \App\CPU\translate('customer_name') }}</th>
                        <th>{{ \App\CPU\translate('customer_mobile') }}</th>
                        <th>{{ \App\CPU\translate('customer_type') }}</th>
                        <th>{{ \App\CPU\translate('payment_mode') }}</th>
                        <th>{{ \App\CPU\translate('Amount_received') }}</th>
                        <th>{{ \App\CPU\translate('rider_name') }}</th>
                         <th>{{ \App\CPU\translate('delivery_date') }}</th>
                        <th>{{ \App\CPU\translate('delivery_completed_date') }}</th>
                        <th>{{ \App\CPU\translate('Completed') }}</th>
                        <th>{{ \App\CPU\translate('Delay') }}</th>
                    </tr>
                </thead>
                <tbody style='background: white;'>
                    @foreach ($order_data as $key => $detail)
                        @php
                            // Fetch related records only once
                            $orderDetails = App\Model\OrderDetail::where('order_id', $detail->id)->get();
                            $branch = App\Model\Branch::where('id', $detail->branch_id)->first();
                            $timeSlot = App\Model\TimeSlot::where('id', $detail->time_slot_id)->first();
                            $user = App\User::where('id', $detail->customer_id)->first();
                            $deliveryMan = App\Model\DeliveryMan::where('id', $detail->delivery_man_id)->first();
                
                            // Prepare formatted dates and times
                            $createdAt = \Carbon\Carbon::parse($detail->created_at);
                            $deliveryCompletedDate = \Carbon\Carbon::parse($detail->delivery_completed_date);
                            $outForDeliveryDate = \Carbon\Carbon::parse($detail->out_for_delivery_date);
                
                            $slotTimings = $timeSlot 
                                ? \Carbon\Carbon::parse($timeSlot->start_time)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($timeSlot->end_time)->format('h:i A') 
                                : '';
                                
                            $slotEndTime = isset($timeSlot->end_time) ? \Carbon\Carbon::parse($timeSlot->end_time)->format('H:i') : null;
                            $slotStartTime = isset($timeSlot->start_time) ? \Carbon\Carbon::parse($timeSlot->start_time)->format('H:i') : null;
                
                            $codes = $orderDetails->map(function($od) {
                                $productDetails = json_decode($od->product_details, true);
                                return $productDetails['code'] ?? '';
                            })->filter()->implode(', ');
                
                            $skuNames = $orderDetails->map(function($od) {
                                $productDetails = json_decode($od->product_details, true);
                                return $productDetails['name'] ?? '';
                            })->filter()->implode(', ');
                
                            $quantities = $orderDetails->pluck('qty')->implode(', ');
                
                            $salePrices = $orderDetails->map(function($od) {
                                $price = $od->price ?? 0;
                                $qty = $od->qty ?? 0;
                                $tax = $od->tax ?? 0;
                                $discount = $od->discount ?? 0;
                                return \App\CPU\Helpers::set_symbol(($price * $qty) + $tax - $discount);
                            })->implode(', ');
                
                            $totalPrice = $orderDetails->sum(function($od) {
                                 if (!empty($od->parent_code)) {
                                    $price = $od->price ?? 0;
                                    $qty = $od->qty ?? 0;
                                    $tax = $od->tax ?? 0;
                                    $discount = $od->discount ?? 0;
                                    return ($price * $qty) + $tax - $discount;
                                }
                                return 0;
                            });
                
                            $formattedTotalPrice = \App\CPU\Helpers::set_symbol($totalPrice);
                
                            $customerName = $user ? strtoupper($user->f_name) . ' ' . strtoupper($user->l_name) : '';
                            $mobileNumber = $user->phone ?? '';
                            $riderName = $deliveryMan ? strtoupper($deliveryMan->f_name) . ' ' . strtoupper($deliveryMan->l_name) : '3PL';
                
                            $diffInMinutes = $outForDeliveryDate->diffInMinutes($deliveryCompletedDate);
                        @endphp
                
                        <tr>
                            <td>{{ $order_data->firstItem() + $key }}</td>
                            <td>
                                <div>
                                    <div>{{ $createdAt->format('d M Y') }}</div>
                                    <div>{{ $createdAt->format('H:i A') }}</div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-soft-info">{{ $branch->name ?? 'Unknown' }}</span>
                            </td>
                            <td>Online</td>
                            <td>
                                <div>{{ $deliveryCompletedDate->format('d M Y') }}</div>
                                <div>{{ $deliveryCompletedDate->format('H:i:s A') }}</div>
                            </td>
                            <td>{{ $slotTimings }}</td>
                            <td>
                                <a href="{{ route('branch.orders.details', ['id' => $detail->id]) }}">{{ $detail->id }}</a>
                            </td>
                            <td class="text-center text-capitalize">
                                @php
                                    $statusClasses = [
                                        'pending' => 'badge-soft-info',
                                        'processing' => 'badge-soft-warning',
                                        'out_for_delivery' => 'badge-soft-warning',
                                        'confirmed' => 'badge-soft-success',
                                        'failed' => 'badge-danger',
                                        'delivered' => 'badge-soft-success'
                                    ];
                                @endphp
                                <span class="badge {{ $statusClasses[$detail->order_status] ?? 'badge-soft-danger' }} fz-12">
                                    {{ \App\CPU\translate($detail->order_status) }}
                                </span>
                            </td>
                            <td class="text-right">
                                @if($detail->payment_status === 'paid')
                                    <span class="badge text-success fz-12 px-0">{{ \App\CPU\translate('paid') }}</span>
                                @else
                                    <span class="badge text-danger fz-12 px-0">{{ \App\CPU\translate('unpaid') }}</span>
                                @endif
                            </td>
                            <td>{{ $codes }}</td>
                            <td>{{ $skuNames }}</td>
                            <td>{{ $quantities }}</td>
                            <td>{{ $salePrices }}</td>
                            <td>{{ $formattedTotalPrice }}</td>
                            <td>{{ \App\CPU\Helpers::set_symbol($detail->shipping_cost) }}</td>
                            <td>{{ \App\CPU\Helpers::set_symbol($detail->discount_amount) }}</td>
                            <td>{{ \App\CPU\Helpers::set_symbol($detail->order_amount) }}</td>
                            <td><b>{{ $customerName }}</b></td>
                            <td><b>{{ $mobileNumber }}</b></td>
                            <td>APP</td>
                            <td><span class="badge badge-soft-info">{{ $detail->payment_method }}</span></td>
                            <td>{{ \App\CPU\Helpers::set_symbol($detail->order_amount) }}</td>
                            <td>
                                <label class="badge badge-soft-primary">{{ $riderName }}</label>
                            </td>
                            <td>
                                <div>{{ $outForDeliveryDate->format('d M Y') }}</div>
                                <div>{{ $outForDeliveryDate->format('H:i:s A') }}</div>
                            </td>
                            <td>
                                <div>{{ $deliveryCompletedDate->format('d M Y') }}</div>
                                <div>{{ $deliveryCompletedDate->format('H:i:s A') }}</div>
                            </td>
                            <td>
                                <span class="badge badge-soft-primary">{{ $diffInMinutes }} min</span>
                            </td>
                            <td>
                                <?php
                                $delayMessage = '';
                                
                                if ($deliveryCompletedDate && $slotEndTime && $slotStartTime) {
                                    try {
                                        // Convert slot start and end time to Carbon instances on the same day as delivery
                                        $slotStartDateTime = Carbon\Carbon::parse($deliveryCompletedDate->format('Y-m-d') . ' ' . $slotStartTime);
                                        $slotEndDateTime = Carbon\Carbon::parse($deliveryCompletedDate->format('Y-m-d') . ' ' . $slotEndTime);
                                        
                                        // Compare with actual delivery time
                                        if ($deliveryCompletedDate->greaterThan($slotEndDateTime)) {
                                            $delayMinutes = $deliveryCompletedDate->diffInMinutes($slotEndDateTime);
                                            $delayMessage = "The delivery was late by " . gmdate("H:i", $delayMinutes * 60) . " (hh:mm).";
                                            echo "<span class='badge text-danger fz-12 px-0'>$delayMessage</span>";
                                        } elseif ($deliveryCompletedDate->lessThan($slotStartDateTime)) {
                                            $delayMinutes = $deliveryCompletedDate->diffInMinutes($slotStartDateTime);
                                            $delayMessage = "The delivery was early by " . gmdate("H:i", $delayMinutes * 60) . " (hh:mm).";
                                            echo "<span class='badge text-success fz-12 px-0'>$delayMessage</span>";
                                        } else {
                                            $delayMessage = "The delivery was on time.";
                                            echo "<span class='badge text-success fz-12 px-0'>$delayMessage</span>";
                                        }
                                    } catch (\Exception $ex) {
                                        $delayMessage = "Error calculating delay: " . $ex->getMessage();
                                        echo "<span class='badge text-danger fz-12 px-0'>$delayMessage</span>";
                                    }
                                } else {
                                    $delayMessage = "Delivery time or slot timing is missing.";
                                    echo "<span class='badge text-danger fz-12 px-0'>$delayMessage</span>";
                                }
                                
                                
                                ?>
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
                <img class="mb-3 w-120px" src="{{ asset('public/assets/branch/svg/illustrations/sorry.svg') }}"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- Table -->
    </div>

@endsection
