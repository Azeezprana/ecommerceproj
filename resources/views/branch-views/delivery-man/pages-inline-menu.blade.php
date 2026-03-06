<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('branch/delivery-man/earning-statement-overview/*') ?'active':'' }}"><a href="{{ route('branch.delivery-man.earning-statement-overview', ['id' => $delivery_man['id']]) }}">{{\App\CPU\translate('Overview')}}</a></li>
        <li class="{{ Request::is('branch/delivery-man/order-history-log*') ?'active':'' }}"><a href="{{ route('branch.delivery-man.order-history-log', ['id' => $delivery_man['id']]) }}">{{\App\CPU\translate('Order_History_Log')}}</a></li>
        <li class="{{ Request::is('branch/delivery-man/order-wise-earning*') ?'active':'' }}"><a href="{{ route('branch.delivery-man.order-wise-earning', ['id' => $delivery_man['id']]) }}">{{\App\CPU\translate('Earning')}}</a></li>
    </ul>
</div>
