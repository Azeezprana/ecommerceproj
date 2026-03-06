@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Customer Edit'))

@push('css_or_js')
    <link href="{{ asset('public/assets/back-end/css/tags-input.min.css') }}" rel="stylesheet">
    <link href="{{ asset('public/assets/select2/css/select2.min.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
<style>
.datepicker-days{
    background: #073b74;
    display: grid;
    font-size: medium;
    font-family: emoji;
    color: white;
    height: 250px;
    width: 300px;
}

.table-condensed{
    color:white;
    font-family: system-ui;
}

.datepicker-switch:hover{
    color:black;
}

.datepicker-years{
  background: #073b74;
    display: grid;
    font-size: medium;
    font-family: emoji;
    color: white;
    height: 250px;
    width: 300px;
}

.datepicker-months{
  background: #073b74;
    display: grid;
    font-size: medium;
    font-family: emoji;
    color: white; 
    height: 250px;
    width: 300px;
}

.datepicker-decades{
    background: #073b74;
    display: grid;
    font-size: medium;
    font-family: emoji;
    color: white; 
    height: 250px;
    width: 300px;
}

.datepicker-centuries{
    background: #073b74;
    display: grid;
    font-size: medium;
    font-family: emoji;
    color: white;
    height: 250px;
    width: 300px;
}

.century:hover{
    color:black;
}

.decade focused:hover{
    color:black;
}

.year:hover{
    color:black;
}

.month:hover{
    color:black;
}

.prev:hover{
    color:black;
}

.next:hover{
    color:black;
}

.day:hover{
    color:black;
}

 .datepicker-dropdown:hover{
    color:black;
}

.btn{
    height:40px;
}


</style>

