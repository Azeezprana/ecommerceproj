@extends('theme-views.layouts.app')

@section('title', translate('Order_Details') . ' | ' . $web_config['name']->value . ' ' . translate('Ecommerce'))

@push('css_or_js')
<style>
    .img-wrapper { position: relative; display: inline-block; }
    .img-wrapper img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 4px;
        border: 1px solid #ddd;
    }
    .remove-btn {
        position: absolute;
        top: -6px; right: -6px;
        background: red; color: white;
        border: none; border-radius: 50%;
        font-size: 12px; width: 20px; height: 20px;
        cursor: pointer; padding: 0;
    }
</style>
@endpush

@section('content')
<!-- Loader -->

<main class="main-content py-3 mb-5">
    @php
        $address = json_decode($order->shipping_address_data);
        $customerId = $order->customer_id;
        $deliveryReview = $order->delivery_man_review;
    @endphp

    <div class="container py-4">
        <div class="card shadow p-4">
            <h4 class="mb-4 text-primary">Rate Your Order</h4>

            <div class="mb-3">
                <p class="mb-1"><strong>Order ID:</strong> #{{ $order->id }}</p>
                <p class="mb-1"><strong>Delivered On:</strong> {{ date('d M Y H:i', strtotime($order->delivery_completed_date)) }}</p>
                <p class="mb-1"><strong>Delivered To:</strong> {{ $address->contact_person_name }}, {{ $address->address }}</p>
            </div>

            <form id="reviewForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $customerId }}">

                {{-- Loop through order details --}}
                @foreach ($order->details as $detail)
                    @php
                        $product = $detail->product;
                        $review = $detail->reviews->first(); // Assuming one review per order_detail_id
                    @endphp

                    <div class="border-top pt-4 mt-4">
                        <div class="row g-3 align-items-start">
                            <div class="col-sm-3 col-4">
                                <a href="{{route('product',[$product['slug']])}}">
                                    <img
                                    onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                    src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$product['thumbnail']}}"
                                    class="img-fluid rounded shadow-sm" alt="Product">
                                </a> 
                            </div>
                            <div class="col-sm-9 col-8">
                                <a href="{{route('product',[$product['slug']])}}">
                                    <h6 class="mb-2">{{ $product->name }}</h6>
                                </a>
                                

                                @if ($review)
                                    {{-- Already Reviewed --}}
                                    <div class="text-warning mb-1">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                        @endfor
                                    </div>
                                    <p class="text-muted">{{ $review->comment }}</p>
                                    @if ($review->attachment)
                                        <div class="d-flex flex-wrap gap-2 mb-2">
                                            @foreach (json_decode($review->attachment) as $img)
                                                <img src="{{ asset('storage/app/public/review/' . $img) }}" class="rounded" width="60">
                                            @endforeach
                                        </div>
                                    @endif
                                    <span class="badge bg-success">Already Reviewed</span>
                                @else
                                    {{-- Show Review Form --}}
                                    <input type="hidden" name="order_id[{{ $detail->id }}]" value="{{ $order->id }}">
                                    <input type="hidden" name="order_detail_id[{{ $detail->id }}]" value="{{ $detail->id }}">

                                    <div class="rating-stars fs-5 mb-2" data-id="{{ $detail->id }}">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="bi bi-star text-muted" data-value="{{ $i }}"></i>
                                        @endfor
                                        <input type="hidden" name="rating[{{ $detail->id }}]" class="rating-input">
                                    </div>

                                    <textarea name="comment[{{ $detail->id }}]" rows="2" class="form-control mb-2" placeholder="Write your experience..."></textarea>

                                    <input type="file" name="images[{{ $detail->id }}][]" 
                                        id="imageUpload{{ $detail->id }}" 
                                        class="form-control mb-1" 
                                        accept="image/*" 
                                        multiple>
                                    <small class="text-muted">Max 5 images. JPG/PNG up to 2MB each.</small>
                                    <div id="imagePreview{{ $detail->id }}" class="d-flex flex-wrap gap-2 mt-2"></div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- DELIVERY MAN REVIEW (Optional: once per order) --}}
              
                @php
                    $deliveryReviewExists = isset($deliveryReview); // Pass from controller if delivery review already exists
                @endphp
                @unless($deliveryReviewExists)
                    <div class="border-top pt-4 mt-5">
                        <h5 class="mb-3 text-success">Rate Your Delivery Experience</h5>
                         <input type="hidden" name="delivery_order_id" id="delivery_order_id" value="{{ $order->id }}">
                        <div class="rating-stars fs-5 mb-2" id="delivery-rating-stars">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="bi bi-star text-muted" data-value="{{ $i }}"></i>
                            @endfor
                            <input type="hidden" name="delivery_rating" id="delivery_rating" value="">
                        </div>

                        <textarea name="delivery_comment" rows="3" class="form-control mb-2" placeholder="How was your delivery experience?"></textarea>
                    </div>
                @else
                    <div class="border-top pt-4 mt-5">
                        <h5 class="text-success">Delivery Review Already Submitted</h5>
                        <span class="badge bg-success">✓ Delivery Rated</span>
                    </div>
                @endunless

                <div class="text-end mt-4">
                    <button type="button" class="btn btn-primary px-4" onclick="submitReviewForm()">
                        <i class="bi bi-send me-1"></i> Submit Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection

