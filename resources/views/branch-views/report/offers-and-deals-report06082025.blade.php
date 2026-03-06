@extends('layouts.back-end.app-branch')


@section('title', \App\CPU\translate('Offers & Deals Report'))

@push('css_or_js')

@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Offers & Deals Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Offers & Deals') }}
                                        {{ \App\CPU\translate('Report') }} {{ \App\CPU\translate('Overview') }}</h1>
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
        
        <div class="row">
            <div class="col-lg-12">
                <div class="card mb-3">
                    <div class="card-body">
                        <form action="{{ route('branch.report.offers-and-deals-report') }}" method="post">
                            @csrf
                           <div class="row align-items-end">
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-2">
                                        <label for="report_type" class="title-color">{{ \App\CPU\translate('Report Type') }}</label>
                                        <select name="report_type" id="report_type" class="form-control" required>
                                            <option value="" disabled selected>---Select---</option>
                                            <option value="coupons" {{ $reportType == 'coupons' ? 'selected' : '' }}>Coupons</option>
                                            <option value="flash_deals" {{ $reportType == 'flash_deals' ? 'selected' : '' }}>Deal of the Day</option>
                                            <option value="featured_deal" {{ $reportType == 'featured_deal' ? 'selected' : '' }}>Featured Deal</option>
                                            <option value="happy_hours_deal" {{ $reportType == 'happy_hours_deal' ? 'selected' : '' }}>Happy Hours Deals</option>
                                            <option value="order_value_promo" {{ $reportType == 'order_value_promo' ? 'selected' : '' }}>Order Value Promo</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-2">
                                        <label for="report_selection" class="title-color">{{ \App\CPU\translate('Report Selection') }}</label>
                                        <select name="report_selection" id="report_selection" class="form-control" required>
                                            <option value="" disabled selected>---Select---</option>
                                            <option value="summary" {{ $reportSelection == 'summary' ? 'selected' : '' }}>Summary</option>
                                            <option value="detail" {{ $reportSelection == 'detail' ? 'selected' : '' }}>Detail</option>
                                        </select>
                                    </div>
                                </div>
                                @php
                                    $today = \Carbon\Carbon::today()->format('Y-m-d');
                                @endphp
                                <div class="col-sm-6 col-lg-2">
                                    <div class="mb-2">
                                        <label for="from_date" class="title-color">{{ \App\CPU\translate('Start Date') }}</label>
                                        <input type="date" value="{{ $from }}" name="from" id="from_date" class="form-control" max="{{ $today }}" required>
                                        
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-2">
                                    <div class="mb-2">
                                        <label for="to_date" class="title-color">{{ \App\CPU\translate('End Date') }}</label>
                                        <input type="date" name="to" value="{{ $to }}" id="to_date" class="form-control" max="{{ $today }}" required>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-2">
                                    <div class="mb-2">
                                        <button type="submit" class="btn btn--primary btn-block">{{ \App\CPU\translate('Show') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form> 
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-sm-12 col-md-12 col-lg-12 d-flex justify-content-sm-end">
            <button type="button" onclick="exportToExcel('reportTable', 'ReportExport')" class="btn btn-outline--primary">
                <i class="tio-download-to"></i>
                    {{ \App\CPU\translate('export') }}
                <i class="tio-chevron-down"></i>
            </button>
 
        </div>
 
        </br>
       
        
        <div class="table-responsive datatable-custom">
            @php
                $columns = [];
            
                if ($reportType === 'happy_hours_deal') {
                    if ($reportSelection === 'summary') {
                        $columns = [
                            'SL',
                            'Title',
                            'Start Date',
                            'End Date',
                            'Day',
                            'Orders',
                            'Sales',
                            'Avg.Order Value',
                            'Top Items Sold',
                            'Products',
                        ];
                    } elseif ($reportSelection === 'detail') {
                        $columns = [
                            'Title',
                            'Order ID',
                            'Start Date & Time',
                            'End Date & Time',
                            'Product Name',
                            'Discount Type',
                            'Discount', 
                            'Sale Price Before Discount ',
                            'Discount Value',
                            'Sale Price After Discount',
                            'Status',
                        ];
                    }
                }elseif ($reportType === 'order_value_promo') {
                    if ($reportSelection === 'summary') {
                        $columns = [
                            'SL',
                            'Order ID',
                            'Customer Name',
                            'Start Date',
                            'End Date',
                            'Order Value',
                            'Free Gift Item',
                            'Free Quanity',
                            'Payment Method',
                            'Order Status',
                            'Delivery Status',
                        ];
                    } elseif ($reportSelection === 'detail') {
                        $columns = [
                            'SL',
                            'Order ID',
                            'Customer Name',
                            'Start Date',
                            'End Date',
                            'Product Name',
                            'Item Price',
                            'Discount',
                            'After Discount Value',
                            'Free Product Eligibility Order Value',
                            'Free Product Name',
                            'Free Quanity',
                            'Order Limit',
                            'Promo Status',
                            'Payment Method',
                            'Delivery Status',
                        ];
                    }
                }elseif ($reportType === 'coupons') {
                    if ($reportSelection === 'summary') {
                        $columns = [
                            'SL',
                            'Coupon Code',
                            'Type',
                            'Start Date',
                            'End Date',
                            'Discount %/Value',
                            'Min Order Value',
                            'No.of Redemptions',
                            'sales',
                            'Status',
                        ];
                    } elseif ($reportSelection === 'detail') {
                        $columns = [
                            'SL',
                            'Coupon Code',
                            'Order Id',
                            'Coupon Type',
                            'Customer',
                            'Limit for Users',
                            'Usage Count',
                            'Discount Bearer',
                            'Start Date',
                            'End Date',
                            'Discount %/Value',
                            'Min Order Value',
                            'No.of Redemptions',
                            'sales',
                            'Status',
                        ];
                    }
                }elseif ($reportType === 'flash_deals') {
                    if ($reportSelection === 'summary') {
                        $columns = [
                            'SL',
                            'Deal Name',
                            'Product Name',
                            'Start Date',
                            'End Date',
                            'Orders',
                            'Sale Price',
                            'Discount',
                            'Refunds',
                            'Net Sales', 
                        ];
                    } elseif ($reportSelection === 'detail') {
                        $columns = [
                            'SL',
                            'Deal Name',
                            'Product Name',
                            'Discount Type',
                            'Discount Value',
                            'Start Date',
                            'End Date',
                            'Total Order',
                            'Total Customers',
                            'Total Sale Price Before Deal',
                            'Discount',
                            'Total Sale Price After Deal',
                            'Status', 
                        ];
                    }
                }elseif ($reportType === 'featured_deal') {
                    if ($reportSelection === 'summary') {
                        $columns = [
                            'SL',
                            'Deal Name',
                            'Start Date',
                            'End Date',
                            'Product Name',
                            'Sale Price',
                            'offer Price',
                            'Discount %',
                            'Total Orders', 
                        ];
                    } elseif ($reportSelection === 'detail') {
                        $columns = [
                            'SL',
                            'Deal Name',
                            'Customer Name',
                            'Start Date',
                            'End Date',
                            'Product Name',
                            'Quantity',
                            'Sale Price',
                            'Discount (%)',
                            'Total Before Discount',
                            'Discount Amount',
                            'Total After Discount',
                            'Payment Method',
                            'Status', 
                        ];
                    }
                }
             
            @endphp

            <table id="reportTable"
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead-light thead-50 text-capitalize">
                    <tr>
                        @foreach ($columns as $col)
                            <th>{{ \App\CPU\translate($col) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $key => $details)
                        @if ($reportType === 'happy_hours_deal' && $reportSelection === 'summary')
                            @php
                                $productIds = $details->products->pluck('product_id')->unique()->toArray();
                                $orderDetails = \App\Model\OrderDetail::whereIn('product_id', $productIds)->get();
                                $uniqueOrdersCount = $orderDetails->pluck('order_id')->unique()->count();
                                $salesAmount = $orderDetails->sum(fn($item) => ($item->price + $item->tax - $item->discount));
                                $avgOrderValue = $uniqueOrdersCount > 0 ? $salesAmount / $uniqueOrdersCount : 0;
                                $topProducts = $details->products
                                    ->filter(fn($p) => $p->product)
                                    ->sortByDesc(fn($p) => optional($p->product)->order_details_count ?? 0)
                                    ->take(3);
                                $allProducts = $details->products;
                            @endphp
                        @endif
                
                        @if ($reportType === 'happy_hours_deal' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->title }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('l') }}</td>
                                <td>{{ $uniqueOrdersCount }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($salesAmount)) }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($avgOrderValue)) }}</td>
                                <td>
                                    @forelse ($topProducts as $tp)
                                        <div>{{ $tp->product->name ?? 'N/A' }}</div>
                                    @empty
                                        <div>N/A</div>
                                    @endforelse
                                </td>
                                <td>
                                    @forelse ($allProducts as $prod)
                                        <div>{{ $prod->product->name ?? 'N/A' }}</div>
                                    @empty
                                        <div>N/A</div>
                                    @endforelse
                                </td>
                            </tr>
                        @elseif ($reportType === 'happy_hours_deal' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $details->title ?? 'N/A' }}</td>
                                <td>{{ $details->order_id ?? '' }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y H:i') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y H:i') }}</td>
                                <td>{{ $details->name ?? '' }}</td>
                                <td>{{ $details->discount_type ?? '' }}</td>
                                <td>
                                    {{ isset($details->discount) ? $details->discount . ($details->discount_type === 'percent' ? ' %' : '') : '0' }}
                                </td> 
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->unit_price + $details->tax) }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->after_discount_price) }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->unit_price + $details->tax - $details->after_discount_price) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->end_time)->isFuture())
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Expired</span>
                                    @endif
                                </td>
                            </tr>
     
                        @elseif ($reportType === 'order_value_promo' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->order_id ?? 'N/A' }}</td>
                                <td>{{ ($details->f_name ?? '') . ' ' . ($details->l_name ?? '') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->order_amount ?? 0) }}</td>
                                <td>
                                    @if (!empty($details->product_names))
                                        @php
                                            $products = explode(',', $details->product_names);
                                        @endphp
                                        @foreach ($products as $index => $product)
                                            {{ trim($product) }}@if (!$loop->last),@endif<br>
                                        @endforeach
                                    @else
                                        N/A
                                    @endif
                                </td>

                                <td>{{ $details->promo_quantities ?? '0' }}</td>
                                <td>{{ \App\CPU\translate($details->payment_method) ?? 'N/A' }}</td>
                                <td>{{ \App\CPU\translate($details->order_status) ?? 'N/A' }}</td>
                                <td>{{ \App\CPU\translate($details->order_status) ?? 'N/A' }}</td>
                            </tr>
                        @elseif ($reportType === 'order_value_promo' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->order_id ?? 'N/A' }}</td>
                                <td>{{ ($details->f_name ?? '') . ' ' . ($details->l_name ?? '') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td>{{ $details->product_name ?? 'N/A' }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->unit_price + $details->tax) }}</td>
                                <td>{{ $details->discount ?? '0' }}</td> 
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->unit_price + $details->tax - $details->discount) }}</td>
                                <td>{{ \App\CPU\BackEndHelper::set_symbol($details->order_value ?? 0) }}</td>
                                <td>
                                    {!! is_array($details->promo_product_names)
                                        ? implode(',<br>', $details->promo_product_names)
                                        : 'N/A' !!}
                                </td> 
                                <td>{{ $details->quantity ?? '0' }}</td>
                                <td>{{ $details->order_limit ?? 'N/A' }}</td>
                                <td>{{ $details->Status ?? 'Applied' }}</td>
                                <td>{{ \App\CPU\translate($details->payment_method) ?? 'N/A' }}</td>
                                <td>{{ $details->order_status ?? 'N/A' }}</td> 
                            </tr>
                        @elseif ($reportType === 'coupons' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->code ?? 'N/A' }}</td>
                                <td>{{ \App\CPU\translate($details->coupon_type) ?? 'N/A' }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_date)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->expire_date)->format('d-m-Y') }}</td>
                                <td>
                                    {{ \App\CPU\BackEndHelper::set_symbol($details->discount ?? 0) }}
                                    {{ $details->discount_type === 'percent' ? '%' : '' }}
                                </td>

                                <td>{{ $details->min_purchase ?? '0' }}</td>
                                <td>{{ $details->order_count ?? 0 }}</td>
                                <td>{{ isset($details->order_amount) ? number_format($details->order_amount, 2) : 'N/A' }}</td> 
                                <td>
                                    @if (\Carbon\Carbon::parse($details->expire_date)->isFuture())
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Expired</span>
                                    @endif
                                </td>
                            </tr>
                        @elseif ($reportType === 'coupons' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->code ?? 'N/A' }}</td>
                                <td>{{ $details->order_id ?? 'N/A' }}</td>
                                <td>{{ \App\CPU\translate($details->coupon_type) ?? 'N/A' }}</td>
                                <td>{{ ($details->f_name ?? '') . ' ' . ($details->l_name ?? '') }}</td>
                                <td>{{ $details->limit ?? '' }}</td>
                                <td>{{ $details->limit ?? '' }}</td>
                                <td>{{ $details->added_by ?? '' }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_date)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->expire_date)->format('d-m-Y') }}</td>
                                <td>
                                    {{ \App\CPU\BackEndHelper::set_symbol($details->discount ?? 0) }}
                                    {{ $details->discount_type === 'percent' ? '%' : '' }}
                                </td>
                                <td>{{ $details->min_purchase ?? '0' }}</td>
                                <td>{{ '1'}}</td>
                                <td>{{ isset($details->order_amount) ? number_format($details->order_amount, 2) : 'N/A' }}</td> 
                                <td>
                                    @if (\Carbon\Carbon::parse($details->expire_date)->isFuture())
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Expired</span>
                                    @endif
                                </td> 
                            </tr>
                
                        @elseif ($reportType === 'flash_deals' && $reportSelection === 'summary')
                           <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->title ?? '' }}</td>
                                <td>{{ $details->product_name ?? '' }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td>{{ $details->unique_orders_count ?? 0 }}</td>
                                <td>{{ number_format($details->sales_amount, 2) }}</td>
                                <td>{{ number_format($details->total_discount, 2) }}</td>
                                <td>0</td>
                                <td>{{ number_format($details->total_amount, 2) }}</td>
                            </tr>
                
                        @elseif ($reportType === 'flash_deals' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->title ?? '' }}</td>
                                <td>{{ $details->product_name ?? '' }}</td>
                                <td>{{ $details->discount_type ?? '' }}</td>
                                <td>{{ $details->discount ?? '' }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td>{{ $details->unique_orders_count ?? 0 }}</td>
                                <td>{{ $details->unique_orders_count ?? 0 }}</td>
                                <td>{{ number_format($details->sales_amount, 2) }}</td>
                                <td>{{ number_format($details->total_discount, 2) }}</td>
                               <td>{{ number_format((float)($details->sales_amount ?? 0) - (float)($details->total_discount ?? 0), 2) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->end_time)->isFuture())
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Expired</span>
                                    @endif
                                </td>
                            </tr>
                         @elseif ($reportType === 'featured_deal' && $reportSelection === 'summary')
                           <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->title ?? '' }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td style="white-space: normal; word-break: break-word; max-width: 200px;">{{ $details->product_name ?? '' }}</td>
                                <td>{{ number_format($details->sales_amount, 2) }}</td>
                                <td>{{ number_format($details->total_amount, 2) }}</td>
                                <td>{{ number_format($details->discount, 2) }}</td>
                                <td>{{ $details->unique_orders_count ?? 0 }}</td>
                            </tr>

                
                        @elseif ($reportType === 'featured_deal' && $reportSelection === 'detail')
                          <tr>
                                <td>{{ $data->firstItem() + $key }}</td>
                                <td>{{ $details->title ?? '' }}</td>
                                <td style="white-space: normal; word-break: break-word; max-width: 300px;">{{ ($details->f_name ?? '') . ' ' . ($details->l_name ?? '') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->start_time)->format('d-m-Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($details->end_time)->format('d-m-Y') }}</td>
                                <td style="white-space: normal; word-break: break-word; max-width: 300px;">{{ $details->product_name ?? '' }}</td>
                                <td>{{ $details->qty ?? '' }}</td>
                                <td>{{ number_format($details->sales_amount, 2) }}</td>
                                <td>{{ number_format($details->discount, 2) }}</td>
                                <td>{{ number_format($details->total_amount, 2) }}</td>
                                <td>{{ number_format($details->total_discount, 2) }}</td>
                                <td>{{ number_format($details->net_amount, 2) }}</td>
                                <td>{{ \App\CPU\translate($details->payment_method) ?? 'N/A' }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->end_time)->isFuture())
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Expired</span>
                                    @endif
                                </td>
                            </tr>

                        @endif
                    @endforeach
                </tbody>

            </table>
        </div>
 
      
        @if (count($data) === 0)
            <div class="text-center p-4">
                <img class="mb-3 w-120px" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif 
       

    </div>

@endsection

@push('script')
 <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
    function exportToExcel(tableId, filename = '') {
        debugger;
        let table = document.getElementById(tableId);
        let wb = XLSX.utils.table_to_book(table, {sheet:"Sheet1"});
        return XLSX.writeFile(wb, filename ? `${filename}.xlsx` : 'export.xlsx');
    }
</script>


<script>
    const fromInput = document.getElementById('from_date');
    const toInput = document.getElementById('to_date');

    fromInput.addEventListener('change', function () {
        const fromDate = new Date(this.value);
        if (!this.value) return;

        // Set minimum date for 'to_date' to 'from_date'
        toInput.min = this.value;

        // Set maximum date for 'to_date' to 90 days after 'from_date'
        const maxToDate = new Date(fromDate);
        maxToDate.setDate(maxToDate.getDate() + 90);

        // Format date as yyyy-mm-dd
        const yyyy = maxToDate.getFullYear();
        const mm = String(maxToDate.getMonth() + 1).padStart(2, '0');
        const dd = String(maxToDate.getDate()).padStart(2, '0');
        const maxDateStr = `${yyyy}-${mm}-${dd}`;

        // Also respect today's date limit
        const today = new Date().toISOString().split('T')[0];
        toInput.max = maxDateStr > today ? today : maxDateStr;

        // Clear previously selected "to_date" if it's out of new bounds
        if (toInput.value && (toInput.value < toInput.min || toInput.value > toInput.max)) {
            toInput.value = '';
        }
    });

    document.querySelector('form').addEventListener('submit', function (e) {
        const fromDate = new Date(fromInput.value);
        const toDate = new Date(toInput.value);

        if (!fromInput.value || !toInput.value) return;

        const diffTime = Math.abs(toDate - fromDate);
        const diffDays = diffTime / (1000 * 60 * 60 * 24);

        if (diffDays > 90) {
            e.preventDefault();
            toastr.error("Please select a date range of up to 90 days only.");
        }
    });
</script>
@endpush
