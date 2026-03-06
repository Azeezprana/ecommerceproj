@foreach($home_categories as $category)
    <section>
        <div class="container mb-2">
            <div class="card">
                <div class="card-body">

                    {{-- HEADER --}}
                    <div class="gap-3 d-flex align-items-start justify-content-between mb-2 pb-2">
                        <h3 class=" ">{{ Str::limit($category['name'],18) }}</h3>

                        @if(count($category['products']) > 0)
                            <a href="{{ route('category', ['category_name' => Str::slug($category['name']), 'category_id' => $category['id'], 'page' => 1]) }}" 
                               class="btn-link">
                                {{ translate('view_all') }}
                                <i class="bi bi-chevron-right text-primary"></i>
                            </a>
                        @endif
                    </div>

                    {{-- CATEGORY GRID (Swiper Removed) --}}
                    <div class="category-grid">
                        @foreach($category['products']->take(6) as $product)
                            @include('theme-views.partials._product-category-card')
                        @endforeach
                    </div>

                </div>
            </div>
        </div>
    </section>
@endforeach
