@php
    $categoriesCollection = collect($web_config['main_categories']);

    $maxCategories     = 4;
    $visibleCategories = $categoriesCollection->take($maxCategories);
    $extraCategories   = $categoriesCollection->slice($maxCategories);
@endphp

<!-- Top Offer Bar -->
@php($announcements = App\Model\Announcement::where('status', 1)->get())
@if ($announcements->count() > 0)
<div class="announcement-bar"
     style="background-image:url('{{ theme_asset('assets/img/media/top-offer-bg.png') }}');">
  
  <!-- ✅ Removed class="swiper" to avoid global swiper height rules -->
  <div class="announcement-swiper">
    <div class="swiper-wrapper">
      @foreach($announcements as $announcement)
        <div class="swiper-slide">
          <div class="announcement-text">{{ $announcement['announcement'] }}</div>
        </div>
      @endforeach
    </div>

    <div class="announcement-prev"></div>
    <div class="announcement-next"></div>
  </div>
</div>
@endif

@php($categories = \App\Model\Category::with('childes.childes')->where(['position'=> 0])->priority()->take(11)->get())
@php($brands = \App\Model\Brand::active()->take(15)->get())
@php($country_code = App\CPU\Helpers::get_business_settings('country_code'))
@php($modern_sign_up = App\CPU\Helpers::get_business_settings('modern_sign_up') ?? 0)
<!-- Header -->
<header class="header" style="position: sticky;top: 0;width: 100%;z-index: 999; background: white;transition: all 0.3s ease-in-out;">
    
    <div class="shadow-menu">
        @if($country_code === 'IN')
        <div class="header-top py-2 d-xl-none">
            <!-- MOBILE LOCATION BUTTON -->
            <div class="container">
                <div class="d-flex align-items-center justify-content-center w-100 flex-nowrap">
                    <a onclick="openLocationPopup()" id="locationButtonMobile" class="btn btn-primary btn-sm loc-round-btn">
                        Change Location
                    </a>
                </div>
            </div>
            
        </div>
        @endif
       
        <div class="header-top py-2 d-none">
            
            
            <!-- DESKTOP HEADER -->
            <div class="container">
                <div class="d-flex align-items-center justify-content-between w-100 flex-nowrap">
                    
                    <!-- Phone -->
                    <a href="tel:+{{ $web_config['phone']->value }}" class="d-flex align-items-center gap-2">
                        <i class="bi bi-telephone text-primary"></i>
                        {{ $web_config['phone']->value }}
                    </a>
            
                    <!-- DESKTOP LOCATION BUTTON -->
                    <!--<a onclick="openLocationPopup()" id="locationButtonDesktop" class="loc-round-btn d-none d-xl-block">-->
                    <!--    Change Location-->
                    <!--</a>-->
            
                    <!-- LANGUAGE / CURRENCY / SELLER -->
                    <ul class="nav d-flex align-items-center gap-3">
            
                        <!-- Currency Dropdown -->
                        <li>
                            <div class="language-dropdown">
                                @if($web_config['currency_model']=='multi_currency')
                                    <button type="button" class="border-0 bg-transparent d-flex align-items-center dropdown-toggle text-dark p-0" data-bs-toggle="dropdown">
                                        {{ session('currency_code') }} {{ session('currency_symbol') }}
                                    </button>
                                    <ul class="dropdown-menu" style="--bs-dropdown-min-width: 10rem">
                                        @foreach ($web_config['currencies'] as $currency)
                                            <li onclick="currency_change('{{ $currency['code'] }}')">
                                                <a href="javascript:;">{{ $currency['name'] }}</a>
                                            </li>
                                        @endforeach
                                        <span id="currency-route" data-currency-route="{{ route('currency.change') }}"></span>
                                    </ul>
                                @endif
                            </div>
                        </li>
            
                        <!-- Language Dropdown -->
                        <li>
                            <div class="language-dropdown">
                                <button type="button" class="border-0 bg-transparent d-flex align-items-center dropdown-toggle text-dark p-0" data-bs-toggle="dropdown">
                                    @php( $local = \App\CPU\Helpers::default_lang())
                                    @foreach(json_decode($language['value'], true) as $data)
                                        @if($data['code'] == $local)
                                            <img width="20" src="{{ theme_asset('assets/img/flags') }}/{{ $data['code'] }}.png" class="dark-support" />
                                            {{ ucwords($data['name']) }}
                                        @endif
                                    @endforeach
                                </button>
                                <ul class="dropdown-menu" style="--bs-dropdown-min-width: 10rem">
                                    @foreach(json_decode($language['value'], true) as $data)
                                        @if($data['status'] == 1)
                                            <li>
                                                <a class="d-flex align-items-center gap-2" href="{{ route('lang', [$data['code']]) }}">
                                                    <img width="20" src="{{ theme_asset('assets/img/flags') }}/{{ $data['code'] }}.png" class="dark-support" />
                                                    {{ ucwords($data['name']) }}
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </li>
            
                        <!-- Seller Register -->
                        @if($web_config['seller_registration'])
                        <li>
                            <a href="{{ route('shop.apply') }}" class="d-flex">
                                <div class="fz-16">{{ translate('Become_a') }} {{ translate('Seller') }}</div>
                            </a>
                        </li>
                        @endif
            
                    </ul>
                </div>
            </div>
    
        </div>
        <div class="header-middle border-bottom py-2 d-none d-xl-block">
                <div class="container">
                    <div class="d-flex align-items-center justify-content-start header-row w-100">
                        <a class="logo" href="{{route('home')}}">
                            <img
                                src="{{asset("storage/app/public/company")."/".$web_config['web_logo']->value}}"
                                class="dark-support svg h-45"
                                onerror="this.src='{{theme_asset('assets/img/image-place-holder-2:1.png')}}'"
                                alt="Logo"
                            />
                        </a>
                        
                        
                        <!-- DESKTOP LOCATION BUTTON -->
                        @if($country_code === 'IN')
                        <a href="javascript:void(0)" onclick="openLocationPopup()"
                           id="locationButtonDesktop"
                           class="header-location d-none d-xl-flex align-items-center">
                        
                            <span class="hl-pin">
                                <img src="/images/google-location.png" alt="location" class="hl-map-icon">
                            </span>
                        
                            <span class="hl-text">
                                    <span class="hl-label">Delivering to</span>
                                    <span class="hl-address">
                                        Address....
                                    </span>
                            </span>
                        
                            <span class="hl-chevron">
                                <i class="bi bi-chevron-down"></i>
                            </span>
                        </a>
                        @endif
                        <div class="search-box search-icon-container position-relative flex-grow-1 w-50">
                            <form action="{{route('products')}}" method="get" class="w-100">
                                <div class="position-relative border border-success-subtle rounded-2 overflow-hidden">  <!-- Removed d-flex/align-items-center -->
                                    <i class="bi bi-search fs-6 search-icon"></i>
                                    <input type="search" name="name" class="form-control border-0 shadow-none py-2 small w-100 search-input" 
                                           placeholder="{{ translate('Search_for_items_or_store') }}..." value="{{ request('name') ?? '' }}" onkeyup="global_search()">
                                    <!-- Hidden Inputs -->
                                    <input type="hidden" name="data_from" value="search">
                                    <input type="hidden" name="page" value="1">
                                </div>
                            </form>
                        </div>
                        
                        
                        <div class="offer-btn ms-auto">
                            <!--@if($web_config['header_banner'])-->
                            <!--    <a href="{{ $web_config['header_banner']['url'] }}">-->
                            <!--        <img-->
                            <!--            width="180"-->
                            <!--            src="{{asset('storage/app/public/banner')}}/{{$web_config['header_banner']['photo']}}"-->
                            <!--            onerror="this.src='{{theme_asset('assets/img/header-banner-placeholder.png')}}'"-->
                            <!--            loading="lazy"-->
                            <!--            class="dark-support"-->
                            <!--            alt=""-->
                            <!--        />-->
                            <!--    </a>-->
                            <!--@endif-->
                        <ul class="list-unstyled list-separator mb-0 pe-2">
                                
                                
                                <!-- 👤 Login/Profile Dropdown -->
                        @if(auth('customer')->check())
                            <li class="profile-dropdown">
                                <button
                                    type="button"
                                    class="border-0 bg-transparent d-flex align-items-center dropdown-toggle text-dark p-0"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                >
                                    <!--<span class="avatar overflow-hidden rounded-circle me-2" style="--size: 1.5rem">-->
                                    <!--    <img-->
                                    <!--        loading="lazy"-->
                                    <!--        src="{{ asset('storage/app/public/profile/' . auth('customer')->user()->image) }}"-->
                                    <!--        onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"-->
                                    <!--        class="img-fit"-->
                                    <!--        alt="Profile"-->
                                    <!--    />-->
                                    <!--</span>-->
                                    
                                    <span class="avatar d-inline-flex align-items-center justify-content-center"
                                          style="width: 1.8rem; height: 1.8rem;">
                                        <i class="bi bi-person fs-4"></i>
                                    </span>
                                    
                                    
                                    
                                </button>
                                <ul class="dropdown-menu" style="--bs-dropdown-min-width: 10rem">
                                    <li><a href="{{ route('account-oder') }}">{{ translate('my_order') }}</a></li>
                                    <li><a href="{{ route('user-profile') }}">{{ translate('my_profile') }}</a></li>
                                    <li><a href="{{ route('customer.auth.logout') }}">{{ translate('logout') }}</a></li>
                                </ul>
                            </li>
                        @else
                            <li>
                                <button
                                    class="d-flex align-items-center gap-2 text-uppercase fs-12 bg-transparent border-0 p-0"
                                    data-bs-toggle="modal"
                                    data-bs-target="{{ $modern_sign_up == 1 ? '#otpLoginModal' : '#loginModal' }}"
                                >
                                    <!--<span class="avatar rounded-circle" style="--size: 1.5rem">-->
                                    <!--    <img-->
                                    <!--        loading="lazy"-->
                                    <!--        src="{{ theme_asset('assets/img/image-place-holder.png') }}"-->
                                    <!--        class="img-fit rounded-circle"-->
                                    <!--        alt=""-->
                                    <!--    />-->
                                    <!--</span>-->
                                    
                                    
                                    <!--<span class="avatar d-inline-flex align-items-center justify-content-center"-->
                                    <!--      style="width: 1.8rem; height: 1.8rem;">-->
                                    <!--    <i class="bi bi-person fs-4"></i>-->
                                    <!--</span>-->
                                    
                                    <span class="hover-primary">{{ translate('login') }} / {{ translate('register') }}</span>
                                </button>
                            </li>
                        @endif
                        
                                    <li class="d-none d-xl-block">
                                        @if(auth('customer')->check())
                                        <a href="{{ route('wishlists') }}" class="position-relative">
                                            <i class="bi bi-heart fs-5"></i>
                                            <span class="count wishlist_count_status">{{session()->has('wish_list')?count(session('wish_list')):0}}</span>
                                        </a>
                                        @else
                                            <a href="javascript:" class="position-relative" data-bs-toggle="modal"
                                               data-bs-target="#loginModal">
                                                <i class="bi bi-heart fs-5"></i>
                                            </a>
                                        @endif
                
                                    </li>
                        
                                <li class="d-none d-xl-block" id="cart_items">
                                    @include('theme-views.layouts.partials._cart')
                                </li>
                            </ul>    
                        </div>
                    </div>
                </div>
            </div>
        <!--<div class="header-main love-sticky py-2 py-lg-3 py-xl-0 shadow-sm">-->
        <div class="header-main py-1 py-lg-3 py-xl-0">
                <div class="container">
                    <!-- Aside -->
                    <aside class="aside d-flex flex-column d-xl-none">
                        <div class="aside-close p-3 pb-2">
                            <i class="bi bi-x-lg"></i>
                        </div>
                        <!-- Aside Body -->
                        <div>
                            <div class="aside-body" data-trigger="scrollbar">
                                <!-- Search -->
                                <form action="{{route('products')}}" class="mb-3">
                                    <div class="search-bar">
                                        <input type="search" name="name" class="form-control search-bar-input-mobile" autocomplete="off" placeholder="{{ translate('Search_for_items') }}...">
                                        <input name="data_from" value="search" hidden="">
                                        <input name="page" value="1" hidden="">
                                        <button type="submit">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                    <div class="card search-card __inline-13 position-absolute z-99 w-100 bg-white start-0 search-result-box d--none"></div>
                                </form>
        
                                <!-- Nav -->
                                <ul class="main-nav nav">
                                    <li>
                                        <a href="{{route('categories')}}#">{{ translate('categories') }}</a>
                                        <!-- Sub Menu -->
                                        <ul class="sub_menu">
                                            @foreach($categories as $key=>$category)
                                            <li>
                                                <a href="javascript:" onclick="location.href='{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $category['id'], 'page' => 1]) }}'">
                                                    {{$category['name']}}
                                                </a>
                                                @if ($category->childes->count() > 0)
                                                    <ul class="sub_menu">
                                                        @foreach($category['childes'] as $subCategory)
                                                        <li>
                                                            <a href="javascript:" onclick="location.href='{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $subCategory['id'], 'page' => 1]) }}'">
                                                                {{$subCategory['name']}}
                                                            </a>
                                                            @if($subCategory->childes->count()>0)
                                                            <ul class="sub_menu">
                                                                @foreach($subCategory['childes'] as $subSubCategory)
                                                                    <li>
                                                                        <a href="{{ route('category', ['category_name' => Str::slug($category['name'] ?? 'category') ?: 'category', 'category_id' => $subSubCategory['id'], 'page' => 1]) }}">
                                                                            {{$subSubCategory['name']}}
                                                                        </a>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                            @endif
                                                        </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    <li>
                                        <a href="{{route('home')}}">{{ translate('Home') }}</a>
                                    </li>
                                    @if($web_config['featured_deals']->count()>0 || $web_config['flash_deals'])
                                    <li hidden>
                                        <a href="javascript:">{{ translate('Offers')}}</a>
                                        <ul class="sub_menu">
                                            @if($web_config['featured_deals']->count()>0)
                                            <li><a href="{{route('products',['data_from'=>'featured_deal'])}}">{{ translate('Featured_Deal') }}</a></li>
                                            @endif
        
                                            @if($web_config['flash_deals'])
                                            <li><a href="{{route('flash-deals',[$web_config['flash_deals']?$web_config['flash_deals']['id']:0])}}">{{ translate('Flash_Deal') }}</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                    @endif
        
                                    @if($web_config['business_mode'] == 'multi')
                                    <li>
                                        <a href="javascript:">{{ translate('stores') }}</a>
                                        <!-- Sub Menu -->
                                        <ul class="sub_menu">
                                            @foreach($web_config['shops'] as $shop)
                                                <li>
                                                    <a href="{{route('shopView',['id'=>$shop['id']])}}">{{Str::limit($shop->name, 14)}}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    @endif
        
                                    @if($web_config['brand_setting'])
                                    <li>
                                        <a href="javascript:">{{ translate('brands') }}</a>
                                        <!-- Sub Menu -->
                                        <ul class="sub_menu">
                                            @foreach($brands as $brand)
                                                <li>
                                                    <a href="{{ route('brand', ['brand_name' => Str::slug($brand['name']), 'brand_id' => $brand['id'], 'page' => 1]) }}">{{ $brand->name }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                    @endif
        
                                    <li>
                                        <a class="d-flex gap-2 align-items-center" href="{{route('products',['data_from'=>'discounted','page'=>1])}}">
                                            {{ translate('Discounted_Products')}}
                                            <i class="bi bi-patch-check-fill text-warning"></i>
                                        </a>
                                    </li>
        
                                    @if($web_config['seller_registration'])
                                    <li class="d-xl-none">
                                        <a href="{{route('shop.apply')}}" class="d-flex">
                                            <div class="fz-16">{{ translate('Become_a')}} {{ translate('Seller')}}</div>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                                <!-- End Nav -->
                            </div>
        
                            <div class="d-flex align-items-center gap-2 justify-content-between p-4">
                                <span class="text-dark">{{ translate('theme_mode') }}</span>
                                <div class="theme-bar p-1">
                                    <button class="light_button active">
                                        <img src="{{theme_asset('assets/img/svg/light.svg')}}" alt="" class="svg">
                                    </button>
                                    <button class="dark_button">
                                        <img src="{{theme_asset('assets/img/svg/dark.svg')}}" alt="" class="svg">
                                    </button>
                                </div>
                            </div>
                        </div>
        
                        @if(auth('customer')->check())
                        <div class="d-flex justify-content-center mb-5 pb-5 mt-auto px-4">
                            <a href="{{route('customer.auth.logout')}}" class="btn btn-primary w-100">{{ translate('logout') }}</a>
                        </div>
                        @else
                            <div class="d-flex justify-content-center mb-5 pb-5 mt-auto px-4">
                                <a href="" data-bs-toggle="modal" data-bs-target="#loginModal" class="btn btn-primary w-100">
                                    {{ translate('login') }} / {{ translate('register') }}
                                </a>
                            </div>
                        @endif
                    </aside>
        
                    <div class="d-flex justify-content-between align-items-center position-relative">
        
                        <!-- Mobile Logo and Search Bar -->
                        <div class="d-xl-none d-flex align-items-center w-100 header-bar">
                            <a class="logo" href="{{ route('home') }}">
                                <img
                                    src="{{ asset('storage/app/public/company') . '/' . $web_config['web_logo']->value }}"
                                    onerror="this.src='{{ theme_asset('assets/img/image-place-holder-2:1.png') }}'"
                                    class="dark-support svg h-45"
                                    alt="Logo"
                                />
                            </a>
                    
                            <div class="search-box search-icon-container position-relative flex-grow-1 ms-3">
                                <form action="{{ route('products') }}" method="get" class="w-100">
                                    <div class="d-flex align-items-center border border-success-subtle rounded-2 overflow-hidden">
                                        <i class="bi bi-search fs-6 search-icon"></i>
                                        <input type="search"
                                               name="name"
                                               class="form-control border-0 shadow-none py-2 small flex-grow-1 search-input"
                                               placeholder="{{ translate('Search_for_items_or_store') }}..."
                                               value="{{ request('name') ?? '' }}"
                                               onkeyup="global_search()" />
                                        <input type="hidden" name="data_from" value="search">
                                        <input type="hidden" name="page" value="1">
                                    </div>
                                </form>
                            </div>
                        </div>
                    
                        <!-- Main Navigation Wrapper -->
                        <div class="d-none d-xl-flex align-items-center gap-3 categories-stretch">
                            <div class="nav-wrapper">
                                <ul class="nav main-menu align-items-center d-none d-xl-flex flex-wrap justify-content-between">
                                    <!-- 1️⃣ Home -->
                                    <li class="{{ request()->is('/') ? 'active' : '' }}">
                                        <a href="{{ route('home') }}">{{ translate('Home') }}</a>
                                    </li>
                    
                                    <!-- 2️⃣ Brands (Optional) -->
                                    @if(!empty($brands) && $web_config['brand_setting'])
                                        <li>
                                            <a class="cursor-pointer">{{ translate('brands') }}</a>
                                            <div class="sub-menu megamenu p-3" style="--bs-dropdown-min-width: max-content">
                                                <div class="d-flex gap-4">
                                                    <div class="column-2">
                                                        @foreach($brands as $brand)
                                                            <a href="{{ route('brand', ['brand_name' => Str::slug($brand['name']), 'brand_id' => $brand['id'], 'page' => 1]) }}"
                                                               class="media gap-3 align-items-center border-bottom">
                                                                <div class="avatar rounded-circle" style="--size: 1.25rem">
                                                                    <img
                                                                        src="{{ asset('storage/app/public/brand') . '/' . $brand->image }}"
                                                                        onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                                        loading="lazy"
                                                                        class="img-fit rounded-circle dark-support"
                                                                        alt=""
                                                                    />
                                                                </div>
                                                                <div class="media-body text-truncate" style="--width: 7rem">
                                                                    {{ $brand->name }}
                                                                </div>
                                                            </a>
                                                        @endforeach
                                                        <div class="d-flex">
                                                            <a href="{{ route('brands') }}" class="fw-bold text-primary d-flex justify-content-center">
                                                                {{ translate('view_all') }}...
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </li>
                                    @endif
                    
                                    <!-- 3️⃣ Discounted products -->
                                    @if ($web_config['discount_product'] > 0)
                                        <li>
                                            <a class="d-flex gap-2 align-items-center {{ request()->is('/') ? 'active' : '' }}"
                                               href="{{ route('products', ['data_from' => 'discounted', 'page' => 1]) }}">
                                                {{ translate('discounted_products') }}
                                            </a>
                                        </li>
                                    @endif
                                    
                                    <!-- Visible categories -->
                                    @foreach($visibleCategories as $category)
                                    <li>
                                        <a href="{{ route('category', [
                                            'category_name' => Str::slug($category['name']),
                                            'category_id' => $category['id'],
                                            'page' => 1
                                        ]) }}">
                                            {{ $category['name'] }}
                                        </a>
                                    </li>
                                    @endforeach
                                    
                                    
                                    
                                    <!-- More Dropdown -->
                                    @if($extraCategories->isNotEmpty())
                                    <li class="dropdown more-category-dropdown">
                                    
                                        <a class="cursor-pointer">
                                            {{translate('more')}}
                                            <!-- <i class="bi bi-chevron-down ms-1"></i>-->
                                        </a>
                                    
                                        <div class="sub-menu megamenu extra-category-menu p-3">
                                    
                                            <!-- Scroll Area -->
                                            <div class="category-scroll">
                                                <div class="row g-2">
                                    
                                                    @foreach($extraCategories as $category)
                                                    <div>
                                    
                                                        <a href="{{ route('category', [
                                                            'category_name' => Str::slug($category['name']),
                                                            'category_id' => $category['id'],
                                                            'page' => 1
                                                        ]) }}"
                                                        class="category-item d-flex align-items-center">
                                    
                                                            <div class="category-icon">
                                                                <img src="{{ asset('storage/app/public/category') . '/' . $category['icon'] }}"
                                                                     onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                                     loading="lazy"
                                                                     alt="">
                                                            </div>
                                    
                                                            <div class="category-name">
                                                                {{ $category['name'] }}
                                                            </div>
                                    
                                                        </a>
                                    
                                                    </div>
                                                    @endforeach
                                    
                                                </div>
                                            </div>
                                    
                                            <!-- View All Button -->
                                            <div class="mt-3">
                                                <a href="{{ route('categories') }}" class="btn btn-primary w-100 btn-sm">
                                                    View All Categories
                                                </a>
                                            </div>
                                    
                                        </div>
                                    </li>
                                    @endif
                    
                                    <!-- 6️⃣ Stores -->
                                    @if($web_config['business_mode'] == 'multi')
                                        <li>
                                            <a class="cursor-pointer">{{ translate('stores') }}</a>
                                            <div class="sub-menu megamenu p-3" style="--bs-dropdown-min-width: max-content">
                                                <div class="d-flex gap-5">
                                                    <div class="column-2 row-gap-3">
                                                        @foreach($web_config['shops'] as $shop)
                                                            <a href="{{ route('shopView', ['id' => $shop['id']]) }}"
                                                               class="media gap-3 align-items-center border-bottom">
                                                                <div class="avatar rounded" style="--size: 2.5rem">
                                                                    <img
                                                                        src="{{ asset('storage/app/public/shop') . '/' . $shop->image }}"
                                                                        onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                                        loading="lazy"
                                                                        class="img-fit rounded dark-support"
                                                                        alt=""
                                                                    />
                                                                </div>
                                                                <div class="media-body text-truncate" style="--width: 7rem" title="Morning Mart">
                                                                    {{ Str::limit($shop->name, 14) }}
                                                                </div>
                                                            </a>
                                                        @endforeach
                                                        <div class="d-flex">
                                                            <a href="{{ route('sellers') }}"
                                                               class="fw-bold text-primary d-flex justify-content-center">
                                                                {{ translate('view_all') }}...
                                                            </a>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <a href="#">
                                                            <img
                                                                width="277"
                                                                src="{{ theme_asset('assets/img/media/super-market.png') }}"
                                                                class="dark-support"
                                                                alt=""
                                                            />
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    
                    </div>
        
        
                </div>
             </div>
    </div>
    
    <script>
    function openLocationPopup() {
        document.getElementById("locationPopup").style.display = "flex";
    }
    </script>
</header>

<script>
function scrollCategory(direction) {
    const container = document.getElementById('categoryScroll');
    const scrollAmount = 200; // Adjust scroll speed
    container.scrollBy({
        left: direction === 'left' ? -scrollAmount : scrollAmount,
        behavior: 'smooth'
    });
}
</script>


<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper !== 'undefined') {
      new Swiper('.announcement-swiper', {
        loop: true,
        slidesPerView: 1,
        autoHeight: false,
        autoplay: {
          delay: 3500,
          disableOnInteraction: false
        },
        navigation: {
          nextEl: '.announcement-next',
          prevEl: '.announcement-prev'
        }
      });
    }
  });
</script>


