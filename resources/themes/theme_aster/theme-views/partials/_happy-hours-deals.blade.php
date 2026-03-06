<section>
    <div class="container">
        <div class="card px-3 px-lg-0 py-4">
            <div class="flexible-grid lg-down-1 gap-30 gap-lg-0">
                <div class="ps-4">
                    <div class="flash-deal-countdown text-start">
                        
                        <div class="mb-3 px-lg-2">
                            <h3 class="mb-0">{{ translate('Happy_Hours') }}</h3>
                        </div>
                        
                        <div class="mb-2 text-primary">
                            <!--<img width="122" src="{{ theme_asset('assets/img/media/flash-deal.svg') }}" loading="lazy" alt="" class="dark-support svg">-->
                            <img width="300" height="300" src="{{ asset('storage/app/public/deal/' . ($happy_hours_deals->banner ?? '')) }}"  onerror="this.src="{{ theme_asset('assets/img/media/flash-deal.svg') }}" loading="lazy" alt="" class="dark-support svg">
                        </div>
                        <div class="d-flex justify-content-center align-items-end gap-2 mb-4">
                            <h2 class="text-warning fw-medium">{{ translate('offer_ends_in') }}:</h2>
                            <!--<div class="text-muted">{{ translate('offer_ends_in') }}:</div>-->
                        </div>

                        <div class="countdown-timer d-flex gap-3 gap-sm-4 flex-wrap justify-content-center" data-date="{{$happy_hours_deals?$happy_hours_deals['end_time']:''}}">
                            
                            <div class="hours d-flex flex-column gap-2 gap-sm-3"></div>
                            <div class="minutes d-flex flex-column gap-2 gap-sm-3"></div>
                            <div class="seconds d-flex flex-column gap-2 gap-sm-3"></div>
                        </div>
                    </div>
                </div>
               
                 <div class="swiper-container">
                    <div class="mb-2 d-flex justify-content-end px-lg-4">
                        <a href="{{ route('happy-deals', [$happy_hours_deals ? $happy_hours_deals['id'] : 0]) }}" class="btn-link text-primary">
                            {{ translate('View_All') }}
                        </a>
                    </div>
                    <!-- Without Swiper -->
                    <div class="auto-item-width position-relative">
                        @if(isset($happy_hours_deals->products) && !empty($happy_hours_deals->products))
                            <div class="row g-3"> <!-- Changed from swiper to grid layout -->
                                @foreach($happy_hours_deals->products as $key=>$deal)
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
