@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('express_delivery'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@php($express_delivery = $expressDelivery->express_delivery ?? 0)
@php($delivery_order_timeline_in_minutes = $expressDelivery->delivery_order_timeline_in_minutes ?? 5)
@php($express_delivery_amount = $expressDelivery->express_delivery_amount ?? 0)
@php($express_order_start_time = $expressDelivery->express_order_start_time ?? '')
@php($express_order_end_time = $expressDelivery->express_order_end_time ?? '')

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

        <form action="{{ route('branch.business-settings.express-delivery.update') }}" method="POST"
                enctype="multipart/form-data">
            @csrf
            <!-- Business Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0 text-capitalize d-flex gap-1">
                        <i class="tio-briefcase"></i>
                        {{\App\CPU\translate('Express_delivery_Information')}}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        
                        <div class="col-md-4 col-12">
                            <div class="form-group">
                                <label class="title-color d-flex gap-1">{{ \App\CPU\translate('express_delivery') }}
                                    <span class="text-danger">*</span></label>

                                <div class="input-group input-group-md-down-break">
                                    <!-- Custom Radio -->
                                    <div class="form-control">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" class="custom-control-input" value="1"
                                                name="express_delivery" id="express_delivery_on"
                                                {{ isset($express_delivery) && $express_delivery == 1 ? 'checked' : '' }}>
                                            <label class="custom-control-label"
                                                for="express_delivery_on">{{ \App\CPU\translate('on') }}</label>
                                        </div>
                                    </div>
                                    <!-- End Custom Radio -->

                                    <!-- Custom Radio -->
                                    <div class="form-control">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" class="custom-control-input" value="0"
                                                name="express_delivery" id="express_delivery_off"
                                                {{ isset($express_delivery) && $express_delivery == 0 ? 'checked' : '' }}>
                                            <label class="custom-control-label"
                                                for="express_delivery_off">{{ \App\CPU\translate('off') }}</label>
                                        </div>
                                    </div>
                                    <!-- End Custom Radio -->
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="input-label text-capitalize">
                                    {{ \App\CPU\translate('delivery_order_timeline_in_minutes') }}
                                </label>
                                <input 
                                    type="number" 
                                    value="{{ $delivery_order_timeline_in_minutes }}"
                                    name="delivery_order_timeline_in_minutes" 
                                    class="form-control" 
                                    min="5"
                                    step="1"
                                    required
                                    oninput="validateNumberInput(this, 5)"
                                >
                                <small class="text-muted">Minimum allowed time is 5 minutes.</small>
                            </div>
                        </div>
                        
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="input-label text-capitalize">
                                    {{ \App\CPU\translate('express_delivery_amount') }}
                                </label>
                                <input 
                                    type="number" 
                                    value="{{ $express_delivery_amount }}"
                                    name="express_delivery_amount" 
                                    class="form-control" 
                                    min="0" 
                                    step="0.01"
                                    required
                                    oninput="validateNumberInput(this, 0)"
                                >
                                <small class="text-muted">Enter an amount of 0 or more.</small>
                            </div>
                        </div>
                        
                         <div class="col-md-4">
                            <label for="startTime" class="form-label">{{\App\CPU\translate('Express Delivery Start Time')}}</label>
                            <div class="input-group">
                                <span class="input-group-text">{{\App\CPU\translate('Start')}}</span>
                                <input 
                                    type="time" 
                                    id="startTime" 
                                    value="{{ $express_order_start_time ? $express_order_start_time : '' }}"
                                    name="express_order_start_time" 
                                    class="form-control" 
                                    onchange="validateTime()">
                            </div>
                        </div>
                        
                      
                        
                         <div class="col-md-4">
                            <label for="endTime" class="form-label">{{\App\CPU\translate('Express Delivery End Time')}}</label>
                            <div class="input-group">
                                <span class="input-group-text">{{\App\CPU\translate('End')}}</span>
                                <input 
                                    type="time" 
                                    id="endTime" 
                                    
                                     value="{{ $express_order_end_time ? $express_order_end_time : '' }}"
                                    name="express_order_end_time" 
                                    class="form-control" 
                                    onchange="validateTime()">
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
     
        input.value = input.value
        .replace(/[^0-9.]/g, '')   // Allow only numbers and dot
        .replace(/(\..*)\./g, '$1') // Prevent multiple dots
        .replace(/^0+(\d)/, '$1')  // Remove unnecessary leading zeros
        .replace(/^(\d{6})\d*(\..*)?$/, '$1$2') // Limit to 6 digits before the decimal
        .replace(/(\.\d{3})\d+/, '$1'); // Allow up to 3 decimal places
    }
    
    function validateTime() {
            const startTime = document.getElementById('startTime').value;
            const endTime = document.getElementById('endTime').value;
            
            if (startTime && endTime) {
                if (startTime >= endTime) {
                    toastr.error('End time must be greater than start time.');
                    // Optional: Reset the end time if invalid
                    document.getElementById('endTime').value = '';
                }
            }
        }
    
    
    
    </script>
    
@endpush
