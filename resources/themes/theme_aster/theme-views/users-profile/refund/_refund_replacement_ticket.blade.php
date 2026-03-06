@extends('theme-views.layouts.app')

@section('title', translate('Refund').' / '.translate('Replacement Form').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))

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
<main class="main-content py-3 mb-5">
    <div class="container">
        <div class="row g-3">
        
        @include('theme-views.partials._profile-aside')
        
        <div class="col-lg-9">
            <div class="card">
                <div class="card-body p-lg-4">
                
                    @include('theme-views.partials._order-details-head',['order'=>$order])
                    
                    <div class="mt-4">
                        <h5 class="mb-3">{{ translate('Refund / Replacement Request') }}</h5>
                        
                        @php($hasEligible = false)
                        
                        @foreach ($order->details as $detail)
                        <?php
                            $product = json_decode($detail->product_details,true);
                            $orderDate = \Carbon\Carbon::parse($order->delivery_completed_date ?? $detail->created_at);
                            $days = $orderDate->diffInDays(now());
                        
                            $refundEligible =
                                $order->order_status === 'delivered' &&
                                ($product['refundable'] ?? 0) == 1 &&
                                $days <= $refund_day_limit;
                        
                            $replacementEligible =
                                $order->order_status === 'delivered' &&
                                ($product['replaceable_or_exchangeable'] ?? 0) == 1 &&
                                $days <= $replacement_day_limit;
                        ?>
                        @php($product=json_decode($detail->product_details,true))
                            @if($detail->refund_request !=0 || $detail->replaceable_or_exchangeable_status !=0)
                                @if($detail->refund_request !=0 )
                                    @php($refund = App\Model\RefundRequest::where('customer_id', auth('customer')->id())
                                    ->where('order_details_id', $detail->id)->first())
                                    @include('theme-views.users-profile.refund._refund_details',['order'=>$order,'order_details'=>$detail,'refund'=>$refund,'product'=>$product])
                                    @php($hasRefundable = true)
                                @elseif($detail->replaceable_or_exchangeable_status !=0)
                                    @php($replacement = App\Model\ReplaceableRequest::where('customer_id', auth('customer')->id())
                                    ->where('order_details_id', $detail->id)->first())
                                    @include('theme-views.users-profile.refund._replacement_details',['order'=>$order,'order_details'=>$detail,'refund'=>$replacement,'product'=>$product])
                                    
                                @endif
                                
                            @else
                            @if($refundEligible || $replacementEligible)
                            @php($hasEligible = true)
                            
                            <form action="{{ route('partial-refund-replacement-store') }}"
                                  method="POST"
                                  enctype="multipart/form-data"
                                  class="mb-4 border rounded p-3">
                                 @csrf
                            
                               
                                <input type="hidden" name="order_details_id[{{ $detail->id }}]" value="{{ $detail->id }}" class="order-detail-id">
                                <input type="hidden" name="max_qty[{{ $detail->id }}]" value="{{ $detail->qty }}">
                                
                                {{-- PRODUCT + QTY + PRICING + IMAGES --}}
                                @include('theme-views.users-profile.refund._product_info', [
                                    'order' => $order,
                                    'detail' => $detail,
                                    'product' => $product
                                ])
                            
                                {{-- CHOOSE ACTION --}}
                                <div class="mt-3 bg-light p-3 rounded">
                                    <h6 class="fw-bold mb-2">{{ translate('How can we make it right?') }}</h6>
                                    
                                    @if($refundEligible)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input request-type"
                                               type="radio"
                                               name="request_type[{{ $detail->id }}]"
                                               value="refund">
                                        <label class="form-check-label">{{ translate('Refund to wallet') }}</label>
                                    </div>
                                    @endif
                                
                                    @if($replacementEligible)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input request-type"
                                               type="radio"
                                               name="request_type[{{ $detail->id }}]"
                                               value="replacement">
                                        <label class="form-check-label">{{ translate('Replace with same item') }}</label>
                                    </div>
                                    
                                    <div class="form-check ms-4 mt-2 d-none replacement-terms">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="agree_terms[{{ $detail->id }}]">
                                        <label class="form-check-label small">
                                            {{ translate('I agree to return items in original condition') }}
                                        </label>
                                    </div>
                                    @endif
                                </div>
                            
                                {{-- REFUND REASON --}}
                                <div class="refund-section d-none mt-3">
                                    <label class="form-label">{{ translate('Refund Reason') }}</label>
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
                            
                                {{-- REPLACEMENT REASON --}}
                                <div class="replacement-section d-none mt-3">
                                    <label class="form-label">{{ translate('Replacement Reason') }}</label>
                                    <select name="replacement_reason[{{ $detail->id }}]"
                                            id="replacement_reason_{{ $detail->id }}"
                                            class="form-select replacement-reason"
                                            required>
                                        <option value="" disabled selected>{{ translate('Select a reason') }}</option>
                                        @foreach($replacement_reasons as $reason)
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
                            
                                <!-- Optional textarea for "Other" reason -->
                                <div class="form-group mt-2 d-none" id="other_replacement_reason_wrapper_{{ $detail->id }}">
                                    <label class="form-label">{{ translate('Please specify') }} <span class="text-danger">*</span></label>
                                    <textarea name="replacement_reason_other[{{ $detail->id }}]"
                                              class="form-control"
                                              rows="3"
                                              maxlength="200"></textarea>
                                </div>
                                <div class="d-flex justify-content-end mt-3">
                                    <a href="{{ url()->previous() }}" class="btn btn-secondary cancel-refund">{{ translate('Cancel') }}</a>&emsp;
                                    <button type="button" class="btn btn-primary submit-refund">{{ translate('Submit') }}</button>
                                </div>
                            
                            </form>
                            @endif
                        @endif
                        @endforeach
                        
                        @if(!$hasEligible)
                        <div class="alert alert-info text-center">
                        {{ translate('No items are eligible for refund or replacement.') }}
                        </div>
                        @endif
                    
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
            if ((selectedFiles{{ $detail->id }}.length + files.length) > 4) {
                Swal.fire('Oops!', 'You can upload up to 4 images only.', 'warning');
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
    
    document.querySelectorAll('.replacement-reason').forEach(function(select) {
        select.addEventListener("change", function() {
            const detailId = this.id.replace("replacement_reason_", "");
            const wrapper = document.getElementById("other_replacement_reason_wrapper_" + detailId);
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
<script>
    document.addEventListener("change", function(e){
        if(!e.target.classList.contains("request-type")) return;
        
        const form = e.target.closest("form");
        
        form.querySelector(".refund-section")?.classList.add("d-none");
        form.querySelector(".replacement-section")?.classList.add("d-none");
        form.querySelector(".replacement-terms")?.classList.add("d-none");
        
        if(e.target.value === "refund"){
        form.querySelector(".refund-section")?.classList.remove("d-none");
        }
        
        if(e.target.value === "replacement"){
        form.querySelector(".replacement-section")?.classList.remove("d-none");
        form.querySelector(".replacement-terms")?.classList.remove("d-none");
        }
    });
</script>
@endpush
