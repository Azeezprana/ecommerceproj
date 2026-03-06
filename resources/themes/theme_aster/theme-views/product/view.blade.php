

<style>
    .custom-filter-box {
    background: #ffffff;
    border: 1px solid #e5e7eb;   /* Light border */
    border-radius: 8px;          /* Rounded corners */
    padding: 8px 14px;           /* Inner spacing */
    display: flex;
    align-items: center;
}

.custom-filter-box .dropdown-toggle {
    color: #000 !important;
}

.custom-filter-box:hover {
    background: #f9f9f9;         /* Optional hover effect */
}
</style>


@extends('theme-views.layouts.app')

@section('title', $meta_title ?? (translate(str_replace(['-', '_', '/'],' ',$data['data_from'])).' '.translate('products')))

@push('css_or_js')
    <meta property="og:image" content="{{asset('storage/app/public/company')}}/{{$web_config['web_logo']}}"/>
    <meta property="og:title" content="Products of {{$web_config['name']}} "/>
    <meta property="og:url" content="{{env('APP_URL')}}">
    <meta property="og:description" content="{!! substr($web_config['about']->value,0,100) !!}">

    <meta property="twitter:card" content="{{asset('storage/app/public/company')}}/{{$web_config['web_logo']}}"/>
    <meta property="twitter:title" content="Products of {{$web_config['name']}}"/>
    <meta property="twitter:url" content="{{env('APP_URL')}}">
    <meta property="twitter:description" content="{!! substr($web_config['about']->value,0,100) !!}">
    
@endpush

