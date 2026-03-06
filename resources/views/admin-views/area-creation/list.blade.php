{{-- resources/views/admin-views/area-creation/list.blade.php --}}

@extends('layouts.back-end.app')

@section('title',\App\CPU\translate('Area List'))

@push('css_or_js')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">

    <div class="mb-3">
        <h2 class="h1 mb-0 d-flex align-items-center gap-2">
            <img src="{{asset('/public/assets/back-end/img/deliveryman.png')}}" width="20">
            {{\App\CPU\translate('Areas')}}
            <span class="badge badge-soft-dark">{{ $areas->total() }}</span>
        </h2>
    </div>

    <div class="card">
        <div class="px-3 py-4 d-flex justify-content-between flex-wrap gap-10">
            <form method="GET" action="{{ url()->current() }}">
                <div class="input-group">
                    <input type="search" name="search" class="form-control"
                           value="{{ $search }}" placeholder="{{\App\CPU\translate('Search')}}">
                    <button class="btn btn--primary">{{\App\CPU\translate('Search')}}</button>
                </div>
            </form>

            <a href="{{ route('admin.area-creation.add') }}" class="btn btn--primary">
                <i class="tio-add"></i> {{\App\CPU\translate('Add')}}
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-align-middle">
                <thead class="thead-light">
                <tr>
                    <th>{{\App\CPU\translate('SL')}}</th>
                    <th>{{\App\CPU\translate('Branch')}}</th>
                    <th>{{\App\CPU\translate('Area')}}</th>
                    <th>{{\App\CPU\translate('Coverage')}} (Km)</th>
                    <th>{{\App\CPU\translate('Status')}}</th>
                    <th class="text-center">{{\App\CPU\translate('Action')}}</th>
                </tr>
                </thead>

                <tbody>
                @forelse($areas as $key=>$area)
                    <tr>
                        <td>{{ $areas->firstItem() + $key }}</td>
                        <td>
                            <span class="badge badge-soft-info">
                                {{ $area->branch->name ?? '-' }}
                            </span>
                        </td>
                        <td>{{ $area->area_name }}</td>
                        <td>{{ $area->coverage }}</td>

                        <td class="text-center">
                            <label class="switcher">
                                <input type="checkbox"
                                       class="switcher_input area-status"
                                       data-id="{{ $area->id }}"
                                       {{ $area->status ? 'checked' : '' }}>
                                <span class="switcher_control"></span>
                            </label>
                        </td>

                        <td class="text-center">
                            <a href="{{ route('admin.area-creation.edit',$area->id) }}"
                               class="btn btn-outline--primary btn-sm">
                                <i class="tio-edit"></i>
                            </a>

                            <a href="javascript:"
                               onclick="form_alert('area-delete-{{$area->id}}','Want to delete this area?')"
                               class="btn btn-outline-danger btn-sm">
                                <i class="tio-delete"></i>
                            </a>

                            <form action="{{ route('admin.area-creation.delete',$area->id) }}"
                                  method="POST" id="area-delete-{{$area->id}}">
                                @csrf
                                @method('delete')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">
                            {{\App\CPU\translate('No area found')}}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 pt-3">
            {!! $areas->links() !!}
        </div>
    </div>
</div>
@endsection
@push('script_2')
<script>
$(document).on('change', '.area-status', function () {
    debugger;
    let checkbox = $(this);
    let id = checkbox.data('id');
    let status = checkbox.is(':checked') ? 1 : 0;

    Swal.fire({
        title: 'Are you sure?',
        text: "Do you want to change the status?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
    }).then((result) => {

        if (result.value) {   // ✅ correct SweetAlert check
            $.ajax({
                url: "{{ route('admin.area-creation.status-update') }}",
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    id: id,
                    status: status
                },
                success: function (res) {
                    toastr.success(res.message);
                },
                error: function () {
                    toastr.error('Something went wrong');
                    checkbox.prop('checked', !status); // rollback on error
                }
            });
        } else {
            // ❌ User cancelled → rollback checkbox
            checkbox.prop('checked', !status);
        }
    });
});
</script>

@endpush
