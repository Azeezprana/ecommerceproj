@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Product List'))

@push('css_or_js')

@endpush

@section('content')
@php
 use App\CPU\Helpers;
 $country_code = Helpers::get_business_settings('country_code') ?? 'IN';
 $is_mrp_strike = Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
@endphp
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex gap-2">
            <img src="{{asset('/public/assets/back-end/img/inhouse-product-list.png')}}" alt="">
            @if($type == 'in_house')
                {{\App\CPU\translate('In-House_Product_List')}}
            @elseif($type == 'seller')
                {{\App\CPU\translate('Seller_Product_List')}}
            @endif
            <span class="badge badge-soft-dark radius-50 fz-14 ml-1">{{ $pro->total() }}</span>
        </h2>
    </div>
    <!-- End Page Title -->

    <div class="row mt-20">
        <div class="col-md-12">
            <div class="card">
                <div class="px-3 py-4">
                    <div class="row align-items-center">
                        <div class="col-lg-4">
                            <!-- Search -->
                            <form action="{{ url()->current() }}" method="GET">
                                <div class="input-group input-group-custom input-group-merge">
                                    <div class="input-group-prepend">
                                        <div class="input-group-text">
                                            <i class="tio-search"></i>
                                        </div>
                                    </div>
                                    <input id="datatableSearch_" type="search" name="search" class="form-control"
                                           placeholder="{{\App\CPU\translate('Search Product Name')}}" aria-label="Search orders"
                                           value="{{ $search }}" required>
                                    <input type="hidden" value="{{ $request_status }}" name="status">
                                    <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                                </div>
                            </form>
                            <!-- End Search -->
                        </div>
                        <div class="col-lg-8 mt-3 mt-lg-0 d-flex flex-wrap gap-3 justify-content-lg-end">
                            @if($type == 'in_house')
                            <div>
                                <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                                    <i class="tio-download-to"></i>
                                    {{\App\CPU\translate('Export')}}
                                    <i class="tio-chevron-down"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-right">
                                    <li><a class="dropdown-item" href="{{route('admin.product.export-excel',['in_house', ''])}}">{{\App\CPU\translate('Excel')}}</a></li>
                                    <div class="dropdown-divider"></div>
                                </ul>
                            </div>
                            <a href="{{route('admin.product.stock-limit-list',['in_house'])}}" class="btn btn-info">
                                <span class="text">{{\App\CPU\translate('Limited Stocks')}}</span>
                            </a>
                            <a class="btn btn-info"
                               href="{{ route('admin.product.slug-update') }}"
                               title="{{ \App\CPU\translate('Update Slug') }}">
                               <i class="tio-update"></i>{{\App\CPU\translate('Slug Update')}}
                            </a>
                            @endif
                            @if (!isset($request_status))
                                <a href="{{route('admin.product.add-new')}}" class="btn btn--primary">
                                    <i class="tio-add"></i>
                                    <span class="text">{{\App\CPU\translate('Add_New_Product')}}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="datatable" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                
                                <th>{{\App\CPU\translate('SL')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Action')}}</th>
                                 <th>{{\App\CPU\translate('Branch Name')}}</th>
                                <th>{{\App\CPU\translate('Product Name')}}</th>
                                <th class="text-right">{{\App\CPU\translate('Product Type')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Active')}} {{\App\CPU\translate('status')}}</th>
                                <th class="text-left">{{\App\CPU\translate('SKU')}}</th>
                                <th class="text-left">{{\App\CPU\translate('Unit')}}</th>
                                <th class="text-center">{{\App\CPU\translate('product_Origin')}}</th>
                                <th class="text-right">{{\App\CPU\translate('purchase_price')}}</th>
                                <th class="text-right">{{\App\CPU\translate('selling_price')}}</th>
                                
                                @if($country_code=="IN" && $is_mrp_strike == 1)
                                <th class="text-right">{{\App\CPU\translate('mrp_price')}}</th>
                                @endif
                                
                                <th class="text-right">{{\App\CPU\translate('inventory')}}</th>
                                <th class="text-right">{{\App\CPU\translate('stock_status')}}</th>
                                <th class="text-center">{{ \App\CPU\translate('refund_status')}}</th>
                                <th class="text-center">{{ \App\CPU\translate('replacement_status')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Show_as_featured')}}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($pro as $k=>$p)
                            <tr>
                                <th scope="row">{{$pro->firstItem()+$k}}</th>
                                <td>
                                    <div class="d-flex justify-content-center gap-2">
                                        <a class="btn btn-outline-info btn-sm square-btn" title="{{ \App\CPU\translate('barcode') }}"
                                            href="{{ route('admin.product.barcode', [$p['id']]) }}">
                                            <i class="tio-barcode"></i>
                                        </a>
                                        <a class="btn btn-outline-info btn-sm square-btn" title="View" href="{{route('admin.product.view',[$p['id']])}}">
                                            <i class="tio-invisible"></i>
                                        </a>
                                        <a class="btn btn-outline-info btn-sm square-btn"
                                           href="{{ route('admin.product.slug-update', ['product_id' => $p['id']]) }}"
                                           title="{{ \App\CPU\translate('Update Slug') }}">
                                           <i class="tio-update"></i>
                                        </a>
                                        <a class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{\App\CPU\translate('Edit')}}"
                                            href="{{route('admin.product.edit',[$p['id']])}}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        @if($remove_flag == 0)
                                        <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                            title="{{\App\CPU\translate('Delete')}}"
                                            onclick="form_alert('product-{{$p['id']}}','Want to delete this item ?')">
                                            <i class="tio-delete"></i>
                                        </a>
                                        @endif
                                    </div>
                                    <form action="{{route('admin.product.delete',[$p['id']])}}"
                                            method="post" id="product-{{$p['id']}}">
                                        @csrf @method('delete')
                                    </form>
                                </td>
                                <td class="text-center">
                                    @if(isset($p['branch']) && $p['branch']->name)
                                        <span class="badge bg-success text-white">
                                            {{ str_replace('_', ' ', $p['branch']->name) }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">No Branch</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{route('admin.product.view',[$p['id']])}}" class="media align-items-center gap-2">
                                        <img src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$p['thumbnail']}}"
                                             onerror="this.src='{{asset('/public/assets/back-end/img/brand-logo.png')}}'"class="avatar border" alt="">
                                        <span class="media-body title-color hover-c1">
                                            {{\Illuminate\Support\Str::limit($p['name'],50)}}
                                        </span>
                                    </a>
                                </td>
                                <td class="text-right">
                                    {{\App\CPU\translate(str_replace('_',' ',$p['product_type']))}}
                                </td>
                                <td class="text-center">
                                    <label class="mx-auto switcher">
                                        <input type="checkbox" class="status switcher_input"
                                                id="{{$p['id']}}" {{$p->status == 1?'checked':''}}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>
                                <td class="text-left">
                                    {{$p['code'] ?? ''}}
                                </td>
                                <td class="text-left">
                                    {{$p['unit'] ?? ''}}
                                </td>
                                <td class="text-center">
                                    {{$p['origin'] ?? ''}}
                                </td>
                                <td class="text-right">
                                    {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($p['purchase_price']))}}
                                </td>
                                <td class="text-right">
                                    {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($p['unit_price']))}}
                                </td>
                                @if($country_code=="IN" && $is_mrp_strike == 1)
                                <td class="text-right">
                                    {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($p['mrp_price']))}}
                                </td>
                                @endif
                                <td class="text-right">
                                    {{$p['current_stock'] ?? 0}}
                                </td>
                                <td class="text-right">
                                    @if($p['current_stock'] > 0)
                                        <span class="badge badge-success">{{\App\CPU\translate('In Stock')}}</span>
                                    @else
                                        <span class="badge badge-danger">{{\App\CPU\translate('Out Of Stock')}}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                        <label class="switcher mx-auto">
                                            <input type="checkbox" class="switcher_input refund-status"
                                                    id="{{$p['id']}}" {{$p->refundable == 1?'checked':''}}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td class="text-center">
                                        <label class="switcher mx-auto">
                                            <input type="checkbox" class="switcher_input replacement-status"
                                                    id="{{$p['id']}}" {{$p->replaceable_or_exchangeable == 1?'checked':''}}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                <td class="text-center">
                                    <label class="mx-auto switcher">
                                        <input class="switcher_input" type="checkbox"
                                                onclick="featured_status('{{$p['id']}}')" {{$p->featured == 1?'checked':''}}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="table-responsive mt-4">
                    <div class="px-4 d-flex justify-content-lg-end">
                        <!-- Pagination -->
                        {{$pro->links()}}
                    </div>
                </div>

                @if(count($pro)==0)
                    <div class="text-center p-4">
                        <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                        <p class="mb-0">{{\App\CPU\translate('No data to show')}}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
    <!-- Page level plugins -->
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <!-- Page level custom scripts -->
    <script>
        // Call the dataTables jQuery plugin
        $(document).ready(function () {
            $('#dataTable').DataTable();
        });

        $(document).on('change', '.status', function () {
            var id = $(this).attr("id");
            if ($(this).prop("checked") == true) {
                var status = 1;
            } else if ($(this).prop("checked") == false) {
                var status = 0;
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('admin.product.status-update')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function (data) {
                    if(data.success == true) {
                        toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    }
                    else if(data.success == false) {
                        toastr.error('{{\App\CPU\translate('Status updated failed. Product must be approved')}}');
                        setTimeout(function(){
                            location.reload();
                        }, 2000);
                    }
                }
            });
        });

        function featured_status(id) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('admin.product.featured-status')}}",
                method: 'POST',
                data: {
                    id: id
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Featured status updated successfully')}}');
                }
            });
        }
        
        
        $(document).on('change', '.refund-status', function () {
            let checkbox = $(this);
            let id = checkbox.attr("id");
            let status = checkbox.prop("checked") ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: status === 1 
                    ? "Refund will be ENABLED for this product."
                    : "Refund will be DISABLED for this product.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, confirm',
                cancelButtonText: 'Cancel'
            }).then((result) => {
        
                if (result.value) {
                    updateStatus(
                        "{{ route('admin.product.refund-status') }}",
                        id,
                        status
                    );
                } else {
                    // revert checkbox state
                    checkbox.prop("checked", !status);
                }
            });
        });
        
        $(document).on('change', '.replacement-status', function () {
            let checkbox = $(this);
            let id = checkbox.attr("id");
            let status = checkbox.prop("checked") ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: status === 1 
                    ? "Replacement will be ENABLED for this product."
                    : "Replacement will be DISABLED for this product.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, confirm',
                cancelButtonText: 'Cancel'
            }).then((result) => {
        
                if (result.value) {
                    updateStatus(
                        "{{ route('admin.product.replacement-status') }}",
                        id,
                        status
                    );
                } else {
                    checkbox.prop("checked", !status);
                }
            });
        });
        
        function updateStatus(url, id, status) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
        
            $.ajax({
                url: url,
                method: 'POST',
                data: {
                    id: id,
                    home_status: status
                },
                success: function (data) {
                    if (data.success == 1) {
                        toastr.success('Status updated successfully');
                    }
                },
                error: function () {
                    toastr.error('Something went wrong');
                }
            });
        }

    </script>
@endpush
