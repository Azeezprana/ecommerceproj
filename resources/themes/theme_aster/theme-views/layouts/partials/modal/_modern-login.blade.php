<!-- Login Modal -->
@push('styles')
<style>
    .btn-spinner .spinner-border {
        width: 1rem;
        height: 1rem;
    }

</style>
@endpush

<div class="modal fade" id="otpLoginModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body px-4 px-sm-5">
                <div class="row align-items-center">

                    <!-- LEFT SIDE (STATIC) -->
                    <div class="col-lg-6 text-center mb-4 mb-lg-0">
                        <h2 class="mb-4">{{ translate('Login With OTP') }}</h2>
                        <img width="260" src="{{ theme_asset('assets/img/otp.png') }}" class="dark-support">
                    </div>

                    <!-- RIGHT SIDE -->
                    <div class="col-lg-6">

                        <!-- ================= STEP 1 : SEND OTP ================= -->
                        <div id="otp-step-send">

                            <div class="text-center mb-3">
                                <img width="50" src="{{ theme_asset('assets/img/otp-lock.png') }}" class="dark-support">
                            </div>

                            <p class="text-muted text-center mb-4">
                                {{ translate('please_enter_your_email_to_send_a_verification_code') }}
                            </p>

                            <form id="otpSendForm">
                                @csrf

                                <div class="form-group mb-4">
                                    <label>{{ translate('email') }} / {{ translate('phone') }}</label>

                                    <div class="input-group">
                                        <div class="input-group-prepend" id="country_code_container" style="display:none;">
                                            <select id="modern_country_code" name="country_code" class="form-control">
                                                <option value="+91">+91 (India)</option>
                                                <option value="+971">+971 (UAE)</option>
                                            </select>
                                        </div>

                                        <input type="text"
                                               id="user_id"
                                               name="user_id"
                                               class="form-control"
                                               placeholder="{{ translate('Enter_email_or_phone_number') }}"
                                               oninput="validateUserInput(this)"
                                               required>
                                    </div>

                                    <small id="validationError" class="text-danger d-none"></small>
                                </div>

                                <div class="d-flex justify-content-between align-items-center">
                                    <!--<span class="text-primary cursor-pointer"-->
                                    <!--      data-bs-dismiss="modal"-->
                                    <!--      data-bs-toggle="modal"-->
                                    <!--      data-bs-target="#loginModal">-->
                                    <!--    ← {{ translate('login with email') }}-->
                                    <!--</span>-->

                                    <!--<button type="submit" class="btn btn-primary px-4">-->
                                    <!--    {{ translate('Send OTP') }}-->
                                    <!--</button>-->
                                    <button type="submit" class="btn btn-primary px-4 d-flex align-items-center justify-content-center" id="sendOtpBtn">
                                        <span class="btn-text">{{ translate('Send OTP') }}</span>
                                        <span class="btn-spinner d-none ms-2">
                                            <span class="spinner-border spinner-border-sm" role="status"></span>
                                        </span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- ================= STEP 2 : VERIFY OTP ================= -->
                        <div id="otp-step-verify" class="d-none">

                            <div class="text-center mb-3">
                                <img width="50" src="{{theme_asset('assets/img/otp-lock.png')}}" class="dark-support">
                            </div>

                            <p class="text-muted text-center mb-4">
                                {{ translate('Please_enter_the_OTP_in_the_field_below_to_verify_your_phone') }}
                            </p>

                            <form id="otpVerifyForm" class="otp-form">
                                @csrf

                                <div class="d-flex gap-2 gap-sm-3 align-items-end justify-content-center">
                                    <input class="otp-field" type="text" name="opt-field[]" maxlength="1"
                                           autocomplete="off">
                                    <input class="otp-field" type="text" name="opt-field[]" maxlength="1"
                                           autocomplete="off">
                                    <input class="otp-field" type="text" name="opt-field[]" maxlength="1"
                                           autocomplete="off">
                                    <input class="otp-field" type="text" name="opt-field[]" maxlength="1"
                                           autocomplete="off">
                                </div>
                                <!-- 👇 ADD HERE -->
                                <div class="text-center mt-2">
                                    <small id="otp-expiry-timer" class="text-muted d-none">
                                        Resend OTP in : <span id="otp-timer-count">0</span> sec
                                    </small>
                                </div>


                                <input type="hidden" id="otp_identity">
                                <input class="otp-value" type="hidden" name="otp">

                                <div class="d-flex mt-3 justify-content-between align-items-center">
                                    <!--<button type="button"-->
                                    <!--        class="btn btn-outline-primary"-->
                                    <!--        onclick="goBackToSendOtp()">-->
                                    <!--    {{ translate('Back') }}-->
                                    <!--</button>-->
                                    <!--<button class="btn btn-outline-primary resend-otp-button"-->
                                    <!--        type="button"-->
                                    <!--        id="resend_otp">-->
                                    <!--    {{ translate('Resend_OTP') }}-->
                                    <!--</button>-->
                                    <button class="btn btn-outline-primary resend-otp-button d-flex align-items-center justify-content-center"
                                            type="button"
                                            id="resend_otp">
                                    
                                        <span class="btn-text">{{ translate('Resend_OTP') }}</span>
                                    
                                        <span class="btn-spinner d-none ms-2">
                                            <span class="spinner-border spinner-border-sm" role="status"></span>
                                        </span>
                                    </button>

                                    <!--<button type="submit" class="btn btn-primary px-4">-->
                                    <!--    {{ translate('Verify') }}-->
                                    <!--</button>-->
                                    <button type="submit"
                                            class="btn btn-primary px-4 d-flex align-items-center justify-content-center"
                                            id="verifyOtpBtn">
                                    
                                        <span class="btn-text">{{ translate('Verify') }}</span>
                                    
                                        <span class="btn-spinner d-none ms-2">
                                            <span class="spinner-border spinner-border-sm" role="status"></span>
                                        </span>
                                    </button>

                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



