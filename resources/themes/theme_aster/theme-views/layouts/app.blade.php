<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ session()->get('direction') }}">
<head>
    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">

    <title>
        @yield('title')
    </title>

    <!-- CSRF Token -->
    <meta name="base-url" content="{{ url('/') }}">

    <!-- Meta Data -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="content-type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="_token" content="{{csrf_token()}}">
    
    @if(!empty($meta_description))
        <meta name="description" content="{{ $meta_description }}">
    @endif

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{asset('storage/app/public/company')}}/{{$web_config['fav_icon']->value}}"/>


    <!-- Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mulish:wght@300;400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <!-- ======= BEGIN GLOBAL MANDATORY STYLES ======= -->
    <link rel="stylesheet" href="{{ theme_asset('assets/css/bootstrap.min.css') }}"/>
    <link rel="stylesheet" href="{{ theme_asset('assets/css/bootstrap-icons.min.css') }}"/>
    <link rel="stylesheet" href="{{ theme_asset('assets/plugins/swiper/swiper-bundle.min.css') }}"/>
    <!-- ======= END BEGIN GLOBAL MANDATORY STYLES ======= -->
    <!-- sweet alert Css -->
    <link rel="stylesheet" href="{{ theme_asset('assets/plugins/sweet_alert/sweetalert2.css') }}">
    <!--Toastr -->
    <link rel="stylesheet" href="{{theme_asset('assets/css/toastr.css')}}"/>

    <!-- ======= MAIN STYLES ======= -->
    <link rel="stylesheet" href="{{ theme_asset('assets/css/style.css?45') }}"/>
    <!-- ======= END MAIN STYLES ======= -->

    @stack('css_or_js')

    <!-- ======= CUSTOMIZE STYLES ======= -->
    <link rel="stylesheet" href="{{ theme_asset('assets/css/custom.css') }}"/>
    <!-- ======= END CUSTOMIZE STYLES ======= -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --bs-primary: {{ $web_config['primary_color'] }};
            --bs-primary-rgb: {{ \App\CPU\hex_to_rgb($web_config['primary_color']) }};
            --primary-dark: {{ $web_config['primary_color'] }};
            --primary-light: {{ $web_config['primary_color_light'] }};
            --bs-secondary: {{ $web_config['secondary_color'] }};
            --bs-secondary-rgb: {{ \App\CPU\hex_to_rgb($web_config['secondary_color']) }};
        }
        
        .announcement-slider .swiper-button-prev,
        .announcement-slider .swiper-button-next {
            width: 40px;
            height: 40px;
            background-color: rgba(0, 0, 0, 0.0); /* Semi-transparent black */
            color: {{ $web_config['primary_color'] }};
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease-in-out;
        }
        
        /* Hover Effect */
        .announcement-slider .swiper-button-prev:hover,
        .announcement-slider .swiper-button-next:hover {
            background-color: rgba(0, 0, 0, 0.0);
        }
        
        /* Positioning */
        .announcement-slider .swiper-button-prev {
            left: 10px; /* Adjust distance from the slider */
        }
        
        .announcement-slider .swiper-button-next {
            right: 10px;
        }
        
        /* Custom Icons for Buttons */
        .announcement-slider .swiper-button-prev::after,
        .announcement-slider .swiper-button-next::after {
            font-size: 12px; /* Adjust icon size */
            font-weight: bold;
        }
        
        /* Responsive Fixes */
        @media (max-width: 768px) {
            .announcement-slider .swiper-button-prev,
            .announcement-slider .swiper-button-next {
                width: 30px;
                height: 30px;
            }
        }
        
        
        .promo-container {
            background: #e8f6f3;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
    
        .promo-progress {
            margin-top: 20px;
            border-top: 2px solid #28a745;
            padding-top: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 10px;
        }
    
        .promo-step {
            flex: 1 1 100px;
            text-align: center;
            position: relative;
            margin-top: -46px;
        }
    
        .promo-icon-wrapper {
            background: white;
            border: 2px solid #ccc;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
    
        .promo-icon-wrapper.active {
            border-color: #28a745;
        }
    
        .promo-icon-wrapper i {
            font-size: 20px;
            color: #ccc;
        }
    
        .promo-icon-wrapper.active i {
            color: #28a745;
        }
    
        .promo-check {
            color: #28a745;
            position: absolute;
            top: -8px;
            right: -8px;
            background: white;
            border-radius: 50%;
            font-size: 16px;
        }
    
        .free-product {
            width: 100px;
            text-align: center;
        }
    
        .free-products-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
    
        @media (max-width: 768px) {
            .promo-progress {
                flex-direction: row;
                /*justify-content: flex-start;*/
                /*overflow-x: auto;*/
                gap: 20px;
            }
    
            .promo-step {
                flex: 0 0 auto;
            }
    
            /*.free-product {*/
            /*    width: 45%;*/
            /*}*/
        }
    
        @media (max-width: 480px) {
            /*.free-product {*/
            /*    width: 100%;*/
            /*}*/
        }
        
        .rating-star { cursor: pointer; transition: color 0.2s ease; }
        .rating-star.hovered, .rating-star.selected { color: #ffc107 !important; }
        
        
            .product__title {
              min-height: 4rem; /* adjust this based on your font-size and line-height */
              display: -webkit-box;
              -webkit-line-clamp: 3; /* show max 2 lines */
              -webkit-box-orient: vertical;
              overflow: hidden;
              text-overflow: ellipsis;
              color: black;
            }
            
            .product__price {
          align-items: center;
          gap: 0.5rem; /* spacing between title and price */
        }
        
       /* Overlay */
        .blink-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 5000;
            backdrop-filter: blur(3px);
        }
        
        /* Modal */
        .blink-modal {
            width: 95%;
            max-width: 760px;
            background: white;
            border-radius: 20px;
            padding: 25px;
            position: relative;
            animation: fadeUp .25s ease-out;
        }
        
        /* Close button */
        .blink-close {
            background: transparent;
            border: none;
            font-size: 22px;
            position: absolute;
            top: 18px;
            right: 18px;
            cursor: pointer;
        }
        
        /* Title */
        .blink-title {
            font-size: 24px;
            margin-bottom: 20px;
            color: #333;
        }
        
        /* Current location section */
        .blink-current-loc {
            display: flex;
            align-items: center;
            background: #f8f8f8;
            padding: 16px;
            border-radius: 14px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .blink-current-loc:hover {
            background: #f0f0f0;
        }
        
        .blink-current-loc .icon {
            font-size: 24px;
            margin-right: 12px;
        }
        
        .blink-current-loc .text p {
            margin: 0;
            color: #777;
            font-size: 13px;
        }
        
        .blink-current-loc .arrow {
            margin-left: auto;
            font-size: 22px;
        }
        
        /* Search bar */
        .blink-search-box {
            position: relative;
            margin-bottom: 15px;
        }
        
        .blink-search-box input {
            width: 100%;
            padding: 14px 18px 14px 45px;
            border: 1px solid #e0e0e0;
            border-radius: 30px;
            font-size: 15px;
            background: #fafafa;
        }
        
        .search-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
        }
        
        /* Suggestion list */
        .blink-suggestion-list {
            list-style: none;
            padding: 0;
            margin: 10px 0 20px;
        }
        
        .blink-suggestion-list li {
            padding: 12px 16px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            display: flex;
            align-items: center;
        }
        
        .blink-suggestion-list li:hover {
            background: #f8f8f8;
        }
        
        .blink-suggestion-list li .loc-icon {
            font-size: 20px;
            margin-right: 10px;
        }
        
        /* Recent section */
        .recent-title {
            font-size: 16px;
            margin-bottom: 8px;
            color: #555;
        }
        
        .blink-recent-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .blink-recent-list li {
            padding: 12px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .blink-recent-list li:hover {
            background: #f8f8f8;
        }
        
        .blink-recent-list .loc-icon {
            margin-right: 10px;
        }
        
        /* Animation */
        @keyframes fadeUp {
            from { transform: translateY(25px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .loc-round-btn {
            padding: 0px 16px;
            border: 1.5px solid #008000;  /* Blinkit green border */
            border-radius: 30px;          /* Full pill shape */
            color: #008000;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            background: #fff;
            display: inline-block;
            transition: 0.2s ease;
        
            /* MOBILE SAFE */
            max-width: 240px;         /* Responsive width for mobile */
            white-space: nowrap;      /* No wrapping */
            overflow: hidden;         /* Hide overflow */
            text-overflow: ellipsis;  /* Add ... at the end */
        
            /* BETTER TOUCH SUPPORT */
            -webkit-tap-highlight-color: transparent;
        }
        
        .loc-round-btn:hover,
        .loc-round-btn:focus {
            background: #eaffea;
            border-color: #009900;
            color: #009900;
        }
        
        /* OPTIONAL: More padding for Desktop */
        @media (min-width: 768px) {
            .loc-round-btn {
                padding: 0px 22px;
                font-size: 15px;
                max-width: 280px;
            }
        }
        
        /* OPTIONAL: Even wider buttons on desktops */
        @media (min-width: 1200px) {
            .loc-round-btn {
                max-width: 300px;
            }
        }



        

    </style>
    @php($google_tag_manager_id = \App\CPU\Helpers::get_business_settings('google_tag_manager_id'))
    @if($google_tag_manager_id )
        <!-- Google Tag Manager -->
        <script>(function (w, d, s, l, i) {
                w[l] = w[l] || [];
                w[l].push({
                    'gtm.start':
                        new Date().getTime(), event: 'gtm.js'
                });
                var f = d.getElementsByTagName(s)[0],
                    j = d.createElement(s), dl = l != 'dataLayer' ? '&l=' + l : '';
                j.async = true;
                j.src =
                    'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
                f.parentNode.insertBefore(j, f);
            })(window, document, 'script', 'dataLayer', '{{$google_tag_manager_id}}');</script>
        <!-- End Google Tag Manager -->

    @endif

    @php($pixel_analytices_user_code =\App\CPU\Helpers::get_business_settings('pixel_analytics'))
    @if($pixel_analytices_user_code)
        <!-- Facebook Pixel Code -->
        <script>
            !function (f, b, e, v, n, t, s) {
                if (f.fbq) return;
                n = f.fbq = function () {
                    n.callMethod ?
                        n.callMethod.apply(n, arguments) : n.queue.push(arguments)
                };
                if (!f._fbq) f._fbq = n;
                n.push = n;
                n.loaded = !0;
                n.version = '2.0';
                n.queue = [];
                t = b.createElement(e);
                t.async = !0;
                t.src = v;
                s = b.getElementsByTagName(e)[0];
                s.parentNode.insertBefore(t, s)
            }(window, document, 'script',
                'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '{{$pixel_analytices_user_code}}');
            fbq('track', 'PageView');
        </script>
        <noscript>
            <img height="1" width="1" style="display:none"
                 src="https://www.facebook.com/tr?id={{$pixel_analytices_user_code}}&ev=PageView&noscript=1"/>
        </noscript>
        <!-- End Facebook Pixel Code -->
    @endif
    
    @php($map_api_key = \App\CPU\Helpers::get_business_settings('map_api_key'))
    @if($map_api_key )
        <script>
          (g => {
            var h, a, k, p = "The Google Maps JavaScript API",
              c = "google", l = "importLibrary", q = "__ib__", m = document, b = window;
            b = b[c] || (b[c] = {});
            var d = b.maps || (b.maps = {}), r = new Set, e = new URLSearchParams,
              u = () => h || (h = new Promise((f, n) => {
                a = m.createElement("script");
                e.set("libraries", [...r] + "");
                for (k in g)
                  e.set(k.replace(/[A-Z]/g, t => "_" + t[0].toLowerCase()), g[k]);
                e.set("callback", c + ".maps." + q);
                a.src = `https://maps.googleapis.com/maps/api/js?` + e;
                d[q] = f;
                a.onerror = () => n(Error(p + " could not load."));
                a.nonce = m.querySelector("script[nonce]")?.nonce || "";
                m.head.append(a);
              }));
            d[l] ? console.warn(p + " only loads once. Ignoring:", g) : d[l] = (f, ...n) => (
              r.add(f), u().then(() => d[l](f, ...n))
            );
          })({
            key: "{{$map_api_key}}",
            v: "weekly",
          });
        </script>

    @endif

</head>
<!-- Body-->
<body class="toolbar-enabled">
<script>
    function setThemeMode() {
        if (localStorage.getItem('theme') === null) {
            document.body.setAttribute('theme', 'light');
        } else {
            document.body.setAttribute('theme', localStorage.getItem('theme'));
        }
    }
    setThemeMode();
    // document.documentElement.setAttribute('dir', localStorage.getItem('dir'));
    // alert(localStorage.getItem('theme'))
</script>
@if($google_tag_manager_id)
    <!-- Google Tag Manager (noscript) -->
    <noscript>
        <iframe src="https://www.googletagmanager.com/ns.html?id={{$google_tag_manager_id}}"
                height="0" width="0" style="display:none;visibility:hidden"></iframe>
    </noscript>
    <!-- End Google Tag Manager (noscript) -->
@endif
{{--loader--}}
<div class="preloader d--none" id="loading">
    <img width="200"
         src="{{asset('storage/app/public/company')}}/{{\App\CPU\Helpers::get_business_settings('loader_gif')}}"
         onerror="this.src='{{theme_asset('assets/img/loader.gif')}}'">
</div>
{{--loader--}}


<!-- Header and top offer bar -->
@include('theme-views.layouts.partials._header')

<!-- Settings Sidebar -->
@include('theme-views.layouts.partials._settings-sidebar')

<!-- Main Content -->
@yield('content')

<!-- Feature -->
@include('theme-views.layouts.partials._feature')

<!-- Footer-->
@include('theme-views.layouts.partials._footer')

<!-- Back To Top Button -->
<a href="#" class="back-to-top">
    <i class="bi bi-arrow-up"></i>
</a>

<!-- App Bar -->
<div class="app-bar px-sm-2 d-xl-none" id="mobile_app_bar">
    @include('theme-views.layouts.partials._app-bar')
</div>

<!-- Cookies -->
@php($cookie = $web_config['cookie_setting'] ? json_decode($web_config['cookie_setting']['value'], true):null)
@if($cookie && $cookie['status']==1)
    <section id="cookie-section"></section>
@endif


<!-- ======= All Modals ======= -->

<!-- Register Modal -->
@include('theme-views.layouts.partials.modal._register')

<!-- Login Modal -->
@include('theme-views.layouts.partials.modal._login')

<!-- Modern Login Modal -->
@include('theme-views.layouts.partials.modal._modern-login')

<!-- Seller Login Modal -->
@include('theme-views.layouts.partials.modal._seller-login')

<!-- Quick View Modal -->
@include('theme-views.layouts.partials.modal._quick-view')

<!-- Initial Modal -->
@include('theme-views.layouts.partials.modal._initial')

<!-- location Modal -->
@include('theme-views.layouts.partials.modal._location-modal')

<!-- cancellation reasons -->
@include('theme-views.layouts.partials.modal._cancellation_reason')

<span id="update_nav_cart_url" data-url="{{route('cart.nav-cart')}}"></span>
<span id="remove_from_cart_url" data-url="{{ route('cart.remove') }}"></span>
<span id="update_quantity_url" data-url="{{route('cart.updateQuantity.guest')}}"></span>
<span id="order_again_url" data-url="{{ route('cart.order-again') }}"></span>

{{-- Cart AJAX routes used by cart.js --}}
<meta name="route-cart-update-qty" content="{{ route('cart.ajax.update-qty') }}">
<meta name="route-cart-remove" content="{{ route('cart.ajax.remove') }}">
<meta name="route-cart-update-notes" content="{{ route('cart.ajax.update-notes') }}">



{{-- Existing customer routes you already listed --}}
<meta name="route-customer-set-shipping" content="{{ route('customer.set-shipping-method') }}">
<meta name="route-customer-set-express" content="{{ route('customer.set-express-delivery') }}">
<meta name="route-customer-set-self-pick" content="{{ route('customer.set-cart-self-picking-type') }}">
<meta name="route-customer-set-delivery-date" content="{{ route('customer.set-shipping-delivery-method') }}">
<meta name="route-customer-set-delivery-time" content="{{ route('customer.set-shipping-delivery-time-method') }}">



@php($whatsapp = \App\CPU\Helpers::get_business_settings('whatsapp'))
<div class="social-chat-icons">
    
    <div class="">
            <a href="tel:+{{ $web_config['phone']->value }}" target="_blank">
                <img src="{{theme_asset('assets/img/phoneIconmobile.png')}}" width="35" class="chat-image-shadow"
                     alt="Call Us">
            </a>
        </div>
    @if(isset($whatsapp['status']) && $whatsapp['status'] == 1 )
        <div class="">
            <a href="https://wa.me/{{ $whatsapp['phone'] }}?text=Hello%20there!" target="_blank">
                <img src="{{theme_asset('assets/img/whatsapp.svg')}}" width="35" class="chat-image-shadow"
                     alt="Chat with us on WhatsApp">
            </a>
        </div>
    @endif
</div>

<!-- ======= BEGIN GLOBAL MANDATORY SCRIPTS ======= -->
<script src="{{ theme_asset('assets/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ theme_asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ theme_asset('assets/plugins/swiper/swiper-bundle.min.js') }}"></script>
<script src="{{ theme_asset('assets/plugins/sweet_alert/sweetalert2.js') }}"></script>
<script src= {{ theme_asset('assets/js/toastr.js') }}></script>
<script src="{{ theme_asset('assets/js/main.js') }}"></script>
<script src="{{ theme_asset('assets/js/custom.js?2') }}"></script>
<script src="{{ theme_asset('assets/js/cart.js?2') }}"></script>
<script src="{{ theme_asset('assets/js/recentlyViewed.js?1') }}"></script>


{!! Toastr::message() !!}

@if ($errors->any())
    <script>
        @foreach($errors->all() as $error)
        toastr.error('{{$error}}', Error, {
            CloseButton: true,
            ProgressBar: true
        });
        @endforeach
    </script>
@endif

<script>
    @if(Request::is('/') &&  \Illuminate\Support\Facades\Cookie::has('popup_banner')==false)
    $(document).ready(function () {
        $('#initialModal').modal('show');
    });
    @php(\Illuminate\Support\Facades\Cookie::queue('popup_banner', 'off', 1))
    @endif
</script>

<script>
    @php($cookie = $web_config['cookie_setting'] ? json_decode($web_config['cookie_setting']['value'], true):null)
    let cookie_content = `
        <div class="cookies active absolute-white py-4">
            <div class="container">
                <h4 class="absolute-white mb-3">{{translate('Your_Privacy_Matter')}}</h4>
                <p>{{ $cookie ? $cookie['cookie_text'] : '' }}</p>
                <div class="d-flex gap-3 justify-content-end mt-4">
                    <button type="button" class="btn absolute-white btn-link" id="cookie-reject">{{translate('no')}}, {{translate('thanks')}}</button>
                    <button type="button" class="btn btn-primary" id="cookie-accept">{{translate('yes')}}, {{translate('i_Accept')}}</button>
                </div>
            </div>
        </div>
        `;
    $(document).on('click', '#cookie-accept', function () {
        document.cookie = '6valley_cookie_consent=accepted; max-age=' + 60 * 60 * 24 * 30;
        $('#cookie-section').hide();
    });
    $(document).on('click', '#cookie-reject', function () {
        document.cookie = '6valley_cookie_consent=reject; max-age=' + 60 * 60 * 24;
        $('#cookie-section').hide();
    });

    $(document).ready(function () {
        if (document.cookie.indexOf("6valley_cookie_consent=accepted") !== -1) {
            $('#cookie-section').hide();
        } else {
            $('#cookie-section').html(cookie_content).show();
        }
    });

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
</script>

<script>
    function route_alert(route, message) {
        Swal.fire({
            title: '{{translate('Are you sure')}}?',
            text: message,
            type: 'warning',
            showCancelButton: true,
            cancelButtonColor: 'default',
            confirmButtonColor: '{{$web_config['primary_color']}}',
            cancelButtonText: '{{translate('No')}}',
            confirmButtonText: '{{translate('Yes')}}',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                location.href = route;
            }
        })
    }
    
    
    function getCities(country_code){
        $('#city').html('<option value="">{{ \App\CPU\translate("Loading...") }}</option>');
        if(country_code){
            $.ajax({
                url: '{{ route("getCitiesByCountry") }}', // Your API route
                type: 'GET',
                data: { country_code: country_code }, // Send country name
                success: function (response) {
                    $('#city').empty(); // Clear existing options

                    if (response.status == 1) {
                        $('#city').append('<option value="">{{ \App\CPU\translate("Select a city") }}</option>');
                        $.each(response.data, function (index, city) {
                            $('#city').append('<option value="' + city.name + '">' + city.name + '</option>');
                        });
                    } else {
                        $('#city').append('<option value="">{{ \App\CPU\translate("No cities found") }}</option>');
                    }

                    $('#city').select2(); // Reinitialize Select2
                },
                error: function () {
                    alert('{{ \App\CPU\translate("Error fetching cities") }}');
                }
            });
            
        }else{
            $('#city').html('<option value="">{{ \App\CPU\translate("Select a country first") }}</option>');
        }
    }
    function getCountryName(){
        
        let country = $('#country').val();
        return country;
    }
    
    
    function getAreas(city_code){
        
        $('#area').html('<option value="">{{ \App\CPU\translate("Loading...") }}</option>');
        if(city_code){
            $.ajax({
                url: '{{ route("getAreasByCities") }}', // Your API route
                type: 'GET',
                data: { city_code: city_code }, // Send country name
                success: function (response) {
                    $('#area').empty(); // Clear existing options

                    if (response.status == 1) {
                        //$('#area').append('<option value="">{{ \App\CPU\translate("Select a Area") }}</option>');
                        $.each(response.data, function (index, area) {
                            $('#area').append('<option value="' + area.name + '">' + area.name + '</option>');
                        });
                    } else {
                        $('#area').append('<option value="">{{ \App\CPU\translate("No cities found") }}</option>');
                    }

                    $('#area').select2(); // Reinitialize Select2
                },
                error: function () {
                    alert('{{ \App\CPU\translate("Error fetching areas") }}');
                }
            });
            
        }else{
            $('#area').html('<option value="">{{ \App\CPU\translate("Select a city first") }}</option>');
        }
    }
    function getCityName(){
        
        let city = $('#city').val();
        return city;
    }
    
    
    function set_delivery_date(delivery_date, cart_group_id) {
        
        
        $.get({
            url: '{{ url('/') }}/customer/set-shipping-delivery-method',
            dataType: 'json',
            data: {
                id: delivery_date,
                cart_group_id: cart_group_id
            },
            beforeSend: function() {
                $('#loading').addClass('d-grid');
            },
            success: function(data) {
                if(data.status ==1) {
                    
                }else{
                    
                }

            },
            complete: function() {
                 $('#loading').removeClass('d-grid');
            },
        });

    }
    
    
    function set_delivery_time(delivery_time, cart_group_id) {
        
        $.get({
            url: '{{ url('/') }}/customer/set-shipping-delivery-time-method',
            dataType: 'json',
            data: {
                id: delivery_time,
                cart_group_id: cart_group_id
            },
            beforeSend: function() {
                $('#loading').addClass('d-grid');
            },
            success: function(data) {
                if(data.status ==1) {
                    
                }else{
                    
                }
            },
            complete: function() {
                 $('#loading').removeClass('d-grid');
            },
        });
    }
    
    
    function selected_wallet_amount(id,wallet_amount,cart_group_id) {
       
       var status=id==true?1:0;
       var amount=id==true?wallet_amount:0;
        $.get({
            url: '{{ url('/') }}/customer/set-cart-wallet-amount',
            dataType: 'json',
            data: {
                wallet_status : status,
                wallet_amount: amount,
                cart_group_id: cart_group_id
            },
            beforeSend: function() {
                $('#loading').addClass('d-grid');
            },
            success: function(data) {
                location.reload();

            },
            complete: function() {
                $('#loading').removeClass('d-grid');
            },
        });

    }
    
    function self_picking_type(id, cart_group_id) {
        
        $.get({
            url: '{{ url('/') }}/customer/set-cart-self-picking-type',
            dataType: 'json',
            data: {
                id: id,
                cart_group_id: cart_group_id
            },
            beforeSend: function() {
                $('#loading').addClass('d-grid');
            },
            success: function(data) {
                location.reload();

            },
            complete: function() {
                $('#loading').removeClass('d-grid');
            },
        });

    }
    
    
    function copyCoupon() {
        var copyText = document.getElementById("copycouponCode");
    
        if (copyText) {
            // Use the modern Clipboard API
            navigator.clipboard.writeText(copyText.value).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Copied!',
                    text: 'Coupon code copied to clipboard.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }).catch(err => {
                console.error("Failed to copy text: ", err);
            });
        }
    }
    
    /* wishlist remove by product id */
    function removeWishlist(product_id, url) {
        
        $.ajaxSetup({
            headers: {
                "X-CSRF-TOKEN": $('meta[name="_token"]').attr("content"),
            },
        });
        $.ajax({
            url: url,
            method: "POST",
            data: {
                id: product_id,
            },
            beforeSend: function () {
                $("#loading").addClass("d-grid");
            },
            success: function (data) {
                Swal.fire({
                    type: "success",
                    title: "WishList",
                    text: data.success,
                });
                $(".wishlist_count_status").html(data.count);
                $(".countWishlist").html(data.count);
                $("#set-wish-list").html(data.wishlist);
                $(".tooltip").html("");
            },
            complete: function () {
                $("#loading").removeClass("d-grid");
            },
        });
    }
    
    
    function remove_free_product(product_id, promo_id, url){
        Swal.fire({
            title: 'Are you sure?',
            text: "This will remove the product from free items!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, remove it',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if(result.isConfirmed){
                $.ajaxSetup({
                    headers: {
                        "X-CSRF-TOKEN": $('meta[name="_token"]').attr("content"),
                    },
                });
    
                $.ajax({
                    url: url,
                    method: "POST",
                    data: {
                        product_id: product_id,
                        promo_id: promo_id
                    },
                    beforeSend: function () {
                        $("#loading").addClass("d-grid");
                    },
                    success: function (data) {
                        if(data.status == 1){
                            Swal.fire({
                                icon: "success",
                                title: "Free Product",
                                text: data.message,
                            });
                            $(`#free-product-card-${product_id}`).remove();
                            location.reload();
                        }else{
                            Swal.fire({
                                icon: "warning",
                                title: "Free Product",
                                text: data.message,
                            });
                        }
                    },
                    error: function (xhr) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: xhr.responseJSON?.message || "Something went wrong. Please try again.",
                        });
                    },
                    complete: function () {
                        $("#loading").removeClass("d-grid");
                    },
                });
            }
        });
    }
    
    
    function set_express_delivery(id, cart_group_id) {
        
        $.get({
            url: '{{ url('/') }}/customer/set-express-delivery',
            dataType: 'json',
            data: {
                id: id,
                cart_group_id: cart_group_id
            },
            beforeSend: function() {
                $('#loading').addClass('d-grid');
            },
            success: function(data) {
                location.reload();

            },
            complete: function() {
                $('#loading').removeClass('d-grid');
            },
        });

    }
    
    

