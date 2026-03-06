@extends('theme-views.layouts.app')
@section('title',translate('Choose Payment Method'))
@push('css_or_js')
    <style>
        .stripe-button-el {
            display: none !important;
        }

        .razorpay-payment-button {
            display: none !important;
        }
    </style>

    {{--stripe--}}
    <script src="https://polyfill.io/v3/polyfill.min.js?version=3.52.1&features=fetch"></script>
    <script src="https://js.stripe.com/v3/"></script>
    {{--stripe--}}
@endpush

@section('content')
        <div class="checkout_details container pb-5 mb-2 mb-md-4">
            <div class="row mt-5">
                
                
                
                @php($config=\App\CPU\Helpers::get_business_settings('adcb'))
                @if($payment_method == 'adcb' && isset($config)  && $config['status'])
                    <div class="col-md-6 mb-4" style="cursor: pointer">
                        <a class="btn btn-block click-if-alone" onclick="location.href='{{route('adcb-make-wallet-payment',['amount'=>$amount, 'customer_id' => $customer_id ?? ''])}}'">
                            
                        </a>
                            
                    </div>
                @endif
            </div>
        </div>
        
        
        
        
       
@endsection
@push('script')
    <script>
        
    </script>

    <script type="text/javascript">
        function click_if_alone() {
            let total = $('.checkout_details .click-if-alone').length;
            if (Number.parseInt(total) < 2) {
                $('.click-if-alone').click()
                $('.checkout_details').html(`
                    <div style="text-align: center; padding: 20px;">
                        <div class="loading-spinner"></div>
                        <h2 style="color: #28a745; font-family: Arial, sans-serif;">{{\App\CPU\translate('Redirecting to the payment')}}...</h2>
                        <p style="color: #555;">Please wait while we securely process your payment.</p>
                    </div>
                    <style>
                        .loading-spinner {
                            width: 50px;
                            height: 50px;
                            border: 5px solid #f3f3f3;
                            border-top: 5px solid #28a745;
                            border-radius: 50%;
                            animation: spin 1s linear infinite;
                            margin: 15px auto;
                        }
                        @keyframes spin {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(360deg); }
                        }
                    </style>
                `);
            }
        }
        click_if_alone();

    </script>
@endpush