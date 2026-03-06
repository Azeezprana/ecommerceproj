@extends('layouts.back-end.app')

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
        @include('admin-views.business-settings.business-setup-inline-menu')
        <!-- End Inlile Menu -->

        <form action="{{ route('admin.business-settings.express-delivery.update') }}" method="POST"
                enctype="multipart/form-data">
            @csrf
            @if(session()->get('admin_branch_id') == "all")
            <span class="text-danger">{{\App\CPU\translate('Note: Showing main branch details.')}}</span>
            @endif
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
                                    value="{{ $express_order_start_time ? date('H:i', strtotime($express_order_start_time)) : '' }}"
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
                                    
                                     value="{{ $express_order_end_time ? date('H:i', strtotime($express_order_end_time)) : '' }}"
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
