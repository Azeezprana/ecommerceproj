@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Customer Type'))

@push('css_or_js')
<link href="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-header-title">
            {{ \App\CPU\translate('Customer Types') }}
        </h1>
    </div>

    <div class="card">
        {{-- Add Form --}}
        <div class="card-header">
            <h5 class="card-header-title">{{ \App\CPU\translate('Add New Customer Type') }}</h5>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.customer.customer-type.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ \App\CPU\translate('Customer Type') }}  <span class="text-danger">*</span></label>
                        <input type="text" name="customer_type" maxlength="50" class="form-control" oninput="this.value = this.value.replace(/[^A-Za-z0-9 ]/g, '')" required>
                        @error('customer_type')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary">{{ \App\CPU\translate('Add') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- List Table -->
    <div class="card mt-3">
        <div class="card-header">
            <h5 class="card-header-title">{{ \App\CPU\translate('Customer Type List') }}</h5>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                    <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th>{{ \App\CPU\translate('SL') }}</th>
                            <th>{{ \App\CPU\translate('Customer Type') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('Status') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('Action') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($types as $k => $type)
                            <tr>
                                <td>{{ $types->firstItem() + $k }}</td>

                                <td>{{ $type->customer_type }}</td>

                                <td class="text-center">
                                    <label class="switcher mx-auto">
                                        <input 
                                            type="checkbox" 
                                            class="status switcher_input" 
                                            onchange="location.href='{{ route('admin.customer.customer-type.status', $type->id) }}'"
                                            {{ $type->status ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>

                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-2">

                                        {{-- Edit --}}
                                        <a class="btn btn-outline-info btn-sm square-btn"
                                           title="{{ \App\CPU\translate('Edit') }}"
                                           href="{{ route('admin.customer.customer-type.edit', $type->id) }}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        
                                        {{-- Delete --}}
                                        @if($remove_flag == 0)
                                        <a title="{{\App\CPU\translate('delete')}}"
                                           class="btn btn-outline-danger btn-sm delete square-btn" href="javascript:"
                                           onclick="form_alert('customer-{{$type->id}}','Want to delete this customer type ?')">
                                            <i class="tio-delete"></i>
                                        </a>
                                        @endif

                                    </div>
                                    <form action="{{route('admin.customer.customer-type.delete',[$type->id])}}"
                                            method="post" id="customer-{{$type->id}}">
                                        @csrf @method('delete')
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>


        {{-- Pagination --}}
        <div class="table-responsive mt-4">
            <div class="d-flex justify-content-lg-end">
                {{ $types->links() }}
            </div>
        </div>

        {{-- Empty State --}}
        @if($types->count() == 0)
            <div class="text-center p-4">
                <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                <p class="mb-0">{{ \App\CPU\translate('No_data_to_show') }}</p>
            </div>
        @endif

    </div>
</div>
@endsection

@push('script')
@endpush
