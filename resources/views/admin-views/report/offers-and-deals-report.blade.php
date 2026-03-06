@extends('layouts.back-end.app')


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
                                        <h5 class="text-muted">{{ auth('admin')->user()->name }}</h5>
                                    </div>


                                </div>
                            </div>

                            <div class="col-lg-auto">
                                <div class="d-flex">
                                    <a class="btn btn-icon btn--primary rounded-circle"
                                        href="{{ route('admin.dashboard') }}">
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
                        <form action="{{ route('admin.report.offers-and-deals-report') }}" method="post">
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
                // ------------------------------------
                // COLUMN HEADERS (Dynamic)
                // ------------------------------------
                $columns = [];
        
                $translate = fn($text) => \App\CPU\translate($text);
        
                switch ($reportType) {
                    case 'happy_hours_deal':
                        $columns = $reportSelection === 'summary' ? [
                            'SL', 'Branch Name', 'Title', 'Start Date', 'End Date',
                            'Regular Qty', 'Offer Qty', 'Day', 'Orders', 'Sales',
                            'Avg.Order Value', 'Top Items Sold', 'Products'
                        ] : [
                            'SL', 'Branch Name', 'Title', 'Order ID', 'Start Date & Time',
                            'End Date & Time', 'Regular Qty', 'Offer Qty', 'Product Name',
                            'Discount Type', 'Discount', 'Sale Price Before Discount',
                            'Sale Price After Discount', 'Discount Value', 'Status'
                        ];
                        break;
        
                    case 'order_value_promo':
                        $columns = $reportSelection === 'summary' ? [
                            'SL', 'Branch Name', 'Order ID', 'Customer Name','Membership ID', 'Start Date',
                            'End Date', 'Order Value', 'Free Gift Item', 'Free Quantity',
                            'Removed Gift Item', 'Removed Qty', 'Payment Method',
                            'Order Status', 'Delivery Status'
                        ] : [
                            'SL', 'Branch Name', 'Order ID', 'Customer Name','Membership ID', 'Start Date',
                            'End Date', 'Product Name', 'Item Price', 'Discount',
                            'After Discount Value', 'Eligibility Order Value',
                            'Free Product Name', 'Free Qty', 'Order Limit',
                            'Promo Status', 'Payment Method', 'Delivery Status'
                        ];
                        break;
        
                    case 'coupons':
                        $columns = $reportSelection === 'summary' ? [
                            'SL', 'Branch Name', 'Coupon Code', 'Type', 'Start Date',
                            'End Date', 'Discount', 'Min Order Value', 'Redemptions',
                            'Sales', 'Status'
                        ] : [
                            'SL', 'Branch Name', 'Coupon Code', 'Order ID', 'Coupon Type',
                            'Customer','Membership ID', 'Limit for Users', 'Usage Count', 'Discount Bearer',
                            'Start Date', 'End Date', 'Discount', 'Min Order Value',
                            'Redemptions', 'Sales', 'Status'
                        ];
                        break;
        
                    case 'flash_deals':
                        $columns = $reportSelection === 'summary' ? [
                            'SL', 'Branch Name', 'Deal Name', 'Product Name', 'Start Date',
                            'End Date', 'Orders', 'Regular Qty', 'Offer Qty', 'Sale Price',
                            'Discount', 'Refunds', 'Net Sales'
                        ] : [
                            'SL', 'Branch Name', 'Deal Name', 'Product Name', 'Discount Type',
                            'Discount Value', 'Start Date', 'End Date', 'Regular Qty',
                            'Offer Qty', 'Total Orders', 'Total Customers',
                            'Total Before Discount', 'Discount', 'Total After Discount', 'Status'
                        ];
                        break;
        
                    case 'featured_deal':
                        $columns = $reportSelection === 'summary' ? [
                            'SL', 'Branch Name', 'Deal Name', 'Start Date', 'End Date',
                            'Regular Qty', 'Offer Qty', 'Product Name', 'Sale Price',
                            'Offer Price', 'Discount %', 'Total Orders'
                        ] : [
                            'SL', 'Branch Name', 'Deal Name', 'Customer Name','Membership ID', 'Start Date',
                            'End Date', 'Regular Qty', 'Offer Qty', 'Product Name', 'Quantity',
                            'Sale Price', 'Discount %', 'Total Before Discount',
                            'Discount Amount', 'Total After Discount', 'Payment Method', 'Status'
                        ];
                        break;
                }
            @endphp
        
            <table id="reportTable"
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead-light thead-50 text-capitalize">
                    <tr>
                        @foreach ($columns as $col)
                            <th>{{ $translate($col) }}</th>
                        @endforeach
                    </tr>
                </thead>
        
                <tbody>
        
                    @forelse ($data as $key => $details)
        
                        {{-- --------------------------------------------
                             UNIVERSAL CELL HELPERS
                        -------------------------------------------- --}}
                        @php
                            $badge = fn($branch) =>
                                $branch
                                ? "<span class='badge bg-success text-white'>" . e(str_replace('_', ' ', $branch)) . "</span>"
                                : "<span class='badge bg-danger text-white'>" . $translate('No Branch') . "</span>";
        
                            $fmtDate = fn($d) => \Carbon\Carbon::parse($d)->format('d-m-Y');
                            $fmtDT   = fn($d) => \Carbon\Carbon::parse($d)->format('d-m-Y H:i');
        
                            $money = fn($v) =>
                                \App\CPU\BackEndHelper::set_symbol(
                                    \App\CPU\BackEndHelper::usd_to_currency($v ?? 0)
                                );
                        @endphp
        
        
                        {{-- ====================================================
                             HAPPY HOURS (SUMMARY)
                        ==================================================== --}}
                        @if ($reportType === 'happy_hours_deal' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName ?? null) !!}</td>
                                <td>{{ $details->title }}</td>
                                <td>{{ $fmtDate($details->start_time) }}</td>
                                <td>{{ $fmtDate($details->end_time) }}</td>
                                <td>{{ number_format($details->regular_qty ?? 0, 2) }}</td>
                                <td>{{ number_format($details->offer_qty ?? 0, 2) }}</td>
                                <td>{{ $fmtDate($details->start_time) }}</td>
                                <td>{{ $details->unique_orders_count ?? 0 }}</td>
                                <td>{{ $money($details->sales_amount) }}</td>
                                <td>{{ $money($details->avg_order_value) }}</td>
                                <td>
                                    @php
                                        $tops = collect(explode(',', $details->all_products))
                                            ->map(fn($p) => trim($p))
                                            ->take(3);
                                    @endphp
                                    @foreach ($tops as $t)
                                        <div>{{ $t }}</div>
                                    @endforeach
                                </td>
                                <td>
                                    @foreach (explode(',', $details->all_products ?? '') as $prod)
                                        <div>{{ trim($prod) }}</div>
                                    @endforeach
                                </td>
                            </tr>
        
                        {{-- ====================================================
                             HAPPY HOURS (DETAIL)
                        ==================================================== --}}
                        @elseif ($reportType === 'happy_hours_deal' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName ?? null) !!}</td>
                                <td>{{ $details->title }}</td>
                                <td>{{ $details->order_id }}</td>
                                <td>{{ $fmtDT($details->start_time) }}</td>
                                <td>{{ $fmtDT($details->end_time) }}</td>
                                <td>{{ number_format($details->regular_qty, 2) }}</td>
                                <td>{{ number_format($details->offer_qty, 2) }}</td>
                                <td>{{ $details->name }}</td>
                                <td>{{ $details->discount_type }}</td>
                                <td>{{ $details->discount }} {{ $details->discount_type === 'percent' ? '%' : '' }}</td>
                                <td>{{ $money($details->unit_price + $details->tax) }}</td>
                                <td>{{ $money($details->after_discount_price) }}</td>
                                <td>{{ $money(($details->unit_price + $details->tax) - $details->after_discount_price) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->end_time)->isFuture())
                                        <span class="badge badge-success">{{ $translate('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $translate('Expired') }}</span>
                                    @endif
                                </td>
                            </tr>
        
                        {{-- ====================================================
                             ORDER VALUE PROMO (SUMMARY)
                        ==================================================== --}}
                        @elseif ($reportType === 'order_value_promo' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName ?? null) !!}</td>
                                <td>{{ $details->order_id }}</td>
                                <td>{{ ($details->f_name ?? '') . ' ' . ($details->l_name ?? '') }}</td>
                                <td>{{ ($details->prompt_membership_id ?? '') }}</td>
                                <td>{{ $fmtDate($details->start_time) }}</td>
                                <td>{{ $fmtDate($details->end_time) }}</td>
                                <td>{{ $money($details->order_amount) }}</td>
                                <td>
                                    @foreach (explode(',', $details->product_names ?? '') as $p)
                                        <div>{{ trim($p) }}</div>
                                    @endforeach
                                </td>
                                <td>{{ $details->promo_quantities }}</td>
                                <td>
                                    @foreach (explode(',', $details->deleted_product_names ?? '') as $p)
                                        <div>{{ trim($p) }}</div>
                                    @endforeach
                                </td>
                                <td>0</td>
                                <td>{{ $translate($details->payment_method) }}</td>
                                <td>{{ $translate($details->order_status) }}</td>
                                <td>{{ $translate($details->order_status) }}</td>
                            </tr>
        
                        {{-- ====================================================
                             ORDER VALUE PROMO (DETAIL)
                        ==================================================== --}}
                        @elseif ($reportType === 'order_value_promo' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName ?? null) !!}</td>
                                <td>{{ $details->order_id }}</td>
                                <td>{{ $details->f_name }} {{ $details->l_name }}</td>
                                <td>{{ ($details->prompt_membership_id ?? '') }}</td>
                                <td>{{ $fmtDate($details->start_time) }}</td>
                                <td>{{ $fmtDate($details->end_time) }}</td>
                                <td>{{ $details->product_name }}</td>
                                <td>{{ $money($details->unit_price + $details->tax) }}</td>
                                <td>{{ $details->discount }}</td>
                                <td>{{ $money(($details->unit_price + $details->tax) - $details->discount) }}</td>
                                <td>{{ $money($details->order_value ?? 0) }}</td>
                                <td>{!! implode('<br>', $details->promo_product_names ?? []) !!}</td>
                                <td>{{ $details->quantity }}</td>
                                <td>{{ $details->order_limit }}</td>
                                <td>{{ $details->Status ?? 'Applied' }}</td>
                                <td>{{ $translate($details->payment_method) }}</td>
                                <td>{{ $details->order_status }}</td>
                            </tr>
        
                        {{-- ----------------------------------------------------
                             COUPONS (SUMMARY)
                        ---------------------------------------------------- --}}
                        @elseif ($reportType === 'coupons' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName) !!}</td>
                                <td>{{ $details->code }}</td>
                                <td>{{ $translate($details->coupon_type) }}</td>
                                <td>{{ $fmtDate($details->start_date) }}</td>
                                <td>{{ $fmtDate($details->expire_date) }}</td>
                                <td>{{ $money($details->discount) }} {{ $details->discount_type === 'percent' ? '%' : '' }}</td>
                                <td>{{ $details->min_purchase }}</td>
                                <td>{{ $details->order_count }}</td>
                                <td>{{ number_format($details->order_amount, 2) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->expire_date)->isFuture())
                                        <span class="badge badge-success">{{ $translate('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $translate('Expired') }}</span>
                                    @endif
                                </td>
                            </tr>
        
                        @elseif ($reportType === 'coupons' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName) !!}</td>
                                <td>{{ $details->code }}</td>
                                <td>{{ $details->order_id }}</td>
                                <td>{{ $translate($details->coupon_type) }}</td>
                                <td>{{ $details->f_name }} {{ $details->l_name }}</td>
                                <td>{{ ($details->prompt_membership_id ?? '') }}</td>
                                <td>{{ $details->limit }}</td>
                                <td>{{ $details->limit }}</td>
                                <td>{{ $details->added_by }}</td>
                                <td>{{ $fmtDate($details->start_date) }}</td>
                                <td>{{ $fmtDate($details->expire_date) }}</td>
                                <td>{{ $money($details->discount) }}</td>
                                <td>{{ $details->min_purchase }}</td>
                                <td>1</td>
                                <td>{{ number_format($details->order_amount, 2) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->expire_date)->isFuture())
                                        <span class="badge badge-success">{{ $translate('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $translate('Expired') }}</span>
                                    @endif
                                </td>
                            </tr>
        
                        {{-- ----------------------------------------------------
                             FLASH DEALS
                        ---------------------------------------------------- --}}
                        @elseif ($reportType === 'flash_deals' && $reportSelection === 'summary')
                        
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName) !!}</td>
                                <td>{{ $details->deal_name }}</td>
                                <td>{{ $details->product_name }}</td>
                                <td>{{ $fmtDate($details->start_date) }}</td>
                                <td>{{ $fmtDate($details->end_date) }}</td>
                                <td>{{ $details->total_orders }}</td>
                                <td>{{ number_format($details->regular_qty, 2) }}</td>
                                <td>{{ number_format($details->offer_qty, 2) }}</td>
                                <td>{{ number_format($details->total_sales, 2) }}</td>
                                <td>{{ number_format($details->total_discount, 2) }}</td>
                                <td>0</td>
                                <td>{{ number_format($details->net_sales, 2) }}</td>
                            </tr>
        
                        @elseif ($reportType === 'flash_deals' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName) !!}</td>
                                <td>{{ $details->deal_name }}</td>
                                <td>{{ $details->product_name }}</td>
                                <td>{{ $details->discount_type }}</td>
                                <td>{{ $details->discount }}</td>
                                <td>{{ $fmtDate($details->start_date) }}</td>
                                <td>{{ $fmtDate($details->end_date) }}</td>
                                <td>{{ number_format($details->regular_qty, 2) }}</td>
                                <td>{{ number_format($details->offer_qty, 2) }}</td>
                                <td>{{ $details->total_orders }}</td>
                                <td>{{ $details->total_customers }}</td>
                                <td>{{ number_format($details->total_before_discount, 2) }}</td>
                                <td>{{ number_format($details->total_discount, 2) }}</td>
                                <td>{{ number_format($details->total_after_discount, 2) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->end_date)->isFuture())
                                        <span class="badge badge-success">{{ $translate('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $translate('Expired') }}</span>
                                    @endif
                                </td>
                            </tr>
        
                        {{-- ----------------------------------------------------
                             FEATURED DEAL
                        ---------------------------------------------------- --}}
                        @elseif ($reportType === 'featured_deal' && $reportSelection === 'summary')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName) !!}</td>
                                <td>{{ $details->deal_name }}</td>
                                <td>{{ $fmtDate($details->start_date) }}</td>
                                <td>{{ $fmtDate($details->end_date) }}</td>
                                <td>{{ number_format($details->regular_qty, 2) }}</td>
                                <td>{{ number_format($details->offer_qty, 2) }}</td>
                                <td>{{ $details->product_name }}</td>
                                <td>{{ number_format($details->sales_amount, 2) }}</td>
                                <td>{{ number_format($details->total_amount, 2) }}</td>
                                <td>{{ number_format($details->discount, 2) }}</td>
                                <td>{{ $details->unique_orders_count }}</td>
                            </tr>
        
                        @elseif ($reportType === 'featured_deal' && $reportSelection === 'detail')
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-center">{!! $badge($details->BranchName) !!}</td>
                                <td>{{ $details->deal_name }}</td>
                                <td>{{ $details->f_name }} {{ $details->l_name }}</td>
                                <td>{{ ($details->prompt_membership_id ?? '') }}</td>
                                <td>{{ $fmtDate($details->start_date) }}</td>
                                <td>{{ $fmtDate($details->end_date) }}</td>
                                <td>{{ number_format($details->regular_qty, 2) }}</td>
                                <td>{{ number_format($details->offer_qty, 2) }}</td>
                                <td>{{ $details->product_name }}</td>
                                <td>{{ $details->qty }}</td>
                                <td>{{ number_format($details->sales_amount, 2) }}</td>
                                <td>{{ number_format($details->discount, 2) }}</td>
                                <td>{{ number_format($details->total_amount, 2) }}</td>
                                <td>{{ number_format($details->total_discount, 2) }}</td>
                                <td>{{ number_format($details->net_amount, 2) }}</td>
                                <td>{{ $translate($details->payment_method) }}</td>
                                <td>
                                    @if (\Carbon\Carbon::parse($details->end_date)->isFuture())
                                        <span class="badge badge-success">{{ $translate('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ $translate('Expired') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
        
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) }}" class="text-center p-4">
                                <img class="mb-3 w-120px"
                                    src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                                    alt="No Data">
                                <p class="mb-0">{{ $translate('No data to show') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
        
            </table>
        
        </div>

       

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
