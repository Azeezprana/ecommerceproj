@extends('theme-views.layouts.app')

@section('title', translate('Order_Details').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))

@section('content')
    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 py-3 mb-5">
        <div class="container">
            <div class="row g-3">
                <!-- Sidebar-->
                @include('theme-views.partials._profile-aside')
                <div class="col-lg-9">
                    
                    <div class="d-lg-none align-items-center mt-2 mb-3">
                        
                        <div class="d-flex gap-3 justify-content-start mt-2">
                            <h6>{{translate('Order_Status')}}</h6>

                            @if($order['order_status']=='failed' || $order['order_status']=='canceled')
                                <span class="badge bg-danger rounded-pill">
                                {{translate($order['order_status'] =='failed' ? 'Failed To Deliver' : $order['order_status'])}}
                            </span>
                            @elseif($order['order_status']=='confirmed' || $order['order_status']=='processing' || $order['order_status']=='delivered')
                                <span class="badge bg-success rounded-pill">
                                {{ $order['shipping_delivery_type'] == 'self_pickup' 
                                    ? 'PickedUp' 
                                    : translate($order['order_status'] == 'processing' ? 'packaging' : $order['order_status']) 
                                }}
                            </span>
                            @else
                                <span class="badge bg-info rounded-pill">
                                {{translate($order['order_status'])}}
                            </span>
                            @endif
                        </div>
                        
                        <div class="d-flex gap-3 justify-content-start mt-2">
                            <h6>{{translate('Payment_Status')}}</h6>
                            <div
                                class="{{ $order['payment_status']=='unpaid' ? 'text-danger':'text-dark' }}"> {{ translate($order['payment_status']) }}</div>
                        </div>
                        @if($order['verification_code'])
                        <div class="d-flex gap-3 justify-content-start mt-2">
                            <h6>{{translate('Verification_Code')}}</h6>
                            <div
                                class='text-success'> {{ translate($order['verification_code']) }}</div>
                        </div>
                        @endif
                        <div class="d-flex gap-3 justify-content-start mt-2">
                            @if(($order['payment_method']=='cash_on_delivery' || $order['payment_method']=='adcb') && ($order['order_status']=='pending'))
                                    @if($cancellation_reasons_flag == 1)
                                        <a href="javascript:void(0);" 
                                           title="{{translate('Cancel')}}" 
                                           data-bs-toggle="modal" 
                                           data-bs-target="#cancellationReasonModel"
                                           onclick="setOrderId({{ $order['id'] }})"
                                           class="btn btn-danger btn-action">
                                            <i class="bi bi-trash"></i>{{translate('cancel_order')}}
                                        </a>
                                    @else
                                        <a href="javascript:" title="{{translate('Cancel')}}"
                                           onclick="route_alert('{{ route('order-cancel',[$order->id]) }}','{{translate('want_to_cancel_this_order?')}}')"
                                           class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>{{translate('cancel_order')}}
                                        </a>
                                    @endif
                                   
                                @else
                                    <button class="btn btn-danger btn-sm" disabled title="{{\App\CPU\translate('Cancel')}}" onclick="cancel_message()">
                                        <i class="bi bi-trash"></i>{{translate('cancel_order')}}
                                    </button>
                                @endif
                        </div>
                    </div>
                    <div class="card h-100">
                        <div class="card-body p-lg-4">
                            @include('theme-views.partials._order-details-head',['order'=>$order])
                            <div class="mt-4 card">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        @php($digital_product = false)
                                        @foreach ($order->details as $key=>$detail)
                                            @if(isset($detail->product->digital_product_type))
                                                @php($digital_product = $detail->product->product_type == 'digital' ? true : false)
                                                @if($digital_product == true)
                                                    @break
                                                @else
                                                    @continue
                                                @endif
                                            @endif
                                        @endforeach
                                        <table class="table align-middle">
                                            <thead class="table-light">
                                            <tr>
                                                <th class="border-0">{{translate('Product_Details')}}</th>
                                                <th class="border-0 text-center">{{translate('Qty')}}</th>
                                                <th class="border-0 text-end">{{translate('Unit_Price')}}</th>
                                                <th class="border-0 text-end">{{translate('Discount')}}</th>
                                                <th class="border-0 text-end" {{ ($order->order_type == 'default_type' && $order->order_status=='delivered') ? 'colspan="2"':'' }}>{{translate('Total')}}</th>
                                                @if($order->order_type == 'default_type' && ($order->order_status=='delivered' || ($order->payment_status == 'paid' && $digital_product)))
                                                    <th class="border-0 text-center">{{translate('Action')}}</th>
                                                @elseif($order->order_type != 'default_type' && $order->order_status=='delivered')
                                                    <th class="border-0 text-center"></th>
                                                @endif
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach ($order->details as $key=>$detail)
                                                @php($product=json_decode($detail->product_details,true))
                                                @if($product)
                                                    @php($order_details_date = \Carbon\Carbon::parse($order->delivery_completed_date ?? $detail->created_at))
                                                    @php($length = $order_details_date->diffInDays($current_date))
                                                    @php($refund_exp_date = $order_details_date->addDays($refund_day_limit))
                                                    @php($replacement_exp_date = $order_details_date->addDays($replacement_day_limit))
                                                    @php($isDelivered = $order->order_status === 'delivered')
                                                    @php(
                                                        // Refund
                                                        $refundEligible = 
                                                            $isDelivered &&
                                                            $detail->refund_request == 0 &&
                                                            $product['refundable'] == 1 &&
                                                            $refund_day_limit > 0 &&
                                                            $length <= $refund_day_limit
                                                        )
                                                    
                                                    // Replacement
                                                    @php(
                                                        $replacementEligible =
                                                            $isDelivered &&
                                                            $detail->replaceable_or_exchangeable_status == 0 &&
                                                            $product['replaceable_or_exchangeable'] == 1 &&
                                                            $replacement_day_limit > 0 &&
                                                            $length <= $replacement_day_limit
                                                    )
                                                    

                                                    <tr>
                                                        <td>
                                                            <div class="d-flex gap-3 align-items-start">
                                                                <div
                                                                    class="avatar avatar-xxl rounded border overflow-hidden">
                                                                    <img class="d-block img-fit"
                                                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                                         src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$product['thumbnail']}}"
                                                                         alt="VR Collection" width="60">
                                                                   
                                                                </div>
                                                                <div class="media-body d-flex gap-1 flex-column  position-relative">
                                                                    <h6>
                                                                        <a href="{{route('product',[$product['slug']])}}">
                                                                            {{isset($product['name']) ? Str::limit($product['name'],40) : ''}}
                                                                             @if(isset($product['free_product_status']) && $product['free_product_status'] == 1 && $detail['price'] == 0)
                                                                                <svg viewBox="0 0 100 100" class="position-absolute" style="top: -12px; left: -112px; width: 45px; height: 45px; z-index: 1111;">
                                                                                    <circle cx="50" cy="50" r="45" fill="#28a745" stroke="#fff" stroke-width="4" stroke-dasharray="5,5"/>
                                                                                    <text x="50%" y="55%" text-anchor="middle" fill="#fff" font-size="16" font-weight="bold" font-family="Arial" dy=".3em">FREE</text>
                                                                                </svg>
                                                                                
                                                                            @endif
                                                                        </a>
                                                                        @if(isset($product['origin']))
                                                                        <br>
                                                                           <small> {{isset($product['origin']) ? Str::limit($product['origin'],40) : ''}}</small>
                                                                        @endif
                                                                         
                                                                        
                                                                    </h6>
                                                                    @if($detail->variant)
                                                                        <small>{{translate('variant')}}
                                                                            :{{$detail->variant}} </small>

                                                                    @endif
                                                                    
                                                                    <!-- Refund Status -->
                                                                    <div>
                                                                        @if($detail->refund_request == 1)
                                                                            <span class="badge bg-warning text-dark">{{ translate('Refund Pending') }}</span>
                                                                        @elseif($detail->refund_request == 2)
                                                                            <span class="badge bg-primary">{{ translate('Refund Approved') }}</span>
                                                                        @elseif($detail->refund_request == 3)
                                                                            <span class="badge bg-danger">{{ translate('Refund Rejected') }}</span>
                                                                        @elseif($detail->refund_request == 5)
                                                                            <span class="badge bg-primary">{{ translate('Refund Pickup') }}</span>
                                                                        @elseif($detail->refund_request == 4)
                                                                            <span class="badge bg-success">{{ translate('Refund Completed') }}</span>
                                                                        @endif
                                                                    </div>
                                                                    
                                                                    <!-- Refund Status -->
                                                                    <div>
                                                                        @if($detail->replaceable_or_exchangeable_status == 1)
                                                                            <span class="badge bg-warning text-dark">{{ translate('Replacement Pending') }}</span>
                                                                        @elseif($detail->replaceable_or_exchangeable_status == 2)
                                                                            <span class="badge bg-primary">{{ translate('Replacement Approved') }}</span>
                                                                        @elseif($detail->replaceable_or_exchangeable_status == 3)
                                                                            <span class="badge bg-danger">{{ translate('Replacement Rejected') }}</span>
                                                                        @elseif($detail->replaceable_or_exchangeable_status == 5)
                                                                            <span class="badge bg-primary">{{ translate('Replacement Pickup') }}</span>
                                                                        @elseif($detail->replaceable_or_exchangeable_status == 4)
                                                                            <span class="badge bg-success">{{ translate('Replacement Completed') }}</span>
                                                                        @endif
                                                                    </div>
                                            
                                                                    <!-- Refund Expiry -->
                                                                    @if($detail->refund_request == 0 && $product['refundable'] == 1 && $refund_day_limit>0 && $order->order_status=='delivered')
                                                                    <div class="mt-1 small text-muted">
                                                                        {{ translate('Refund available until') }}:
                                                                        <strong class="text-dark">
                                                                            {{ \Carbon\Carbon::parse($refund_exp_date)->format('M d, Y') }}
                                                                        </strong>
                                                                    </div>
                                                                    @endif
                                                                    
                                                                    <!-- Replacement Expiry -->
                                                                    @if($detail->replaceable_or_exchangeable_status == 0 && $product['replaceable_or_exchangeable'] == 1 && $replacement_day_limit > 0 && $order->order_status=='delivered')
                                                                    <div class="mt-1 small text-muted">
                                                                        {{ translate('Replacement available until') }}:
                                                                        <strong class="text-dark">
                                                                            {{ \Carbon\Carbon::parse($replacement_exp_date)->format('M d, Y') }}
                                                                        </strong>
                                                                    </div>
                                                                    @endif
                                                                   
                                                                    <?php

                                                                        $rating = optional($detail->reviews->first())->rating ?? 0;

                                                                    ?>

                                                                    @if(($rating) && (\App\CPU\Helpers::get_business_settings('review_option_disable') == 0))

                                                                        <span class="text-muted small d-block mb-1">{{ __('You rated this') }}</span>
                                                                        <div class="d-flex gap-2 align-items-center">
                                                                            <div class="star-rating text-gold fs-12">
                                                                                @for ($i = 1; $i <= 5; $i++)
                                                                                    @if ($i <= floor($rating))
                                                                                        <i class="bi bi-star-fill"></i>
                                                                                    @elseif ($i - 0.5 <= $rating)
                                                                                        <i class="bi bi-star-half"></i>
                                                                                    @else
                                                                                        <i class="bi bi-star"></i>
                                                                                    @endif
                                                                                @endfor
                                                                            </div>
                                                                            <span class="text-muted fw-semibold">{{number_format($rating,1)}}</span>
                                                                        </div>

                                                                     @endif
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="text-center">{{$detail->qty}}</td>

                                                        <td class="text-end">{{\App\CPU\Helpers::currency_converter($detail->price)}} </td>
                                                        <td class="text-end">{{\App\CPU\Helpers::currency_converter($detail->discount)}}</td>

                                                        <td class="text-end">{{\App\CPU\Helpers::currency_converter(($detail->qty*$detail->price)-$detail->discount)}}</td>

                                                        
                                                        <td>
                                                            <div class="d-flex justify-content-center gap-2">
                                                                @if($detail->product && $order->payment_status == 'paid' && $detail->product->digital_product_type == 'ready_product')
                                                                    <a href="{{ route('digital-product-download', $detail->id) }}"
                                                                       class="btn btn-primary rounded-pill mb-1"
                                                                       data-bs-toggle="tooltip"
                                                                       data-bs-placement="bottom"
                                                                       data-bs-title="{{translate('Download')}}">
                                                                        <i class="bi bi-download"></i>
                                                                    </a>
                                                                @elseif($detail->product && $order->payment_status == 'paid' && $detail->product->digital_product_type == 'ready_after_sell')
                                                                    @if($detail->digital_file_after_sell)
                                                                        <a href="{{ route('digital-product-download', $detail->id) }}"
                                                                           class="btn btn-primary rounded-pill mb-1"
                                                                           data-bs-toggle="tooltip"
                                                                           data-bs-placement="bottom"
                                                                           data-bs-title="{{translate('Download')}}">
                                                                            <i class="bi bi-download"></i>
                                                                        </a>
                                                                    @else
                                                                        <span class="btn btn-success mb-1 opacity-half cursor-auto"
                                                                              data-bs-toggle="tooltip"
                                                                              data-bs-placement="bottom"
                                                                              data-bs-title="{{translate('Product_not_uploaded_yet')}}">
                                                                            <i class="bi bi-download"></i>
                                                                        </span>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                            <div class="d-flex flex-column align-items-center gap-2">
                                                                @if($order->order_type == 'default_type')
                                                                    @if($order->order_status=='delivered')
                                                                        <button class="btn btn-primary rounded-pill"
                                                                                data-bs-toggle="modal"
                                                                                data-bs-target="#reviewModal{{$detail->id}}">{{translate('Review')}}</button>
                                                                        @include('theme-views.layouts.partials.modal._review',['id'=>$detail->id,'order_details'=>$detail,])
                                                                        @if($detail->refund_request != 0 || $detail->replaceable_or_exchangeable_status != 0)

                                                                            <a class="btn btn-sm btn-outline-danger rounded-pill"
                                                                               href="{{ route('create-refund-form', ['id' => $order->id]) }}">
                                                                        
                                                                                @if($detail->refund_request != 0 && $detail->replaceable_or_exchangeable_status != 0)
                                                                                    {{ translate('Refund / Replacement Details') }}
                                                                                @elseif($detail->refund_request != 0)
                                                                                    {{ translate('Refund Details') }}
                                                                                @else
                                                                                    {{ translate('Replacement Details') }}
                                                                                @endif
                                                                        
                                                                            </a>
                                                                            <a class="btn btn-sm btn-outline-info rounded-pill" hidden
                                                                               href="{{ route('refund-details', [$detail->id]) }}">
                                                                                {{ translate('Refund Details') }}
                                                                            </a>
                                                                        @elseif($refundEligible || $replacementEligible)
                                                                        
                                                                            <a class="btn btn-sm btn-outline-danger rounded-pill"
                                                                               href="{{ route('create-refund-form', ['id' => $order->id]) }}">
                                                                        
                                                                                @if($refundEligible && $replacementEligible)
                                                                                    {{ translate('Refund / Replacement') }}
                                                                                @elseif($refundEligible)
                                                                                    {{ translate('Refund') }}
                                                                                @else
                                                                                    {{ translate('Replacement') }}
                                                                                @endif
                                                                        
                                                                            </a>
                                                                            <button class="btn btn-sm btn-outline-danger rounded-pill" hidden
                                                                                    data-bs-toggle="modal"
                                                                                    data-bs-target="#refundModal{{ $detail->id }}">
                                                                                {{ translate('Request Refund') }}
                                                                            </button>
                                                                            {{-- Refund modal only if refund is eligible --}}
                                                                            @if($refundEligible)
                                                                                @include('theme-views.layouts.partials.modal._refund', [
                                                                                    'id' => $detail->id,
                                                                                    'order_details' => $detail,
                                                                                    'order' => $order,
                                                                                    'product' => $product,
                                                                                ])
                                                                            @endif
                                                                        
                                                                        @else
                                                                            <p class="text-danger mb-0">
                                                                                {{ translate("This item isn’t eligible for a refund or replacement.") }}
                                                                            </p>
                                                                        @endif

                                                                    @endif
                                                                @else
                                                                    <label
                                                                        class="badge bg-info rounded-pill">{{translate('pos_order')}}</label>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                            @php($summary=\App\CPU\OrderManager::order_summary($order))
                                            <?php
                                            if ($order['extra_discount_type'] == 'percent') {
                                                $extra_discount = ($summary['subtotal'] / 100) * $order['extra_discount'];
                                            } else {
                                                $extra_discount = $order['extra_discount'];
                                            }
                                            ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="row justify-content-end mt-2">
                                        <div class="col-xl-6 col-lg-7 col-md-8 col-sm-10">
                                            <div class="d-flex flex-column gap-3 text-dark">
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Item')}}</div>
                                                    <div>{{$order->details->count()}}</div>
                                                </div>
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Subtotal')}}</div>
                                                    <div>{{\App\CPU\Helpers::currency_converter($summary['subtotal'])}}</div>
                                                </div>
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('tax_fee')}}</div>
                                                    <div>{{\App\CPU\Helpers::currency_converter($summary['total_tax'])}}</div>
                                                </div>
                                                @if($order->order_type == 'default_type')
                                                    <div
                                                        class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                        <div>{{translate('Shipping')}} {{translate('Fee')}}</div>
                                                        <div>{{\App\CPU\Helpers::currency_converter($summary['total_shipping_cost'])}}</div>
                                                    </div>
                                                @endif
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Discount')}} {{translate('on_product')}}</div>
                                                    <div> {{\App\CPU\Helpers::currency_converter($summary['total_discount_on_product'])}}</div>
                                                </div>
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Coupon')}} {{translate('Discount')}}</div>
                                                    <div>
                                                        -{{\App\CPU\Helpers::currency_converter($order->discount_amount)}}</div>
                                                </div>
                                                @if($order->order_type != 'default_type')
                                                    <div
                                                        class="d-flex flex-wrap justify-content-between align-`item`s-center gap-2">
                                                        <div>{{translate('extra')}} {{translate('Discount')}}</div>
                                                        <div>
                                                            -{{\App\CPU\Helpers::currency_converter($extra_discount)}}</div>
                                                    </div>
                                                @endif
                                                 <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Platform')}} {{translate('Fee')}}</div>
                                                    <div>
                                                        +{{\App\CPU\Helpers::currency_converter($order->platform_charges)}}</div>
                                                </div>
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Wallet')}} </div>
                                                    <div>
                                                        -{{\App\CPU\Helpers::currency_converter($order->wallet_amount_paid)}}</div>
                                                </div>
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <div>{{translate('Reward Points')}} </div>
                                                    <div>
                                                        -{{\App\CPU\Helpers::currency_converter($order->loyalty_amount_paid)}}</div>
                                                </div>
                                                <div
                                                    class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                    <h4>{{translate('Total')}}</h4>
                                                    <h2 class="text-primary">{{\App\CPU\Helpers::currency_converter($order->order_amount - $order->wallet_amount_paid - $order->loyalty_amount_paid)}}</h2>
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
        </div>
    </main>
    <!-- End Main Content -->

