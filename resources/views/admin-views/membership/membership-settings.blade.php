<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <li class="{{ Request::is('admin/membership/membership-index') ?'active':'' }}"><a href="{{route('admin.membership.membership-index')}}">{{\App\CPU\translate('Membership')}}</a></li>
        <li class="{{ Request::is('admin/membership/membership-benefits-index') ?'active':'' }}"><a href="{{route('admin.membership.membership-benefits-index')}}">{{\App\CPU\translate('Membership_Benefits')}}</a></li>
       
    </ul>
</div>