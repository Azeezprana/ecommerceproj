<div class="inline-page-menu my-4">
    <ul class="list-unstyled">
        <!--<li class="{{ Request::is('branch/business-settings/web-config/environment-setup') ?'active':'' }}"><a-->
        <!--        href="{{route('branch.business-settings.web-config.environment-setup')}}">{{\App\CPU\translate('Environment_Setup')}}</a>-->
        <!--</li>-->
        <li class="{{ Request::is('branch/business-settings/web-config/mysitemap') ?'active':'' }}"><a
                href="{{route('branch.business-settings.web-config.mysitemap')}}">{{\App\CPU\translate('Generate_Site_Map')}}</a>
        </li>
        <li class="{{ Request::is('branch/business-settings/analytics-index') ?'active':'' }}"><a
                href="{{route('branch.business-settings.analytics-index')}}">{{\App\CPU\translate('Analytic_Script')}}</a>
        </li>
        <li class="{{ Request::is('branch/currency/view') ?'active':'' }}"><a
                href="{{route('branch.currency.view')}}">{{\App\CPU\translate('Currency_Setup')}}</a></li>
        <li class="{{ Request::is('branch/business-settings/language') ?'active':'' }}"><a
                href="{{route('branch.business-settings.language.index')}}">{{\App\CPU\translate('Languages')}}</a></li>
        <!--<li class="{{ Request::is('branch/business-settings/web-config/db-index') ?'active':'' }}"><a-->
        <!--        href="{{route('branch.business-settings.web-config.db-index')}}">{{\App\CPU\translate('Clean_Database')}}</a>-->
        <!--</li>-->
        <!--<li class="{{ Request::is('branch/system-settings/software-update') ?'active':'' }}"><a-->
        <!--        href="{{route('branch.system-settings.software-update')}}">{{\App\CPU\translate('software_update')}}</a>-->
        <!--</li>-->
        <li class="{{ Request::is('branch/business-settings/web-config/theme/setup') ?'active':'' }}"><a
                href="{{route('branch.business-settings.web-config.theme.setup')}}">{{\App\CPU\translate('theme_setup')}}</a>
        </li>
    </ul>
</div>
