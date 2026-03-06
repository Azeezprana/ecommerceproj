@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('KPI Dashboard'))

@push('css_or_js')
<style>
    .stat-card {
        background: white;
        border: 1px solid #D9E7EF;
        border-radius: 12px;
        box-shadow: 0px 0px 4px rgba(0, 0, 0, 0.1);
        padding: 20px;
        display: flex;
        align-items: center;
        height: 100%;
        width: 100%;
    }
    
    .stat-icon {
        min-width: 60px;
        min-height: 60px;
        padding: 10px;
        background: #F7F7F7;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-content {
        display: flex;
        flex-direction: column;
        justify-content: center;
        margin-left: 15px;
        flex-grow: 1;
        min-width: 0;
    }
    
    .stat-title {
        color: #5B6789;
        font-size: 14px;
        font-weight: 500;
        line-height: 24px;
    }
    
    .stat-value {
        color: #334257;
        font-size: 20px;
        font-weight: 600;
        line-height: 32px;
    }
    
    /* Tablet screens */
    @media (max-width: 768px) {
        .stat-card {
            flex-direction: column;
            align-items: flex-start;
            padding: 16px;
        }
    
        .stat-content {
            margin-left: 0;
            margin-top: 10px;
        }
    
        .stat-title {
            font-size: 13px;
        }
    
        .stat-value {
            font-size: 18px;
        }
    }
    
    /* Mobile screens */
    @media (max-width: 480px) {
        .stat-icon {
            width: 50px;
            height: 50px;
            padding: 8px;
        }
    
        .stat-title {
            font-size: 12px;
        }
    
        .stat-value {
            font-size: 16px;
        }
    }

    
    .dashboard-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap; /* allow wrapping on small screens */
        gap: 10px;
    }
    
    .header-title h2 {
        font-size: 24px;
        font-weight: 600;
        margin: 0;
        color: #334257;
    }
    
    .header-title p {
        font-size: 14px;
        color: #6c757d;
        margin: 0;
    }
    
    .header-filters {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .filter-btn {
        background-color: #f0f4f8;
        border: none;
        border-radius: 8px;
        /*padding: 8px 16px;*/
        padding: 12px 24px;
        font-size: 14px;
        color: #334257;
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    .filter-btn.active {
        background-color: #334257;
        color: white;
    }
    
    /*.filter-date-picker {*/
    /*    display: flex;*/
    /*    align-items: center;*/
    /*    gap: 5px;*/
        /*padding: 8px 12px;*/
    /*    padding: 2px 10px;*/
    /*    background-color: #f0f4f8;*/
    /*    border-radius: 8px;*/
    /*    cursor: pointer;*/
    /*}*/
    
    /* Flatpickr replaces original input with this one */
    .custom-flatpickr-alt {
        width: 100%;
        min-width: 220px;
        background: transparent;
        border: none;
        font-size: 14px;
        color: #334257;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        padding: 4px 0;
        cursor: pointer;
    }
    
    .filter-date-picker {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0px 12px;
        background-color: #f0f4f8;
        border-radius: 8px;
        min-width: 250px;
        max-width: 100%;
        flex: 1 1 auto;
    }
    
    .custom-flatpickr-alt {
        max-width: 300px;
    }
    
    .custom-flatpickr-alt:hover {
        overflow: visible;
        white-space: normal;
        background: #fff3;
    }
    
    
    /* Tablet (≤ 768px) */
    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            align-items: flex-start;
        }
    
        .header-filters {
            justify-content: flex-start;
            width: 100%;
            flex-wrap: wrap;
        }
    
        .filter-btn, .filter-date-picker {
            flex: 1 1 auto;
            text-align: center;
            min-width: 100px;
        }
    
        .header-title h2 {
            font-size: 20px;
        }
    
        .header-title p {
            font-size: 13px;
        }
    }
    
    /* Mobile (≤ 480px) */
    @media (max-width: 480px) {
        .header-filters {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
            width: 100%;
        }
    
        .filter-btn, .filter-date-picker {
            width: 100%;
        }
    
        .header-title h2 {
            font-size: 18px;
        }
    
        .header-title p {
            font-size: 12px;
        }
    }

    
    
    .dashboard-metric-card {
        border: none;
        border-radius: 16px;
        padding: 20px;
        height: 100%;
    }

    .dashboard-metric-card .info-label {
        font-size: 14px;
        color: #334257;
        font-weight: 500;
        margin-bottom: 4px;
    }

    .dashboard-metric-card .info-value {
        font-size: 20px;
        font-weight: 700;
        color: #1b2e4b;
        margin: 0;
    }

    .dashboard-metric-card .icon-wrapper {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .metric-bg-pink { background-color: #ffe6e6; }
    .metric-bg-orange { background-color: #fff2db; }
    .metric-bg-green { background-color: #dbf9e1; }
    .metric-bg-purple { background-color: #f0eaff; }

    .icon-pink { background-color: #ff4d6d; }
    .icon-orange { background-color: #ff9f43; }
    .icon-green { background-color: #28c76f; }
    .icon-purple { background-color: #9f6fff; }

    .icon-wrapper img {
        width: 20px;
        height: 20px;
    }

    @media (max-width: 768px) {
        .dashboard-metric-card .d-flex {
            /*flex-direction: row-reverse;*/
            justify-content: flex-start;
            gap: 10px;
        }

        .dashboard-metric-card .info-value {
            font-size: 18px;
        }

        .dashboard-metric-card .info-label {
            font-size: 13px;
        }

        .dashboard-metric-card .icon-wrapper {
            width: 35px;
            height: 35px;
        }
    }
    
    .Chart-card {
        padding: 20px;
        border-radius: 16px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        background-color: #fff;
        height: 100%;
    }

    .Chart-card h6 {
        font-weight: 600;
        font-size: 16px;
        margin-bottom: 10px;
    }

    .dropdown-toggle {
        background: none;
        border: none;
        font-size: 20px;
        cursor: pointer;
    }

    .dropdown-menu {
        font-size: 14px;
    }

    @media (max-width: 767px) {
        .Chart-card {
            margin-bottom: 15px;
        }
    }

    #areaAnalytics th, #areaAnalytics td {
        white-space: nowrap;
        padding: 8px 12px;
    }

    #areaAnalytics tbody tr:hover {
        background-color: #f9f9f9;
    }
    
    
    .sale-Chart-card {
        height: 100%;
    }

    .sale-Chart-card .card-body {
        padding: 1.5rem;
    }

    .chart-heading {
        font-size: 1.1rem;
        font-weight: 600;
        color: #374151;
    }

    .chart-value {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    @media (max-width: 575.98px) {
        .chart-value {
            font-size: 1.6rem;
        }
    }
    
    
    
    .highcharts-figure,
        .highcharts-data-table table {
            /*min-width: 310px;*/
            /*max-width: 800px;*/
            /*margin: 1em auto;*/
        }

        .highcharts-data-table table {
            font-family: Verdana, sans-serif;
            border-collapse: collapse;
            border: 1px solid #ebebeb;
            margin: 10px auto;
            text-align: center;
            width: 100%;
            max-width: 500px;
        }

        .highcharts-data-table caption {
            padding: 1em 0;
            font-size: 1.2em;
            color: #555;
        }

        .highcharts-data-table th {
            font-weight: 600;
            padding: 0.5em;
        }

        .highcharts-data-table td,
        .highcharts-data-table th,
        .highcharts-data-table caption {
            padding: 0.5em;
        }

        .highcharts-data-table thead tr,
        .highcharts-data-table tbody tr:nth-child(even) {
            background: #f8f8f8;
        }

        .highcharts-data-table tr:hover {
            background: #f1f7ff;
        }

        .highcharts-description {
            margin: 0.3rem 10px;
        }
        
        #container {
            height: 400px;
        }
        
        @media (max-width: 768px) {
            .Chart-card {
                padding: 12px;
            }
        
            .highcharts-description {
                font-size: 13px;
            }
        
            .highcharts-figure {
                padding: 0;
                margin: 0 auto;
                width: 100%;
            }
        
            .highcharts-data-table table {
                font-size: 12px;
                max-width: 100%;
            }
        
            #container {
                height: 320px;
                width: 100% !important;
            }
        }
        
        @media (max-width: 480px) {
            .Chart-card {
                padding: 10px;
            }
        
            .highcharts-description {
                font-size: 12px;
            }
        
            #container {
                height: 280px;
                width: 100% !important;
            }
        }

</style>
@endpush

@section('content')
    <div class="content container-fluid">

        <!-- Page Title -->
        <!--<div class="mb-3">-->
        <!--    <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">-->
        <!--          <img width="20" src="{{ asset('/public/assets/back-end/img/trendy.png') }}" alt="">-->
        <!--        KPI Dashboard-->
        <!--    </h2>-->
        <!--</div>-->
        
        <!-- End Page Title -->
        @if(isset($status) && $status == 0)
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3"> <!-- Use Bootstrap's row for responsive grid -->
                    
                    <div class="col-12 col-md-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center w-100">
                                <div class="stat-icon">
                                    <img width="40" src="{{ asset('/public/assets/back-end/img/total_sales.png') }}" alt="Icon">
                                </div>
                                <div class="stat-content">
                                    <div class="stat-title">YTD Sales Value</div>
                                    <div class="stat-value">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($yearly_sales ?? 0))}}</div>
                                </div>
                                <div class="stat-icon ms-auto" style="background: white;">
                                    <a href="{{ route('branch.report.kpi-index', ['from' => date('Y') . '-01-01', 'to' => date('Y-m-d'), 'type' => 'yearly_statistics', 'date_type' => 'this_year','status'=>1]) }}">
                                        <img width="30" src="{{ asset('/public/assets/back-end/img/external_link.png') }}" alt="Arrow">
                                    </a>

                                </div>
                            </div>
                        </div>
                    </div>
        
                    <div class="col-12 col-md-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center w-100">
                                <div class="stat-icon">
                                    <img width="40" src="{{ asset('/public/assets/back-end/img/sales_balance.png') }}" alt="Icon">
                                </div>
                                <div class="stat-content">
                                    <div class="stat-title">MTD Sales Value</div>
                                    <div class="stat-value">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($mothly_sales ?? 0))}}</div>
                                </div>
                                <div class="stat-icon ms-auto" style="background: white;">
                                    <a href="{{ route('branch.report.kpi-index', ['from' => date('Y-m') . '-01', 'to' => date('Y-m-d'), 'type' => 'monthly_statistics', 'date_type' => 'this_month','status'=>1]) }}"><img width="30" src="{{ asset('/public/assets/back-end/img/external_link.png') }}" alt="Arrow"></a>
                                </div>
                            </div>
                        </div>
                    </div>
        
                </div>
            </div>
        </div>
        @endif

        
        <div class="dashboard-header mb-3">
            
            <div style="display: flex; align-items: center; justify-content: space-between;">
            @if(isset($status) && $status == 1)
            <!-- Back Button -->
            <div style="display: inline-flex; align-items: center; padding: 12px 10px; background: #fff; border-radius: 8px; border: 1px solid #D9E7EF;">
                <a href="{{ url()->previous() }}" style="display: flex; align-items: center; text-decoration: none;">
                    <img width="18" src="{{ asset('/public/assets/back-end/img/back.png') }}" alt="Back">
                </a>
            </div>
            @endif
            <!-- Header Text -->
            <div class="header-title" style="margin-left: 20px;">
                @if(isset($status) && $status == 0)
                <h2 style="margin: 0; font-size: 20px;">Overall Statistics</h2>
                <p style="margin: 4px 0 0; color: #6c757d;">Sales Analytics</p>
                @else
                <h2 style="margin: 0; font-size: 20px;">
                    @if($type == 'yearly_statistics')
                    YTD 
                    @elseif($type == 'monthly_statistics')
                    MTD 
                    @elseif($type == 'today_statistics')
                    Today 
                    @else
                    Custom 
                    @endif
                    Overall Statistics
                </h2>
                <p style="margin: 4px 0 0; color: #6c757d;">
                    @if(isset($from) && isset($to))
                        {{ date('d M Y', strtotime($from)) . ' To ' . date('d M Y', strtotime($to)) }}
                    @else
                        Overall Statistics
                    @endif
                </p>
                @endif
            </div>
            
        </div>

          <div class="header-filters">
            <a href="{{ route('branch.report.kpi-index', ['from' => date('Y-m-d'), 'to' => date('Y-m-d'), 'type' => 'today_statistics', 'date_type' => 'today','status'=>1]) }}" class="filter-btn {{ $type == 'today_statistics' ? 'active' : '' }}">TODAY</a>
            <a href="{{ route('branch.report.kpi-index', ['from' => date('Y-m') . '-01', 'to' => date('Y-m-d'), 'type' => 'monthly_statistics', 'date_type' => 'this_month','status'=>1]) }}" class="filter-btn {{ $type == 'monthly_statistics' ? 'active' : '' }}">MTD</a>
            <a href="{{ route('branch.report.kpi-index', ['from' => date('Y') . '-01-01', 'to' => date('Y-m-d'), 'type' => 'yearly_statistics', 'date_type' => 'this_year','status'=>1]) }}" class="filter-btn {{ $type == 'yearly_statistics' ? 'active' : '' }}">YTD</a>
            <div class="filter-date-picker">
              <img width="20" src="{{ asset('/public/assets/back-end/img/calendar.png') }}" alt="Calendar Icon" />
              <input id="dateRangePicker" type="text" placeholder="Select dates" readOnly hidden />
            </div>
          </div>
        </div>

        
        <div class="card mb-3">
            <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-3 col-sm-6 col-12">
                            <div class="card card-body h-100 dashboard-metric-card metric-bg-pink">
                                <div class="d-flex gap-2 justify-content-between align-items-center">
                                    <div class="d-flex flex-column align-items-start">
                                        <span class="info-label">Total Sales Value</span>
                                        <h3 class="info-value">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($totalSales ?? 0))}}</h3>
                                    </div>
                                    <div class="icon-wrapper icon-pink">
                                        <img src="{{ asset('/public/assets/back-end/img/substract.png') }}" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                    
                        <div class="col-md-3 col-sm-6 col-12">
                            <div class="card card-body h-100 dashboard-metric-card metric-bg-orange">
                                <div class="d-flex gap-2 justify-content-between align-items-center">
                                    <div class="d-flex flex-column align-items-start">
                                        <span class="info-label">{{ \App\CPU\translate('Total Orders') }}</span>
                                        <h3 class="info-value">{{ $totalOrders ?? 0 }}</h3>
                                    </div>
                                    <div class="icon-wrapper icon-orange">
                                        <img src="{{ asset('/public/assets/back-end/img/order_completed.png') }}" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                    
                        <div class="col-md-3 col-sm-6 col-12">
                            <div class="card card-body h-100 dashboard-metric-card metric-bg-green">
                                <div class="d-flex gap-2 justify-content-between align-items-center">
                                    <div class="d-flex flex-column align-items-start">
                                        <span class="info-label">Average Bill Value</span>
                                        <h3 class="info-value">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($averageOrderValue ?? 0))}}</h3>
                                    </div>
                                    <div class="icon-wrapper icon-green">
                                        <img src="{{ asset('/public/assets/back-end/img/bill.png') }}" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                    
                        <div class="col-md-3 col-sm-6 col-12">
                            <div class="card card-body h-100 dashboard-metric-card metric-bg-purple">
                                <div class="d-flex gap-2 justify-content-between align-items-center">
                                    <div class="d-flex flex-column align-items-start">
                                        <span class="info-label">Avg Products Order</span>
                                        <h3 class="info-value">{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($averageProductsPerOrder ?? 0))}}</h3>
                                    </div>
                                    <div class="icon-wrapper icon-purple">
                                        <img src="{{ asset('/public/assets/back-end/img/get_cash.png') }}" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <!-- Chart Section -->
                        <div class="{{ (isset($status) && $status == 0) ? 'col-lg-6 col-md-6 col-sm-12' : 'col-lg-12 col-md-12 col-sm-12'  }}">
                            <div class="card Chart-card">
                                <figure class="highcharts-figure">
                                    <h2 class="chart-heading mb-2">
                                        Total Sales Across All Areas <span class="text-xs"></span>
                                    </h2>
                                    <div id="container"></div>
                                    <p class="highcharts-description" hidden>
                                        Chart showing use of rotated axis labels and data labels. This can be a
                                        way to include more labels in the chart, but note that more labels can
                                        sometimes make charts harder to read.
                                    </p>
                                </figure> 
                            </div>
                        </div>
                        
                        
                    
                        <!-- Table Section -->
                        <div class="{{ (isset($status) && $status == 0) ? 'col-lg-6 col-md-6 col-sm-12' : 'col-lg-12 col-md-12 col-sm-12'  }}">
                            <div class="card Chart-card">
                                <h6>Area’s Analytics</h6>
                                <div class="table-responsive">
                                    <table id="datatable"
                                        class="table table-hover table-borderless table-thead-bordered table-nowrap card-table display"
                                        style="text-align: {{Session::get('direction') === 'rtl' ? 'right' : 'left'}};">
                                        <thead class="thead-light thead-50 text-capitalize">
                                            <tr>
                                                <th>Name</th>
                                                <th>Sales</th>
                                                <th>Orders</th>
                                                <th>Avg Bill Value</th>
                                                <!--<th>AOV</th>-->
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($avg_daily_orderes_by_emirate_area_analytics as $row)
                                                <tr>
                                                    <td>{{ $row->Emirates }}</td>
                                                    <td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($row->Sales ?? 0))}}</td>
                                                    <td>{{ $row->Orders }}</td>
                                                    <td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($row->AvgBillValue ?? 0))}}</td>
                                                    <!--<td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($row->AvgBillValue ?? 0))}}</td>-->
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                        
                   
                        
                        
                    <div class="row g-3 mb-3">
                    <!-- AOV Card -->
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <div class="card sale-Chart-card h-100">
                            <div class="bg-white p-4 rounded-3 shadow-sm h-100 d-flex flex-column justify-content-between">
                                <h2 class="chart-heading mb-2">
                                    Average Order Value <span class="text-xs"></span>
                                </h2>
                                <p class="chart-value text-primary">
                                    {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($averageOrderValue ?? 0))}}
                                </p>
                                <div id="orderValueHighChart" style="height: 300px;"></div>
                            </div>
                        </div>
                    </div>
                
                    <!-- Avg Products Card -->
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <div class="card sale-Chart-card h-100">
                            <div class="bg-white p-4 rounded-3 shadow-sm h-100 d-flex flex-column justify-content-between">
                                <h2 class="chart-heading mb-2">
                                    Average Products Per Order <span class="text-xs"></span>
                                </h2>
                                <p class="chart-value text-warning">
                                   {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($averageProductsPerOrder ?? 0))}} 
                                </p>
                                <div id="productsPerOrderHighChart" style="height: 300px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                     
                     
                     
                     
                        
                    <div class="row" style="display: flex; gap: 2rem; flex-wrap: wrap;">
                        <div class="card card-body h-100 justify-content-center">
                            <div class="flex justify-between items-center mb-4">
                                
                    
                                <form method="GET" action="{{ route('branch.report.kpi-index') }}" class="row align-items-center">
                                    {{-- Location Dropdown --}}
                                     <div class="col-md-4 mb-2 mb-md-0">
                                         <h2 class="text-lg font-semibold">
                                            Top Ordering Customers 
                                        </h2>
                                     </div>
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <select name="location" onchange="this.form.submit()" class="form-control form-control-sm">
                                            @foreach($locations as $location)
                                                <option value="{{ $location }}" {{ $selectedLocation == $location ? 'selected' : '' }}>
                                                    {{ $location }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                    
                                    {{-- Time Frame Filter --}}
                                    <div class="col-md-4 d-flex justify-content-md-end">
                                        @php
                                            $timeFrames = ['year' => 'this_year', 'month' => 'this_month', 'week' => 'this_week'];
                                        @endphp
                                        <ul class="option-select-btn d-flex list-unstyled mb-0">
                                            @foreach($timeFrames as $key => $label)
                                                <li class="me-2">
                                                    <label class="cursor-pointer">
                                                        <input type="radio" name="statistics2" hidden
                                                            {{ $timeFrame === $key ? 'checked' : '' }}
                                                            onclick="document.getElementById('time_frame_input').value='{{ $key }}'; this.form.submit();">
                                                        <span class="px-3 py-1 rounded {{ $timeFrame === $key ? 'bg-primary text-white' : 'bg-light text-dark' }}">
                                                            {{ \App\CPU\translate($label) }}
                                                        </span>
                                                    </label>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                    
                                    {{-- Hidden Input --}}
                                    <input type="hidden" name="time_frame" id="time_frame_input" value="{{ $timeFrame }}">
                                </form>
                            </div>
                    
                            <div class="table-responsive">
                                <table id="datatable" class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                    <thead class="thead-light thead-50 text-capitalize">
                                        <tr>
                                            <th class="text-center">Customer Name</th>
                                            <th class="text-center">Location</th>
                                            <th class="text-center">Amount</th>
                                            <th class="text-center">Orders</th>
                                            <th class="text-center">Avg Order Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($customers as $customer)
                                            <tr>
                                                <td class="text-left p-2 text-blue-600">{{ $customer['name'] ?? '' }}</td>
                                                <td class="text-center p-2 text-blue-600">{{ $customer['location'] ?? '' }}</td>
                                                <td class="text-center p-2">{{ number_format($customer['amount']) }}</td>
                                                <td class="text-center p-2">{{ $customer['orders'] }}</td>
                                                <td class="text-center p-2">{{ number_format($customer['aov'], 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center p-4 text-gray-500">No customers found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>


                          


                        
                            
                        
                       
     
                   
                    
                
                    

                   
                   
                
            </div>
        </div>

    </div>
@endsection
@push('script_2')
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <!-- Flatpickr JS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    {{-- Highcharts scripts --}}
    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/modules/exporting.js"></script>
    <script src="https://code.highcharts.com/modules/export-data.js"></script>
    <script src="https://code.highcharts.com/modules/accessibility.js"></script>
    
   <script>
    const chartData = @json($areachartData);

    const gradients = [
        ['#1B9834', '#5B86E5']
    ];

    const gradientData = chartData.map((item, index) => {
        const [startColor, endColor] = gradients[index % gradients.length];
        return {
            name: item.name || item[0],
            y: item.y || item[1],
            color: {
                linearGradient: { x1: 0, y1: 0, x2: 1, y2: 0 }, // Horizontal gradient
                stops: [
                    [0, startColor],
                    [1, endColor]
                ]
            }
        };
    });

    Highcharts.chart('container', {
        chart: {
            type: 'bar',
            backgroundColor: '#fff',
            style: {
                fontFamily: "'Segoe UI', sans-serif"
            },
            animation: {
                duration: 1000
            }
        },
        title: null, // no title
        xAxis: {
            type: 'category',
            lineColor: '#ccc',
            tickColor: '#ccc',
            labels: {
                style: {
                    fontSize: '12px',
                    color: '#555'
                }
            }
        },
        yAxis: {
            min: 0,
            gridLineColor: '#e6e6e6',
            title: {
                text: 'Sales (AED)',
                style: {
                    color: '#666',
                    fontSize: '13px'
                }
            },
            labels: {
                style: {
                    color: '#555'
                }
            }
        },
        tooltip: {
            backgroundColor: '#fff',
            borderColor: '#ccc',
            borderRadius: 8,
            shadow: true,
            style: {
                color: '#333',
                fontSize: '13px'
            },
            pointFormat: '<b>{point.y:.2f} AED</b>'
        },
        legend: {
            enabled: false
        },
        plotOptions: {
            series: {
                borderRadius: 5,
                pointPadding: 0.15,
                groupPadding: 0.1,
                shadow: {
                    color: 'rgba(0, 0, 0, 0.1)',
                    width: 2,
                    offsetX: 1,
                    offsetY: 1
                },
                dataLabels: {
                    enabled: true,
                    color: '#ffffff',
                    align: 'right',
                    inside: true,
                    style: {
                        fontSize: '11px',
                        fontWeight: 'bold',
                        textOutline: 'none'
                    }
                }
            }
        },
        series: [{
            name: 'Sales',
            colorByPoint: false,
            data: gradientData
        }]
    });
</script>





    
<!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    
    
    <!-- Page level plugins -->
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.js"></script>

    <!-- FileSaver.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
    <script>
       
    
        // Initialize DataTable
        $(document).ready(function () {
            $('#areaAnalytics').DataTable({
                "lengthMenu": [5, 10, 15, 20, 25],
                "pageLength": 5,
                "language": {
                    "lengthMenu": "Show _MENU_ entries per page"
                }
            });
        });
    </script>
    
    <script>
    const branches = @json($branches);
    const productsPerOrderData = @json($productsPerOrderData);
    const avg_order_branches = @json($avg_order_branches);
    const orderValueData = @json($orderValueData);

    // Gradient color generators
    const gradientGreen = {
        linearGradient: { x1: 0, y1: 0, x2: 1, y2: 0 },
        stops: [
            [0, '#10b981'],  // emerald-500
            [1, '#064e3b']   // emerald-900
        ]
    };

    const gradientAmber = {
        linearGradient: { x1: 0, y1: 0, x2: 1, y2: 0 },
        stops: [
            [0, '#fbbf24'],  // amber-400
            [1, '#78350f']   // amber-900
        ]
    };

    // AOV Chart
    Highcharts.chart('orderValueHighChart', {
        chart: {
            type: 'bar',
            backgroundColor: 'transparent',
            style: {
                fontFamily: 'Inter, sans-serif'
            }
        },
        title: { text: null },
        xAxis: {
            categories: avg_order_branches,
            title: { text: null },
            labels: { style: { color: '#374151' } }
        },
        yAxis: {
            min: 0,
            title: {
                text: 'Order Value',
                align: 'high',
                style: { color: '#4b5563' }
            },
            labels: {
                style: { color: '#6b7280' }
            }
        },
        tooltip: {
            pointFormat: '<b>{point.y}</b>'
        },
        plotOptions: {
            bar: {
                borderRadius: 6,
                dataLabels: {
                    enabled: true,
                    format: '{point.y}',
                    style: { color: '#111827' }
                }
            }
        },
        legend: { enabled: false },
        credits: { enabled: false },
        series: [{
            name: 'Order Value',
            data: orderValueData,
            color: gradientGreen
        }]
    });

    // Products Per Order Chart
    Highcharts.chart('productsPerOrderHighChart', {
        chart: {
            type: 'bar',
            backgroundColor: 'transparent',
            style: {
                fontFamily: 'Inter, sans-serif'
            }
        },
        title: { text: null },
        xAxis: {
            categories: branches,
            title: { text: null },
            labels: { style: { color: '#374151' } }
        },
        yAxis: {
            min: 0,
            title: {
                text: 'Products Per Order',
                align: 'high',
                style: { color: '#4b5563' }
            },
            labels: {
                style: { color: '#6b7280' }
            }
        },
        tooltip: {
            pointFormat: '<b>{point.y}</b> products'
        },
        plotOptions: {
            bar: {
                borderRadius: 6,
                dataLabels: {
                    enabled: true,
                    format: '{point.y}',
                    style: { color: '#111827' }
                }
            }
        },
        legend: { enabled: false },
        credits: { enabled: false },
        series: [{
            name: 'Products Per Order',
            data: productsPerOrderData,
            color: gradientAmber
        }]
    });
</script>


<script>
    document.addEventListener("DOMContentLoaded", function () {
        const urlParams = new URLSearchParams(window.location.search);
        const fromDate = urlParams.get('from');
        const toDate = urlParams.get('to');
        const defaultDates = fromDate && toDate ? [fromDate, toDate] : [];
    
        flatpickr("#dateRangePicker", {
            mode: "range",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d M Y",
            maxDate: "today",
            defaultDate: defaultDates,
            allowInput: true, // Optional, helps with full display
            onReady: function(selectedDates, dateStr, instance) {
                // Ensure the generated altInput gets full width
                instance.altInput.classList.add('custom-flatpickr-alt');
                instance.altInput.readOnly = true;
            },
            onChange: function (selectedDates) {
                if (selectedDates.length === 2) {
                    const formatDate = (date) => {
                        const year = date.getFullYear();
                        const month = String(date.getMonth() + 1).padStart(2, '0');
                        const day = String(date.getDate()).padStart(2, '0');
                        return `${year}-${month}-${day}`;
                    };
    
                    const from = formatDate(selectedDates[0]);
                    const to = formatDate(selectedDates[1]);
    
                    const url = `{{ url('branch/report/kpi-index') }}?from=${from}&to=${to}&type=custom_statistics&date_type=custom_date&status=1`;
                    window.location.href = url;
                }
            }
        });
    });

</script>




@endpush
