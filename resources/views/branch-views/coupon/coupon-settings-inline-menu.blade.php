<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('branch/coupon/add-new') ? 'active' : '' }}">
            <a href="{{ route('branch.coupon.add-new') }}" class="d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/coupon_setup.png') }}" alt="" width="20">
                {{ \App\CPU\translate('coupon_setup') }}
            </a>
        </li>
        @if(App\CPU\Helpers::get_business_settings('country_code') != 'IN')
        <li class="{{ Request::is('branch/coupon/corporate-creation') ? 'active' : '' }}">
            <a href="{{ route('branch.coupon.corporate-creation') }}" class="d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/corporate_creation.png') }}" alt="" width="20">
                {{ \App\CPU\translate('corporate_creation') }}
            </a>
        </li>
        @endif
    </ul>
</div>
