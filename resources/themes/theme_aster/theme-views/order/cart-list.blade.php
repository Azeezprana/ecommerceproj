@extends('theme-views.layouts.app')

@section('title', translate('cart_list').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))

@section('content')
    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 py-3 mb-5" id="cart-summary">
        @include(VIEW_FILE_NAMES['products_cart_details_partials'])
    </main>
    <!-- End Main Content -->
@endsection

@push('script')
    
    <script>
        cartQuantityInitialize();
        
        function checkout() {
            let order_note = $('#order_note').val();
            //console.log(order_note);
            $.post({
                url: "{{route('order_note')}}",
                data: {
                    _token: '{{csrf_token()}}',
                    order_note: order_note,
    
                },
                beforeSend: function () {
                    $('#loading').addClass('d-grid');
                },
                success: function (data) {
                    let url = "{{ route('checkout-details') }}";
                    location.href = url;
    
                },
                complete: function () {
                    $('#loading').removeClass('d-grid');
                },
            });
        }
    </script>
@endpush
