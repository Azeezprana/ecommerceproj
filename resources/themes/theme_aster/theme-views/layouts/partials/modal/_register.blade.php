<!-- Register Modal -->
<div class="modal fade"
     id="registerModal"
     tabindex="-1"
     aria-hidden="true"
>
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>
            </div>
            <div class="modal-body px-4 px-lg-5">
                <!--<div class="mb-4 text-center">-->
                <!--    <img-->
                <!--        width="100"-->
                <!--        src="{{asset("storage/app/public/company")."/".$web_config['web_logo']->value}}"-->
                <!--        onerror="this.src='{{theme_asset('assets/img/image-place-holder-2:1.png')}}'"-->
                <!--        alt=""-->
                <!--        class="dark-support"-->
                <!--    />-->
                <!--</div>-->
                <div class="mb-4">
                    <h2 class="mb-2">{{ translate('sign_up') }}</h2>
                    <p class="text-muted">
                        {{ translate('login_to_your_account') }}. {{ translate('Don’t_have_account') }}?
                        <span
                            class="text-primary fw-bold"
                            data-bs-toggle="modal"
                            data-bs-target="#loginModal">
                            {{ translate('login') }}
                        </span>
                    </p>
                </div>

                <form action="{{ route('customer.auth.sign-up') }}" method="POST" id="customer_form" enctype="multipart/form-data">
                    @csrf
                    <div class="custom-scrollbar">
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group mb-4">
                                    <label for="f_name"> {{ translate('First_Name') }}<span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        id="f_name"
                                        name="f_name"
                                        maxlength="30"
                                        class="form-control"
                                        placeholder="Ex: Jhone"
                                        value="{{old('f_name')}}"
                                        required
                                        
                                    />
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group mb-4">
                                    <label for="l_name">{{ translate('Last_Name') }}<span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        id="l_name"
                                        maxlength="30"
                                        name="l_name"
                                        value="{{old('l_name')}}"
                                        class="form-control"
                                        placeholder="Ex: Doe"
                                        required
                                    />
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group mb-4">
                                    <label for="r_email">{{ translate('email') }}<span class="text-danger">*</span></label>
                                    <input
                                        type="email"
                                        id="r_email"
                                        maxlength="50"
                                        value="{{old('email')}}"
                                        name="email"
                                        class="form-control"
                                        placeholder="{{ translate('enter_email_or_phone_number') }}"
                                        autocomplete="off"
                                        required
                                    />
                                </div>
                            </div>
                            @php($cc=\App\Model\BusinessSetting::where('type','country_code')->first())
                            @php($cc = $cc ? ($cc->value === 'IN' ? '+91' : ($cc->value === 'AE' ? '+971' : 0)) : 0)
                            <div class="col-sm-6">
                                <div class="form-group mb-4">
                                    <label for="phone">{{ translate('Phone') }}  <span style="color: red;">*</span>
                                        <span class="text-primary fw-bold">
                                            
                                            ({{ $cc == '+91' ? translate('Country code is required, like for India use +91') : translate('Country code is required, like for UAE use +971') }})

                                        </span>
                                    </label>
                            
                                    <!--<div class="input-group">-->
                                        <!-- Country Code Dropdown -->
                                    <!--    <div class="input-group-prepend">-->
                                    <!--        <select name="country_code" class="form-select" style="max-width: 120px;" required>-->
                                    <!--            <option value="+971" {{ old('country_code') == '+971' ? 'selected' : '' }}>+971 (UAE)</option>-->
                                    <!--            <option value="+91" {{ old('country_code') == '+91' ? 'selected' : '' }}>+91 (India)</option>-->
                                                <!--<option value="+1" {{ old('country_code') == '+1' ? 'selected' : '' }}>+1 (USA)</option>-->
                                                <!--<option value="+44" {{ old('country_code') == '+44' ? 'selected' : '' }}>+44 (UK)</option>-->
                                                <!-- Add more as needed -->
                                    <!--        </select>-->
                                    <!--    </div>-->
                            
                                        <!-- Phone Number Input -->
                                    <!--    <input-->
                                    <!--        type="text"-->
                                    <!--        id="phone"-->
                                    <!--        name="phone"-->
                                    <!--        class="form-control"-->
                                    <!--        value="{{ old('phone') }}"-->
                                    <!--        placeholder="{{ translate('Ex: 505662949') }}"-->
                                    <!--        maxlength="10"-->
                                    <!--        oninput="validatePhoneWeb(this)"-->
                                    <!--        title="Phone number must be 9 or 10 digits depending on country"-->
                                    <!--        required-->
                                    <!--    />-->
                                    <!--</div>-->
                                    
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
                            </div>
                            <div class="col-sm-6">
                                <div class="mb-4">
                                    <label for="password">{{ translate('password') }}<span class="text-danger">*</span></label>
                                    <div class="input-inner-end-ele">
                                        <input
                                            type="password"
                                            id="password"
                                            name="password"
                                            maxlength="12"
                                            class="form-control"
                                            placeholder="{{ translate('minimum_8_characters_long') }}"
                                            autocomplete="off"
                                            required
                                        />
                                        <i class="bi bi-eye-slash-fill togglePassword"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="mb-4">
                                    <label for="confirm_password">{{ translate('Confirm_Password') }}<span class="text-danger">*</span></label>
                                    <div class="input-inner-end-ele">
                                        <input
                                            type="password"
                                            id="confirm_password"
                                            class="form-control"
                                            maxlength="12"
                                            name="con_password"
                                            placeholder="{{ translate('minimum_8_characters_long') }}"
                                            autocomplete="off"
                                            required
                                        />
                                        <i class="bi bi-eye-slash-fill togglePassword"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!--@if($web_config['recaptcha']['status'] == 1)-->
                        <!--    <div class="d-flex justify-content-center">-->
                        <!--        <div id="recaptcha_element_customer_regi" class="w-100 mt-2" data-type="image"></div>-->
                        <!--    </div>-->
                        <!--@else-->
                        <!--    <div class="d-flex gap-3 justify-content-center py-2 mt-4 mb-3">-->
                        <!--        <div class="">-->
                        <!--            <input type="text" class="form-control border __h-40" name="default_recaptcha_value_customer_regi" value=""-->
                        <!--                placeholder="{{\App\CPU\translate('Enter captcha value')}}" autocomplete="off">-->
                        <!--        </div>-->
                        <!--        <div class="input-icons rounded bg-white">-->
                        <!--            <a onclick="re_captcha_customer_regi();" class="d-flex align-items-center align-items-center">-->
                        <!--                <img src="{{ URL('/customer/auth/code/captcha/1?captcha_session_id=default_recaptcha_id_customer_regi') }}" class="input-field rounded __h-40" id="customer_regi_recaptcha_id">-->
                        <!--                <i class="bi bi-arrow-repeat icon cursor-pointer p-2"></i>-->
                        <!--            </a>-->
                        <!--        </div>-->
                        <!--    </div>-->
                        <!--@endif-->
                        <div class="d-flex justify-content-center mt-4">
                            <label for="agree" class="d-flex gap-1 align-items-center mb-0">
                                <input type="checkbox" id="inputCheckd" required/><span class="text-danger">*</span>
                                {{translate('i_agree_with_the')}} <a href="{{route('terms')}}" class="text-info">{{ translate('Terms_&_Conditions') }}</a>
                            </label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center mt-4 mb-3">
                        <button type="submit" id="sign-up" class="btn btn-primary px-5" disabled>{{ translate('Sign_Up') }}</button>
                    </div>
                </form>

                @if($web_config['social_login_text'])
                    <p class="text-center text-muted">{{ translate('or_continue_with') }}</p>
                @endif
                <div class="d-flex justify-content-center gap-3 align-items-center flex-wrap pb-3" >
                    @foreach ($web_config['socials_login'] as $socialLoginService)
                        @if (isset($socialLoginService) && $socialLoginService['status']==true)
                            <a href="{{route('customer.auth.service-login', $socialLoginService['login_medium'])}}">
                                <img
                                    width="35"
                                    src="{{ theme_asset('assets/img/svg/'.$socialLoginService['login_medium'].'.svg') }}"
                                    alt=""
                                    class="dark-support"/>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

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
                event.preventDefault();
                phoneInput.focus();
                return false;
            }
        
            
            event.preventDefault(); // keep AJAX submit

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
        document.getElementById('country_code').addEventListener('change', function () {
            const phoneInput = document.getElementById('phone');
            if (phoneInput.value !== '') {
                validatePhoneWeb(phoneInput);
            }
        });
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
