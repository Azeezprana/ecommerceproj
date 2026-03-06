@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Time Slot'))


@push('css_or_js')
@endpush


@section('content')

<?php
$area_wise_time_slots = \App\CPU\Helpers::get_business_settings('area_wise_time_slots') ?? 0;
?>


    <div class="content container-fluid">


        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/business-setup.png') }}" alt="">
                {{ \App\CPU\translate('Business_Setup') }}
            </h2>
        </div>



        @include('branch-views.business-settings.business-setup-inline-menu')

        <div class="card mb-2">
            <div class="card-header">
                <h5 class="card-title">
                    <span class="card-header-icon">
                        <i class="tio-clock"></i>
                    </span> <span>{{ \App\CPU\translate('Time Slot') }}</span>
                </h5>
                <label class="switcher">
                    <input type="checkbox" onchange="status_change(this)" data-id="time_slot" class="status switcher_input"
                        data-url="{{ route('branch.business-settings.timeSlot.time-slot-restriction-status-change') }}"
                        {{ isset($time_slot_restriction_status) && $time_slot_restriction_status->value == 1 ? 'checked' : '' }}>
                    <span class="switcher_control"></span>
                </label>
            </div>
            <div class="card-body timeSlot-disable">
                <form action="{{ route('branch.business-settings.timeSlot.store') }}" name="timeslotform" onsubmit="return timeslot_from_validate()" method="post">
                    @csrf
                    @if(\App\CPU\Helpers::get_business_settings('area_wise_time_slots'))
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="d-flex flex-wrap">
                                    <div class="me-3">
                                        <input type="checkbox" name="area_wise" value="{{ \App\CPU\translate('Area Wise') }}" id="area_wise">
                                        <label for="area_wise">{{ \App\CPU\translate('Area Wise') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <br>
                    <div class="row">
                        <div class="col-sm-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Branch') }}</label>
                            <select 
                                class="custom-select custom-select text-capitalize min-h-45px"
                                name="branch_id" id="branch_id">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">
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
                                <option value="customer">
                                        {{ \App\CPU\translate('Customer') }}</option>
                                <option value="self_pickup">
                                        {{ \App\CPU\translate('Self Pick up') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-3" id="area_select" style="display:none;">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Area') }}</label>
                            <select class="form-control"
                                id="area" name="area">
                                <option value="null" Selected Disabled>Select Area</option>
                                @foreach ($areas as $area)
                                    @if($area['status'] == 1)
                                    <option value="{{ $area['name'] }}">
                                        {{ $area['name'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-3" id="day_select" style="display:none;">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Select Days')}}</label>
                                <div class="d-flex flex-wrap">
                                    @foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                                        <label class="me-2">
                                            <input type="checkbox" name="days[]" value="{{ $day }}"> {{ $day }} &emsp;
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Time') }}
                                    {{ \App\CPU\translate('Start') }} </label>
                                <input type="time" name="start_time" class="form-control" value="10:30:00"
                                    placeholder="{{ \App\CPU\translate('Ex : 10:30 am') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Time') }}
                                    {{ \App\CPU\translate('Ends') }} </label>
                                <input type="time" name="end_time" class="form-control" value="19:30:00"
                                    placeholder="{{ \App\CPU\translate('5:45 pm') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-3" id="min_order_qty_show" style="display:none;">
                            <label class="title-color">
                                {{ \App\CPU\translate('minimum_order_quantity') }}</label>
                            <input type="number" min="1" value="1" step="1"
                                placeholder="{{ \App\CPU\translate('minimum_order_quantity') }}" name="minimum_order_qty"
                                class="form-control" required>
                        </div>
                         <div class="col-sm-3">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Cut Of') }}
                                    {{ \App\CPU\translate('Time') }} </label>
                                <input type="time" name="cut_off_time" class="form-control" value="19:30:00"
                                    placeholder="{{ \App\CPU\translate('5:45 pm') }}" required>
                            </div>
                        </div>
                       
                    </div>
                    <div class="d-flex justify-content-end pt-3">
                        <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('submit') }}</button>
                    </div>
            </div>


            </form>
           </div>
            <div id="time-slot-container">
            @if($area_wise_time_slots == 1)
            <div class="card  mb-2">
                <div class="card-header border-0 py-1 timeSlot-disable">
                    <h5 class="card-header-title py-3 d-flex align-items-center">
                        <span>{{ \App\CPU\translate('Area Wise Time Slot List') }}</span>
                        <span class="badge badge-soft-info badge-pill ml-1">{{ count($areatimeSlots->where('time_slot_type','customer')) }}</span>
                    </h5>
    
                </div>
                <div class="table-responsive timeSlot-disable">
                    <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                                <th>{{ \App\CPU\translate('Branch Name') }}</th>
                                <th>{{ \App\CPU\translate('Area') }} {{ \App\CPU\translate('Name') }}</th>
                                <th>{{ \App\CPU\translate('Days') }} </th>
                                <th class="text-center">{{ \App\CPU\translate('Start') }} {{ \App\CPU\translate('Time') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('End') }} {{ \App\CPU\translate('Time') }} </th>
                                <th class="text-center">{{ \App\CPU\translate('Cut Off') }} {{ \App\CPU\translate('Time') }} </th>
                                <th class="text-center" hidden>{{ \App\CPU\translate('Order') }} {{ \App\CPU\translate('Qty') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('duration') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                            </tr>
                        </thead>
    
                        <tbody>
                            @foreach ($areatimeSlots->where('time_slot_type','customer') as $key => $timeSlot)
                                <tr>
                                    <td class="text-center">{{ $key + 1 }}</td>
                                    <td class="text-center text-capitalize">
                                        <span class="badge badge-soft-info fz-12">
                                           {{ $timeSlot->branch['name'] ?? ''}}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $timeSlot['area'] ?? '' }}</td>
                                    <td class="text-center">
                                        {{ implode(', ', json_decode($timeSlot['days']) ?? []) }}
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['start_time'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['end_time'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['cut_off_time'] }}</div>
                                    </td>
                                    <td class="text-center" hidden>
                                        <div>{{ $timeSlot['min_order_qty'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $start_time = new DateTime($timeSlot['start_time']);
                                            $duration = $start_time->diff(new DateTime($timeSlot['end_time']));
                                            echo $duration->h . ' hours ' . $duration->i . ' minutes';
                                        @endphp
                                    </td>
                                    <td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox"
                                                onchange="status_change_row(this,'{{ $timeSlot->id }}','{{ $timeSlot->status ? 0 : 1 }}')"
                                                data-id="row_reason" class="status switcher_input"
                                                data-url="{{ route('branch.business-settings.timeSlot.status') }}"
                                                {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
    
                                        <div class="d-flex justify-content-center gap-2">
                                            <a class="btn btn-outline--primary btn-sm square-btn"
                                                title="{{ \App\CPU\translate('Edit') }}"
                                                href="{{ route('branch.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                                title="{{ \App\CPU\translate('Delete') }}"
                                                onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                                <i class="tio-delete"></i>
                                            </a>
                                        </div>
                                        <form
                                            action="{{ route('branch.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
                                            method="post" id="timeSlot-{{ $timeSlot['id'] }}">
                                            @csrf @method('delete')
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="table-responsive mt-4">
                    <div class="d-flex justify-content-lg-end">
                        <!-- Pagination -->
                        {{$areatimeSlots->links()}}
                    </div>
                </div>
                @if(count($areatimeSlots)==0)
                    <div class="text-center p-4">
                        <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                        <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
                    </div>
                @endif
            </div>
            
             <div class="card mb-2">
                <div class="card-header border-0 py-1 timeSlot-disable">
                    <h5 class="card-header-title py-3 d-flex align-items-center">
                        <span>{{ \App\CPU\translate('Self Pickup Area Wise Time Slot List') }}</span>
                        <span class="badge badge-soft-info badge-pill ml-1">{{ count($self_pickup_area_wise_slots->where('time_slot_type','self_pickup')) }}</span>
                    </h5>
    
                </div>
                <div class="table-responsive timeSlot-disable">
                    <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                             <tr>
                                <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                                <th>{{ \App\CPU\translate('Branch') }} {{ \App\CPU\translate('Name') }}</th>
                                <th>{{ \App\CPU\translate('Area') }} {{ \App\CPU\translate('Name') }}</th>
                                <th>{{ \App\CPU\translate('Days') }} </th>
                                <th class="text-center">{{ \App\CPU\translate('Start') }} {{ \App\CPU\translate('Time') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('End') }} {{ \App\CPU\translate('Time') }} </th>
                                 <th class="text-center">{{ \App\CPU\translate('Cut Off') }} {{ \App\CPU\translate('Time') }} </th>
                                <th class="text-center" hidden>{{ \App\CPU\translate('Order') }} {{ \App\CPU\translate('Qty') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('duration') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                            </tr>
                        </thead>
    
                        <tbody>
                            @foreach ($self_pickup_area_wise_slots->where('time_slot_type','self_pickup') as $key => $timeSlot)
                                <tr>
                                    <td class="text-center">{{ $key + 1 }}</td>
                                    <td class="text-center text-capitalize">
                                        <span class="badge badge-soft-info fz-12">
                                           {{ $timeSlot->branch['name'] ?? ''}}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $timeSlot['area'] ?? '' }}</td>
                                    <td class="text-center">
                                        {{ implode(', ', json_decode($timeSlot['days']) ?? []) }}
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['start_time'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['end_time'] }}</div>
                                    </td>
                                     <td class="text-center">
                                        <div>{{ $timeSlot['cut_off_time'] }}</div>
                                    </td>
                                    <td class="text-center" hidden>
                                        <div>{{ $timeSlot['min_order_qty'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $start_time = new DateTime($timeSlot['start_time']);
                                            $duration = $start_time->diff(new DateTime($timeSlot['end_time']));
                                            echo $duration->h . ' hours ' . $duration->i . ' minutes';
                                        @endphp
                                    </td>
                                    <td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox"
                                                onchange="status_change_row(this,'{{ $timeSlot->id }}','{{ $timeSlot->status ? 0 : 1 }}')"
                                                data-id="row_reason" class="status switcher_input"
                                                data-url="{{ route('branch.business-settings.timeSlot.status') }}"
                                                {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
    
                                        <div class="d-flex justify-content-center gap-2">
                                            <a class="btn btn-outline--primary btn-sm square-btn"
                                                title="{{ \App\CPU\translate('Edit') }}"
                                                href="{{ route('branch.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                                title="{{ \App\CPU\translate('Delete') }}"
                                                onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                                <i class="tio-delete"></i>
                                            </a>
                                        </div>
                                        <form
                                            action="{{ route('branch.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
                                            method="post" id="timeSlot-{{ $timeSlot['id'] }}">
                                            @csrf @method('delete')
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="table-responsive mt-4">
                    <div class="d-flex justify-content-lg-end">
                        <!-- Pagination -->
                        {{$self_pickup_area_wise_slots->links()}}
                    </div>
                </div>
                @if(count($self_pickup_area_wise_slots)==0)
                    <div class="text-center p-4">
                        <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                        <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
                    </div>
                @endif
            </div>
            @endif
            <div class="card mb-2">
                <div class="card-header border-0 py-1 timeSlot-disable">
                    <h5 class="card-header-title py-3 d-flex align-items-center">
                        <span>{{ \App\CPU\translate('Time Slot List') }}</span>
                        <span class="badge badge-soft-info badge-pill ml-1">{{ count($timeSlots->where('time_slot_type','customer')) }}</span>
                    </h5>
    
                </div>
                <div class="table-responsive timeSlot-disable">
                    <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                                <th>{{ \App\CPU\translate('Branch') }} {{ \App\CPU\translate('Name') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('Start') }} {{ \App\CPU\translate('Time') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('End') }} {{ \App\CPU\translate('Time') }} </th>
                                 <th class="text-center">{{ \App\CPU\translate('Cut Off') }} {{ \App\CPU\translate('Time') }} </th>
                                <th class="text-center" hidden>{{ \App\CPU\translate('Order') }} {{ \App\CPU\translate('Qty') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('duration') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                            </tr>
                        </thead>
    
                        <tbody>
                            @foreach ($timeSlots->where('time_slot_type','customer') as $key => $timeSlot)
                                <tr>
                                    <td class="text-center">{{ $key + 1 }}</td>
                                    <td class="text-center text-capitalize">
                                        <span class="badge badge-soft-info fz-12">
                                           {{ $timeSlot->branch['name'] ?? ''}}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['start_time'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['end_time'] }}</div>
                                    </td>
                                     <td class="text-center">
                                        <div>{{ $timeSlot['cut_off_time'] }}</div>
                                    </td>
                                    <td class="text-center" hidden>
                                        <div>{{ $timeSlot['min_order_qty'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $start_time = new DateTime($timeSlot['start_time']);
                                            $duration = $start_time->diff(new DateTime($timeSlot['end_time']));
                                            echo $duration->h . ' hours ' . $duration->i . ' minutes';
                                        @endphp
                                    </td>
                                    <td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox"
                                                onchange="status_change_row(this,'{{ $timeSlot->id }}','{{ $timeSlot->status ? 0 : 1 }}')"
                                                data-id="row_reason" class="status switcher_input"
                                                data-url="{{ route('branch.business-settings.timeSlot.status') }}"
                                                {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
    
                                        <div class="d-flex justify-content-center gap-2">
                                            <a class="btn btn-outline--primary btn-sm square-btn"
                                                title="{{ \App\CPU\translate('Edit') }}"
                                                href="{{ route('branch.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                                title="{{ \App\CPU\translate('Delete') }}"
                                                onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                                <i class="tio-delete"></i>
                                            </a>
                                        </div>
                                        <form
                                            action="{{ route('branch.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
                                            method="post" id="timeSlot-{{ $timeSlot['id'] }}">
                                            @csrf @method('delete')
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="table-responsive mt-4">
                    <div class="d-flex justify-content-lg-end">
                        <!-- Pagination -->
                        {{$timeSlots->links()}}
                    </div>
                </div>
                @if(count($timeSlots)==0)
                    <div class="text-center p-4">
                        <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                        <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
                    </div>
                @endif
            </div>
            
            <div class="card mb-2">
                <div class="card-header border-0 py-1 timeSlot-disable">
                    <h5 class="card-header-title py-3 d-flex align-items-center">
                        <span>{{ \App\CPU\translate('Self Pickup Time Slot List') }}</span>
                        <span class="badge badge-soft-info badge-pill ml-1">{{ count($self_pickup_time_slots->where('time_slot_type','self_pickup')) }}</span>
                    </h5>
    
                </div>
                <div class="table-responsive timeSlot-disable">
                    <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                                <th>{{ \App\CPU\translate('Branch') }} {{ \App\CPU\translate('Name') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('Start') }} {{ \App\CPU\translate('Time') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('End') }} {{ \App\CPU\translate('Time') }} </th>
                                <th class="text-center">{{ \App\CPU\translate('Cut Off') }} {{ \App\CPU\translate('Time') }} </th>
                                <th class="text-center" hidden>{{ \App\CPU\translate('Order') }} {{ \App\CPU\translate('Qty') }}
                                </th>
                                <th class="text-center">{{ \App\CPU\translate('duration') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                            </tr>
                        </thead>
    
                        <tbody>
                            @foreach ($self_pickup_time_slots->where('time_slot_type','self_pickup') as $key => $timeSlot)
                                <tr>
                                    <td class="text-center">{{ $key + 1 }}</td>
                                    <td class="text-center text-capitalize">
                                        <span class="badge badge-soft-info fz-12">
                                           {{ $timeSlot->branch['name'] ?? ''}}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['start_time'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <div>{{ $timeSlot['end_time'] }}</div>
                                    </td>
                                     <td class="text-center">
                                        <div>{{ $timeSlot['cut_off_time'] }}</div>
                                    </td>
                                    <td class="text-center" hidden>
                                        <div>{{ $timeSlot['min_order_qty'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $start_time = new DateTime($timeSlot['start_time']);
                                            $duration = $start_time->diff(new DateTime($timeSlot['end_time']));
                                            echo $duration->h . ' hours ' . $duration->i . ' minutes';
                                        @endphp
                                    </td>
                                    <td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox"
                                                onchange="status_change_row(this,'{{ $timeSlot->id }}','{{ $timeSlot->status ? 0 : 1 }}')"
                                                data-id="row_reason" class="status switcher_input"
                                                data-url="{{ route('branch.business-settings.timeSlot.status') }}"
                                                {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
    
                                        <div class="d-flex justify-content-center gap-2">
                                            <a class="btn btn-outline--primary btn-sm square-btn"
                                                title="{{ \App\CPU\translate('Edit') }}"
                                                href="{{ route('branch.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                                title="{{ \App\CPU\translate('Delete') }}"
                                                onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                                <i class="tio-delete"></i>
                                            </a>
                                        </div>
                                        <form
                                            action="{{ route('branch.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
                                            method="post" id="timeSlot-{{ $timeSlot['id'] }}">
                                            @csrf @method('delete')
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="table-responsive mt-4">
                    <div class="d-flex justify-content-lg-end">
                        <!-- Pagination -->
                        {{$self_pickup_time_slots->links()}}
                    </div>
                </div>
                @if(count($self_pickup_time_slots)==0)
                    <div class="text-center p-4">
                        <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                        <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
                    </div>
                @endif
            </div></div>
           
           
            
        







    </div>





@endsection

@push('script')
    <script>
        window.existingTimeSlots = @json($allTimeSLots ?? []);
    </script>
    <script src="{{ asset('public/assets/back-end') }}/js/tags-input.min.js"></script>
    <script>
        $(".js-example-responsive").select2({
            theme: "classic",
            placeholder: "Select Country",
            allowClear: true,

        });
        $('.select2-search__field').css('width', '100%');

        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>
    <script>
        debugger;
        let time_slot_restriction_status =
            {{ isset($time_slot_restriction_status) ? $time_slot_restriction_status->value : 0 }};


        if (time_slot_restriction_status == 0) {
            debugger;
            $(".timeSlot-disable").hide();
            $('#time-slot-container').slideUp();
        }


        function status_change(t) {

            const $checkbox = $(t);
            const url = $checkbox.data('url');
        
            // 🔑 store previous state
            const previousState = !$checkbox.prop('checked');
            const newStatus = $checkbox.prop('checked') ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
        
                // ❌ Cancel → revert toggle
                if (!result.value) {
                    $checkbox.prop('checked', previousState);
                    return;
                }
        
                // ✅ Confirmed → proceed
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    }
                });
        
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        status: newStatus
                    },
                    success: function (data) {
                        if (data.status === true) {
        
                            toastr.success(data.message);
        
                            const $card = $checkbox.closest('.card');
        
                            if (newStatus === 0) {
                                $card.find('.card-body').hide();
                                $card.find('.table-responsive').hide();
                            } else {
                                $card.find('.card-body').show();
                                $card.find('.table-responsive').show();
                            }
                            
                            if (newStatus === 1) {
                                $('#time-slot-container').slideDown();
                            } else {
                                $('#time-slot-container').slideUp();
                            }
        
                        } else {
                            toastr.error('Status update failed');
                            $checkbox.prop('checked', previousState);
                        }
                    },
                    error: function () {
                        toastr.error('Something went wrong');
                        $checkbox.prop('checked', previousState);
                    }
                });
            });
        }
        
        function status_change_row(t, id) {
            debugger;
            const $checkbox = $(t);
            const url = $checkbox.data('url');
        
            // 🔑 STORE PREVIOUS STATE
            const previousState = !$checkbox.prop('checked');
            const newStatus = $checkbox.prop('checked') ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status?',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
        
                // ❌ CANCEL → revert checkbox
                if (!result.value) {
                    $checkbox.prop('checked', previousState);
                    return;
                }
        
                // ✅ CONFIRMED → proceed
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    }
                });
        
                $.ajax({
                    url: url,
                    method: 'GET', // 🔒 use POST, not GET
                    data: {
                        id: id,
                        status: newStatus
                    },
                    success: function (data) {
                        if (data.status == 1) {
                            toastr.success(data.message);
                        } else {
                            toastr.error('Status update failed');
                            $checkbox.prop('checked', previousState);
                        }
                    },
                    error: function () {
                        toastr.error('Something went wrong');
                        $checkbox.prop('checked', previousState);
                    }
                });
            });
        }
    </script>
    <script>
    // function timeslot_from_validate(){
    //     // let branch_id = document.forms["timeslotform"]["branch_id"].value;
    //     // if(branch_id==''||branch_id==null||branch_id=="null"){
    //     //     Swal.fire({
    //     //         type: 'error',
    //     //         title: 'Time Slot Creation',
    //     //         text: 'Please Select the Branch'
    //     //     });
    //     //     return false;
    //     // }
    // }
    
    function select_type(value){
        debugger;
        if(value=='delivery'){
            
            document.getElementById('min_order_qty_show').style.display = 'none';
        }else{
            document.getElementById('min_order_qty_show').style.display = 'inline-block';
        }
        
        
        
        
    }
    </script>
    <script>
        $(document).ready(function () {
            $('#area_wise').change(function () {
                if ($(this).is(':checked')) {
                    $('#area_select, #day_select').show();  // Show area and days selection
                } else {
                    $('#area_select, #day_select').hide();  // Hide area and days selection
                }
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
        
            const areaWise = document.getElementById('area_wise');
            const areaSelect = document.getElementById('area_select');
            const daySelect = document.getElementById('day_select');
            const minQty = document.getElementById('min_order_qty_show');
        
            function toggleAreaWise() {
                if (areaWise && areaWise.checked) {
                    areaSelect.style.display = 'block';
                    daySelect.style.display = 'block';
                    minQty.style.display = 'block';
                } else {
                    areaSelect.style.display = 'none';
                    daySelect.style.display = 'none';
                    minQty.style.display = 'none';
                }
            }
        
            if (areaWise) {
                areaWise.addEventListener('change', toggleAreaWise);
                toggleAreaWise();
            }
        });
    </script>

    <script>
        function timeslot_from_validate() {
        
            const branchId = document.getElementById('branch_id')?.value;
            const type = document.getElementById('type')?.value;
            const startTime = document.querySelector('input[name="start_time"]')?.value;
            const endTime = document.querySelector('input[name="end_time"]')?.value;
            const minQty = document.querySelector('input[name="minimum_order_qty"]')?.value;
            const areaWise = document.getElementById('area_wise')?.checked;
            const area = document.getElementById('area')?.value;
            
            if (!branchId) {
                toastr.error('Please select branch');
                return false;
            }
            
            if (!type || type === 'null') {
                toastr.error('Please select type');
                return false;
            }
            
            if (!startTime || !endTime) {
                toastr.error('Start time and end time are required');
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
            
                const daysChecked = document.querySelectorAll('input[name="days[]"]:checked');
                if (daysChecked.length === 0) {
                    toastr.error('Please select at least one day');
                    return false;
                }
            }
            
            if (!minQty || minQty < 1) {
                toastr.error('Minimum order quantity is required');
                return false;
            }
            
            // 🔍 DUPLICATE CHECK ONLY
            for (let slot of window.existingTimeSlots) {
            
                const existStart = slot.start_time.substring(0,5);
                const existEnd   = slot.end_time.substring(0,5);
            
                if (
                    existStart === startTime &&
                    existEnd === endTime &&
                    String(slot.branch_id) === String(branchId) &&
                    slot.time_slot_type === type &&
                    (
                        (area === null && slot.area === null) ||
                        (area !== null && slot.area === area)
                    )
                ) {
                    toastr.error('This time slot already exists');
                    return false;
                }
            }
            
            return true;
        }
    </script>


@endpush
