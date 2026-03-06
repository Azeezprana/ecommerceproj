@extends('layouts.back-end.app-branch')
@section('title', \App\CPU\translate('Anniversary Discount Edit'))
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
                {{\App\CPU\translate('update_anniversary_discount')}}
            </h2>
        </div>
        <!-- End Page Title -->

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                           <form id="anniversaryForm" 
                                  action="{{ route('branch.deal.anniversary_discount_update', $anniversary->id) }}" 
                                  method="post" 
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
                                            <label for="order_value" class="title-color font-weight-medium text-capitalize">
                                                Offer Name<span style="color: red;">*</span>
                                            </label>
                                            <input type="text" maxlength="90" id="offer_name" name="offer_name" 
                                            value="{{ $anniversary->offer_name ?? '' }}"
                                            class="form-control"  >
                                        </div>
                                    </div>
                                    
                                   <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="customer_type" class="title-color font-weight-medium text-capitalize">
                                                Customer Type <span style="color: red;">*</span>
                                            </label>
                                            <select id="customer_type" name="customer_type" class="form-control" >
                                                <option value="" disabled {{ empty($anniversary->customer_type) ? 'selected' : '' }}>Select Corporate Name</option>
                                                @foreach ($corporate_coupons as $coupon)
                                                    <option value="{{ $coupon->id }}" 
                                                        {{ (isset($anniversary) && $anniversary->customer_type == $coupon->id) ? 'selected' : '' }}>
                                                        {{ $coupon->corporate_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>


                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="discount_type" class="title-color font-weight-medium text-capitalize">
                                                Discount Type<span style="color: red;">*</span>
                                            </label>
                                            <select id="discount_type" name="discount_type" class="form-control" onchange="toggleDiscountFields()">
                                                  <option value="" disabled {{ empty($anniversary->discount_type) ? 'selected' : '' }}>Select Type</option>
                                                  <option value="flat" {{ ($anniversary->discount_type ?? '') === 'amount' ? 'selected' : '' }}>Discount Amount</option>
                                                  <option value="percent" {{ ($anniversary->discount_type ?? '') === 'percentage' ? 'selected' : '' }}>Discount Percentage(%)</option>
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
                                             value ="{{$anniversary->discount_amount??''}}" placeholder="Enter %" 
                                                    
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
                                                   placeholder="Enter amount"
                                                   value ="{{$anniversary->discount_amount??''}}" placeholder="Enter amount"
                                                   
                                                   >
                                        </div>
                                    </div>
                                    
                                    <!--<div class="col-md-4">-->
                                    <!--    <div class="form-group">-->
                                    <!--        <label for="discount_type" class="title-color font-weight-medium text-capitalize">-->
                                    <!--            Discount Type<span style="color: red;">*</span>-->
                                    <!--        </label> -->
                                    <!--        <select id="discount_type" name="discount_type" class="form-control" onchange="toggleDiscountFields()">-->
                                    <!--              <option value="" disabled {{ empty($anniversary->discount_type) ? 'selected' : '' }}>Select Type</option>-->
                                    <!--              <option value="flat" {{ ($anniversary->discount_type ?? '') === 'flat' ? 'selected' : '' }}>Discount Amount</option>-->
                                    <!--              <option value="percent" {{ ($anniversary->discount_type ?? '') === 'percent' ? 'selected' : '' }}>Discount Percentage(%)</option>-->
                                    <!--        </select>-->
                                    <!--    </div>-->
                                    <!--</div>-->
                                    
                                    <!-- Discount Percentage -->
                                    <!--<div class="col-md-4" id="discount_percentage_field" style="display: none;">-->
                                    <!--    <div class="form-group">-->
                                    <!--        <label for="discount_percentage" class="title-color font-weight-medium text-capitalize">-->
                                    <!--            Discount Percentage<span style="color: red;">*</span>-->
                                    <!--        </label>-->
                                    <!--        <input type="text" id="discount_percentage" name="discount_percentage" maxlength="3" class="form-control"-->
                                    <!--              value ="{{$anniversary->discount??''}}" placeholder="Enter %" -->
                                    <!--               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3);">-->
                                    <!--    </div>-->
                                    <!--</div>-->
                                    
                                    <!-- Discount Amount -->
                                    <!--<div class="col-md-4" id="discount_amount_field">-->
                                    <!--    <div class="form-group">-->
                                    <!--        <label for="discount_amount" class="title-color font-weight-medium text-capitalize">-->
                                    <!--            Discount Amount<span style="color: red;">*</span>-->
                                    <!--        </label>-->
                                    <!--        <input type="text" id="discount_amount" name="discount_amount" maxlength="6" class="form-control"-->
                                    <!--               value ="{{$anniversary->discount??''}}" placeholder="Enter amount"-->
                                    <!--               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);">-->
                                    <!--    </div>-->
                                    <!--</div>-->
                                    
                                     <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="start_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('start_date') }}<span style="color: red;">*</span>
                                            </label>
                                            <input type="datetime-local" id="start_time" name="start_time"
                                             value ="{{$anniversary->start_time??''}}"  class="form-control">
                                        </div>
                                    </div> 
                                    
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="end_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('end_date') }}<span style="color: red;">*</span>
                                            </label>
                                            <input type="datetime-local" id="end_time" name="end_time"
                                            value ="{{$anniversary->end_time??''}}" class="form-control">
                                            <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                            <small id="startFirstError" class="text-danger d-none">Please select the start date first!</small>
                                        </div>
                                    </div>
                                    
                                </div> 
                               
                                <div class="d-flex justify-content-end gap-3">
                                   
                                    <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('Update')}}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <!--modal-->
             
        </div>
    </div>
@endsection

@push('script')
 
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
      
    
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
      
    
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');
            const timeError = document.getElementById('timeError');
            const startFirstError = document.getElementById('startFirstError');
        
            // Get current datetime-local formatted string in local timezone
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
        
            // Initialize min constraints for inputs
            function setInitialConstraints() {
                const nowISO = getNowLocalISO();
                startTimeInput.min = nowISO;
                endTimeInput.min = nowISO;
                 // disable end date initially
            }
        
            // Enable and update constraints on end date based on start date
            function updateEndTimeConstraints() {
                startFirstError.classList.add("d-none");
        
                if (!startTimeInput.value) {
                    endTimeInput.value = "";
                    endTimeInput.disabled = true;
                    return;
                }
        
                // Enable endTimeInput if start date exists
                endTimeInput.disabled = false;
        
                const startDate = new Date(startTimeInput.value);
                const maxEndDate = addMonths(startDate, 3);
        
                endTimeInput.min = startDate.toISOString().slice(0, 16);
                endTimeInput.max = maxEndDate.toISOString().slice(0, 16);
        
                if (endTimeInput.value) {
                    const endDate = new Date(endTimeInput.value);
                    if (endDate < startDate || endDate > maxEndDate) {
                        endTimeInput.value = "";
                    }
                }
            }
        
            // Validate end date is after start date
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
        
            // Initialize inputs on page load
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
        document.getElementById('anniversaryForm').addEventListener('submit', function(event) {
            debugger;
            event.preventDefault(); 
         
            if (!validateForm()) {
                return; 
            } 
            let form = event.target;
            let formData = new FormData(form);
        
            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',  
                    'X-CSRF-TOKEN': formData.get('_token') 
                },
                body: formData
            })
            .then(response => response.json()) 
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', data.message, 'success').then(() => {
                        window.location.href = '/branch/deal/anniversary_discount';
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error', 'Server error occurred.', 'error');
                console.error('Error:', error);
            });
        });
        
        
        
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





    
@endpush
