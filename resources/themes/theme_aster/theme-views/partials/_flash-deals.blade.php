<section>
    <div class="container">
        <div class="card px-3 px-lg-0 py-4">
            <div class="flexible-grid lg-down-1 gap-30 gap-lg-0">
                <div class="ps-4">
                    <div class="flash-deal-countdown text-start">
                        <!--<div class="mb-2 text-primary">-->
                        <!--    <img width="122" src="{{ theme_asset('assets/img/media/flash-deal.svg') }}" loading="lazy" alt="" class="dark-support svg">-->
                        <!--</div>-->
                        
                        <div class="mb-3 px-lg-2">
                            <h3 class="mb-0">{{ translate('Deal_of_the_day') }}</h3>
                        </div>
                        <div class="mb-2 text-primary">
                            <!--<img width="122" src="{{ theme_asset('assets/img/media/flash-deal.svg') }}" loading="lazy" alt="" class="dark-support svg">-->
                            <img src="{{ asset('storage/app/public/deal/'.$flash_deals->banner) }}"
                                 onerror="this.src='{{ theme_asset('assets/img/media/flash-deal.svg') }}'"
                                 alt="Flash Deal"
                                 loading="lazy"
                                 class="dark-support svg w-100 h-auto"
                                 style="object-fit:cover;">
                        </div>
                        
                        <div class="d-flex justify-content-center align-items-end gap-2 mb-4">
                            <h2 class="text-primary fw-medium">{{ translate('Hurry_up') }} !</h2>
                            <div class="text-muted">{{ translate('offer_ends_in') }}:</div>
                        </div>

                        <!--<div class="countdown-timer d-flex gap-3 gap-sm-4 flex-wrap justify-content-center" data-date="{{ $flash_deals ? date('Y-m-d') . ' ' . date('H:i:s', strtotime($flash_deals->end_time)) : '' }}">-->
                        <div class="countdown-timer d-flex gap-3 gap-sm-4 flex-wrap justify-content-center" data-date="{{ $flash_deals ? date('Y-m-d H:i:s', strtotime($flash_deals->end_time)) : '' }}"> 

                            <div class="days d-flex flex-column gap-2 gap-sm-3"></div>
                            <div class="hours d-flex flex-column gap-2 gap-sm-3"></div>
                            <div class="minutes d-flex flex-column gap-2 gap-sm-3"></div>
                            <div class="seconds d-flex flex-column gap-2 gap-sm-3"></div>   
                        </div>
                    </div>
                </div>
                <div class="swiper-container">
                    <div class="mb-2 d-flex justify-content-end px-lg-4">
                        <a href="{{ route('flash-deals', [$flash_deals ? $flash_deals['id'] : 0]) }}" class="btn-link text-primary">
                            {{ translate('View_All') }}
                        </a>
                    </div>
                    <!-- No Swiper: Use a standard grid layout for the products -->
                    <div class="auto-item-width position-relative">
                        @if(!empty($flash_deals->products))
                            <div class="row g-3"> <!-- Standard Bootstrap grid layout -->
                                @foreach($flash_deals->products as $key=>$deal)
                                    @if($deal->product)
                                        <div class="col-12 col-md-3"> <!-- Adjust grid item size as needed -->
                                            @include('theme-views.partials._product-large-card', ['product' => $deal->product])
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