</script>
<script>
/* ===============================
| REDEMPTION HANDLERS
|===============================*/

window.toggleLoyalty = function (checked) {
    applyRedemption(
        checked,
        document.getElementById('use_wallet')?.checked ?? false,
        'loyalty'
    );
};

window.toggleWallet = function (checked) {
    applyRedemption(
        document.getElementById('use_loyalty')?.checked ?? false,
        checked,
        'wallet'
    );
};



function applyRedemption(useLoyalty, useWallet, source) {
    debugger;
    let message = null;

    if (source === 'loyalty') {
        message = useLoyalty
            ? '🎯 Loyalty points applied successfully'
            : '❌ Loyalty points removed';
    }

    if (source === 'wallet') {
        message = useWallet
            ? '💰 Wallet balance applied successfully'
            : '❌ Wallet balance removed';
    }

    $.ajax({
        url: "{{ route('cart.apply-redemption') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            use_loyalty: useLoyalty ? 1 : 0,
            use_wallet: useWallet ? 1 : 0
        },
        beforeSend() {
            $('#loading').addClass('d-grid');
        },
        success(response) {

            const data = response.data;
        
            // 🎯 Loyalty messages
            if (source === 'loyalty') {
                if (data.loyalty_applied) {
                    toastr.success('🎯 Reward points applied successfully.');
                } else {
                    toastr.info('❌ Reward points removed successfully.');
                }
            }
        
            // 💰 Wallet messages (SMART)
            if (source === 'wallet') {
                if (!useWallet) {
                    toastr.info('❌ Wallet balance removed');
                } else if (data.wallet_applied) {
                    toastr.success(
                        `💰 Wallet balance applied (${data.wallet_used_amount})`
                    );
                } else {
                    toastr.info(
                        'ℹ️ Wallet balance was not used because Reward points covered the order total'
                    );
                }
            }
        
            setTimeout(() => location.reload(), 1000);
        },
        error(xhr) {
            toastr.error(
                xhr.responseJSON?.message || 'Unable to apply redemption'
            );
        },
        complete() {
            $('#loading').removeClass('d-grid');
        }
    });
}


