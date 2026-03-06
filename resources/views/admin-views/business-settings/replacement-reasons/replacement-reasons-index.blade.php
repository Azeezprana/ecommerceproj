@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('replacement_reasons'))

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
                            <i class="tio-notebook-bookmarked"></i>
                        </span> <span>{{ \App\CPU\translate('order') }} {{ \App\CPU\translate('replacement') }} / {{ \App\CPU\translate('refund') }} {{ \App\CPU\translate('reasons') }}</span>
                    </h5>
                    <label class="switcher">
                        <input type="checkbox" onchange="status_change(this)" data-id="time_slot" class="status switcher_input"
                            data-url="{{ route('admin.business-settings.replacement-reasons.replacement-reasons-status-change') }}"
                            {{ isset($reason_status) && $reason_status->value == 1 ? 'checked' : '' }}>
                        <span class="switcher_control"></span>
                    </label>
                </div>
                
                <div class="card-body refund-replacement-disable">
                    <form action="{{ route('admin.business-settings.replacement-reasons.store') }}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-sm-3">
                                <label class="title-color">
                                    {{ \App\CPU\translate('Select Branch') }}<span class="text-danger">*</span></label>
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
                            <div class="col-sm-3"> 
                                <label class="title-color m-1"> {{ \App\CPU\translate('Select Type') }} <span class="text-danger">*</span></label> 
                                    <select class="form-control" id="type" name="type" required> 
                                        <option value Selected disabled>{{ \App\CPU\translate('Select Type') }}</option> 
                                        <option value="refund"> {{ \App\CPU\translate('refund') }}</option> 
                                        <option value="replacement"> {{ \App\CPU\translate('replacement') }}</option> 
                                    </select> 
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label class="form-label m-1" for="reason"> {{ \App\CPU\translate('Reason') }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" maxlength="50" name="reason" class="form-control" value=""
                                        placeholder="{{ \App\CPU\translate('Ex : Damaged') }}" required>
                                </div>
                            </div>
                            
                        </div>
                        <div class="d-flex justify-content-end pt-3">
                            <button type="reset" class="btn btn-secondary mr-2">{{ \App\CPU\translate('reset') }}</button>
                            <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('submit') }}</button>
                            
                        </div>
                    </form>
                
                </div>
            </div>

            <div class="card mb-2 refund-replacement-disable">
                <!-- Header -->
                <div class="card-header border-0 py-1">
                    <div class="d-flex flex-wrap justify-content-between align-items-center w-100">
                        <!-- Title + Count -->
                        <h5 class="card-header-title py-3 d-flex align-items-center mb-2 mb-sm-0">
                            <span>{{ \App\CPU\translate('replacement_reasons_list') }}</span>
                            <span class="badge badge-soft-info badge-pill ml-2">{{ $replacement_reasons->total() }}</span>
                        </h5>
            
                        <!-- Search Form -->
                        <form action="{{ url()->current() }}" method="GET" class="d-flex" style="max-width: 300px;">
                            <input type="text" name="search_replacement" value="{{ request('search_replacement') }}"
                                   class="form-control mr-2"
                                   placeholder="{{ \App\CPU\translate('Search reason...') }}">
                            <button type="submit" class="btn btn--primary">
                                {{ \App\CPU\translate('Search') }}
                            </button>
                        </form>
                    </div>
                </div>
            
                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ \App\CPU\translate('Sl.No') }}</th>
                                <th>{{ \App\CPU\translate('Reason') }}</th>
                                <th>{{ \App\CPU\translate('Created_At') }}</th>
                                <th  class="text-center">{{ \App\CPU\translate('Status') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($replacement_reasons as $key => $replacement_reason)
                            <tr>
                                <td>{{ $replacement_reasons->firstItem() + $key }}</td>
                                <td style="word-break: break-word; white-space: normal; max-width: 400px;">
                                    {{ $replacement_reason->reason }}
                                </td>
                                <td>
                                    <div>{{date('d M Y',strtotime($replacement_reason['created_at']))}},</div>
                                    <div>{{ date("h:i A",strtotime($replacement_reason['created_at'])) }}</div>
                                </td>
                                <td class="text-center">

                                    <label class="mx-auto switcher">
                                        <input type="checkbox"
                                            onchange="status_change_row(this,'{{ $replacement_reason->id }}','{{ $replacement_reason->status ? 0 : 1 }}')"
                                            data-id="row_reason" class="status switcher_input"
                                            data-url="{{ route('admin.business-settings.replacement-reasons.status') }}"
                                            {{ isset($replacement_reason) && $replacement_reason->status == 1 ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>


                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center">
                                        <!-- Edit -->
                                        <a class="btn btn-outline--primary btn-sm square-btn mr-2"
                                           title="{{ \App\CPU\translate('Edit') }}"
                                           href="{{ route('admin.business-settings.replacement-reasons.update', [$replacement_reason['id']]) }}">
                                           <i class="tio-edit"></i>
                                        </a>
            
                                        <!-- Delete -->
                                        <button class="btn btn-outline-danger btn-sm square-btn"
                                            title="{{ \App\CPU\translate('Delete') }}"
                                            onclick="form_alert('timeSlot-{{ $replacement_reason['id'] }}','{{ \App\CPU\translate('Want to delete this?') }}')">
                                            <i class="tio-delete"></i>
                                        </button>
                                    </div>
                                    <form action="{{ route('admin.business-settings.replacement-reasons.delete', [$replacement_reason['id']]) }}"
                                          method="post" id="timeSlot-{{ $replacement_reason['id'] }}">
                                        @csrf
                                        @method('delete')
                                    </form>
                                </td>
                            </tr>
                        @endforeach
            
                        @if ($replacement_reasons->count() == 0)
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    {{ \App\CPU\translate('No replacement reasons found') }}
                                </td>
                            </tr>
                        @endif
                        </tbody>
                    </table>
                </div>
            
                <!-- Pagination -->
                <div class="card-footer d-flex justify-content-end">
                    {{ $replacement_reasons->links() }}
                </div>
            </div>
            
            <div class="card mb-2 refund-replacement-disable">
                <!-- Header -->
                <div class="card-header border-0 py-1">
                    <div class="d-flex flex-wrap justify-content-between align-items-center w-100">
                        <!-- Title + Count -->
                        <h5 class="card-header-title py-3 d-flex align-items-center mb-2 mb-sm-0">
                            <span>{{ \App\CPU\translate('refund_reasons_list') }}</span>
                            <span class="badge badge-soft-info badge-pill ml-2">{{ $refund_reasons->total() }}</span>
                        </h5>
            
                        <!-- Search Form -->
                        <form action="{{ url()->current() }}" method="GET" class="d-flex" style="max-width: 300px;">
                            <input type="text" name="search_refund" value="{{ request('search_refund') }}"
                                   class="form-control mr-2"
                                   placeholder="{{ \App\CPU\translate('Search reason...') }}">
                            <button type="submit" class="btn btn--primary">
                                {{ \App\CPU\translate('Search') }}
                            </button>
                        </form>
                    </div>
                </div>
            
                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ \App\CPU\translate('Sl.No') }}</th>
                                <th>{{ \App\CPU\translate('Reason') }}</th>
                                <th>{{ \App\CPU\translate('Created_At') }}</th>
                                <th  class="text-center">{{ \App\CPU\translate('Status') }}</th>
                                <th class="text-center">{{ \App\CPU\translate('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($refund_reasons as $key => $refund_reason)
                            <tr>
                                <td>{{ $refund_reasons->firstItem() + $key }}</td>
                                <td style="word-break: break-word; white-space: normal; max-width: 400px;">
                                    {{ $refund_reason->reason }}
                                </td>
                                <td>
                                    <div>{{date('d M Y',strtotime($refund_reason['created_at']))}},</div>
                                    <div>{{ date("h:i A",strtotime($refund_reason['created_at'])) }}</div>
                                </td>
                                <td class="text-center">
                                    <label class="mx-auto switcher">
                                        <input type="checkbox"
                                            onchange="status_change_row(this,'{{ $refund_reason->id }}')"
                                            class="status switcher_input"
                                            data-url="{{ route('admin.business-settings.replacement-reasons.status') }}"
                                            {{ $refund_reason->status == 1 ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center">
                                        <!-- Edit -->
                                        <a class="btn btn-outline--primary btn-sm square-btn mr-2"
                                           title="{{ \App\CPU\translate('Edit') }}"
                                           href="{{ route('admin.business-settings.replacement-reasons.update', [$refund_reason['id']]) }}">
                                           <i class="tio-edit"></i>
                                        </a>
            
                                        <!-- Delete -->
                                        <button class="btn btn-outline-danger btn-sm square-btn"
                                            title="{{ \App\CPU\translate('Delete') }}"
                                            onclick="form_alert('timeSlot-{{ $refund_reason['id'] }}','{{ \App\CPU\translate('Want to delete this?') }}')">
                                            <i class="tio-delete"></i>
                                        </button>
                                    </div>
                                    <form action="{{ route('admin.business-settings.replacement-reasons.delete', [$refund_reason['id']]) }}"
                                          method="post" id="timeSlot-{{ $refund_reason['id'] }}">
                                        @csrf
                                        @method('delete')
                                    </form>
                                </td>
                            </tr>
                        @endforeach
            
                        @if ($refund_reasons->count() == 0)
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    {{ \App\CPU\translate('No refund reasons found') }}
                                </td>
                            </tr>
                        @endif
                        </tbody>
                    </table>
                </div>
            
                <!-- Pagination -->
                <div class="card-footer d-flex justify-content-end">
                    {{ $refund_reasons->links() }}
                </div>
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
        debugger;
        let cancellation_reason_status =
            {{ isset($reason_status) ? $reason_status->value : 0 }};


        if (cancellation_reason_status == 0) {
            debugger;
            $(".refund-replacement-disable").hide();
            
        }


        function status_change(t) {
            debugger;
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
                                    $(".refund-replacement-disable").hide();
                                } else if (status === 1) {
                                    $(".refund-replacement-disable").show();
                                }
                            }
                        }
                    });
                }
            })
        }


       


    </script>
    <script>
         function status_change_row(t, id) {
            let url = $(t).data('url');
            let checked = $(t).prop("checked");
            let status = checked ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status',
                type: 'warning', // using "type" for your SweetAlert version
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajax({
                        url: url,
                        method: 'POST',
                        data: {
                            _token: $('meta[name="_token"]').attr('content'),
                            id: id,
                            status: status
                        },
                        success: function(data) {
                            if (data.status === true) {
                                toastr.success(data.message);
                            } else {
                                toastr.error(data.message || 'Unknown error occurred!');
                            }
                        },
                        error: function(xhr, status, error) {
                            // Log details in console for debugging
                            console.error("AJAX Error:", {
                                status: xhr.status,
                                responseText: xhr.responseText,
                                error: error
                            });
        
                            // Show detailed error to the user
                            let message = 'Error ' + xhr.status + ': ' + (xhr.responseJSON?.message || error || 'Something went wrong!');
                            toastr.error(message);
                        }
                    });
                } else {
                    // reset switch if canceled
                    $(t).prop("checked", !checked);
                }
            });
        }

    </script>
@endpush
