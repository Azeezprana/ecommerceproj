@php
$total_product_price = $order->details->sum(fn($d) => ($d->qty * $d->price) + $d->tax - $d->discount);
$subtotal = ($detail->price * $detail->qty) - $detail->discount + $detail->tax;
$coupon_discount = ($order->discount_amount * $subtotal) / max($total_product_price, 1);
$refund_amount = $subtotal - $coupon_discount;

$tax_per_unit = $detail->tax / max($detail->qty, 1);
$discount_per_unit = $detail->discount / max($detail->qty, 1);
@endphp

<div class="border rounded bg-white p-3 mb-3">
    <div class="row align-items-center g-3">
        <input type="hidden" name="amount[{{ $detail->id }}]" value="{{ $refund_amount }}" class="amount refund-hidden" data-id="{{ $detail->id }}">
        {{-- PRODUCT --}}
        <div class="col-lg-3 d-flex align-items-center gap-3">
            <img src="{{ \App\CPU\ProductManager::product_image_path('thumbnail').'/'.($product['thumbnail'] ?? '') }}"
                 onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                 class="rounded border flex-shrink-0" width="80" height="80"
                 alt="{{ $product['name'] ?? 'Product' }}">
            <div class="flex-grow-1">
                <h6 class="mb-1">{{ $product['name'] ?? 'Product' }}</h6>
                @if($detail->variant)
                    <small class="text-muted d-block">Variant: {{ $detail->variant }}</small>
                @endif
                <small class="text-muted d-block">Purchased Qty: {{ $detail->qty }}</small>
            </div>
        </div>

        {{-- QUANTITY --}}
        <div class="col-lg-1 text-center">
            <label class="form-label small fw-semibold mb-1">
                {{ translate('Choose') }} {{ translate('Qty') }}
            </label>

            <input type="number"
                   name="refund_qty[{{ $detail->id }}]"
                   class="form-control text-center refund-qty"
                   min="1"
                   max="{{ $detail->qty }}"
                   value="{{ $detail->qty }}"
                   data-id="{{ $detail->id }}"
                   data-price="{{ $detail->price }}"
                   data-tax-per-unit="{{ $tax_per_unit }}"
                   data-discount-per-unit="{{ $discount_per_unit }}"
                   data-total="{{ $total_product_price }}"
                   data-order-discount="{{ $order->discount_amount }}">

            <small class="text-muted d-block">
                Max {{ $detail->qty }}
            </small>
        </div>

        {{-- PRICING --}}
        <div class="col-lg-4" id="pricing-{{ $detail->id }}">
            <div class="pricing-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="label">{{ translate('Subtotal') }}</span>
                    <span class="subtotal value">
                        {{ \App\CPU\Helpers::currency_converter($subtotal) }}
                    </span>
                </div>
        
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="label">{{ translate('Coupon Discount') }}</span>
                    <span class="coupon-discount value text-danger">
                        − {{ \App\CPU\Helpers::currency_converter($coupon_discount) }}
                    </span>
                </div>
        
                <div class="refund-total">
                    <span>{{ translate('Refundable') }}</span>
                    <span class="refund-amount">
                        {{ \App\CPU\Helpers::currency_converter($refund_amount) }}
                    </span>
                </div>
            </div>
        </div>

        {{-- IMAGE UPLOAD --}}
        <div class="col-lg-4">
            <label class="form-label small fw-semibold mb-1">
                {{ translate('Upload Images (Optional)') }}
            </label>

            <input type="file"
                   name="images[{{ $detail->id }}][]"
                   id="imageUpload{{ $detail->id }}"
                   class="form-control"
                   accept="image/*"
                   multiple>

            <small class="text-muted">
                {{ translate('Max') }} 4 {{ translate('images')}} • {{ translate('JPG/PNG')}} • 2MB
            </small>

            <div id="imagePreview{{ $detail->id }}"
                 class="d-flex flex-wrap gap-2 mt-2"></div>
        </div>

    </div>
</div>