@push('script')
<script>
    
    // Product Ratings
    document.querySelectorAll('.rating-stars').forEach(group => {
        const stars = group.querySelectorAll('i');
        const input = group.querySelector('.rating-input');

        stars.forEach(star => {
            star.addEventListener('click', () => {
                const value = star.dataset.value;
                input.value = value;
                stars.forEach(s => {
                    s.classList.toggle('text-warning', s.dataset.value <= value);
                    s.classList.toggle('text-muted', s.dataset.value > value);
                });
            });
        });
    });

    // Delivery Rating
    document.querySelectorAll('#delivery-rating-stars i').forEach(star => {
        star.addEventListener('click', () => {
            const value = star.dataset.value;
            document.getElementById('delivery_rating').value = value;
            document.querySelectorAll('#delivery-rating-stars i').forEach(s => {
                s.classList.toggle('text-warning', s.dataset.value <= value);
                s.classList.toggle('text-muted', s.dataset.value > value);
            });
        });
    });

    function submitReviewForm() {
        const form = document.getElementById('reviewForm');
        const formData = new FormData(form);
        
       

        fetch("{{ route('review.store.batch') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
             

            if (data.success) {
                Swal.fire('Thank you!', 'Your review has been submitted.', 'success').then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', data.message || 'Submission failed.', 'error');
            }
        })
        .catch(err => {
            
            console.error(err);
            Swal.fire('Error', 'Something went wrong', 'error');
        });
    }

    @foreach ($order->details as $detail)
        @if(!$detail->reviews->first())
        let selectedFiles{{ $detail->id }} = [];

        document.getElementById('imageUpload{{ $detail->id }}').addEventListener('change', function (event) {
            const files = Array.from(event.target.files);

            if ((selectedFiles{{ $detail->id }}.length + files.length) > 5) {
                Swal.fire('Oops!', 'You can upload up to 5 images only.', 'warning');
                this.value = '';
                return;
            }

            files.forEach(file => {
                if (file.type.startsWith('image/')) {
                    selectedFiles{{ $detail->id }}.push(file);
                }
            });

            renderPreview{{ $detail->id }}();
            syncInputFiles{{ $detail->id }}();
        });

        function renderPreview{{ $detail->id }}() {
            const preview = document.getElementById('imagePreview{{ $detail->id }}');
            preview.innerHTML = '';

            selectedFiles{{ $detail->id }}.forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const wrapper = document.createElement('div');
                    wrapper.classList.add('img-wrapper');

                    const img = document.createElement('img');
                    img.src = e.target.result;

                    const removeBtn = document.createElement('button');
                    removeBtn.classList.add('remove-btn');
                    removeBtn.innerHTML = '&times;';
                    removeBtn.onclick = function () {
                        selectedFiles{{ $detail->id }}.splice(index, 1);
                        renderPreview{{ $detail->id }}();
                        syncInputFiles{{ $detail->id }}();
                    };

                    wrapper.appendChild(img);
                    wrapper.appendChild(removeBtn);
                    preview.appendChild(wrapper);
                };
                reader.readAsDataURL(file);
            });
        }

        function syncInputFiles{{ $detail->id }}() {
            const dataTransfer = new DataTransfer();
            selectedFiles{{ $detail->id }}.forEach(file => dataTransfer.items.add(file));
            document.getElementById('imageUpload{{ $detail->id }}').files = dataTransfer.files;
        }
        @endif
    @endforeach
</script>
@endpush
