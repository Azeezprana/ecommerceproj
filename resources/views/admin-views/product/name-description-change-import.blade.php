@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Name Description Change Excel Upload'))

@push('css_or_js')
<style>
    .table {
        table-layout: fixed;
    }

</style>
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="mb-4">
        <h2 class="h1 mb-1 text-capitalize d-flex gap-2">
            <img src="{{asset('/public/assets/back-end/img/bulk-import.png')}}" alt="">
            {{\App\CPU\translate('name_description_change_excel_upload')}}
        </h2>
    </div>

    <!-- Instructions -->
    <div class="row" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
        <div class="col-12">
            <div class="card card-body">
                <h1 class="display-5">{{\App\CPU\translate('Instructions')}} : </h1>
                <p>1. {{\App\CPU\translate('Download the format file and fill it with proper data.')}}</p>
                <p>2. {{\App\CPU\translate('You can download the Name/Description list.')}}</p>
                <p>3. {{\App\CPU\translate('Once you have downloaded and change the product new name and new description')}}, {{\App\CPU\translate('upload it in the form below and submit.')}}</p>
            </div>
        </div>

        <div class="col-md-12 mt-2">
            <div class="card rest-part">
                <!-- Upload Form Always Visible -->
                <form class="product-form" action="{{route('admin.product.name-description-change-upload')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="px-3 py-4 d-flex flex-wrap align-items-center gap-10 justify-content-center">
                        <h4 class="mb-0">{{\App\CPU\translate("Don`t_have_the_template_?")}}</h4>
                        <a href="{{route('admin.product.name-description-change-export-excel',['in_house', ''])}}" download="" class="btn-link text-capitalize fz-16 font-weight-medium">{{\App\CPU\translate('download_here')}}</a>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <div class="row justify-content-center">
                                <div class="col-auto">
                                    <div class="upload-file">
                                        <input type="file" name="products_file" accept=".xlsx, .xls" class="upload-file__input" required>
                                        <div class="upload-file__img_drag upload-file__img">
                                            <img src="{{asset('/public/assets/back-end/img/drag-upload-file.png')}}" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-10 align-items-center justify-content-end">
                            <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Import')}}</button>
                        </div>
                    </div>
                </form>

                

                
            </div>
        </div>
        
        @php
            // Pagination variables
            $page      = request()->get('page', 1);
            $perPage   = 50;
        
            // INVALID
            $allInvalid = $invalidRows ?? [];
            $totalInvalid = count($allInvalid);
            $invalid_paginated = array_slice($allInvalid, ($page - 1) * $perPage, $perPage);
        
            // VALID
            $allValid = $validRows ?? [];
            $totalValid = count($allValid);
            $valid_paginated = array_slice($allValid, ($page - 1) * $perPage, $perPage);
        @endphp
        {{-- INVALID PRODUCTS --}}
        @if($totalInvalid > 0)
        <div class="col-md-12 mt-3">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    Invalid Data ({{ $totalInvalid }})
                </div>
        
                <div class="card-body">
        
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Error Message</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>New Product Name</th>
                                    <th>New Product Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invalid_paginated as $row)
                                    <tr>
                                        <td class="text-danger">{{ $row['error'] }}</td>
                                        <td>{{ $row['code'] }}</td>
                                        <td>{{ $row['product_name'] }}</td>
                                        <td>{{ $row['new_name'] }}</td>
                                        <td>{{ $row['new_desc'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
        
                    {{-- PAGINATION --}}
                    <div class="d-flex justify-content-center mt-3">
                        @include('admin-views.product.bulk-import-pagination', [
                            'total'   => $totalInvalid,
                            'perPage' => $perPage,
                            'page'    => $page,
                            'type'    => 'invalid_name_desc'
                        ])
                    </div>
        
                </div>
            </div>
        </div>
        @endif

        @if($totalValid > 0)
        <div class="col-md-12 mt-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    Valid Data ({{ $totalValid }})
                </div>
        
                <div class="card-body">
        
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>New Product Name</th>
                                    <th>New Product Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($valid_paginated as $row)
                                    <tr>
                                        <td>{{ $row['code'] }}</td>
                                        <td>{{ $row['product_name'] }}</td>
                                        <td>{{ $row['new_name'] }}</td>
                                        <td>{{ $row['new_desc'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
        
                    {{-- PAGINATION --}}
                    <div class="d-flex justify-content-center mt-3">
                        @include('admin-views.product.bulk-import-pagination', [
                            'total'   => $totalValid,
                            'perPage' => $perPage,
                            'page'    => $page,
                            'type'    => 'valid_name_desc'
                        ])
                    </div>
        
                </div>
            </div>
        </div>
        @endif
        @if($totalValid > 0)
        <hr/>
        
        <form action="{{ route('admin.product.name-description-change-confirm-update') }}"
              method="GET"
              class="d-flex justify-content-end gap-2 p-3">
        
            @csrf
        
            {{-- RESET BUTTON --}}
            <button type="button"
                    class="btn btn-secondary px-4"
                    onclick="window.location.href='{{ url()->current() }}';">
                {{ \App\CPU\translate('Reset') }}
            </button>
        
            {{-- SUBMIT BUTTON --}}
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
            'src': '{{asset('/public/assets/back-end/img/excel.png')}}',
            'width': 80
        });
    });
</script>
@endpush
