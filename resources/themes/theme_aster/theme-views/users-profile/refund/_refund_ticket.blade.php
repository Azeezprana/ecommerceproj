@extends('theme-views.layouts.app')

@section('title', translate('Refund Form').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))

@push('css_or_js')
<style>
    .img-wrapper { position: relative; display: inline-block; }
    .img-wrapper img {
        width: 60px; height: 60px; object-fit: cover;
        border-radius: 4px; border: 1px solid #ddd;
    }
    .remove-btn {
        position: absolute; top: -6px; right: -6px;
        background: red; color: white;
        border: none; border-radius: 50%;
        font-size: 12px; width: 20px; height: 20px;
        cursor: pointer; padding: 0;
    }
</style>
@endpush

@section('content')
<main class="main-content d-flex flex-column gap-3 py-3 mb-5">
    <div class="container">
        <div class="row g-3">
            @include('theme-views.partials._profile-aside')

            <div class="col-lg-9">
                <div class="card h-100">
                    <div class="card-body p-lg-4">

                        {{-- Order header --}}
                        @include('theme-views.partials._order-details-head',['order'=>$order])

                        {{-- Refund Form --}}
                        

                            <div class="mt-4 card">
                                <div class="card-header">
                                    <h1 class="modal-title fs-5">{{ translate('Refund_Request') }}</h1>
                                </div>

                                <div class="card-body d-flex flex-column gap-4">
                                    @php($hasRefundable = false)
                                    @foreach ($order->details as $detail)
                                        @php($product=json_decode($detail->product_details,true))
                                        @if($detail->refund_request !=0)
                                            @php($refund = App\Model\RefundRequest::where('customer_id', auth('customer')->id())
                                                ->where('order_details_id', $detail->id)->first())
                                            @include('theme-views.users-profile.refund._refund_details',['order'=>$order,'order_details'=>$detail,'refund'=>$refund,'product'=>$product])
                                            @php($hasRefundable = true)
                                        @else
                                            
                                            @if($product && $product['refundable']==1 && $refund_day_limit>0 && $order->order_status=='delivered')
                                            @php($hasRefundable = true)
                                            <form action="{{ route('partial-refund-store') }}" method="POST" enctype="multipart/form-data" class="refund-form">
                                                @csrf
                                                <?php
                                                    $total_product_price = $order->details->sum(fn($d) => ($d->qty*$d->price) + $d->tax - $d->discount);
                                                    $subtotal = ($detail->price * $detail->qty) - $detail->discount + $detail->tax;
                                                    $coupon_discount = ($order->discount_amount * $subtotal) / max($total_product_price,1);
                                                    $refund_amount = $subtotal - $coupon_discount;
                                    
                                                    $tax_per_unit = $detail->tax / max($detail->qty, 1);
                                                    $discount_per_unit = $detail->discount / max($detail->qty, 1);
                                                ?>
                                    
                                                <div class="refund-box border rounded p-3 d-flex flex-column flex-lg-row gap-3" data-id="{{ $detail->id }}">
                                                    {{-- Product Info --}}
                                                    <div class="col-lg-3 d-flex flex-column gap-3">
                                                        <div class="d-flex gap-3 align-items-start">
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
                                    
                                                        {{-- Refund Quantity --}}
                                                        <div class="mt-2">
                                                            <label class="form-label mb-1">{{ translate('Refund Quantity') }} <span class="text-danger">*</span></label>
                                                            <input type="number" 
                                                                   name="refund_qty[{{ $detail->id }}]" 
                                                                   class="form-control w-50 refund-qty"
                                                                   min="1" max="{{ $detail->qty }}" value="{{ $detail->qty }}"
                                                                   data-id="{{ $detail->id }}"
                                                                   data-price="{{ $detail->price }}"
                                                                   data-tax-per-unit="{{ $tax_per_unit }}"
                                                                   data-discount-per-unit="{{ $discount_per_unit }}"
                                                                   data-total="{{ $total_product_price }}"
                                                                   data-order-discount="{{ $order->discount_amount }}">
                                                            <small class="text-muted">Max {{ $detail->qty }}</small>
                                                        </div>
                                                    </div>
                                    
                                                    {{-- Pricing --}}
                                                    <div class="d-flex flex-column small text-muted" id="pricing-{{ $detail->id }}">
                                                        <span>Price (per unit): {{ \App\CPU\Helpers::currency_converter($detail->price) }}</span>
                                                        <span>Discount: <span class="discount">{{ \App\CPU\Helpers::currency_converter($detail->discount) }}</span></span>
                                                        <span>Tax: <span class="tax">{{ \App\CPU\Helpers::currency_converter($detail->tax) }}</span></span>
                                                        <span>Subtotal: <span class="subtotal">{{ \App\CPU\Helpers::currency_converter($subtotal) }}</span></span>
                                                        <span>Coupon Discount: <span class="coupon-discount">{{ \App\CPU\Helpers::currency_converter($coupon_discount) }}</span></span>
                                                        <span class="fw-bold text-dark">Refundable: <span class="refund-amount">{{ \App\CPU\Helpers::currency_converter($refund_amount) }}</span></span>
                                                    </div>
                                    
                                                    {{-- Refund Fields --}}
                                                    <div class="flex-grow-1">
                                                        <input type="hidden" name="order_details_id[{{ $detail->id }}]" value="{{ $detail->id }}" class="order-detail-id">
                                                        <input type="hidden" name="max_qty[{{ $detail->id }}]" value="{{ $detail->qty }}">
                                                        <input type="hidden" name="amount[{{ $detail->id }}]" value="{{ $refund_amount }}" class="amount refund-hidden" data-id="{{ $detail->id }}">
                                    
                                                        {{-- Reason --}}
                                                        <div class="form-group mb-2">
                                                            <label for="refund_reason_{{ $detail->id }}" class="form-label">
                                                                {{ translate('Choose Refund Reason') }} <span class="text-danger">*</span>
                                                            </label>
                                                            <select name="refund_reason[{{ $detail->id }}]"
                                                                    id="refund_reason_{{ $detail->id }}"
                                                                    class="form-select refund-reason"
                                                                    required>
                                                                <option value="" disabled selected>{{ translate('Select a reason') }}</option>
                                                                @foreach($refund_reasons as $reason)
                                                                    <option value="{{ $reason->reason }}">{{ $reason->reason }}</option>
                                                                @endforeach
                                                                <option value="Other">{{ translate('Other') }}</option>
                                                            </select>
                                                        </div>
                                                        
                                                        <!-- Optional textarea for "Other" reason -->
                                                        <div class="form-group mt-2 d-none" id="other_reason_wrapper_{{ $detail->id }}">
                                                            <label class="form-label">{{ translate('Please specify') }} <span class="text-danger">*</span></label>
                                                            <textarea name="refund_reason_other[{{ $detail->id }}]"
                                                                      class="form-control"
                                                                      rows="3"
                                                                      maxlength="200"></textarea>
                                                        </div>
                                    
                                                        {{-- Upload --}}
                                                        <div class="mt-2">
                                                            <input type="file"
                                                                   name="images[{{ $detail->id }}][]"
                                                                   id="imageUpload{{ $detail->id }}"
                                                                   class="form-control"
                                                                   accept="image/*" multiple>
                                                            <small class="text-muted">Max 5 images. JPG/PNG up to 2MB each.</small>
                                                            <div id="imagePreview{{ $detail->id }}" class="d-flex flex-wrap gap-2 mt-2"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                    
                                                <div class="d-flex justify-content-end mt-3">
                                                    <a href="{{ url()->previous() }}" class="btn btn-secondary cancel-refund">{{ translate('Cancel') }}</a>&emsp;
                                                    <button type="button" class="btn btn-primary submit-refund">{{ translate('Submit Refund') }}</button>
                                                </div>
                                            </form>
                                            @endif
                                        @endif
                                        
                                    @endforeach
                                    @if(!$hasRefundable)
                                        <div class="alert alert-info text-center">
                                            {{ translate('No refundable items found for this order.') }}
                                        </div>
                                    @endif
                                </div>


                                
                            </div>
                       

                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('script')