// function applyRedemption(useLoyalty, useWallet) {
//     $.ajax({
//         url: "{{ route('cart.apply-redemption') }}",
//         type: "POST",
//         data: {
//             _token: "{{ csrf_token() }}",
//             use_loyalty: useLoyalty ? 1 : 0,
//             use_wallet: useWallet ? 1 : 0
//         },
//         beforeSend() {
//             $('#loading').addClass('d-grid');
//         },
//         success(response) {
//             location.reload();
//         },
//         error(xhr) {
//             toastr.error(
//                 xhr.responseJSON?.message || 'Unable to apply redemption'
//             );
//         },
//         complete() {
//             $('#loading').removeClass('d-grid');
//         }
//     });
// }
</script>

<script>
    // function validatePhone(input) {
    //     let value = input.value.replace(/\D/g, ''); // Remove non-numeric characters
    
    //     // Prevent input starting with '0'
    //     if (value.startsWith("0")) {
    //         document.getElementById("phoneError").textContent = "Phone number should not start with 0.";
    //         document.getElementById("phoneError").style.display = "block";
    //         input.value = "";
    //         return;
    //     }
    
    //     // Set max length based on country code
    //     let maxLength = 9; // Default max length
    //     if (value.startsWith('971')) {
    //         maxLength = 9;
    //     } else if (value.startsWith('91')) {
    //         maxLength = 10;
    //     }
    
    //     // Trim input to max length
    //     if (value.length > maxLength) {
    //         value = value.substring(0, maxLength);
    //     }
    
    //     // Enforce minimum length of 9
    //     if (value.length < 9 && value.startsWith('971')) {
    //         document.getElementById("phoneError").textContent = "Phone number must be at least 9 digits.";
    //         document.getElementById("phoneError").style.display = "block";
    //     } else if(value.length < 10 && value.startsWith('91')){
    //         document.getElementById("phoneError").textContent = "Phone number must be at least 10 digits.";
    //         document.getElementById("phoneError").style.display = "block";
    //     }else {
    //         document.getElementById("phoneError").style.display = "none";
    //     }
    
    //     input.value = value;
    // }
    
    
    
    // function validatePhone(input) {
    //     debugger;
    //     const countryCode = document.getElementById('country_code').value;
    //     const errorElement = document.getElementById('phoneError');
    //     let value = input.value.replace(/\D/g, ''); // Remove all non-numeric characters
    
    //     // Prevent input starting with '0'
    //     if (value.startsWith("0")) {
    //         errorElement.textContent = "Phone number should not start with 0.";
    //         errorElement.style.display = "block";
    //         input.value = "";
    //         return;
    //     }
    
    //     // Set max/min length based on selected country
    //     let minLength = 9;
    //     let maxLength = 9;
    //     if (countryCode == '+91') {
    //         minLength = 10;
    //         maxLength = 10;
    //     }
    
    //     // Trim input to max length
    //     if (value.length > maxLength) {
    //         value = value.substring(0, maxLength);
    //     }
    
    //     // Update input value
    //     input.value = value;
    
    //     // Validate phone number length
    //     if (value.length < minLength) {
    //         errorElement.textContent = `Phone number must be exactly ${minLength} digits for ${countryCode === '+971' ? 'UAE' : 'India'}.`;
    //         errorElement.style.display = "block";
    //         return false;
    //     } else {
    //         errorElement.style.display = "none";
    //         return true;
    //     }
    // }
    
    // function validatePhone(input) {
    //     const countryCode = document.getElementById('country_code').value;
    //     const errorElement = document.getElementById('phoneError');
    //     let value = input.value.replace(/\D/g, ''); // keep only digits
    
    //     // Prevent leading zero
    //     if (value.startsWith("0")) {
    //         errorElement.textContent = "Phone number should not start with 0.";
    //         errorElement.style.display = "block";
    //         input.value = "";
    //         return false;
    //     }
    
    //     let isValid = true;
    //     let regex, minLength, maxLength, countryName;
    
    //     // Country-specific validation
    //     if (countryCode === '+91') { // India
    //         regex = /^[6-9]\d{9}$/; // must start with 6-9 and have 10 digits
    //         minLength = maxLength = 10;
    //         countryName = 'India';
    //     } else if (countryCode === '+971') { // UAE
    //         regex = /^(50|51|52|54|55|56|58)\d{7}$/; // must start with valid UAE prefixes
    //         minLength = maxLength = 9;
    //         countryName = 'UAE';
    //     } else {
    //         // default fallback
    //         regex = /^\d{9,15}$/;
    //         minLength = 9;
    //         maxLength = 15;
    //         countryName = 'selected country';
    //     }
    
    //     // Enforce max length
    //     if (value.length > maxLength) {
    //         value = value.substring(0, maxLength);
    //     }
    //     input.value = value;
    
    //     // Validate with regex
    //     if (!regex.test(value)) {
    //         errorElement.textContent = `Please enter a valid ${countryName} phone number (${minLength} digits).`;
    //         errorElement.style.display = "block";
    //         isValid = false;
    //     } else {
    //         errorElement.style.display = "none";
    //         isValid = true;
    //     }
    
    //     return isValid;
    // }




    function change_cancellation_reason(value) {
        let reasonInput = document.getElementById("enter_reason");
        let reasonForm = document.getElementById("enter_reason_form");
    
        if (value === '0') {
            reasonForm.style.display = "block"; // Show the form
            reasonInput.setAttribute("required", "required");
        } else {
            reasonInput.value = ''; // Clear the input field
            reasonInput.removeAttribute("required"); // Remove required attribute
            reasonForm.style.display = "none"; // Hide the form
        }
    }
    
    function setOrderId(orderId) {
        
        document.getElementById("current_cancel_order_id").value = orderId;
        $('#cancellationReasonModel').modal('show');
        
    }

