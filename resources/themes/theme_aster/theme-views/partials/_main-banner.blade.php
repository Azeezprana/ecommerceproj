<section class="banner">
    <div class="container">
        <div class="card moble-border-0 py-0">
            <div class="p-0 p-sm-3 m-sm-1">

                <div class="row g-3">

                    <!-- COLUMN 1: MAIN BANNER -->
                    <div class="col-12 col-xl-6">
                        <div class="main-banner-container">
                            <div class="swiper" data-swiper-loop="true">
                                <div class="swiper-wrapper">
                                    @foreach($main_banner as $banner)
                                        <div class="swiper-slide">
                                            <a href="{{ $banner['url'] ?? 'javascript:' }}">
                                                <img src="{{ asset('storage/app/public/banner/'.$banner['photo']) }}"
                                                     class="w-100 h-100 object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2_1.png') }}'">
                                             </a>
                                        </div>
                                    @endforeach
                                    @if(count($main_banner)==0)
                                        <img src="{{theme_asset('assets/img/image-place-holder-2_1.png')}}" loading="lazy"
                                             alt="" class="dark-support rounded">
                                    @endif
                                </div>
                                <div class="swiper-pagination"></div>
                            </div>
                        </div>
                    </div>

                    <!-- COLUMN 2: FOOTER BANNERS -->
                    <div class="col-12 col-xl-3">
                        <div class="row g-3">
                            @foreach(collect($footer_banner ?? [])->take(2) as $banner)
                                <div class="col-6 col-xl-12">
                                    <a href="{{ $banner['url'] ?? 'javascript:' }}">
                                        <img src="{{ asset('storage/app/public/banner/'.$banner['photo']) }}"
                                             class="w-100 rounded object-fit-cover"
                                             onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2_1.png') }}'">
                                    </a>
                                </div>
                            @endforeach
                            @if(count($footer_banner)==0)
                            <div class="col-6 col-xl-12">
                                <a href="#">
                                    <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                         class="w-100 rounded object-fit-cover"
                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2_1.png') }}'">
                                </a>
                            </div>
                            <div class="col-6 col-xl-12">
                                <a href="#">
                                    <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                         class="w-100 rounded object-fit-cover"
                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2_1.png') }}'">
                                </a>
                            </div>
                            @endif
                            @if(count($footer_banner)==1)
                            <div class="col-6 col-xl-12">
                                <a href="#">
                                    <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                         class="w-100 rounded object-fit-cover"
                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2_1.png') }}'">
                                </a>
                            </div>
                            @endif
                            
                        </div>
                    </div>

                    <!-- COLUMN 3: HAPPY CLUB (UNCHANGED DESIGN) -->
                    <div class="col-12 col-xl-3">

                        @if(count($random_coupon ?? []) > 0)
                            <div class="happy-club-box">

                                <!-- SAME HEADER -->
                                <div class="hc-header">
                                    <!--<h3>{{ translate('Happy_Club') }}</h3>-->
                                    <h3>{{ translate('Offers_&_Deals') }}</h3>
                                    <!--<p>-->
                                    <!--    {{ translate('collect_coupons_from_stores_and_apply_to_get_special_discount_from_stores') }}-->
                                    <!--</p>-->
                                     <p>{{translate('Use_the_following_coupons_&_offers_at_checkout')}}:</p>
                                </div>

                                <!-- SAME COUPON LIST -->
                                <div class="hc-coupon-list">
                                    @foreach(collect($random_coupon)->take(3) as $coupon)
                                        <div class="hc-coupon-card"
                                             onclick="coupon_copy('{{ $coupon->code }}')">

                                            <div class="hc-left">
                                                <h5>
                                                    {{ $coupon->discount_type == 'amount'
                                                        ? \App\CPU\Helpers::currency_converter($coupon->discount)
                                                        : $coupon->discount.'%' }} OFF
                                                </h5>

                                                <h6 class="fs-12">
                                                    {{ $coupon->seller_id == '0'
                                                        ? translate('All_Shops')
                                                        : ($coupon->seller->shop->name ?? '') }}
                                                </h6>

                                                <span class="hc-min">
                                                    {{ translate('Minimum Purchase') }}:
                                                    {{ \App\CPU\Helpers::currency_converter($coupon->min_purchase) }}
                                                </span>
                                            </div>

                                            <div class="hc-right">
                                                <span class="hc-code">{{ $coupon->code }}</span>
                                                <span class="hc-apply">{{ translate('Copy') }}</span>
                                            </div>

                                        </div>
                                    @endforeach
                                    
                                    @if(count($random_coupon)==2)
                                        <div class="col-6 col-xl-12">
                                            <a href="#">
                                                <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                                     class="w-100 rounded object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-4_1.png') }}'">
                                            </a>
                                        </div>
                                    @endif
                                    @if(count($random_coupon)==1)
                                        <div class="col-6 col-xl-12">
                                            <a href="#">
                                                <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                                     class="w-100 rounded object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-4_1.png') }}'">
                                            </a>
                                        </div>
                                        <div class="col-6 col-xl-12 mt-2">
                                            <a href="#">
                                                <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                                     class="w-100 rounded object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-4_1.png') }}'">
                                            </a>
                                        </div>
                                    @endif
                                    @if(count($random_coupon)==0)
                                        <div class="col-6 col-xl-12">
                                            <a href="#">
                                                <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                                     class="w-100 rounded object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-4_1.png') }}'">
                                            </a>
                                        </div>
                                        <div class="col-6 col-xl-12 mt-2">
                                            <a href="#">
                                                <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                                     class="w-100 rounded object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-4_1.png') }}'">
                                            </a>
                                        </div>
                                        <div class="col-6 col-xl-12 mt-2">
                                            <a href="#">
                                                <img src="{{theme_asset('assets/img/image-place-holder-2:1.png')}}"
                                                     class="w-100 rounded object-fit-cover"
                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder-4_1.png') }}'">
                                            </a>
                                        </div>
                                    @endif
                                </div>

                            </div>
                        @endif

                    </div>

                </div>

            </div>
        </div>
    </div>
</section>
