@extends('layouts.back-end.app-branch')


@section('title', \App\CPU\translate('Delivery Manager Report V1'))

@push('css_or_js')
@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Delivery Manager Report V1') }}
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
                                        {{ \App\CPU\translate('Manager Report v1') }} {{ \App\CPU\translate('Overview') }}</h1>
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
                        <form action="{{ route('branch.report.delivery-manager-report-v1') }}" method="post">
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
                                        <input type="date" 
                                               name="from" 
                                               id="from_date" 
                                               class="form-control" 
                                               value="{{ $from }}" 
                                               required 
                                               max="{{ date('Y-m-d') }}">
                                    </div>
                                </div>
                                
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-3">
                                        <input type="date" 
                                               name="to" 
                                               id="to_date" 
                                               class="form-control" 
                                               value="{{ $to }}" 
                                               required 
                                               max="{{ date('Y-m-d') }}">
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
        @if(isset($from) && isset($to))
        <div class="col-sm-12 col-md-12 col-lg-12 d-flex justify-content-sm-end">
            <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                <i class="tio-download-to"></i>
                {{ \App\CPU\translate('export') }}
                <i class="tio-chevron-down"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-right">
                <li>
                    <a type="submit" class="dropdown-item d-flex align-items-center gap-2"
                        href="{{ route('branch.report.delivery-manager-report-v1-export', ['from' => $from, 'to' => $to, 'delivery_man_id' => $delivery_man_id]) }}">
                        <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}"
                            alt="">
                        {{ \App\CPU\translate('Excel') }}
                    </a>
                </li>
            </ul>
        </div>
        @endif
        </br>
        <!-- Table -->
        <div class="table-responsive datatable-custom">
            <table
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead thead-50 text-capitalize" style="background-color: var(--c1); color: #fff;">
                    <tr>
                        <th>{{ \App\CPU\translate('SL') }}</th>
                        <th>{{ \App\CPU\translate('order_date') }}</th>
                        <th>{{ \App\CPU\translate('branch_name') }}</th>
                        <th>{{ \App\CPU\translate('order_type') }}</th>
                        <th>{{ \App\CPU\translate('delivery_mode') }}</th>
                        <th>{{ \App\CPU\translate('order_id') }}</th>
                        <th>{{ \App\CPU\translate('delivery_name') }}</th>
                        <th>{{ \App\CPU\translate('delivery_charges') }}</th>
                        <th>{{ \App\CPU\translate('amount') }}</th>
                        <th>{{ \App\CPU\translate('customer_name') }}</th>
                        <th>{{ \App\CPU\translate('customer_mobile') }}</th>
                        <th>{{ \App\CPU\translate('customer_type') }}</th>
                        <th>{{ \App\CPU\translate('payment_mode') }}</th>
                        <th>{{ \App\CPU\translate('Amount_received') }}</th>
                        <th>{{ \App\CPU\translate('delivery_date') }}</th>
                        <th>{{ \App\CPU\translate('delivery_completed_date') }}</th>
                        <th>{{ \App\CPU\translate('Completed') }}</th>
                        <th>{{ \App\CPU\translate('Delay') }}</th>
                    </tr>
                </thead>
        
                <tbody style="background: white;">
                    @foreach ($order_data as $key => $detail)
                        @php
                            $branch = App\Model\Branch::find($detail->branch_id);
                            $delivery_man = App\Model\DeliveryMan::find($detail->delivery_man_id);
                            $customer = App\User::find($detail->customer_id);
                        @endphp
        
                        <tr>
                            <td>{{ $order_data->firstItem() + $key }}</td>
        
                            {{-- Order Date --}}
                            <td>
                                <div>
                                    <div>{{ $detail->created_at ? date('d M Y', strtotime($detail->created_at)) : '-' }}</div>
                                    <div>{{ $detail->created_at ? date('H:i A', strtotime($detail->created_at)) : '' }}</div>
                                </div>
                            </td>
        
                            {{-- Branch --}}
                            <td>
                                <span class="badge badge-soft-info">{{ $branch->name ?? 'N/A' }}</span>
                            </td>
        
                            {{-- Order Type --}}
                            <td>Online</td>
                            
                            {{-- Order Type --}}
                            <td>
                                @if($detail->shipping_delivery_type == 'self_pickup')
                                    {{ \App\CPU\translate('Self Pickup') }}
                                @else
                                    {{ \App\CPU\translate('Delivery') }}
                                @endif
                            </td>
        
                            {{-- Order ID --}}
                            <td>
                                <a href="{{ route('branch.orders.details', ['id' => $detail->id]) }}">{{ $detail->id }}</a>
                            </td>
        
                            {{-- Delivery Man --}}
                            <td>
                                @if ($delivery_man)
                                    <label class="badge badge-soft-primary">
                                        {{ $delivery_man->f_name ?? '' }} {{ $delivery_man->l_name ?? '' }}
                                    </label>
                                @else
                                    @if($detail->shipping_delivery_type != 'self_pickup')
                                        <label class="badge badge-soft-primary">3PL</label>
                                    @endif
                                @endif
                            </td>
        
                            {{-- Delivery Charges --}}
                            <td>{{ \App\CPU\Helpers::set_symbol($detail->shipping_cost ?? 0) }}</td>
        
                            {{-- Total Amount --}}
                            <td>{{ \App\CPU\Helpers::set_symbol(($detail->order_amount ?? 0) + ($detail->shipping_cost ?? 0)) }}</td>
        
                            {{-- Customer Name --}}
                            <td>
                                <b>{{ strtoupper(($customer->f_name ?? '') . ' ' . ($customer->l_name ?? '')) }}</b>
                            </td>
        
                            {{-- Customer Phone --}}
                            <td><b>{{ strtoupper($customer->phone ?? '-') }}</b></td>
        
                            {{-- Customer Type --}}
                            <td>{{ $detail->order_generation_on ?? 'App' }}</td>
        
                            {{-- Payment --}}
                            <td><span class="badge badge-soft-info">{{ $detail->payment_method ?? '-' }}</span></td>
        
                            {{-- Amount Received --}}
                            <td>{{ \App\CPU\Helpers::set_symbol(($detail->order_amount ?? 0) + ($detail->shipping_cost ?? 0)) }}</td>
        
                            {{-- Out for Delivery Date --}}
                            <td>
                                @if ($detail->out_for_delivery_date)
                                    <div>{{ date('d M Y', strtotime($detail->out_for_delivery_date)) }}</div>
                                    <div>{{ date('H:i:s A', strtotime($detail->out_for_delivery_date)) }}</div>
                                @else
                                    <span>-</span>
                                @endif
                            </td>
        
                            {{-- Delivery Completed Date --}}
                            <td>
                                @if ($detail->delivery_completed_date)
                                    <div>{{ date('d M Y', strtotime($detail->delivery_completed_date)) }}</div>
                                    <div>{{ date('H:i:s A', strtotime($detail->delivery_completed_date)) }}</div>
                                @else
                                    <span>-</span>
                                @endif
                            </td>
        
                            {{-- Completed Time Difference --}}
                            <td>
                                @if ($detail->out_for_delivery_date && $detail->delivery_completed_date)
                                    @php
                                        $to_time = \Carbon\Carbon::parse($detail->out_for_delivery_date);
                                        $from_time = \Carbon\Carbon::parse($detail->delivery_completed_date);
                                        $diff_in_minutes = $to_time->diffInMinutes($from_time);
                                    @endphp
                                    <span class="badge badge-soft-primary">{{ $diff_in_minutes }} min</span>
                                @else
                                    <span class="badge badge-soft-secondary">N/A</span>
                                @endif
                            </td>
        
                            {{-- Delay Calculation --}}
                            <td>
                                @php
                                    $timeSlot = App\Model\TimeSlot::find($detail->time_slot_id);
                                    $delayMessage = '';
                                    if ($detail->delivery_completed_date && $timeSlot) {
                                        try {
                                            $deliveryCompletedDate = \Carbon\Carbon::parse($detail->delivery_completed_date);
                                            $slotStartTime = $timeSlot->start_time ? \Carbon\Carbon::parse($timeSlot->start_time)->format('H:i') : null;
                                            $slotEndTime = $timeSlot->end_time ? \Carbon\Carbon::parse($timeSlot->end_time)->format('H:i') : null;
        
                                            if ($slotStartTime && $slotEndTime) {
                                                $slotStartDateTime = \Carbon\Carbon::parse($deliveryCompletedDate->format('Y-m-d') . ' ' . $slotStartTime);
                                                $slotEndDateTime = \Carbon\Carbon::parse($deliveryCompletedDate->format('Y-m-d') . ' ' . $slotEndTime);
        
                                                if ($deliveryCompletedDate->greaterThan($slotEndDateTime)) {
                                                    $delayMinutes = $deliveryCompletedDate->diffInMinutes($slotEndDateTime);
                                                    $delayMessage = "Late by " . gmdate('H:i', $delayMinutes * 60);
                                                    echo "<span class='badge text-danger fz-12 px-0'>$delayMessage</span>";
                                                } elseif ($deliveryCompletedDate->lessThan($slotStartDateTime)) {
                                                    $delayMinutes = $deliveryCompletedDate->diffInMinutes($slotStartDateTime);
                                                    $delayMessage = "Early by " . gmdate('H:i', $delayMinutes * 60);
                                                    echo "<span class='badge text-success fz-12 px-0'>$delayMessage</span>";
                                                } else {
                                                    echo "<span class='badge text-success fz-12 px-0'>On time</span>";
                                                }
                                            } else {
                                                echo "<span class='badge text-secondary fz-12 px-0'>Slot time missing</span>";
                                            }
                                        } catch (\Exception $ex) {
                                            echo "<span class='badge text-danger fz-12 px-0'>Error</span>";
                                        }
                                    } else {
                                        echo "<span class='badge text-secondary fz-12 px-0'>No data</span>";
                                    }
                                @endphp
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <div class="table-responsive mt-4">
            <div class="d-flex justify-content-lg-end">
                {!! $order_data->links() !!}
            </div>
        </div>
        
        @if (count($order_data) === 0)
            <div class="text-center p-4">
                <img class="mb-3 w-120px" src="{{ asset('public/assets/branch/svg/illustrations/sorry.svg') }}" alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- End Table -->

    </div>