</script>
<script>
    function validatePhone(input) {
        const countryCode = document.getElementById('country_code').value;
        const errorElement = document.getElementById('phoneError');
        let value = input.value.replace(/\D/g, ''); // digits only

        if (value.startsWith("0")) {
            errorElement.textContent = "Phone number should not start with 0.";
            errorElement.style.display = "block";
            input.value = "";
            return false;
        }

        let regex, minLength, maxLength, countryName;

        if (countryCode === '+91') {
            regex = /^[6-9]\d{9}$/;
            minLength = maxLength = 10;
            countryName = 'India';
        } 
        else if (countryCode === '+971') {
            regex = /^(50|51|52|54|55|56|58)\d{7}$/;
            minLength = maxLength = 9;
            countryName = 'UAE';
        } 
        else {
            regex = /^\d{9,15}$/;
            minLength = 9;
            maxLength = 15;
            countryName = 'selected country';
        }

        if (value.length > maxLength) {
            value = value.substring(0, maxLength);
        }
        input.value = value;

        if (!regex.test(value)) {
            errorElement.textContent = `Please enter a valid ${countryName} phone number (${minLength} digits).`;
            errorElement.style.display = "block";
            return false;
        } else {
            errorElement.style.display = "none";
            return true;
        }
    }
</script>
<!-- Swiper JS Initialization -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        new Swiper('.swiper_two', {
            loop: true,
            slidesPerView: 'auto',
            spaceBetween: 20,
            autoplay: { delay: 4000 },
            navigation: {
                nextEl: '#next-category',
                prevEl: '#prev-category'
            }
        });
    });
    
    
    