<script>
@foreach ($order->details as $detail)
    let selectedFiles{{ $detail->id }} = [];
    const input{{ $detail->id }} = document.getElementById('imageUpload{{ $detail->id }}');
    const preview{{ $detail->id }} = document.getElementById('imagePreview{{ $detail->id }}');

    if (input{{ $detail->id }}) {
        input{{ $detail->id }}.addEventListener('change', function (event) {
            const files = Array.from(event.target.files);
            if ((selectedFiles{{ $detail->id }}.length + files.length) > 5) {
                Swal.fire('Oops!', 'You can upload up to 5 images only.', 'warning');
                this.value = '';
                return;
            }

            files.forEach(file => {
                if (!file.type.startsWith('image/')) return;

                // Check file size <= 2MB
                if (file.size > 2 * 1024 * 1024) { // 2MB in bytes
                    Swal.fire('Oops!', `File "${file.name}" exceeds 2MB limit.`, 'warning');
                    return;
                }

                selectedFiles{{ $detail->id }}.push(file);
            });

            renderPreview{{ $detail->id }}();
            syncInputFiles{{ $detail->id }}();
        });
    }

    function renderPreview{{ $detail->id }}() {
        preview{{ $detail->id }}.innerHTML = '';
        selectedFiles{{ $detail->id }}.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = e => {
                const wrapper = document.createElement('div');
                wrapper.classList.add('img-wrapper');

                const img = document.createElement('img');
                img.src = e.target.result;

                const removeBtn = document.createElement('button');
                removeBtn.classList.add('remove-btn');
                removeBtn.innerHTML = '&times;';
                removeBtn.onclick = () => {
                    selectedFiles{{ $detail->id }}.splice(index, 1);
                    renderPreview{{ $detail->id }}();
                    syncInputFiles{{ $detail->id }}();
                };

                wrapper.appendChild(img);
                wrapper.appendChild(removeBtn);
                preview{{ $detail->id }}.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        });
    }

    function syncInputFiles{{ $detail->id }}() {
        const dataTransfer = new DataTransfer();
        selectedFiles{{ $detail->id }}.forEach(file => dataTransfer.items.add(file));
        input{{ $detail->id }}.files = dataTransfer.files;
    }