@endsection
@push('script_2')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fromInput = document.getElementById('from_date');
    const toInput = document.getElementById('to_date');
    const form = document.querySelector('form');

    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    fromInput.max = todayStr;
    toInput.max = todayStr;

    // Update "to" date range dynamically when "from" changes
    fromInput.addEventListener('change', function () {
        if (this.value) {
            const fromDate = new Date(this.value);
            const maxToDate = new Date(fromDate);
            maxToDate.setMonth(maxToDate.getMonth() + 3); // 3 months ahead
            const maxTo = maxToDate > today ? today : maxToDate;

            toInput.min = this.value;
            toInput.max = maxTo.toISOString().split('T')[0];
        }
    });

    // Validation on form submit
    form.addEventListener('submit', function (e) {
        const fromDate = new Date(fromInput.value);
        const toDate = new Date(toInput.value);
        const diffDays = (toDate - fromDate) / (1000 * 60 * 60 * 24);

        if (fromDate > today || toDate > today) {
            e.preventDefault();
            toastr.error("Future dates are not allowed!");
            return false;
        }

        if (diffDays > 92) {
            e.preventDefault();
            toastr.error("Date range cannot exceed 3 months!");
            return false;
        }

        if (fromDate > toDate) {
            e.preventDefault();
            toastr.error("From date cannot be after To date!");
            return false;
        }
    });
});
</script>
@endpush

