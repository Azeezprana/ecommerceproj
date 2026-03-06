@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Attributes Price Change Excel Upload'))

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-4">
        <h2 class="h1 mb-1 text-capitalize d-flex gap-2">
            <img src="{{asset('/public/assets/back-end/img/bulk-import.png')}}" alt="">
            {{\App\CPU\translate('Attributes_price_change_excel_upload')}}
        </h2>
    </div>

    <div class="row">

        <!-- ========== UPLOAD FORM ========== -->
        <div class="col-12">
            <div class="card card-body">
                <h1 class="display-5">{{\App\CPU\translate('Instructions')}}:</h1>

                <p>1. {{\App\CPU\translate('Download the format file and fill it with proper data.')}}</p>
                <p>2. {{\App\CPU\translate('You can download the master list.')}}</p>
                <p>3. {{\App\CPU\translate('After updating attribute prices, upload it below.')}}</p>
            </div>
        </div>

        <div class="col-md-12 mt-2">
            <form class="product-form" action="{{route('admin.product.attributes-price-change')}}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card rest-part">

                    <div class="px-3 py-4 d-flex flex-wrap align-items-center gap-10 justify-content-center">
                        <h4 class="mb-0">{{\App\CPU\translate("Don`t_have_the_template_?")}}</h4>
                        <a href="{{route('admin.product.attributes-price-change-export-excel',['in_house', ''])}}"
                           class="btn-link text-capitalize fz-16 font-weight-medium">
                            {{\App\CPU\translate('download_here')}}
                        </a>
                    </div>

                    <div class="card-body">
                        <div class="form-group">
                            <div class="row justify-content-center">
                                <div class="col-auto">
                                    <div class="upload-file">
                                        <input type="file" name="attributes_price_change" accept=".xlsx, .xls" class="upload-file__input">
                                        <div class="upload-file__img_drag upload-file__img">
                                            <img src="{{asset('/public/assets/back-end/img/drag-upload-file.png')}}" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-10 align-items-center justify-content-end">
                            <button type="reset" class="btn btn-secondary px-4" onclick="resetImg();">
                                {{\App\CPU\translate('reset')}}
                            </button>
                            <button type="submit" class="btn btn--primary px-4">
                                {{\App\CPU\translate('Submit')}}
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        </div>

        <!-- =============================================== -->
        <!-- ========== PREVIEW VALID + INVALID ROWS ======= -->
        <!-- =============================================== -->

        @if(isset($invalid_rows) || isset($valid_rows))
            @php
                $invalid_rows = $invalid_rows ?? [];
                $valid_rows = $valid_rows ?? [];
            @endphp

            <!-- ========== INVALID ROWS TABLE ========== -->
            @if(count($invalid_rows) > 0)
            <div class="col-12 mt-4">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        Invalid Records ({{ count($invalid_rows) }})
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered table-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th>Row</th>
                                    <th>Branch Name</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>Attribute Name</th>
                                    <th>Attribute Value</th>
                                    <th>SKU</th>
                                    <th>New Price</th>
                                    <th>New Qty</th>
                                    <th>Error Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invalid_rows as $row)
                                <tr>
                                    <td>{{ $row['Row'] }}</td>
                                    <td>{{ $row['Branch_Name'] ?? '' }}</td>
                                    <td>{{ $row['Product_Code'] }}</td>
                                    <td>{{ $row['Product_Name'] }}</td>
                                    <td>{{ $row['Attribute_Name'] ?? '' }}</td>
                                    <td>{{ $row['Attribute_Value'] ?? '' }}</td>
                                    <td>{{ $row['SKU'] ?? '' }}</td>
                                    <td>{{ $row['Price'] ?? '' }}</td>
                                    <td>{{ $row['Qty'] ?? '' }}</td>
                                    <td class="text-danger">{{ $row['Errors'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        {{-- Pagination --}}
                        <div class="d-flex justify-content-center mt-3">
                            @include('admin-views.product.import-pagination', [
                                'total' => $total_invalid,
                                'perPage' => $perPage,
                                'page' => $page,
                                'routeName' => 'admin.product.attribute-price-upload',
                                'import_id' => $import_id
                            ])
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- ========== VALID ROWS TABLE ========== -->
            @if(count($valid_rows) > 0)
            <div class="col-12 mt-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        Valid Records ({{ count($valid_rows) }})
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered table-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th>Row</th>
                                    <th>Branch Name</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>Attribute Name</th>
                                    <th>Attribute Value</th>
                                    <th>SKU</th>
                                    <th>New Price</th>
                                    <th>New Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($valid_rows as $row)
                                <tr>
                                    <td>{{ $row['Row'] }}</td>
                                    <td>{{ $row['Branch_Name'] ?? '' }}</td>
                                    <td>{{ $row['Product_Code'] }}</td>
                                    <td>{{ $row['Product_Name'] }}</td>
                                    <td>{{ $row['Attribute_Name'] ?? '' }}</td>
                                    <td>{{ $row['Attribute'] }}</td>
                                    <td>{{ $row['SKU'] }}</td>
                                    <td>{{ $row['Price'] }}</td>
                                    <td>{{ $row['Qty'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        {{-- Pagination --}}
                        <div class="d-flex justify-content-center mt-3">
                            @include('admin-views.product.import-pagination', [
                                'total' => $total_valid,
                                'perPage' => $perPage,
                                'page' => $page,
                                'routeName' => 'admin.product.attribute-price-upload',
                                'import_id' => $import_id
                            ])
                        </div>

                        <hr>

                        <div class="d-flex justify-content-end gap-3">
                            <a href="{{ route('admin.product.attributes-price-change') }}" class="btn btn-secondary px-4">
                                Reset
                            </a>

                            <form action="{{ route('admin.product.attribute-price-apply', $import_id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn--primary px-4"
                                    onclick="return confirm('Apply all valid updates?')">
                                    Apply Valid Updates
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
            @endif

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

function resetImg() {
    $('.upload-file__img img').attr({
        'src': '{{asset('/public/assets/back-end/img/drag-upload-file.png')}}',
        'width': 'auto'
    });
}
</script>
@endpush