@section('content')
   <div class="content container-fluid">
       <!-- Page Title -->
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
            <h2 class="h1 mb-0 d-flex gap-2">
                <img src="{{ asset('/public/assets/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ \App\CPU\translate('Edit') }} {{ \App\CPU\translate('Customer') }}
            </h2>
             <a class="btn btn--primary" href="{{url()->previous()}}">
                            <i class="tio-chevron-left"></i>
                            {{\App\CPU\translate('back')}}
                        </a>
        </div>
        <!-- End Page Title -->
        
        <!-- Content Row -->
        <div class="row">
            <div class="col-md-12">
                <form action="{{ route('branch.customer.update-customer',[$customer->id]) }}" name="customerForm" onsubmit="return customer_validateForm()" method="post" 
                enctype="multipart/form-data">
                    @csrf
                    <div class="card">
                        
                            <div class="card-header">
                               <h2 class="h4 mb-1">{{\App\CPU\translate('Update Info')}}</h2>
                        <p class="font-size-sm text-muted mb-4">{{\App\CPU\translate('No Account')}} ? {{\App\CPU\translate('register_control_your_order')}}
                            .</p>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-end">
                                    <div class="col-sm-4">
                                        <div class="form-group">
                                            <label for="reg-fn">{{\App\CPU\translate('first_name')}} <span style="color: red;">*</span></label>
                                            <input class="form-control" value="{{$customer->f_name}}" type="text" name="f_name" maxlength="30" minlength="1"
                                                   style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                            <div class="invalid-feedback">{{\App\CPU\translate('Please enter your first name')}}!</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="form-group">
                                            <label for="reg-ln">{{\App\CPU\translate('last_name')}} <span style="color: red;">*</span></label>
                                            <input class="form-control" type="text" value="{{$customer->l_name}}" name="l_name" maxlength="30" minlength="1"
                                                   style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                            <div class="invalid-feedback">{{\App\CPU\translate('Please enter your last name')}}!</div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-sm-4">
                                        <div class="form-group">
                                            <label for="reg-email">{{\App\CPU\translate('email_address')}} <span style="color: red;">*</span></label>
                                            <input class="form-control" type="email" value="{{$customer->email}}"  name="email" maxlength="50" minlength="1"
                                                   style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                            <div class="invalid-feedback">{{\App\CPU\translate('Please enter valid email address')}}!</div>
                                        </div>
                                    </div>
                                    @php use Illuminate\Support\Str; @endphp

                                    @php
                                        // Fallback setting (IN or AE)
                                        $bs = \App\Model\BusinessSetting::where('type','country_code')->first();
                                        $defaultCode = $bs ? ($bs->value === 'IN' ? '+91' : ($bs->value === 'AE' ? '+971' : null)) : null;
                                    
                                        // Normalize user phone
                                        function normalizePhone($raw, &$detectedCode = null) {
                                            $clean = preg_replace('/\D+/', '', $raw);
                                    
                                            if (Str::startsWith($clean, '971')) {
                                                $detectedCode = '+971';
                                                return substr($clean, 3);
                                            }
                                    
                                            if (Str::startsWith($clean, '91')) {
                                                $detectedCode = '+91';
                                                return substr($clean, 2);
                                            }
                                    
                                            $detectedCode = null;
                                            return $clean;
                                        }
                                    
                                        $detectedCode = null;
                                        $cleanPhone   = normalizePhone($customer['phone'] ?? '', $detectedCode);
                                    
                                        // Final selected country code
                                        $selectedCode = $customer['country_code']
                                                        ?? $detectedCode
                                                        ?? $defaultCode;
                                    @endphp
                                    
                                    <div class="col-sm-4">
                                        <div class="form-group">
                                            <label for="phone">{{ translate('Phone') }} <span style="color: red;">*</span></label>
                                            <div class="input-group">
                                    
                                                {{-- Country Code Dropdown --}}
                                                <div class="input-group-prepend">
                                                    <select id="country_code" name="country_code" class="form-select" style="max-width:120px;" required>
                                                        <option value="+971" {{ $selectedCode == '+971' ? 'selected' : '' }}>+971 (UAE)</option>
                                                        <option value="+91"  {{ $selectedCode == '+91'  ? 'selected' : '' }}>+91 (India)</option>
                                                    </select>
                                                </div>
                                    
                                                {{-- Phone Input --}}
                                                <input type="text"
                                                    id="phone"
                                                    name="phone"
                                                    class="form-control"
                                                    value="{{ $cleanPhone }}"
                                                    placeholder="{{ translate('Ex: 505662949') }}"
                                                    maxlength="10"
                                                    oninput="validatePhone(this)"
                                                    required
                                                />
                                            </div>
                                    
                                            <small id="phoneError" style="color:red; display:none;"></small>
                                        </div>
                                    </div>
                                    @if ($corporate_customer)
                                   <div class="col-sm-4">
                                        <div class="form-group">
                                            <label for="reg-fn">{{\App\CPU\translate('customer_type')}} <span style="color: red;">*</span></label>
                                            <input class="form-control" value="{{$corporate_customer->corporate_name}}" type="text" name="customer_type"
                                                   style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" disabled>
                                            <div class="invalid-feedback">{{\App\CPU\translate('customer_type')}}!</div>
                                        </div>
                                    </div>
                                    @endif
                                    @if($country_code == 'IN')
                                    <div class="col-sm-3">
                                        <div class="form-group">
                                            <label for="reg-phone">
                                                    {{\App\CPU\translate('routes')}} <span style="color: red;">*</span>
                                            </label>
                                            <select name="route_type" id="route_type" class="form-control" required>
                                            <option value=null>
                                                {{\App\CPU\translate('Select Route')}}
                                            </option>
                                            @foreach(\App\Model\DairyRoute::active()->get() as $route) 
                                            <option value="{{$route->id}}" {{ $route['id'] == $customer->route_id ? 'selected' : '' }}>{{ $route['route'] }}</option>
                                            @endforeach
                                        </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-1">
                                        <div class="form-group">
                                            <button type="button"  class="btn btn--primary" data-toggle="modal" data-target="#exampleModalCenter">
                                              <i class="tio-add"></i>
                                            </button>
                                                
                                            </a>
                                        </div>
                                    </div>
                                    
                                    @endif
                                    
                                    <div class="col-sm-3">
                                        <div class="form-group">
                                            <label for="reg-phone">
                                                
                                                {{\App\CPU\translate('customer_type')}}<smaller class="text-danger"> *</smaller>
                                            
                                            </label>
                                            <select name="user_type_id" id="user_type" class="form-control" required>
                                                <option value="">
                                                    {{ \App\CPU\translate('customer_type') }}
                                                </option>
                                            
                                                @foreach($customer_types as $user_type)
                                                    <option value="{{ $user_type['id'] }}"
                                                            data-type="{{ $user_type['customer_type'] }}"
                                                            {{ $user_type['id'] == $customer->user_sale_type ? 'selected' : '' }}>
                                                        {{ $user_type['customer_type'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            
                                            <input type="hidden" name="user_type_name" id="user_type_name"
                                                   value="{{ optional($customer_types->firstWhere('id', $customer->user_sale_type))['customer_type'] }}">
                                        </div>
                                    </div>
                                    <div class="col-sm-1">
                                        <div class="form-group">
                                            <button type="button"  class="btn btn--primary" data-toggle="modal" data-target="#customertypeModalCenter">
                                              <i class="tio-add"></i>
                                            </button>
                                                
                                            </a>
                                        </div>
                                    </div>
                                    
                                    <!-- Form Group -->
                                    <div class="col-sm-4">
                                    <div class="js-form-message form-group">
                                        <label for="si-password">{{\App\CPU\translate('password')}} <span style="color: red;">*</span></label>
                                        <div class="input-group input-group-merge">
                                            <input type="password" class="js-toggle-password form-control form-control"
                                                   name="password" id="signupSrPassword" placeholder="8+ characters required"
                                                   aria-label="8+ characters required" value="{{$customer->decrypt_password}}"
                                                   data-msg="Your password is invalid. Please try again." maxlength="15" minlength="1"
                                                   data-hs-toggle-password-options='{
                                                             "target": "#changePassTarget",
                                                    "defaultClass": "tio-hidden-outlined",
                                                    "showClass": "tio-visible-outlined",
                                                    "classChangeTarget": "#changePassIcon"
                                                    }'>
                                            <div id="changePassTarget" class="input-group-append">
                                                <a class="input-group-text" href="javascript:">
                                                    <i id="changePassIcon" class="tio-visible-outlined"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    </div>
                                    <!-- End Form Group -->
                                    
                                    <!-- Form Group -->
                                    <div class="col-sm-4">
                                    <div class="js-form-message form-group">
                                        <label for="si-password">{{\App\CPU\translate('Confirm password')}} <span style="color: red;">*</span></label>
                                        <div class="input-group input-group-merge">
                                            <input type="password" class="js-toggle-password form-control form-control"
                                                   name="confirm_password" id="signupSrPassword" placeholder="8+ characters required"
                                                   aria-label="8+ characters required"  value="{{$customer->decrypt_password}}" maxlength="15" minlength="1"
                                                   data-msg="Your password is invalid. Please try again."
                                                   data-hs-toggle-password-options='{
                                                             "target": "#changePassTargett",
                                                    "defaultClass": "tio-hidden-outlined",
                                                    "showClass": "tio-visible-outlined",
                                                    "classChangeTarget": "#changePassIconn"
                                                    }'>
                                            <div id="changePassTargett" class="input-group-append">
                                                <a class="input-group-text" href="javascript:">
                                                    <i id="changePassIconn" class="tio-visible-outlined"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    </div>
                                    <div class="col-sm-4" hidden>
                                        <div class="form-group">
                                            <label for="reg-ln">{{\App\CPU\translate('priority')}} <span style="color: red;">*</span></label>
                                            <input class="form-control" type="text" value="{{$customer->priority??''}}" name="priority"
                                                oninput="this.value = this.value.replace(/[^0-9]/g, '');" minlength=1 maxlength=3
                                                   style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" required>
                                            <div class="invalid-feedback">{{\App\CPU\translate('Please enter your priority')}}!</div>
                                        </div>
                                    </div>
                                    
                                    
                                </div>
                                <div class="row justify-content-end gap-3 mt-3">
                                <button type="reset"
                                    class="btn btn-secondary" hidden>{{ \App\CPU\translate('reset') }}</button>
                                <button type="submit" 
                                    class="btn btn--primary">{{ \App\CPU\translate('Update') }}</button>
                               <button type="button" class="btn btn-danger" onclick="window.location.href='{{ url()->previous() }}'">
                                    {{ \App\CPU\translate('close') }}
                                </button>

                            </div>
                            </div>
                       
                    </div>
                </form>
                <!-- Modal -->
                    <div class="modal fade" id="exampleModalCenter" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered" role="document">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLongTitle">ADD Route</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                              <span aria-hidden="true">&times;</span>
                            </button>
                          </div>
                          <div class="modal-body">
                            <form action="{{ route('branch.customer.store') }}" name="myForm" onsubmit="return validateForm()" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="col-sm-12">
                                    <div class="form-group">
                                        <label for="reg-fn">{{\App\CPU\translate('Route_Name')}}</label>
                                        <input class="form-control" value="{{old('route_name')}}" type="text" name="route_name"
                                               style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                                               >
                                        <div class="invalid-feedback">{{\App\CPU\translate('Please enter your route  name')}}!</div>
                                    </div>
                                </div>
                                
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                              </div>
                            </form>
                        </div>
                      </div>
                    </div>
                    <!-- End Modal -->
                    
                    
            </div>
            
        </div>
        <!-- End Content Row -->
   </div>
   
   @include('branch-views.customer.modals.customer-type')

@endsection

@push('script')
<!-- JS Implementing Plugins -->
<script src="{{ asset('public/assets/back-end/js/vendor.min.js') }}"></script>

<!-- JS Front -->
<script src="{{ asset('public/assets/back-end/js/theme.min.js') }}"></script>
<script src="{{ asset('public/assets/back-end/js/toastr.js') }}"></script>
{!! Toastr::message() !!}

@if ($errors->any())
    <script>
        @foreach($errors->all() as $error)
            toastr.error('{{ $error }}', 'Error', {
                CloseButton: true,
                ProgressBar: true
            });
        @endforeach
    </script>
@endif

<!-- JS Plugins Init -->
<script>
    $(document).on('ready', function () {
        // Initialization of Show Password
        $('.js-toggle-password').each(function () {
            new HSTogglePassword(this).init();
        });

        // Initialization of Form Validation
        $('.js-validate').each(function () {
            $.HSCore.components.HSValidation.init($(this));
        });
    });
</script>

<!-- Route Form Validation -->
<script>
    function validateForm() {
        debugger;
        let x = document.forms["myForm"]["route_name"].value;

        if (x === "") {
            Swal.fire({
                icon: 'error',
                title: 'Route Creation',
                text: 'Please Enter the Route Name'
            });
            return false;
        }
    }
</script>

<!-- Customer Form Validation -->
<script>
function customer_validateForm() {
    debugger;

    let form = document.forms["customerForm"];
    let f_name = form["f_name"].value.trim();
    let l_name = form["l_name"].value.trim();
    let email = form["email"].value.trim();
    let phone = form["phone"].value.trim();
    let route_type = form["route_type"].value;
    let password = form["password"].value;
    let confirm_password = form["confirm_password"].value;
    let country_code = form["country_code"].value;

    // Basic field validations
    if (!f_name) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Please Enter the First Name' });
        return false;
    }
    if (!l_name) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Please Enter the Last Name' });
        return false;
    }
    if (!email) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Please Enter the Email' });
        return false;
    }

    // PHONE VALIDATION
    const rules = {
        '+971': { min: 9, max: 9, name: 'UAE' },
        '+91': { min: 10, max: 10, name: 'India' }
    };
    const rule = rules[country_code] || { min: 9, max: 10, name: 'Selected Country' };

    if (!phone) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Please Enter the Mobile Number' });
        return false;
    }
    
    if (!/^\d+$/.test(phone)) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Phone number must contain only digits' });
        return false;
    }
    
    const phoneInput = document.getElementById('phone');
    const isValid = validatePhone(phoneInput);

    if (!isValid) {
        phoneInput.focus();
        return false; // block form submission
    }

    if (phone.length < rule.min || phone.length > rule.max) {
        Swal.fire({
            icon: 'error',
            title: 'Customer Creation',
            text: `Phone number must be ${rule.min} digits for ${rule.name}`
        });
        return false;
    }

    // Route validation
    if (!route_type || route_type === "null") {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Select the Area' });
        return false;
    }

    // Password validations
    if (!password) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Please Enter the Password' });
        return false;
    }
    if (!confirm_password) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Please Enter the Confirm Password' });
        return false;
    }
    if (password !== confirm_password) {
        Swal.fire({ icon: 'error', title: 'Customer Creation', text: 'Confirm Password Does Not Match Password' });
        return false;
    }

    return true; // ✅ allow submission if all checks pass
}
</script>
<script>
document.getElementById('user_type').addEventListener('change', function () {
    const selectedOption = this.options[this.selectedIndex];
    document.getElementById('user_type_name').value =
        selectedOption.getAttribute('data-type') || '';
});
</script>
@endpush
