@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Branch_wise_business_setup'))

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
        @include('admin-views.business-settings.business-setup-inline-menu')
        <!-- End Inlile Menu -->

        <form action="{{ route('admin.business-settings.branchwise-business-setup.store') }}" method="POST"
                enctype="multipart/form-data">
            @csrf
            <!-- Business Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0 text-capitalize d-flex gap-1">
                        <i class="tio-briefcase"></i>
                        {{\App\CPU\translate('Branch_wise_business_setup')}}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Branch') }}<span class="text-danger">*</span></label>
                            <select 
                                class="custom-select custom-select text-capitalize min-h-45px"
                                name="branch_id" id="branch_id_form">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ $branch->id == $selected_branch_id ? 'selected' : '' }} >
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-4 col-12">
                            <div class="form-group">
                                <label class="title-color d-flex gap-1">{{ \App\CPU\translate('express_delivery') }}
                                    <span class="text-danger">*</span></label>

                                <div class="input-group input-group-md-down-break">
                                    <!-- Custom Radio -->
                                    <div class="form-control">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" class="custom-control-input" value="1"
                                                name="express_delivery" id="express_delivery_on">
                                            <label class="custom-control-label"
                                                for="express_delivery_on">{{ \App\CPU\translate('on') }}</label>
                                        </div>
                                    </div>
                                    <!-- End Custom Radio -->

                                    <!-- Custom Radio -->
                                    <div class="form-control">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" class="custom-control-input" value="0"
                                                name="express_delivery" id="express_delivery_off" checked>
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
                                    {{ \App\CPU\translate('delivery_order_timeline_in_minutes') }}<span id="timeline-required" class="text-danger" style="display:none">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    name="delivery_order_timeline_in_minutes" 
                                    class="form-control" 
                                    step="1"
                                    value="{{ old('delivery_order_timeline_in_minutes', 0) }}"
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
                                    name="express_delivery_amount" 
                                    class="form-control" 
                                    min="0" 
                                    step="0.01"
                                    value="{{ old('express_delivery_amount', 0) }}"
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
                                    
                                    name="express_order_end_time" 
                                    class="form-control" 
                                    onchange="validateTime()">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="title-color d-flex">
                                    {{\App\CPU\translate('Free')}} {{\App\CPU\translate('Shipping')}} {{\App\CPU\translate('Minimum')}} {{\App\CPU\translate('OrderAmount')}}
                                </label>

                                <input type="number"
                                    name="free_delivery_order_amount"
                                    step="0.01"
                                    class="form-control"
                                    value="{{ old('free_delivery_order_amount', 0) }}"
                                                                        oninput="validateNumberInput(this, 5)"
                                    placeholder="100">
                            </div>
                        </div>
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
                                    value="{{ old('platform_percentage', 0) }}"
                                    placeholder="Enter platform %">
                            </div>
                        </div>
                        
                          <div class="col-md-4 col-12">
                            <div class="form-group">
                                <label class="title-color d-flex gap-1">{{ \App\CPU\translate('free_product_delete_icon') }}
                                    <span class="text-danger">*</span></label>

                                <div class="input-group input-group-md-down-break">
                                    <!-- Custom Radio -->
                                    <div class="form-control">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" class="custom-control-input" value="1"
                                                name="free_product_delete_icon" id="free_product_delete_icon_on">
                                            <label class="custom-control-label"
                                                for="free_product_delete_icon_on">{{ \App\CPU\translate('on') }}</label>
                                        </div>
                                    </div>
                                    <!-- End Custom Radio -->

                                    <!-- Custom Radio -->
                                    <div class="form-control">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" class="custom-control-input" value="0"
                                                name="free_product_delete_icon" id="free_product_delete_icon_off" checked>
                                            <label class="custom-control-label"
                                                for="free_product_delete_icon_off">{{ \App\CPU\translate('off') }}</label>
                                        </div>
                                    </div>
                                    <!-- End Custom Radio -->
                                </div>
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
        
    function toggleTimelineRequired() {
        const isOn = document.getElementById('express_delivery_on').checked;
        const star = document.getElementById('timeline-required');
    
        if (isOn) {
            star.style.display = 'inline';
        } else {
            star.style.display = 'none';
        }
    }
    
    document.getElementById('express_delivery_on')
        .addEventListener('change', toggleTimelineRequired);
    
    document.getElementById('express_delivery_off')
        .addEventListener('change', toggleTimelineRequired);
    
    // Run on page load also (important for edit mode)
    toggleTimelineRequired();
    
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
        
    function validateNumberInput(input) {
        const value = input.value;
        // Allow empty
        if (value === '') return;
    
        // Regular expression: 1-6 digits before decimal, optional decimal, up to 3 digits after
        const regex = /^(\d{1,5})(\.\d{0,3})?$/;
    
        // If input does NOT match, revert to previous valid value
        if (!regex.test(value)) {
            // Remove last entered character
            input.value = input.value.slice(0, -1);
        }
    }
    
    function loadBranchSettings(branchId) {
        $.ajax({
            url: "{{ route('admin.business-settings.branchwise-business-setup.edit-branch-settings') }}",
            type: 'POST',
            data: {
                branch_id: branchId,
                _token: '{{ csrf_token() }}'
            },
            success: function(res) {
                if (!res.success) {
                    toastr.error(res.message || "Failed to load branch settings.");
                    return;
                }
    
                // SELECT BRANCH IN DROPDOWN
                $('#branch_id_form').val(res.branch_id).trigger('change');
    
                // EXPRESS
                $('input[name="express_delivery"][value="'+res.express.express_delivery+'"]').prop('checked', true);
                $('input[name="express_delivery_amount"]').val(res.express.express_delivery_amount);
                $('input[name="delivery_order_timeline_in_minutes"]').val(res.express.delivery_order_timeline_in_minutes);
                $('input[name="express_order_start_time"]').val(res.express.express_order_start_time);
                $('input[name="express_order_end_time"]').val(res.express.express_order_end_time);
    
                // FREE SHIPPING
                $('input[name="free_delivery_order_amount"]').val(res.freeShipping.free_delivery_order_amount);
    
                // PLATFORM
                $('input[name="platform_percentage"]').val(res.platform.platform_percentage);
                $('input[name="free_product_delete_icon"][value="'+res.freeproductdeleteicon.freeproductdeleteicon+'"]').prop('checked', true);
                toggleTimelineRequired();
            }
        });
    }

    $(document).ready(function () {
        // 1) On page load – load settings for the initially selected branch
        const initialBranchId = $('#branch_id_form').val();
        if (initialBranchId) {
            loadBranchSettings(initialBranchId);
        }
    });
    
    
    
    </script>
    
@endpush
