@extends('theme-views.layouts.app')

@section('title', $web_config['name']->value.' '.translate('Login').' | '.$web_config['name']->value.''.translate(' Ecommerce'))

@section('content')
<!-- Main Content -->
<main class="main-content d-flex flex-column gap-3 py-3 mb-sm-5">
    <div class="container">
        <div class="card">
            <div class="card-body py-5 px-lg-5">
                <div class="row align-items-center pb-5">
                    <div class="col-lg-6 mb-5 mb-lg-0">
                        <h2 class="text-center mb-5">{{ translate('Login With OTP') }}</h2>
                        <div class="d-flex justify-content-center">
                            <img width="283" class="dark-support" src="{{ theme_asset('assets/img/otp.png') }}" alt="">
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="d-flex justify-content-center mb-3">
                            <img width="50" class="dark-support" src="{{ theme_asset('assets/img/otp-lock.png') }}" alt="">
                        </div>
                        <p class="text-muted mx-w mx-auto text-center mb-4" style="--width: 18.75rem">
                            {{ translate('please_enter_your_email_to_send_a_verification_code') }}
                        </p>

                        <form id="otpLoginForm" action="{{ route('customer.auth.login-otp-verification') }}" method="post">
                            @csrf
                            <div class="form-group mb-3">
                                <label for="user_id">{{ translate('email') }} / {{ translate('phone') }}</label>
                                @php($cc=\App\Model\BusinessSetting::where('type','country_code')->first())
                                @php($cc = $cc ? ($cc->value === 'IN' ? '+91' : ($cc->value === 'AE' ? '+971' : 0)) : 0)
                                <div class="input-group">
                                    <!-- Country Code Dropdown -->
                                    <div class="input-group-prepend" id="country_code_container" style="display: none;">
                                        <select id="country_code" name="country_code" class="form-control select2" style="width: 100px;" onchange="updatePhoneValidation()">
                                            <option value="+971" {{ $cc == '+971' ? 'selected' : '' }} data-country="UAE" selected>+971 (UAE)</option>
                                            <option value="+91" {{ $cc == '+91' ? 'selected' : '' }} data-country="India">+91 (India)</option>
                                        </select>
                                    </div>

                                    <!-- Input Field -->
                                    <input 
                                        type="text"
                                        name="user_id"
                                        id="user_id"
                                        class="form-control border-left-0"
                                        value="{{ old('user_id') }}"
                                        placeholder="{{ translate('Enter_email_or_phone_number') }}"
                                        required
                                        oninput="validateUserInput(this)"
                                    />
                                </div>
                                <small id="validationError" class="text-danger d-none"></small>
                            </div>

                            <div class="d-flex justify-content-center gap-3 mt-5">
                                <button class="btn btn-outline-primary" onclick="location.href='{{ route('home') }}'" type="button">
                                    {{ translate('Back_Again') }}
                                </button>
                                <button class="btn btn-primary px-sm-5" type="submit">
                                    {{ translate('Send OTP') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('script')
<script>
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
    const countryCode = document.getElementById('country_code').value;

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
document.getElementById('otpLoginForm').addEventListener('submit', function(e) {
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
@endpush