</script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        new Swiper('.swiper_three', {
            loop: true,
            slidesPerView: 'auto',
            spaceBetween: 20,
            autoplay: { delay: 4000 },
            navigation: {
                nextEl: '#next-brands',
                prevEl: '#prev-brands'
            }
        });
    });
</script>
<script>
function coupon_copy_two(code) {
    // Copy code to clipboard
    navigator.clipboard.writeText(code).then(() => {
        // Optional success message using Bootstrap tooltip or alert
        Swal.fire({
            icon: 'success',
            title: '{{ translate("Coupon copied!") }}',
            text: code,
            timer: 1500,
            showConfirmButton: false,
        });

        // Optionally close modal automatically
        $('#availableCouponsModal').modal('hide');
    }).catch(err => {
        console.error('Failed to copy coupon code:', err);
        alert('{{ translate("Unable to copy. Please copy manually.") }}');
    });
}
</script>




<script>

// -------------------------------------------
// SHOW POPUP ON FIRST LOAD (IF NO LOCATION)
// -------------------------------------------

@php($country_code = App\CPU\Helpers::get_business_settings('country_code'))
@if($country_code === 'IN')
document.addEventListener("DOMContentLoaded", function () {
    const lat = localStorage.getItem("lat");
    const lng = localStorage.getItem("lng");

    if (!lat || !lng) {
        document.getElementById("locationPopup").style.display = "flex";
    } else {
        updateLocationButton();
        checkSession();
        
    }

    loadRecentLocations();
});
@endif

