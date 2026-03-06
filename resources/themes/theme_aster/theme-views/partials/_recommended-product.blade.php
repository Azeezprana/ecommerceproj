@if(count($recently_viewed_products)>0)
<section class="py-2">
    <div class="container">
        <div class="card h-100">
            <div class="p-30">

                {{-- heading row + line --}}
                <div class="d-flex flex-wrap justify-content-between gap-3 pb-2 align-items-center pb-2">
                    <h3 class="mb-0 text-uppercase">
                        <span>{{ translate('recently') }}</span> {{ translate('viewed') }} {{ translate('products') }}
                    </h3>

                    <a href="{{ route('recently-viewed', ['data_form' =>'recently_viewed', 'page' => 1]) }} class="btn-link">
                        {{ translate('View_All') }}
                        <i class="bi bi-chevron-right text-primary"></i>
                    </a>
                </div>

                {{-- grid, code inside unchanged --}}
                <div class="auto-col mobile-items-2 just-for-you gap-3">
                    @foreach($recently_viewed_products as $index => $product)
                        @if($index >= 6)
                            @break
                        @endif
                        @if($product)
                            @include('theme-views.partials._product-large-card',['product'=>$product])
                        @endif
                    @endforeach
                </div>

            </div>
        </div>
    </div>
</section>
@endif

<section class="py-2">
    <div class="container">
        <div class="card h-100">
            <div class="p-30">

                {{-- heading row + line --}}
                <div class="d-flex flex-wrap justify-content-between gap-3 pb-2 align-items-center pb-2">
                    <h3 class="mb-0 text-uppercase">
                        <span>{{ translate('latest') }}</span> {{ translate('products') }}
                    </h3>

                    <a href="{{ route('latest', ['page' => 1]) }} class="btn-link">
                        {{ translate('View_All') }}
                        <i class="bi bi-chevron-right text-primary"></i>
                    </a>
                </div>

                {{-- grid, code inside unchanged --}}
                <div class="auto-col mobile-items-2 just-for-you gap-3">
                    @foreach($latest_products as $index => $product)
                        @if($index >= 6)
                            @break
                        @endif
                        @if($product)
                            @include('theme-views.partials._product-large-card',['product'=>$product])
                        @endif
                    @endforeach
                </div>

            </div>
        </div>
    </div>
</section>


