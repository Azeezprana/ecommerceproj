<div id="headerMain" class="d-none">
    <header id="header" class="navbar navbar-expand-lg navbar-fixed navbar-height navbar-flush navbar-container shadow">
        <?php
            use App\Model\Admin;
            use App\Model\Branch;
            
            // Get current admin's branch access
            $admin = Admin::find(auth('admin')->id());
            $branchAccess = $admin->branch_access ?? '';
            
            // Fetch branches based on access
            $branches = ($branchAccess === 'all' || $admin->admin_role_id == 1)
                ? Branch::all()
                : Branch::whereIn('id', explode(',', $branchAccess))->get();
            
            // Get or set branch ID in session
            $branch_id = Session::get('admin_branch_id');
            
            if (!$branch_id) {
                $branch_id = $branches->where('status', 1)->first()?->id;
                Session::put('admin_branch_id', $branch_id);
            }
        ?>
        <div class="navbar-nav-wrap">
            <div class="navbar-brand-wrapper">
                <!-- Logo -->
                @php($e_commerce_logo=\App\Model\BusinessSetting::where(['type'=>'company_web_logo'])->first()->value)
                <a class="navbar-brand" href="{{route('admin.dashboard.index')}}" aria-label="">
                    <img class="navbar-brand-logo"
                         onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                         src="{{asset("storage/app/public/company/$e_commerce_logo")}}" alt="Logo">
                    <img class="navbar-brand-logo-mini"
                         onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                         src="{{asset("storage/app/public/company/$e_commerce_logo")}}"
                         alt="Logo">
                </a>
                <!-- End Logo -->
            </div>

            <div class="navbar-nav-wrap-content-left">
                <!-- Navbar Vertical Toggle -->
                <button type="button" class="js-navbar-vertical-aside-toggle-invoker close mr-3 d-xl-none">
                    <i class="tio-first-page navbar-vertical-aside-toggle-short-align" data-toggle="tooltip"
                       data-placement="right" title="Collapse"></i>
                    <i class="tio-last-page navbar-vertical-aside-toggle-full-align"
                       data-template='<div class="tooltip d-none d-sm-block" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>'
                       data-toggle="tooltip" data-placement="right" title="Expand"></i>
                </button>
            </div>
            
            <div class="col-sm-6 col-md-4 col-lg-3 d-none d-md-inline-block">
                <select 
                    class="custom-select custom-select-sm text-capitalize min-h-45px"
                    id="branch_id" 
                    name="branch_id"
                    onchange="branch_id_change(this.value)"
                >
                    @if ($branchAccess === 'all')
                        <option value="all" {{ $branch_id == 'all' ? 'selected' : '' }}>
                            {{ \App\CPU\translate('all') }} {{ \App\CPU\translate('branch') }}
                        </option>
                    @endif
            
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" {{ $branch->id == $branch_id ? 'selected' : '' }}>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>


            <!-- Secondary Content -->
            <div class="navbar-nav-wrap-content-right"
                 style="{{Session::get('direction') === "rtl" ? 'margin-left:unset; margin-right: auto' : 'margin-right:unset; margin-left: auto'}}">
                <!-- Navbar -->
                <ul class="navbar-nav align-items-center flex-row">
                    <!--<li class="nav-item d-none d-sm-inline-block">
                            <label class="switcher">
                                <input class="switcher_input" type="checkbox" checked="checked">
                                <span class="switcher_control"></span>
                            </label>
                        </li>-->

                    <li class="nav-item d-none d-md-inline-block">
                        <div class="hs-unfold">
                            <div>
                                @php( $local = session()->has('local')?session('local'):'en')
                                @php($lang = \App\Model\BusinessSetting::where('type', 'language')->first())
                                <div
                                    class="topbar-text dropdown disable-autohide {{Session::get('direction') === "rtl" ? 'ml-3' : 'm-1'}} text-capitalize">
                                    <a class="topbar-link dropdown-toggle d-flex align-items-center title-color"
                                       href="#" data-toggle="dropdown">
                                        @foreach(json_decode($lang['value'],true) as $data)
                                            @if($data['code']==$local)
                                                <img class="{{Session::get('direction') === "rtl" ? 'ml-2' : 'mr-2'}}"
                                                     width="20"
                                                     src="{{asset('public/assets/front-end')}}/img/flags/{{$data['code']}}.png"
                                                     alt="Eng">
                                                {{$data['name']}}
                                            @endif
                                        @endforeach
                                    </a>
                                    <ul class="dropdown-menu">
                                        @foreach(json_decode($lang['value'],true) as $key =>$data)
                                            @if($data['status']==1)
                                                <li>
                                                    <a class="dropdown-item py-1"
                                                       href="{{route('lang',[$data['code']])}}">
                                                        <img
                                                            class="{{Session::get('direction') === "rtl" ? 'ml-2' : 'mr-2'}}"
                                                            width="20"
                                                            src="{{asset('public/assets/front-end')}}/img/flags/{{$data['code']}}.png"
                                                            alt="{{$data['name']}}"/>
                                                        <span class="text-capitalize">{{$data['name']}}</span>
                                                    </a>
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </li>

                    <li class="nav-item d-none d-md-inline-block">
                        <div class="hs-unfold">
                            <a title="Website home"
                               class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                               href="{{route('home')}}" target="_blank">
                                <i class="tio-globe"></i>
                            </a>
                        </div>
                    </li>

                    @if(\App\CPU\Helpers::module_permission_check('support_section'))
                        <li class="nav-item d-none d-md-inline-block">
                            <!-- Notification -->
                            <div class="hs-unfold">
                                <a class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                                   href="{{route('admin.contact.list')}}">
                                    <i class="tio-email"></i>
                                    @php($message=\App\Model\Contact::where('seen',0)->count())
                                    @if($message!=0)
                                        <span class="btn-status btn-sm-status btn-status-danger">{{ $message }}</span>
                                    @endif
                                </a>
                            </div>
                            <!-- End Notification -->
                        </li>
                    @endif

                    @if(\App\CPU\Helpers::module_permission_check('order_management'))
                        <li class="nav-item d-none d-md-inline-block">
                            <!-- Notification -->
                            <div class="hs-unfold">
                                <a class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                                   href="{{route('admin.orders.list',['status'=>'pending'])}}">
                                    <i class="tio-shopping-cart-outlined"></i>
                                    <span
                                        class="btn-status btn-sm-status btn-status-danger">{{\App\Model\Order::where('order_status','pending')->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                return $query->where('branch_id', $branch_id);
                                            })->count()}}</span>
                                </a>
                            </div>
                            <!-- End Notification -->
                        </li>
                    @endif
                    <li class="nav-item d-none d-md-inline-block">
                        <!-- Notification -->
                        <div class="hs-unfold">
                            <a class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                               href="{{route('admin.support-ticket.view')}}">
                                <i class="tio-chat-outlined"></i>
                                <span
                                    class="btn-status btn-sm-status btn-status-danger">{{\App\Model\SupportTicket::where('status','pending')->count()}}</span>
                            </a>
                        </div>
                        <!-- End Notification -->
                    </li>
                    @if(\App\CPU\Helpers::module_permission_check('order_management'))
                        <li class="nav-item d-md-inline-block">
                            <div class="hs-unfold">
                                <a class="js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle"
                                    href="{{ route('admin.orders.list', ['status' => 'delay_orders']) }}">
                                    <div class="dashboard-container">
                                        <div id="originalPosition" class="icon-holder">
                                            <i id="statusIcon" class="tio-bell" onclick="animateIcon()">🔔</i>
                                        </div>
                                    </div>
                                    @php($currentDate=now()->toDateString())
                                    <span class="btn-status btn-sm-status btn-status-danger" 
                                        style="margin-top: 24px !important;">
                                        {{ \App\Model\Order::whereIn('order_status', ['pending', 'confirmed', 'packaging', 'picking','hold', 'picking_completed'])
                                            ->whereNotNull('time_slot_id')
                                            ->where('time_slot_id', '!=', 0)
                                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                                return $query->where('branch_id', $branch_id);
                                            })
                                            ->whereDate('delivery_date', '<=', $currentDate)
                                            ->whereNotNull('delivery_date')
                                            ->count() }}
                                    </span>
                                </a>
                            </div>
                        </li>
                    @endif
                    <li class="nav-item view-web-site-info">
                        <div class="hs-unfold">
                            <a onclick="openInfoWeb()" href="javascript:"
                               class="bg-white js-hs-unfold-invoker btn btn-icon btn-ghost-secondary rounded-circle">
                                <i class="tio-info"></i>
                            </a>
                        </div>
                    </li>

                    <li class="nav-item">
                        <!-- Account -->
                        <div class="hs-unfold">
                            <a class="js-hs-unfold-invoker media align-items-center gap-3 navbar-dropdown-account-wrapper dropdown-toggle dropdown-toggle-left-arrow"
                               href="javascript:;"
                               data-hs-unfold-options='{
                                     "target": "#accountNavbarDropdown",
                                     "type": "css-animation"
                                   }'>
                                <div class="d-none d-md-block media-body text-right">
                                    <h5 class="profile-name mb-0">{{auth('admin')->user()->name}}</h5>
                                    <span class="fz-12">Super Admin</span>
                                </div>
                                <div class="avatar border avatar-circle">
                                    <img class="avatar-img"
                                         onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                         src="{{asset('storage/app/public/admin')}}/{{auth('admin')->user()->image}}"
                                         alt="Image Description">
                                    <span class="d-none avatar-status avatar-sm-status avatar-status-success"></span>
                                </div>
                            </a>

                            <div id="accountNavbarDropdown"
                                 class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-right navbar-dropdown-menu navbar-dropdown-account">
                                <div class="dropdown-item-text">
                                    <div class="media align-items-center text-break">
                                        <div class="avatar avatar-sm avatar-circle mr-2">
                                            <img class="avatar-img"
                                                 onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                                 src="{{asset('storage/app/public/admin')}}/{{auth('admin')->user()->image}}"
                                                 alt="Image Description">
                                        </div>
                                        <div class="media-body">
                                            <span class="card-title h5">{{auth('admin')->user()->name}}</span>
                                            <span class="card-text">{{auth('admin')->user()->email}}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="dropdown-divider"></div>

                                <a class="dropdown-item"
                                   href="{{route('admin.profile.update',auth('admin')->user()->id)}}">
                                    <span class="text-truncate pr-2" title="Settings">{{ \App\CPU\translate('settings')}}</span>
                                </a>

                                <div class="dropdown-divider"></div>

                                <!--<a class="dropdown-item" href="javascript:" onclick="Swal.fire({-->
                                <!--    title: '{{\App\CPU\translate('Do_you_want_to_logout')}}?',-->
                                <!--    showDenyButton: true,-->
                                <!--    showCancelButton: true,-->
                                <!--    confirmButtonColor: '#377dff',-->
                                <!--    cancelButtonColor: '#363636',-->
                                <!--    confirmButtonText: `Yes`,-->
                                <!--    denyButtonText: `Don't Logout`,-->
                                <!--    }).then((result) => {-->
                                <!--    if (result.value) {-->
                                <!--    location.href='{{route('admin.auth.logout')}}';-->
                                <!--    } else{-->
                                <!--    Swal.fire('Canceled', '', 'info')-->
                                <!--    }-->
                                <!--    })">-->
                                <!--    <span class="text-truncate pr-2" title="Sign out">{{ \App\CPU\translate('sign_out')}}</span>-->
                                <!--</a>-->
                                
                                <a class="dropdown-item" href="javascript:" onclick="confirmedLogout()">
                                    <span class="text-truncate pr-2" title="{{ \App\CPU\translate('sign_out') }}">{{ \App\CPU\translate('sign_out') }}</span>
                                </a>
                            </div>
                        </div>
                        <!-- End Account -->
                    </li>
                </ul>
                <!-- End Navbar -->
            </div>
            <!-- End Secondary Content -->
        </div>
        <div id="website_info" style="display: none;" class="bg-secondary w-100">
            <div class="p-3">
                <div class="bg-white p-1 rounded">
                    <div
                        class="topbar-text dropdown disable-autohide {{Session::get('direction') === "rtl" ? 'ml-3' : 'm-1'}} text-capitalize">
                        <select 
                            class="custom-select custom-select-sm text-capitalize min-h-45px"
                            id="branch_id" 
                            name="branch_id"
                            onchange="branch_id_change(this.value)"
                        >
                            @if ($branchAccess === 'all')
                                <option value="all" {{ $branch_id == 'all' ? 'selected' : '' }}>
                                    {{ \App\CPU\translate('all') }} {{ \App\CPU\translate('branch') }}
                                </option>
                            @endif
                    
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ $branch->id == $branch_id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="bg-white p-1 rounded">
                    @php( $local = session()->has('local')?session('local'):'en')
                    @php($lang = \App\Model\BusinessSetting::where('type', 'language')->first())
                    <div
                        class="topbar-text dropdown disable-autohide {{Session::get('direction') === "rtl" ? 'ml-3' : 'm-1'}} text-capitalize">
                        <a class="topbar-link dropdown-toggle title-color d-flex align-items-center" href="#"
                           data-toggle="dropdown">
                            @foreach(json_decode($lang['value'],true) as $data)
                                @if($data['code']==$local)
                                    <img class="{{Session::get('direction') === "rtl" ? 'ml-2' : 'mr-2'}}"
                                         width="20"
                                         src="{{asset('public/assets/front-end')}}/img/flags/{{$data['code']}}.png"
                                         alt="Eng">
                                    {{$data['name']}}
                                @endif
                            @endforeach
                        </a>
                        <ul class="dropdown-menu">
                            @foreach(json_decode($lang['value'],true) as $key =>$data)
                                @if($data['status']==1)
                                    <li>
                                        <a class="dropdown-item pb-1"
                                           href="{{route('lang',[$data['code']])}}">
                                            <img
                                                class="{{Session::get('direction') === "rtl" ? 'ml-2' : 'mr-2'}}"
                                                width="20"
                                                src="{{asset('public/assets/front-end')}}/img/flags/{{$data['code']}}.png"
                                                alt="{{$data['name']}}"/>
                                            <span class="text-capitalize">{{$data['name']}}</span>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div class="bg-white p-1 rounded mt-2">
                    <a title="Website home" class="p-2 title-color"
                       href="{{route('home')}}" target="_blank">
                        <i class="tio-globe"></i>
                        {{--<span class="btn-status btn-sm-status btn-status-danger"></span>--}}
                        {{\App\CPU\translate('view_website')}}
                    </a>
                </div>
                @if(\App\CPU\Helpers::module_permission_check('support_section'))
                    <div class="bg-white p-1 rounded mt-2">
                        <a class="p-2  title-color"
                           href="{{route('admin.contact.list')}}">
                            <i class="tio-email"></i>
                            {{\App\CPU\translate('message')}}
                            @php($message=\App\Model\Contact::where('seen',0)->count())
                            @if($message!=0)
                                <span class="">({{ $message }})</span>
                            @endif
                        </a>
                    </div>
                    <div class="bg-white p-1 rounded mt-2">
                        <a class="p-2  title-color"
                           href="{{route('admin.support-ticket.view')}}">
                            <i class="tio-chat-outlined">
                                
                            </i>
                            {{\App\CPU\translate('support_tickets')}}
                            <span
                                class="">{{\App\Model\SupportTicket::where('status','pending')->count()}}</span>
                        </a>
                    </div>
                @endif
                @if(\App\CPU\Helpers::module_permission_check('order_management'))
                    <div class="bg-white p-1 rounded mt-2">
                        <a class="p-2  title-color"
                           href="{{route('admin.orders.list',['status'=>'pending'])}}">
                            <i class="tio-shopping-cart-outlined"></i>
                            {{\App\CPU\translate('Order_list')}}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </header>
