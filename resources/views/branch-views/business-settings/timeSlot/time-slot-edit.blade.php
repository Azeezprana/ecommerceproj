@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Update Time Slot'))

@section('content')
    <div class="content container-fluid">
        
        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/business-setup.png') }}" alt="">
                {{ \App\CPU\translate('Business_Setup') }}
            </h2>
        </div>
        
        @include('branch-views.business-settings.business-setup-inline-menu')
        
        
        <div class="card">
            
            <div class="card-header">
                <h5 class="card-title">
                    <i class="tio-clock"></i> {{ \App\CPU\translate('Edit Time Slot') }}
                </h5>
            </div>
            
            <div class="card-body">
                <form action="{{ route('branch.business-settings.timeSlot.update', [$timeSlot->id]) }}"
                  id="timeslotform"
                  method="post"
                  onsubmit="return timeslot_from_validate()">
                    @csrf
                    
                    @if(\App\CPU\Helpers::get_business_settings('area_wise_time_slots') || isset($timeSlot['area']) && $timeSlot['area'])
                    <div class="row mb-3">
                        <div class="col-sm-12">
                            <div class="d-flex flex-wrap">
                                <div class="me-3">
                                    <input type="checkbox" {{ isset($timeSlot['area']) && $timeSlot['area'] ? 'checked' : ''}} name="area_wise" value="{{ \App\CPU\translate('Area Wise') }}" id="area_wise">
                                    <label for="area_wise">{{ \App\CPU\translate('Area Wise') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    
                    <div class="row">
                        
                        <div class="col-sm-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Branch') }}</label>
                            <select 
                                class="custom-select custom-select text-capitalize min-h-45px"
                                name="branch_id" id="branch_id">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ $timeSlot['branch_id'] == $branch['id'] ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-sm-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Type') }}</label>
                            <select class="form-control"
                                id="type" name="type" onchange="select_type(this.value)">
                                <option value="null" Selected Disabled>{{ \App\CPU\translate('Select Type') }}</option>
                                <option value="customer" {{ "customer" == $timeSlot['time_slot_type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Customer') }}</option>
                                <option value="self_pickup" {{ "self_pickup" == $timeSlot['time_slot_type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Self Pick up') }}</option>
                                
                            </select>
                        </div>
                        
                        <div class="col-sm-3" id="area_select" style="{{ isset($timeSlot['area']) && $timeSlot['area'] ? 'display:block;' : 'display:none;' }}">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Area') }}</label>
                            <select class="form-control"
                                id="area" name="area">
                                <option value="null" Selected Disabled>Select Area</option>
                                @foreach ($areas as $area)
                                    @if($area['status'] == 1)
                                    <option value="{{ $area['name'] }}" {{ $area['name'] == $timeSlot['area'] ? 'selected' : '' }}>
                                        {{ $area['name'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-sm-3" id="day_select" style="{{ isset($timeSlot['area']) && $timeSlot['area'] ? 'display:block;' : 'display:none;' }}">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Select Days')}}</label>
                                <div class="d-flex flex-wrap">
                                    @foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                                        <label class="me-2">
                                            <input type="checkbox" name="days[]" value="{{ $day }}" 
                                                @if(in_array($day, json_decode($timeSlot['days'] ?? '[]')))
                                                    checked
                                                @endif
                                            > {{ $day }} &emsp;
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Time') }}
                                    {{ \App\CPU\translate('Start') }}</label>
                                <input type="time" value="{{ $timeSlot['start_time'] }}" name="start_time"
                                    class="form-control">
                            </div>
                        </div>
                        
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Time') }}
                                    {{ \App\CPU\translate('Ends') }}</label>
                                <input type="time" value="{{ $timeSlot['end_time'] }}" name="end_time"
                                    class="form-control">
                            </div>
                        </div>
                        
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Cut Off') }}
                                    {{ \App\CPU\translate('Time') }}</label>
                                <input type="time" value="{{ $timeSlot['cut_off_time'] }}" name="cut_off_time"
                                    class="form-control">
                            </div>
                        </div>
                        
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('minimum_order_quantity') }}</label>
                                <input type="number" value="{{ $timeSlot['min_order_qty'] }}" name="minimum_order_qty"
                                    class="form-control">
                            </div>
                        </div>
                        
                    </div>
                    <div class="d-flex justify-content-end pt-3">
                        <!-- <button type="reset" class="btn btn--reset">{{ \App\CPU\translate('reset') }}</button> -->
                        <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('update') }}</button>
                    </div>
                </form>
            </div>
            <!-- End Table -->
        </div>
    </div>

@endsection

@push('script_2')
<script>
    window.existingTimeSlots = @json($allTimeSlots);
    window.currentTimeSlotId = {{ $timeSlot->id }};

    function toggleMinQty() {
        document.getElementById('min_order_qty_show').style.display = 'block';
    }

    document.getElementById('area_wise')?.addEventListener('change', function () {
        document.getElementById('area_select').style.display = this.checked ? 'block' : 'none';
        document.getElementById('day_select').style.display = this.checked ? 'block' : 'none';
    });

    function timeslot_from_validate() {

        const branchId = document.getElementById('branch_id').value;
        const type = document.getElementById('type').value;
        const startTime = document.querySelector('[name="start_time"]').value.substring(0,5);
        const endTime = document.querySelector('[name="end_time"]').value.substring(0,5);
        const areaWise = document.getElementById('area_wise')?.checked;
        const area = document.getElementById('area')?.value;
        const minQty = document.querySelector('[name="minimum_order_qty"]').value;

        if (!branchId || !type || !startTime || !endTime) {
            toastr.error('All required fields must be filled');
            return false;
        }

        if (startTime >= endTime) {
            toastr.error('End time must be after start time');
            return false;
        }

        if (areaWise) {
            if (!area || area === 'null') {
                toastr.error('Please select area');
                return false;
            }
            if (document.querySelectorAll('input[name="days[]"]:checked').length === 0) {
                toastr.error('Please select at least one day');
                return false;
            }
        }

        if (!minQty || minQty < 1) {
            toastr.error('Minimum order quantity is required');
            return false;
        }

        for (let slot of window.existingTimeSlots) {
            if (String(slot.id) === String(window.currentTimeSlotId)) continue;

            if (
                slot.start_time.substring(0,5) === startTime &&
                slot.end_time.substring(0,5) === endTime &&
                String(slot.branch_id) === String(branchId) &&
                slot.time_slot_type === type &&
                ((area === null && slot.area === null) || slot.area === area)
            ) {
                toastr.error('This time slot already exists');
                return false;
            }
        }

        return true;
    }
</script>
@endpush
