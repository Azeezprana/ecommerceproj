<section>
    <div class="container">
        <div class="row py-2">
            @if(isset($parent_categories) && $parent_categories->count() > 0)
                <div class="col-lg-12">
                    <div class="card h-100">
                        <div class="p-30">
                            <div class="d-flex flex-wrap justify-content-between gap-3 mb-3 align-items-center">
                                <h3 class="mb-1"><span class="text-primary">{{ translate('categories') }}</span></h3>
                                <a href="{{route('categories')}}"class="btn-link text-primary">
                                        {{ translate('view_all') }}
                                    </a>
                            </div>
                            <div class="auto-col gap-3">
                                <div class="swiper-container auto-item-width position-relative">
                                    <div class="swiper_two" data-swiper-loop="true" data-swiper-items="auto" data-swiper-margin="20" data-swiper-delay="4000">
                                        <div class="swiper-wrapper text-center">
                                            @foreach($parent_categories as $category)
                                                <div class="swiper-slide">
                                                    <a href="{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $category['id'], 'page' => 1]) }}" class="hover-zoom-in d-flex flex-column gap-2 align-items-center">
                                                        <div class="position-relative">
                                                            <img width="100" src="{{ asset('storage/app/public/category') }}/{{$category['icon']}}"
                                                                onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                                alt="" loading="lazy" class="dark-support rounded prod-category-img">
                                                        </div>
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                         <!--Swiper Navigation -->
                                        <div class="swiper-button-next" id="next-category"></div>
                                        <div class="swiper-button-prev" id="prev-category"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>





