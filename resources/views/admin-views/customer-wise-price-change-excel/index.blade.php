@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Customer Wise Price Change Excel Upload'))

@push('css_or_js')
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-4">
        <h2 class="h1 mb-1 text-capitalize d-flex gap-2">
            <img src="{{ asset('/public/assets/back-end/img/bulk-import.png') }}" alt="">
            {{ \App\CPU\translate('customer_wise_price_change_excel_upload') }}
        </h2>
    </div>

    @php 
        $country_code = \App\CPU\Helpers::get_business_settings('country_code') ?? 'IN';
        $showMRP = ($country_code === 'IN');
        $invalid = $invalid ?? [];
        $valid   = $valid ?? [];
        $importId = request('import_id') ?? session('import_id');
    @endphp

    <!-- Instructions -->
    <div class="row" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">

        <div class="col-12">
            <div class="card card-body">
                <h1 class="display-5">{{ \App\CPU\translate('Instructions') }} :</h1>

                <p>1. {{ \App\CPU\translate('Download the format file and fill it with valid data.') }}</p>
                <p>2. {{ \App\CPU\translate('Ensure Branch Name') }}, {{ \App\CPU\translate('Customer Type') }}, {{ \App\CPU\translate('Customer Code') }}, {{ \App\CPU\translate('Product Code') }}, {{ \App\CPU\translate('Product Name') }}, {{ \App\CPU\translate('Cost Price') }}, {{ \App\CPU\translate('MRP') }}, {{ \App\CPU\translate('Sale Price') }} {{ \App\CPU\translate('exist in master data.') }}</p>
                <p>3. {{ \App\CPU\translate('Upload the updated Excel file below.') }}</p>
                <p>4. {{ \App\CPU\translate('Invalid rows will be shown with errors & only valid rows will be processed on confirmation.') }}</p>

                @if(!$showMRP)
                    <p class="text-info">
                        <b>Note:</b> Your country ({{ $country_code }}) does not use <b>MRP</b>.  
                        Excel template will not include MRP column.
                    </p>
                @endif
            </div>
        </div>

        <!-- Upload Form -->
        <div class="col-md-12 mt-2">
            <form action="{{ route('admin.customer.customer-wise-price-change-excel.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card rest-part">
                    <div class="px-3 py-4 d-flex flex-wrap align-items-center gap-10 justify-content-center">

                        <h4 class="mb-0">{{ \App\CPU\translate("Don't_have_the_template_?") }}</h4>

                        <a href="{{ route('admin.customer.customer-wise-price-change-excel.export-template') }}"
                           class="btn-link text-capitalize fz-16 font-weight-medium">
                           {{ \App\CPU\translate('download_here') }}
                        </a>
                    </div>

                    <div class="card-body">

                        <div class="form-group">
                            <div class="row justify-content-center">
                                <div class="col-auto">

                                    <div class="upload-file">
                                        <input type="file" name="file" accept=".xlsx, .xls"
                                               class="upload-file__input" required>
                                        <div class="upload-file__img_drag upload-file__img">
                                            <img src="{{ asset('/public/assets/back-end/img/drag-upload-file.png') }}" alt="">
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-10 align-items-center justify-content-end">
                            <button type="reset" class="btn btn-secondary px-4" onclick="resetImg();">
                                {{ \App\CPU\translate('reset') }}
                            </button>

                            <button type="submit" class="btn btn--primary px-4">
                                {{ \App\CPU\translate('Submit') }}
                            </button>
                        </div>

                    </div>
                </div>
            </form>
        </div>

        <!-- Invalid Rows -->
        @if(!empty($invalid))
            <div class="col-12 mt-4">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        Invalid Records ({{ count($invalid) }})
                    </div>

                    <div class="card-body p-3">

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="bg-light">
                                    <tr>
                                        <th>{{ \App\CPU\translate('SL') }}</th>
                                        <th>{{ \App\CPU\translate('Branch') }}</th>
                                        <th>{{ \App\CPU\translate('Customer Type') }}</th>
                                        <th>{{ \App\CPU\translate('Customer Code') }}</th>
                                        <th>{{ \App\CPU\translate('Product Code') }}</th>
                                        <th>{{ \App\CPU\translate('Product Name') }}</th>
                                        <th>{{ \App\CPU\translate('Cost Price') }}</th>
                                        @if($showMRP)
                                            <th>{{ \App\CPU\translate('MRP') }}</th>
                                        @endif
                                        <th>{{ \App\CPU\translate('Sale Price') }}</th>
                                        <th>{{ \App\CPU\translate('Customer Sale Price') }}</th>
                                        <th>{{ \App\CPU\translate('Error Details') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invalid as $item)
                                        <tr>
                                            <td>{{ $item['Row'] }}</td>
                                            <td>{{ $item['Branch_Name'] }}</td>
                                            <td>{{ $item['Customer_Type'] }}</td>
                                            <td>{{ $item['Customer_Code'] }}</td>
                                            <td>{{ $item['SKU_Code'] }}</td>
                                            <td>{{ $item['Product_Name'] }}</td>
                                            <td>{{ $item['Cost_Price'] }}</td>
                                            @if($showMRP)
                                                <td>{{ $item['MRP'] }}</td>
                                            @endif
                                            <td>{{ $item['Sale_Price'] }}</td>
                                            <td>{{ $item['Customer_Sale_Price'] }}</td>
                                            
                                            <td class="text-danger">{{ $item['Error'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        @endif


        <!-- Valid Rows -->
        @if(!empty($valid))
            <div class="col-12 mt-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        Valid Records ({{ count($valid) }})
                    </div>

                    <div class="card-body p-3">

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="bg-light">
                                    <tr>
                                        <th>{{ \App\CPU\translate('Branch') }}</th>
                                        <th>{{ \App\CPU\translate('Customer Type') }}</th>
                                        <th>{{ \App\CPU\translate('Customer Code') }}</th>
                                        <th>{{ \App\CPU\translate('Product Code') }}</th>
                                        <th>{{ \App\CPU\translate('Product Name') }}</th>
                                        <th>{{ \App\CPU\translate('Cost Price') }}</th>
                                        @if($showMRP)
                                            <th>{{ \App\CPU\translate('MRP') }}</th>
                                        @endif
                                        <th>{{ \App\CPU\translate('Sale Price') }}</th>
                                        <th>{{ \App\CPU\translate('Customer Sale Price') }}</th>
                                       
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($valid as $item)
                                        <tr>
                                            <td>{{ $item['Branch_Name'] }}</td>
                                            <td>{{ $item['Customer_Type'] }}</td>
                                            <td hidden>{{ $item['branch_id'] }}</td>
                                            <td hidden>{{ $item['customer_type_id'] }}</td>
                                            <td>{{ $item['customer_id'] }}</td>
                                            <td>{{ $item['sku_code'] }}</td>
                                            <td>{{ $item['product_name'] }}</td>
                                            <td>{{ $item['cost_price'] }}</td>
                                            @if($showMRP)
                                                <td>{{ $item['mrp'] }}</td>
                                            @endif
                                            <td>{{ $item['sale_price'] }}</td>
                                            <td>{{ $item['customer_sale_price'] }}</td>
                                            
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex gap-2 justify-content-end">
                            <!-- Confirm Submission -->
                            <form action="{{ route('admin.customer.customer-wise-price-change-excel.confirm') }}" 
                                  method="POST" 
                                  class="mt-3 d-flex gap-2">
                            
                                @csrf
                            
                                <input type="hidden" name="import_id" value="{{ $importId }}">
                            
                                <!-- Confirm Button -->
                                <button type="submit" class="btn btn-primary">
                                    <i class="tio-checkmark-circle"></i>
                                    {{ \App\CPU\translate('Confirm & Apply Changes') }}
                                </button>
                            
                                <!-- Reset Button -->
                                <button type="button"
                                        class="btn btn-warning"
                                        onclick="window.location.href='{{ route('admin.customer.customer-wise-price-change-excel.reset') }}'">
                                    <i class="tio-refresh"></i>
                                    {{ \App\CPU\translate('Reset') }}
                                </button>

                            
                            </form>
                        </div>
                    </div>
                </div>
            </div>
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

function resetImg() {
    $('.upload-file__img img').attr({
        src: '{{ asset('/public/assets/back-end/img/drag-upload-file.png') }}',
        width: 'auto'
    });
}
</script>
<script>
    document.getElementById("excelResetBtn").addEventListener("click", function () {
        Swal.fire({
            title: "Reset Import Data?",
            text: "This will clear the imported grid. Do you want to proceed?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#f39c12",
            confirmButtonText: "Yes, Reset",
            cancelButtonText: "Cancel"
        }).then(result => {
            if (result.value) {
                window.location.href = "{{ route('admin.customer.customer-wise-price-change-excel.index') }}";
            }
        });
    });
</script>
@endpush
