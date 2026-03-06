@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('express_delivery'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/business-setup.png')}}" alt="">
                {{\App\CPU\translate('Business_Setup')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Inlile Menu -->
        @include('branch-views.business-settings.business-setup-inline-menu')
        <!-- End Inlile Menu -->

        <div class="alert alert-danger d-none mb-3" role="alert">
            {{\App\CPU\translate('changing_some_settings_will_take_time_to_show_effect_please_clear_session_or_wait_for_60_minutes_else_browse_from_incognito_mode')}}
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="border rounded border-color-c1 px-4 py-3 d-flex justify-content-between mb-1">
                    @php($config=\App\CPU\Helpers::get_business_settings('maintenance_mode'))
                    <h5 class="mb-0 d-flex gap-1 c1">
                        <!-- <i class="tio-settings-outlined"></i> -->
                        {{\App\CPU\translate('maintenance_mode')}}
                    </h5>
                    <div class="position-relative">
                        <label class="switcher">
                            <input type="checkbox" class="switcher_input" onclick="maintenance_mode()"
                                {{isset($config) && $config?'checked':''}}>
                            <span class="switcher_control"></span>
                        </label>
                    </div>
                </div>
                <p>*{{\App\CPU\translate('By_turning_on_maintaince_mode,_all_your_app_and_customer_side_website_will_be_off._Only_admin_panel_and_seller_panel_will_be_functional')}}</p>
            </div>
        </div>

        <form action="{{ route('branch.business-settings.platform-fee.update') }}" method="POST"
                enctype="multipart/form-data">
            @csrf
            <!-- Business Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0 text-capitalize d-flex gap-1">
                        <i class="tio-briefcase"></i>
                        {{ \App\CPU\translate('platform_fee') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="title-color d-flex">
                                    {{ \App\CPU\translate('platform_fee') }}
                                </label>

                                <input type="number"
                                    name="platform_percentage"
                                    class="form-control"
                                    min="0"
                                    step="0.001"
                                    oninput="validateNumberInput(this)"
                                    value="{{ $platform_percentage }}"
                                    placeholder="Enter platform %">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Submit')}}</button>
            </div>
        </form>
    </div>
@endsection

@push('script')
    <script src="{{asset('public/assets/back-end')}}/js/tags-input.min.js"></script>
    <script src="{{ asset('public/assets/select2/js/select2.min.js')}}"></script>


    <script>
        @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
        @php($language = $language->value ?? null)
        let language = {{$language}};
        $('#language').val(language);
    </script>

    <script>
        function maintenance_mode() {
            @if(env('APP_MODE')=='demo')
            call_demo();
            @else
            Swal.fire({
                title: '{{\App\CPU\translate('Are you sure')}}?',
                text: '{{\App\CPU\translate('Be careful before you turn on/off maintenance mode')}}',
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#377dff',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.get({
                        url: '{{route('branch.maintenance-mode')}}',
                        contentType: false,
                        processData: false,
                        beforeSend: function () {
                            $('#loading').show();
                        },
                        success: function (data) {
                            toastr.success(data.message);
                        },
                        complete: function () {
                            $('#loading').hide();
                        },
                    });
                } else {
                    location.reload();
                }
            })
            @endif
        };

    </script>
    <script>
    function validateNumberInput(input) {
        const value = input.value;
        // Allow empty
        if (value === '') return;
    
        // Regular expression: 1-6 digits before decimal, optional decimal, up to 3 digits after
        const regex = /^(\d{1,6})(\.\d{0,3})?$/;
    
        // If input does NOT match, revert to previous valid value
        if (!regex.test(value)) {
            // Remove last entered character
            input.value = input.value.slice(0, -1);
        }
    }
    </script>
    
@endpush
