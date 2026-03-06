@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('support_Reasons'))


@push('css_or_js')
@endpush


@section('content')
@php($prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0)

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
                </span> <span> {{ ($prompt_membership_flag) == 1 
                    ? \App\CPU\translate('support/Order Reasons') 
                    : \App\CPU\translate('support_Reasons') }}</span>
            </h5>
            <label class="switcher">
                <input type="checkbox" onchange="status_change(this)" data-id="support_reason" class="statusd switcher_input"
                    data-url="{{ route('admin.business-settings.support-reason.status-change') }}" {{ isset($support_reason_status) && $support_reason_status == 1 ? 'checked' : '' }}>
                <span class="switcher_control"></span>
            </label>
        </div>
        <div class="card-body support-disable">
            <form action="{{ route('admin.business-settings.support-reason.store') }}" 
                  name="support_form" 
                  onsubmit="return support_form_validate()" 
                  method="post">
                @csrf
                <div class="row">
                    <div class="col-sm-12 col-md-3 col-lg-3">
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
                    @if($prompt_membership_flag == 1)
                    <div class="col-sm-12 col-md-3 col-lg-3">
                        <label class="title-color">
                            {{ \App\CPU\translate('Reason Type') }} <span class="text-danger">*</span>
                        </label>
                        <select class="custom-select custom-select text-capitalize min-h-45px"
                                name="reason_type" required>
                            <option value="SUPPORT">{{ \App\CPU\translate('Support') }}</option>
                            <option value="ORDER">{{ \App\CPU\translate('Order') }}</option>
                        </select>
                    </div>
                    @endif

                    <div class="col-sm-12 col-md-9 col-lg-6">
                        <div class="form-group">
                            <label class="title-color d-flex">
                                {{ \App\CPU\translate('reason') }} <span class="text-danger">*</span>
                            </label>
                            <input class="form-control" 
                                   type="text" 
                                   name="reason_title" 
                                   id="reason_title"
                                   maxlength="50"
                                   required
                                   oninput="validateReason(this)"
                                   placeholder="{{ \App\CPU\translate('Ex: Damaged') }}">
                            <small id="reason_error" class="form-text text-danger" style="display:none;">
                                Only letters, numbers & spaces allowed. Max 50 characters.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end pt-3">
                    <button type="submit" class="btn btn--primary mr-2">
                        {{ \App\CPU\translate('submit') }}
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        {{ \App\CPU\translate('reset') }}
                    </button>
                </div>
            </form>
        </div>

    </div>
    
    <div class="card mb-2 main-disable">
        <div class="card-body">
            <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 d-flex gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/brand.png')}}" alt="">
                {{\App\CPU\translate('Customer')}} {{ $prompt_membership_flag == 1
    ? \App\CPU\translate('Support/Order')
    : \App\CPU\translate('Support') }} {{\App\CPU\translate('Reason')}} {{\App\CPU\translate('List')}}
                <span class="badge badge-soft-dark radius-50 fz-14">{{ $support_reasons->total() }}</span>
            </h2>
        </div>
        <!-- End Page Title -->

        <div class="row mt-20">
            <div class="col-md-12">
                <div class="card">
                    <!-- Data Table Top -->
                    <div class="px-3 py-4">
                        <div class="row g-2 flex-grow-1">
                            <div class="col-sm-8 col-md-6 col-lg-4">
                                <!-- Search -->
                                <form action="{{ url()->current() }}" method="GET">
                                    <div class="input-group input-group-custom input-group-merge">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text">
                                                <i class="tio-search"></i>
                                            </div>
                                        </div>
                                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                                            placeholder="{{ \App\CPU\translate('Search_by_Reason')}}" aria-label="Search by ID or Reason" value="{{ $search }}">
                                        <button type="submit" class="btn btn--primary input-group-text">{{ \App\CPU\translate('Search')}}</button>
                                    </div>
                                </form>
                                <!-- End Search -->
                            </div>
                            <div class="col-sm-4 col-md-6 col-lg-8 d-flex justify-content-end">
                                <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                                    <i class="tio-download-to"></i>
                                    {{\App\CPU\translate('export')}}
                                    <i class="tio-chevron-down"></i>
                                </button>

                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="{{ route('admin.business-settings.support-reason.export') }}">Excel</a></li>
                                </ul>
                            </div>
                        </div>
                        <!-- End Row -->
                    </div>
                    <!-- End Data Table Top -->

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                                <thead class="thead-light thead-50 text-capitalize">
                                <tr>
                                    <th>
                                        {{ \App\CPU\translate('SL')}}
                                    </th>
                                    <th>{{ \App\CPU\translate('Branch Name')}}</th>
                                    <th>{{ \App\CPU\translate('Reason')}}</th>
                                    <th>{{ \App\CPU\translate('Reason Type')}}</th>
                                    <th>{{ \App\CPU\translate('Created At')}}</th>
                                    <th class="text-center">{{\App\CPU\translate('Status')}}</th>
                                    <th class="text-center">
                                        {{ \App\CPU\translate('action')}}
                                    </th>
                                </tr>
                                </thead>
                                <tbody>

                                @foreach($support_reasons as $k=>$b)
                                    <tr>
                                        <td>{{$support_reasons->firstItem()+$k}}</td>
                                        <td>
                                            @if(isset($b['branch']) && $b['branch']->name)
                                                <span class="badge bg-success text-white">
                                                    {{ str_replace('_', ' ', $b['branch']->name) }}
                                                </span>
                                            @else
                                                <span class="badge bg-danger text-white">{{\App\CPU\translate('No Branch')}}</span>
                                            @endif
                                        </td>
                                        <td>{{$b['reason_title']}}</td>
                                        <td>{{$b['reason_type']}}</td>
                                        <td>
                                            <div>{{date('d M Y',strtotime($b['created_at']))}},</div>
                                            <div>{{ date("h:i A",strtotime($b['created_at'])) }}</div>
                                        </td>
                                        <td>
                                            <label class="switcher mx-auto">
                                                <input type="checkbox" class="status switcher_input"
                                                       id="{{$b['id']}}" {{$b['status'] == 1 ? 'checked':''}}>
                                                <span class="switcher_control"></span>
                                            </label>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-2">
                                                <a class="btn btn-outline-info btn-sm square-btn" title="{{ \App\CPU\translate('Edit')}}"
                                                href="{{route('admin.business-settings.support-reason.edit',[$b['id']])}}">
                                                <i class="tio-edit"></i>
                                                </a>
                                                @if($remove_flag == 1)
                                                <a class="btn btn-outline-danger btn-sm delete square-btn" title="{{ \App\CPU\translate('Delete')}}"
                                                id="{{$b['id']}}">
                                                <i class="tio-delete"></i>
                                                </a>
                                                @endif
                                               
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach

                                </tbody>
                            </table>

                        </div>
                    </div>
                    <div class="table-responsive mt-4">
                        <div class="d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {{$support_reasons->links()}}
                        </div>
                    </div>
                    @if(count($support_reasons)==0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                            <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        </div>
    </div>
</div>

@endsection
@push('script')
<script>
    
    let support_reason_status = {{ isset($support_reason_status) ? $support_reason_status : 0 }};


    if (support_reason_status == 0) {
        debugger;
        $(".support-disable").hide();
        $(".main-disable").hide();
    }else{
        $(".support-disable").show();
        $(".main-disable").show();
    }
        
    function validateReason(input) {
        let regex = /^[A-Za-z0-9 ]*$/; // allow only alphanumeric + space
        let errorMsg = document.getElementById("reason_error");
    
        if (!regex.test(input.value)) {
            errorMsg.style.display = "block";
            input.value = input.value.replace(/[^A-Za-z0-9 ]/g, ''); // auto-remove invalid chars
        } else {
            errorMsg.style.display = "none";
        }
    
        if (input.value.length > 50) {
            input.value = input.value.substring(0, 50); // enforce max 50 chars
        }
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
                            if (status == 0) {
                                $(".support-disable").hide();
                                $(".main-disable").hide();
                            } else {
                                $(".support-disable").show();
                                $(".main-disable").show();
                            }
                        }
                    }
                });
            }else{
                location.reload();
            }
        })
    }
