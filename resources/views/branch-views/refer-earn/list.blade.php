@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('refer-Earn-List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    @php($scheduler_wise_banners = \App\CPU\Helpers::get_business_settings('scheduler_wise_banners'))
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-1 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/banner.png')}}" alt="">
                {{\App\CPU\translate('Referral & Earn List')}}
                 
            </h2>
        </div>
        
        <!-- End Page Title --> 
        <div>
            @csrf
            <div class="card mb-2">
                <div class="col-md-12">
                    <div class="card-body">
                        <div class="d-flex justify-content-end align-items-center mb-3">
                            <a href="{{ route('branch.refer-earn.add') }}" class="btn btn-primary">Add Record</a>
                        </div>
                        <div style="overflow-x: auto; width: 100%;">
                            <table id="columnSearchDatatable"
                                   style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};"
                                   class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                                <thead class="thead-light thead-50 text-capitalize">
                                    <tr> 
                                        <th>{{ \App\CPU\translate('s_no') }}</th> 
                                        <th>{{ \App\CPU\translate('title') }}</th>
                                        <th>{{ \App\CPU\translate('referrer_(existing_user)') }}</th>
                                        <th>{{ \App\CPU\translate('referee_(new_user)') }}</th> 
                                        <th>{{ \App\CPU\translate('user_type') }}</th>
                                        <th>{{ \App\CPU\translate('start_date') }}</th>
                                        <th>{{ \App\CPU\translate('end_date') }}</th>
                                        <th>{{ \App\CPU\translate('max_referrals_per_customer') }}</th> 
                                        <th>{{ \App\CPU\translate('wallet_credit_amount') }}</th>
                                        <th>{{ \App\CPU\translate('free_product') }}</th>
                                        <th>{{ \App\CPU\translate('order_limit') }}</th>
                                        <th>{{ \App\CPU\translate('discount_type') }}</th>
                                        <th>{{ \App\CPU\translate('discount_value') }}</th>
                                        <th>{{ \App\CPU\translate('discount_percentage') }}</th> 
                                        <th>{{ \App\CPU\translate('minimum_order_amount') }}</th> 
                                    </tr>
                                </thead>
                                <tbody>
                               @foreach($refer_earn as $key => $rf)
                                        <tr> 
                                            <td>{{$key+1}}</td> 
                                            <td>{{$rf->title??'-'}}</td>
                                            <td>{{$rf->referrer_type ??'-'}}</td>
                                            <td>{{$rf->referree_type ??'-'}}</td>
                                            <td>{{$rf->user_type ??'-'}}</td>  
                                            <td>{{$rf->start_date ??'-'}}</td>
                                            <td>{{$rf->end_date ??'-'}}</td>
                                            <td>{{$rf->max_referrals_per_customer ??'0'}}</td> 
                                            <td>{{$rf->wallet_credit_amount ??'0.00'}}</td>
                                            <?php 
                                              $productIds = json_decode($rf->free_product_ids);  
                                              $products = \App\Model\Product::whereIn('id', $productIds)->get();
                                            ?>
                                           <td>
                                                @if(!empty($products) && $products->count())
                                                    @foreach($products as $product)
                                                        {{ $product->name ?: '-' }}<br>
                                                    @endforeach
                                                @else
                                                    -
                                                @endif
                                            </td>

                                            <td>{{$rf->order_limit ??'0'}}</td>
                                            <td>{{$rf->discount_type ??'-'}}</td>
                                            <td>{{$rf->discount_value ??'0.00'}}</td>
                                            <td>{{$rf->discount_percentage ??'0.00'}}</td> 
                                            <td>{{$rf->minimum_order_amount ??'0.00'}}</td> 
                                        </tr>
                               @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

             
        </div>  
    </div>
@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush
 