@section('content')

    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 pt-3">
        <!-- Product -->
        <section>
            <div class="container">
                <div class="mb-3">
                    <div class="card-body">
                        <div class="row gy-2 align-items-center">
                            <div class="col-lg-4">
                                <h3 class="mb-1">{{translate(str_replace(['-', '_', '/'],' ',$data['data_from']))}} {{translate('products')}}</h3>
                                <nav aria-label="breadcrumb">
                                    <ol class="breadcrumb fs-12 mb-0">
                                      <li class="breadcrumb-item"><a href="#">{{ translate('home') }}</a></li>
                                      @if($data['data_from'] == 'category')
                                      <li class="breadcrumb-item"><a href="{{route('categories')}}">{{ translate('categories') }}</a></li>
                                      
                                      <li class="breadcrumb-item" aria-current="page">
                                            <a href="{{ route('category', [
                                                'category_name' => Str::slug(request('name')),
                                                'category_id'   => request('id'),
                                                'page'          => 1
                                            ]) }}">
                                                {{ request('name') ? translate(request('name')) : '' }}
                                            </a>
                                        </li>
                                        
                                      @endif
                                      @if($data['data_from'] == 'brand')
                                      <li class="breadcrumb-item"><a href="{{route('brands')}}">{{ translate('brands') }}</a></li>
                                      
                                      <li class="breadcrumb-item" aria-current="page">
                                            <a href="{{ route('brand', [
                                                'brand_name' => Str::slug(request('name')),
                                                'brand_id'   => request('id'),
                                                'page'          => 1
                                            ]) }}">
                                                {{ request('name') ? translate(request('name')) : '' }}
                                            </a>
                                        </li>
                                      
                                      
                                      @endif
                                    </ol>
                                  </nav>
                            </div>
                            <div class="col-lg-8">
                               <div class="product-toolbar">
                            
                                    <!-- FILTERS -->
                                    <div class="product-filters">
                                        <!-- SORT BY -->
                                        <div class="filter-box">
                                            <div class="filter-inner">
                                                <div class="filter-label">
                                                    <i class="bi bi-sort-up-alt"></i>
                                                    <span class="d-none d-sm-inline-block">{{translate('Sort_by')}} :</span>
                                                </div>
                                                <div class="dropdown product_view_sort_by">
                                                    <button
                                                        type="button"
                                                        class="filter-btn dropdown-toggle"
                                                        data-bs-toggle="dropdown"
                                                        aria-expanded="false">
                                                        {{translate('default')}}
                                                    </button>
                            
                                                    <ul class="dropdown-menu dropdown-menu-end" id="sort_by_list">
                                                        <li class="sort_by-latest selected" data-value="latest">
                                                            <a href="javascript:" onclick="filter('latest','{{translate('default')}}')">
                                                                {{translate('default')}}
                                                            </a>
                                                        </li>
                                                        <li class="sort_by-high-low" data-value="high-low">
                                                            <a href="javascript:" onclick="filter('high-low','{{translate('High_to_Low_Price')}}')">
                                                                {{translate('High_to_Low_Price')}}
                                                            </a>
                                                        </li>
                                                        <li class="sort_by-low-high" data-value="low-high">
                                                            <a href="javascript:" onclick="filter('low-high','{{translate('Low_to_High_Price')}}')">
                                                                {{translate('Low_to_High_Price')}}
                                                            </a>
                                                        </li>
                                                        <li class="sort_by-a-z" data-value="a-z">
                                                            <a href="javascript:" onclick="filter('a-z','{{translate('A_to_Z_Order')}}')">
                                                                {{translate('A_to_Z_Order')}}
                                                            </a>
                                                        </li>
                                                        <li class="sort_by-z-a" data-value="z-a">
                                                            <a href="javascript:" onclick="filter('z-a','{{translate('Z_to_A_Order')}}')">
                                                                {{translate('Z_to_A_Order')}}
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                            
                                        <!-- SHOW PRODUCT -->
                                        <div class="filter-box">
                                            <div class="filter-inner">
                                                <div class="filter-label">
                                                    <i class="bi bi-sort-up-alt"></i>
                                                    <span class="d-none d-sm-inline-block">{{translate('Show_Product')}} :</span>
                                                </div>
                                                <div class="dropdown">
                                                    <button
                                                        type="button"
                                                        class="filter-btn dropdown-toggle"
                                                        data-bs-toggle="dropdown"
                                                        aria-expanded="false">
                                                        {{$data['data_from']=="best-selling"||$data['data_from']=="top-rated"||$data['data_from']=="featured_deal"||$data['data_from']=="latest"||$data['data_from']=="most-favorite"
                                                        ? str_replace(['-', '_', '/'], ' ', translate($data['data_from']))
                                                        : translate('Choose Option')}}
                                                    </button>
                            
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li class="{{$data['data_from']=='latest'? 'selected':''}}">
                                                            <a href="{{route('products',['id'=> $data['id'],'data_from'=>'latest','page'=>1])}}">
                                                                {{translate('Latest_Products')}}
                                                            </a>
                                                        </li>
                                                        <li class="{{$data['data_from']=='best-selling'? 'selected':''}}">
                                                            <a href="{{route('products',['id'=> $data['id'],'data_from'=>'best-selling','page'=>1])}}">
                                                                {{translate('Best_Selling')}}
                                                            </a>
                                                        </li>
                                                        <li class="{{$data['data_from']=='top-rated'? 'selected':''}}">
                                                            <a href="{{route('products',['id'=> $data['id'],'data_from'=>'top-rated','page'=>1])}}">
                                                                {{translate('Top_Rated')}}
                                                            </a>
                                                        </li>
                                                        <li class="{{$data['data_from']=='most-favorite'? 'selected':''}}">
                                                            <a href="{{route('products',['id'=> $data['id'],'data_from'=>'most-favorite','page'=>1])}}">
                                                                {{translate('Most_Favorite')}}
                                                            </a>
                                                        </li>
                                                        @if($web_config['featured_deals'])
                                                        <li class="{{$data['data_from']=='featured_deal'? 'selected':''}}">
                                                            <a href="{{route('products',['id'=> $data['id'],'data_from'=>'featured_deal','page'=>1])}}">
                                                                {{translate('Featured_Deal')}}
                                                            </a>
                                                        </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                            
                                    <!-- VIEW TOGGLE -->
                                    <div class="view-toggle">
                                        <ul class="product-view-option">
                                            <li>
                                                <label>
                                                    <input type="radio" name="product_view" value="grid-view" hidden
                                                        {{(session()->get('product_view_style') == 'grid-view'?'checked':'')}}>
                                                    <span><i class="bi bi-grid-fill"></i> {{translate('Grid_View')}}</span>
                                                </label>
                                            </li>
                                            <li>
                                                <label>
                                                    <input type="radio" name="product_view" value="list-view" hidden
                                                        {{(session()->get('product_view_style') == 'list-view'?'checked':'')}}>
                                                    <span><i class="bi bi-list-ul"></i> {{translate('List_View')}}</span>
                                                </label>
                                            </li>
                                        </ul>
                            
                                        <button class="toggle-filter square-btn btn btn-outline-primary rounded d-lg-none">
                                            <i class="bi bi-funnel"></i>
                                        </button>
                                    </div>
                            
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flexible-grid lg-down-1 gap-3 mb-3" style="--width: 16rem">
                    <div class="card filter-toggle-aside">
                        <div class="d-flex d-lg-none pb-0 p-3 justify-content-end">
                            <button class="filter-aside-close border-0 bg-transparent">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <div class="card-body d-flex flex-column gap-4">
                            
                            
                            <!-- Price -->
                            <div>
                                <h6 class="mb-3">{{translate('Price')}}</h6>
                                <div class="d-flex align-items-end gap-2">
                                    <div class="form-group">
                                        <label for="min_price" class="mb-1">{{translate('Min')}}</label>
                                        <input type="number" id="min_price" class="form-control form-control--sm" placeholder="$0">
                                    </div>
                                    <div class="mb-2">-</div>
                                    <div class="form-group">
                                        <label for="max_price" class="mb-1">{{translate('Max')}}</label>
                                        <input type="number" id="max_price" class="form-control form-control--sm" placeholder="$1,000">
                                    </div>
                                    <button class="btn btn-primary py-1 px-2 fs-13" onclick="sortByfilterBy()"><i class="bi bi-chevron-right"></i></button>
                                </div>

                                <section class="range-slider">
                                    <span class="full-range"></span>
                                    <span class="incl-range"></span>
                                    <input name="rangeOne" value="0" min="0" max="10000" step="1" type="range" id="price_rangeMin">
                                    <input name="rangeTwo" value="5000" min="0" max="10000" step="1" type="range" id="price_rangeMax">
                                </section>
                            </div>
                            
                            <!-- Categories -->
                            <div>
                                <h6 class="mb-3">{{translate('Categories')}}</h6>
                                @php($categories=\App\CPU\CategoryManager::parents())
                                <div class="products_aside_categories">
                                    <ul class="common-nav flex-column nav custom-scrollbar flex-nowrap custom_common_nav">
                                        @foreach($categories as $category)
                                        <li>
                                            <div class="d-flex justify-content-between">
                                                <a href="{{ route('category', ['category_name' => Str::slug($category['name']), 'category_id' => $category['id'], 'page' => 1]) }}">{{$category['name']}}</a>
                                                @if ($category->childes->count() > 0)
                                                <span>
                                                    <i class="bi bi-chevron-right"></i>
                                                </span>
                                                @endif
                                            </div>
                                            <!-- Sub Menu -->
                                            @if ($category->childes->count() > 0)
                                            <ul class="sub_menu">
                                                @foreach($category->childes as $child)
                                                <li>
                                                    <div class="d-flex justify-content-between">
                                                        <a href="{{ route('category', ['category_name' => Str::slug($child['name']), 'category_id' => $child['id'], 'page' => 1]) }}">{{$child['name']}}</a>
                                                        @if ($child->childes->count() > 0)
                                                        <span>
                                                            <i class="bi bi-chevron-right"></i>
                                                        </span>
                                                        @endif
                                                    </div>

                                                    @if ($child->childes->count() > 0)
                                                    <ul class="sub_menu">
                                                        @foreach($child->childes as $ch)
                                                        <li>
                                                            <label class="custom-checkbox">
                                                                <a href="{{ route('category', ['category_name' => Str::slug($ch['name']), 'category_id' => $ch['id'], 'page' => 1]) }}">{{$ch['name']}}</a>
                                                            </label>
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
                                </div>
                                @if ($categories->count() > 10)
                                <div class="d-flex justify-content-center">
                                    <button class="btn-link text-primary btn_products_aside_categories">{{translate('More_Categories')}}...</button>
                                </div>
                                @endif
                            </div>

                            @if($web_config['brand_setting'])
                            <!-- Brands -->
                            <div>
                                @php($brands = \App\CPU\BrandManager::get_active_brands_new())
                                <h6 class="mb-3">{{translate('Brands')}}</h6>
                                <div class="products_aside_brands">
                                    <ul class="common-nav nav flex-column pe-2">
                                        @foreach($brands as $brand)
                                        <li>
                                            <div class="flex-between-gap-3 align-items-center">
                                                <label class="custom-checkbox">
                                                    <a href="{{ route('brand', ['brand_name' => Str::slug($brand['name']), 'brand_id' => $brand['id'], 'page' => 1]) }}">{{ $brand['name'] }}</a>
                                                </label>
                                                <span class="badge bg-badge rounded-pill text-dark">{{ $brand->branch_products_count }}</span>
                                            </div>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>

                                @if($brands->count() > 10)
                                <div class="d-flex justify-content-center">
                                    <button class="btn-link text-primary btn_products_aside_brands">{{translate('More_Brands')}}...</button>
                                </div>
                                @endif
                            </div>
                            @endif
                            
                            @if(\App\CPU\Helpers::get_business_settings('review_option_disable') == 0)
                            <!-- Ratings -->
                            <div id="ajax-review_partials">
                                @include('theme-views.partials._products_review_partials', ['ratings'=>$ratings])
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="">
                        
                        @php($decimal_point_settings = \App\CPU\Helpers::get_business_settings('decimal_point_settings'))

                        <div id="ajax-products-view">
                            @include('theme-views.product._ajax-products',['products'=>$products,'decimal_point_settings'=>$decimal_point_settings])
                        </div>

                    </div>
                </div>
            </div>
        </section>
    </main>

    <span id="filter_url" data-url="{{url('/')}}/products"></span>
    <span id="product_view_style_url" data-url="{{route('product_view_style')}}"></span>
    <input type="hidden" value="{{$data['id']}}" id="data_id">
    <input type="hidden" value="{{$data['name']}}" id="data_name">
    <input type="hidden" value="{{$data['data_from']}}" id="data_from">
    <input type="hidden" value="{{$data['min_price']}}" id="data_min_price">
    <input type="hidden" value="{{$data['max_price']}}" id="data_max_price">

    <!-- End Main Content -->
@endsection