function checkSession(){
    fetch("/check-session")
        .then(res => res.json())
        .then(data => {
            if (!data.session_active) {
                console.log("⚠ Session expired — clearing localStorage");

                localStorage.removeItem("lat");
                localStorage.removeItem("lng");
                localStorage.removeItem("branch_name");
                localStorage.removeItem("selected_address");
                localStorage.removeItem("recent_locations");

                updateLocationButton(); // Update UI instantly

                // Optional alert
                // Swal.fire("Session expired", "Please choose your location again.", "info");

                // OPTIONAL: reopen popup automatically
                document.getElementById("locationPopup").style.display = "flex";
            }
        })
        .catch(() => {});
}

// -------------------------------------------
// OPEN / CLOSE POPUP
// -------------------------------------------
function openLocationPopup() {
    document.getElementById("locationPopup").style.display = "flex";
}

function closeLocationPopup() {
    let lat = localStorage.getItem("lat");
    let lng = localStorage.getItem("lng");

    if (!lat || !lng) {
        toastr.warning("Please select a location to continue!");
        return;
    }
    document.getElementById("locationPopup").style.display = "none";
}

// -------------------------------------------
// USE MY CURRENT LOCATION
// -------------------------------------------
// function useMyCurrentLocation() {
//     navigator.geolocation.getCurrentPosition(
//         pos => {
//             saveLocation(pos.coords.latitude, pos.coords.longitude);
//         },
//         () => toastr.warning("Please enable GPS to use current location")
//     );
// }
async function useMyCurrentLocation() {
    if (!navigator.geolocation) {
        toastr.error("Geolocation is not supported by your device");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        async position => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            try {
                // Get the readable address
                const address = await reverseGeocode(lat, lng);

                console.log("📍 Detected Address:", address);

                // Save everything
                saveLocation(lat, lng, address);

            } catch (err) {
                toastr.error("Unable to detect your address");
                saveLocation(lat, lng, "Current Location");
            }
        },
        error => {
            toastr.error("Please enable GPS permission");
            console.error(error);
        },
        {
            enableHighAccuracy: true,
            timeout: 8000,
        }
    );
}

