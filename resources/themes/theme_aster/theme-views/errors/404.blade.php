@extends('theme-views.layouts.app')

@section('title', '404')

@section('content')

<style>
    /* PAGE WRAPPER */
    .err-wrap{
        padding: 50px 0;
    }

    /* CENTER CONTAINER */
    .err-container{
        max-width: 1100px; /* controls side spacing */
        margin: 0 auto;
        padding: 0 20px;
    }

    /* CARD */
    .err-card{
        background:#fff;
        border-radius:20px;
        padding: 40px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    /* GRID */
    .err-grid{
        display:flex;
        align-items:center;
        gap:60px;
    }

    /* LEFT IMAGE */
    .err-left{
        flex: 0 0 45%;
        display:flex;
        justify-content:center;
        align-items:center;
    }

    .err-left img{
        max-width: 340px; /* IMAGE SIZE CONTROL */
        width:100%;
        height:auto;
    }

    /* RIGHT CONTENT */
    .err-right{
        flex: 1;
    }

    .err-kicker{
        display:flex;
        align-items:center;
        gap:10px;
        color:#0aa34f;
        font-weight:700;
        font-size:18px;
        margin-bottom:10px;
    }

    .err-kicker img{
        height:26px;
    }

    .err-title{
        font-size:26px;
        font-weight:700;
        color:#1f2937;
        margin-bottom:6px;
    }

    .err-desc{
        color:#6b7280;
        font-size:14px;
        margin-bottom:22px;
        display:block;
    }

    /* BUTTON */
    .err-btn{
        display:inline-block;
        padding:10px 28px;
        border-radius:8px;
        border:1px solid #0aa34f;
        color:#0aa34f;
        background:#fff;
        font-weight:600;
        text-decoration:none;
        transition:all .25s ease;
    }

    .err-btn:hover{
        background:#0aa34f;
        color:#fff;
        text-decoration:none;
    }

    /* RESPONSIVE */
    @media (max-width: 992px){
        .err-grid{
            flex-direction:column;
            text-align:center;
            gap:30px;
        }

        .err-left img{
            max-width:260px;
        }

        .err-title{
            font-size:22px;
        }
    }
</style>

<main class="main-content err-wrap">
    <div class="err-container">

        <div class="err-card">
            <div class="err-grid">

                <!-- LEFT IMAGE -->
                <div class="err-left">
                    <img
                        src="{{ asset('storage/app/public/errors/404-illustration.png') }}"
                        alt="Page not found">
                </div>

                <!-- RIGHT CONTENT -->
                <div class="err-right">
                    <div class="err-kicker">
                        <span>Error</span>
                        <img src="{{ asset('storage/app/public/errors/404.png') }}" alt="404">
                    </div>

                    <h2 class="err-title">
                        Oops! This page seems to be temporarily unavailable 🛒
                    </h2>

                    <span class="err-desc">
                        The page you’re looking for isn’t available right now. Let’s get you back to shopping!
                    </span>

                    <a href="{{ url('/') }}" class="err-btn">
                        Back to Home
                    </a>
                </div>

            </div>
        </div>

    </div>
</main>

@endsection
