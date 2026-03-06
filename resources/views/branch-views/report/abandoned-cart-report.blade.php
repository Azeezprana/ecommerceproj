@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Abandoned Cart Report'))

@push('css_or_js')
<style>
    .table td, .table th {
        vertical-align: middle;
        padding: 0.75rem;
    }
    .table-striped tbody tr:nth-of-type(odd) {
        background-color: #f9f9f9;
    }
</style>
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img width="20" src="{{ asset('/public/assets/back-end/img/trendy.png') }}" alt="">
            {{ \App\CPU\translate('Abandoned Cart Report') }}
        </h2>
    </div>
    
    <!-- Filter Form -->
    <form method="GET" action="" class="mb-4">
        <div class="card card-body">
            <div class="row g-3 align-items-end">
            
                <div class="col-md-3">
                    <label for="from">From Date</label>
                    <input type="date" id="from" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label for="to">To Date</label>
                    <input type="date" id="to" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-3">
                    <label for="search">Search (Name / Email / Phone)</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="Search..." value="{{ $search }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="tio-filter-list"></i> Filter
                    </button>
                </div>
            </div>
            
        </div>
    </form>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger-subtle text-danger rounded-circle p-3">
                        <i class="tio-shopping-cart-outlined fs-4"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Total Abandoned Carts</h6>
                        <h5 class="mb-0">{{ $abandonedCarts->total() }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning-subtle text-warning rounded-circle p-3">
                        <i class="tio-dollar-outlined fs-4"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Total Cart Value</h6>
                        <h5 class="mb-0">
                            {{ \App\CPU\BackEndHelper::set_symbol($abandonedCarts->sum('cart_total')) }}
                        </h5>
                    </div>
                </div>
            </div>
        </div>
        @php
            $topCustomerGroup = $abandonedCarts->groupBy('customer_name')->sortByDesc(function ($group) {
                return $group->sum('cart_total');
            })->first();
            $topCustomer = $topCustomerGroup[0]->customer_name ?? 'N/A';
        @endphp
        <div class="col-md-4">
            <div class="card border shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info-subtle text-info rounded-circle p-3">
                        <i class="tio-user-outlined fs-4"></i>
                    </div>
                    <div>
                        <h6 class="mb-1">Top Customer</h6>
                        <h5 class="mb-0">{{ $topCustomer }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    

    <!-- Results Table -->
    <div class="card">
        <!-- Data Table Top -->
        <div class="px-3 py-4">
            <div class="row g-2 flex-grow-1">
                <div class="col-sm-8 col-md-6 col-lg-4">
                    <!-- Search -->
                    <form action="{{ url()->current() }}" method="GET">
                        <div class="input-group input-group-custom input-group-merge">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="tio-search"></i>
                                </div>
                            </div>
                            <input id="datatableSearch_" type="search" name="search" class="form-control"
                                placeholder="{{ \App\CPU\translate('Search_by_Name')}}" aria-label="Search by ID or name" value="{{ $search }}">
                            <button type="submit" class="btn btn--primary input-group-text">{{ \App\CPU\translate('Search')}}</button>
                        </div>
                    </form>
                    <!-- End Search -->
                </div>
                <div class="col-sm-4 col-md-6 col-lg-8 d-flex justify-content-end">
                    <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                        <i class="tio-download-to"></i>
                        {{\App\CPU\translate('export')}}
                        <i class="tio-chevron-down"></i>
                    </button>

                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ route('branch.report.abondoned-cart-export',['from' => $from, 'to' => $to, 'search' => $search]) }}">Excel</a></li>
                    </ul>
                </div>
            </div>
            <!-- End Row -->
        </div>
        <!-- End Data Table Top -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                    <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th>S.No.</th>
                            <th>Branch Name</th>
                            <th hidden>Cart ID</th>
                            <th>Customer</th>
                            <th>Email / Phone</th>
                            <th>Created At</th>
                            <th>Abandoned At</th>
                            <th>Products</th>
                            <th>Qty</th>
                            <th>Prices</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody class="align-middle">
                        @forelse($abandonedCarts as $index => $cart)
                            <tr>
                                <td><strong>{{ $abandonedCarts->firstItem() + $index }}</strong></td>
                                <td class="text-center">
                                    @if(isset($cart->BranchName))
                                        <span class="badge bg-success text-white">
                                            {{ str_replace('_', ' ', $cart->BranchName) }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">No Branch</span>
                                    @endif
                                </td>
                                <td class="text-primary" hidden>{{ $cart->cart_group_id }}</td>
                                <td>{{ $cart->customer_name }}</td>
                                <td>
                                    <div>{{ $cart->email }}</div>
                                    <div class="text-muted small">{{ $cart->phone }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success">
                                        {{ \Carbon\Carbon::parse($cart->cart_created)->format('d M, Y H:i') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-danger-subtle text-danger">
                                        {{ \Carbon\Carbon::parse($cart->cart_abandoned)->format('d M, Y H:i') }}
                                    </span>
                                </td>
                                <!--<td class="text-start">{{ $cart->product_names }}</td>-->
                                <td class="text-start"> 
                                    @foreach(explode(',', $cart->product_names) as $product)
                                      <div>{{ trim($product) }}</div>
                                    @endforeach 
                                </td>
                                <td>{{ $cart->quantities }}</td>
                                <td>{{ $cart->prices }}</td>
                                <td><strong>{{ \App\CPU\BackEndHelper::set_symbol($cart->cart_total) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-danger py-4">
                                    <i class="tio-info-outined"></i> No records found for the selected criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
    </div>
    

    <!-- Pagination -->
    <div class="d-flex justify-content-end mt-3">
        {!! $abandonedCarts->appends(request()->all())->links() !!}
    </div>

</div>
@endsection

@push('script_2')
@endpush
