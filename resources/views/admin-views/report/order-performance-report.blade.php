@extends('layouts.back-end.app')


@section('title', \App\CPU\translate('Order Performance Report'))

@push('css_or_js')
    <style>
        .order-table {
            display: none;
        }
        .show-table .order-table {
            display: table;
        }
    </style>
@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Order Performance Report') }}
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
                                        {{ \App\CPU\translate('Performance ') }} {{ \App\CPU\translate('Report') }}</h1>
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
                        <form action="{{ route('admin.report.order-performance-report') }}" method="post" id="dateForm">
                            @csrf
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-2 d-flex">
                                        <label class="title-color">{{ \App\CPU\translate('Show data by date range') }}</label>
                                    </div>
                                </div>

                                {{-- Start Date --}}
                                <div class="col-sm-6 col-lg-4">
                                    <div class="mb-3">
                                        <input type="date"
                                            name="from"
                                            id="from_date"
                                            value="{{ $from }}"
                                            class="form-control"
                                            max="{{ date('Y-m-d') }}" {{-- no future date --}}
                                            onkeydown="return false"  {{-- disables typing --}}
                                            onpaste="return false"
                                            required>
                                    </div>
                                </div>

                                {{-- End Date --}}
                                <div class="col-sm-6 col-lg-4">
                                    <div class="mb-3">
                                        <input type="date"
                                            name="to"
                                            id="to_date"
                                            value="{{ $to }}"
                                            class="form-control"
                                            max="{{ date('Y-m-d') }}" {{-- no future date --}}
                                            onkeydown="return false"  {{-- disables typing --}}
                                            onpaste="return false"
                                            required>
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <div class="mb-3">
                                        <button type="submit" class="btn btn--primary btn-block">
                                            {{ \App\CPU\translate('Show') }}
                                        </button>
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
                                href="{{ route('admin.report.order-performance-report-export', [
                                        'from' => $from ?? '',
                                        'to'   => $to ?? ''
                                ]) }}">
                                <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}"
                                    alt="">
                                {{ \App\CPU\translate('Excel') }}
                            </a>
                        </li>
                    </ul>
                </div>
                </br>
        <!-- Table -->
        <div class="table-responsive datatable-custom show-table @if(!$order_data) order-table @endif">
            <table
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead thead-50 text-capitalize" style="background-color: var(--c1);color: #fff;">
                    <tr>
                        <th>{{ \App\CPU\translate('SL') }}</th>
                        <th>{{ \App\CPU\translate('Branch Name') }}</th>
                        <th>{{ \App\CPU\translate('Order ID') }}</th>
                        <th>{{ \App\CPU\translate('Customer Name') }}</th>
                        <th>{{ \App\CPU\translate('Customer Phone') }}</th>
                        <th>{{ \App\CPU\translate('Order Date') }}</th>
                        <th>{{ \App\CPU\translate('Order Type') }}</th>
                        <th>{{ \App\CPU\translate('Delivery Date') }}</th>
                        <th>{{ \App\CPU\translate('Time Slot') }}</th>
                        <th>{{ \App\CPU\translate('Product Discount') }}</th>
                        <th>{{ \App\CPU\translate('Coupon Discount') }}</th>
                        <th>{{ \App\CPU\translate('Tax') }}</th>
                        <th>{{ \App\CPU\translate('Order Amount') }}</th>
                        <th>{{ \App\CPU\translate('Platform charges') }}</th>
                        <th>{{ \App\CPU\translate('Payment Mode') }}</th>
                        <th>{{ \App\CPU\translate('Payment Status') }}</th>
                        <th>{{ \App\CPU\translate('Order Status') }}</th>
                        <th>{{ \App\CPU\translate('Picker Name') }}</th>
                        <th>{{ \App\CPU\translate('Delivery Man Name') }}</th>
                        <th>{{ \App\CPU\translate('Picker Assigned Time') }}</th>
                        <th>{{ \App\CPU\translate('Picking Completed Time') }}</th>
                        <th>{{ \App\CPU\translate('Out for Delivery Time') }}</th>
                        <th>{{ \App\CPU\translate('Delivery Started Time') }}</th>
                        <th>{{ \App\CPU\translate('Delivery Completed Time') }}</th>
                        <th>{{ \App\CPU\translate('Total Completion Time') }}</th>
                        <th>{{ \App\CPU\translate('Delay Minutes') }}</th>
                    </tr>
                </thead>
                <tbody style="background:white;">
                    @if($order_data)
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
                                <td>{{ $detail->customer_name }}</td>
                                <td>{{ $detail->customer_phone }}</td>
                                <td>{{ date('d M Y h:i A', strtotime($detail->order_date)) }}</td>
                                <td>
                                    {{
                                        $detail->shipping_delivery_type == 'self_pickup' 
                                            ? \App\CPU\translate('Self Pickup') 
                                            : ($detail->self_or_others == 'others'
                                                ? \App\CPU\translate('Pre Booking Order')
                                                : \App\CPU\translate('Delivery'))
                                    }}
                                </td>
                                <td>{{ $detail->delivery_date ?? '' }}</td>
                                <td>
                                    @php
                                        $slot = $timeSlots[$detail->time_slot_id] ?? null;
                                    @endphp
                                    @if($slot)
                                        {{ date('h:i A', strtotime($slot->start_time)) }} - {{ date('h:i A', strtotime($slot->end_time)) }}
                                    @else
                                        --
                                    @endif
                                </td>
                                <td>{{ $detail->discount }}</td>
                                <td>{{ $detail->coupon }}</td>
                                <td>{{ $detail->tax }}</td>
                                <td>{{ $detail->total_amount }}</td>
                                <td>{{ $detail->platform_charges }}</td>
                                <td>{{ $detail->payment_mode }}</td>
                                <td>{{ ucfirst($detail->payment_status) }}</td>
                                @php
                                    $statuses = [
                                        'pickingcompleted' => 'Picking Completed'
                                    ];
                                @endphp
                                <td>{{ $statuses[$detail->order_status] ?? ucfirst($detail->order_status) }}</td>
                                <td>{{ $detail->picker_name }}</td>
                                <td>{{ $detail->delivery_man_name }}</td>
                                <td>{{ $detail->picker_assigned_time ? date('d M Y h:i A', strtotime($detail->picker_assigned_time)) : '' }}</td>
                                <td>{{ $detail->picking_completed_time ? date('d M Y h:i A', strtotime($detail->picking_completed_time)) : '' }}</td>
                                <td>{{ $detail->out_for_delivery_time ? date('d M Y h:i A', strtotime($detail->out_for_delivery_time)) : '' }}</td>
                                <td>{{ $detail->delivery_started_time ? date('d M Y h:i A', strtotime($detail->delivery_started_time)) : '' }}</td>
                                <td>{{ $detail->delivery_completed_time ? date('d M Y h:i A', strtotime($detail->delivery_completed_time)) : '' }}</td>
            
                                {{-- COMPLETED IN + DELAY CALC --}}
                                @php
                                    $completedIn = null;
                                    $delayMinutes = null;
            
                                    $startRaw = $detail->delivery_started_time ?: $detail->out_for_delivery_time;
                                    $endRaw   = $detail->delivery_completed_time;
            
                                    if ($startRaw && $endRaw) {
                                        try {
                                            $start = \Carbon\Carbon::parse($startRaw);
                                            $end   = \Carbon\Carbon::parse($endRaw);
            
                                            // Completed In = start → completed
                                            $completedIn = $start->diffInMinutes($end);
            
                                            // Delay Minutes: compare completed vs timeslot end
                                            $slot = $timeSlots[$detail->time_slot_id] ?? null;
                                            if ($slot && $detail->delivery_date) {
                                                $slotEnd = \Carbon\Carbon::parse($detail->delivery_date . ' ' . $slot->end_time);
            
                                                $delayMinutes = $end->gt($slotEnd) ? $slotEnd->diffInMinutes($end) : 0;
                                            }
                                        } catch (\Exception $e) {
                                            $completedIn = null;
                                            $delayMinutes = null;
                                        }
                                    }
                                @endphp
            
                                {{-- Completed In --}}
                                <td>
                                    @if(!is_null($completedIn))
                                        <span class="badge badge-soft-primary">{{ $completedIn }} min</span>
                                    @else
                                        <span class="badge badge-soft-danger">--</span>
                                    @endif
                                </td>
            
                                {{-- Delay Minutes --}}
                                <td>
                                    @php
                                        $badgeType = (is_numeric($delayMinutes) && $delayMinutes > 0) ? 'warning' : 'success';
                                    @endphp
            
                                    @if(!is_null($delayMinutes))
                                        <span class="badge badge-soft-{{ $badgeType }}">{{ $delayMinutes }} min</span>
                                    @else
                                        <span class="badge badge-soft-danger">--</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="24" class="text-center">No data available</td>
                        </tr>
                    @endif
                </tbody>
            </table>

        </div>
        <!-- End Table -->
        @if($order_data && $order_data->count() > 0)
            <div class="table-responsive mt-4">
                <div class="d-flex justify-content-lg-end">
                    <!-- Pagination -->
                    {!! $order_data->links() !!}
                </div>
            </div>
        @endif
        <!-- End Pagination -->
        @if($order_data && $order_data->isEmpty())
            <div class="text-center p-4">
                <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- Table -->
    </div>