@endforeach
</script>
<script>
    
document.addEventListener("DOMContentLoaded", function () {

    // Handle Refund Submit
    document.querySelectorAll(".submit-refund").forEach(function (btn) {
        btn.addEventListener("click", function (e) {
            e.preventDefault();
    
            let form = btn.closest("form");
            let formData = new FormData(form);
    
            btn.disabled = true;
            btn.innerText = "Submitting...";
    
            fetch(form.getAttribute("action"), {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="_token"]').attr("content"),
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerText = "Submit Refund";
    
                if (data.success) {
                    //toastr.success(data.message);
    
                    Swal.fire({
                        title: "Success!",
                        text: data.message,
                        icon: "success",
                        confirmButtonText: "OK"
                    }).then(() => {
                        // Reload or disable form after success
                        form.querySelector(".submit-refund").disabled = true;
                        location.reload();
                    });
                } else {
                    //toastr.error(data.message || "Something went wrong!");
                    Swal.fire({
                        title: "Error!",
                        text: data.message || "Something went wrong!",
                        icon: "error",
                        confirmButtonText: "Close"
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerText = "Submit Refund";
                toastr.error("Request failed. Try again.");
                console.error(err);
            });
        });
    });



    // Handle Refund Qty Change → update pricing dynamically
    document.querySelectorAll(".refund-qty").forEach(function (input) {
        input.addEventListener("input", function () {
            let qty = parseInt(this.value) || 1;
            let maxQty = parseInt(this.getAttribute("max"));
            if (qty < 1) qty = 1;
            if (qty > maxQty) qty = maxQty;
            this.value = qty;

            let detailId = this.dataset.id;
            let price = parseFloat(this.dataset.price);
            let taxPerUnit = parseFloat(this.dataset["taxPerUnit"]);
            let discountPerUnit = parseFloat(this.dataset["discountPerUnit"]);
            let totalProductPrice = parseFloat(this.dataset.total);
            let orderDiscount = parseFloat(this.dataset.orderDiscount);

            // Calculate values
            let subtotal = (price * qty) + (taxPerUnit * qty) - (discountPerUnit * qty);
            let couponDiscount = (orderDiscount * subtotal) / Math.max(totalProductPrice, 1);
            let refundAmount = subtotal - couponDiscount;

            // Update UI
            let pricingBox = document.querySelector(`#pricing-${detailId}`);
            pricingBox.querySelector(".subtotal").innerText = formatCurrency(subtotal);
            pricingBox.querySelector(".coupon-discount").innerText = formatCurrency(couponDiscount);
            pricingBox.querySelector(".refund-amount").innerText = formatCurrency(refundAmount);

            // Update hidden field
            document.querySelector(`.amount[data-id="${detailId}"]`).value = refundAmount;
        });
    });
    
    
    document.querySelectorAll('.refund-reason').forEach(function(select) {
        select.addEventListener("change", function() {
            const detailId = this.id.replace("refund_reason_", "");
            const wrapper = document.getElementById("other_reason_wrapper_" + detailId);
            const textarea = wrapper.querySelector("textarea");
    
            if (this.value === "Other") {
                wrapper.classList.remove("d-none");
                textarea.setAttribute("required", "required");
            } else {
                wrapper.classList.add("d-none");
                textarea.removeAttribute("required");
            }
        });
    });

    
    const cancelBtns = document.querySelectorAll('.cancel-refund-btn');

    cancelBtns.forEach(btn => {
        btn.addEventListener('click', function (e) {
            Swal.fire({
                title: '{{ translate("Are you sure?") }}',
                text: '{{ translate("Do you really want to cancel this refund?") }}',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '{{ translate("Yes, cancel it!") }}',
                cancelButtonText: '{{ translate("No") }}'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form if confirmed
                    this.closest('form').submit();
                }
            });
        });
    });

    // Currency Formatter
    function formatCurrency(value) {
        return new Intl.NumberFormat("en-IN", {
            style: "currency",
            currency: "INR"
        }).format(value);
    }

});





</script>

@endpush
