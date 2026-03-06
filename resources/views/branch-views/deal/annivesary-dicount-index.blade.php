@extends('layouts.back-end.app-branch')
@section('title', \App\CPU\translate('Anniversary Discount'))
@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
    /* Selected tags style */
    .select2-selection__choice {
        background-color: #4CAF50 !important; /* Green background */
        color: white !important;
        border: none !important;
        padding: 3px 8px !important;
        border-radius: 4px !important;
        font-size: 14px;
    }

    /* Hover on options */
    .select2-results__option--highlighted {
        background-color: #007bff !important; /* Bootstrap primary */
        color: white !important;
    }

    /* Dropdown options */
    .select2-container--default .select2-results__option {
        font-size: 14px;
        padding: 8px 12px;
    }

    /* Dropdown box */
    .select2-container .select2-selection--multiple {
        min-height: 42px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        padding: 5px;
        background-color: #f8f9fa;
    }

    /* Placeholder text */
    .select2-container--default .select2-selection--multiple .select2-search__field {
        color: #6c757d;
    }

    /* Adjust select box width */
    .select2-container {
        width: 100% !important;
    }
</style>
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/flash_deal.png')}}" alt="">
                {{\App\CPU\translate('anniversary_discount')}}
            </h2>
        </div>
        <!-- End Page Title -->

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <form 
                                action="{{ route('branch.deal.add_anniversary_discount') }}" 
                                method="post" 
                                onsubmit="return validateForm(event)" 
                                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};" 
                                enctype="multipart/form-data">
                                
                                @csrf
                                @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
                                @php($language = $language->value ?? null)
                                @php($default_lang = 'en')
        
                                @php($default_lang = json_decode($language)[0])
                                <ul class="nav nav-tabs w-fit-content mb-4">
                                    @foreach(json_decode($language) as $lang)
                                        <li class="nav-item text-capitalize font-weight-medium">
                                            <a class="nav-link lang_link {{$lang == $default_lang? 'active':''}}"
                                               href="#"
                                               id="{{$lang}}-link">{{\App\CPU\Helpers::get_language_name($lang).'('.strtoupper($lang).')'}}</a>
                                        </li>
                                    @endforeach
                                </ul>
        
                                <div class="row">
                                     <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="offer_name" class="title-color font-weight-medium text-capitalize">
                                                Offer Name<span style="color: red;">*</span>
                                            </label>
                                            <input type="text" maxlength="90" id="offer_name" name="offer_name" class="form-control" >
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="customer_type" class="title-color font-weight-medium text-capitalize">
                                                Customer Type <span style="color: red;">*</span>
                                            </label>
                                            <select id="customer_type" name="customer_type" class="form-control">
                                                <option value="" disabled selected>Select Corporate Name</option>
                                                @foreach ($corporate_coupons as $coupon)
                                                    <option value="{{ $coupon->id }}">{{ $coupon->corporate_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div> 
                                    
                                  <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="discount_type" class="title-color font-weight-medium text-capitalize">
                                                Discount Type<span style="color: red;">*</span>
                                            </label>
                                            <select id="discount_type" name="discount_type" class="form-control">
                                                <option value="" disabled selected>Select Type</option>
                                                <option value="flat">Discount Amount</option>
                                                <option value="percent">Discount Percentage(%)</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <!-- Discount Percentage -->
                                    <div class="col-md-4" id="discount_percentage_field" style="display: none;">
                                        <div class="form-group">
                                            <label for="discount_percentage" class="title-color font-weight-medium text-capitalize">
                                                Discount Percentage<span style="color: red;">*</span>
                                            </label>
                                            <input type="text" id="discount_percentage" name="discount_percentage" class="form-control"
                                                   placeholder="Enter %">
                                        </div>
                                    </div>
                                    
                                    <!-- Discount Amount -->
                                    <div class="col-md-4" id="discount_amount_field" style="display: none;">
                                        <div class="form-group">
                                            <label for="discount_amount" class="title-color font-weight-medium text-capitalize">
                                                Discount Amount<span style="color: red;">*</span>
                                            </label>
                                            <input type="text" id="discount_amount" name="discount_amount" class="form-control"
                                                   placeholder="Enter amount">
                                        </div>
                                    </div>
                                    
                                     <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="start_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('start_date') }}<span style="color: red;">*</span>
                                            </label>
                                            <input type="datetime-local" id="start_time" name="start_time" class="form-control">
                                        </div>
                                    </div> 
                                    
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="end_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('end_date') }}<span style="color: red;">*</span>
                                            </label>
                                            <input type="datetime-local" id="end_time" name="end_time" class="form-control" disabled>
                                            <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                            <small id="startFirstError" class="text-danger d-none">Please select the start date first!</small>
                                        </div>
                                    </div>
                                    
                                </div> 
                               
                                <div class="d-flex justify-content-end gap-3">
                                    <button type="reset" id="reset" class="btn btn-secondary px-4">{{ \App\CPU\translate('reset')}}</button>
                                    <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('submit')}}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <!--modal-->
      
        
        <div class="row mt-20">
            <div class="col-md-12">
                <div class="card">
                    <div class="px-3 py-4">
                        <div class="row align-items-center"> 
                            <div class="col-sm-4 col-md-6 col-lg-8 mb-2 mb-sm-0">
                                <h5 class="mb-0 text-capitalize d-flex gap-2">
                                    {{ \App\CPU\translate('anniversary_list')}}
                                    <span class="badge badge-soft-dark radius-50 fz-12">{{ $anniversary->total() }}</span>
                                </h5>
                            </div>
                            <div class="col-sm-8 col-md-6 col-lg-4">
                                <!-- Search -->
                                <form action="{{ url()->current() }}" method="GET">
                                    <div class="input-group input-group-merge input-group-custom">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text">
                                                <i class="tio-search"></i>
                                            </div>
                                        </div>
                                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                                            placeholder="{{\App\CPU\translate('Search by Title')}}" aria-label="Search orders" value="{{ $search }}" >
                                        <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                                    </div>
                                </form>
                                <!-- End Search -->
                            </div> 
                        </div>
                    </div>
    
                    <div class="table-responsive">
                        <table id="datatable"
                                style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                            <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th>{{ \App\CPU\translate('SL')}}</th>
                                <th>{{ \App\CPU\translate('offer_name')}}</th>
                                <th>{{ \App\CPU\translate('customer_type')}}</th>
                                <th>{{ \App\CPU\translate('discount_type')}}</th>
                                <th>{{ \App\CPU\translate('discount')}}</th>
                                 <th>{{ \App\CPU\translate('duration')}}</th> 
                                <th>{{ \App\CPU\translate('status')}}</th>
                                <th class="text-center">{{ \App\CPU\translate('action')}}</th>
                            </tr>
                            </thead>
                           <tbody>
                                @foreach($anniversary as $k => $an)
                                    <tr>
                                        <td>{{ $anniversary->firstItem() + $k }}</td>
                                        <td>{{ $an->offer_name }}</td>
                                        <?php
                                            $now = \Carbon\Carbon::now();
                                            $start = \Carbon\Carbon::parse($an['start_time']);
                                            $end = \Carbon\Carbon::parse($an['end_time']);
                                            $duration = $start->diff($end);
                                            $isWithinDateRange = $now->between($start, $end);
                                            $isChecked = $now->gte($start) && $now->lte($end) && $an->status == 1;
                                            $coupon = \App\Model\CorporateCoupon::where('id', $an->customer_type)->get()->first();
                                            
                                            $isBeforeStart = $now->lt($start);       // before start
                                            $isAfterEnd    = $now->gt($end);         // after end
                                            $isActiveTime  = $now->between($start, $end); // between start & end
                                        ?>
                                
                                        <td><span class="font-weight-semibold">{{ $coupon->corporate_name ?? 'N/A' }}</span></td>
                                        <td><span class="font-weight-semibold">{{ strtoupper($an['discount_type']) }}</span></td>
                                        <td><span class="font-weight-semibold">{{ strtoupper($an['discount_amount']) }}</span></td>

                                
                                       
                                        <td>
                                            {{ date('D d M Y h:i A', strtotime($an['start_time'])) }} <br> 
                                            {{ date('D d M Y h:i A', strtotime($an['end_time'])) }}
                                            
                                        </td>
                                
                                       <td>
                                            <label class="switcher">
                                                <input type="checkbox"
                                                   class="switcher_input status check_uncheck"
                                                   onclick="return false;"
                                                   @if($isActiveTime == 1)
                                                        checked
                                                    @else
                                                        disabled
                                                    @endif
                                                >
                                                <span class="switcher_control"></span>
                                            </label>
                                        </td>
                                        
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center gap-10">
                                                <!--@if(!$isActiveTime) -->
                                                <!--    {{-- Allow Edit & Delete only if not active --}}-->
                                                <!--    <a title="{{ \App\CPU\translate('Edit') }}"-->
                                                <!--       href="{{ route('branch.deal.anniversary_discount_edit', [$an['id']]) }}"-->
                                                <!--       class="btn btn-outline--primary btn-sm edit">-->
                                                <!--        <i class="tio-edit"></i>-->
                                                <!--    </a>-->
                                                     
                                                <!--     <a title="{{ \App\CPU\translate('Delete') }}"-->
                                                <!--       href="javascript:void(0);"-->
                                                <!--       onclick="confirmDelete({{ $an['id'] }})"-->
                                                <!--       class="btn btn-outline-danger btn-sm">-->
                                                <!--        <i class="tio-delete"></i>-->
                                                <!--    </a>-->
                                                    
                                                    <!--<a title="{{ \App\CPU\translate('Delete') }}"-->
                                                    <!--   href="{{ route('branch.deal.anniversary_discount_delete', [$an['id']]) }}"-->
                                                    <!--   class="btn btn-outline-danger btn-sm delete">-->
                                                    <!--    <i class="tio-delete"></i>-->
                                                    <!--</a>-->
                                                <!--@else-->
                                                <!--    {{-- Disabled buttons when active --}}-->
                                                <!--    <button class="btn btn-outline--primary btn-sm edit" disabled>-->
                                                <!--        <i class="tio-edit"></i>-->
                                                <!--    </button>-->
                                                <!--    <button class="btn btn-outline-danger btn-sm delete" disabled>-->
                                                <!--        <i class="tio-delete"></i>-->
                                                <!--    </button>-->
                                                <!--@endif-->
                                                
                                                @if($isBeforeStart)
                                                    {{-- Allow Edit & Delete only if not started yet --}}
                                                    <a title="{{ \App\CPU\translate('Edit') }}"
                                                       href="{{ route('branch.deal.anniversary_discount_edit', [$an['id']]) }}"
                                                       class="btn btn-outline--primary btn-sm edit">
                                                        <i class="tio-edit"></i>
                                                    </a>
                                                
                                                    <a title="{{ \App\CPU\translate('Delete') }}"
                                                       href="javascript:void(0);"
                                                       onclick="confirmDelete({{ $an['id'] }})"
                                                       class="btn btn-outline-danger btn-sm">
                                                        <i class="tio-delete"></i>
                                                    </a>
                                                @else
                                                    {{-- Disabled buttons when active or already ended --}}
                                                    <button class="btn btn-outline--primary btn-sm edit" disabled>
                                                        <i class="tio-edit"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger btn-sm delete" disabled>
                                                        <i class="tio-delete"></i>
                                                    </button>
                                                @endif

                                            </div>
                                        </td>


                                
                                        <!--<td class="text-center">-->
                                        <!--    <div class="d-flex align-items-center justify-content-center gap-10">-->
                                        <!--        <a title="{{ \App\CPU\translate('Edit') }}"-->
                                        <!--           href="{{ route('branch.deal.anniversary_discount_edit', [$an['id']]) }}"-->
                                        <!--           class="btn btn-outline--primary btn-sm edit">-->
                                        <!--            <i class="tio-edit"></i>-->
                                        <!--        </a>-->
                                        <!--        <a title="{{ \App\CPU\translate('Delete') }}"-->
                                        <!--           href="{{ route('branch.deal.anniversary_discount_delete', [$an['id']]) }}"-->
                                        <!--           class="btn btn-outline-danger btn-sm delete">-->
                                        <!--            <i class="tio-delete"></i>-->
                                        <!--        </a>-->
                                        <!--    </div>-->
                                        <!--</td>-->
                                    </tr>
                                @endforeach
                            </tbody>


                        </table>
                    </div>
    
                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {{$anniversary->links()}}
                        </div>
                    </div>
    
                    @if(count($anniversary)==0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                            <p class="mb-0">{{\App\CPU\translate('No data to show')}}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    
    </div>
@endsection

@push('script')
 
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
      
    
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');
            const timeError = document.getElementById('timeError');
            const startFirstError = document.getElementById('startFirstError');
    
            // Get current datetime-local formatted string
            function getNowLocalISO() {
                const now = new Date();
                now.setSeconds(0, 0);
                const offset = now.getTimezoneOffset();
                const local = new Date(now.getTime() - offset * 60000);
                return local.toISOString().slice(0, 16);
            }
    
            // Add months to a date safely
            function addMonths(date, months) {
                const result = new Date(date);
                const d = result.getDate();
                result.setMonth(result.getMonth() + months);
    
                // Handle month overflow (e.g., Jan 31 + 1 month = Feb 28/29)
                if (result.getDate() < d) {
                    result.setDate(0);
                }
    
                return result;
            }
    
            function setInitialConstraints() {
                const nowISO = getNowLocalISO();
                startTimeInput.min = nowISO;
                endTimeInput.min = nowISO;
            }
    
            function updateEndTimeConstraints() {
                startFirstError.classList.add("d-none");
                if (!startTimeInput.value) {
                    endTimeInput.value = "";
                    endTimeInput.disabled = true;
                    return;
                }
    
                const startDate = new Date(startTimeInput.value);
                const maxEndDate = addMonths(startDate, 3);
    
                endTimeInput.disabled = false;
                endTimeInput.min = startDate.toISOString().slice(0, 16);
                endTimeInput.max = maxEndDate.toISOString().slice(0, 16);
    
                // Reset end date if it's out of the valid range
                if (endTimeInput.value) {
                    const endDate = new Date(endTimeInput.value);
                    if (endDate < startDate || endDate > maxEndDate) {
                        endTimeInput.value = "";
                    }
                }
            }
    
            function validateEndDate() {
                timeError.classList.add("d-none");
                startFirstError.classList.add("d-none");
    
                if (!startTimeInput.value) {
                    startFirstError.classList.remove("d-none");
                    endTimeInput.value = "";
                    return false;
                }
    
                if (endTimeInput.value) {
                    const startDate = new Date(startTimeInput.value);
                    const endDate = new Date(endTimeInput.value);
    
                    if (endDate <= startDate) {
                        timeError.classList.remove("d-none");
                        return false;
                    }
                }
    
                return true;
            }
    
            // Initialize
            setInitialConstraints();
    
            // Event listeners
            startTimeInput.addEventListener("change", updateEndTimeConstraints);
            endTimeInput.addEventListener("change", validateEndDate);
            endTimeInput.addEventListener("focus", function () {
                if (endTimeInput.disabled) {
                    startFirstError.classList.remove("d-none");
                }
            });
        });
    </script>

    
    <script>
        function validateForm(event) {
            const offerName       = document.getElementById('offer_name').value.trim();
            const customerType    = document.getElementById('customer_type').value.trim();
            const discountType    = document.getElementById('discount_type').value.trim();
            const discountAmount  = document.getElementById('discount_amount').value.trim();
            const discountPercent = document.getElementById('discount_percentage').value.trim();
            const startTime       = document.getElementById('start_time').value.trim();
            const endTime         = document.getElementById('end_time').value.trim();
    
            if (!offerName) {
                Swal.fire('Error', 'Please enter the Offer Name.', 'error');
                event.preventDefault();
                return false;
            }
    
            if (!customerType) {
                Swal.fire('Error', 'Please select the Customer Type.', 'error');
                event.preventDefault();
                return false;
            }
    
            if (!discountType) {
                Swal.fire('Error', 'Please select the Discount Type.', 'error');
                event.preventDefault();
                return false;
            }
    
            if (discountType === 'flat') {
                if (!discountAmount) {
                    Swal.fire('Error', 'Please enter the Discount Amount.', 'error');
                    event.preventDefault();
                    return false;
                } 
            } else {
                if (!discountPercent) {
                    Swal.fire('Error', 'Please enter the Discount Percentage.', 'error');
                    event.preventDefault();
                    return false;
                } 
            }
    
            if (!startTime) {
                Swal.fire('Error', 'Please select a Start Date.', 'error');
                event.preventDefault();
                return false;
            }
    
            if (!endTime) {
                Swal.fire('Error', 'Please select an End Date.', 'error');
                event.preventDefault();
                return false;
            }
    
            if (new Date(endTime) <= new Date(startTime)) {
                Swal.fire('Error', 'End Date must be after Start Date.', 'error');
                event.preventDefault();
                return false;
            }
    
            return true; // Allow submission
        }
    </script>

 


    <script>
        function toggleDiscountFields() {
            const type = document.getElementById("discount_type").value;
    
            document.getElementById("discount_percentage_field").style.display =
                (type === "percent") ? "block" : "none";
            document.getElementById("discount_amount_field").style.display =
                (type === "flat") ? "block" : "none";
        }
    
        function validateInput(input, maxBeforeDecimal, maxAfterDecimal) {
            let value = input.value;
    
            // Keep only digits and dots
            value = value.replace(/[^0-9.]/g, '');
    
            // Keep only first dot
            const firstDotIndex = value.indexOf('.');
            if (firstDotIndex !== -1) {
                value = value.substring(0, firstDotIndex + 1) +
                    value.substring(firstDotIndex + 1).replace(/\./g, '');
            }
    
            let parts = value.split('.');
            let beforeDecimal = parts[0].slice(0, maxBeforeDecimal);
            let afterDecimal = parts[1] ? parts[1].slice(0, maxAfterDecimal) : '';
    
            if (beforeDecimal === "0" && afterDecimal === "") {
                beforeDecimal = "";
            }
    
            // ✅ Remove leading zeros (except when user is typing decimals like "0.5")
            if (beforeDecimal.length > 1 && beforeDecimal.startsWith("0")) {
                beforeDecimal = beforeDecimal.replace(/^0+/, '');
            }
    
            // Preserve trailing dot if user just typed it
            if (value.endsWith('.') && afterDecimal === '') {
                input.value = beforeDecimal + '.';
            } else {
                input.value = afterDecimal ? `${beforeDecimal}.${afterDecimal}` : beforeDecimal;
            }
        }
    
        document.addEventListener("DOMContentLoaded", function () {
            toggleDiscountFields();
    
            document.getElementById("discount_type").addEventListener("change", toggleDiscountFields);
    
            const amountInput = document.getElementById("discount_amount");
            const percentInput = document.getElementById("discount_percentage");
    
            amountInput.addEventListener("input", function () {
                validateInput(this, 3, 2); // max 3 digits before, 2 after
            });
    
            percentInput.addEventListener("input", function () {
                validateInput(this, 2, 2); // max 2 digits before, 2 after
            });
        });
    </script>


    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelectorAll(".check_uncheck").forEach(function (checkbox) {
                checkbox.addEventListener("click", function (e) {
                    const start   = new Date(this.dataset.start);
                    const end     = new Date(this.dataset.end);
                    const status  = parseInt(this.dataset.status);
                    const now     = new Date();
        
                    // Case 1: before start
                    if (now < start) {
                        e.preventDefault();
                        alert("Not allowed before start time.");
                        return false;
                    }
        
                    // Case 2: after end
                    if (now > end) {
                        e.preventDefault();
                        alert("Not allowed after end time.");
                        return false;
                    }
        
                    // Case 3: between start & end
                    if (now >= start && now <= end) {
                        if (status === 1 && this.checked === false) {
                            // prevent unchecking if already active
                            e.preventDefault();
                            this.checked = true;
                            alert("Cannot disable during active period.");
                        }
                    }
                });
            });
        });
    </script>

   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "Are you sure you want to delete this record?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "{{ url('branch/deal/anniversary_discount_delete') }}/" + id;
                }
            });
        }
    </script>





    
@endpush
