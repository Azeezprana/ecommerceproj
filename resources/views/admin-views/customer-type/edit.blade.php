@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Edit Customer Type'))

@push('css_or_js')
<link href="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-header-title">
            {{ \App\CPU\translate('Edit Customer Type') }}
        </h1>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-header-title">
                {{ \App\CPU\translate('Customer Type Information') }}
            </h5>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.customer.customer-type.update', $type->id) }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ \App\CPU\translate('Customer Type') }}  <span class="text-danger">*</span></label>
                        <input type="text"
                               maxlength="50"
                               name="customer_type"
                               value="{{ $type->customer_type }}"
                               oninput="this.value = this.value.replace(/[^A-Za-z0-9 ]/g, '')"
                               class="form-control"
                               required>
                        @error('customer_type')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-12 mt-3">
                        <button class="btn btn-primary">
                            {{ \App\CPU\translate('Update') }}
                        </button>

                        <a href="{{ route('admin.customer.customer-type.index') }}"
                           class="btn btn-secondary">
                           {{ \App\CPU\translate('Back') }}
                        </a>
                    </div>
                </div>

            </form>
        </div>
    </div>

</div>
@endsection

@push('script')
@endpush
