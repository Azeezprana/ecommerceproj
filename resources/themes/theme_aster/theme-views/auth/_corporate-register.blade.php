    @extends('theme-views.layouts.app')
    
    @section('title', translate('corporate_register').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))
    
    @section('content')
    
    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 py-3 mb-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-10 col-xl-8">
                    <div class="card shadow rounded-4">
                        <div class="card-body p-4 p-md-5">
                            <!-- Header -->
                            <div class="mb-4 text-center">
                                <h2 class="mb-2">{{ translate('sign_up') }}</h2>
                                <p class="text-muted">
                                    {{ translate('login_to_your_account') }}.
                                    {{ translate('Don’t_have_account') }}?
                                    <span
                                        class="text-primary fw-bold cursor-pointer"
                                        data-bs-toggle="modal"
                                        data-bs-target="#loginModal">
                                        {{ translate('login') }}
                                    </span>
                                </p>
                            </div>
    
                            <!-- Signup Form -->
                            <form action="{{ route('customer.auth.sign-up') }}" method="POST" id="customer_form" enctype="multipart/form-data">
                                @csrf
                            
                                @if(isset($corporate_name) && !empty($corporate_name) && isset($corporate_coupon) && !empty($corporate_coupon))
                                    <input type="hidden" name="corporate_id" value="{{ $corporate_coupon->id ?? '' }}" />
                                    <input type="hidden" name="corporate_name" value="{{ $corporate_name ?? '' }}" />
                                @endif
                            
                                <div class="row g-3">
                                    {{-- First Name --}}
                                    <div class="col-md-6">
                                        <label for="f_name" class="form-label">{{ translate('First_Name') }} <span style="color: red;">*</span></label>
                                        <input type="text" id="f_name" name="f_name" maxlength="30" class="form-control" placeholder="Ex: John" value="{{ old('f_name') }}" required>
                                        @error('f_name') <div class="text-danger">{{ $message }}</div> @enderror
                                    </div>
                            
                                    {{-- Last Name --}}
                                    <div class="col-md-6">
                                        <label for="l_name" class="form-label">{{ translate('Last_Name') }} <span style="color: red;">*</span></label>
                                        <input type="text" id="l_name" name="l_name" maxlength="30" class="form-control" placeholder="Ex: Doe" value="{{ old('l_name') }}" required>
                                        @error('l_name') <div class="text-danger">{{ $message }}</div> @enderror
                                    </div>
                            
                                    {{-- Email --}}
                                    <div class="col-md-6">
                                        <label for="r_email" class="form-label">{{ translate('email') }} <span style="color: red;">*</span></label>
                                        <input type="email" id="r_email" name="email" maxlength="50" class="form-control" placeholder="{{ translate('enter_email_or_phone_number') }}" value="{{ old('email') }}" required>
                                        @error('email') <div class="text-danger">{{ $message }}</div> @enderror
                                    </div>
                                    @php($cc=\App\Model\BusinessSetting::where('type','country_code')->first())
                                    @php($cc = $cc ? ($cc->value === 'IN' ? '+91' : ($cc->value === 'AE' ? '+971' : 0)) : 0)
                                    {{-- Phone --}}
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">
                                            {{ translate('Phone') }} <span style="color: red;">*</span>
                                            <span class="text-primary fw-bold">({{ $cc == '+91' ? translate('Country code is required, like for India use +91') : translate('Country code is required, like for UAE use +971') }})</span>
                                        </label>
                                        <div class="input-group">
                                            <!-- Country Code Dropdown -->
                                            <div class="input-group-prepend">
                                                <select id="country_code" name="country_code" class="form-select" style="max-width: 120px;" required>
                                                    <option value="+971" {{ $cc == '+971' ? 'selected' : '' }}>+971 (UAE)</option>
                                                    <option value="+91" {{ $cc == '+91' ? 'selected' : '' }}>+91 (India)</option>
                                                </select>
                                            </div>
                                        
                                            <!-- Phone Number Input -->
                                            <input
                                                type="text"
                                                id="phone"
                                                name="phone"
                                                class="form-control"
                                                value="{{ old('phone') }}"
                                                placeholder="{{ $cc == '+91' ? translate('Ex: 9876543210') : translate('Ex: 505662949') }}"
                                                maxlength="10"
                                                oninput="validatePhoneWeb(this)"
                                                title="Phone number must be 9 or 10 digits depending on country"
                                                required
                                            />
                                        </div>
                                        
                                        <!-- Error Message -->
                                        <small id="phoneError" style="color:red; display:none;"></small>

                                    </div>
                            
                                    {{-- Password --}}
                                    <div class="col-md-6">
                                        <label for="password" class="form-label">{{ translate('password') }} <span style="color: red;">*</span></label>
                                        <div class="input-inner-end-ele position-relative">
                                            <input type="password" id="password" name="password" maxlength="12" class="form-control" placeholder="{{ translate('minimum_8_characters_long') }}" autocomplete="off" required>
                                            <i class="bi bi-eye-slash-fill togglePassword position-absolute top-50 end-0 translate-middle-y me-3"></i>
                                        </div>
                                        @error('password') <div class="text-danger">{{ $message }}</div> @enderror
                                    </div>
                            
                                    {{-- Confirm Password --}}
                                    <div class="col-md-6">
                                        <label for="confirm_password" class="form-label">{{ translate('Confirm_Password') }} <span style="color: red;">*</span></label>
                                        <div class="input-inner-end-ele position-relative">
                                            <input type="password" id="confirm_password" name="con_password" maxlength="12" class="form-control" placeholder="{{ translate('minimum_8_characters_long') }}" autocomplete="off" required>
                                            <i class="bi bi-eye-slash-fill togglePassword position-absolute top-50 end-0 translate-middle-y me-3"></i>
                                        </div>
                                        @error('con_password') <div class="text-danger">{{ $message }}</div> @enderror
                                    </div>
                            
                                    {{-- Terms & Conditions --}}
                                    <div class="col-12 text-center mt-3">
                                        <label for="agree" class="form-check-label">
                                            <input type="checkbox" id="inputCheckd" required/>
                                            {{ translate('i_agree_with_the') }}
                                            <a href="{{ route('terms') }}" class="text-info">{{ translate('Terms_&_Conditions') }}</a> <span style="color: red;">*</span>
                                        </label>
                                    </div>
                            
                                    {{-- Submit Button --}}
                                    <div class="col-12 text-center mt-4">
                                        <button type="submit" id="sign-up" class="btn btn-primary px-5" disabled>{{ translate('Sign_Up') }}</button>
                                    </div>
                                </div>
                            </form>

    
                            <!-- Social Login -->
                            @if($web_config['social_login_text'])
                                <p class="text-center text-muted mt-4">{{ translate('or_continue_with') }}</p>
                            @endif
    
                            <div class="d-flex justify-content-center gap-3 flex-wrap pb-3">
                                @foreach ($web_config['socials_login'] as $socialLoginService)
                                    @if (!empty($socialLoginService['status']))
                                        <a href="{{ route('customer.auth.service-login', $socialLoginService['login_medium']) }}">
                                            <img width="35" src="{{ theme_asset('assets/img/svg/'.$socialLoginService['login_medium'].'.svg') }}" alt="{{ $socialLoginService['login_medium'] }}" />
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>  
    </main>
    
    @endsection
    @push('script')
        <script src="https://www.google.com/recaptcha/api.js?onload=onloadCallbackCustomerRegi&render=explicit" async defer></script>
    
        <script>
            $('#inputCheckd').change(function () {
                if ($(this).is(':checked')) {
                    $('#sign-up').removeAttr('disabled');
                } else {
                    $('#sign-up').attr('disabled', 'disabled');
                }
    
            });
    
            @if($web_config['recaptcha']['status'] == '1')
                var onloadCallbackCustomerRegi = function () {
                    let reg_id = grecaptcha.render('recaptcha_element_customer_regi', {
                        'sitekey': '{{ \App\CPU\Helpers::get_business_settings('recaptcha')['site_key'] }}'
                    });
                    $('#recaptcha_element_customer_regi').attr('data-reg-id', reg_id);
                };
    
                function recaptcha_f(){
                    let response = grecaptcha.getResponse($('#recaptcha_element_customer_regi').attr('data-reg-id'));
                    if (response.length === 0) {
                        return false;
                    }else{
                        return true;
                    }
                }
            @else
                function re_captcha_customer_regi() {
                    $url = "{{ URL('/customer/auth/code/captcha') }}";
                    $url = $url + "/" + Math.random()+'?captcha_session_id=default_recaptcha_id_customer_regi';
                    document.getElementById('customer_regi_recaptcha_id').src = $url;
                }
            @endif
    
            $('#customer_form').submit(function(event) {
                debugger;
                
                const phoneInput = document.getElementById('phone');
                const isValid = validatePhoneWeb(phoneInput);
            
                if (!isValid) {
                    // Scroll to phone field if invalid
                    phoneInput.focus();
                    return false; // prevent form submission
                }
                event.preventDefault();
                let formData = $(this).serialize()
                let recaptcha = true;
    
                @if($web_config['recaptcha']['status'] == '1')
                    recaptcha = recaptcha_f();
                @endif
    
                if(recaptcha === true) {
                    $.ajax({
                        type: 'POST',
                        url: $(this).attr('action'),
                        data: formData,
                        beforeSend: function () {
                            $("#loading").addClass("d-grid");
                        },
                        success: function (data) {
                            // return false;
                            $("#loading").removeClass("d-grid");
                            if (data.errors) {
                                for (var i = 0; i < data.errors.length; i++) {
                                    toastr.error(data.errors[i], {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                                }
                                @if($web_config['recaptcha']['status'] != '1')
                                    re_captcha_customer_regi()
                                @endif
                            } else {
                                toastr.success(
                                    '{{translate('Customeer_Added_Successfully')}}!', {
                                        CloseButton: true,
                                        ProgressBar: true
                                });
                                if (data.redirect_url !== '') {
                                    window.location.href = data.redirect_url;
                                } else {
                                    $('#registerModal').modal('hide');
                                    $('#loginModal').modal('show');
                                }
                            }
                        },
                        complete: function () {
                            $("#loading").removeClass("d-grid");
                        },
                    });
                } else{
                    toastr.error("{{translate('Please check the recaptcha')}}");
                }
            });
        </script>
        <script>
            function handlePhoneValidation(input) {
                const phone = input.value;
                const errorEl = document.getElementById('phoneError');
            
                // Reset HTML validation message
                input.setCustomValidity('');
            
                // Hide custom error initially
                errorEl.classList.add('d-none');
            
                // Validate: 9 digits and does not start with 0
                const validPattern = /^[1-9][0-9]{8}$/;
            
                if (phone.length === 9) {
                    if (!validPattern.test(phone)) {
                        errorEl.classList.remove('d-none');
                        input.setCustomValidity('Phone number must be exactly 9 digits and should not start with 0.');
                    }
                }
            }
            </script>
        <script>
            function validatePhoneWeb(input) {
                const countryCode = document.getElementById('country_code').value;
                const errorElement = document.getElementById('phoneError');
                let value = input.value.replace(/\D/g, ''); // digits only
        
                if (value.startsWith("0")) {
                    errorElement.textContent = "Phone number should not start with 0.";
                    errorElement.style.display = "block";
                    input.value = "";
                    return false;
                }
        
                let regex, minLength, maxLength, countryName;
        
                if (countryCode === '+91') {
                    regex = /^[6-9]\d{9}$/;
                    minLength = maxLength = 10;
                    countryName = 'India';
                } 
                else if (countryCode === '+971') {
                    regex = /^(50|51|52|54|55|56|58)\d{7}$/;
                    minLength = maxLength = 9;
                    countryName = 'UAE';
                } 
                else {
                    regex = /^\d{9,15}$/;
                    minLength = 9;
                    maxLength = 15;
                    countryName = 'selected country';
                }
        
                if (value.length > maxLength) {
                    value = value.substring(0, maxLength);
                }
                input.value = value;
        
                if (!regex.test(value)) {
                    errorElement.textContent = `Please enter a valid ${countryName} phone number (${minLength} digits).`;
                    errorElement.style.display = "block";
                    return false;
                } else {
                    errorElement.style.display = "none";
                    return true;
                }
            }
        </script>
    @endpush