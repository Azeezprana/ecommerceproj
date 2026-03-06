@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('branch List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">

    

    <div class="row g-3">
        <div class="col-sm-12">
            <div class="card">
               <div class="card-header border-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 d-flex align-items-center gap-2">
                        <img src="{{ asset('/public/assets/back-end/img/agency.png') }}" width="20" alt="">
                        {{ \App\CPU\translate('Branch List') }}
                        <span class="badge badge-soft-secondary">{{ $branches->total() }}</span>
                    </h5>
                    <form action="{{ url()->current() }}" method="GET" class="d-flex flex-wrap gap-2">
                        <div class="input-group input-group-custom input-group-merge">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="tio-search"></i>
                                </div>
                            </div>
                            <input id="datatableSearch_" type="search" name="search" class="form-control"
                                placeholder="{{ \App\CPU\translate('Search_by_Name') }}"
                                value="{{ $search }}" required>
                            <button type="submit" class="btn btn--primary input-group-text">
                                {{ \App\CPU\translate('Search') }}
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table id="columnSearchDatatable"
                               class="table table-hover table-borderless table-thead-bordered table-align-middle card-table">
                            <thead class="thead-light text-capitalize">
                            <tr>
                                <th>{{\App\CPU\translate('sl')}}</th>
                                <th>{{\App\CPU\translate('branch code')}}</th>
                                <th>{{\App\CPU\translate('branch name')}}</th>
                                <th>{{\App\CPU\translate('branch type')}}</th>
                                <th>{{\App\CPU\translate('contact info')}}</th>
                                <th>{{\App\CPU\translate('status')}}</th>
                                <th class="text-center">{{\App\CPU\translate('action')}}</th>
                            </tr>
                            </thead>
    
                            <tbody>
                            @forelse($branches as $key => $branch)
                                <tr>
                                    <td>{{ $branches->firstItem() + $key }}</td>
                                    <td>{{ $branch->id }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img class="rounded avatar-60 mr-2" onerror="this.src='{{asset('public/assets/back-end/img/shop-info.png')}}'"
                                                 src="{{ asset('storage/app/public/branch') }}/{{ $branch['image'] }}">
                                            <span class="text-truncate" style="max-width: 200px">{{ $branch['name'] }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span>{{ $branch['id'] == 1 ? \App\CPU\translate('main') : \App\CPU\translate('sub Branch') }}</span>
                                    </td>
                                    <td>
                                        <div>
                                            <a href="mailto:{{ $branch['email'] }}">{{ $branch['email'] }}</a><br>
                                            <a href="tel:{{ $branch['phone'] }}">{{ $branch['phone'] }}</a>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="switcher">
                                            <input type="checkbox" class="switcher_input"
                                                onchange="updateBranchStatus(this, '{{ $branch->id }}', '{{ $branch->status }}')"
                                                {{ $branch->status == 1 ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td class="text-center">
                                        <a class="btn btn-outline-info btn-sm" href="{{ route('admin.branch.edit', [$branch['id']]) }}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        <!--<a class="btn btn-outline-danger btn-sm" href="javascript:"-->
                                        <!--   onclick="form_alert('branch-{{ $branch['id'] }}','{{ \App\CPU\translate("Want to delete this") }}')">-->
                                        <!--    <i class="tio-delete"></i>-->
                                        <!--</a>-->
                                        <!--<form action="{{ route('admin.branch.delete', [$branch['id']]) }}" method="post" id="branch-{{ $branch['id'] }}">-->
                                        <!--    @csrf-->
                                        <!--    @method('delete')-->
                                        <!--</form>-->
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="text-center p-4">
                                            <img class="mb-3 w-160" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}" alt="">
                                            <p class="mb-0">{{ \App\CPU\translate('No_branches_found') }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                        <div class="card-footer">
                            {!! $branches->links() !!}
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>
@endsection

@push('script_2')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function updateBranchStatus(element, branchId, currentStatus) {
    const newStatus = currentStatus == 1 ? 0 : 1;
    const message = newStatus == 1 
        ? "Do you want to activate this branch?" 
        : "Do you want to disable this branch?";

    Swal.fire({
        title: 'Confirm Action',
        text: message,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, proceed',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-success',
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`{{ url('admin/branch/status') }}/${branchId}/${newStatus}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: data.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    throw new Error(data.message || 'Something went wrong');
                }
            })
            .catch(err => {
                Swal.fire('Error', err.message, 'error');
                // Revert the checkbox if failed
                element.checked = !element.checked;
            });
        } else {
            // User cancelled → revert switch
            element.checked = !element.checked;
        }
    });
}
</script>
@endpush