@endsection
{{-- Toastr Validation --}}
@push('script')
<script>

    const fromInput = document.getElementById('from_date');
    const toInput = document.getElementById('to_date');

    function updateEndDateLimits() {
        let today = new Date();

        if (fromInput.value) {
            let from = new Date(fromInput.value);

            // end date cannot be before start date
            toInput.min = fromInput.value;

            // end date cannot be more than 3 months after start date or after today
            let maxDate = new Date(from);
            maxDate.setMonth(maxDate.getMonth() + 3);
            if (maxDate > today) {
                maxDate = today;
            }
            toInput.max = maxDate.toISOString().split('T')[0];
        } else {
            // If start date not chosen yet, fallback: allow end date only up to today
            toInput.min = "";
            toInput.max = today.toISOString().split('T')[0];
        }
    }

    // Whenever start date changes → update end date range
    fromInput.addEventListener('change', updateEndDateLimits);

    // Whenever end date changes first → also adjust start date constraints
    toInput.addEventListener('change', function () {
        if (toInput.value) {
            let to = new Date(toInput.value);

            // restrict start date to be max 3 months before end date
            let minStart = new Date(to);
            minStart.setMonth(minStart.getMonth() - 3);

            let today = new Date();

            // start date cannot be after end date
            fromInput.max = toInput.value;

            // start date cannot be earlier than 3 months before end date
            fromInput.min = minStart.toISOString().split('T')[0];

            // if current start date is invalid, clear it
            if (fromInput.value) {
                let from = new Date(fromInput.value);
                if (from > to || from < minStart) {
                    fromInput.value = "";
                }
            }
        } else {
            // Reset constraints if no end date picked
            fromInput.removeAttribute("min");
            fromInput.max = new Date().toISOString().split('T')[0];
        }
    });

    // Initialize on page load
    updateEndDateLimits();



    document.getElementById('dateForm').addEventListener('submit', function (e) {
        let from = document.getElementById('from_date').value;
        let to = document.getElementById('to_date').value;

        if (from && to && new Date(to) < new Date(from)) {
            e.preventDefault();
            toastr.error("{{ \App\CPU\translate('End Date cannot be earlier than Start Date!') }}");
        }
    });
</script>
@endpush