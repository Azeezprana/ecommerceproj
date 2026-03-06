<div class="card mb-2">
    <div class="card-body">
        <form action="{{ route('admin.business-settings.timeSlot.store') }}" name="timeslotform" onsubmit="return timeslot_from_validate()" method="post">
            @csrf
            <div class="row">
                @if($area_wise_time_slots)
                
                    <div class="col-sm-12">
                        <div class="d-flex flex-wrap">
                            <div class="me-3">
                                <input type="checkbox" name="area_wise" value="{{ \App\CPU\translate('Area Wise') }}" id="area_wise">
                                <label for="area_wise">{{ \App\CPU\translate('Area Wise') }}</label>
                            </div>
                        </div>
                    </div>
                
                @endif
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
        </form>
    </div>
</div>
@if($area_wise_time_slots == 1)
    <div class="card  mb-2">
        <div class="card-header border-0 py-1">
            <h5 class="card-header-title py-3 d-flex align-items-center">
                <span>{{ \App\CPU\translate('Area Wise Time Slot List') }}</span>
                <span class="badge badge-soft-info badge-pill ml-1">{{ count($areatimeSlots->where('time_slot_type','customer')) }}</span>
            </h5>

        </div>
        <div class="table-responsive">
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
                                        data-url="{{ route('admin.business-settings.timeSlot.status') }}"
                                        {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                    <span class="switcher_control"></span>
                                </label>
                            </td>
                            <td>

                                <div class="d-flex justify-content-center gap-2">
                                    <a class="btn btn-outline--primary btn-sm square-btn"
                                        title="{{ \App\CPU\translate('Edit') }}"
                                        href="{{ route('admin.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                        <i class="tio-edit"></i>
                                    </a>
                                    <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                        title="{{ \App\CPU\translate('Delete') }}"
                                        onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                        <i class="tio-delete"></i>
                                    </a>
                                </div>
                                <form
                                    action="{{ route('admin.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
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
        <div class="card-header border-0 py-1">
            <h5 class="card-header-title py-3 d-flex align-items-center">
                <span>{{ \App\CPU\translate('Self Pickup Area Wise Time Slot List') }}</span>
                <span class="badge badge-soft-info badge-pill ml-1">{{ count($self_pickup_area_wise_slots->where('time_slot_type','self_pickup')) }}</span>
            </h5>

        </div>
        <div class="table-responsive">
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
                                        data-url="{{ route('admin.business-settings.timeSlot.status') }}"
                                        {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                    <span class="switcher_control"></span>
                                </label>
                            </td>
                            <td>

                                <div class="d-flex justify-content-center gap-2">
                                    <a class="btn btn-outline--primary btn-sm square-btn"
                                        title="{{ \App\CPU\translate('Edit') }}"
                                        href="{{ route('admin.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                        <i class="tio-edit"></i>
                                    </a>
                                    <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                        title="{{ \App\CPU\translate('Delete') }}"
                                        onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                        <i class="tio-delete"></i>
                                    </a>
                                </div>
                                <form
                                    action="{{ route('admin.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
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
    <div class="card-header border-0 py-1">
        <h5 class="card-header-title py-3 d-flex align-items-center">
            <span>{{ \App\CPU\translate('Time Slot List') }}</span>
            <span class="badge badge-soft-info badge-pill ml-1">{{ count($timeSlots->where('time_slot_type','customer')) }}</span>
        </h5>

    </div>
    <div class="table-responsive">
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
                                    data-url="{{ route('admin.business-settings.timeSlot.status') }}"
                                    {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                <span class="switcher_control"></span>
                            </label>
                        </td>
                        <td>

                            <div class="d-flex justify-content-center gap-2">
                                <a class="btn btn-outline--primary btn-sm square-btn"
                                    title="{{ \App\CPU\translate('Edit') }}"
                                    href="{{ route('admin.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                    <i class="tio-edit"></i>
                                </a>
                                <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                    title="{{ \App\CPU\translate('Delete') }}"
                                    onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                    <i class="tio-delete"></i>
                                </a>
                            </div>
                            <form
                                action="{{ route('admin.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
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
    <div class="card-header border-0 py-1">
        <h5 class="card-header-title py-3 d-flex align-items-center">
            <span>{{ \App\CPU\translate('Self Pickup Time Slot List') }}</span>
            <span class="badge badge-soft-info badge-pill ml-1">{{ count($self_pickup_time_slots->where('time_slot_type','self_pickup')) }}</span>
        </h5>

    </div>
    <div class="table-responsive">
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
                                    data-url="{{ route('admin.business-settings.timeSlot.status') }}"
                                    {{ isset($timeSlot) && $timeSlot->status == 1 ? 'checked' : '' }}>
                                <span class="switcher_control"></span>
                            </label>
                        </td>
                        <td>

                            <div class="d-flex justify-content-center gap-2">
                                <a class="btn btn-outline--primary btn-sm square-btn"
                                    title="{{ \App\CPU\translate('Edit') }}"
                                    href="{{ route('admin.business-settings.timeSlot.update', [$timeSlot['id']]) }}">
                                    <i class="tio-edit"></i>
                                </a>
                                <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                    title="{{ \App\CPU\translate('Delete') }}"
                                    onclick="form_alert('timeSlot-{{ $timeSlot['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                    <i class="tio-delete"></i>
                                </a>
                            </div>
                            <form
                                action="{{ route('admin.business-settings.timeSlot.delete', [$timeSlot['id']]) }}"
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
</div>