async function reverseGeocode(lat, lng) {
    const { Geocoder } = await google.maps.importLibrary("geocoding");
    const geocoder = new Geocoder();

    return new Promise((resolve, reject) => {
        geocoder.geocode({ location: { lat, lng } }, (results, status) => {
            if (status === "OK" && results && results.length > 0) {
                
                // Pick the most precise result
                let exact = results.find(r => r.types.includes("street_address"))
                           || results.find(r => r.types.includes("premise"))
                           || results.find(r => r.types.includes("route"))
                           || results[0];

                resolve(exact.formatted_address);
            } else {
                reject("No address found");
            }
        });
    });
}



// -------------------------------------------
// SEARCH LOCATION (NOMINATIM)
// -------------------------------------------
// function searchLocation() {
//     let q = document.getElementById("manualLocation").value;
//     if (q.length < 3) return;

//     fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${q}`)
//         .then(r => r.json())
//         .then(data => {
//             let list = document.getElementById("locationResults");
//             list.innerHTML = "";

//             data.slice(0, 5).forEach(loc => {
//                 let li = document.createElement("li");
//                 li.innerHTML = `<span class="loc-icon">📍</span> ${loc.display_name}`;
//                 li.onclick = () => saveLocation(loc.lat, loc.lon, loc.display_name);
//                 list.appendChild(li);
//             });
//         });
// }



