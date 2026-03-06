<div id="sidebarMain" class="d-none">
    <aside
        style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
        class="bg-white js-navbar-vertical-aside navbar navbar-vertical-aside navbar-vertical navbar-vertical-fixed navbar-expand-xl navbar-bordered  ">
        @php($branch_id = session()->get('admin_branch_id') ?? 1)
        @php($country_code = App\CPU\Helpers::get_business_settings('country_code'))
        <div class="navbar-vertical-container">
            <div class="navbar-vertical-footer-offset pb-0">
                <div class="navbar-brand-wrapper justify-content-between side-logo">
                    <!-- Logo -->
                    @php($e_commerce_logo=\App\Model\BusinessSetting::where(['type'=>'company_web_logo'])->first()->value)
                    <a class="navbar-brand" href="{{route('admin.dashboard.index')}}" aria-label="Front">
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
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/dashboard')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               title="{{\App\CPU\translate('Dashboard')}}"
                               href="{{route('admin.dashboard.index')}}">
                                <i class="tio-home-vs-1-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Dashboard')}}
                                </span>
                            </a>
                        </li>
                        @if($country_code == 'AE')
                         <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/kpi-index') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.kpi-index') }}"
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
                        @if (\App\CPU\Helpers::module_permission_check('pos_management'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/pos*')?'active':''}}" hidden>
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                   title="{{\App\CPU\translate('POS')}}" href="{{route('admin.pos.index')}}">
                                    <i class="tio-shopping nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('POS')}}</span>
                                </a>
                            </li>
                        @endif
                        <!-- End POS -->

                        <!-- Order Management -->
                        @if(\App\CPU\Helpers::module_permission_check('order_management'))
                            @php($admin = auth('admin')->user())
                            @php($adminVillageId = $admin->village_id ?? null)
                            @php($prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0)
                            <li class="nav-item {{Request::is('admin/orders*')?'scroll-here':''}}">
                                <small class="nav-subtitle" title="">{{\App\CPU\translate('order_management')}}</small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                            <!-- Order -->
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/orders*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:void(0)" title="{{\App\CPU\translate('orders')}}">
                                    <i class="tio-shopping-cart-outlined nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('orders')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('admin/order*')?'block':'none'}}">
                                    @if(\App\CPU\Helpers::module_permission_check('pending') && 
                                        \App\CPU\Helpers::module_permission_check('confirmed') && 
                                        \App\CPU\Helpers::module_permission_check('processing') && 
                                        \App\CPU\Helpers::module_permission_check('picking') && 
                                        \App\CPU\Helpers::module_permission_check('hold') && 
                                        \App\CPU\Helpers::module_permission_check('picking_completed') && 
                                        \App\CPU\Helpers::module_permission_check('out_for_delivery') && 
                                        \App\CPU\Helpers::module_permission_check('delivered') && 
                                        \App\CPU\Helpers::module_permission_check('returned') && 
                                        \App\CPU\Helpers::module_permission_check('failed_to_delivery') && 
                                        \App\CPU\Helpers::module_permission_check('cancelled'))
                                    <li class="nav-item {{Request::is('admin/orders/list/all')?'active':''}}">
                                        <a class="nav-link" href="{{route('admin.orders.list',['all'])}}"
                                           title="{{\App\CPU\translate('All')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('All')}}
                                                <span class="badge badge-soft-info badge-pill ml-1">
                                                    {{\App\Model\Order::when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                                            return $query->where('branch_id', $branch_id);
                                                                            })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                                                $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                                                    $q->where('village_id', $adminVillageId);
                                                                                });
                                                                        })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('pending'))
                                    <li class="nav-item {{Request::is('admin/orders/list/pending')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['pending'])}}"
                                           title="{{\App\CPU\translate('pending')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('pending')}}
                                            <span class="badge badge-soft-info badge-pill ml-1">
                                                {{\App\Model\Order::where(['order_status'=>'pending'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                                                $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                                                    $q->where('village_id', $adminVillageId);
                                                                                });
                                                                        })->count()}}
                                            </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0 == 1 && \App\CPU\Helpers::module_permission_check('approved'))
                                    <li class="nav-item {{Request::is('admin/orders/list/approved')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['approved'])}}"
                                           title="{{\App\CPU\translate('approved')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('approved')}}
                                            <span class="badge badge-soft-info badge-pill ml-1">
                                                {{\App\Model\Order::where(['order_status'=>'approved'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                            </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0 == 1 && \App\CPU\Helpers::module_permission_check('rejected'))
                                    <li class="nav-item {{Request::is('admin/orders/list/rejected')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['rejected'])}}"
                                           title="{{\App\CPU\translate('rejected')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('rejected')}}
                                            <span class="badge badge-soft-info badge-pill ml-1">
                                                {{\App\Model\Order::where(['order_status'=>'rejected'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                            </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if((\App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0 == 1) && (\App\CPU\Helpers::module_permission_check('partially_approved')))
                                    <li class="nav-item {{Request::is('admin/orders/list/partially_approved')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['partially_approved'])}}"
                                           title="{{\App\CPU\translate('partially_approved')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('partially_approved')}}
                                            <span class="badge badge-soft-info badge-pill ml-1">
                                                {{\App\Model\Order::where(['order_status'=>'partially_approved'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                            </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('confirmed'))
                                    <li class="nav-item {{Request::is('admin/orders/list/confirmed')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['confirmed'])}}"
                                           title="{{\App\CPU\translate('confirmed')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('confirmed')}}
                                                <span class="badge badge-soft-success badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'confirmed'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('processing'))
                                    <li class="nav-item {{Request::is('admin/orders/list/processing')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['processing'])}}"
                                           title="{{\App\CPU\translate('Packaging')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('Packaging')}}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'processing'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('picking'))
                                    <li
                                        class="nav-item {{ Request::is('admin/orders/list/picking') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.orders.list', ['picking']) }}"
                                            title="{{ \App\CPU\translate('picking') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('picking') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                   {{ \App\Model\Order::where(['order_status' => 'picking'])
                                                   ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('hold'))
                                    <li
                                        class="nav-item {{ Request::is('admin/orders/list/hold') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.orders.list', ['hold']) }}"
                                            title="{{ \App\CPU\translate('hold') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('hold') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                     {{\App\Model\Order::where(['order_status'=>'hold'])
                                                     ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                    
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('picking_completed'))
                                    <li
                                        class="nav-item {{ Request::is('admin/orders/list/partially_picked') ? 'active' : '' }}">
                                        <a class="nav-link "
                                            href="{{ route('admin.orders.list', ['partially_picked']) }}"
                                            title="{{ \App\CPU\translate('partially_picked') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('partially_picked') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                   {{ \App\Model\Order::where(['order_status' => 'partially_picked'])
                                                   ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    <li
                                        class="nav-item {{ Request::is('admin/orders/list/pickingcompleted') ? 'active' : '' }}">
                                        <a class="nav-link "
                                            href="{{ route('admin.orders.list', ['pickingcompleted']) }}"
                                            title="{{ \App\CPU\translate('picking_completed') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('picking_completed') }}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                   {{ \App\Model\Order::where(['order_status' => 'pickingcompleted'])
                                                   ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('out_for_delivery'))
                                    <li class="nav-item {{Request::is('admin/orders/list/out_for_delivery')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['out_for_delivery'])}}"
                                           title="{{\App\CPU\translate('out_for_delivery')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('out_for_delivery')}}
                                                <span class="badge badge-soft-warning badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'out_for_delivery'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                        </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('delivered'))
                                    <li class="nav-item {{Request::is('admin/orders/list/delivered')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['delivered'])}}"
                                           title="{{\App\CPU\translate('delivered')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                            {{\App\CPU\translate('delivered')}}
                                                <span class="badge badge-soft-success badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'delivered'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('returned'))
                                    <li class="nav-item {{Request::is('admin/orders/list/returned')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['returned'])}}"
                                           title="{{\App\CPU\translate('returned')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('returned')}}
                                                    <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\Order::where('order_status','returned')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('failed_to_delivery'))
                                    <li class="nav-item {{Request::is('admin/orders/list/failed')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['failed'])}}"
                                           title="{{\App\CPU\translate('failed')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('Failed_to_Deliver')}}
                                                <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'failed'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if(\App\CPU\Helpers::module_permission_check('cancelled'))
                                    <li class="nav-item {{Request::is('admin/orders/list/canceled')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.orders.list',['canceled'])}}"
                                           title="{{\App\CPU\translate('canceled')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{\App\CPU\translate('canceled')}}
                                                    <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\Order::where(['order_status'=>'canceled'])
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->when($prompt_membership_flag == 1 && $adminVillageId, function ($q) use ($adminVillageId) {
                                                        $q->whereHas('customer', function ($q) use ($adminVillageId) {
                                                            $q->where('village_id', $adminVillageId);
                                                        });
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @if (\App\CPU\Helpers::module_permission_check('refund_requests'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/refund-section/refund/*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('Refund_Requests')}}">
                                    <i class="tio-receipt-outlined nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('Refund_Requests')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('admin/refund-section/refund*')?'block':'none'}}">
                                    @if (\App\CPU\Helpers::module_permission_check('refund_pending'))
                                    <li class="nav-item {{Request::is('admin/refund-section/refund/list/pending')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('admin.refund-section.refund.list',['pending'])}}"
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
                                    
                                    @if (\App\CPU\Helpers::module_permission_check('refund_approved'))
                                    <li class="nav-item {{Request::is('admin/refund-section/refund/list/approved')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('admin.refund-section.refund.list',['approved'])}}"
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
                                    
                                    @if (\App\CPU\Helpers::module_permission_check('refund_pickup'))
                                    <li class="nav-item {{Request::is('admin/refund-section/refund/list/pick_up')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('admin.refund-section.refund.list',['pick_up'])}}"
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
                                    
                                    @if (\App\CPU\Helpers::module_permission_check('refund_refunded'))
                                    <li class="nav-item {{Request::is('admin/refund-section/refund/list/refunded')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('admin.refund-section.refund.list',['refunded'])}}"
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
                                    
                                    @if (\App\CPU\Helpers::module_permission_check('refund_rejected'))
                                    <li class="nav-item {{Request::is('admin/refund-section/refund/list/rejected')?'active':''}}">
                                        <a class="nav-link"
                                           href="{{route('admin.refund-section.refund.list',['rejected'])}}"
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
                            @if(\App\CPU\Helpers::get_business_settings('is_distribution_app')==0 && \App\CPU\Helpers::module_permission_check('replacement_requests'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/replacement-section/replacement/*') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                    href="javascript:" title="{{ \App\CPU\translate('Replacement/Exchange_Requests') }}">
                                    <i class="tio-receipt-outlined nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Replacement/Exchange_Requests') }}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{ Request::is('admin/replacement-section/replacement*') ? 'block' : 'none' }}">
                                    @if (\App\CPU\Helpers::module_permission_check('replacement_pending'))
                                    <li
                                        class="nav-item {{ Request::is('admin/replacement-section/replacement/list/pending') ? 'active' : '' }}">
                                        <a class="nav-link"
                                            href="{{ route('admin.replacement-section.replacement.list', ['pending']) }}"
                                            title="{{ \App\CPU\translate('pending') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('pending') }}
                                                <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\ReplaceableRequest::where('status','pending')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if (\App\CPU\Helpers::module_permission_check('replacement_approved'))
                                    <li
                                        class="nav-item {{ Request::is('admin/replacement-section/replacement/list/approved') ? 'active' : '' }}">
                                        <a class="nav-link"
                                            href="{{ route('admin.replacement-section.replacement.list', ['approved']) }}"
                                            title="{{ \App\CPU\translate('approved') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('approved') }}
                                                <span class="badge badge-soft-info badge-pill ml-1">
                                                    {{\App\Model\ReplaceableRequest::where('status','approved')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if (\App\CPU\Helpers::module_permission_check('replacement_picking'))
                                    <li
                                        class="nav-item {{ Request::is('admin/replacement-section/replacement/list/picking') ? 'active' : '' }}">
                                        <a class="nav-link"
                                            href="{{ route('admin.replacement-section.replacement.list', ['picking']) }}"
                                            title="{{ \App\CPU\translate('picking') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('picking') }}
                                                <span class="badge badge-soft-info badge-pill ml-1">
                                                    {{\App\Model\ReplaceableRequest::where('status','picking')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if (\App\CPU\Helpers::module_permission_check('replacement_replaced'))
                                    <li
                                        class="nav-item {{ Request::is('admin/replacement-section/replacement/list/replaced') ? 'active' : '' }}">
                                        <a class="nav-link"
                                            href="{{ route('admin.replacement-section.replacement.list', ['replaced']) }}"
                                            title="{{ \App\CPU\translate('replaced') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('replaced') }}
                                                <span class="badge badge-soft-success badge-pill ml-1">
                                                    {{\App\Model\ReplaceableRequest::where('status','replaced')
                                                    ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                        return $query->where('branch_id', $branch_id);
                                                    })->count()}}
                                                </span>
                                            </span>
                                        </a>
                                    </li>
                                    @endif
                                    @if (\App\CPU\Helpers::module_permission_check('replacement_rejected'))
                                    <li
                                        class="nav-item {{ Request::is('admin/replacement-section/replacement/list/rejected') ? 'active' : '' }}">
                                        <a class="nav-link"
                                            href="{{ route('admin.replacement-section.replacement.list', ['rejected']) }}"
                                            title="{{ \App\CPU\translate('rejected') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">
                                                {{ \App\CPU\translate('rejected') }}
                                                <span class="badge badge-soft-danger badge-pill ml-1">
                                                    {{\App\Model\ReplaceableRequest::where('status','rejected')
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
                            @if($prompt_membership_flag == 1)
                                <li class="nav-item {{Request::is('admin/orders/qr-scan')?'active':''}}">
                                    <a class="nav-link" href="{{route('admin.orders.qr.scan')}}" title="{{\App\CPU\translate('QR Scan')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('QR Scan')}}</span>
                                    </a>
                                </li>
                            @endif
                        @endif
                        <!--Order Management Ends-->

                        <!--Product Management -->
                        @if(\App\CPU\Helpers::module_permission_check('product_management'))
                            <li class="nav-item {{(Request::is('admin/brand*') || Request::is('admin/category*') || (Request::is('admin/unit*'))|| Request::is('admin/sub*') || Request::is('admin/attribute*') || Request::is('admin/product*'))?'scroll-here':''}}">
                                <small class="nav-subtitle"
                                       title="">{{\App\CPU\translate('product_management')}}</small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                            <!-- Pages -->
                            @if(\App\CPU\Helpers::module_permission_check('category_setup'))
                            <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/category*') ||Request::is('admin/sub*')) ?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('Category_Setup')}}">
                                    <i class="tio-filter-list nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('Category_Setup')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{(Request::is('admin/category*') ||Request::is('admin/sub*'))?'block':''}}">
                                    @if(\App\CPU\Helpers::module_permission_check('categories'))
                                    <li class="nav-item {{Request::is('admin/category/view')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.category.view')}}"
                                           title="{{\App\CPU\translate('Categories')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('Categories')}}</span>
                                        </a>
                                    </li>
                                    
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('sub_categories'))
                                    <li class="nav-item {{Request::is('admin/sub-category/view')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.sub-category.view')}}"
                                           title="{{\App\CPU\translate('Sub_Categories')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('Sub_Categories')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('sub_sub_categories'))
                                    <li class="nav-item {{Request::is('admin/sub-sub-category/view')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.sub-sub-category.view')}}"
                                           title="{{\App\CPU\translate('Sub_Sub_Categories')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('Sub_Sub_Categories')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                     @if(\App\CPU\Helpers::module_permission_check('categories'))
                                     <li
                                        class="nav-item {{ Request::is('admin/category/category-import') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.category.category-import') }}"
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
                            
                            @if(\App\CPU\Helpers::module_permission_check('brands'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/brand*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('brands')}}">
                                    <i class="tio-star nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('brands')}}</span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('admin/brand*')?'block':'none'}}">
                                    @if(\App\CPU\Helpers::module_permission_check('add_brand'))
                                    <li class="nav-item {{Request::is('admin/brand/add-new')?'active':''}}"
                                        title="{{\App\CPU\translate('add_new')}}">
                                        <a class="nav-link " href="{{route('admin.brand.add-new')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('add_new')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('brand_list'))
                                    <li class="nav-item {{Request::is('admin/brand/list')?'active':''}}"
                                        title="{{\App\CPU\translate('List')}}">
                                        <a class="nav-link " href="{{route('admin.brand.list')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('List')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check('units'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/unit*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('units')}}">
                                    <i class="tio-star nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('units')}}</span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('admin/unit*')?'block':'none'}}">
                                    @if(\App\CPU\Helpers::module_permission_check('add_unit'))
                                    <li class="nav-item {{Request::is('admin/unit/add-new')?'active':''}}"
                                        title="{{\App\CPU\translate('add_new')}}">
                                        <a class="nav-link " href="{{route('admin.unit.add-new')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('add_new')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('unit_list'))
                                    <li class="nav-item {{Request::is('admin/unit/list')?'active':''}}"
                                        title="{{\App\CPU\translate('List')}}">
                                        <a class="nav-link " href="{{route('admin.unit.list')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('List')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check('attributes'))
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/attribute*')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                   href="{{route('admin.attribute.view')}}"
                                   title="{{\App\CPU\translate('Product_Attributes')}}">
                                    <i class="tio-category-outlined nav-icon"></i>
                                    <span
                                        class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('Product_Attributes')}}</span>
                                </a>
                            </li>
                            @endif
                            
                            @if(\App\CPU\Helpers::module_permission_check('inhouse_products'))
                            <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/product/list/in_house') || Request::is('admin/product/bulk-import') || (Request::is('admin/product/add-new')) || (Request::is('admin/product/view/*')) || (Request::is('admin/product/barcode/*')))?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate('InHouse Products')}}">
                                    <i class="tio-shop nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        <span class="text-truncate">{{\App\CPU\translate('InHouse Products')}}</span>
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{(Request::is('admin/product/list/in_house') || (Request::is('admin/product/stock-limit-list/in_house')) || (Request::is('admin/product/bulk-import')) || (Request::is('admin/product/add-new')) || (Request::is('admin/product/view/*')) || (Request::is('admin/product/barcode/*')))?'block':''}}">
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('products'))
                                    <li class="nav-item {{(Request::is('admin/product/list/in_house') || (Request::is('admin/product/add-new')) || (Request::is('admin/product/view/*')) ||
                                    (Request::is('admin/product/attributes-price-change')) || (Request::is('admin/product/sale-price-change-upload')) || (Request::is('admin/product/barcode/*'))) ?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.product.list',['in_house', ''])}}"
                                           title="{{\App\CPU\translate('Products')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('Products')}}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('bulk_import'))
                                    <li class="nav-item {{Request::is('admin/product/bulk-import')?'active':''}}">
                                        <a class="nav-link " href="{{route('admin.product.bulk-import')}}"
                                           title="{{\App\CPU\translate('bulk_import')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate('bulk_import')}}</span>
                                        </a>
                                    </li>
                                    <li
                                        class="nav-item {{ Request::is('admin/product/bulk-image-upload') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.product.bulk-image-upload') }}"
                                            title="{{ \App\CPU\translate('bulk_image_upload') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('bulk_image_upload') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('sale_price_change'))
                                    <li
                                        class="nav-item {{ Request::is('admin/product/sale-price-change-upload') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.product.sale-price-change-upload') }}"
                                            title="{{ \App\CPU\translate('Sale Price Change (Excel Upload)') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('Sale Price Change (Excel Upload)') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('name_description_change'))
                                    <li
                                        class="nav-item {{ Request::is('admin/product/name-description-change-upload') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.product.name-description-change-upload') }}"
                                            title="{{ \App\CPU\translate('Name/Description Change (Excel Upload)') }}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{ \App\CPU\translate('Name/Description Change XL Upload)') }}</span>
                                        </a>
                                    </li>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::module_permission_check('attribute_price_change'))
                                    <li
                                        class="nav-item {{ Request::is('admin/product/attributes-price-change') ? 'active' : '' }}">
                                        <a class="nav-link " href="{{ route('admin.product.attributes-price-change') }}"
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
                            
                            
                            <li class="navbar-vertical-aside-has-menu {{Request::is('admin/product/list/seller*')||Request::is('admin/product/updated-product-list')?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:"
                                   title="{{\App\CPU\translate('Seller')}} {{\App\CPU\translate('Products')}}">
                                    <i class="tio-airdrop nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate('Seller')}} {{\App\CPU\translate('Products')}}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('admin/product/list/seller*')||Request::is('admin/product/updated-product-list')?'block':''}}">

                                    @if (\App\CPU\Helpers::get_business_settings('product_wise_shipping_cost_approval')==1)
                                        <li class="nav-item {{Request::is('admin/product/updated-product-list')?'active':''}}">
                                            <a class="nav-link" title="{{\App\CPU\translate('updated_products')}}"
                                               href="{{route('admin.product.updated-product-list')}}">
                                                <span class="tio-circle nav-indicator-icon"></span>
                                                <span
                                                    class="text-truncate">{{\App\CPU\translate('updated_products')}} </span>
                                            </a>
                                        </li>
                                    @endif
                                    <li class="nav-item {{str_contains(url()->current().'?status='.request()->get('status'),'/admin/product/list/seller?status=0')==1?'active':''}}">
                                        <a class="nav-link"
                                           title="{{\App\CPU\translate('New')}} {{\App\CPU\translate('Products')}}"
                                           href="{{route('admin.product.list',['seller', 'status'=>'0'])}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('New')}} {{\App\CPU\translate('Products')}} </span>
                                        </a>
                                    </li>
                                    <li class="nav-item {{str_contains(url()->current().'?status='.request()->get('status'),'/admin/product/list/seller?status=1')==1?'active':''}}">
                                        <a class="nav-link"
                                           title="{{\App\CPU\translate('Approved')}} {{\App\CPU\translate('Products')}}"
                                           href="{{route('admin.product.list',['seller', 'status'=>'1'])}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('Approved')}} {{\App\CPU\translate('Products')}}</span>
                                        </a>
                                    </li>
                                    <li class="nav-item {{str_contains(url()->current().'?status='.request()->get('status'),'/admin/product/list/seller?status=2')==1?'active':''}}">
                                        <a class="nav-link"
                                           title="{{\App\CPU\translate('Denied')}} {{\App\CPU\translate('Products')}}"
                                           href="{{route('admin.product.list',['seller', 'status'=>'2'])}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span
                                                class="text-truncate">{{\App\CPU\translate('Denied')}} {{\App\CPU\translate('Products')}}</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                        <!--Product Management Ends-->
                        <!--Excel Upload Management-->                                            
 
                        @if(\App\CPU\Helpers::module_permission_check('excel_upload_management'))

                            <li class="nav-item {{ Request::is('admin/area_creation_excel_upload*') ? 'scroll-here' : '' }}">
                                <small class="nav-subtitle">
                                    {{ \App\CPU\translate('Excel_Upload_Management') }}
                                </small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                        
                            <?php
                                $isDist = \App\CPU\Helpers::get_business_settings('is_distribution_app');
                            ?>
                        
                            @if(
                                \App\CPU\Helpers::module_permission_check('area_creation_excel_upload') &&
                                $country_code === 'IN'
                            )
                                <li class="navbar-vertical-aside-has-menu
                                    {{ Request::is('admin/excel_upload_management/area_creation_excel_upload*') ? 'active' : '' }}">
                                    
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{ route('admin.excel_upload_management.area_creation_excel_upload') }}"
                                       title="{{ $isDist ? 'Area Creation Excel Upload' : 'Route Creation Excel Upload' }}">
                        
                                        <i class="tio-upload-on-cloud nav-icon"></i>
                        
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ $isDist ? 'Area Creation Excel Upload' : 'Route Creation Excel Upload' }}
                                        </span>
                                    </a>
                                </li>
                            @endif
                        
                            @if(
                                \App\CPU\Helpers::module_permission_check('customer_wise_price_change')
                            )
                                <li class="navbar-vertical-aside-has-menu
                                    {{ Request::is('admin/customer/customer-wise-price-change-excel/index') ? 'active' : '' }}">
                                    
                                    <a class="nav-link"
                                       href="{{ route('admin.customer.customer-wise-price-change-excel.index') }}"
                                       title="{{ \App\CPU\translate('customer_Wise_Price_Change') }}">
                        
                                        <i class="tio-upload-on-cloud nav-icon"></i>
                        
                                        <span class="text-truncate">
                                            {{ \App\CPU\translate('customer_Wise_Price_Change') }}
                                        </span>
                                    </a>
                                </li>
                            @endif
                        
                        @endif

 
                        <!--Excel Upload Management end-->
                        
                        
                        <!--Excel Upload Management-->                                            
 
                        
 
                            
 
                        
 
                        <!--Excel Upload Management end-->

                        @if(\App\CPU\Helpers::module_permission_check('promotion_management'))
                        <!--promotion management start-->
                        <li class="nav-item {{(Request::is('admin/banner*') || (Request::is('admin/coupon*')) || (Request::is('admin/notification*')) || (Request::is('admin/deal*')))?'scroll-here':''}}">
                            <small class="nav-subtitle" title="">{{\App\CPU\translate('promotion_management')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check('banners'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/banner*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.banner.list')}}" title="{{\App\CPU\translate('banners')}}">
                                <i class="tio-photo-square-outlined nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('banners')}}</span>
                            </a>
                        </li>
                        @endif
                        
                         @if((\App\CPU\Helpers::module_permission_check('refer & Earn')) && (\App\CPU\Helpers::get_business_settings('country_code')=='IN'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/refer&earn*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.refer-earn.index')}}" title="{{\App\CPU\translate('refer & Earn')}}">
                                <i class="tio-photo-square-outlined nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('refer & Earn')}}</span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('offers_and_deals'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/coupon*') || Request::is('admin/deal*'))?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Offers_&_Deals')}}">
                                <i class="tio-users-switch nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('Offers_&_Deals')}}</span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{(Request::is('admin/coupon*') || Request::is('admin/deal*'))?'block':'none'}}">
                                @if(\App\CPU\Helpers::module_permission_check('coupon'))
                                <li class="navbar-vertical-aside-has-menu {{Request::is('admin/coupon*')?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.coupon.add-new')}}"
                                       title="{{\App\CPU\translate('coupon')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('coupon')}}</span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check('flash_deals'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/deal/flash') || (Request::is('admin/deal/update*')))?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.deal.flash')}}"
                                       title="{{\App\CPU\translate('Flash_Deals')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('deal_of_the_day')}}</span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check('deal_of_the_day'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/deal/day') || (Request::is('admin/deal/day-update*')))?'active':''}}" hidden>
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.deal.day')}}"
                                       title="{{\App\CPU\translate('deal_of_the_day')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{\App\CPU\translate('deal_of_the_day')}}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check('featured_deal'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/deal/feature') || Request::is('admin/deal/edit*'))?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.deal.feature')}}"
                                       title="{{\App\CPU\translate('Featured_Deal')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{\App\CPU\translate('Featured_Deal')}}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check('happy_hours'))
                                <li
                                    class="navbar-vertical-aside-has-menu {{ Request::is('admin/deal/happyhour') ? 'active' : '' }}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                        href="{{ route('admin.deal.happyhour') }}"
                                        title="{{ \App\CPU\translate('Happy_Hours_Delas') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('Happy_Hours_Deals') }}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check('order_value_promo'))
                                <li
                                    class="navbar-vertical-aside-has-menu {{ Request::is('admin/deal/order_value_promo') ? 'active' : '' }}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                        href="{{ route('admin.deal.order_value_promo') }}"
                                        title="{{ \App\CPU\translate('order_value_promo') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('order_value_promo') }}
                                        </span>
                                    </a>
                                </li>
                                @endif
                                @if($country_code == 'AE' && \App\CPU\Helpers::module_permission_check('coupon'))
                                 <li
                                    class="navbar-vertical-aside-has-menu {{ Request::is('admin/deal/anniversary_discount') ? 'active' : '' }}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                        href="{{ route('admin.deal.anniversary_discount') }}"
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
                        
                        @if(\App\CPU\Helpers::module_permission_check('push_notification'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/notification*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.notification.add-new')}}"
                               title="{{\App\CPU\translate('Push_Notification')}}">
                                <i class="tio-notifications-on-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Push_Notification')}}
                                </span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('announcements'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/business-settings/announcement')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.business-settings.announcement')}}"
                               title="{{\App\CPU\translate('announcement')}}">
                                <i class="tio-mic-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('announcement')}}
                                </span>
                            </a>
                        </li>
                        @endif
                        <li class="nav-item {{ (Request::is('admin/seo*')) ? 'scroll-here' : '' }}" hidden>
                            <small class="nav-subtitle">{{ \App\CPU\translate('SEO_management') }}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{ (Request::is('admin/seo/create*')) ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link"
                            href="{{ route('admin.seo.create') }}"
                            title="">

                                <i class="tio-save nav-icon"></i>

                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('SEO')}}
                                </span>
                            </a>
                        </li>
                        <!--promotion management end-->
                        @endif
                        
                        <!-- payment Transactions Management -->
                        @if (\App\CPU\Helpers::module_permission_check('payment_transaction_management') && $country_code == 'AE')
                        <li class="nav-item {{ Request::is('admin/payment-transaction*') ? 'scroll-here' : '' }}">
                                <small class="nav-subtitle"
                                    title="">{{ \App\CPU\translate('payment_transactions_management') }}</small>
                                <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                            </li>
                            <!-- Order -->
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/payment-transaction*') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                    href="javascript:void(0)" title="{{ \App\CPU\translate('payment-transaction') }}">
                                    <i class="tio-money-vs nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('payment-Transaction') }}
                                    </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{ Request::is('admin/payment-transaction*') ? 'block' : 'none' }}">
                                    <li class="nav-item {{ Request::is('admin/payment-transaction/adcb-index') ? 'active' : '' }}">
                                        <a class="nav-link" href="{{ route('admin.payment-transaction.adcb-index') }}"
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
                        @if(\App\CPU\Helpers::module_permission_check('support_section'))
                        <li class="nav-item {{(Request::is('admin/support-ticket*') || Request::is('admin/contact*'))?'scroll-here':''}}">
                            <small class="nav-subtitle"
                                   title="">{{\App\CPU\translate('help_&_support_section')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check('messages'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/contact*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.contact.list')}}" title="{{\App\CPU\translate('messages')}}">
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
                        
                        @if(\App\CPU\Helpers::module_permission_check('support_ticket'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/support-ticket*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.support-ticket.view')}}"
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
                        @if(\App\CPU\Helpers::module_permission_check('report'))
                        <li class="nav-item {{(Request::is('admin/report/earning') || Request::is('admin/report/inhoue-product-sale') || Request::is('admin/report/seller-report') || Request::is('admin/report/earning') || Request::is('admin/transaction/list') || Request::is('admin/refund-section/refund-list') || Request::is('admin/stock/product-in-wishlist') || Request::is('admin/reviews*') || Request::is('admin/stock/product-stock')) ? 'scroll-here':''}}">
                            <small class="nav-subtitle" title="">
                                {{\App\CPU\translate('Reports')}} & {{\App\CPU\translate('Analysis')}}
                            </small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check('sales_and_transaction_report'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/report/admin-earning') || Request::is('admin/report/seller-earning') || Request::is('admin/report/inhoue-product-sale') || Request::is('admin/report/seller-report') || Request::is('admin/report/earning') || Request::is('admin/transaction/order-transaction-list') || Request::is('admin/transaction/expense-transaction-list') || Request::is('admin/transaction/refund-transaction-list')) ?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Sales_&_Transaction_Report')}}">
                                <i class="tio-chart-bar-4 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Sales_&_Transaction_Report')}}
                            </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{(Request::is('admin/report/admin-earning') || Request::is('admin/report/seller-earning') || Request::is('admin/report/inhoue-product-sale') || Request::is('admin/report/seller-report') || Request::is('admin/report/earning') || Request::is('admin/transaction/order-transaction-list') || Request::is('admin/transaction/expense-transaction-list') || Request::is('admin/transaction/refund-transaction-list')) ?'block':'none'}}">
                                @if(\App\CPU\Helpers::module_permission_check('earning_report'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/report/admin-earning') || Request::is('admin/report/seller-earning'))?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.report.admin-earning')}}"
                                       title="{{\App\CPU\translate('Earning')}} {{\App\CPU\translate('reports')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                       {{\App\CPU\translate('Earning')}} {{\App\CPU\translate('reports')}}
                                    </span>
                                    </a>
                                </li>
                                 @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check('inhouse_sales_report'))
                                <li class="nav-item {{Request::is('admin/report/inhoue-product-sale')?'active':''}}" hidden>
                                    <a class="nav-link" href="{{route('admin.report.inhoue-product-sale')}}"
                                       title="{{\App\CPU\translate('inhouse')}} {{\App\CPU\translate('sales')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('inhouse')}} {{\App\CPU\translate('sales')}}
                                    </span>
                                    </a>
                                </li>
                                 @endif
                                
                                
                                <li class="nav-item {{Request::is('admin/report/seller-report')?'active':''}}" hidden>
                                    <a class="nav-link" href="{{route('admin.report.seller-report')}}"
                                       title="{{\App\CPU\translate('seller')}} {{\App\CPU\translate('sales')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate text-capitalize">
                                        {{\App\CPU\translate('seller')}} {{\App\CPU\translate('report')}}
                                    </span>
                                    </a>
                                </li>
                                 
                                
                                @if(\App\CPU\Helpers::module_permission_check('transaction_report'))
                                <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/transaction/order-transaction-list') || Request::is('admin/transaction/expense-transaction-list') || Request::is('admin/transaction/refund-transaction-list'))?'active':''}}" hidden>
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.transaction.order-transaction-list')}}"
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
                        @if(\App\CPU\Helpers::module_permission_check('product_report'))
                        <li class="navbar-vertical-aside-has-menu {{ (Request::is('admin/report/all-product') ||Request::is('admin/stock/product-in-wishlist') || Request::is('admin/stock/product-stock')) ?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.report.all-product')}}" title="{{\App\CPU\translate('Product_Report')}}">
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
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/el-grocery-report') ? 'active' : '' }}" hidden>
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.el-grocery-report') }}"
                                title=" {{ \App\CPU\translate('EL ') }} {{ \App\CPU\translate('Grocery Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    eL Grocery Report
                                </span>
                            </a>
                        </li>
                        
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/insta-mart-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.insta-mart-report') }}"
                                title=" {{ \App\CPU\translate('InstaShop ') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    InstaShop & eL Grocery Report
                                </span>
                            </a>
                        </li>
                        @endif
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('order_report'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/customer-wise-sale') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.customer-wise-sale') }}"
                                title="{{ \App\CPU\translate('Customer ') }} {{ \App\CPU\translate('Wise Sale Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('customer_wise_sale_report') }}
                                </span>
                            </a>
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/report/order')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.report.order')}}"
                               title="{{\App\CPU\translate('Order')}} {{\App\CPU\translate('Report')}}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                             {{\App\CPU\translate('Order_Report')}}
                            </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/order-detail-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.order-detail-report') }}"
                                title="{{ \App\CPU\translate('Order Detail') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Order Detail') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/order-performance-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.order-performance-report') }}"
                                title="{{ \App\CPU\translate('Order Performance') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Order Performance') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('picker_report'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/picker-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.picker-report') }}"
                                title="{{ \App\CPU\translate('Hourly Wise ') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('picker') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check('delivery_manager_report') && $country_code == 'IN')
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/delivery-manager-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.delivery-manager-report') }}"
                                title="{{ \App\CPU\translate('Delivery Manager ') }} {{ \App\CPU\translate('Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Delivery Manager') }} {{ \App\CPU\translate('Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/delivery-manager-report-v1') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.delivery-manager-report-v1') }}"
                                title="{{ \App\CPU\translate('Delivery') }} {{ \App\CPU\translate('Manager') }} {{ \App\CPU\translate('Report') }} v1">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Delivery') }} {{ \App\CPU\translate('Manager') }} {{ \App\CPU\translate('Report') }} v1
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/delivery-man-cash-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.delivery-man-cash-report') }}"
                                title="{{ \App\CPU\translate('DeliveryMan Cash ') }} {{ \App\CPU\translate('Collect Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('DeliveryMan Cash ') }} {{ \App\CPU\translate('Collect Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/admin-collect-cash-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.admin-collect-cash-report') }}"
                                title="{{ \App\CPU\translate('Admin Cash ') }} {{ \App\CPU\translate('Collect Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Admin Cash ') }} {{ \App\CPU\translate('Collect Report') }}
                                </span>
                            </a>
                        </li>
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/collect-cash-in-hand-report') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                                href="{{ route('admin.report.collect-cash-in-hand-report') }}"
                                title="{{ \App\CPU\translate('Cash ') }} {{ \App\CPU\translate('Collect Report') }}">
                                <i class="tio-chart-bar-1 nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Cash ') }} {{ \App\CPU\translate('Collect Report') }}
                                </span>
                            </a>
                        </li>
                        
                        
                       
                        @endif
                        
                         @if(\App\CPU\Helpers::module_permission_check('offers_and_deals_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/offers-and-deals-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.offers-and-deals-report') }}"
                                    title="{{ \App\CPU\translate('Offers &') }} {{ \App\CPU\translate('Deals Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Offers &') }} {{ \App\CPU\translate('Deals Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('abondoned_cart_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/abondoned-cart') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.abondoned-cart') }}"
                                    title="{{ \App\CPU\translate('abondoned_cart') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Abandoned Cart Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('media_sales_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/media-sales-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.media-sales-report') }}"
                                    title="{{ \App\CPU\translate('Media ') }} {{ \App\CPU\translate('Sales Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Media ') }} {{ \App\CPU\translate('Sales Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('profit_margin_report') && ($country_code != 'IN' || $prompt_membership_flag == 1))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/profit-margin-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.profit-margin-report') }}"
                                    title="{{ \App\CPU\translate('Profit ') }} {{ \App\CPU\translate('Margin Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Profit ') }} {{ \App\CPU\translate('Margin Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        
                        
                        @if(\App\CPU\Helpers::module_permission_check('non_completed_orders_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/non-completed-orders-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.non-completed-orders-report') }}"
                                    title="{{ \App\CPU\translate('Non ') }} {{ \App\CPU\translate('Completed Orders Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Non ') }} {{ \App\CPU\translate('Completed Orders Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check('replacement_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/replacement-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.replacement-report') }}"
                                    title="{{ \App\CPU\translate('replacement_report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('replacement_report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check('variant_sale_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/variant-sale-report') ? 'active' : '' }}" hidden>
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.variant-sale-report') }}"
                                    title="{{ \App\CPU\translate('Variant ') }} {{ \App\CPU\translate('Wise Report') }}">
                                    <i class="tio-chart-bar-1 nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{ \App\CPU\translate('Variant ') }} {{ \App\CPU\translate('Wise Report') }}
                                    </span>
                                </a>
                            </li>
                        @endif
                        @if(\App\CPU\Helpers::module_permission_check('loyalty_points_report'))
                            <li
                                class="navbar-vertical-aside-has-menu {{ Request::is('admin/report/loyalty-report') ? 'active' : '' }}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link"
                                    href="{{ route('admin.report.loyalty-report') }}"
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
                        @if(\App\CPU\Helpers::module_permission_check('user_section'))
                        <li class="nav-item {{(Request::is('admin/customer/list') ||Request::is('admin/sellers/subscriber-list')||Request::is('admin/sellers/seller-add') || Request::is('admin/sellers/seller-list') || Request::is('admin/area-creation*') || Request::is('admin/delivery-man*'))?'scroll-here':''}}">
                            <small class="nav-subtitle" title="">{{\App\CPU\translate('user_management')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                         @if(\App\CPU\Helpers::module_permission_check('customers'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/customer/wallet*') || Request::is('admin/customer/list') || Request::is('admin/customer/view*') || Request::is('admin/reviews*') || Request::is('admin/customer/loyalty/report'))?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('customers')}}">
                                <i class="tio-wallet nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('customers')}}</span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{(Request::is('admin/customer/wallet*') || Request::is('admin/customer/list') || Request::is('admin/customer/view*') || Request::is('admin/reviews*') || Request::is('admin/customer/loyalty/report'))?'block':'none'}}">
                                 @if(\App\CPU\Helpers::module_permission_check('customer_list'))
                                <li class="nav-item {{Request::is('admin/customer/list') || Request::is('admin/customer/view*')?'active':''}}">
                                    <a class="nav-link " href="{{route('admin.customer.list')}}"
                                       title="{{\App\CPU\translate('Customer_List')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('Customer_List')}} </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check('customer_reviews'))
                                <li class="nav-item {{Request::is('admin/reviews*')?'active':''}}">
                                    <a class="nav-link"
                                       href="{{route('admin.reviews.list')}}"
                                       title="{{\App\CPU\translate('Customer')}} {{\App\CPU\translate('Reviews')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Customer')}} {{\App\CPU\translate('Reviews')}}
                                </span>
                                    </a>
                                </li>
                                @endif
                                
                                
                                <?php

                                    $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;

                                ?>


                                @if($prompt_membership_flag == 0)

                                    @if(\App\CPU\Helpers::module_permission_check('customer_wallet'))

                                        <li class="nav-item {{ Request::is('admin/customer/wallet/report') ? 'active' : '' }}">

                                            <a class="nav-link" title="{{ \App\CPU\translate('wallet') }}"

                                               href="{{ route('admin.customer.wallet.report') }}">

                                                <span class="tio-circle nav-indicator-icon"></span>

                                                <span class="text-truncate">

                                                    {{ \App\CPU\translate('wallet') }}

                                                </span>

                                            </a>

                                        </li>

                                    @endif

                                @endif

                                

                                @if($prompt_membership_flag == 1)

                                    @if(\App\CPU\Helpers::module_permission_check('credit_limit'))

                                        <li class="nav-item {{ Request::is('admin/customer/wallet/report') ? 'active' : '' }}">

                                            <a class="nav-link" title="{{ \App\CPU\translate('wallet') }}"

                                               href="{{ route('admin.customer.wallet.report') }}">

                                                <span class="tio-circle nav-indicator-icon"></span>

                                                <span class="text-truncate">

                                                    {{ \App\CPU\translate('credit_limit') }}

                                                </span>

                                            </a>

                                        </li>

                                    @endif

                                @endif


                                
                                @if(\App\CPU\Helpers::module_permission_check('customer_loyality'))
                                <li class="nav-item {{Request::is('admin/customer/loyalty/report')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('Loyalty_Points')}}"
                                       href="{{route('admin.customer.loyalty.report')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('Loyalty_Points')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                                @if(env('APP_DEBUG') && \App\CPU\Helpers::module_permission_check('customer_types'))
                                <li class="nav-item {{Request::is('admin/customer/customer-type/index')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('customer_Type')}}"
                                       href="{{route('admin.customer.customer-type.index')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('customer_Type')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check('customer_wise_price_change'))
                                <li class="nav-item {{Request::is('admin/customer/customer-wise-price-change/index')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('customer_Wise_Price_Change')}}"
                                       href="{{route('admin.customer.customer-wise-price-change.index')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('customer_Wise_Price_Change')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/seller*')?'active':''}}" hidden>
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Sellers')}}">
                                <i class="tio-users-switch nav-icon"></i>
                                <span
                                    class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">{{\App\CPU\translate('Sellers')}}</span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{Request::is('admin/seller*')?'block':'none'}}">
                                <li class="nav-item {{Request::is('admin/sellers/seller-add')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('Add_New_Seller')}}"
                                       href="{{route('admin.sellers.seller-add')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('Add_New_Seller')}}
                                    </span>
                                    </a>
                                </li>
                                <li class="nav-item {{Request::is('admin/sellers/seller-list')?'active':''}}">
                                    <a class="nav-link" title="{{\App\CPU\translate('Seller_List')}}"
                                       href="{{route('admin.sellers.seller-list')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                        {{\App\CPU\translate('Seller_List')}}
                                    </span>
                                    </a>
                                </li>
                                <li class="nav-item {{Request::is('admin/sellers/withdraw_list')?'active':''}}">
                                    <a class="nav-link " href="{{route('admin.sellers.withdraw_list')}}"
                                       title="{{\App\CPU\translate('withdraws')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('withdraws')}}</span>
                                    </a>
                                </li>
                                <li class="nav-item {{(Request::is('admin/sellers/withdraw-method/list') || Request::is('admin/sellers/withdraw-method/*'))?'active':''}}">
                                    <a class="nav-link " href="{{route('admin.sellers.withdraw-method.list')}}"
                                       title="{{\App\CPU\translate('Withdrawal_Methods')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('Withdrawal_Methods')}}</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/customer/subscriber-list')?'active':''}}" hidden>
                            <a class="nav-link " href="{{route('admin.customer.subscriber-list')}}"
                               title="{{\App\CPU\translate('subscribers')}}">
                                <span class="tio-user nav-icon"></span>
                                <span class="text-truncate">{{\App\CPU\translate('subscribers')}} </span>
                            </a>
                        </li>
                        
                         @if(\App\CPU\Helpers::module_permission_check('delivery_man'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/delivery-man*')?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('delivery-man')}}">
                                <i class="tio-user nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('delivery-man')}}
                            </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{Request::is('admin/delivery-man*')?'block':'none'}}">
                                 @if(\App\CPU\Helpers::module_permission_check('add_delivery_man'))
                                <li class="nav-item {{Request::is('admin/delivery-man/add')?'active':''}}">
                                    <a class="nav-link " href="{{route('admin.delivery-man.add')}}"
                                       title="{{\App\CPU\translate('add_new')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('add_new')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check('delivery_man_list'))
                                <li class="nav-item {{Request::is('admin/delivery-man/list') || Request::is('admin/delivery-man/earning-statement*') || Request::is('admin/delivery-man/order-history-log*') || Request::is('admin/delivery-man/order-wise-earning*')?'active':''}}">
                                    <a class="nav-link" href="{{route('admin.delivery-man.list')}}"
                                       title="{{\App\CPU\translate('List')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('List')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check('delivery_man_chat'))
                                <li class="nav-item {{Request::is('admin/delivery-man/chat')?'active':''}}">
                                    <a class="nav-link" href="{{route('admin.delivery-man.chat')}}"
                                       title="{{\App\CPU\translate('Chat')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('chat')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check('delivery_man_withdraws'))
                                <li class="nav-item {{Request::is('admin/delivery-man/withdraw-list') || Request::is('admin/delivery-man/withdraw-view*')?'active':''}}">
                                    <a class="nav-link " href="{{route('admin.delivery-man.withdraw-list')}}"
                                       title="{{\App\CPU\translate('withdraws')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('withdraws')}}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check('delivery_man_emergency_contact'))
                                <li class="nav-item {{Request::is('admin/delivery-man/emergency-contact')?'active':''}}">
                                    <a class="nav-link " href="{{route('admin.delivery-man.emergency-contact.index')}}"
                                       title="{{\App\CPU\translate('emergency_contact')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{\App\CPU\translate('Emergency_Contact')}}</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('picker_man'))
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/picker-man*') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                href="javascript:" title="{{ \App\CPU\translate('picker-man') }}">
                                <i class="tio-user nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('picker-man') }}
                                </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{ Request::is('admin/picker-man*') ? 'block' : 'none' }}">
                                 @if(\App\CPU\Helpers::module_permission_check('add_picker_man'))
                                <li
                                    class="nav-item {{ Request::is('admin/picker-man/add') ? 'active' : '' }}">
                                    <a class="nav-link " href="{{ route('admin.picker-man.add') }}"
                                        title="{{ \App\CPU\translate('add_new') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="text-truncate">{{ \App\CPU\translate('add_new') }}</span>
                                    </a>
                                </li>
                                @endif
                                
                                 @if(\App\CPU\Helpers::module_permission_check('picker_man_list'))
                                <li
                                    class="nav-item {{ Request::is('admin/picker-man/list') ? 'active' : '' }}">
                                    <a class="nav-link" href="{{ route('admin.picker-man.list') }}"
                                        title="{{ \App\CPU\translate('List') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{ \App\CPU\translate('List') }}</span>
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('area_creation_module') && App\CPU\Helpers::get_business_settings('area_creation_flag') == 1)
                        <li
                            class="navbar-vertical-aside-has-menu {{ Request::is('admin/area-creation*') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                href="javascript:" title="{{ \App\CPU\translate('area') }}">
                                <i class="tio-poi-add-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('Area') }}
                                </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{ Request::is('admin/area-creation*') ? 'block' : 'none' }}">
                                
                                <li
                                    class="nav-item {{ Request::is('admin/area-creation/add') ? 'active' : '' }}">
                                    <a class="nav-link " href="{{ route('admin.area-creation.add') }}"
                                        title="{{ \App\CPU\translate('add_new') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span
                                            class="text-truncate">{{ \App\CPU\translate('add_new') }}</span>
                                    </a>
                                </li>
                                
                                <li
                                    class="nav-item {{ Request::is('admin/area-creation/list') ? 'active' : '' }}">
                                    <a class="nav-link" href="{{ route('admin.area-creation.list') }}"
                                        title="{{ \App\CPU\translate('List') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">{{ \App\CPU\translate('List') }}</span>
                                    </a>
                                </li>
                                
                            </ul>
                        </li>
                        @endif

                            @if(auth('admin')->user()->admin_role_id==1)
                            @php($prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0)
                            @php($menu_label = $prompt_membership_flag == 1 ? 'GramaSathi_Role_Setup' : 'Employee_Role_Setup')
                            <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/employee*') || Request::is('admin/custom-role*'))?'active':''}}">
                                <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                                   href="javascript:" title="{{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi' : 'employees')}}">
                                    <i class="tio-user nav-icon"></i>
                                    <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi' : 'employees')}}
                                </span>
                                </a>
                                <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                    style="display: {{Request::is('admin/employee*') || Request::is('admin/custom-role*')?'block':'none'}}">
                                    <li class="navbar-vertical-aside-has-menu {{Request::is('admin/custom-role*')?'active':''}}">
                                        <a class="js-navbar-vertical-aside-menu-link nav-link"
                                           href="{{route('admin.custom-role.create')}}"
                                           title="{{\App\CPU\translate($menu_label)}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                        {{\App\CPU\translate($menu_label)}}</span>
                                        </a>
                                    </li>
                                    <li class="nav-item {{(Request::is('admin/employee/list') || Request::is('admin/employee/add-new') || Request::is('admin/employee/update*'))?'active':''}}">
                                        <a class="nav-link" href="{{route('admin.employee.list')}}"
                                           title="{{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi' : 'employees')}}">
                                            <span class="tio-circle nav-indicator-icon"></span>
                                            <span class="text-truncate">{{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi' : 'employees')}}</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            @endif
                        @endif
                        <!--User management end-->

                        <!--System Settings-->
                        @if(\App\CPU\Helpers::module_permission_check('system_settings'))
                        <li class="nav-item {{(Request::is('admin/business-settings/social-media') || Request::is('admin/business-settings/web-config/app-settings') || Request::is('admin/business-settings/terms-condition') || Request::is('admin/business-settings/page*') || Request::is('admin/business-settings/privacy-policy') || Request::is('admin/business-settings/about-us') || Request::is('admin/helpTopic/list') || Request::is('admin/business-settings/fcm-index') || Request::is('admin/business-settings/mail')|| Request::is('admin/business-settings/web-config/db-index')||Request::is('admin/business-settings/web-config/environment-setup') || Request::is('admin/business-settings/web-config') || Request::is('admin/business-settings/cookie-settings')  || Request::is('admin/business-settings/all-pages-banner*') || Request::is('admin/business-settings/otp-setup') || Request::is('admin/system-settings/software-update') || Request::is('admin/business-settings/web-config/theme/setup') || Request::is('admin/business-settings/delivery-cancellation-reasons*') || Request::is('admin/business-settings/delivery-restriction')) ? 'scroll-here' : '' }}">
                            <small class="nav-subtitle"
                                   title="">{{\App\CPU\translate('System_Settings')}}</small>
                            <small class="tio-more-horizontal nav-subtitle-replacer"></small>
                        </li>
                        @if(\App\CPU\Helpers::module_permission_check('business_setup'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/business-settings/web-config') || Request::is('admin/business-settings/web-config/app-settings') || Request::is('admin/product-settings/inhouse-shop') || Request::is('admin/business-settings/seller-settings') || Request::is('admin/customer/customer-settings') || Request::is('admin/refund-section/refund-index') || Request::is('admin/business-settings/shipping-method/setting') || Request::is('admin/business-settings/order-settings/index') || Request::is('admin/product-settings') || Request::is('admin/business-settings/web-config/delivery-restriction') || Request::is('admin/business-settings/cookie-settings') || Request::is('admin/business-settings/otp-setup') || Request::is('admin/business-settings/timeSlot') || Request::is('admin/business-settings/delivery-cancellation-reasons') || Request::is('admin/business-settings/all-pages-banner*') || Request::is('admin/business-settings/delivery-cancellation-reasons*') || Request::is('admin/business-settings/delivery-restriction'))?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               href="{{route('admin.business-settings.web-config.index')}}"
                               title="{{\App\CPU\translate('Business_Setup')}}">
                                <i class="tio-globe nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Business_Setup')}}
                            </span>
                            </a>
                        </li>
                        <li class="navbar-vertical-aside-has-menu {{ Request::is('admin/branch*') ? 'active' : '' }}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:void(0)" 
                               title="{{ \App\CPU\translate('branch_setup') }}">
                                <i class="tio-shop nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{ \App\CPU\translate('branch_setup') }}
                                </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{ Request::is('admin/branch*') ? 'block' : 'none' }};">
                                
                                <!-- Add New Branch -->
                                <li class="{{ Request::is('admin/branch/add-new') ? 'active' : '' }}">
                                    <a class="nav-link" 
                                       href="{{ route('admin.branch.add-new') }}" 
                                       title="{{ \App\CPU\translate('add_new') }}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                            {{ \App\CPU\translate('add_new') }}
                                        </span>
                                    </a>
                                </li>
                        
                                <!-- Branch List -->
                                <li class="{{ Request::is('admin/branch/list') ? 'active' : '' }}">
                                    <a class="nav-link" 
                                       href="{{ route('admin.branch.list') }}" 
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
                        
                        
                        @if(\App\CPU\Helpers::module_permission_check('third_party'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/business-settings/mail') || Request::is('admin/business-settings/sms-module') || Request::is('admin/business-settings/captcha') || Request::is('admin/social-login/view') || Request::is('admin/social-media-chat/view') || Request::is('admin/business-settings/map-api') || Request::is('admin/business-settings/payment-method') || Request::is('admin/business-settings/fcm-index'))?'active':''}}">
                            <a class="nav-link " href="{{route('admin.business-settings.sms-module')}}"
                               title="{{\App\CPU\translate('3rd_party')}}">
                                <span class="tio-key nav-icon"></span>
                                <span class="text-truncate">{{\App\CPU\translate('3rd_party')}}</span>
                            </a>
                        </li>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('pages_and_media_setup'))
                        <li class="navbar-vertical-aside-has-menu {{Request::is('admin/business-settings/terms-condition') || Request::is('admin/business-settings/page*') || Request::is('admin/business-settings/privacy-policy') || Request::is('admin/business-settings/about-us') || Request::is('admin/helpTopic/list') || Request::is('admin/business-settings/social-media') || Request::is('admin/file-manager*') || Request::is('admin/business-settings/features-section') ?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link nav-link-toggle"
                               href="javascript:" title="{{\App\CPU\translate('Pages_&_Media')}}">
                                <i class="tio-pages-outlined nav-icon"></i>
                                <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                {{\App\CPU\translate('Pages_&_Media')}}
                            </span>
                            </a>
                            <ul class="js-navbar-vertical-aside-submenu nav nav-sub"
                                style="display: {{Request::is('admin/business-settings/terms-condition') || Request::is('admin/business-settings/page*') || Request::is('admin/business-settings/privacy-policy') || Request::is('admin/business-settings/about-us') || Request::is('admin/helpTopic/list') || Request::is('admin/business-settings/social-media') || Request::is('admin/file-manager*') || Request::is('admin/business-settings/features-section')?'block':'none'}}">
                                @if(\App\CPU\Helpers::module_permission_check('pages'))
                                <li class="nav-item {{(Request::is('admin/business-settings/terms-condition') || Request::is('admin/business-settings/page*') || Request::is('admin/business-settings/privacy-policy') || Request::is('admin/business-settings/about-us') || Request::is('admin/helpTopic/list')|| Request::is('admin/business-settings/features-section'))?'active':''}}">
                                    <a class="nav-link" href="{{route('admin.business-settings.terms-condition')}}"
                                       title="{{\App\CPU\translate('pages')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="text-truncate">
                                      {{\App\CPU\translate('pages')}}
                                    </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check('social_media_links'))
                                <li class="navbar-vertical-aside-has-menu {{Request::is('admin/business-settings/social-media')?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.business-settings.social-media')}}"
                                       title="{{\App\CPU\translate('Social_Media_Links')}}">
                                        <span class="tio-circle nav-indicator-icon"></span>
                                        <span class="navbar-vertical-aside-mini-mode-hidden-elements text-truncate">
                                    {{\App\CPU\translate('Social_Media_Links')}}
                                </span>
                                    </a>
                                </li>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check('gallery'))
                                <li class="navbar-vertical-aside-has-menu {{Request::is('admin/file-manager*')?'active':''}}">
                                    <a class="js-navbar-vertical-aside-menu-link nav-link"
                                       href="{{route('admin.file-manager.index')}}"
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
                        
                        @if(\App\CPU\Helpers::module_permission_check('system_setup'))
                        <li class="navbar-vertical-aside-has-menu {{(Request::is('admin/business-settings/web-config/environment-setup') || Request::is('admin/business-settings/web-config/mysitemap') || Request::is('admin/business-settings/analytics-index') || Request::is('admin/currency/view') || Request::is('admin/business-settings/web-config/db-index') || Request::is('admin/business-settings/language*') || Request::is('admin/business-settings/web-config/theme/setup')  || Request::is('admin/system-settings/software-update'))?'active':''}}">
                            <a class="js-navbar-vertical-aside-menu-link nav-link"
                               title="{{\App\CPU\translate('System_Setup')}}"
                               href="{{route('admin.currency.view')}}">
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


