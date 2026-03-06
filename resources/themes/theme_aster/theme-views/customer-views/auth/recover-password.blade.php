@extends('theme-views.layouts.app')

@section('title', $web_config['name']->value.' '.translate('Forgot Password').' | '.$web_config['name']->value.''.translate(' Ecommerce'))

@section('content')
<!-- Main Content -->
<main class="main-content d-flex flex-column gap-3 py-3 mb-sm-5">
    <div class="container">
        <div class="card">
                <div class="card-body py-5 px-lg-5">
                    <div class="row align-items-center pb-5">
                        <div class="col-lg-6 mb-5 mb-lg-0">
                            <h2 class="text-center mb-5">{{ translate('Forget Password') }}</h2>
                            <div class="d-flex justify-content-center">
                                <img width="283" class="dark-support" src="{{ theme_asset('assets/img/otp.png') }}" alt="">
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="d-flex justify-content-center mb-3">
                                <img width="50" class="dark-support" src="{{ theme_asset('assets/img/otp-lock.png') }}" alt="">
                            </div>
                            <p class="text-muted mx-w mx-auto text-center mb-4" style="--width: 18.75rem">
                                @if($verification_by=='email')
                                    {{ translate('please_enter_your_email_to_send_a_verification_code_for_forget_password') }}
                                @else($verification_by=='phone')
                                    {{ translate('please_enter_your_phone_to_send_a_verification_code_for_forget_password') }}
                                @endif
                            </p>


                            <form action="{{route('customer.auth.forgot-password')}}" class="forget-password-form" method="post" onsubmit="return validatetwoform()">
                                @csrf
                                @if($verification_by=='email')
                                <div class="form-group">
                                    <label for="recover-email">{{translate('email')}}</label>
                                    <input class="form-control" type="email" name="identity" id="recover-email" autocomplete="off" required>
                                    <div class="invalid-feedback">{{translate('Please provide valid email address')}}.</div>
                                </div>
                                @else
                                    @php($cc=\App\Model\BusinessSetting::where('type','country_code')->first())
                                    @php($cc = $cc ? ($cc->value === 'IN' ? '+91' : ($cc->value === 'AE' ? '+971' : 0)) : 0)
                                    <div class="form-group">
                                        <label for="recover-email">{{translate('phone')}}</label>
                                        <!--<input class="form-control" type="text" name="identity" id="recover-email" autocomplete="off" required>-->
                                        <!--<div class="invalid-feedback">{{translate('Please provide valid phone number')}}.</div>-->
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
                                                name="identity"
                                                class="form-control"
                                                value="{{ old('phone') }}"
                                                placeholder="{{ $cc == '+91' ? translate('Ex: 9876543210') : translate('Ex: 505662949') }}"
                                                maxlength="10"
                                                oninput="validatePhone(this)"
                                                title="Phone number must be 9 or 10 digits depending on country"
                                                required
                                            />
                                        </div>
                                        
                                        <!-- Error Message -->
                                        <small id="phoneError" style="color:red; display:none;"></small>
                                    </div>
                                    
                                   
                                @endif

                                <div class="d-flex justify-content-center gap-3 mt-5">
                                    <button class="btn btn-outline-primary" onclick="location.href='{{ route('home') }}'" type="button">{{ translate('Back_Again') }}</button>
                                    <button class="btn btn-primary px-sm-5" type="submit">{{ translate('verify') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
    </div>
</main>
<!-- End Main Content -->
@endsection
@push('script')
<script>
    // ✅ Validate on form submit
    function validatetwoform() {
        const phoneInput = document.getElementById('phone');
        const countryCode = document.getElementById('country_code').value;
        const errorEl = document.getElementById('phoneError');
        let value = phoneInput.value.trim();
    
        if (!value) {
            return showError("Please enter a phone number", phoneInput, errorEl);
        }
    
        // Re-run same validation on submit
        const isValid = validatePhone(phoneInput);
        if (!isValid) {
            return false;
        }
    
        errorEl.classList.add('d-none');
        return true;
    }
</script>
@endpush