<section>
    <div class="container">
        <div class="flexible-grid lg-down-1 gap-3">
            <!-- for mobile start -->
            @if(isset($footer_banner[0]))
                <div class="col-12 d-sm-none">
                    <a href="{{ $footer_banner[0]['url'] }}" class="ad-hover">
                        <img src="{{asset('storage/app/public/banner')}}/{{$footer_banner[0]['photo']}}" loading="lazy" alt=""
                                onerror="this.src='{{theme_asset('assets/img/image-place-holder-2:1.png')}}'"
                                class="dark-support rounded w-100">
                    </a>
                </div>
            @endif
            <!-- for mobile end -->

            @if(auth('customer')->check() && count($order_again)>0)
                <div class="bg-primary-light rounded p-3 d-none d-sm-block">
                    <h3 class="text-primary mb-3 mt-2">{{ translate('Order_Again') }}</h3>
                    <p>{{ translate('Want_to_order_your_usuals') }}? {{ translate('Just_reorder_from_your_previous_orders') }}.</p>

                    <div class="d-flex flex-wrap gap-3 custom-scrollbar" style="--height: 26.5rem">
                        @foreach($order_again as $order)
                            <div class="card rounded-10 flex-grow-1">
                                <div class="p-3">
                                    <h6 class="fs-12 text-primary mb-1">
                                        @if($order['order_status'] =='processing')
                                            {{ translate('packaging') }}
                                        @elseif($order['order_status'] =='failed')
                                            {{ translate('Failed_to_Deliver') }}
                                        @elseif($order['order_status'] == 'all')
                                            {{ translate('all') }}
                                        @else
                                            {{ translate(str_replace('_',' ',$order['order_status'])) }}
                                        @endif
                                    </h6>
                                    <div class="fs-10">{{ translate('on') }} {{date('d M Y',strtotime($order['updated_at']))}}</div>

                                    <div class="bg-light my-2 rounded-10 p-4">
                                        <div class="d-flex align-items-center justify-content-between gap-3">
                                            @foreach($order['details']->take(3) as $key=>$detail)
                                                <div>
                                                    <img width="42" src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$detail['product']['thumbnail'] ?? ''}}" loading="lazy"
                                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                         alt="" class="dark-support rounded">
                                                </div>
                                            @endforeach

                                            @if(count($order['details']) > 3)
                                                <h6 class="fw-medium fs-12 text-center">+{{ count($order['details'])-3 }} <br>
                                                    <a href="{{ route('account-order-details', ['order_id'=>$order['id']]) }}">{{ translate('more') }}</a>
                                                </h6>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                        <div class="">
                                            <h6 class="fs-10 mb-2">{{ translate('Order_ID') }}: #{{ $order['id'] }}</h6>
                                            <h6>{{ translate('Final_Total') }} : {{ \App\CPU\Helpers::currency_converter($order['order_amount']) }}</h6>
                                        </div>
                                        <a href="javascript:" onclick="order_again({{ $order['id'] }})" class="btn btn-primary">{{ translate('order_again') }}</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="d-none d-sm-block">
                    @if($sidebar_banner)
                        <a href="{{ $sidebar_banner['url'] }}">
                            <img src="{{ asset('storage/app/public/banner/'.$sidebar_banner['photo']) }}"
                                 onerror="this.src='{{ theme_asset('assets/img/top-side-banner-placeholder.png') }}'"
                                 alt=""
                                 class="dark-support rounded sidebar-banner-img w-100 h-100">
                        </a>
                    @else
                        <img src="{{ theme_asset('assets/img/top-side-banner-placeholder.png') }}"
                             alt=""
                             class="dark-support rounded sidebar-banner-img w-100">
                    @endif
                </div>

            @endif

            <div class="card">
                <div class="p-3 p-sm-4">
                    <div class="d-flex flex-wrap justify-content-between gap-3 mb-3 mb-sm-4">
                        <h2>
                            <span class="text-primary">{{ translate('Find') }}</span>
                            {{ translate('what_you_need') }}
                        </h2>
                        @php($fwyn = App\Model\Seo::where('meta_type', 'find_what_you_need')->first())
                        <h1 hidden>{{$fwyn->meta_title ?? ''}}</h1>
                    </div>
            
                    {{-- ========== DESKTOP / TABLET (md and up) – 2x2 grid ========== --}}
                    <div class="position-relative d-none d-md-block">
                        <div class="row g-3">
                            @foreach(collect($final_category ?? [])->take(4) as $category)
                                <div class="col-md-6">
                                    <div class="findwy-card h-100">
                                        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3 align-items-start findwy-header">
                                            <div>
                                                <h5 class="mb-1" style="max-width: 16ch;">
                                                    {{ $category['name'] }}
                                                </h5>
                                                
                                            </div>
                    
                                            <a href="{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $category['id'], 'page' => 1]) }}"
                                               class="btn-link">
                                                {{ translate('view_all') }}
                                                <i class="bi bi-chevron-right text-primary"></i>
                                            </a>
                                        </div>
                    
                                        {{-- 3 sub-categories, equally spaced, NO green count --}}
                                        <div class="findwy-items">
                                            @foreach(collect($category['childes'])->take(3) as $sub_category)
                                                <a href="{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $sub_category['id'], 'page' => 1]) }}"
                                                   class="findwy-item">
                                                    <div class="findwy-img">
                                                        <img src="{{ asset('storage/app/public/category') . '/' . $sub_category['icon'] }}"
                                                             onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                             alt=""
                                                             loading="lazy"
                                                             class="dark-support">
                                                    </div>
                                                    <div class="findwy-name">
                                                        {{ $sub_category['name'] }}
                                                    </div>
                                                </a>
                                            @endforeach
                                        </div>
                    
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
            
                    {{-- ========== MOBILE (below md) – stacked cards ========== --}}
                    <div class="position-relative d-md-none mt-3 mt-sm-4">
                        <div class="row g-3">
                            @foreach(collect($final_category ?? [])->take(4) as $category)
                                <div class="col-12">
                                    <div class="findwy-card h-100">
                                        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3 align-items-start findwy-header">
                                            <div>
                                                <h5 class="mb-1 text-truncate" style="max-width: 16ch;">
                                                    {{ $category['name'] }}
                                                </h5>
                                                
                                            </div>
                    
                                            <a href="{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $category['id'], 'page' => 1]) }}"
                                               class="btn-link">
                                                {{ translate('view_all') }}
                                                <i class="bi bi-chevron-right text-primary"></i>
                                            </a>
                                        </div>
                    
                                        <div class="findwy-items">
                                            @foreach(collect($category['childes'])->take(3) as $sub_category)
                                                <a href="{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $sub_category['id'], 'page' => 1]) }}"
                                                   class="findwy-item">
                                                    <div class="findwy-img">
                                                        <img src="{{ asset('storage/app/public/category') . '/' . $sub_category['icon'] }}"
                                                             onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                             alt=""
                                                             loading="lazy"
                                                             class="dark-support">
                                                    </div>
                                                    <div class="findwy-name">
                                                        {{ $sub_category['name'] }}
                                                    </div>
                                                </a>
                                            @endforeach
                                        </div>
                    
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
            
                </div>
            </div>

            <!-- for mobile start -->
            @if(count($random_coupon)>0)
                <div class="col-12 d-sm-none">
                    <div class="bg-primary-light rounded p-3 mt-lg-3">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <h3 class="text-primary my-3">{{ translate('Happy_Club') }}</h3>
                        </div>
                        <p>{{ translate('collect_coupons_from_stores_and_apply_to_get_special_discount_from_stores') }}</p>

                        <div class="d-flex flex-wrap gap-3">
                            @foreach($random_coupon as $coupon)
                            <div class="club-card card custom-border-color hover-shadow flex-grow-1" onclick="coupon_copy('{{ $coupon->code }}')">
                                <div class="d-flex flex-column gap-2 p-3">
                                    <h5 class="d-flex gap-2 align-items-center">
                                        @if($coupon->coupon_type == 'free_delivery')
                                            {{translate($coupon->coupon_type)}}
                                            <img src="{{ theme_asset('assets/img/svg/delivery-car.svg') }}" alt="" class="svg">
                                        @else
                                            {{ $coupon->discount_type == 'amount' ? \App\CPU\Helpers::currency_converter($coupon->discount) : $coupon->discount.'%' }} OFF
                                            <img src="{{ theme_asset('assets/img/svg/dollar.svg') }}" alt="" class="svg">
                                        @endif
                                    </h5>
                                    <h6 class="fs-12">
                                        <span class="text-muted">{{ translate('for') }}</span>
                                        <span class="text-uppercase ">
                                            @if($coupon->seller_id == '0')
                                                {{ translate('All_Shops') }}
                                            @elseif($coupon->seller_id == NULL)
                                                {{ $web_config['name']->value }}
                                            @else
                                                <a class="shop-name" onclick="location.href='{{route('shopView',['id'=>$coupon->seller->shop['id']])}}'">
                                                    {{ isset($coupon->seller->shop) ? $coupon->seller->shop->name : '' }}
                                                </a>
                                            @endif
                                        </span>
                                    </h6>
                                    <h6 class="text-primary fs-12">{{ translate('code') }}: {{ $coupon->code }}</h6>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <div class="col-12 d-sm-none">
                    @if($top_side_banner)
                        <a href="{{ $top_side_banner['url'] }}">
                            <img src="{{asset('storage/app/public/banner')}}/{{$top_side_banner ? $top_side_banner['photo'] : ''}}"
                                    onerror="this.src='{{ theme_asset('assets/img/top-side-banner-placeholder.png') }}'"
                                    alt="" class="dark-support rounded w-100">
                        </a>
                    @else
                        <img src="{{ theme_asset('assets/img/top-side-banner-placeholder.png') }}" class="dark-support rounded w-100">
                    @endif
                </div>
            @endif
            <!-- for mobile end -->
        </div>
    </div>
