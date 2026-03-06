@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('replacement_details'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
@section('content')

<div class="content container-fluid">
    @php($order = App\Model\Order::find($replacement->order_id))
    @php($wallet_status = App\CPU\Helpers::get_business_settings('wallet_status'))
    @php($wallet_add_refund = App\CPU\Helpers::get_business_settings('wallet_add_refund'))

    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img width="20" src="{{asset('/public/assets/back-end/img/refund_transaction.png')}}" alt="">
            {{\App\CPU\translate('replacement_details')}}
        </h2>
        <a class="btn btn--primary" href="{{url()->previous()}}">
                            <i class="tio-chevron-left"></i>
                            {{\App\CPU\translate('back')}}
                        </a>
    </div>
    <!-- End Page Title -->

    <div class="row gy-2">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row gy-1 justify-content-between align-items-center flex-grow-1">
                        <div class="col-md-4">
                            <h5 class="mb-0">{{\App\CPU\translate('replacement_id')}} : {{$replacement->id}}</h5>
                        </div>
                        <h5 class="col-md-4 text-capitalize mb-0">
                            {{\App\CPU\translate('replacement_status')}}:
                            @if ($replacement->status == 'pending')
                                <span  class="text--primary"> {{\App\CPU\translate($replacement->status)}}</span>
                            @elseif($replacement->status == 'approved')
                                <span class="text-success"> {{\App\CPU\translate($replacement->status)}}</span>
                            @elseif($replacement->status == 'replaced')
                                <span class="text-info"> {{\App\CPU\translate($replacement->status)}}</span>
                            @elseif($replacement->status == 'rejected')
                                <span class="text-danger"> {{\App\CPU\translate($replacement->status)}}</span>
                            @endif
                        </h5>
                        <div class="col-md-4 d-flex justify-content-md-end">
                            <button class="btn btn--primary" data-toggle="modal"
                                    data-target="#refund-status">{{\App\CPU\translate('change_replacement_status')}}</button>
                        </div>
                    </div>
                </div>

                <?php
                    $total_product_price = 0;
                    foreach ($order->details as $key => $or_d) {
                        $total_product_price += ($or_d->qty*$or_d->price) + $or_d->tax - $or_d->discount;
                    }
                        $replacement_amount = 0;
                        $subtotal = $replacement->order_details->price*$replacement->order_details->replacement_qty - (($replacement->order_details->discount/$replacement->order_details->qty)*$replacement->order_details->replacement_qty) + (($replacement->order_details->tax/$replacement->order_details->qty)*$replacement->order_details->replacement_qty);

                        // $coupon_discount = ($order->discount_amount*$subtotal)/(($total_product_price/$replacement->order_details->qty)*$replacement->order_details->replacement_qty);
                        $coupon_discount = ((($order->discount_amount*$subtotal)/(($total_product_price/$replacement->order_details->qty)
                                                    *$replacement->order_details->replacement_qty))/$replacement->order_details->qty)*$replacement->order_details->replacement_qty;

                        $replacement_amount = $subtotal - $coupon_discount;
                ?>
                <div class="card-body">
                    <div class="row gy-2">
                        <div class="col-sm-4 col-md-4 col-lg-2">
                            <div >
                                <img onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$replacement->product!=null?$replacement->product->thumbnail:''}}"
                                alt="VR Collection" >
                            </div>
                        </div>
                        <div class="col-sm-8 col-md-4 col-lg-6">
                            <h4>
                                @if ($replacement->product!=null)
                                    <a href="{{route('admin.product.view',[$replacement->product->id])}}">
                                        {{$replacement->product->name}}
                                    </a>
                                @else
                                    {{\App\CPU\translate('product_name_not_found')}}
                                @endif
                            </h4>
                            <div class="mb-1">{{\App\CPU\translate('QTY')}} : {{$replacement->order_details->replacement_qty}}</div>
                            <div class="mb-1">{{\App\CPU\translate('price')}} : {{\App\CPU\Helpers::currency_converter($replacement->order_details->price)}}</div>

                            @if ($replacement->order_details->variant)
                                <div class="d-flex flex-wrap gap-1">
                                    <strong>{{\App\CPU\translate('Variation')}} : </strong>

                                    <div>{{$replacement->order_details->variant}}</div>
                                </div>
                            @endif

                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="row justify-content-md-end mb-3">
                                <div class="col-md-10 col-lg-10">
                                    <dl class="row text-md-right">
                                        <dt class="col-md-7">{{\App\CPU\translate('total_price')}} : </dt>
                                        <dd class="col-md-5 ">
                                            <strong>{{\App\CPU\Helpers::currency_converter($replacement->order_details->price*$replacement->order_details->replacement_qty)}}</strong>
                                        </dd>

                                        <dt class="col-md-7">{{\App\CPU\translate('total_discount')}} :</dt>
                                        <dd class="col-md-5 ">
                                            <strong>{{\App\CPU\Helpers::currency_converter(($replacement->order_details->discount/$replacement->order_details->qty)*$replacement->order_details->replacement_qty)}}</strong>
                                        </dd>

                                        <dt class="col-md-7">{{\App\CPU\translate('total_tax')}} :</dt>
                                        <dd class="col-md-5">
                                            <strong>{{\App\CPU\Helpers::currency_converter((($replacement->order_details->tax/$replacement->order_details->qty)*$replacement->order_details->replacement_qty))}}</strong>
                                        </dd>
                                    </dl>
                                    <!-- End Row -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="d-flex flex-wrap flex-column flex-md-row gap-10 justify-content-between">
                        <span class="title-color">{{\App\CPU\translate('subtotal')}} : {{\App\CPU\Helpers::currency_converter($subtotal)}}</span>
                        <span class="title-color">{{\App\CPU\translate('coupon_discount')}} : {{\App\CPU\Helpers::currency_converter($coupon_discount)}}</span>
                        <span class="title-color">{{\App\CPU\translate('total_replacement_amount')}} : {{\App\CPU\Helpers::currency_converter($replacement_amount)}}</span>
                    </div>

                </div>
            </div>
        </div>
        @if($replacement->status != 'pending')
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('assign_to_delivery_person')}}</h4>
                </div>

                <div class="card-body">
                    <form action="{{ route('admin.replacement-section.replacement.replacement-assign-deliveryman') }}" method="post" onsubmit="return deliveryman_validateForm()"  
                    name="deliverymanfrom">
                            @csrf
                    <div class="row gy-2">
                        
                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <?php
                                $branch_id=session()->get('admin_branch_id')??1;
                                $delivery_man = \App\Model\DeliveryMan::where('is_active', 1)->when($branch_id!='all', function ($q) use($branch_id){
                                                $q->where(['branch_id'=> $branch_id]);
                                                    })->get();
                            ?>
                            <input type='text' name="order_detail_id" value={{$replacement->order_details->id}} hidden/>
                            <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                name="delivery_man_id" id="delivery_man_id">
                                <option value="0" selected disabled>
                                    ---{{ \App\CPU\translate('Select') }}---
                                </option>
                                
                                @foreach ($delivery_man as $dm)
                                    <option @if($replacement->status != 'approved') disabled @endif value="{{ $dm['id'] }}"
                                        {{ $dm['id'] == $replacement->order_details->delivery_man_id ? 'selected' : '' }}>
                                        {{ $dm['f_name'] }}{{ ' ' }}{{ $dm['l_name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-md-3 d-flex flex-column gap-10">
                           <button type="submit"
                                class="btn btn--primary btn-block">{{ \App\CPU\translate('Assign') }}</button>
                        </div>
                        
                        @php($delivery_man='')
                        <?php
                        if(isset($replacement->order_details->delivery_man_id)){
                            $delivery_man = \App\Model\DeliveryMan::where('is_active', 1)->where('id',$replacement->order_details->delivery_man_id)->first();
                            
                            
                        }
                        
                        ?>
                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <h5>{{\App\CPU\translate('deliveryman_info')}} : </h5>
                            <div>{{\App\CPU\translate('deliveryman_name')}} : {{$delivery_man!=null?$delivery_man->f_name . ' ' .$delivery_man->l_name:\App\CPU\translate('not_assigned')}}</div>
                            <div>{{\App\CPU\translate('deliveryman_email')}} : {{$delivery_man!=null?$delivery_man->email :\App\CPU\translate('not_found')}}</div>
                            <div>{{\App\CPU\translate('deliveryman_phone')}} : {{$delivery_man!=null?$delivery_man->phone :\App\CPU\translate('not_found')}}</div>
                            
                        </div>

                        
                    </div>
                    </form>
                    <div class="col-12">
                      
                        <h4 class="mb-0">{{\App\CPU\translate('delivery_man_attachment')}}</h4>
                           
                        <div class="row">
                            <div  class="card-body">
                                @if ($replacement->delivery_images !=null)
                                    <div class="gallery grid-gallery">
                                        @foreach (json_decode($replacement->delivery_images) as $key => $photo)
                                            <a href="{{asset('storage/app/public/replacement')}}/{{$photo}}" data-lightbox="mygallery">
                                                <img src="{{asset('storage/app/public/replacement')}}/{{$photo}}" alt="">
                                            </a>
                                        @endforeach
                                    </div>
        
                                @else
                                    <p>{{\App\CPU\translate('no_attachment_found')}}</p>
                                @endif
                            </div>
                            <strong><div>{{\App\CPU\translate('deliveryman_status_request')}} : {{$replacement->delivery_man_replace_info!=null?$replacement->delivery_man_replace_info :\App\CPU\translate('not_found')}}</div></strong>
                           
                        </div>
                     </div>
                 </div>
            </div>
        </div>
        @endif
        
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('additional_information')}}</h4>
                </div>

                <div class="card-body">
                    <div class="row gy-2">
                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <h5>{{\App\CPU\translate('seller_info')}} : </h5>

                            @if ($order->seller_is=='seller' && $order->seller!=null)
                                <div>{{\App\CPU\translate('seller_name')}} :
                                    <a class="text-dark"
                                    href="{{ route('admin.sellers.view', [$order->seller->id]) }}">
                                        {{$order->seller->f_name . ' '. $order->seller->l_name}}
                                    </a>
                                </div>
                                <div>{{\App\CPU\translate('seller_email')}} : <a
                                    class="text-dark"
                                    href="mailto:{{ $order->seller->email }}">{{$order->seller->email}}</a>
                                </div>
                                <div>{{\App\CPU\translate('seller_phone')}} :
                                    <a class="text-dark"
                                        href="tel:{{ $order->seller->phone }}">{{$order->seller->phone}}
                                    </a>
                                </div>
                            @elseif($order->seller_is=='admin')
                            <div>{{\App\CPU\translate('inhouse_product')}} </div>
                            @else
                                <div>{{\App\CPU\translate('seller_not_found')}} </div>
                            @endif
                        </div>

                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <h5>{{\App\CPU\translate('deliveryman_info')}} : </h5>
                            <div>{{\App\CPU\translate('deliveryman_name')}} : {{$order->delivery_man!=null?$order->delivery_man->f_name . ' ' .$order->delivery_man->l_name:\App\CPU\translate('not_assigned')}}</div>
                            <div>{{\App\CPU\translate('deliveryman_email')}} : {{$order->delivery_man!=null?$order->delivery_man->email :\App\CPU\translate('not_found')}}</div>
                            <div>{{\App\CPU\translate('deliveryman_phone')}} : {{$order->delivery_man!=null?$order->delivery_man->phone :\App\CPU\translate('not_found')}}</div>
                        </div>

                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <div>{{\App\CPU\translate('payment_method')}} : {{str_replace('_',' ',$order->payment_method)}}</div>
                            <div class="d-flex flex-wrap gap-2">{{\App\CPU\translate('order_details')}} : <a class="btn btn--primary btn-sm" href="{{route('admin.orders.details',['id'=>$order->id])}}">{{\App\CPU\translate('click_here')}}</a></div>
                            <div class="d-flex flex-wrap gap-2">
                                {{\App\CPU\translate('customer_details')}} :
                                @if ($replacement->customer)
                                    <a class="btn btn--primary btn-sm"
                                        href="{{route('admin.customer.view',[$replacement->customer->id])}}">
                                        {{\App\CPU\translate('click_here')}}
                                    </a>
                                @else
                                    <a class="btn btn-warning btn-sm"
                                        href="#">
                                        {{\App\CPU\translate('not_found')}}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('replacement_status_changed_log')}}</h4>
                </div>

                <div class="table-responsive datatable-custom">
                    <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                            style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}}">
                        <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th>
                                {{\App\CPU\translate('SL')}}
                            </th>
                            <th>{{\App\CPU\translate('changed_by')}} </th>
                            <th>{{\App\CPU\translate('status')}}</th>
                            <th>{{\App\CPU\translate('note')}}</th>
                        </tr>
                        </thead>

                        <tbody>
                        @foreach ($replacement->replaceable_status as $key=>$r_status)
                            <tr>
                                <td>
                                    {{$key+1}}
                                </td>
                                <td>
                                    {{$r_status->change_by}}
                                </td>
                                <td>
                                    {{\App\CPU\translate($r_status->status)}}
                                </td>
                                <td class="text-break">
                                    <div class="word-break max-w-360px">
                                        {{$r_status->message}}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    @if(count($replacement->replaceable_status)==0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                            <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('replacement_reason')}}</h4>
                </div>
                <div class="card-body">
                    <div class="col-12">
                        <p>
                            {{$replacement->replaceable_reason}}
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('attachment')}}</h4>
                </div>
                <div class="row">
                    <div  class="card-body">
                        @if ($replacement->images !=null)
                            <div class="gallery grid-gallery">
                                @foreach (json_decode($replacement->images) as $key => $photo)
                                    <a href="{{asset('storage/app/public/replacement')}}/{{$photo}}" data-lightbox="mygallery">
                                        <img src="{{asset('storage/app/public/replacement')}}/{{$photo}}" alt="">
                                    </a>
                                @endforeach
                            </div>

                        @else
                            <p>{{\App\CPU\translate('no_attachment_found')}}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="refund-status" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{\App\CPU\translate('change_replacement_status')}}</h5>
                <button id="payment_close" type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{route('admin.replacement-section.replacement.replacement-status-update')}}" id='order_place' method="post" class="row">
                    @csrf
                    <input type="hidden" name="id" value="{{$replacement->id}}">
                    <div class="form-group col-12">
                        <label class="input-label" for="">{{\App\CPU\translate('replacement_status')}}</label>
                        <select name="replacement_status" class="form-control" onchange="replacement_status_change(this.value)">
                            <option
                            value="pending" {{$replacement->status=='pending'?'selected':''}}>
                            {{ \App\CPU\translate('pending')}}
                        </option>
                        <option
                            value="approved" {{$replacement->status=='approved'?'selected':''}}>
                            {{ \App\CPU\translate("approved")}}
                        </option>
                        <option
                            value="replaced" {{$replacement->status=='replaced'?'selected':''}}>
                            {{ \App\CPU\translate("replaced")}}
                        </option>
                        <option
                            value="rejected" {{$replacement->status=='rejected'?'selected':''}}>
                            {{ \App\CPU\translate("rejected")}}
                        </option>
                        </select>
                    </div>

                    <div class="form-group col-12" id="approved">
                        <label class="input-label" for="">{{\App\CPU\translate('approved_note')}}</label>
                        <input type="text" class="form-control" id="approved_note" name="approved_note">
                    </div>
                    <div class="form-group col-12" id="rejected">
                        <label class="input-label" for="">{{\App\CPU\translate('rejected_note')}}</label>
                        <input type="text" class="form-control" id="rejected_note" name="rejected_note">
                    </div>

                    <div class="form-group col-12" id="payment_option">
                        <label class="input-label" for="">{{\App\CPU\translate('payment_method')}}</label>
                        <select class="form-control" name="payment_method" id="payment_method">
                            <option value="cash">{{\App\CPU\translate('cash')}}</option>
                            <option value="digitally_paid">{{\App\CPU\translate('digitally_paid')}}</option>
                            @if ($wallet_status == 1 && $wallet_add_refund == 1)
                                <option value="customer_wallet">{{\App\CPU\translate('customer_wallet')}}</option>
                            @endif
                        </select>
                    </div>
                    <div class="form-group col-12" id="refunded">
                        <label class="input-label" for="">{{\App\CPU\translate('payment_info')}}</label>
                        <input type="text" class="form-control" id="payment_info" name="payment_info">
                    </div>

                    <div class="form-group col-12">
                        <button class="btn btn--primary float-right" type="submit">{{\App\CPU\translate('submit')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('script_2')

<script>
    $( document ).ready(function() {

        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);
        $('#refunded').hide();
        $("#payment_info").prop("required", false);
});
function replacement_status_change(val)
{
    if(val === 'approved'){
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);
        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);

        $('#approved').show();
        $("#approved_note").prop("required", true);

    }else if(val === 'rejected'){
        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);

        $('#rejected').show();
        $("#rejected_note").prop("required", true);

    }else if(val === 'replaced')
    {
        Swal.fire({
            title: 'Are you sure! After replaced you can not change it!!',
            type: 'warning',
        });

        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);

        
        
    }else{
        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);

        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);
    }
}
</script>
    <script>
        function replacement_stats_update(val) {
            let id = '{{$replacement->id}}'
            Swal.fire({
            title: '{{\App\CPU\translate('Are_you_sure?')}}',
            text: '{{\App\CPU\translate('You_want_to_change_replacement_status!!')}}',
            type: 'warning',
            showCancelButton: true,
            cancelButtonColor: 'default',
            confirmButtonColor: '#161853',
            cancelButtonText: 'No',
            confirmButtonText: 'Yes',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $.post({
                url: '{{route('admin.replacement-section.replacement.replacement-status-update')}}',
                data: {
                    id:id,
                    status:val,
                },
                success: function (data) {
                    //console.log(data);
                    if(data === 'success'){
                        toastr.success('{{\App\CPU\translate('replacement_status_updated_successfully!!')}}!', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }else{
                        toastr.warning('{{\App\CPU\translate('it is already replacement, you can not change it!!')}}!', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                },
            });
        }
        })
        };
        
        
        
    </script>
    <script>
    function deliveryman_validateForm(){
        debugger;
        let delivery_man_id = document.forms["deliverymanfrom"]["delivery_man_id"].value;
        
        
        
        
        
        if(delivery_man_id==''||delivery_man_id==null||delivery_man_id=="null"||delivery_man_id=="Select delivery man"){
            Swal.fire({
                type: 'error',
                title: 'Assign Delivey Man',
                text: 'Please Select the DeliveryMan'
            });
            return false;
        }
        if(delivery_man_id=="0"||delivery_man_id=='0'){
            Swal.fire({
                type: 'error',
                title: 'Assign Delivey Man',
                text: 'Please Select the DeliveryMan'
            });
            return false;
        }
        
    }
    </script>
@endpush
