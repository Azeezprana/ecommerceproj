@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Sale Price Change Excel Upload'))

@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-4">
            <h2 class="h1 mb-1 text-capitalize d-flex gap-2">
                <img src="{{asset('/public/assets/back-end/img/bulk-import.png')}}" alt="">
                {{\App\CPU\translate('sale_price_change_excel_upload')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Content Row -->
        <div class="row" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <div class="col-12">
                <div class="card card-body">
                    <h1 class="display-5">{{\App\CPU\translate('Instructions')}} : </h1>
                    <p> 1. {{\App\CPU\translate('Download the format file and fill it with proper data.')}}</p>

                    <p>2. {{\App\CPU\translate('You can download the master list.')}}</p>

                    <p>3. {{\App\CPU\translate('Once you have downloaded and change the new unit price and new purchase pricee')}}, {{\App\CPU\translate('upload it in the form below and submit.')}}</p>
                </div>
            </div>

            <div class="col-md-12 mt-2">
                <form class="product-form" action="{{route('branch.product.sale-price-change-upload')}}" method="POST"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="card rest-part">
                        <div class="px-3 py-4 d-flex flex-wrap align-items-center gap-10 justify-content-center">
                            <h4 class="mb-0">{{\App\CPU\translate("Don`t_have_the_template_?")}}</h4>
                            <a href="{{route('branch.product.sale-price-change-export-excel',['in_house', ''])}}" download=""
                               class="btn-link text-capitalize fz-16 font-weight-medium">{{\App\CPU\translate('download_here')}}</a>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <div class="row justify-content-center">
                                    <div class="col-auto">
                                        <div class="upload-file">
                                            <input type="file" name="products_file" accept=".xlsx, .xls" class="upload-file__input">
                                            <div class="upload-file__img_drag upload-file__img">
                                                <img src="{{asset('/public/assets/back-end/img/drag-upload-file.png')}}" alt="">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-10 align-items-center justify-content-end">
                                <button type="reset" class="btn btn-secondary px-4" onclick="resetImg();">{{\App\CPU\translate('reset')}}</button>
                                <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Submit')}}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            @php
                $importId = request('import_id') ?? session('import_id');
            
                $perPage = 50;
                $page = request('page', 1);
            
                $invalidFile = "import_preview/{$importId}_invalid.json";
                $validFile   = "import_preview/{$importId}_valid.json";
            
                $invalid_products = [];
                $valid_products = [];
                $totalInvalid = 0;
                $totalValid = 0;
            
                if ($importId && Storage::disk('local')->exists($invalidFile)) {
                    $allInvalid = json_decode(Storage::disk('local')->get($invalidFile), true);
                    $totalInvalid = count($allInvalid);
                    $invalid_products = array_slice($allInvalid, ($page - 1) * $perPage, $perPage);
                }
            
                if ($importId && Storage::disk('local')->exists($validFile)) {
                    $allValid = json_decode(Storage::disk('local')->get($validFile), true);
                    $totalValid = count($allValid);
                    $valid_products = array_slice($allValid, ($page - 1) * $perPage, $perPage);
                }
            @endphp
            {{-- INVALID PRODUCTS --}}
            @if($totalInvalid > 0)
            <div class="col-12 mt-3">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        Invalid Product Entries ({{ $totalInvalid }})
                    </div>
            
                    <div class="card-body p-3">
            
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Row</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>Error Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invalid_products as $item)
                                    <tr>
                                        <td>{{ $item['Row'] }}</td>
                                        <td>{{ $item['Product_Code'] }}</td>
                                        <td>{{ $item['Product_Name'] }}</td>
                                        <td class="text-danger">{{ $item['Errors'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
            
                        {{-- Pagination --}}
                        <div class="d-flex justify-content-center mt-3">
                            <nav aria-label="Page navigation">
                                @include('branch-views.product.bulk-import-pagination', [
                                    'total' => $totalInvalid,
                                    'perPage' => $perPage,
                                    'page' => $page,
                                    'type' => 'invalid'
                                ])
                            </nav>
                        </div>
            
                    </div>
                </div>
            </div>
            @endif
            
            
            {{-- VALID PRODUCTS --}}
            @if($totalValid > 0)
            <div class="col-12 mt-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        Valid Product Entries ({{ $totalValid }})
                    </div>
            
                    <div class="card-body p-3">
            
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Row</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($valid_products as $item)
                                    <tr>
                                        <td>{{ $item['Row'] }}</td>
                                        <td>{{ $item['Product_Code'] }}</td>
                                        <td>{{ $item['Product_Name'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
            
                        {{-- Pagination --}}
                        <div class="d-flex justify-content-center mt-3">
                            <nav aria-label="Page navigation">
                                @include('branch-views.product.bulk-import-pagination', [
                                    'total' => $totalValid,
                                    'perPage' => $perPage,
                                    'page' => $page,
                                    'type' => 'valid'
                                ])
                            </nav>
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
    // File Upload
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