</section>
@if($web_config['brand_setting'])
<section>
    <div class="container">
        <div class="row py-2">
            @php($brands = App\Model\Brand::active()->take(15)->get())
            @if(isset($brands) && $brands->count() > 0)
                <div class="col-lg-12">
                    <div class="card h-100">
                        <div class="p-30">
                            <div class="d-flex flex-wrap justify-content-between gap-3 mb-3 align-items-center">
                                <h3 class="mb-1"><span class="text-primary">{{ translate('brands') }}</span></h3>
                                <a href="{{route('brands')}}"class="btn-link text-primary">
                                        {{ translate('view_all') }}
                                    </a>
                            </div>
                            <div class="auto-col gap-3">
                                <div class="swiper-container auto-item-width position-relative">
                                    <div class="swiper_three" data-swiper-loop="true" data-swiper-items="auto" data-swiper-margin="20" data-swiper-delay="4000">
                                        <div class="swiper-wrapper text-center">
                                            @foreach($brands as $brand)
                                                <div class="swiper-slide">
                                                    <a href="{{ route('brand', ['brand_name' => Str::slug($brand['name']), 'brand_id' => $brand['id'], 'page' => 1]) }}" class="hover-zoom-in d-flex flex-column gap-2 align-items-center">
                                                        <div class="position-relative">
                                                            <img width="100" src="{{ asset('storage/app/public/brand') }}/{{$brand['image']}}"
                                                                onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                                alt="" loading="lazy" class="dark-support rounded prod-brand-img">
                                                        </div>
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                         <!--Swiper Navigation -->
                                        <div class="swiper-button-next" id="next-brands"></div>
                                        <div class="swiper-button-prev" id="prev-brands"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
@endif