@endsection

@push('script')
    <script src="{{ theme_asset('assets/js/spartan-multi-image-picker.js') }}"></script>
    <script type="text/javascript">
        $(function () {
            $(".coba").spartanMultiImagePicker({
                fieldName: 'fileUpload[]',
                maxCount: 5,
                rowHeight: '150px',
                groupClassName: 'col-md-4',
                placeholderImage: {
                    image: '{{ theme_asset('assets/img/image-place-holder.png') }}',
                    width: '100%'
                },
                dropFileLabel: "{{ translate('drop_here') }}",
                onAddRow: function (index, file) {

                },
                onRenderedPreview: function (index) {

                },
                onRemoveRow: function (index) {

                },
                onExtensionErr: function (index, file) {
                    toastr.error('{{translate('input_png_or_jpg')}}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function (index, file) {
                    toastr.error('{{translate('file_size_too_big')}}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        });
    </script>

    <script type="text/javascript">
       $(function () {
            $(".coba_refund").spartanMultiImagePicker({
                fieldName: 'images[]',
                maxCount: 5,
                rowHeight: '150px',
                groupClassName: 'col-md-4',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{ theme_asset('assets/img/image-place-holder.png') }}',
                    width: '100%'
                },
                dropFileLabel: "{{translate('drop_here')}}",
                onAddRow: function (index, file) {
                    console.log("Image added, total images:", $(".coba_refund input[name='images[]']").length);
                },
                onRemoveRow: function (index) {
                    console.log("Image removed, total images:", $(".coba_refund input[name='images[]']").length);
                },
                onExtensionErr: function (index, file) {
                    toastr.error('{{translate('input_png_or_jpg')}}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function (index, file) {
                    toastr.error('{{translate('file_size_too_big')}}', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        
            $("form").on("submit", function (e) {
                let $form = $(this);
                let totalImages = 0;
            
                // Only check if there is a .coba_refund section with image inputs
                if ($form.find(".coba_refund input[name='images[]']").length > 0) {
            
                    $form.find(".coba_refund input[name='images[]']").each(function () {
                        if ($(this).val().trim() !== '') {
                            totalImages++;
                        }
                    });
            
                    console.log("Form submit check, total images:", totalImages);
            
                    if (totalImages === 0) {
                        e.preventDefault();
                        toastr.error("{{translate('please_add_at_least_one_image')}}", {
                            closeButton: true,
                            progressBar: true
                        });
                        return false;
                    }
                }
            });
        });


    </script>
    <script>
        function cancel_message() {
            toastr.info('{{translate('order_can_be_canceled_only_when_pending.')}}', {
                CloseButton: true,
                ProgressBar: true
            });
        }
    </script>
@endpush
