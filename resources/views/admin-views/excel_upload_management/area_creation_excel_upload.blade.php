@extends('layouts.back-end.app')

@php
    $isDist = \App\CPU\Helpers::get_business_settings('is_distribution_app');
@endphp

@section('title', \App\CPU\translate($isDist ? 'Area Creation Excel Upload' : 'Route Creation Excel Upload'))

@push('css_or_js')
@endpush

@section('content')

@php
    $page = request()->get('page', 1);
    $perPage = 50;

    $allInvalid = $invalidRows ?? session('invalid_area_creation_rows', []);
    $allValid   = $validRows ?? session('valid_area_creation_rows', []);

    $totalInvalid = count($allInvalid);
    $invalid_paginated = array_slice($allInvalid, ($page - 1) * $perPage, $perPage);

    $totalValid = count($allValid);
    $valid_paginated = array_slice($allValid, ($page - 1) * $perPage, $perPage);
@endphp

<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-4">
        <h2 class="h1 mb-1 text-capitalize d-flex gap-2">
            <img src="{{asset('/public/assets/back-end/img/bulk-import.png')}}" alt="">
            {{ $isDist ? 'Area Creation Excel Upload' : 'Route Creation Excel Upload' }}
        </h2>
    </div>

    <!-- Instructions -->
    <div class="row" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
        <div class="col-12">
            <div class="card card-body">
                <h1 class="display-5">{{ \App\CPU\translate('Instructions') }}:</h1>
                <p>1. {{ \App\CPU\translate('Download the format file and fill it with proper data.') }}</p>
                <p>2. {{ \App\CPU\translate('You can download the Area Creation or Route Creation list.') }}</p>
                <p>3. {{ \App\CPU\translate('After preparing data, upload it below and submit.') }}</p>
            </div>
        </div>
    </div>

    <!-- Upload Form -->
    <div class="row mt-2">
        <div class="col-md-12">
            <div class="card rest-part">
                <form class="excel_upload_management-form"
                      action="{{ route('admin.excel_upload_management.area_creation_excel_import_data') }}"
                      method="POST" enctype="multipart/form-data">

                    @csrf

                    <div class="px-3 py-4 d-flex flex-wrap align-items-center gap-10 justify-content-center">
                        <h4 class="mb-0">{{ \App\CPU\translate("Don`t_have_the_template_?") }}</h4>
                        <a href="{{ route('admin.excel_upload_management.area_creation_export_excel') }}"
                           class="btn-link text-capitalize fz-16 font-weight-medium">
                           {{ \App\CPU\translate('download_here') }}
                        </a>
                    </div>

                    <div class="card-body">
                        <div class="form-group">
                            <div class="row justify-content-center">
                                <div class="col-auto">
                                    <div class="upload-file">
                                        <input type="file"
                                            id="area_file"
                                            name="area_creation_file"
                                            accept=".xlsx,.xls"
                                            class="upload-file__input"
                                            required>

                                        <div class="upload-file__img_drag upload-file__img">
                                            <img src="{{ asset('/public/assets/back-end/img/drag-upload-file.png') }}" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-10 align-items-center justify-content-end">
                            <button type="submit" class="btn btn--primary px-4">
                                {{ \App\CPU\translate('Import') }}
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>


    <div class="row mt-4">

        <!-- INVALID TABLE -->
        @if($totalInvalid > 0)
        <div class="col-md-12">
            <div class="card mb-3">
                <div class="card-header bg-danger text-white">
                    Invalid Data ({{ $totalInvalid }})
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Error Message</th>
                                    <th>Customer Code</th>
                                    <th>Customer Name</th>
                                    <th>Customer Address</th>
                                    <th>{{ $isDist ? 'Area Name' : 'Route Name' }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invalid_paginated as $row)
                                <tr>
                                    <td class="text-danger">{{ $row['error'] }}</td>
                                    <td>{{ $row['customer_code'] }}</td>
                                    <td>{{ $row['customer_name'] }}</td>
                                    <td>{{ $row['customer_address'] }}</td>
                                    <td>{{ $row['area'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION (INLINE) -->
                    @php
                        $totalPages = ceil($totalInvalid / $perPage);
                        $start = max(1, $page - 3);
                        $end   = min($totalPages, $page + 3);
                        $baseUrl = route('admin.excel_upload_management.area_creation_excel_upload');
                    @endphp

                    @if($totalPages > 1)
                        <ul class="pagination pagination-sm mt-3">
                            <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $baseUrl }}?page={{ $page - 1 }}&show=invalid">‹</a>
                            </li>

                            @if($start > 1)
                                <li class="page-item"><a class="page-link" href="{{ $baseUrl }}?page=1&show=invalid">1</a></li>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            @endif

                            @for($i = $start; $i <= $end; $i++)
                                <li class="page-item {{ $i == $page ? 'active' : '' }}">
                                    <a class="page-link" href="{{ $baseUrl }}?page={{ $i }}&show=invalid">{{ $i }}</a>
                                </li>
                            @endfor

                            @if($end < $totalPages)
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                <li class="page-item"><a class="page-link" href="{{ $baseUrl }}?page={{ $totalPages }}&show=invalid">{{ $totalPages }}</a></li>
                            @endif

                            <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $baseUrl }}?page={{ $page + 1 }}&show=invalid">›</a>
                            </li>
                        </ul>
                    @endif

                </div>
            </div>
        </div>
        @endif


        <!-- VALID TABLE -->
        @if($totalValid > 0)
        <div class="col-md-12">
            <div class="card mb-3">
                <div class="card-header bg-success text-white">
                    Valid Data ({{ $totalValid }})
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Customer Code</th>
                                    <th>Customer Name</th>
                                    <th>Customer Address</th>
                                    <th>{{ $isDist ? 'Area Name' : 'Route Name' }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($valid_paginated as $row)
                                <tr>
                                    <td>{{ $row['customer_code'] }}</td>
                                    <td>{{ $row['customer_name'] }}</td>
                                    <td>{{ $row['customer_address'] }}</td>
                                    <td>{{ $row['area'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION (INLINE) -->
                    @php
                        $totalPages = ceil($totalValid / $perPage);
                        $start = max(1, $page - 3);
                        $end   = min($totalPages, $page + 3);
                        $baseUrl = route('admin.excel_upload_management.area_creation_excel_upload');
                    @endphp

                    @if($totalPages > 1)
                        <ul class="pagination pagination-sm mt-3">
                            <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $baseUrl }}?page={{ $page - 1 }}&show=valid">‹</a>
                            </li>

                            @if($start > 1)
                                <li class="page-item"><a class="page-link" href="{{ $baseUrl }}?page=1&show=valid">1</a></li>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            @endif

                            @for($i = $start; $i <= $end; $i++)
                                <li class="page-item {{ $i == $page ? 'active' : '' }}">
                                    <a class="page-link" href="{{ $baseUrl }}?page={{ $i }}&show=valid">{{ $i }}</a>
                                </li>
                            @endfor

                            @if($end < $totalPages)
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                <li class="page-item"><a class="page-link" href="{{ $baseUrl }}?page={{ $totalPages }}&show=valid">{{ $totalPages }}</a></li>
                            @endif

                            <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ $baseUrl }}?page={{ $page + 1 }}&show=valid">›</a>
                            </li>
                        </ul>
                    @endif

                </div>
            </div>
        </div>
        @endif


        <!-- SAVE BUTTON -->
        @if($totalValid > 0)
        <hr>
        <form action="{{ route('admin.excel_upload_management.area_creation_excel_upload_save') }}"
              method="POST"
              class="d-flex justify-content-end gap-2 p-3">
            @csrf

            <button type="button" class="btn btn-secondary px-4" onclick="resetExcelUpload()">
                {{ \App\CPU\translate('Reset') }}
            </button>

            <button type="submit" class="btn btn--primary px-4">
                {{ \App\CPU\translate('Submit') }}
            </button>

        </form>
        @endif

    </div>

</div>
@endsection


@push('script')
<script>
"use strict";

$('.upload-file__input').on('change', function() {
    $(this).siblings('.upload-file__img').find('img').attr({
        src: '{{ asset('/public/assets/back-end/img/excel.png') }}',
        width: 80
    });
});
</script>

<script>
function resetExcelUpload() {
    document.getElementById('area_file').value = "";
    document.querySelector('.upload-file__img img').src =
        "{{ asset('/public/assets/back-end/img/drag-upload-file.png') }}";

    window.location.href = "{{ route('admin.excel_upload_management.area_creation_excel_upload_reset') }}";
}
</script>
@endpush

@if(session('download_excel'))
<script>
    var a = document.createElement('a');
    a.href = "{{ route('admin.excel_upload_management.area_creation_excel_upload_download_saved_data') }}";
    a.target = "_blank";
    a.click();
</script>
@endif