// -------------------------------------------
// SEARCH LOCATION (GOOGLE MAPS PLACES API)
// -------------------------------------------
// function searchLocation() {
//     let q = document.getElementById("manualLocation").value;
//     if (q.length < 3) return;  // Only search if input length is at least 3 characters

//     // Initialize the Google Places Service
//     const service = new google.maps.places.PlacesService(document.createElement('div'));

//     // Use the textSearch method to search for locations
//     service.textSearch({ query: q }, (results, status) => {
//         if (status === google.maps.places.PlacesServiceStatus.OK) {
//             let list = document.getElementById("locationResults");
//             list.innerHTML = "";

//             // Display first 5 results
//             results.slice(0, 5).forEach(loc => {
//                 let li = document.createElement("li");
//                 li.innerHTML = `<span class="loc-icon">📍</span> ${loc.formatted_address}`;
//                 li.onclick = () => saveLocation(loc.geometry.location.lat(), loc.geometry.location.lng(), loc.formatted_address);
//                 list.appendChild(li);
//             });
//         } else {
//             console.error("Error fetching places:", status);
//         }
//     });
// }

async function searchLocation() {
    let q = document.getElementById("manualLocation").value;
    if (q.length < 3) return;

    // Load Places library
    const { PlacesService, PlacesServiceStatus } =
        await google.maps.importLibrary("places");

    // Create temporary div for the service
    const service = new PlacesService(document.createElement("div"));

    service.textSearch({ query: q }, (results, status) => {
        if (status === PlacesServiceStatus.OK) {
            let list = document.getElementById("locationResults");
            list.innerHTML = "";

            results.slice(0, 5).forEach(loc => {
                let li = document.createElement("li");
                li.innerHTML = `<span class="loc-icon">📍</span> ${loc.formatted_address}`;
                li.onclick = () =>
                    saveLocation(
                        loc.geometry.location.lat(),
                        loc.geometry.location.lng(),
                        loc.formatted_address
                    );
                list.appendChild(li);
            });
        } else {
            console.error("Error fetching places:", status);
        }
    });
}

// -------------------------------------------
// SAVE LOCATION + RECENT SEARCHES
// -------------------------------------------
function saveLocation(lat, lng, address = null) {

    localStorage.setItem("lat", lat);
    localStorage.setItem("lng", lng);

    if (address) {
        let recent = JSON.parse(localStorage.getItem("recent_locations") || "[]");

        recent.unshift({
            address: address,
            lat: lat,
            lng: lng
        });

        // Remove duplicate addresses
        recent = recent.filter((v, i, a) =>
            a.findIndex(t => (t.address === v.address)) === i
        );

        // Limit to top 5 recent
        recent = recent.slice(0, 5);

        localStorage.setItem("recent_locations", JSON.stringify(recent));
        localStorage.setItem("selected_address", address);
    }

    getNearestBranch(lat, lng);
}

// -------------------------------------------
// LOAD RECENT SEARCH LIST
// -------------------------------------------
function loadRecentLocations() {
    let recentData = JSON.parse(localStorage.getItem("recent_locations") || "[]");
    let recentList = document.getElementById("recentList");

    if (!recentList) return;

    recentList.innerHTML = "";

    recentData.forEach(item => {
        let li = document.createElement("li");
        li.innerHTML = `<span class="loc-icon">📍</span> ${item.address}`;
        li.onclick = () => saveLocation(item.lat, item.lng, item.address);
        recentList.appendChild(li);
    });
}



async function getNearestBranch(lat, lng) {

    const csrf = document.querySelector('meta[name="_token"]');
    if (!csrf) {
        console.error("Missing CSRF Token");
        return;
    }

    let response = await fetch("{{ url('/nearest-branch') }}", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrf.content
        },
        body: JSON.stringify({ lat, lng })
    });

    let data = await response.json();

    if (data.status === "success") {

        localStorage.setItem("branch_name", data.branch.name);

        // 🚀 SHOW SWEETALERT IF CART WAS CLEARED
        if (data.cart_cleared) {
            document.getElementById("locationPopup").style.display = "none";
            await Swal.fire({
                title: "Cart Updated!",
                text: "Items from another branch were removed from your cart.",
                icon: "warning",
                confirmButtonText: "OK"
            });
        }

        updateLocationButton();
        document.getElementById("locationPopup").style.display = "none";

        window.location.href = "{{ url('/') }}";
    } else {

        Swal.fire({
            title: "Oops!",
            text: data.message || "Delivery not available in your area!",
            icon: "error",
            confirmButtonText: "OK"
        });
    }
}


// -------------------------------------------
// UPDATE LOCATION BUTTON (MOBILE + DESKTOP)
// -------------------------------------------
function updateLocationButton() {
    let branchName = localStorage.getItem("branch_name");
    let address = localStorage.getItem("selected_address");
    let text = address ?? branchName ?? "Change Location";

    // TRUNCATE TEXT
    if (text.length > 20) text = text.substring(0, 20) + "...";

    let btnMobile = document.getElementById("locationButtonMobile");
    let btnDesktop = document.getElementById("locationButtonDesktop");

    if (btnMobile) btnMobile.innerHTML = `📍 ${text}`;
    if (btnDesktop) btnDesktop.innerHTML = `<i class="fa-solid fa-location-dot"></i> ${text}`;
}

</script>
<script>
function handleProductCardClick(productId, url) {
    fetch("{{ url('/recently-viewed/store') }}", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify({ product_id: productId })
    }).finally(() => {
        window.location.href = url;
    });
}
</script>


@stack('script')

</body>
</html>
