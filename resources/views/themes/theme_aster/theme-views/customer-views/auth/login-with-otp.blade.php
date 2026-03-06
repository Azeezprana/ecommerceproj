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


                            <form action="{{route('customer.auth.login-otp-verification')}}" class="forget-password-form" method="post">
                                @csrf
                                <div class="form-group mb-4">
                                    <label for="user_id">{{ translate('email') }} / {{ translate('phone') }}</label>
                                    <div class="input-group">
                                        <!-- Country Code Dropdown (Initially Hidden) -->
                                        <div class="input-group-prepend" id="country_code_container" style="display: none;">
                                            <select id="country_code" name="country_code" class="form-control select_picker select2 border-right-0" style="width: 80px; border-top-right-radius: 0; border-bottom-right-radius: 0;" onchange="updatePhoneValidation()">
                                                @foreach ($telephone_codes as $code)
                                                    <option value="{{ $code['code'] }}" data-min-length="{{ $code['min_length'] }}" data-max-length="{{ $code['max_length'] }}">
                                                        +{{ $code['code'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                
                                        <!-- Input Field -->
                                        <input 
                                            type="text"
                                            name="user_id"
                                            id="user_id"
                                            class="form-control border-left-0"
                                            style="border-top-left-radius: 0; border-bottom-left-radius: 0;"
                                            value="{{ old('user_id') }}"
                                            placeholder="{{ translate('Enter_email_or_phone_number') }}"
                                            required
                                            oninput="validateUserInput(this)"
                                        />
                                    </div>
                                </div>
                                <div class="d-flex justify-content-center gap-3 mt-5">
                                    <button class="btn btn-outline-primary" onclick="location.href='{{ route('home') }}'" type="button">{{ translate('Back_Again') }}</button>
                                    <button class="btn btn-primary px-sm-5" type="submit">{{ translate('Send OTP') }}</button>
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
function validateUserInput(input) {
    var value = input.value.trim();
    var countryCodeContainer = document.getElementById('country_code_container');
    var countrySelect = document.getElementById('country_code');

    if (/^\d+$/.test(value)) {
        // Show country code dropdown for phone number
        countryCodeContainer.style.display = 'block';
        input.placeholder = "{{ translate('Enter_mobile_number') }}";
        updatePhoneValidation();
    } else {
        // Hide country code dropdown for email input
        countryCodeContainer.style.display = 'none';
        input.placeholder = "{{ translate('Enter_email_or_phone_number') }}";
        input.removeAttribute("minlength");
        input.removeAttribute("maxlength");
    }
}

function updatePhoneValidation() {
    var inputField = document.getElementById('user_id');
    var countrySelect = document.getElementById('country_code');
    var selectedOption = countrySelect.options[countrySelect.selectedIndex];

    var minLength = selectedOption.getAttribute("data-min-length");
    var maxLength = selectedOption.getAttribute("data-max-length");

    inputField.setAttribute("minlength", minLength);
    inputField.setAttribute("maxlength", maxLength);
}
</script>
@endpush
