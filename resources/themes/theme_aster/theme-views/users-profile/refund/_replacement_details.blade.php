<div class="card h-100 mb-3">
    <div class="card-body p-lg-5">
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <!-- Left: Modal Title -->
            <h4 class="modal-title fs-5" id="refundModalLabel">
                {{ translate('Replacement Details') }}
            </h4>
        
            
        </div>
        <div class="modal-body">
            <form>

                {{-- Product Info & Status --}}
                <div class="d-flex flex-column flex-sm-row flex-wrap gap-4 justify-content-between align-items-start mb-4">
                    <div class="d-flex gap-3 align-items-center">
                        {{-- Product Image --}}
                        <div class="avatar avatar-xxl rounded border overflow-hidden">
                            <img onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                 src="{{ \App\CPU\ProductManager::product_image_path('thumbnail') }}/{{ $product['thumbnail'] ?? '' }}"
                                 class="img-fit rounded" alt="{{ $product['name'] ?? 'Product' }}">
                        </div>

                        {{-- Product Details --}}
                        <div class="d-flex flex-column gap-1">
                            <a href="{{ route('product', [$product['slug'] ?? '#']) }}" class="fw-bold" style="max-width: 200px;">
                                {{ Str::limit($product['name'] ?? '', 40) }}
                            </a>

                            @if($order_details->variant)
                                <small>{{ translate('Variant') }}: {{ $order_details->variant }}</small>
                            @endif

                            {{-- Refund Status --}}
                            <small class="fw-bold">
                                @if($order_details->replaceable_or_exchangeable_status == 1)
                                    <span class="text-warning">{{ translate('Replacement Pending') }}</span>
                                @elseif($order_details->replaceable_or_exchangeable_status == 2)
                                    <span class="text-primary">{{ translate('Replacement Approved') }}</span>
                                @elseif($order_details->replaceable_or_exchangeable_status == 3)
                                    <span class="text-danger">{{ translate('Replacement Rejected') }}</span>
                                @elseif($order_details->replaceable_or_exchangeable_status == 4)
                                    <span class="text-success">{{ translate('Replacement Refunded') }}</span>
                                @elseif($order_details->replaceable_or_exchangeable_status == 5)
                                    <span class="text-success">{{ translate('Replacement Picking') }}</span>
                                @endif
                            </small>
                        </div>
                    </div>

                    {{-- Pricing Summary --}}
                    <div class="d-flex flex-column gap-1 fs-12">
                        <span>{{ translate('QTY') }}: {{ $order_details->replacement_qty }}</span>
                        <span>{{ translate('Price') }}: {{ \App\CPU\Helpers::currency_converter($order_details->price) }}</span>
                        <span>{{ translate('Discount') }}: {{ \App\CPU\Helpers::currency_converter(($order_details->discount / $order_details->qty) * $order_details->replacement_qty) }}</span>
                        <span>{{ translate('Tax') }}: {{ \App\CPU\Helpers::currency_converter(($order_details->tax / $order_details->qty) * $order_details->replacement_qty) }}</span>
                        <?php
                        $total_product_price = 0;
                        foreach ($order->details as $key => $or_d) {
                            $total_product_price += ($or_d->qty * $or_d->price) + $or_d->tax - $or_d->discount;
                        }
                        
                        // Requested refund quantity (coming from form or request)
                        $replacement_qty = $order_details->replacement_qty ?? $order_details->qty; 
                        // Fallback to full qty if replacement_qty not set
                        
                        // Subtotal should be based on replacement_qty not total qty
                        $subtotal = ($order_details->price * $replacement_qty)
                                  - (($order_details->discount / $order_details->qty) * $replacement_qty) // proportional discount
                                  + (($order_details->tax / $order_details->qty) * $replacement_qty);    // proportional tax
                        
                        // Proportional coupon discount
                        $coupon_discount = 0;
                        if ($total_product_price > 0) {
                            $coupon_discount = ($order->discount_amount * $subtotal) / $total_product_price;
                        }
                        
                        // Final refundable amount
                        $refund_amount = $subtotal - $coupon_discount;
                        ?>
                        <span>{{ translate('Subtotal') }}: {{ \App\CPU\Helpers::currency_converter($subtotal) }}</span>
                        <span>{{ translate('Coupon Discount') }}: {{ \App\CPU\Helpers::currency_converter($coupon_discount) }}</span>
                        <span class="fw-bold text-dark">{{ translate('Total Refundable') }}: {{ \App\CPU\Helpers::currency_converter($refund_amount) }}</span>
                    </div>
                </div>

                {{-- Refund Reason --}}
                <div class="mb-4">
                    <h6 class="mb-2">{{ translate('Refund Reason') }}</h6>
                    <p class="border rounded p-2 bg-light">{{ $refund->replaceable_reason }}</p>
                </div>

                {{-- Attachments --}}
                <div class="mb-4">
                    <h6 class="mb-2">{{ translate('Attachments') }}</h6>
                    @if($refund->images != null)
                        <div class="d-flex flex-wrap gap-2 gallery">
                            @foreach (json_decode($refund->images) as $photo)
                                <a href="{{ asset('storage/app/public/replacement/'.$photo) }}" class="lightbox_custom">
                                    <img src="{{ asset('storage/app/public/replacement/'.$photo) }}"
                                         class="img-thumbnail" style="width:80px;height:80px;"
                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'" alt="Refund Image">
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted">{{ translate('No attachments found') }}</p>
                    @endif
                </div>
                 <div class="pt-3">
                    @if($order_details->replaceable_or_exchangeable_status != 3)
                    <div id="timeline">
                        <div
                            @if($order_details->replaceable_or_exchangeable_status == 2)
                                class="bar progress two"
                            @elseif($order_details->replaceable_or_exchangeable_status == 5)
                                class="bar progress three"
                            @elseif($order_details->replaceable_or_exchangeable_status == 4)
                                class="bar progress four"
                            @else
                                class="bar progress one"
                            @endif
                        ></div>
                        <div class="state">
                            <ul>
                                <li>
                                    <div class="state-img">
                                        <img width="30" src="{{theme_asset('assets/img/icons/track1.png')}}" class="dark-support" alt="">
                                    </div>
                                    <div class="badge active">
                                        <span>1</span>
                                        <i class="bi bi-check"></i>
                                    </div>
                                    <div>
                                        <div class="state-text">{{translate('Pending')}}</div>
                                        <div class="mt-2 fs-12">{{date('d M, Y h:i A',strtotime($order_details->created_at))}}</div>
                                    </div>
                                </li>
                                <li>
                                    <div class="state-img">
                                        <img width="30" src="{{theme_asset('assets/img/icons/track2.png')}}" class="dark-support" alt="">
                                    </div>
                                    <div class="{{($order_details->replaceable_or_exchangeable_status == 2) || ($order_details->replaceable_or_exchangeable_status == 5) || ($order_details->replaceable_or_exchangeable_status == 4) ?'badge active' : 'badge'}}">
                                        <span>2</span>
                                        <i class="bi bi-check"></i>
                                    </div>
                                    <div>
                                        <div class="state-text">{{translate('In Progress')}}</div>
                                        @if(($order_details->replaceable_or_exchangeable_status == 2) || ($order_details->replaceable_or_exchangeable_status == 5) || ($order_details->replaceable_or_exchangeable_status == 4))
                                            <div class="mt-2 fs-12">
                                                @if($date = \App\CPU\replacement_status_history($order_details->id, $order_details->replaceable_or_exchangeable_status))
                                                    {{ date('d M, Y h:i A', strtotime($date)) }}
                                                @endif
                                            </div>
                                        @endif
        
                                    </div>
                                </li>
        
                                <li>
                                    <div class="state-img">
                                        <img width="30" src="{{theme_asset('assets/img/icons/track4.png')}}" class="dark-support" alt="">
                                    </div>
                                    <div class="{{($order_details->replaceable_or_exchangeable_status == 3) || ($order_details->replaceable_or_exchangeable_status == 4)?'badge active' : 'badge'}}">
                                        <span>3</span>
                                        <i class="bi bi-check"></i>
                                    </div>
                                    <div class="state-text">{{translate('Pick Up')}}</div>
                                    @if(($order_details->replaceable_or_exchangeable_status == 5) || ($order_details->replaceable_or_exchangeable_status == 4))
                                        <div class="mt-2 fs-12">
                                            @if($date = \App\CPU\replacement_status_history($order_details->id, $order_details->replaceable_or_exchangeable_status))
                                                    {{ date('d M, Y h:i A', strtotime($date)) }}
                                                @endif
                                        </div>
                                    @endif
                                </li>
                                <li>
                                    <div class="state-img">
                                        <img width="30" src="{{theme_asset('assets/img/icons/track5.png')}}" class="dark-support" alt="">
                                    </div>
                                    <div class="{{($order_details->replaceable_or_exchangeable_status == 4)?'badge active' : 'badge'}}">
                                        <span>4</span>
                                        <i class="bi bi-check"></i>
                                    </div>
                                    <div class="state-text">{{translate('Refunded')}}</div>
                                    @if($order_details->replaceable_or_exchangeable_status == 4)
                                        <div class="mt-2 fs-12">
                                            @if($date = \App\CPU\replacement_status_history($order_details->id, $order_details->replaceable_or_exchangeable_status))
                                                {{ date('d M, Y h:i A', strtotime($date)) }}
                                            @endif
                                        </div>
                                    @endif
                                </li>
                            </ul>
                        </div>
                    </div>
                    @endif
                    <!-- Separate Rejected Display -->
                    @if($order_details->replaceable_or_exchangeable_status == 3)
                        <div class="mt-3 alert alert-danger">
                            <i class="bi bi-x-circle"></i> {{translate('Refund Rejected')}}
                            <div class="fs-12">
                                @if($date = \App\CPU\replacement_status_history($order_details->id, $order_details->replaceable_or_exchangeable_status))
                                    {{ date('d M, Y h:i A', strtotime($date)) }}
                                @endif
                            </div>
                            @if(isset($refund) && !empty($refund->rejected_note))
                            <div class="mt-2">
                                <strong>{{ translate('Reject Note:') }}</strong> {{ $refund->rejected_note }}
                            </div>
                            @endif
                        </div>
                    @endif
                     
                        
                    
                </div>
            </form>
        </div>
        
        <div class="d-flex gap-2">
            <!-- Cancel Refund Button -->
            @if($order_details->replaceable_or_exchangeable_status != 3 && $order_details->replaceable_or_exchangeable_status != 4)
                <form action="{{ route('cancel-refund', ['id' => $order_details->id, 'refund_id' => $refund->id]) }}" method="POST" class="d-inline cancel-refund-form">
                    @csrf
                    <button type="button" class="btn btn-danger btn-sm cancel-refund-btn" hidden>
                        {{ translate('Cancel Refund') }}
                    </button>
                </form>
            @endif
            @if($order_details->replaceable_or_exchangeable_status == 3)
                <span class="badge bg-secondary" hidden>{{ translate('Refund Cancelled') }}</span>
            @endif
    
        </div>
    </div>
</div>
