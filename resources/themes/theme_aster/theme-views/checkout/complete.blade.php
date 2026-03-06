@extends('theme-views.layouts.app')

@section('title', translate('Order Complete').' | '.$web_config['name']->value.' '.translate('Ecommerce'))

@section('content')
<main class="main-content py-5 mb-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-6 col-md-9">

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">

                        {{-- Success Icon --}}
                        <div class="mb-3">
                            <img width="52"
                                 src="{{ theme_asset('assets/img/icons/check.png') }}"
                                 class="dark-support"
                                 alt="Order Success">
                        </div>

                        {{-- Title --}}
                        <h3 class="fw-bold text-success mb-2">
                            {{ translate('Your Order is Completed') }}
                        </h3>

                        {{-- Message --}}
                        <p class="text-muted mb-4">
                            {{ translate('Thank you for your order!') }}
                            <br>
                            {{ translate('Your order is being processed and will be completed within 3–6 hours.') }}
                            <br>
                            {{ translate('You will receive an email confirmation shortly.') }}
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
                                            <strong>{{ translate('Paid Amount') }}:</strong>
                                            {{ App\CPU\BackEndHelper::usd_to_currency($amount) }}
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif

                        {{-- Actions --}}
                        <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                            <a href="{{ route('home') }}"
                               class="btn btn-outline-primary px-4">
                                {{ translate('Continue Shopping') }}
                            </a>

                            <a href="{{ route('account-oder') }}"
                               class="btn btn-primary px-4">
                                {{ translate('Track Order') }}
                            </a>
                        </div>

                        {{-- Footer reassurance --}}
                        <p class="text-muted small mt-4 mb-0">
                            {{ translate('Need help? You can track your order or contact our support team anytime.') }}
                        </p>

                    </div>
                </div>

            </div>
        </div>
    </div>
</main>
@endsection

@push('script')
@endpush
