<!-- Header -->
<div class="card-header gap-10">
    <h4 class="d-flex align-items-center text-capitalize gap-10 mb-0">
        <img width="20" src="{{asset('/public/assets/back-end/img/top-selling-product.png')}}" alt="">
        {{\App\CPU\translate('lowest_selling_products')}}
    </h4>
</div>
<!-- End Header -->

<!-- Body -->
<div class="card-body">
    <div class="grid-item-wrap">
        @if($top_sell)
            @foreach($top_sell as $key=>$item)
                @if(isset($item->product))
                    <div class="cursor-pointer p-2 border rounded bg-white shadow-sm"
                         onclick="location.href='{{ route('branch.product.view', [$item['product_id']]) }}'">
                        <div class="d-flex align-items-center gap-3">
                            <img src="{{ \App\CPU\ProductManager::product_image_path('thumbnail') }}/{{ $item->product['thumbnail'] }}"
                                 class="avatar avatar-lg rounded border"
                                 onerror="this.src='{{ asset('public/assets/back-end/img/160x160/img2.jpg') }}'"
                                 alt="{{ $item->product->name }} image"
                                 style="width: 60px; height: 60px; object-fit: cover;">
                            
                            <div class="flex-grow-1">
                                <div class="fw-semibold text-dark">
                                    {{ \Illuminate\Support\Str::limit($item->product['name'], 70, '...') }}
                                </div>
                                <div class="text-muted small mt-1">
                                    {{ \App\CPU\translate('Code') }}: <strong class="text-dark">{{ $item->product['nrtc_skucode'] ?? $item->product['code'] }}</strong>
                                </div>
                                <div class="text-muted small mt-1">
                                    {{ \App\CPU\translate('Sold') }}: <strong class="text-dark">{{ $item['count'] }}</strong>
                                </div>
                                <div class="text-muted small">
                                    Avl QOH: <strong class="text-success">{{ $item->product['current_stock'] }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                @endif
            @endforeach
        @else
            <div class="text-center">
                <p class="text-muted">{{\App\CPU\translate('No_Lowest_Selling_Products')}}</p>
                <img class="w-75" src="{{asset('/public/assets/back-end/img/no-data.png')}}" alt="">
            </div>
        @endif
    </div>
</div>
<!-- End Body -->
