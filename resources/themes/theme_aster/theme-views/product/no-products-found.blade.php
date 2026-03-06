@extends('theme-views.layouts.app')

@section('title', $meta_title ?? 'No Products Found')

@section('content')
<style>
    .err-wrap{
        padding: 30px 0;
    }

    .err-card{
        background:#fff;
        border-radius:18px;
        padding:40px;
        max-width:1100px;
        margin:0 auto;
    }

    .err-grid{
        display:flex;
        gap:40px;
        align-items:center;        /* vertical center */
        justify-content:center;    /* horizontal center */
    }

    .err-left{
        flex:0 0 420px;
        max-width:420px;
        display:flex;
        justify-content:center;
        align-items:center;
    }

    .err-left img{
        max-width:100%;
        max-height:280px;
        object-fit:contain;
        display:block;
    }

    /* 🔹 FIX: keep content centered, not stretched */
    .err-right{
        max-width:420px;
    }

    .err-title{
        font-size:24px;
        font-weight:700;
        margin-bottom:8px;
        color:#1d1d1d;
    }

    .err-sub{
        color:#6b7280;
        margin-bottom:18px;
    }

    .err-btn{
        border:1px solid #0aa34f;
        color:#0aa34f;
        background:#fff;
        border-radius:8px;
        padding:10px 24px;
        font-weight:600;
        text-decoration:none;
        display:inline-block;
        transition:all .2s ease;
    }

    .err-btn:hover{
        background:#0aa34f;
        color:#fff;
        text-decoration:none;
    }

    /* Responsive */
    @media (max-width: 992px){
        .err-grid{
            flex-direction:column;
            text-align:center;
        }
        .err-right{
            max-width:100%;
        }
    }
</style>

<main class="main-content err-wrap">
    <div class="container">

        <div class="err-card">
            <div class="err-grid">

                {{-- LEFT IMAGE --}}
                <div class="err-left">
                    <img
                        src="{{ asset('storage/app/public/errors/no_product_found.png') }}"
                        onerror="this.src='{{ theme_asset('assets/img/404.png') }}'"
                        alt="No products found"
                    >
                </div>

                {{-- RIGHT CONTENT (UNCHANGED TEXT) --}}
                <div class="err-right">

                    <h2 class="err-title">
                        {{ translate('No Products Found') }}
                    </h2>

                    @if(!empty($keyword))
                        <p class="err-sub">
                            {{ translate('You searched for') }}:
                            <strong>{{ $keyword }}</strong>
                        </p>
                    @else
                        <p class="err-sub">
                            {{ translate('We couldn’t find any matching results.') }}
                        </p>
                    @endif

                    <p class="err-sub">
                        {{ translate('Try adjusting your search or explore other categories.') }}
                    </p>

                    <a href="{{ url('/') }}" class="err-btn">
                        {{ translate('Continue Shopping') }}
                    </a>

                </div>

            </div>
        </div>

    </div>
</main>
@endsection