@push('script')

    <script>
        
        $('#otpVerifyForm').on('submit', function (e) {
            e.preventDefault();
        
            let otp = '';
            $('.otp-field').each(function () {
                otp += $(this).val();
            });
        
            if (otp.length !== 4) {
                toastr.error('Please enter the OTP.');
                return;
            }
            
            let btn = $('#verifyOtpBtn');

            // show loader in button
            btn.prop('disabled', true);
            btn.find('.btn-text').addClass('d-none');
            btn.find('.btn-spinner').removeClass('d-none');
        
            $('.otp-value').val(otp);
            $.ajax({
                url: "{{ route('customer.auth.verify-login-otp') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    otp: otp,
                    identity: $('#otp_identity').val()
                },
        
                success: function (res) {
                    if (res.status) {
                        toastr.success(res.message);
        
                        // ✅ redirect after successful verification
                        if (res.redirect_url) {
                            window.location.href = res.redirect_url;
                        } else {
                            location.reload();
                        }
        
                    } else {
                        toastr.error(res.message);
                    }
                },
        
                error: function (xhr) {
                    let msg = xhr.responseJSON?.message ?? 'Invalid OTP. Please enter the correct OTP';
                    toastr.error(msg);
                },
                complete: function () {
                    // restore button
                    btn.prop('disabled', false);
                    btn.find('.btn-text').removeClass('d-none');
                    btn.find('.btn-spinner').addClass('d-none');
                }
            });
        });

        
        $('#otpSendForm').on('submit', function (e) {
            e.preventDefault();
            let formData = new FormData(this);
            let btn = $('#sendOtpBtn');

            // show loader in button
            btn.prop('disabled', true);
            btn.find('.btn-text').addClass('d-none');
            btn.find('.btn-spinner').removeClass('d-none');
        
        
            $.ajax({
                url: "{{ route('customer.auth.login-otp-verification-ajax') }}",
                method: "POST",
                data: formData,
                processData: false,
                contentType: false,
        
                success: function (res) {
                    if (res.status) {
                        // store identity for verify step
                        $('#otp_identity').val(res.identity);
                        showOtpVerifyStep();
                        runOtpResendTimer(res.new_time);
                    }
                },
        
                error: function (xhr) {
                    let msg = xhr.responseJSON?.message ?? 'Something went wrong';
                    $('#validationError').text(msg).removeClass('d-none');
                },
                complete: function () {
                    // restore button
                    btn.prop('disabled', false);
                    btn.find('.btn-text').removeClass('d-none');
                    btn.find('.btn-spinner').addClass('d-none');
                }
            });
        });
        
        $('#resend_otp').on('click', function () {
            let identity = $('#otp_identity').val();
        
            if (!identity) {
                toastr.error('Invalid identity');
                return;
            }
        
            $('input.otp-field').val('');
        
            $.ajax({
                url: "{{ route('customer.auth.resend-login-otp-reset-password') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    identity: identity
                },
        
                success: function (res) {
        
                    if (res.status == 1) {
                        toastr.success(res.message);
                        runOtpResendTimer(res.new_time);
        
                    } else {
                        toastr.error(res.message);
                    }
                },
        
                error: function () {
                    toastr.error('Something went wrong');
                }
            });
        });

        
        function showOtpVerifyStep() {
            document.getElementById('otp-step-send').classList.add('d-none');
            document.getElementById('otp-step-verify').classList.remove('d-none');
        }
    
        function goBackToSendOtp() {
            document.getElementById('otp-step-verify').classList.add('d-none');
            document.getElementById('otp-step-send').classList.remove('d-none');
        }
        
        // function runOtpResendTimer(seconds) {
        //     let resendBtn = $('#resend_otp');
        //     let originalText = resendBtn.text();
        
        //     resendBtn.prop('disabled', true);
        
        //     function tick() {
        //         resendBtn.text(`Resend OTP (${seconds}s)`);
        //         seconds--;
        
        //         if (seconds >= 0) {
        //             setTimeout(tick, 1000);
        //         } else {
        //             resendBtn.prop('disabled', false);
        //             resendBtn.text(originalText);
        //         }
        //     }
        
        //     tick();
        // }
        
        function runOtpResendTimer(seconds) {
            let resendBtn = $('#resend_otp');
            let timerLabel = $('#otp-expiry-timer');
            let timerCount = $('#otp-timer-count');
        
            resendBtn.prop('disabled', true);
            resendBtn.text("{{ translate('Resend_OTP') }}");
        
            timerLabel.removeClass('d-none');
            timerCount.text(seconds);
        
            let interval = setInterval(function () {
                seconds--;
                timerCount.text(seconds);
        
                if (seconds <= 0) {
                    clearInterval(interval);
                    resendBtn.prop('disabled', false);
                    timerLabel.addClass('d-none');
                }
            }, 1000);
        }


        
        function validateUserInput(input) {
            const value = input.value.trim();
            const isNumber = /^\d+$/.test(value);
            const countryContainer = document.getElementById('country_code_container');
            const errorEl = document.getElementById('validationError');
        
            errorEl.classList.add('d-none');
        
            if (isNumber) {
                // Show country dropdown when number typed
                countryContainer.style.display = 'block';
                input.placeholder = "{{ translate('Enter_mobile_number') }}";
                updatePhoneValidation();
                validatePhone(value);
            } else {
                // Email input
                countryContainer.style.display = 'none';
                input.placeholder = "{{ translate('Enter_email_or_phone_number') }}";
                errorEl.classList.add('d-none');
            }
        }
        
        function updatePhoneValidation() {
            const input = document.getElementById('user_id');
            validatePhone(input.value);
        }
        
        function validatePhone(value) {
            const input = document.getElementById('user_id');
            const errorEl = document.getElementById('validationError');
            const countryCode = document.getElementById('modern_country_code').value;
            errorEl.classList.add('d-none');
            if (!/^\d*$/.test(value)) return false; // Allow only digits
        
            // UAE (+971)
            if (countryCode === '+971') {
                if (value.length >= 12 && value.startsWith('971')) {
                    input.value = value.substring(3);
                    value = input.value;
                }
                if (value.length > 9) input.value = value.substring(value.length - 9);
                if (value.length > 0 && !value.startsWith('5')) {
                    return showError("UAE numbers must start with 5");
                }
                if (value.length < 9) {
                    return showError("UAE number must be exactly 9 digits");
                }
            }
        
            // India (+91)
            if (countryCode === '+91') {
                if (value.length >= 12 && value.startsWith('91')) {
                    input.value = value.substring(2);
                    value = input.value;
                }
                if (value.length > 10) input.value = value.substring(value.length - 10);
                if (value.length > 0 && !/^[6-9]/.test(value)) {
                    return showError("Indian numbers must start with 6, 7, 8, or 9");
                }
                if (value.length < 10) {
                    return showError("Indian number must be exactly 10 digits");
                }
            }
        
            return true;
        
            function showError(msg) {
                errorEl.textContent = msg;
                errorEl.classList.remove('d-none');
                return false;
            }
        }
        
        // ✅ On form submit validation
        document.getElementById('otpSendForm').addEventListener('submit', function(e) {
            const input = document.getElementById('user_id');
            const value = input.value.trim();
            const isNumber = /^\d+$/.test(value);
        
            if (isNumber) {
                if (!validatePhone(value)) {
                    e.preventDefault();
                }
            }
        });
    </script>
    <script>
        $('#otpLoginModal').on('hidden.bs.modal', function () {
    
            // 1️⃣ Show SEND OTP step
            $('#otp-step-send').removeClass('d-none');
            $('#otp-step-verify').addClass('d-none');
    
            // 2️⃣ Clear input fields
            $('#user_id').val('');
            $('#otp_identity').val('');
            $('.otp-field').val('');
            $('.otp-value').val('');
    
            // 3️⃣ Reset validation UI
            $('#validationError').text('').addClass('d-none');
            $('#country_code_container').hide();
            $('#otp-expiry-timer').addClass('d-none');
    
            // 4️⃣ Reset resend button
            let resendBtn = $('#resend_otp');
            resendBtn.prop('disabled', false);
            resendBtn.text("{{ translate('Resend_OTP') }}");
        });
    </script>

@endpush
