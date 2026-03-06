@extends('layouts.back-end.app-branch')


@section('title', \App\CPU\translate('InstaShop & eL Grocery Report'))

@push('css_or_js')

@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                InstaShop & eL Grocery Report
            </h2>
        </div>
        <!-- End Page Title -->

        <div class="card mb-3">
            <div class="card-body">
                <div class="media align-items-center gap-3">
                    <div class="avatar avatar-xl">
                        <img class="avatar-img" src="{{ asset('public/assets/back-end') }}/svg/illustrations/order.png"
                            alt="Image Description">
                    </div>
                    <div class="media-body">
                        <div class="row align-items-center">
                            <div class="col-md mb-1 mb-md-0 d-block"
                                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                <div>
                                    <h1 class="page-header-title"> InstaShop & eL Grocery Report</h1>
                                </div>

                                <div class="row align-items-center">
                                    <div class="d-flex col-auto">
                                        <h5 class="text-muted {{ Session::get('direction') === 'rtl' ? 'ml-1' : 'mr-1' }}">
                                            {{ \App\CPU\translate('Admin') }}
                                            :</h5>
                                        <h5 class="text-muted">{{ auth('branch')->user()->name }}</h5>
                                    </div>


                                </div>
                            </div>

                            <div class="col-lg-auto">
                                <div class="d-flex">
                                    <a class="btn btn-icon btn--primary rounded-circle"
                                        href="{{ route('branch.dashboard') }}">
                                        <i class="tio-home-outlined"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row" hidden>
            <div class="col-lg-12">
                <div class="card mb-3">
                    <div class="card-body">
                        <form action="{{ route('branch.report.insta-mart-report') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1"
                                            class="title-color">{{ \App\CPU\translate('Show data by date range') }}</label>
                                    </div>
                                </div>
                                
                                
                                <div class="col-sm-6 col-lg-4">
                                    <div class="mb-3">
                                        <input type="date" value="{{ $from }}" name="from" id="from_date"
                                            class="form-control" required>

                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="mb-3">
                                        <input type="date" name="to" value="{{ $to }}" id="to_date"
                                            class="form-control" required>

                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="mb-3">
                                        <button type="submit"
                                            class="btn btn--primary btn-block">{{ \App\CPU\translate('Show') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        

                         
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-sm-12 col-md-12 col-lg-12 d-flex justify-content-sm-end">
                    <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                        <i class="tio-download-to"></i>
                        {{ \App\CPU\translate('export') }}
                        <i class="tio-chevron-down"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-right">
                        <li>
                            <a type="submit" class="dropdown-item d-flex align-items-center gap-2"
                                href="{{ route('branch.report.insta-mart-report-export', ['from' => $from, 'to' => $to]) }}">
                                <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}"
                                    alt="">
                                {{ \App\CPU\translate('Excel') }}
                            </a>
                        </li>
                    </ul>
                </div>
                </br>
       
       <!-- Table -->
        <div class="table-responsive datatable-custom">
            <table
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead-light thead-50 text-capitalize">
                    <tr>
                        <th class="">{{ \App\CPU\translate('SL') }}</th>
                        <th>Barcode</th>
                        <th>{{ \App\CPU\translate('Product Name') }}</th>
                        <th>{{ \App\CPU\translate('Category') }}</th>
                        <th>{{ \App\CPU\translate('Subcategory') }}</th>
                        <th>availability</th>
                        <th>SKU Type</th>
                        <th>Stock Quantity</th>
                        <th>price</th>
                        <th>WAS Price</th>
                        <th>{{ \App\CPU\translate('Start Date') }}</th>
                        <th>{{ \App\CPU\translate('End Date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $key => $details)
                        @php
                            
                            $unitPrice = $details->unit_price ?? 0;
                    
                            // Discount values
                            $discount_two = json_decode($details->resolved_discount_json, true);
                            $discount = $discount_two['discount'] ?? 0;
                            $discountType = $discount_two['discount_type'] == 'flat' ? 'flat' : 'percentage';
                            
                            // Add 1 day to dates if present
                            $startDate = isset($discount_two['start_date']) && $discount_two['start_date']
                                ? Carbon\Carbon::parse($discount_two['start_date'])->addDay()->toDateTimeString()
                                : '';
                        
                            $endDate = isset($discount_two['end_date']) && $discount_two['end_date']
                                ? Carbon\Carbon::parse($discount_two['end_date'])->addDay()->toDateTimeString()
                                : '';
                    
                            // Calculate discounted price
                            if ($discountType === 'percentage') {
                                $discountedPrice = $unitPrice - ($unitPrice * $discount / 100);
                            } else {
                                $discountedPrice = $unitPrice - $discount;
                            }
                    
                            // Tax setup
                            $taxPercent = 5; // Or fetch from $details->tax if available
                            $taxModel = 'exclude'; // Or fetch from $details->tax_model
                    
                            // Final price calculation (if tax is excluded, add tax)
                            if ($taxModel === 'exclude') {
                                $finalPrice = $discountedPrice + ($discountedPrice * $taxPercent / 100);
                                $wasPrice = $unitPrice + ($unitPrice * $taxPercent / 100); // for strike-through
                            } else {
                                $finalPrice = $discountedPrice;
                                $wasPrice = $unitPrice;
                            }
                        @endphp
                    
                        <tr>
                            <td>{{ $data->firstItem() + $key }}</td>
                            <td>{{ $details->code ?? '' }}</td>
                            <td>{{ $details->name ?? '' }}</td>
                            <td>{{ $details->category_name ?? '' }}</td>
                            <td>{{ $details->subcategory_name ?? '' }}</td>
                            <td>
                                {{ ($details->status == 1 && $details->current_stock > 0) ? 'In-Stock' : 'Out of Stock' }}
                            </td>
                            <td>
                                @if ($discount > 0)
                                    Promotion
                                @else
                                    {{ 'Regular' }}
                                @endif
                            </td>
                            <td>
                                {{ $details->status == 1 ? ($details->current_stock > 0 ? $details->current_stock : 0) : 0 }}
                            </td>
                    
                            {{-- Final Price --}}
                            <td>
                                {{ number_format($finalPrice, 2) }}
                            </td>
                    
                            {{-- Was Price --}}
                            <td>
                                @if ($discount > 0)
                                    <span>
                                        {{ number_format($wasPrice, 2) }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                {{$startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : ''}}
                            </td>
                            <td>
                                {{$endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : ''}}
                            </td>
                        </tr>
                    @endforeach


                </tbody>

            </table>
        </div>
        <!-- End Table -->
        <div class="table-responsive mt-4">
            <div class="d-flex justify-content-lg-end">
                <!-- Pagination -->
                {!! $data->links() !!}

            </div>
        </div>
        <!-- End Pagination -->
        @if (count($data) === 0)
            <div class="text-center p-4">
                <img class="mb-3 w-120px" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- Table -->
        
       
    </div>

@endsection
