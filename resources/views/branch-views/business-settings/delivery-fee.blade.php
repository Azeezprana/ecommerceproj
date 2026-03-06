@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('delivery Fee Setup'))

@push('css_or_js')
    <link href="{{ asset('public/assets/back-end/css/tags-input.min.css') }}" rel="stylesheet">
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .select2-selection__rendered{
            width: 100%;
        }
    </style>
@endpush

@section('content')

    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/business-setup.png')}}" alt="">
                {{\App\CPU\translate('Business_Setup')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Inlile Menu -->
    @include('branch-views.business-settings.business-setup-inline-menu')
    <!-- End Inlile Menu -->
        @php($config=\App\CPU\Helpers::get_business_settings('delivery_management'))
        @php($delivery_charges=\App\Model\DeliveryCharge::get())
        <div class="card mb-2">
            <div class="card-header">
                <h5 class="card-title">
                    <span class="card-header-icon">
                        <i class="tio-user"></i>
                    </span> <span>{{\App\CPU\translate('Delivery Fee Setup')}}</span>
                </h5>
            </div>
            <div class="card-body">
                <form action="{{route('branch.business-settings.delivery-setup-update')}}" method="post"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        
                        <div class="col-lg-10 text-capitalize">
                            <label class="form-label font-semibold">{{\App\CPU\translate('Delivery Type')}}</label>

                            <div class="d-flex flex-wrap align-items-center form-control border">
                                <label class="form-check form--check mr-2 mr-md-4 mb-0">
                                    <input type="radio" name="shipping_status" value="0" {{ isset($config) && $config['status']==0?'checked':''}} id="default_delivery_status" class="form-check-input">
                                    <span class="form-check-label">
                                            {{\App\CPU\translate('default_delivery_charge')}}
                                    </span>
                                </label>
                                <label class="form-check form--check mr-2 mr-md-4 mb-0">
                                    <input type="radio" name="shipping_status" value="1" {{  isset($config) &&  $config['status']==1?'checked':''}} id="shipping_by_distance_status" class="form-check-input">
                                    <span class="form-check-label">
                                            {{\App\CPU\translate('delivery_charge_by_distance')}}
                                    </span>
                                </label>
                                <label class="form-check form--check mr-2 mr-md-4 mb-0">
                                    <input type="radio" name="shipping_status" value="2" {{ isset($config) && $config['status']==2?'checked':''}} id="distance_based_fromkm_tokms_status" class="form-check-input">
                                    <span class="form-check-label">
                                            {{\App\CPU\translate('delivery_charge_by_kms_ditsance')}}
                                    </span>
                                </label>
                            </div>
                        </div>
                        <div class="col-12 mt-4">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div>
                                        <label>{{ \App\CPU\translate('minimum_shipping_charge') }} 
                                            <span>({{ \App\CPU\BackEndHelper::currency_symbol() }})</span>
                                        </label><br>
                                        <input type="number" step=".01" class="form-control"
                                               name="min_shipping_charge"
                                               value="{{ isset($config) ? $config['min_shipping_charge'] : '' }}"
                                               id="min_shipping_charge" 
                                               {{ isset($config) && ($config['status'] == 0 || $config['status'] == 2) ? 'disabled' : '' }}>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div>
                                        <label>{{ \App\CPU\translate('shipping_charge_per_km') }} 
                                            <span>({{ \App\CPU\BackEndHelper::currency_symbol() }})</span>
                                        </label><br>
                                        <input type="number" step=".01" class="form-control" 
                                               name="shipping_per_km"
                                               value="{{ isset($config) ? $config['shipping_per_km'] : '' }}"
                                               id="shipping_per_km" 
                                               {{ isset($config) && ($config['status'] == 0 || $config['status'] == 2) ? 'disabled' : '' }}>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-12 mt-4">
                            @php($delivery = \App\Model\BusinessSetting::where('type', 'delivery_charge')->first()->value ?? null)
                            <label class="" for="delivery_charge">{{ \App\CPU\translate('default_delivery_charge') }} 
                                <span>({{ \App\CPU\BackEndHelper::currency_symbol() }})</span>
                            </label>
                            <input type="number" min="0" step=".01" 
                                   name="delivery_charge" 
                                   value="{{ isset($delivery) ? $delivery : '' }}" 
                                   class="form-control" 
                                   placeholder="EX: 100" required
                                   {{ isset($config) && ($config['status'] == 1 || $config['status'] == 2) ? 'disabled' : '' }} 
                                   id="delivery_charge">
                        </div>

                        
                    </div>
                   
                        <div class="btn--container mt-4 justify-content-end" style="float:right;">
                            <button type="reset" class="btn btn--reset">{{\App\CPU\translate('reset')}}</button>
                            <button type="{{env('APP_MODE')!='demo'?'submit':'button'}}" onclick="{{env('APP_MODE')!='demo'?'':'call_demo()'}}" class="btn btn--primary">{{\App\CPU\translate('submit')}}</button>
                        </div>
                    
                </form>
            </div> 
        </div>
        <div class="card mb-2">
            <div class="card-header">
                <h5 class="card-title">
                    <span class="card-header-icon">
                        <i class="tio-user"></i>
                    </span> <span>{{\App\CPU\translate('Delivery Charge Setup')}}</span>
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('branch.business-settings.delivery-charge.store') }}" method="post"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-12 mt-4">
                            <div class="row g-3">
                                <div class="col-sm-3">
                                    <div>
                                        <label class="form-label"> 
                                            {{ \App\CPU\translate('KMS') }} {{ \App\CPU\translate('Start') }} 
                                        </label><br>
                                        <input type="number" step=".01" class="form-control"
                                               name="from_kms"
                                               value="1"
                                               id="from_kms" 
                                               {{ isset($config) && ($config['status'] == 0 || $config['status'] == 1) ? 'disabled' : '' }}>
                                    </div>
                                </div>
                                <div class="col-sm-3">
                                    <div>
                                        <label class="form-label"> 
                                            {{ \App\CPU\translate('KMS') }} {{ \App\CPU\translate('Ends') }} 
                                        </label><br>
                                        <input type="number" step=".01" class="form-control"
                                               name="to_kms"
                                               value="5"
                                               id="to_kms" 
                                               {{ isset($config) && ($config['status'] == 0 || $config['status'] == 1) ? 'disabled' : '' }}>
                                    </div>
                                </div>
                                <div class="col-sm-3">
                                    <div>
                                        <label>
                                            {{ \App\CPU\translate('delivery_charge') }} 
                                            <span>({{ \App\CPU\BackEndHelper::currency_symbol() }})</span>
                                        </label><br>
                                        <input type="number" step=".01" class="form-control"
                                               name="kms_delivery_charge"
                                               value="80"
                                               id="kms_delivery_charge" 
                                               {{ isset($config) && ($config['status'] == 0 || $config['status'] == 1) ? 'disabled' : '' }}>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="btn--container mt-4 justify-content-end" style="float:right;">
                        <button type="reset" class="btn btn--reset">{{ \App\CPU\translate('reset') }}</button>
                        <button type="{{ env('APP_MODE') != 'demo' ? 'submit' : 'button' }}" 
                                onclick="{{ env('APP_MODE') != 'demo' ? '' : 'call_demo()' }}" 
                                class="btn btn--primary">
                            {{ \App\CPU\translate('submit') }}
                        </button>
                    </div>
                </form>
            </div>

        </div>
        <div class="card mb-2">
            <div class="card-header">
                <h5 class="card-title">
                    <span class="card-header-icon">
                        <i class="tio-user"></i>
                    </span> <span>{{\App\CPU\translate('Delivery Charge List')}}</span>
                </h5>
            </div>
            <div class="card-body">
            
            <div class="table-responsive timeSlot-disable">
                <table id="datatable" style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                    class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                    <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th class="text-center">{{ \App\CPU\translate('Sl') }}</th>
                            
                            <th class="text-center">{{ \App\CPU\translate('Start') }} {{ \App\CPU\translate('KMS') }}
                            </th>
                            <th class="text-center">{{ \App\CPU\translate('End') }} {{ \App\CPU\translate('KMS') }} </th>
                            <th class="text-center">{{ \App\CPU\translate('Delivery') }} {{ \App\CPU\translate('Charge') }}
                            </th>
                            <th class="text-center">{{ \App\CPU\translate('status') }}</th>
                            <th class="text-center">{{ \App\CPU\translate('action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($delivery_charges as $key => $del)
                            <tr>
                                <td class="text-center">{{ $key + 1 }}</td>
                                <td class="text-center">
                                    <div>{{ $del['from_kms'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ $del['to_kms'] }}</div>
                                </td>
                                <td class="text-center">
                                    <div>{{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($del['delivery_charge'])) }}</div>
                                </td>
                                
                                <td class="text-center">

                                    <label class="mx-auto switcher">
                                        <input type="checkbox"
                                            onchange="status_change_row(this,'{{ $del->id }}','{{ $del->status ? 0 : 1 }}')"
                                            data-id="row_reason" class="status switcher_input"
                                            data-url="{{ route('branch.business-settings.delivery-charge.status') }}"
                                            {{ isset($del) && $del->status == 1 ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>


                                </td>
                                <td>

                                    <div class="d-flex justify-content-center gap-2">
                                        <button class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{ \App\CPU\translate('Edit') }}" 
                                            data-toggle="modal"
                                            data-target="#exampleModalCenter" type="button"
                                            onclick="edit_delivery_charge('{{$del->id}}','{{$del->from_kms}}','{{$del->to_kms}}','{{\App\CPU\BackEndHelper::usd_to_currency($del->delivery_charge)}}','{{$del->branch_id}}')"
                                            >
                                            <i class="tio-edit"></i>
                                        </button>
                                        
                                        <!-- Modal -->
                                        <div class="modal fade" id="exampleModalCenter" tabindex="-1" role="dialog"
                                            aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="exampleModalLongTitle"><span class="card-header-icon">
                                                                    <i class="tio-user"></i></span><span>Edit Delivey Charge</span></h5>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button> 
                                                    </div>
                                                    <div class="card-body">
                                                        <form action="{{route('branch.business-settings.delivery-charge.update')}}" method="post"
                                                            enctype="multipart/form-data">
                                                            @csrf
                                                            <div class="row">
                                                                <div class="col-12 mt-4">
                                                                    <div class="row g-3">
                                                                        <input type="hidden" name="edit_id" id="edit_id">
                                                                        <div class="col-sm-6">
                                                                            <div>
                                                                                <label class="form-label"> {{ \App\CPU\translate('KMS') }}
                                                                                    {{ \App\CPU\translate('Start') }} </label><br>
                                                                                <input type="number" step=".01" class="form-control"
                                                                                       name="edit_from_kms"
                                                                                       
                                                                                       id="edit_from_kms">
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-sm-6">
                                                                            <div>
                                                                                <label class="form-label"> {{ \App\CPU\translate('KMS') }}
                                                                                    {{ \App\CPU\translate('Ends') }} </label></label><br>
                                                                                <input type="number" step=".01" class="form-control"
                                                                                       name="edit_to_kms"
                                                                                       
                                                                                       id="edit_to_kms">
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-sm-6">
                                                                            <div>
                                                                                <label>{{\App\CPU\translate('delivery_charge')}} <span>({{ \App\CPU\BackEndHelper::currency_symbol() }})</span></label><br>
                                                                                <input type="number" step=".01" class="form-control"
                                                                                       name="edit_delivery_charge"
                                                                                       
                                                                                       id="edit_delivery_charge">
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                             <div class="btn--container mt-4 justify-content-end" style="float:right;">
                                                                    <button type="reset" class="btn btn--reset">{{\App\CPU\translate('reset')}}</button>
                                                                    <button type="{{env('APP_MODE')!='demo'?'submit':'button'}}" onclick="{{env('APP_MODE')!='demo'?'':'call_demo()'}}" class="btn btn--primary">{{\App\CPU\translate('submit')}}</button>
                                                                </div>
                                                        </form>
                                                    </div>
                                                    
                                                </div>
                                            </div>
                                        </div>
                                        <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                            title="{{ \App\CPU\translate('Delete') }}"
                                            onclick="form_alert('deliveryCharge-{{ $del['id'] }}','{{ \App\CPU\translate('Want to delete this') }}')">
                                            <i class="tio-delete"></i>
                                        </a>
                                    </div>
                                    <form
                                        action="{{ route('branch.business-settings.delivery-charge.delete', [$del['id']]) }}"
                                        method="post" id="deliveryCharge-{{ $del['id'] }}">
                                        @csrf @method('delete')
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            </div>
            
        </div>
    
    </div>
@endsection
@push('script_2')
    <script>
        $('#shipping_by_distance_status').on('click', function () {
            $("#delivery_charge").prop('disabled', true);
            $('#min_shipping_charge').prop('disabled', false);
            $('#shipping_per_km').prop('disabled', false);
            
            // $("#from_kms").prop('disabled', true);
            // $('#to_kms').prop('disabled', true);
            // $('#kms_delivery_charge').prop('disabled', true);
            // $('#branch_id').prop('disabled', true);
            // $(".timeSlot-disable").hide();
        });

        $('#default_delivery_status').on('click', function () {
            $("#delivery_charge").prop('disabled', false);
            $('#min_shipping_charge').prop('disabled', true);
            $('#shipping_per_km').prop('disabled', true);
            
            // $("#from_kms").prop('disabled', true);
            // $('#to_kms').prop('disabled', true);
            // $('#kms_delivery_charge').prop('disabled', true);
            // $('#branch_id').prop('disabled', true);
            // $(".timeSlot-disable").hide();
        });
        
        $('#distance_based_fromkm_tokms_status').on('click', function () {
            $("#delivery_charge").prop('disabled', true);
            $('#min_shipping_charge').prop('disabled', true);
            $('#shipping_per_km').prop('disabled', true);
            
            // $("#from_kms").prop('disabled', false);
            // $('#to_kms').prop('disabled', false);
            // $('#kms_delivery_charge').prop('disabled', false);
            // $('#branch_id').prop('disabled', false);
            // $(".timeSlot-disable").show();
        });
        
        function edit_delivery_charge(value, from, to,charge,branch_id) {
            debugger;
            document.getElementById('edit_id').value = value;
            document.getElementById('edit_from_kms').value = from;
            document.getElementById('edit_to_kms').value = to;
            document.getElementById('edit_delivery_charge').value = charge;
           
        }
        
        
        function status_change_row(t, id, value) {
            debugger;
            let url = $(t).data('url');
            let checked = $(t).prop("checked");
            let status = checked === true ? 1 : 0;

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: url,
                        method: 'GET',
                        data: {
                            status: status,
                            id: id
                        },
                        success: function(data) {
                            debugger;
                            if (data.status === 1) {
                                toastr.success(data.message);
                                
                                location.reload();
                            }
                        }
                    });
                }
            })
        }
        
        
    </script>

@endpush

