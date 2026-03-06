@extends('layouts.back-end.app')


@section('title', \App\CPU\translate('Collect Cash-In-Hand Report'))

@push('css_or_js')

@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                  <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Collect Cash-In-Hand Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Collect Cash-In-Hand ') }}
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
                        <form action="{{ route('admin.report.collect-cash-in-hand-report') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-2 d-flex">
                                        <label for="exampleInputEmail1"
                                            class="title-color">{{ \App\CPU\translate('Show data by date range') }}</label>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <?php
                                   $branch_id=session()->get('admin_branch_id');
                                    $delivery_man = \App\Model\DeliveryMan::where('is_active', 1)
                                    ->when($branch_id!='all', function ($q) use($branch_id){
                                                     $q->where(['branch_id'=> $branch_id]);
                                    })->get();
                                    ?>
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                        name="delivery_man_id" id="delivery_man_id">
                                        <option value="0" selected disabled>---{{ \App\CPU\translate('Select') }}---
                                        </option>
                                        <option value="all" {{ $delivery_man_id == 'all' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('all') }}
                                        </option>
                                        @foreach ($delivery_man as $dm)
                                            <option value="{{ $dm['id'] }}"
                                                {{ $dm['id'] == $delivery_man_id ? 'selected' : '' }}>
                                                {{ $dm['f_name'] }}{{ ' ' }}{{ $dm['l_name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                
                                <div class="col-sm-6 col-lg-3">
                                    <div class="mb-3">
                                        <input type="date" value="{{ $from }}" name="from" id="from_date"
                                            class="form-control" required>

                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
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
                                href="{{ route('admin.report.collect-cash-in-hand-report-export', ['from' => $from, 'to' => $to, 'delivery_man_id' => $delivery_man_id]) }}">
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
                        <th>{{ \App\CPU\translate('DeliveryMan Info') }}</th>
                        <th>{{ \App\CPU\translate('user_type') }}</th>
                        <th>{{ \App\CPU\translate('transaction_id') }}</th>
                        <th>{{ \App\CPU\translate('debit') }}</th>
                        <th>{{ \App\CPU\translate('credit') }}</th>
                        <th>{{ \App\CPU\translate('transaction_type') }}</th>
                        <th>{{ \App\CPU\translate('created_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $key => $details)
                        <tr>
                            <td>
                                {{ $data->firstItem() + $key }}
                            </td>
                            <td>

                                <div
                                    class="badge badge-soft-primary">{{ App\Model\DeliveryMan::where('id',$details->delivery_man_id)->first()->f_name }}{{ ' ' }}
                                    {{ App\Model\DeliveryMan::where('id',$details->delivery_man_id)->first()->l_name }}
                                    </br>
                                    </div>
                                    
                                    <div class="badge badge-soft-primary">{{App\Model\DeliveryMan::where('id',$details->delivery_man_id)->first()->phone}}</div>


                            </td>
                            <td>
                                {{ $details->user_type }}
                            </td>
                            <td>
                                 {{ $details->transaction_id }}
                            </td>
                            <td>
                               {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details->debit))}}
                            </td>
                            <td>
                                {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($details->credit))}}
                            </td>
                            <td>
                                {{ $details->transaction_type }}
                            </td>
                            <td>
                                <div>{{date('d M Y',strtotime($details->created_at))}},</div>
                                <div>{{ date("h:i A",strtotime($details->created_at)) }}</div>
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
