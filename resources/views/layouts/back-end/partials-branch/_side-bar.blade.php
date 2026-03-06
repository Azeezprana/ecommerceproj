<div id="sidebarMain" class="d-none">
    <aside
        style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
        class="bg-white js-navbar-vertical-aside navbar navbar-vertical-aside navbar-vertical navbar-vertical-fixed navbar-expand-xl navbar-bordered  ">
        @php($branch_id = auth('branch')->id() ?? 1)
        @php($country_code = App\CPU\Helpers::get_business_settings('country_code'))
        <div class="navbar-vertical-container">
            <div class="navbar-vertical-footer-offset pb-0">
                <div class="navbar-brand-wrapper justify-content-between side-logo">
                    <!-- Logo -->
                    @php($e_commerce_logo=\App\Model\BusinessSetting::where(['type'=>'company_web_logo'])->first()->value)
                    <a class="navbar-brand" href="{{route('branch.dashboard.index')}}" aria-label="Front">
                        <img onerror="this.src='{{asset('public/assets/back-end/img/900x400/img1.jpg')}}'"
                             class="navbar-brand-logo-mini for-web-logo max-h-30"
                             src="{{asset("storage/app/public/company/$e_commerce_logo")}}" alt="Logo">
                    </a>
                    <!-- Navbar Vertical Toggle -->
                    <button type="button"
                            class="d-none js-navbar-vertical-aside-toggle-invoker navbar-vertical-aside-toggle btn btn-icon btn-xs btn-ghost-dark">
                        <i class="tio-clear tio-lg"></i>
                    </button>
                    <!-- End Navbar Vertical Toggle -->

                    <button type="button" class="js-navbar-vertical-aside-toggle-invoker close">
                        <i class="tio-first-page navbar-vertical-aside-toggle-short-align" data-toggle="tooltip"
                           data-placement="right" title="" data-original-title="Collapse"></i>
                        <i class="tio-last-page navbar-vertical-aside-toggle-full-align"
                           data-template="<div class=&quot;tooltip d-none d-sm-block&quot; role=&quot;tooltip&quot;><div class=&quot;arrow&quot;></div><div class=&quot;tooltip-inner&quot;></div></div>"
                           data-toggle="tooltip" data-placement="right" title="" data-original-title="Expand"></i>
                    </button>
                </div>

                <!-- Content -->
                <div class="navbar-vertical-content">
                    <!-- Search Form -->
                    <div class="sidebar--search-form pb-3 pt-4">
                        <div class="search--form-group">
                            <button type="button" class="btn"><i class="tio-search"></i></button>
                            <input type="text" class="js-form-search form-control form--control" id="search-bar-input"
                                   placeholder="{{\App\CPU\translate('search_menu')}}...">
                        </div>
                    </div>
                    <!-- <div class="input-group">-->
                    <!--    <diV class="card search-card" id="search-card"-->
                    <!--         style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}}">-->
                    <!--        <div class="card-body search-result-box" id="search-result-box">-->

                    <!--        </div>-->
                    <!--    </diV>-->
                    <!--</div>-->
                    <!-- End Search Form -->
                    <ul class="navbar-nav navbar-nav-lg nav-tabs">
                        <!-- Dashboards -->
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/dashboard')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               title="{{\App\CPU\translate('Dashboard')}}"
                               href="{{route('branch.dashboard.index')}}">
                                <i class="tio-home-vs-1-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Dashboard')}}
                                </span>
                            </a>
                        </li>
                        @if($country_code == 'AE')
                         <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/kpi-index') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.kpi-index') }}"
                                title="{{ \App\CPU\translate('KPI  ') }} {{ \App\CPU\translate('Dashboard') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    KPI Dashboard
                                </span>
                            </a>
                        </li>
                        <!-- End Dashboards -->
                        @endif
                        <!-- POS -->
                        @if (\App\CPU\Helpers::module_permission_check_branch('pos_management'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/pos*')?'active':''}}" hidden>
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                   title="{{\App\CPU\translate('POS')}}" href="{{route('branch.pos.index')}}">
                                    <i class="tio-shopping nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('POS')}}</span>
                                </a>
                            </li>
                        @endif
                        <!-- End POS -->

                        <!-- Order Management -->
                        @if(\App\CPU\Helpers::module_permission_check_branch('order_management'))
                            <li class="nav-item {{Request::is('branch/orders*')?'scroll-here':''}}">
                                <small class="nav-subtitle" title="">{{\App\CPU\translate('order_management')}}</small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                            <!-- Order -->
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/orders*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:void(0)" title="{{\App\CPU\translate('orders')}}">
                                    <i class="tio-shopping-cart-outlined nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('orders')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('branch/order*')?'block':'none'}}">
                                    @if(\App\CPU\Helpers::module_permission_check_branch('pending') && 
                                        \App\CPU\Helpers::module_permission_check_branch('confirmed') && 
                                        \App\CPU\Helpers::module_permission_check_branch('processing') && 
                                        \App\CPU\Helpers::module_permission_check_branch('picking') && 
                                        \App\CPU\Helpers::module_permission_check_branch('hold') && 
                                        \App\CPU\Helpers::module_permission_check_branch('picking_completed') && 
                                        \App\CPU\Helpers::module_permission_check_branch('out_for_delivery') && 
                                        \App\CPU\Helpers::module_permission_check_branch('delivered') && 
                                        \App\CPU\Helpers::module_permission_check_branch('returned') && 
                                        \App\CPU\Helpers::module_permission_check_branch('failed_to_delivery') && 
                                        \App\CPU\Helpers::module_permission_check_branch('cancelled'))
                                    <li class="nav-item {{Request::is('branch/orders/list/all')?'active':''}}">
                                        <a class="nav-link" href="{{route('branch.orders.list',['all'])}}"
                                           title="{{\App\CPU\translate('All')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('All')}}
                                                <span class="badge badge-soft-info badge-pill ml-1">
                                                    {{\App\Model\Order::when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                                            return $query->where('branch_id', $branch_id);
                                                                        })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('pending'))
                                    <li class="nav-item {{Request::is('branch/orders/list/pending')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['pending'])}}"
                                           title="{{\App\CPU\translate('pending')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('pending')}}
                                            <span class="badge badge-soft-info badge-pill ml-1">
                                                {{\App\Model\Order::where(['order_status'=>'pending'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                            </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('confirmed'))
                                    <li class="nav-item {{Request::is('branch/orders/list/confirmed')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['confirmed'])}}"
                                           title="{{\App\CPU\translate('confirmed')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('confirmed')}}
                                                <span class="badge badge-soft-success badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'confirmed'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('processing'))
                                    <li class="nav-item {{Request::is('branch/orders/list/processing')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['processing'])}}"
                                           title="{{\App\CPU\translate('Packaging')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('Packaging')}}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'processing'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('picking'))
                                    <li
                                        class="nav-item {{ Request::is('branch/orders/list/picking') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.orders.list', ['picking']) }}"
                                            title="{{ \App\CPU\translate('picking') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('picking') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                   {{ \App\Model\Order::where(['order_status' => 'picking'])
                                                   ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count() }}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('hold'))
                                    <li
                                        class="nav-item {{ Request::is('branch/orders/list/hold') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.orders.list', ['hold']) }}"
                                            title="{{ \App\CPU\translate('hold') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('hold') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                     {{\App\Model\Order::where(['order_status'=>'hold'])
                                                     ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}} 
                                                    
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('picking_completed'))
                                    <li
                                        class="nav-item {{ Request::is('branch/orders/list/partially_picked') ? 'active' : '' }}">
                                        <a class="nav-link "
                                            href="{{ route('branch.orders.list', ['partially_picked']) }}"
                                            title="{{ \App\CPU\translate('partially_picked') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('partially_picked') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                   {{ \App\Model\Order::where(['order_status' => 'partially_picked'])
                                                   ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count() }}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    <li
                                        class="nav-item {{ Request::is('branch/orders/list/pickingcompleted') ? 'active' : '' }}">
                                        <a class="nav-link "
                                            href="{{ route('branch.orders.list', ['pickingcompleted']) }}"
                                            title="{{ \App\CPU\translate('picking_completed') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('picking_completed') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                   {{ \App\Model\Order::where(['order_status' => 'pickingcompleted'])
                                                   ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count() }}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('out_for_delivery'))
                                    <li class="nav-item {{Request::is('branch/orders/list/out_for_delivery')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['out_for_delivery'])}}"
                                           title="{{\App\CPU\translate('out_for_delivery')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('out_for_delivery')}}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'out_for_delivery'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('delivered'))
                                    <li class="nav-item {{Request::is('branch/orders/list/delivered')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['delivered'])}}"
                                           title="{{\App\CPU\translate('delivered')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('delivered')}}
                                                <span class="badge badge-soft-success badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'delivered'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('returned'))
                                    <li class="nav-item {{Request::is('branch/orders/list/returned')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['returned'])}}"
                                           title="{{\App\CPU\translate('returned')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('returned')}}
                                                    <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\Order::where('order_status','returned')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('failed_to_delivery'))
                                    <li class="nav-item {{Request::is('branch/orders/list/failed')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['failed'])}}"
                                           title="{{\App\CPU\translate('failed')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('Failed_to_Deliver')}}
                                                <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'failed'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check_branch('cancelled'))
                                    <li class="nav-item {{Request::is('branch/orders/list/canceled')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.orders.list',['canceled'])}}"
                                           title="{{\App\CPU\translate('canceled')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('canceled')}}
                                                    <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'canceled'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @if (\App\CPU\Helpers::module_permission_check_branch('refund_requests'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/refund-section/refund/*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('Refund_Requests')}}">
                                    <i class="tio-receipt-outlined nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('Refund_Requests')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('branch/refund-section/refund*')?'block':'none'}}">
                                    @if (\App\CPU\Helpers::module_permission_check_branch('refund_pending'))
                                    <li class="nav-item {{Request::is('branch/refund-section/refund/list/pending')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('branch.refund-section.refund.list',['pending'])}}"
                                           title="{{\App\CPU\translate('pending')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                              {{\App\CPU\translate('pending')}}
                                                <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\RefundRequest::where('status','pending')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if (\App\CPU\Helpers::module_permission_check_branch('refund_approved'))
                                    <li class="nav-item {{Request::is('branch/refund-section/refund/list/approved')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('branch.refund-section.refund.list',['approved'])}}"
                                           title="{{\App\CPU\translate('approved')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                               {{\App\CPU\translate('approved')}}
                                                <span class="badge badge-soft-info badge-pill ml-1">
                                                    {{\App\Model\RefundRequest::where('status','approved')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if (\App\CPU\Helpers::module_permission_check_branch('refund_pickup'))
                                    <li class="nav-item {{Request::is('branch/refund-section/refund/list/pick_up')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('branch.refund-section.refund.list',['pick_up'])}}"
                                           title="{{\App\CPU\translate('pick_up')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                               {{\App\CPU\translate('pick_up')}}
                                                <span class="badge badge-soft-info badge-pill ml-1">
                                                    {{\App\Model\RefundRequest::where('status','pick_up')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if (\App\CPU\Helpers::module_permission_check_branch('refund_refunded'))
                                    <li class="nav-item {{Request::is('branch/refund-section/refund/list/refunded')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('branch.refund-section.refund.list',['refunded'])}}"
                                           title="{{\App\CPU\translate('refunded')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                               {{\App\CPU\translate('refunded')}}
                                                <span class="badge badge-soft-success badge-pill ml-1">
                                                    {{\App\Model\RefundRequest::where('status','refunded')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if (\App\CPU\Helpers::module_permission_check_branch('refund_rejected'))
                                    <li class="nav-item {{Request::is('branch/refund-section/refund/list/rejected')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('branch.refund-section.refund.list',['rejected'])}}"
                                           title="{{\App\CPU\translate('rejected')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                               {{\App\CPU\translate('rejected')}}
                                                <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\RefundRequest::where('status','rejected')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                        @endif
                        <!--Order Management Ends-->

                        <!--Product Management -->
                        @if(\App\CPU\Helpers::module_permission_check_branch('product_management'))
                            <li class="nav-item {{(Request::is('branch/brand*') || Request::is('branch/category*') || (Request::is('branch/unit*'))|| Request::is('branch/sub*') || Request::is('branch/attribute*') || Request::is('branch/product*'))?'scroll-here':''}}">
                                <small class="nav-subtitle"
                                       title="">{{\App\CPU\translate('product_management')}}</small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                            <!-- Pages -->
                            @if(\App\CPU\Helpers::module_permission_check_branch('category_setup'))
                            <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/category*') ||Request::is('branch/sub*')) ?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('Category_Setup')}}">
                                    <i class="tio-filter-list nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('Category_Setup')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{(Request::is('branch/category*') ||Request::is('branch/sub*'))?'block':''}}">
                                    @if(\App\CPU\Helpers::module_permission_check_branch('categories'))
                                    <li class="nav-item {{Request::is('branch/category/view')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.category.view')}}"
                                           title="{{\App\CPU\translate('Categories')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('Categories')}}</span>
                                        </a>
                                    </li>
                                    
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('sub_categories'))
                                    <li class="nav-item {{Request::is('branch/sub-category/view')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.sub-category.view')}}"
                                           title="{{\App\CPU\translate('Sub_Categories')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('Sub_Categories')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('sub_sub_categories'))
                                    <li class="nav-item {{Request::is('branch/sub-sub-category/view')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.sub-sub-category.view')}}"
                                           title="{{\App\CPU\translate('Sub_Sub_Categories')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('Sub_Sub_Categories')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                     @if(\App\CPU\Helpers::module_permission_check_branch('categories'))
                                     <li
                                        class="nav-item {{ Request::is('branch/category/category-import') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.category.category-import') }}"
                                            title="{{ \App\CPU\translate('category_import') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('category_import') }}</span>
                                        </a>
                                    </li>
                                     @endif
                                </ul>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check_branch('brands'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/brand*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('brands')}}">
                                    <i class="tio-star nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('brands')}}</span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('branch/brand*')?'block':'none'}}">
                                    @if(\App\CPU\Helpers::module_permission_check_branch('add_brand'))
                                    <li class="nav-item {{Request::is('branch/brand/add-new')?'active':''}}"
                                        title="{{\App\CPU\translate('add_new')}}">
                                        <a class="nav-link " href="{{route('branch.brand.add-new')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('add_new')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('brand_list'))
                                    <li class="nav-item {{Request::is('branch/brand/list')?'active':''}}"
                                        title="{{\App\CPU\translate('List')}}">
                                        <a class="nav-link " href="{{route('branch.brand.list')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('List')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check_branch('units'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/unit*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('units')}}">
                                    <i class="tio-star nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('units')}}</span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('branch/unit*')?'block':'none'}}">
                                    @if(\App\CPU\Helpers::module_permission_check_branch('add_unit'))
                                    <li class="nav-item {{Request::is('branch/unit/add-new')?'active':''}}"
                                        title="{{\App\CPU\translate('add_new')}}">
                                        <a class="nav-link " href="{{route('branch.unit.add-new')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('add_new')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('unit_list'))
                                    <li class="nav-item {{Request::is('branch/unit/list')?'active':''}}"
                                        title="{{\App\CPU\translate('List')}}">
                                        <a class="nav-link " href="{{route('branch.unit.list')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('List')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check_branch('attributes'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/attribute*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                   href="{{route('branch.attribute.view')}}"
                                   title="{{\App\CPU\translate('Product_Attributes')}}">
                                    <i class="tio-category-outlined nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('Product_Attributes')}}</span>
                                </a>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check_branch('inhouse_products'))
                            <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/product/list/in_house') || Request::is('branch/product/bulk-import') || (Request::is('branch/product/add-new')) || (Request::is('branch/product/view/*')) || (Request::is('branch/product/barcode/*')))?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('InHouse Products')}}">
                                    <i class="tio-shop nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        <span class="text-truncate">{{\App\CPU\translate('InHouse Products')}}</span>
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{(Request::is('branch/product/list/in_house') || (Request::is('branch/product/stock-limit-list/in_house')) || (Request::is('branch/product/bulk-import')) || (Request::is('branch/product/add-new')) || (Request::is('branch/product/view/*')) || (Request::is('branch/product/barcode/*')))?'block':''}}">
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('products'))
                                    <li class="nav-item {{(Request::is('branch/product/list/in_house') || (Request::is('branch/product/add-new')) || (Request::is('branch/product/view/*')) ||
                                    (Request::is('branch/product/attributes-price-change')) || (Request::is('branch/product/sale-price-change-upload')) || (Request::is('branch/product/barcode/*'))) ?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.product.list',['in_house', ''])}}"
                                           title="{{\App\CPU\translate('Products')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('Products')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('bulk_import'))
                                    <li class="nav-item {{Request::is('branch/product/bulk-import')?'active':''}}">
                                        <a class="nav-link " href="{{route('branch.product.bulk-import')}}"
                                           title="{{\App\CPU\translate('bulk_import')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('bulk_import')}}</span>
                                        </a>
                                    </li>
                                    <li
                                        class="nav-item {{ Request::is('branch/product/bulk-image-upload') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.product.bulk-image-upload') }}"
                                            title="{{ \App\CPU\translate('bulk_image_upload') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('bulk_image_upload') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('sale_price_change'))
                                    <li
                                        class="nav-item {{ Request::is('branch/product/sale-price-change-upload') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.product.sale-price-change-upload') }}"
                                            title="{{ \App\CPU\translate('Sale Price Change (Excel Upload)') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('Sale Price Change (Excel Upload)') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('name_description_change'))
                                    <li
                                        class="nav-item {{ Request::is('branch/product/name-description-change-upload') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.product.name-description-change-upload') }}"
                                            title="{{ \App\CPU\translate('Name/Description Change (Excel Upload)') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('Name/Description Change XL Upload)') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check_branch('attribute_price_change'))
                                    <li
                                        class="nav-item {{ Request::is('branch/product/attributes-price-change') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('branch.product.attributes-price-change') }}"
                                            title="{{ \App\CPU\translate('Attribute-wise Price Change') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('Attribute-wise Price Change') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                            
                            
                            <li class="navbar-vertical-aside-has-menu {{Request::is('branch/product/list/seller*')||Request::is('branch/product/updated-product-list')?'active':''}}" hidden>
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:"
                                   title="{{\App\CPU\translate('Seller')}} {{\App\CPU\translate('Products')}}">
                                    <i class="tio-airdrop nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('Seller')}} {{\App\CPU\translate('Products')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('branch/product/list/seller*')||Request::is('branch/product/updated-product-list')?'block':''}}">

                                    @if (\App\CPU\Helpers::get_business_settings('product_wise_shipping_cost_approval')==1)
                                        <li class="nav-item {{Request::is('branch/product/updated-product-list')?'active':''}}">
                                            <a class="nav-link" title="{{\App\CPU\translate('updated_products')}}"
                                               href="{{route('branch.product.updated-product-list')}}">
                                                <span class="tio-circle nav-indicator-icon"></span>
                                                <span
                                                    class="text-truncate">{{\App\CPU\translate('updated_products')}} </span>
                                            </a>
                                        </li>
                                    @endif
                                    <li class="nav-item {{str_contains(url()->current().'?status='.request()->get('status'),'/branch/product/list/seller?status=0')==1?'active':''}}">
                                        <a class="nav-link"
                                           title="{{\App\CPU\translate('New')}} {{\App\CPU\translate('Products')}}"
                                           href="{{route('branch.product.list',['seller', 'status'=>'0'])}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('New')}} {{\App\CPU\translate('Products')}} </span>
                                        </a>
                                    </li>
                                    <li class="nav-item {{str_contains(url()->current().'?status='.request()->get('status'),'/branch/product/list/seller?status=1')==1?'active':''}}">
                                        <a class="nav-link"
                                           title="{{\App\CPU\translate('Approved')}} {{\App\CPU\translate('Products')}}"
                                           href="{{route('branch.product.list',['seller', 'status'=>'1'])}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('Approved')}} {{\App\CPU\translate('Products')}}</span>
                                        </a>
                                    </li>
                                    <li class="nav-item {{str_contains(url()->current().'?status='.request()->get('status'),'/branch/product/list/seller?status=2')==1?'active':''}}">
                                        <a class="nav-link"
                                           title="{{\App\CPU\translate('Denied')}} {{\App\CPU\translate('Products')}}"
                                           href="{{route('branch.product.list',['seller', 'status'=>'2'])}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('Denied')}} {{\App\CPU\translate('Products')}}</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                        <!--Product Management Ends-->

                        @if(\App\CPU\Helpers::module_permission_check_branch('promotion_management'))
                        <!--promotion management start-->
                        <li class="nav-item {{(Request::is('branch/banner*') || (Request::is('branch/coupon*')) || (Request::is('branch/notification*')) || (Request::is('branch/deal*')))?'scroll-here':''}}">
                            <small class="nav-subtitle" title="">{{\App\CPU\translate('promotion_management')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check_branch('banners'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/banner*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.banner.list')}}" title="{{\App\CPU\translate('banners')}}">
                                <i class="tio-photo-square-outlined nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('banners')}}</span>
                            </a>
                        </li>
                        @endif
                        
                         @if((\App\CPU\Helpers::module_permission_check_branch('refer & Earn')) && (\App\CPU\Helpers::get_business_settings('country_code')=='IN'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/refer&earn*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.refer-earn.index')}}" title="{{\App\CPU\translate('refer & Earn')}}">
                                <i class="tio-photo-square-outlined nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('refer & Earn')}}</span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('offers_and_deals'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/coupon*') || Request::is('branch/deal*'))?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Offers_&_Deals')}}">
                                <i class="tio-users-switch nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('Offers_&_Deals')}}</span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{(Request::is('branch/coupon*') || Request::is('branch/deal*'))?'block':'none'}}">
                                @if(\App\CPU\Helpers::module_permission_check_branch('coupon'))
                                <li class="navbar-vertical-aside-has-menu {{Request::is('branch/coupon*')?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.coupon.add-new')}}"
                                       title="{{\App\CPU\translate('coupon')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('coupon')}}</span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('flash_deals'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/deal/flash') || (Request::is('branch/deal/update*')))?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.deal.flash')}}"
                                       title="{{\App\CPU\translate('Flash_Deals')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('deal_of_the_day')}}</span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('deal_of_the_day'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/deal/day') || (Request::is('branch/deal/day-update*')))?'active':''}}" hidden>
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.deal.day')}}"
                                       title="{{\App\CPU\translate('deal_of_the_day')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{\App\CPU\translate('deal_of_the_day')}}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('featured_deal'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/deal/feature') || Request::is('branch/deal/edit*'))?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.deal.feature')}}"
                                       title="{{\App\CPU\translate('Featured_Deal')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{\App\CPU\translate('Featured_Deal')}}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('happy_hours'))
                                <li
                                    class="navbar-vertical-aside-has-menu {{ Request::is('branch/deal/happyhour') ? 'active' : '' }}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                        href="{{ route('branch.deal.happyhour') }}"
                                        title="{{ \App\CPU\translate('Happy_Hours_Delas') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('Happy_Hours_Deals') }}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('order_value_promo'))
                                <li
                                    class="navbar-vertical-aside-has-menu {{ Request::is('branch/deal/order_value_promo') ? 'active' : '' }}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                        href="{{ route('branch.deal.order_value_promo') }}"
                                        title="{{ \App\CPU\translate('order_value_promo') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('order_value_promo') }}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if($country_code == 'AE' && \App\CPU\Helpers::module_permission_check_branch('coupon'))
                                 <li
                                    class="navbar-vertical-aside-has-menu {{ Request::is('branch/deal/anniversary_discount') ? 'active' : '' }}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                        href="{{ route('branch.deal.anniversary_discount') }}"
                                        title="{{ \App\CPU\translate('anniversary_discount') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('anniversary_discount') }}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                
                                
                            </ul>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('push_notification'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/notification*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.notification.add-new')}}"
                               title="{{\App\CPU\translate('Push_Notification')}}">
                                <i class="tio-notifications-on-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Push_Notification')}}
                                </span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('announcements'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/business-settings/announcement')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.business-settings.announcement')}}"
                               title="{{\App\CPU\translate('announcement')}}">
                                <i class="tio-mic-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('announcement')}}
                                </span>
                            </a>
                        </li>
                        @endif
                        <!--promotion management end-->
                        @endif
                        
                        <!-- payment Transactions Management -->
                        @if (\App\CPU\Helpers::module_permission_check_branch('payment_transaction_management') && $country_code == 'AE')
                        <li class="nav-item {{ Request::is('branch/payment-transaction*') ? 'scroll-here' : '' }}">
                                <small class="nav-subtitle"
                                    title="">{{ \App\CPU\translate('payment_transactions_management') }}</small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                            <!-- Order -->
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/payment-transaction*') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                    href="javascript:void(0)" title="{{ \App\CPU\translate('payment-transaction') }}">
                                    <i class="tio-money-vs nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('payment-Transaction') }}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{ Request::is('branch/payment-transaction*') ? 'block' : 'none' }}">
                                    <li class="nav-item {{ Request::is('branch/payment-transaction/adcb-index') ? 'active' : '' }}">
                                        <a class="nav-link" href="{{ route('branch.payment-transaction.adcb-index') }}"
                                            title="{{ \App\CPU\translate('ADCB') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('ADCB') }}
                                            </span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif

                        <!-- end refund section -->
                        @if(\App\CPU\Helpers::module_permission_check_branch('support_section'))
                        <li class="nav-item {{(Request::is('branch/support-ticket*') || Request::is('branch/contact*'))?'scroll-here':''}}">
                            <small class="nav-subtitle"
                                   title="">{{\App\CPU\translate('help_&_support_section')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check_branch('messages'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/contact*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.contact.list')}}" title="{{\App\CPU\translate('messages')}}">
                                <i class="tio-messages nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                <span class="position-relative">
                                    {{\App\CPU\translate('messages')}}
                                    @php($message=\App\Model\Contact::where('seen',0)->count())
                                    @if($message!=0)
                                        <span
                                            class="btn-status btn-xs-status btn-status-danger position-absolute top-0 menu-status"></span>
                                    @endif
                                </span>
                            </span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('support_ticket'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/support-ticket*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.support-ticket.view')}}"
                               title="{{\App\CPU\translate('Support_Ticket')}}">
                                <i class="tio-chat nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                <span class="position-relative">
                                    {{\App\CPU\translate('Support_Ticket')}}
                                    @if(\App\Model\SupportTicket::where('status','open')->count()>0)
                                        <span
                                            class="btn-status btn-xs-status btn-status-danger position-absolute top-0 menu-status"></span>
                                    @endif
                                </span>
                            </span>
                            </a>
                        </li>
                        @endif
                        @endif
                        <!--support section ends here-->

                        <!--Reports & Analytics section-->
                        @if(\App\CPU\Helpers::module_permission_check_branch('report'))
                        <li class="nav-item {{(Request::is('branch/report/earning') || Request::is('branch/report/inhoue-product-sale') || Request::is('branch/report/seller-report') || Request::is('branch/report/earning') || Request::is('branch/transaction/list') || Request::is('branch/refund-section/refund-list') || Request::is('branch/stock/product-in-wishlist') || Request::is('branch/reviews*') || Request::is('branch/stock/product-stock')) ? 'scroll-here':''}}">
                            <small class="nav-subtitle" title="">
                                {{\App\CPU\translate('Reports')}} & {{\App\CPU\translate('Analysis')}}
                            </small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check_branch('sales_and_transaction_report'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/report/admin-earning') || Request::is('branch/report/seller-earning') || Request::is('branch/report/inhoue-product-sale') || Request::is('branch/report/seller-report') || Request::is('branch/report/earning') || Request::is('branch/transaction/order-transaction-list') || Request::is('branch/transaction/expense-transaction-list') || Request::is('branch/transaction/refund-transaction-list')) ?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Sales_&_Transaction_Report')}}">
                                <i class="tio-chart-bar-4 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Sales_&_Transaction_Report')}}
                            </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{(Request::is('branch/report/admin-earning') || Request::is('branch/report/seller-earning') || Request::is('branch/report/inhoue-product-sale') || Request::is('branch/report/seller-report') || Request::is('branch/report/earning') || Request::is('branch/transaction/order-transaction-list') || Request::is('branch/transaction/expense-transaction-list') || Request::is('branch/transaction/refund-transaction-list')) ?'block':'none'}}">
                                @if(\App\CPU\Helpers::module_permission_check_branch('earning_report'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/report/admin-earning') || Request::is('branch/report/seller-earning'))?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.report.admin-earning')}}"
                                       title="{{\App\CPU\translate('Earning')}} {{\App\CPU\translate('reports')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                       {{\App\CPU\translate('Earning')}} {{\App\CPU\translate('reports')}}
                                    </span>
                                    </a>
                                </li>
                                 @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('inhouse_sales_report'))
                                <li class="nav-item {{Request::is('branch/report/inhoue-product-sale')?'active':''}}" hidden>
                                    <a class="nav-link" href="{{route('branch.report.inhoue-product-sale')}}"
                                       title="{{\App\CPU\translate('inhouse')}} {{\App\CPU\translate('sales')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('inhouse')}} {{\App\CPU\translate('sales')}}
                                    </span>
                                    </a>
                                </li>
                                 @endif
                                
                                
                                <li class="nav-item {{Request::is('branch/report/seller-report')?'active':''}}" hidden>
                                    <a class="nav-link" href="{{route('branch.report.seller-report')}}"
                                       title="{{\App\CPU\translate('seller')}} {{\App\CPU\translate('sales')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate text-capitalize">
                                        {{\App\CPU\translate('seller')}} {{\App\CPU\translate('report')}}
                                    </span>
                                    </a>
                                </li>
                                 
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('transaction_report'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/transaction/order-transaction-list') || Request::is('branch/transaction/expense-transaction-list') || Request::is('branch/transaction/refund-transaction-list'))?'active':''}}" hidden>
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.transaction.order-transaction-list')}}"
                                       title="{{\App\CPU\translate('Transaction_Report')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                     {{\App\CPU\translate('Transaction_Report')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check_branch('product_report'))
                        <li class="navbar-vertical-aside-has-menu {{ (Request::is('branch/report/all-product') ||Request::is('branch/stock/product-in-wishlist') || Request::is('branch/stock/product-stock')) ?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.report.all-product')}}" title="{{\App\CPU\translate('Product_Report')}}">
                                <i class="tio-chart-bar-4 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                            <span class="position-relative">
                                {{\App\CPU\translate('Product_Report')}}
                            </span>
                        </span>
                            </a>
                        </li>
                        @if($country_code == 'AE')
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/el-grocery-report') ? 'active' : '' }}" hidden>
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.el-grocery-report') }}"
                                title=" {{ \App\CPU\translate('EL ') }} {{ \App\CPU\translate('Grocery Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    eL Grocery Report
                                </span>
                            </a>
                        </li>
                        
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/insta-mart-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.insta-mart-report') }}"
                                title=" {{ \App\CPU\translate('InstaShop ') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    InstaShop & eL Grocery Report
                                </span>
                            </a>
                        </li>
                        @endif
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('order_report'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/customer-wise-sale') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.customer-wise-sale') }}"
                                title="{{ \App\CPU\translate('Customer ') }} {{ \App\CPU\translate('Wise Sale Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('customer_wise_sale_report') }}
                                </span>
                            </a>
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/report/order')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.report.order')}}"
                               title="{{\App\CPU\translate('Order')}} {{\App\CPU\translate('Report')}}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                             {{\App\CPU\translate('Order_Report')}}
                            </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/order-detail-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.order-detail-report') }}"
                                title="{{ \App\CPU\translate('Order Detail') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Order Detail') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/order-performance-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.order-performance-report') }}"
                                title="{{ \App\CPU\translate('Order Performance') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Order Performance') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('picker_report'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/picker-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.picker-report') }}"
                                title="{{ \App\CPU\translate('Hourly Wise ') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('picker') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check_branch('delivery_manager_report'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/delivery-manager-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.delivery-manager-report') }}"
                                title="{{ \App\CPU\translate('Delivery Manager ') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Delivery Manager') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/delivery-manager-report-v1') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.delivery-manager-report-v1') }}"
                                title="{{ \App\CPU\translate('Delivery') }} {{ \App\CPU\translate('Manager') }} {{ \App\CPU\translate('Report') }} v1">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Delivery') }} {{ \App\CPU\translate('Manager') }} {{ \App\CPU\translate('Report') }} v1
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/delivery-man-cash-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.delivery-man-cash-report') }}"
                                title="{{ \App\CPU\translate('DeliveryMan Cash ') }} {{ \App\CPU\translate('Collect Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('DeliveryMan Cash ') }} {{ \App\CPU\translate('Collect Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/admin-collect-cash-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.admin-collect-cash-report') }}"
                                title="{{ \App\CPU\translate('Admin Cash ') }} {{ \App\CPU\translate('Collect Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Admin Cash ') }} {{ \App\CPU\translate('Collect Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/collect-cash-in-hand-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('branch.report.collect-cash-in-hand-report') }}"
                                title="{{ \App\CPU\translate('Cash ') }} {{ \App\CPU\translate('Collect Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Cash ') }} {{ \App\CPU\translate('Collect Report') }}
                                </span>
                            </a>
                        </li>
                        
                        
                       
                        @endif
                        
                         @if(\App\CPU\Helpers::module_permission_check_branch('offers_and_deals_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/offers-and-deals-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.offers-and-deals-report') }}"
                                    title="{{ \App\CPU\translate('Offers &') }} {{ \App\CPU\translate('Deals Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Offers &') }} {{ \App\CPU\translate('Deals Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('abondoned_cart_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/abondoned-cart') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.abondoned-cart') }}"
                                    title="{{ \App\CPU\translate('abondoned_cart') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Abandoned Cart Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('media_sales_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/media-sales-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.media-sales-report') }}"
                                    title="{{ \App\CPU\translate('Media ') }} {{ \App\CPU\translate('Sales Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Media ') }} {{ \App\CPU\translate('Sales Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('profit_margin_report') && $country_code != 'IN')
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/profit-margin-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.profit-margin-report') }}"
                                    title="{{ \App\CPU\translate('Profit ') }} {{ \App\CPU\translate('Margin Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Profit ') }} {{ \App\CPU\translate('Margin Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('non_completed_orders_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/non-completed-orders-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.non-completed-orders-report') }}"
                                    title="{{ \App\CPU\translate('Non ') }} {{ \App\CPU\translate('Completed Orders Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Non ') }} {{ \App\CPU\translate('Completed Orders Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check_branch('replacement_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/replacement-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.replacement-report') }}"
                                    title="{{ \App\CPU\translate('replacement_report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('replacement_report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check_branch('variant_sale_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/variant-sale-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.variant-sale-report') }}"
                                    title="{{ \App\CPU\translate('Variant ') }} {{ \App\CPU\translate('Wise Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Variant ') }} {{ \App\CPU\translate('Wise Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check_branch('loyalty_points_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('branch/report/loyalty-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('branch.report.loyalty-report') }}"
                                    title="{{ \App\CPU\translate('loyalty ') }} {{ \App\CPU\translate('Points Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('loyalty ') }} {{ \App\CPU\translate('Points Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @endif
                        <!--Reports & Analytics section End-->

                        <!--User management-->
                        @if(\App\CPU\Helpers::module_permission_check_branch('user_section'))
                        <li class="nav-item {{(Request::is('branch/customer/list') ||Request::is('branch/sellers/subscriber-list')||Request::is('branch/sellers/seller-add') || Request::is('branch/sellers/seller-list') || Request::is('branch/delivery-man*'))?'scroll-here':''}}">
                            <small class="nav-subtitle" title="">{{\App\CPU\translate('user_management')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                         @if(\App\CPU\Helpers::module_permission_check_branch('customers'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/customer/wallet*') || Request::is('branch/customer/list') || Request::is('branch/customer/view*') || Request::is('branch/reviews*') || Request::is('branch/customer/loyalty/report'))?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('customers')}}">
                                <i class="tio-wallet nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('customers')}}</span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{(Request::is('branch/customer/wallet*') || Request::is('branch/customer/list') || Request::is('branch/customer/view*') || Request::is('branch/reviews*') || Request::is('branch/customer/loyalty/report'))?'block':'none'}}">
                                 @if(\App\CPU\Helpers::module_permission_check_branch('customer_list'))
                                <li class="nav-item {{Request::is('branch/customer/list') || Request::is('branch/customer/view*')?'active':''}}">
                                    <a class="nav-link " href="{{route('branch.customer.list')}}"
                                       title="{{\App\CPU\translate('Customer_List')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('Customer_List')}} </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('customer_reviews'))
                                <li class="nav-item {{Request::is('branch/reviews*')?'active':''}}">
                                    <a class="nav-link"
                                       href="{{route('branch.reviews.list')}}"
                                       title="{{\App\CPU\translate('Customer')}} {{\App\CPU\translate('Reviews')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Customer')}} {{\App\CPU\translate('Reviews')}}
                                </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('customer_wallet'))
                                <li class="nav-item {{Request::is('branch/customer/wallet/report')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('wallet')}}"
                                       href="{{route('branch.customer.wallet.report')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('wallet')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('customer_loyality'))
                                <li class="nav-item {{Request::is('branch/customer/loyalty/report')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('Loyalty_Points')}}"
                                       href="{{route('branch.customer.loyalty.report')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('Loyalty_Points')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/seller*')?'active':''}}" hidden>
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Sellers')}}">
                                <i class="tio-users-switch nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('Sellers')}}</span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{Request::is('branch/seller*')?'block':'none'}}">
                                <li class="nav-item {{Request::is('branch/sellers/seller-add')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('Add_New_Seller')}}"
                                       href="{{route('branch.sellers.seller-add')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('Add_New_Seller')}}
                                    </span>
                                    </a>
                                </li>
                                <li class="nav-item {{Request::is('branch/sellers/seller-list')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('Seller_List')}}"
                                       href="{{route('branch.sellers.seller-list')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('Seller_List')}}
                                    </span>
                                    </a>
                                </li>
                                <li class="nav-item {{Request::is('branch/sellers/withdraw_list')?'active':''}}">
                                    <a class="nav-link " href="{{route('branch.sellers.withdraw_list')}}"
                                       title="{{\App\CPU\translate('withdraws')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('withdraws')}}</span>
                                    </a>
                                </li>
                                <li class="nav-item {{(Request::is('branch/sellers/withdraw-method/list') || Request::is('branch/sellers/withdraw-method/*'))?'active':''}}">
                                    <a class="nav-link " href="{{route('branch.sellers.withdraw-method.list')}}"
                                       title="{{\App\CPU\translate('Withdrawal_Methods')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('Withdrawal_Methods')}}</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/customer/subscriber-list')?'active':''}}" hidden>
                            <a class="nav-link " href="{{route('branch.customer.subscriber-list')}}"
                               title="{{\App\CPU\translate('subscribers')}}">
                                <span class="tio-user nav-icon"></span>
                                <span class="text-truncate">{{\App\CPU\translate('subscribers')}} </span>
                            </a>
                        </li>
                        
                         @if(\App\CPU\Helpers::module_permission_check_branch('delivery_man'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/delivery-man*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('delivery-man')}}">
                                <i class="tio-user nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('delivery-man')}}
                            </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{Request::is('branch/delivery-man*')?'block':'none'}}">
                                 @if(\App\CPU\Helpers::module_permission_check_branch('add_delivery_man'))
                                <li class="nav-item {{Request::is('branch/delivery-man/add')?'active':''}}">
                                    <a class="nav-link " href="{{route('branch.delivery-man.add')}}"
                                       title="{{\App\CPU\translate('add_new')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('add_new')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check_branch('delivery_man_list'))
                                <li class="nav-item {{Request::is('branch/delivery-man/list') || Request::is('branch/delivery-man/earning-statement*') || Request::is('branch/delivery-man/order-history-log*') || Request::is('branch/delivery-man/order-wise-earning*')?'active':''}}">
                                    <a class="nav-link" href="{{route('branch.delivery-man.list')}}"
                                       title="{{\App\CPU\translate('List')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('List')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check_branch('delivery_man_chat'))
                                <li class="nav-item {{Request::is('branch/delivery-man/chat')?'active':''}}">
                                    <a class="nav-link" href="{{route('branch.delivery-man.chat')}}"
                                       title="{{\App\CPU\translate('Chat')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('chat')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check_branch('delivery_man_withdraws'))
                                <li class="nav-item {{Request::is('branch/delivery-man/withdraw-list') || Request::is('branch/delivery-man/withdraw-view*')?'active':''}}">
                                    <a class="nav-link " href="{{route('branch.delivery-man.withdraw-list')}}"
                                       title="{{\App\CPU\translate('withdraws')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('withdraws')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check_branch('delivery_man_emergency_contact'))
                                <li class="nav-item {{Request::is('branch/delivery-man/emergency-contact')?'active':''}}">
                                    <a class="nav-link " href="{{route('branch.delivery-man.emergency-contact.index')}}"
                                       title="{{\App\CPU\translate('emergency_contact')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('Emergency_Contact')}}</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('picker_man'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('branch/picker-man*') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                href="javascript:" title="{{ \App\CPU\translate('picker-man') }}">
                                <i class="tio-user nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('picker-man') }}
                                </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{ Request::is('branch/picker-man*') ? 'block' : 'none' }}">
                                 @if(\App\CPU\Helpers::module_permission_check_branch('add_picker_man'))
                                <li
                                    class="nav-item {{ Request::is('branch/picker-man/add') ? 'active' : '' }}">
                                    <a class="nav-link " href="{{ route('branch.picker-man.add') }}"
                                        title="{{ \App\CPU\translate('add_new') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="text-truncate">{{ \App\CPU\translate('add_new') }}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check_branch('picker_man_list'))
                                <li
                                    class="nav-item {{ Request::is('branch/picker-man/list') ? 'active' : '' }}">
                                    <a class="nav-link" href="{{ route('branch.picker-man.list') }}"
                                        title="{{ \App\CPU\translate('List') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{ \App\CPU\translate('List') }}</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif

                            
                        @endif
                        <!--User management end-->

                        <!--System Settings-->
                        @if(\App\CPU\Helpers::module_permission_check_branch('system_settings'))
                        <li class="nav-item {{(Request::is('branch/business-settings/social-media') || Request::is('branch/business-settings/web-config/app-settings') || Request::is('branch/business-settings/terms-condition') || Request::is('branch/business-settings/page*') || Request::is('branch/business-settings/privacy-policy') || Request::is('branch/business-settings/about-us') || Request::is('branch/helpTopic/list') || Request::is('branch/business-settings/fcm-index') || Request::is('branch/business-settings/mail')|| Request::is('branch/business-settings/web-config/db-index')||Request::is('branch/business-settings/web-config/environment-setup') || Request::is('branch/business-settings/web-config') || Request::is('branch/business-settings/cookie-settings')  || Request::is('branch/business-settings/all-pages-banner*') || Request::is('branch/business-settings/otp-setup') || Request::is('branch/system-settings/software-update') || Request::is('branch/business-settings/web-config/theme/setup') || Request::is('branch/business-settings/delivery-restriction')) ? 'scroll-here' : '' }}">
                            <small class="nav-subtitle"
                                   title="">{{\App\CPU\translate('System_Settings')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check_branch('business_setup'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/business-settings/web-config') || Request::is('branch/business-settings/web-config/app-settings') || Request::is('branch/product-settings/inhouse-shop') || Request::is('branch/business-settings/seller-settings') || Request::is('branch/customer/customer-settings') || Request::is('branch/refund-section/refund-index') || Request::is('branch/business-settings/shipping-method/setting') || Request::is('branch/business-settings/order-settings/index') || Request::is('branch/product-settings') || Request::is('branch/business-settings/web-config/delivery-restriction') || Request::is('branch/business-settings/cookie-settings') || Request::is('branch/business-settings/otp-setup') || Request::is('branch/business-settings/timeSlot') || Request::is('branch/business-settings/delivery-cancellation-reasons') || Request::is('branch/business-settings/all-pages-banner*') || Request::is('branch/business-settings/delivery-restriction'))?'active':''}}">
                            @if(auth('branch')->id()==1)
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.business-settings.web-config.index')}}"
                               title="{{\App\CPU\translate('Business_Setup')}}">
                                <i class="tio-globe nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Business_Setup')}}
                            </span>
                            </a>
                            @else
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('branch.business-settings.timeSlot.add-new')}}"
                               title="{{\App\CPU\translate('Business_Setup')}}">
                                <i class="tio-globe nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Business_Setup')}}
                            </span>
                            </a>
                            @endif
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{ Request::is('branch/branch*') ? 'active' : '' }}" hidden>
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:void(0)" 
                               title="{{ \App\CPU\translate('branch_setup') }}">
                                <i class="tio-shop nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('branch_setup') }}
                                </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{ Request::is('branch/branch*') ? 'block' : 'none' }};">
                                
                                <!-- Add New Branch -->
                                <li class="{{ Request::is('branch/branch/add-new') ? 'active' : '' }}">
                                    <a class="nav-link" 
                                       href="{{ route('branch.branch.add-new') }}" 
                                       title="{{ \App\CPU\translate('add_new') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('add_new') }}
                                        </span>
                                    </a>
                                </li>
                        
                                <!-- Branch List -->
                                <li class="{{ Request::is('branch/branch/list') ? 'active' : '' }}">
                                    <a class="nav-link" 
                                       href="{{ route('branch.branch.list') }}" 
                                       title="{{ \App\CPU\translate('list') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                            {{ \App\CPU\translate('list') }}
                                        </span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        @endif
                        
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('third_party'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/business-settings/mail') || Request::is('branch/business-settings/sms-module') || Request::is('branch/business-settings/captcha') || Request::is('branch/social-login/view') || Request::is('branch/social-media-chat/view') || Request::is('branch/business-settings/map-api') || Request::is('branch/business-settings/payment-method') || Request::is('branch/business-settings/fcm-index'))?'active':''}}" hidden>
                            <a class="nav-link " href="{{route('branch.business-settings.sms-module')}}"
                               title="{{\App\CPU\translate('3rd_party')}}">
                                <span class="tio-key nav-icon"></span>
                                <span class="text-truncate">{{\App\CPU\translate('3rd_party')}}</span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('pages_and_media_setup'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('branch/business-settings/terms-condition') || Request::is('branch/business-settings/page*') || Request::is('branch/business-settings/privacy-policy') || Request::is('branch/business-settings/about-us') || Request::is('branch/helpTopic/list') || Request::is('branch/business-settings/social-media') || Request::is('branch/file-manager*') || Request::is('branch/business-settings/features-section') ?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Pages_&_Media')}}">
                                <i class="tio-pages-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Pages_&_Media')}}
                            </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{Request::is('branch/business-settings/terms-condition') || Request::is('branch/business-settings/page*') || Request::is('branch/business-settings/privacy-policy') || Request::is('branch/business-settings/about-us') || Request::is('branch/helpTopic/list') || Request::is('branch/business-settings/social-media') || Request::is('branch/file-manager*') || Request::is('branch/business-settings/features-section')?'block':'none'}}">
                                @if(\App\CPU\Helpers::module_permission_check_branch('pages'))
                                <li class="nav-item {{(Request::is('branch/business-settings/terms-condition') || Request::is('branch/business-settings/page*') || Request::is('branch/business-settings/privacy-policy') || Request::is('branch/business-settings/about-us') || Request::is('branch/helpTopic/list')|| Request::is('branch/business-settings/features-section'))?'active':''}}" hidden>
                                    <a class="nav-link" href="{{route('branch.business-settings.terms-condition')}}"
                                       title="{{\App\CPU\translate('pages')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                      {{\App\CPU\translate('pages')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('social_media_links'))
                                <li class="navbar-vertical-aside-has-menu {{Request::is('branch/business-settings/social-media')?'active':''}}" hidden>
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.business-settings.social-media')}}"
                                       title="{{\App\CPU\translate('Social_Media_Links')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Social_Media_Links')}}
                                </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('gallery'))
                                <li class="navbar-vertical-aside-has-menu {{Request::is('branch/file-manager*')?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('branch.file-manager.index')}}"
                                       title="{{\App\CPU\translate('gallery')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('gallery')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check_branch('system_setup'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('branch/business-settings/web-config/environment-setup') || Request::is('branch/business-settings/web-config/mysitemap') || Request::is('branch/business-settings/analytics-index') || Request::is('branch/currency/view') || Request::is('branch/business-settings/web-config/db-index') || Request::is('branch/business-settings/language*') || Request::is('branch/business-settings/web-config/theme/setup')  || Request::is('branch/system-settings/software-update'))?'active':''}}" hidden>
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               title="{{\App\CPU\translate('System_Setup')}}"
                               href="{{route('branch.currency.view')}}">
                                <i class="tio-labels nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('System_Setup')}}
                            </span>
                            </a>
                        </li>
                        @endif
                        @endif
                        <!--System Settings end-->

                        <li class="nav-item pt-5">
                        </li>
                    </ul>
                </div>
                <!-- End Content -->
            </div>
        </div>
    </aside>
</div>

@push('script_2')
    <script>
        $(window).on('load' , function() {
            if($(".navbar-vertical-content li.active").length) {
                $('.navbar-vertical-content').animate({
                    scrollTop: $(".navbar-vertical-content li.active").offset().top - 150
                }, 10);
            }
        });

        //Sidebar Menu Search
        var $rows = $('.navbar-vertical-content .navbar-nav > li');
        $('#search-bar-input').keyup(function() {
            var val = $.trim($(this).val()).replace(/ +/g, ' ').toLowerCase();

            $rows.show().filter(function() {
                var text = $(this).text().replace(/\s+/g, ' ').toLowerCase();
                return !~text.indexOf(val);
            }).hide();
        });

    </script>
@endpush