</div>
<div id="headerFluid" class="d-none"></div>
<div id="headerDouble" class="d-none"></div>


<script>
function confirmedLogout() {
    Swal.fire({
        title: '{{ \App\CPU\translate('Do_you_want_to_logout') }}?',
        type: 'warning',                        // use 'type' instead of 'icon'
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonColor: '#377dff',
        cancelButtonColor: '#363636',
        confirmButtonText: 'Yes',
        denyButtonText: "Don't Logout",
    }).then((result) => {
        if (result.value) {                     // user clicked Yes (confirm)
            const token = localStorage.getItem('web_firebase_token');
            if (token) {
                fetch('{{ route("admin.unsubscribe-token") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ web_firebase_token: token })
                })
                .then(res => {
                    if (!res.ok) throw new Error('Unsubscribe failed');
                    return res.json();
                })
                .then(data => {
                    console.log('Unsubscribe result:', data);
                    localStorage.removeItem('web_firebase_token');
                    location.href = '{{ route("admin.auth.logout") }}';
                })
                .catch(err => {
                    console.error('Unsubscribe error:', err);
                    // Proceed with logout even if unsubscribe fails
                    location.href = '{{ route("admin.auth.logout") }}';
                });
            } else {
                location.href = '{{ route("admin.auth.logout") }}';
            }
        } else if (result.dismiss === Swal.DismissReason.cancel) {
            Swal.fire('Canceled', '', 'info');
        } else if (result.dismiss === Swal.DismissReason.denied) {
            // User clicked "Don't Logout"
            Swal.fire('Logout canceled', '', 'info');
        }
    });
}
</script>