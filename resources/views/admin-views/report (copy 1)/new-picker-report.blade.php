@extends('layouts.back-end.app')


@section('title', \App\CPU\translate('Picker Report'))

@push('css_or_js')
@endpush

@section('content')

    <div class="content container-fluid">

        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/order_report.png') }}" alt="">
                {{ \App\CPU\translate('Picker Report') }}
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
                                    <h1 class="page-header-title">{{ \App\CPU\translate('Picker ') }}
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
                        <form action="{{ route('admin.report.picker-report') }}" method="post">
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
                                    $picker_man = \App\Model\PickerMan::where('is_active', 1)
                                    ->when($branch_id!='all', function ($q) use($branch_id){
                                            $q->where(['branch_id'=> $branch_id]);
                                    })->get();
                                    ?>
                                    <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                        name="picker_id" id="picker_id">
                                        <option value="0" selected disabled>---{{ \App\CPU\translate('Select') }}---
                                        </option>
                                        <option value="all" {{ $picker_id == 'all' ? 'selected' : '' }}>
                                            {{ \App\CPU\translate('all') }}
                                        </option>
                                        @foreach ($picker_man as $picker)
                                            <option value="{{ $picker['id'] }}"
                                                {{ $picker['id'] == $picker_id ? 'selected' : '' }}>
                                                {{ $picker['f_name'] }}{{ ' ' }}{{ $picker['l_name'] }}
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


                        <div class="col-md-12 pt-4">
                            <div class="report--data">
                                <div class="row g-3">
                                    <div class="col-sm-4">
                                        <div class="order--card h-100">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6
                                                    class="card-subtitle d-flex justify-content-between m-0 align-items-center">
                                                    <span>{{ \App\CPU\translate('total orders') }}</span>
                                                </h6>
                                                <span class="card-title text-success"
                                                    id="order_count">{{ count($orders) }}</span>
                                            </div>
                                        </div>

                                    </div>
                                    <div class="col-sm-4">
                                        <div class="order--card h-100">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6
                                                    class="card-subtitle d-flex justify-content-between m-0 align-items-center">
                                                    <span>{{ \App\CPU\translate('total item qty') }}</span>
                                                </h6>
                                                <span class="card-title text-success"
                                                    id="item_count">{{ $total_qty }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="order--card h-100">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6
                                                    class="card-subtitle d-flex justify-content-between m-0 align-items-center">
                                                    <span>{{ \App\CPU\translate('total amount') }}</span>
                                                </h6>
                                                <span class="card-title text-success"
                                                    id="order_amount">{{ \App\CPU\Helpers::set_symbol($total_sold) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-responsive datatable-custom">
            <table
                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                <thead class="thead-light thead-50 text-capitalize">
                    <tr>
                        <th class="">{{ \App\CPU\translate('SL') }}</th>
                        <th>{{ \App\CPU\translate('branch_name') }}</th>
                        <th>{{ \App\CPU\translate('picker_id') }}</th>
                        <th>{{ \App\CPU\translate('picker_name') }}</th>
                        <th>{{ \App\CPU\translate('order_id') }}</th>
                        <th>{{ \App\CPU\translate('amount') }}</th>
                        <th>{{ \App\CPU\translate('picking_date') }}</th>
                        <th>{{ \App\CPU\translate('picking_completed_date') }}</th>
                        <th>{{ \App\CPU\translate('Completed') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order_data as $key => $detail)
                    @if($detail->picker_man['id'])
                        <tr>
                            <td>
                                {{ $order_data->firstItem() + $key }}
                            </td>
                            <td>
                                <span class="badge badge-soft-info">{{ $detail->branch['name']??null}}</span>
                            </td>
                            <td>
                                {{ $detail->picker_man['id'] }}
                            </td>
                            <td>

                                <label
                                    class="badge badge-soft-primary">{{ $detail->picker_man['f_name'] }}{{ ' ' }}{{ $detail->picker_man['l_name'] }}</label>


                            </td>
                            <td>
                                <a
                                    href="{{ route('admin.orders.details', ['id' => $detail->id]) }}">{{ $detail->id }}</a>
                            </td>
                            <td>
                                {{ \App\CPU\Helpers::set_symbol($detail->order_amount) }}
                            </td>
                            <td>
                                {{ $detail->picking_date }}
                            </td>
                            <td>
                                {{ $detail->picking_completed_date }}
                            </td>
                            <td>
                                <?php
                                $to = \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $detail->picking_date);
                                $from = \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $detail->picking_completed_date);

                                $diff_in_minutes = $to->diffInMinutes($from);
                                //print_r($diff_in_minutes); // Output: 20
                                ?>
                                <span class="badge badge-soft-primary">{{ $diff_in_minutes }}{{ 'min' }}</span>

                            </td>
                        </tr>
                    @endif
                    @endforeach
                </tbody>

            </table>
        </div>
        <!-- End Table -->
        <!-- Pagination -->
        <div class="table-responsive mt-4">
            <div class="d-flex justify-content-lg-end">
                <!-- Pagination -->
                {!! $order_data->links() !!}

            </div>
        </div>
        <!-- End Pagination -->
        @if (count($order_data) === 0)
            <div class="text-center p-4">
                <img class="mb-3 w-120px" src="{{ asset('public/assets/admin/svg/illustrations/sorry.svg') }}"
                    alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
        <!-- Table -->
    </div>

@endsection
