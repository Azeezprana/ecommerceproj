@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Cancellation Reasons'))


@push('css_or_js')
@endpush


@section('content')
    <div class="content container-fluid">


        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/business-setup.png') }}" alt="">
                {{ \App\CPU\translate('Business_Setup') }}
            </h2>
        </div>



        @include('admin-views.business-settings.business-setup-inline-menu')

        <div class="card mb-2">
            <div class="card-header">
                <h5 class="card-title">
                    <span class="card-header-icon">
                        <i class="tio-clock"></i>
                    </span> <span>{{ \App\CPU\translate('Cancellation Reasons') }}</span>
                </h5>
                <label class="switcher">
                    <input type="checkbox" onchange="status_change(this)" data-id="time_slot" class="status switcher_input"
                        data-url="{{ route('admin.business-settings.delivery-cancellation-reasons.delivery-cancellation-reasons-status-change') }}"
                        {{ isset($cancellation_reason_status) && $cancellation_reason_status->value == 1 ? 'checked' : '' }}>
                    <span class="switcher_control"></span>
                </label>
            </div>
            <div class="card-body timeSlot-disable">
                <form id="cancellationReasonForm" action="{{ route('admin.business-settings.delivery-cancellation-reasons.store') }}" method="post">
                    @csrf
                    <div class="row">
                        <div class="col-sm-12 col-md-3 col-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span></label> 
                            <select 
                                class="custom-select custom-select text-capitalize min-h-45px"
                                name="branch_id">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-12 col-md-3 col-3">
                            <div class="form-group">
                                <label class="title-color">
                                {{ \App\CPU\translate('Select Type') }} <span class="text-danger">*</span></label>
                                <select class="form-control"
                                    id="type" name="type">
                                    <option value="null" Selected Disabled>{{ \App\CPU\translate('Select Type') }}</option>
                                    <option value="customer">
                                            {{ \App\CPU\translate('Customer') }}</option>
                                    <option value="delivery">
                                            {{ \App\CPU\translate('Delivery') }}</option>
                                    <option value="order_transfer">
                                            {{ \App\CPU\translate('order_transfer_reasons') }}</option>
                                </select>
                            </div>
                            
                        </div>
                        <div class="col-sm-12 col-md-6 col-6">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Reason') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                   name="reason"
                                   class="form-control"
                                   maxlength="50"
                                   placeholder="{{ \App\CPU\translate('Ex : Damaged') }}"
                                   pattern="[A-Za-z0-9 ]+"
                                   oninput="this.value = this.value.replace(/[^A-Za-z0-9 ]/g, '')">
                            </div>
                        </div>
                       
                    </div>
                    <div class="d-flex justify-content-end pt-3">
                        <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('submit') }}</button>
                    </div>
            </div>


            </form>

            
            
            
        </div>

        <div class="card mt-2">
            <div class="card-header border-0 py-1 timeSlot-disable">
                <h5 class="card-header-title py-3 d-flex align-items-center">
                    <span>{{ \App\CPU\translate('Customer Cancellation Reasons List') }}</span>
                    <span class="badge badge-soft-info badge-pill ml-1">{{ count($cancellations) }}</span>
                </h5>

            </div>
            <div class="table-responsive timeSlot-disable">
                <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                    class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                    <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('Branch Name') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('reason') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('created_at') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('updated_at') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($cancellations as $key => $cancellation)
                            <tr>
                                <td class="text-center">{{ $key + 1 }}</td>
                                <td class="text-center">
                                    @if(isset($cancellation['branch']) && $cancellation['branch']->name)
                                        <span class="badge bg-success text-white">
                                            {{ str_replace('_', ' ', $cancellation['branch']->name) }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">{{ \App\CPU\translate('No Branch') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div>{{ $cancellation['reason'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $cancellation['created_at'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $cancellation['updated_at'] }}</div>
                                </td>
                                {{-- <td class="text-center">
                                    @php
                                        $start_time = new DateTime($timeSlot['start_time']);
                                        $duration = $start_time->diff(new DateTime($timeSlot['end_time']));
                                        echo $duration->h . ' hours ' . $duration->i . ' minutes';
                                    @endphp
                                </td> --}}
                                <td class="text-center">

                                    <label class="mx-auto switcher">
                                        <input type="checkbox"
                                            onchange="status_change_row(this,'{{ $cancellation->id }}','{{ $cancellation->status ? 0 : 1 }}')"
                                            data-id="row_reason" class="status switcher_input"
                                            data-url="{{ route('admin.business-settings.delivery-cancellation-reasons.status') }}"
                                            {{ isset($cancellation) && $cancellation->status == 1 ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>


                                </td>
                                <td>

                                    <div class="d-flex justify-content-center gap-2">
                                        <a class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{ \App\CPU\translate('Edit') }}"
                                            href="{{ route('admin.business-settings.delivery-cancellation-reasons.update', [$cancellation['id']]) }}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        @if($remove_flag == 1)
                                        <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                            title="{{ \App\CPU\translate('Delete') }}"
                                            onclick="form_alert('timeSlot-{{ $cancellation['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                            <i class="tio-delete"></i>
                                        </a>
                                        @endif
                                    </div>
                                    <form
                                        action="{{ route('admin.business-settings.delivery-cancellation-reasons.delete', [$cancellation['id']]) }}"
                                        method="post" id="timeSlot-{{ $cancellation['id'] }}">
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
                    {!! $cancellations->links() !!}
    
                </div>
            </div>
            <!-- End Pagination -->
            @if (count($cancellations) === 0)
                <div class="text-center p-4">
                    <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                        alt="Image Description">
                    <p class="mb-0">No data to show</p>
                </div>
            @endif
        </div>

        <div class="card mt-2">
            <div class="card-header border-0 py-1 timeSlot-disable">
                <h5 class="card-header-title py-3 d-flex align-items-center">
                    <span>{{ \App\CPU\translate('Delivery Cancellation Reasons List') }}</span>
                    <span class="badge badge-soft-info badge-pill ml-1">{{ count($delivery_cancellations) }}</span>
                </h5>

            </div>
            <div class="table-responsive timeSlot-disable">
                <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                    class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                    <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('Branch Name') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('reason') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('created_at') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('updated_at') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($delivery_cancellations as $key => $cancellation)
                            <tr>
                                <td class="text-center">{{ $key + 1 }}</td>
                                <td class="text-center">
                                    @if(isset($cancellation['branch']) && $cancellation['branch']->name)
                                        <span class="badge bg-success text-white">
                                            {{ str_replace('_', ' ', $cancellation['branch']->name) }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">{{ \App\CPU\translate('No Branch') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div>{{ $cancellation['reason'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $cancellation['created_at'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $cancellation['updated_at'] }}</div>
                                </td>
                                
                                <td class="text-center">

                                    <label class="mx-auto switcher">
                                        <input type="checkbox"
                                            onchange="status_change_row(this,'{{ $cancellation->id }}','{{ $cancellation->status ? 0 : 1 }}')"
                                            data-id="row_reason" class="status switcher_input"
                                            data-url="{{ route('admin.business-settings.delivery-cancellation-reasons.status') }}"
                                            {{ isset($cancellation) && $cancellation->status == 1 ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>


                                </td>
                                <td>

                                    <div class="d-flex justify-content-center gap-2">
                                        <a class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{ \App\CPU\translate('Edit') }}"
                                            href="{{ route('admin.business-settings.delivery-cancellation-reasons.update', [$cancellation['id']]) }}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        @if($remove_flag == 1)
                                        <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                            title="{{ \App\CPU\translate('Delete') }}"
                                            onclick="form_alert('timeSlot-{{ $cancellation['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                            <i class="tio-delete"></i>
                                        </a>
                                        @endif
                                    </div>
                                    <form
                                        action="{{ route('admin.business-settings.delivery-cancellation-reasons.delete', [$cancellation['id']]) }}"
                                        method="post" id="timeSlot-{{ $cancellation['id'] }}">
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
                    {!! $delivery_cancellations->links() !!}
    
                </div>
            </div>
            <!-- End Pagination -->
            @if (count($delivery_cancellations) === 0)
                <div class="text-center p-4">
                    <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                        alt="Image Description">
                    <p class="mb-0">No data to show</p>
                </div>
            @endif
        </div>
        
        
        <div class="card mt-2">
            <div class="card-header border-0 py-1 timeSlot-disable">
                <h5 class="card-header-title py-3 d-flex align-items-center">
                    <span>{{ \App\CPU\translate('Order Transfer Reasons List') }}</span>
                    <span class="badge badge-soft-info badge-pill ml-1">{{ count($order_transfer_reasons) }}</span>
                </h5>

            </div>
            <div class="table-responsive timeSlot-disable">
                <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                    class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                    <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('Branch Name') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('reason') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('created_at') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('updated_at') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($order_transfer_reasons as $key => $order_transfer_reason)
                            <tr>
                                <td class="text-center">{{ $key + 1 }}</td>
                                <td class="text-center">
                                    @if(isset($order_transfer_reason['branch']) && $order_transfer_reason['branch']->name)
                                        <span class="badge bg-success text-white">
                                            {{ str_replace('_', ' ', $order_transfer_reason['branch']->name) }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">{{ \App\CPU\translate('No Branch') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div>{{ $order_transfer_reason['reason'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $order_transfer_reason['created_at'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $order_transfer_reason['updated_at'] }}</div>
                                </td>
                                
                                <td class="text-center">

                                    <label class="mx-auto switcher">
                                        <input type="checkbox"
                                            onchange="status_change_row(this,'{{ $order_transfer_reason->id }}','{{ $order_transfer_reason->status ? 0 : 1 }}')"
                                            data-id="row_reason" class="status switcher_input"
                                            data-url="{{ route('admin.business-settings.delivery-cancellation-reasons.status') }}"
                                            {{ isset($order_transfer_reason) && $order_transfer_reason->status == 1 ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>


                                </td>
                                <td>

                                    <div class="d-flex justify-content-center gap-2">
                                        <a class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{ \App\CPU\translate('Edit') }}"
                                            href="{{ route('admin.business-settings.delivery-cancellation-reasons.update', [$order_transfer_reason['id']]) }}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        @if($remove_flag == 1)
                                        <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                            title="{{ \App\CPU\translate('Delete') }}"
                                            onclick="form_alert('timeSlot-{{ $order_transfer_reason['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                            <i class="tio-delete"></i>
                                        </a>
                                        @endif
                                    </div>
                                    <form
                                        action="{{ route('admin.business-settings.delivery-cancellation-reasons.delete', [$order_transfer_reason['id']]) }}"
                                        method="post" id="timeSlot-{{ $order_transfer_reason['id'] }}">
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
                    {!! $order_transfer_reasons->links() !!}
    
                </div>
            </div>
            <!-- End Pagination -->
            @if (count($order_transfer_reasons) === 0)
                <div class="text-center p-4">
                    <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                        alt="Image Description">
                    <p class="mb-0">No data to show</p>
                </div>
            @endif
        </div>



    </div>





@endsection

@push('script')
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
        
        let cancellation_reason_status =
            {{ isset($cancellation_reason_status) ? $cancellation_reason_status->value : 0 }};


        if (cancellation_reason_status == 0) {
            
            $(".timeSlot-disable").hide();
        }


        function status_change(t) {
            
            let url = $(t).data('url');
            let checked = $(t).prop("checked");
            let status = checked === true ? 1 : 0;

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: url,
                        method: 'POST',
                        data: {
                            status: status
                        },
                        success: function(data) {
                            if (data.status === true) {
                                toastr.success(data.message);
                                if (status === 0) {
                                    $(t).parents('.card-header').siblings('.card-body').hide();
                                    $(t).parents('.card-header').siblings('.table-responsive').hide();
                                } else if (status === 1) {
                                    $(t).parents('.card-header').siblings('.card-body').show();
                                    $(t).parents('.card-header').siblings('.table-responsive').show();
                                }
                                location.reload();
                            }
                        }
                    });
                }else {
                    // reset switch if canceled
                    $(t).prop("checked", !checked);
                }
            })
        }


        function status_change_row(t, id, value) {
            
            let url = $(t).data('url');
            let checked = $(t).prop("checked");
            let status = checked === true ? 1 : 0;

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: url,
                        method: 'GET',
                        data: {
                            status: status,
                            id: id
                        },
                        success: function(data) {
                            
                            if (data.status == true) {
                                toastr.success(data.message);
                                //location.reload();
                            }
                        }
                    });
                } else {
                    // reset switch if canceled
                    $(t).prop("checked", !checked);
                }
            })
        }
    </script>
    <script>
        document.getElementById('cancellationReasonForm').addEventListener('submit', function (e) {
            e.preventDefault(); // stop normal submit
        
            const form = this;
            const branchId = form.branch_id.value;
            const type = form.type.value;
            const reason = form.reason.value.trim();
        
            // 🔴 Basic validations
            if (!branchId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Please select a branch'
                });
                return;
            }
        
            if (!type || type === 'null') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Please select a type'
                });
                return;
            }
        
            if (!reason) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Reason is required'
                });
                return;
            }
        
            // 🔴 Alphanumeric validation
            if (!/^[A-Za-z0-9 ]+$/.test(reason)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Input',
                    text: 'Reason must be alphanumeric only'
                });
                return;
            }
        
            // ✅ Confirmation popup
            Swal.fire({
                title: 'Are you sure?',
                text: 'Do you want to save this cancellation reason?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Submit',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33'
            }).then((result) => {
                if (result.value) {
                    form.submit(); // ✅ finally submit
                }
            });
        });
    </script>

@endpush
