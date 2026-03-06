<!-- Feature -->
<?php

$branch_id = session('branch_id') ?? 1;

$record = App\Model\FreeShippingMinOrderAmount::where('branch_id', $branch_id)->first();

if ($record && $record->free_delivery_order_amount !== null) {
    $freeDeliveryAmount = max(0, $record->free_delivery_order_amount);
} else {
    $freeDeliveryAmount = max(0, App\CPU\Helpers::get_business_settings('free_delivery_order_amount') ?? 0);
}

?>
<section class="feature-section">
    <div class="container feature-wrap py-3">
        <div class="feature-section-inner">
            <div class="row g-3 g-lg-4">

                <div class="col-lg-3 col-sm-6">
                    <div class="media gap-3 mb-3 align-items-center feature-item">
                        <div class="feature-icon-wrap">
                            <img src="{{theme_asset('assets/img/icons/f1.png')}}" alt="">
                        </div>
                        <div class="media-body">
                            <h5 class="mb-2">{{translate('Free_Shipping')}}</h5>
                            <div class="fs-12">{{translate('Free_Shipping_on_all_Orders_Above')}} {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($freeDeliveryAmount))}}</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-sm-6">
                    <div class="media gap-3 mb-3 align-items-center feature-item">
                        <div class="feature-icon-wrap">
                            <img src="{{theme_asset('assets/img/icons/f2.png')}}" alt="">
                        </div>
                        <div class="media-body">
                            <h5 class="mb-2">{{translate('Fresh_Products')}}</h5>
                            <div class="fs-12">{{translate('Guaranteed Freshness and Quality')}}</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-sm-6">
                    <div class="media gap-3 mb-3 align-items-center feature-item">
                        <div class="feature-icon-wrap">
                            <img src="{{theme_asset('assets/img/icons/f3.png')}}" alt="">
                        </div>
                        <div class="media-body">
                            <h5 class="mb-2">{{translate('100%_Secure_Payment')}}</h5>
                            <div class="fs-12">{{translate('We_Ensure_Secure_Transactions')}}</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-sm-6">
                    <div class="media gap-3 mb-3 align-items-center feature-item">
                        <div class="feature-icon-wrap">
                            <img src="{{theme_asset('assets/img/icons/f4.png')}}" alt="">
                        </div>
                        <div class="media-body">
                            <h5 class="mb-2">{{translate('Customer_Support')}}</h5>
                            <div class="fs-12">{{translate('Our team is here to help you, 9 AM–6 PM')}}</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
