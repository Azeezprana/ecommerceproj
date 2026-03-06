<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('branch/membership/membership-index') ?'active':'' }}"><a href="{{route('branch.membership.membership-index')}}">{{\App\CPU\translate('Membership')}}</a></li>
        <li class="{{ Request::is('branch/membership/membership-benefits-index') ?'active':'' }}"><a href="{{route('branch.membership.membership-benefits-index')}}">{{\App\CPU\translate('Membership_Benefits')}}</a></li>
       
    </ul>
</div>