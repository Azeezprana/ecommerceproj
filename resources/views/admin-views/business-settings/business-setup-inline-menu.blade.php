<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('admin/business-settings/web-config') ?'active':'' }}"><a href="{{route('admin.business-settings.web-config.index')}}">{{\App\CPU\translate('general')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/web-config/app-settings') ?'active':'' }}"><a href="{{route('admin.business-settings.web-config.app-settings')}}">{{\App\CPU\translate('App_Settings')}}</a></li>
        <li class="{{ Request::is('admin/product-settings/inhouse-shop') ?'active':'' }}"><a href="{{ route('admin.product-settings.inhouse-shop') }}">{{\App\CPU\translate('In-House_Shop')}}</a></li>
        <!--<li class="{{ Request::is('admin/business-settings/seller-settings') ?'active':'' }}"><a href="{{route('admin.business-settings.seller-settings.index')}}">{{\App\CPU\translate('Seller')}}</a></li>-->
        <li class="{{ Request::is('admin/customer/customer-settings') ?'active':'' }}"><a href="{{route('admin.customer.customer-settings')}}">{{\App\CPU\translate('Customer')}}</a></li>
        <li class="{{ Request::is('admin/refund-section/refund-index') ?'active':'' }}"><a href="{{route('admin.refund-section.refund-index')}}">{{\App\CPU\translate('refund')}}</a></li>
        <li class="{{ Request::is('admin/replacement-section/replacement-index') ?'active':'' }}"><a href="{{route('admin.replacement-section.replacement-index')}}">{{\App\CPU\translate('replacement')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/shipping-method/setting') ?'active':'' }}"><a href="{{route('admin.business-settings.shipping-method.setting')}}">{{\App\CPU\translate('Shipping_Method')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/order-settings/index') ?'active':'' }}"><a href="{{route('admin.business-settings.order-settings.index')}}">{{\App\CPU\translate('Order')}}</a></li>
        <li class="{{ Request::is('admin/product-settings') ?'active':'' }}"><a href="{{ route('admin.product-settings.index') }}">{{\App\CPU\translate('Product')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/delivery-restriction') ? 'active':'' }}"><a href="{{ route('admin.business-settings.delivery-restriction.index') }}">{{\App\CPU\translate('Delivery_Restriction')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/cookie-settings') ? 'active':'' }}"><a href="{{ route('admin.business-settings.cookie-settings') }}">{{\App\CPU\translate('Cookie_Settings')}}</a></li>
        @if(theme_root_path() == 'theme_fashion')
        <li class="{{ Request::is('admin/business-settings/all-pages-banner') ? 'active':'' }}"><a href="{{ route('admin.business-settings.all-pages-banner') }}">{{translate('All_Pages_Banner')}}</a></li>
        @endif
        <li class="{{ Request::is('admin/business-settings/otp-setup') ? 'active':'' }}"><a href="{{ route('admin.business-settings.otp-setup') }}">{{translate('OTP_and_Login_Setup')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/timeSlot*') ? 'active':'' }}"><a href="{{ route('admin.business-settings.timeSlot.add-new') }}">{{\App\CPU\translate('Delivery Time Slot')}}</a></li>
        <li class="{{ Request::is('admin/business-settings/delivery-cancellation-reasons*') ? 'active':'' }}"><a href="{{ route('admin.business-settings.delivery-cancellation-reasons.add-new') }}">{{\App\CPU\translate('Cancellation Reasons')}}</a></li>
         <li class="{{ Request::is('admin/business-settings/delivery-setup') ? 'active' : '' }}"><a
                href="{{ route('admin.business-settings.delivery-setup') }}">{{ \App\CPU\translate('Delivery Fee Setup') }}</a>
        </li>
        <li class="{{ Request::is('admin/business-settings/branch-wise-role-setup') ? 'active' : '' }}"><a
                href="{{ route('admin.business-settings.branch-wise-role-setup.add-new') }}">{{ \App\CPU\translate('Branch Wise Role Setup') }}</a>
        </li>
         <li class="{{ Request::is('admin/business-settings/support-reason*') ? 'active' : '' }}">
            <a href="{{ route('admin.business-settings.support-reason.add-new') }}">
                {{ (\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0) == 1 
                    ? \App\CPU\translate('support/Order Reasons') 
                    : \App\CPU\translate('support_Reasons') }}
            </a>
        </li>

        <li class="{{ Request::is('admin/business-settings/replacement-reasons*') ? 'active' : '' }}"><a
                href="{{ route('admin.business-settings.replacement-reasons.add-new') }}">{{ \App\CPU\translate('order') }} {{ \App\CPU\translate('replacement') }} / {{ \App\CPU\translate('refund') }} {{ \App\CPU\translate('reasons') }}</a>
        </li>
        <!--<li class="{{ Request::is('admin/business-settings/express-delivery*') ? 'active' : '' }}">-->
        <!--        <a href="{{ route('admin.business-settings.express-delivery.index') }}">-->
        <!--                {{ \App\CPU\translate('branch_Express_Delivery') }}-->
        <!--        </a>-->
        <!--</li>-->
        <!--<li class="{{ Request::is('admin/business-settings/free-shipping-min-order-amount*') ? 'active' : '' }}">-->
        <!--        <a href="{{ route('admin.business-settings.free-shipping-min-order-amount.index') }}">-->
        <!--                {{\App\CPU\translate('Branch')}} {{\App\CPU\translate('Free')}} {{\App\CPU\translate('Shipping')}} {{\App\CPU\translate('Minimum')}} {{\App\CPU\translate('OrderAmount')}}-->
        <!--        </a>-->
        <!--</li>-->
        <!--<li class="{{ Request::is('admin/business-settings/platform-fee*') ? 'active' : '' }}">-->
        <!--        <a href="{{ route('admin.business-settings.platform-fee.index') }}">-->
        <!--                {{\App\CPU\translate('branch_Platform_Fee')}}-->
        <!--        </a>-->
        <!--</li>-->
        @if('IN' == App\CPU\Helpers::get_business_settings('country_code'))
        <li class="{{ Request::is('admin/business-settings/branchwise-business-setup*') ? 'active' : '' }}">
                <a href="{{ route('admin.business-settings.branchwise-business-setup.index') }}">
                        {{ \App\CPU\translate('branch wise business setup') }}
                </a>
        </li>
        @endif
    </ul>
</div>