</script>
<script>
        $(document).on('click', '.delete', function () {
            var id = $(this).attr("id");
        
            Swal.fire({
                title: '{{ \App\CPU\translate('Are_you_sure_delete_this_reason')}}?',
                text: "{{ \App\CPU\translate('You_will_not_be_able_to_revert_this')}}!",
                icon: 'warning', // use icon instead of type (SweetAlert2 update)
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{ \App\CPU\translate('Yes')}} , {{ \App\CPU\translate('delete_it')}}!',
                cancelButtonText: "{{ \App\CPU\translate('cancel')}}",
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
        
                    $.ajax({
                        url: "{{ route('admin.business-settings.support-reason.delete') }}",
                        method: 'POST',
                        data: { id: id },
                        success: function (data) {
                            if (data.status === true) {
                                toastr.success(data.message);
                                location.reload();
                            } else {
                                toastr.error(data.message || "Failed to delete reason");
                            }
                        },
                        error: function (xhr) {
                            toastr.error("Error: " + xhr.responseText);
                        }
                    });
                }
            });
        });


        $(document).on('change', '.status', function () {
            let checkbox = $(this);
            let id = checkbox.attr("id");
            let status = checkbox.prop("checked") ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: "Do you really want to change the status?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, change it',
                cancelButtonText: 'No, cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    // ✅ Proceed with AJAX
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
        
                    $.ajax({
                        url: "{{ route('admin.business-settings.support-reason.status') }}",
                        method: 'POST',
                        data: { id: id, status: status },
                        success: function (data) {
                            if (data.success) {
                                toastr.success(data.message || '{{ \App\CPU\translate('Status updated successfully') }}');
                            } else {
                                toastr.error(data.message || '{{ \App\CPU\translate('Status update failed') }}');
                                checkbox.prop("checked", !status); // revert
                            }
                        },
                        error: function () {
                            toastr.error("Something went wrong");
                            checkbox.prop("checked", !status); // revert
                        }
                    });
                } else {
                    // ❌ Cancel → revert toggle
                    checkbox.prop("checked", !status);
                }
            });
        });


    </script>
@endpush
