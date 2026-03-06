@extends('layouts.back-end.app-branch')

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
        @include('branch-views.business-settings.business-setup-inline-menu')
        <!-- End Inlile Menu -->

        <form action="{{ route('branch.business-settings.branchwise-business-setup.store') }}" method="POST"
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
                                    <option value="{{ $branch->id }}">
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
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Submit')}}</button>
            </div>
        </form>
        <div class="card mb-2">
    <div class="card-header border-0 py-1">
        <div class="d-flex flex-wrap justify-content-between align-items-center w-100">
            <h5 class="card-header-title py-3 d-flex align-items-center mb-2 mb-sm-0">
                <span>{{ \App\CPU\translate('Express Delivery Setup') }}</span>
            </h5>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
            <thead class="thead-light">
                <tr>
                    <th>{{ \App\CPU\translate('Sl.No') }}</th>
                    <th>{{\App\CPU\translate('Branch')}}</th>
                    <th>{{ \App\CPU\translate('Express Delivery') }}</th>
                    <th>{{ \App\CPU\translate('Delivery Amount') }}</th>
                    <th>{{ \App\CPU\translate('Delivery Time (mins)') }}</th>
                    <th>{{ \App\CPU\translate('Start Time') }}</th>
                    <th>{{ \App\CPU\translate('End Time') }}</th>
                    <th>{{ \App\CPU\translate('Created At') }}</th>
                    <th>{{ \App\CPU\translate('Updated At') }}</th>
                    <th>{{ \App\CPU\translate('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($express_list as $key => $row)
                <tr>
                    <td>{{ $express_list->firstItem() + $key }}</td>
                    <td class="text-center">
                        @if(isset($row['branch']) && $row['branch']->name)
                            <span class="badge bg-success text-white">
                                {{ str_replace('_', ' ', $row['branch']->name) }}
                            </span>
                        @else
                            <span class="badge bg-danger text-white">No Branch</span>
                        @endif
                    </td>
                    <td>{{ $row->express_delivery == 1 ? 'ON' : 'OFF' }}</td>
                    <td>{{ $row->express_delivery_amount }}</td>
                    <td>{{ $row->delivery_order_timeline_in_minutes }}</td>
                    <td>{{ $row->express_order_start_time }}</td>
                    <td>{{ $row->express_order_end_time }}</td>
                    <td>{{ date('d M Y h:i A', strtotime($row->created_at)) }}</td>
                    <td>{{ date('d M Y h:i A', strtotime($row->updated_at)) }}</td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center">
                            <!-- Edit -->
                            <button class="btn btn-outline--primary btn-sm square-btn mr-2"
                               title="{{ \App\CPU\translate('Edit') }}"
                               onclick="loadBranchSettings(
                                    '{{ $row->branch_id }}'
                                )">
                               <i class="tio-edit"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted">{{ \App\CPU\translate('No records found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-content-end">
        {{ $express_list->links() }}
    </div>
</div>
<div class="card mb-2">
    <div class="card-header border-0 py-1">
        <div class="d-flex flex-wrap justify-content-between align-items-center w-100">
            <h5 class="card-header-title py-3 d-flex align-items-center mb-2 mb-sm-0">
                <span>{{ \App\CPU\translate('Free Shipping Order Amount') }}</span>
            </h5>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
            <thead class="thead-light">
                <tr>
                    <th>{{ \App\CPU\translate('Sl.No') }}</th>
                    <th>{{\App\CPU\translate('Branch')}}</th>
                    <th>{{ \App\CPU\translate('Free Shipping Minimum Order Amount') }}</th>
                    <th>{{ \App\CPU\translate('Created At') }}</th>
                    <th>{{ \App\CPU\translate('Updated At') }}</th>
                    <th>{{ \App\CPU\translate('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($free_shipping_list as $key => $row)
                <tr>
                    <td>{{ $free_shipping_list->firstItem() + $key }}</td>
                    <td class="text-center">
                        @if(isset($row['branch']) && $row['branch']->name)
                            <span class="badge bg-success text-white">
                                {{ str_replace('_', ' ', $row['branch']->name) }}
                            </span>
                        @else
                            <span class="badge bg-danger text-white">No Branch</span>
                        @endif
                    </td>
                    <td>{{ $row->free_delivery_order_amount }}</td>
                    <td>{{ date('d M Y h:i A', strtotime($row->created_at)) }}</td>
                    <td>{{ date('d M Y h:i A', strtotime($row->updated_at)) }}</td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center">
                            <!-- Edit -->
                            <button class="btn btn-outline--primary btn-sm square-btn mr-2"
                               title="{{ \App\CPU\translate('Edit') }}"
                               onclick="loadBranchSettings(
                                    '{{ $row->branch_id }}'
                                )">
                               <i class="tio-edit"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center text-muted">{{ \App\CPU\translate('No records found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-content-end">
        {{ $free_shipping_list->links() }}
    </div>
</div>
<div class="card mb-2">
    <div class="card-header border-0 py-1">
        <div class="d-flex flex-wrap justify-content-between align-items-center w-100">
            <h5 class="card-header-title py-3 d-flex align-items-center mb-2 mb-sm-0">
                <span>{{ \App\CPU\translate('Platform Fee') }}</span>
            </h5>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
            <thead class="thead-light">
                <tr>
                    <th>{{ \App\CPU\translate('Sl.No') }}</th>
                    <th>{{\App\CPU\translate('Branch')}}</th>
                    <th>{{ \App\CPU\translate('Platform Fee') }}</th>
                    <th>{{ \App\CPU\translate('Created At') }}</th>
                    <th>{{ \App\CPU\translate('Updated At') }}</th>
                    <th>{{ \App\CPU\translate('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($platform_fee_list as $key => $row)
                <tr>
                    <td>{{ $platform_fee_list->firstItem() + $key }}</td>
                    <td class="text-center">
                        @if(isset($row['branch']) && $row['branch']->name)
                            <span class="badge bg-success text-white">
                                {{ str_replace('_', ' ', $row['branch']->name) }}
                            </span>
                        @else
                            <span class="badge bg-danger text-white">No Branch</span>
                        @endif
                    </td>
                    <td>{{ $row->platform_percentage }}</td>
                    <td>{{ date('d M Y h:i A', strtotime($row->created_at)) }}</td>
                    <td>{{ date('d M Y h:i A', strtotime($row->updated_at)) }}</td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center">
                            <!-- Edit -->
                            <button class="btn btn-outline--primary btn-sm square-btn mr-2"
                               title="{{ \App\CPU\translate('Edit') }}"
                               onclick="loadBranchSettings(
                                    '{{ $row->branch_id }}'
                                )">
                               <i class="tio-edit"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center text-muted">{{ \App\CPU\translate('No records found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-content-end">
        {{ $platform_fee_list->links() }}
    </div>
</div>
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
            url: "{{ route('branch.business-settings.branchwise-business-setup.edit-branch-settings') }}",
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
                toggleTimelineRequired();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }


    
    
    
    </script>
    
@endpush
