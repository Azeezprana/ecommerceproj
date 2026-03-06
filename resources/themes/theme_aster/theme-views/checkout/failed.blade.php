@extends('theme-views.layouts.app')

@section('title', translate('Order Failed').' | '.$web_config['name']->value.' '.translate('Ecommerce'))

@section('content')
<main class="main-content py-5 mb-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-6 col-md-9">

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">

                        {{-- Icon --}}
                        <div class="mb-3">
                            <img width="52"
                                 src="{{ theme_asset('assets/img/icons/error.png') }}"
                                 alt="Order Failed">
                        </div>

                        {{-- Title --}}
                        <h3 class="fw-bold text-danger mb-2">
                            {{ translate('Order Could Not Be Generated') }}
                        </h3>

                        {{-- Message --}}
                        <p class="text-muted mb-4">
                            {{ translate('We were unable to create your order due to a technical issue.') }}
                            <br>
                            {{ translate('If any amount was debited, it will be refunded automatically within 3–5 business days.') }}
                        </p>

                        {{-- Transaction Details --}}
                        @if(!empty($transaction_id) || !empty($payment_gateway) || !empty($amount))
                            <div class="bg-light rounded p-3 mb-4 text-start">
                                <ul class="list-unstyled mb-0 small">
                                    @if(!empty($transaction_id))
                                        <li class="mb-1">
                                            <strong>{{ translate('Transaction ID') }}:</strong>
                                            {{ $transaction_id }}
                                        </li>
                                    @endif

                                    @if(!empty($payment_gateway))
                                        <li class="mb-1">
                                            <strong>{{ translate('Payment Gateway') }}:</strong>
                                            {{ ucfirst($payment_gateway) }}
                                        </li>
                                    @endif

                                    @if(!empty($amount))
                                        <li>
                                            <strong>{{ translate('Amount') }}:</strong>
                                            {{ App\CPU\BackEndHelper::usd_to_currency($amount) }}
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif

                        {{-- Actions --}}
                        <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                            <a href="{{ route('shop-cart') }}"
                               class="btn btn-primary px-4">
                                {{ translate('Try Again') }}
                            </a>

                            <a href="{{ route('account-tickets') }}"
                               class="btn btn-outline-secondary px-4">
                                {{ translate('Contact Support') }}
                            </a>
                        </div>

                        {{-- Reassurance --}}
                        <p class="text-muted small mt-4 mb-0">
                            {{ translate('Need help? Our support team is here for you.') }}
                        </p>

                    </div>
                </div>

            </div>
        </div>
    </div>
</main>
@endsection
