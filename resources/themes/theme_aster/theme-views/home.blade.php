@extends('theme-views.layouts.app')
@php
    // Dynamic Title (priority: page meta → global meta → company name)
    $meta_title = $web_config['company_meta_title'] ? $web_config['company_meta_title']->value : $web_config['name']->value.' '.translate('Online Shopping').' | '.$web_config['name']->value.' '.translate(' Ecommerce');

    // Dynamic Description (priority: page meta → global meta → short about text)
    $meta_description = $web_config['company_meta_description'] ?  $web_config['company_meta_description']->value : Str::limit(strip_tags($web_config['about']->value ?? ''), 160);
      
@endphp
@section('title', $meta_title)
@push('css_or_js')
    <meta name="description" content="{{ $meta_description }}" />
    <meta property="og:image" content="{{asset('storage/app/public/company')}}/{{$web_config['web_logo']->value}}"/>
    <meta property="og:title" content="Welcome To {{$meta_title}} Home"/>
    <meta property="og:url" content="{{env('APP_URL')}}">
    <meta property="og:description" content="{!! substr($web_config['about']->value,0,100) !!}">

    <meta property="twitter:card" content="{{asset('storage/app/public/company')}}/{{$web_config['web_logo']->value}}"/>
    <meta property="twitter:title" content="Welcome To {{$meta_title}} Home"/>
    <meta property="twitter:url" content="{{env('APP_URL')}}">
    <meta property="twitter:description" content="{!! substr($meta_description,0,100) !!}">
@endpush

@section('content')
    <main class="main-content d-flex flex-column gap-3 py-3">
        @if (!empty($coupon_banner))
            <section class="position-relative">
                <div class="container">
                    <div class="position-relative d-inline-block">
                        <!-- Clickable Banner -->
                        <a href="" class="ad-hover">
                            <img src="{{ asset('storage/app/public/banner') }}/{{$coupon_banner['photo']}}" 
                                 loading="lazy" alt=""
                                 onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2:1.png') }}'"
                                 class="dark-support rounded w-100">
                        </a>
                        <input type="text" id="copycouponCode" value="{{ $coupon_banner['url'] }}" 
                                                      hidden>
                        <!-- Copy Button -->
                        <button class="btn btn-primary position-absolute"
                                style="bottom: 10px; left: 10px; padding: 8px 12px;"
                                onclick="copyCoupon()">
                            {{ translate('Copy Code') }}
                        </button>
                    </div>
                </div>
            </section>
        @endif
        
        <!-- Main Banner -->
        @include('theme-views.partials._main-banner')

        <!-- Flash Deal -->
        @if ($flash_deals)
            @include('theme-views.partials._flash-deals',['flash_deals'=>$flash_deals])
        @endif
        
        <!-- Happy Deal -->
        @if ($happy_hours_deals)
            @include('theme-views.partials._happy-hours-deals',['happy_hours_deals'=>$happy_hours_deals])
        @endif

        <!-- Find What You Need -->
        @include('theme-views.partials._find-what-you-need')

        <!-- Top Stores -->
        @if ($web_config['business_mode'] == 'multi' && count($top_sellers) > 0)
            @include('theme-views.partials._top-stores')
        @endif

        <!-- Featured Deals -->
        @if ($featured_deals->count()>0)
            @include('theme-views.partials._featured-deals',['featured_deals' => $featured_deals])
        @endif

        <!-- Recommended For You -->
        @include('theme-views.partials._recommended-product')

        <!-- More Stores -->
        @if($web_config['business_mode'] == 'multi')
            @include('theme-views.partials._more-stores')
        @endif
        
        <!-- Today’s Best Deal an Just for you -->
        @include('theme-views.partials._best-deal-just-for-you')

        <!-- Home Categories -->
        @include('theme-views.partials._home-categories')

        <!-- Call To Action -->
        @if (isset($main_section_banner))
        <section class="">
            <div class="container">
                <!-- Mobile Banner (Visible only on mobile) -->
                <div class="position-relative d-md-none overflow-hidden rounded">
                    <a href="{{ $main_section_banner['url'] ?? '' }}" class="h-100">
                        <img src="{{asset('storage/app/public/banner')}}/{{$main_section_banner['photo'] ?? ''}}" loading="lazy"
                             onerror="this.src='{{theme_asset('assets/img/image-place-holder-2:1.png')}}'"
                             alt="" class="dark-support rounded">
                    </a>
                </div>


                <div class="py-5 rounded position-relative d-none d-md-none d-xl-block">
                    <img src="{{asset('storage/app/public/banner')}}/{{$main_section_banner ? $main_section_banner['photo'] : ''}}"
                         onerror="this.src='{{theme_asset('assets/img/main-section-banner-placeholder.png')}}'"
                         alt="" class="rounded position-absolute dark-support img-fit start-0 top-0 index-n1 flipX-in-rtl">
                    <div class="row justify-content-center">
                        <div class="col-10 py-4">
                            <h6 class="text-primary mb-2">{{ translate('Don’t_Miss_Todays_Deal') }}!</h6>
                            <h2 class="fs-2 mb-4 absolute-dark">{{ translate('Let’s_Shop_Today') }}</h2>
                            <div class="d-flex">
                                <a href="{{$main_section_banner ? $main_section_banner->url:''}}" class="btn btn-primary fs-16">{{ translate('Shop_Now') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endif
    </main>
@endsection

