@extends('layouts.back-end.app')


@section('title', \App\CPU\translate('loyalty_points_report'))

@push('css_or_js')

@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('loyalty_points_report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('loyalty_points_report') }} {{ \App\CPU\translate('Overview') }}</h1>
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
            <div class="col-12">
                <div class="card mb-3">
                    <div class="card-body">
                        <form action="{{ route('admin.report.loyalty-report') }}" method="post" id="reportForm">
                            @csrf
        
                            <div class="row align-items-end">
        
                                {{-- From Date --}}
                                <div class="col-sm-6 col-lg-3">
                                    <label class="form-label font-weight-bold">
                                        {{ \App\CPU\translate('From Date')}}
                                    </label>
                                    <div class="input-group flatpickr"
                                         id="from_picker"
                                         data-wrap="true"
                                         data-click-opens="false">
                                        <input type="text"
                                               value="{{ $from }}"
                                               name="from"
                                               id="from_date"
                                               class="form-control"
                                               placeholder="Start Date"
                                               autocomplete="off"
                                               required
                                               data-input>
                                        <div class="input-group-append" data-toggle>
                                            <span class="input-group-text">
                                                <i class="tio-calendar"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <small class="text-danger d-none" id="from_error"></small>
                                </div>
        
                                {{-- To Date --}}
                                <div class="col-sm-6 col-lg-3">
                                    <label class="form-label font-weight-bold">
                                        {{ \App\CPU\translate('To Date')}}
                                    </label>
                                    <div class="input-group flatpickr"
                                         id="to_picker"
                                         data-wrap="true"
                                         data-click-opens="false">
                                        <input type="text"
                                               value="{{ $to }}"
                                               name="to"
                                               id="to_date"
                                               class="form-control"
                                               placeholder="End Date"
                                               autocomplete="off"
                                               required
                                               data-input>
                                        <div class="input-group-append" data-toggle>
                                            <span class="input-group-text">
                                                <i class="tio-calendar"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <small class="text-danger d-none" id="to_error"></small>
                                </div>
        
                                {{-- Submit --}}
                                <div class="col-sm-6 col-lg-2">
                                    <button type="submit"
                                            class="btn btn--primary btn-block">
                                        {{ \App\CPU\translate('Show')}}
                                    </button>
                                </div>
        
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
        @if(!empty($from) && !empty($to) && count($order_data) > 0)
        <div class="col-sm-12 col-md-12 col-lg-12 d-flex justify-content-sm-end">
                    <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                        <i class="tio-download-to"></i>
                        {{ \App\CPU\translate('export') }}
                        <i class="tio-chevron-down"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-right">
                        <li>
                            <a type="submit" class="dropdown-item d-flex align-items-center gap-2"
                                href="{{ route('admin.report.loyalty-report-export', ['from' => $from, 'to' => $to]) }}">
                                <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}"
                                    alt="">
                                {{ \App\CPU\translate('Excel') }}
                            </a>
                        </li>
                    </ul>
                </div>
                </br>
       @endif
       @if(!empty($from) && !empty($to))

        @if($order_data->count() > 0)
        
        
        
        <div class="table-responsive datatable-custom">
        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}}">
            <thead class="thead-light thead-50 text-capitalize">
                <tr>
                    <th>{{ \App\CPU\translate('Order ID') }}</th>
                    <th>{{ \App\CPU\translate('Customer ID') }}</th>
                    <th>{{ \App\CPU\translate('Customer Name') }}</th>
                    <th>{{ \App\CPU\translate('Email Address') }}</th>
                    <th>{{ \App\CPU\translate('Customer Mobile') }}</th>
                    <th>{{ \App\CPU\translate('Order From') }}</th>
                    <th>{{ \App\CPU\translate('Order Date') }}</th>
                    <th>{{ \App\CPU\translate('Order Amount') }}</th>
                    <th>{{ \App\CPU\translate('Loyalty Points Earned') }}</th>
                    <th>{{ \App\CPU\translate('Loyalty Points Redeemed') }}</th>
                    <th>{{ \App\CPU\translate('Reward Applied') }}</th>
                    <th>{{ \App\CPU\translate('Reward Amount') }}</th>
                    <th>{{ \App\CPU\translate('Loyalty Points Before Order') }}</th>
                    <th>{{ \App\CPU\translate('Loyalty Points After Order') }}</th>
                </tr>
            </thead>
        
            <tbody>
                @foreach($order_data as $row)
                <tr>
                    <td>{{ $row->order_id }}</td>
                    <td>{{ $row->customer_id }}</td>
                    <td>{{ $row->customer_name }}</td>
                    <td>{{ $row->email }}</td>
                    <td>{{ $row->mobile }}</td>
                    <td>{{ ucfirst($row->order_from) }}</td>
                    <td>{{ date('d M Y, h:i A', strtotime($row->order_date)) }}</td>
                    <td>{{ \App\CPU\Helpers::currency_converter($row->order_amount) }}</td>
                    <td>{{ $row->loyalty_points_earned }}</td>
                    <td>{{ $row->loyalty_points_redeemed }}</td>
                    <td>{{ $row->reward_applied == 1 ? 'Yes' : 'No' }}</td>
                    <td>{{ \App\CPU\Helpers::currency_converter($row->reward_amount) }}</td>
                    <td>{{ $row->loyalty_points_before }}</td>
                    <td>{{ $row->loyalty_points_after }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        
        <div class="mt-3 d-flex justify-content-end">
            {!! $order_data->links() !!}
        </div>
        
        @else
        <div class="text-center p-4">
            <p>{{ \App\CPU\translate('No data to show')}}</p>
        </div>
        @endif
        @endif
        </div>
        </div>

    </div>

@endsection
@push('css_or_js')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    
    document.addEventListener("DOMContentLoaded", function () {
        let fromInput = document.getElementById("from_date");
        let toInput = document.getElementById("to_date");

        // today date
        let today = new Date();

        let fromPicker = flatpickr(fromInput, {
            dateFormat: "Y-m-d",
            maxDate: today,   // disable future dates
            onChange: function (selectedDates, dateStr) {
                if (selectedDates.length > 0) {
                    let fromDate = selectedDates[0];

                    // End date must be within 3 months of start
                    let maxToDate = new Date(fromDate);
                    maxToDate.setMonth(maxToDate.getMonth() + 3);

                    // Apply rules to To-Date picker
                    toPicker.set("minDate", fromDate);
                    toPicker.set("maxDate", maxToDate < today ? maxToDate : today);
                }
            }
        });

        let toPicker = flatpickr(toInput, {
            dateFormat: "Y-m-d",
            maxDate: today,   // disable future dates
            onChange: function (selectedDates, dateStr) {
                if (selectedDates.length > 0) {
                    let fromDate = new Date(fromInput.value);
                    let toDate = selectedDates[0];

                    let diffMonths = (toDate.getFullYear() - fromDate.getFullYear()) * 12
                                   + (toDate.getMonth() - fromDate.getMonth());

                    if (diffMonths > 3) {
                        alert("Date range cannot exceed 3 months!");
                        toPicker.clear();
                    }
                }
            }
        });
        
        function validateForm() {
            let valid = true;
    
            // Reset error messages
            // document.getElementById("report_type_error").classList.add("d-none");
            document.getElementById("from_error").classList.add("d-none");
            document.getElementById("to_error").classList.add("d-none");
    
            // let reportType = document.getElementById("report_type").value;
            let fromVal = document.getElementById("from_date").value;
            let toVal   = document.getElementById("to_date").value;
    
            // if (!reportType) {
            //     document.getElementById("report_type_error").textContent = "Please select report type.";
            //     document.getElementById("report_type_error").classList.remove("d-none");
            //     valid = false;
            // }
    
            if (!fromVal) {
                document.getElementById("from_error").textContent = "Please select start date.";
                document.getElementById("from_error").classList.remove("d-none");
                valid = false;
            }
    
            if (!toVal) {
                document.getElementById("to_error").textContent = "Please select end date.";
                document.getElementById("to_error").classList.remove("d-none");
                valid = false;
            }
    
            if (fromVal && toVal) {
                let fromDate = new Date(fromVal);
                let toDate = new Date(toVal);
    
                // End date must be >= start date
                if (toDate < fromDate) {
                    document.getElementById("to_error").textContent = "End date cannot be earlier than start date.";
                    document.getElementById("to_error").classList.remove("d-none");
                    valid = false;
                }
    
                // Date range must not exceed 3 months
                let diffMonths = (toDate.getFullYear() - fromDate.getFullYear()) * 12
                               + (toDate.getMonth() - fromDate.getMonth());
                if (diffMonths > 3) {
                    document.getElementById("to_error").textContent = "Date range cannot exceed 3 months.";
                    document.getElementById("to_error").classList.remove("d-none");
                    valid = false;
                }
            }
    
            return valid;
        }
        
        // Attach validation on submit
        document.getElementById("reportForm").addEventListener("submit", function (e) {
            if (!validateForm()) {
                e.preventDefault();
            }
        });
    });
</script>
@endpush
