<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('branch/payment-transaction/adcb-index') ? 'active' : '' }}"><a
                href="{{ route('branch.payment-transaction.adcb-index') }}">{{ \App\CPU\translate('Order Payments') }}</a>
        </li>
        <li class="{{ Request::is('branch/payment-transaction/adcb-wallet-index') ? 'active' : '' }}"><a
                href="{{ route('branch.payment-transaction.adcb-wallet-index') }}">{{ \App\CPU\translate('Wallet Payments') }}</a>
    </ul>
</div>