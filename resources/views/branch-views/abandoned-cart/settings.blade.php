@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Abandoned Cart'))

@push('css_or_js')
@endpush

@section('content')
<div class="container">
    <div class="d-flex align-items-center mt-4 mb-3">
        <i class="tio-settings-outlined text-primary mr-2" style="font-size: 22px;"></i>
        <h4 class="mb-0">Settings</h4>
    </div>

    <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="general-settings-tab" data-toggle="tab" href="#general-settings" role="tab"
                aria-controls="general-settings" aria-selected="true">{{ \App\CPU\translate('general_settings') }}</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="email-settings-tab" data-toggle="tab" href="#email-settings" role="tab"
                aria-controls="email-settings" aria-selected="false"> {{ \App\CPU\translate('email_settings') }} </a>
        </li>
    </ul>

    <div class="card mt-3">
        <div class="card-body">
            <div class="tab-content pt-2" id="settingsTabsContent">
                <!-- General Settings Tab -->
                <div class="tab-pane fade show active" id="general-settings" role="tabpanel"
                    aria-labelledby="general-settings-tab">
                    <form method="POST" action="{{ route('branch.abandoned-cart.settings.update') }}" onsubmit="return save()">
                        @csrf

                        <div class="form-section-title mb-3" style="font-size: 18px; font-weight: 600;">{{\App\CPU\translate('configuration')}}</div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">{{\App\CPU\translate('enable_abandoned_cart') }}</label>
                            <div class="col-sm-8 d-flex align-items-center">
                                <label class="switcher mb-0">
                                    <input type="checkbox" class="switcher_input"
                                        name="enable_abandoned_cart"
                                        id="enable_abandoned_cart"
                                        value="1"
                                        {{ old('enable_abandoned_cart', $settings->enable_abandoned_cart ?? false) ? 'checked' : '' }}>
                                    <span class="switcher_control"></span>
                                </label>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">{{\App\CPU\translate('abandoned_cart_time_interval')}}</label>
                            <div class="col-sm-3">
                                <input type="time" name="time_interval" class="form-control"
                                    value="{{ old('time_interval', $settings->time_interval ?? '00:10') }}">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">{{\App\CPU\translate('set_abandoned_cart_to_be_expired') }}</label>
                            <div class="col-sm-3">
                                <input type="number" name="expire_days" class="form-control"
                                    value="{{ old('expire_days', $settings->expire_days ?? 30) }}" maxlength="4">
                            </div>
                            <div class="col-sm-3">
                                <select name="expire_unit" class="form-control">
                                    <option value="days" {{ old('expire_unit', $settings->expire_unit ?? '') == 'days' ? 'selected' : '' }}>Day(s)</option>
                                    <option value="hours" {{ old('expire_unit', $settings->expire_unit ?? '') == 'hours' ? 'selected' : '' }}>Hour(s)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-section-title mt-4 mb-3" style="font-size: 18px; font-weight: 600;">{{\App\CPU\translate('notifications')}}</div>

                        <div class="border p-3 rounded" id="notification-wrapper" style="border: 1px solid orange;">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label">{{\App\CPU\translate('email_notification_to_shop_owner_on_cart_recovery')}}</label>
                                <div class="col-sm-8 d-flex align-items-center">
                                    <label class="switcher mb-0">
                                        <input type="checkbox" class="switcher_input"
                                            name="notify_on_recovery"
                                            id="notify_on_recovery"
                                            value="1"
                                            {{ old('notify_on_recovery', $settings->notify_on_recovery ?? false) ? 'checked' : '' }}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </div>
                            </div>

                            <div id="notification-extra-fields" style="display: none;">
                                <div class="form-group row">
                                    <label class="col-sm-4 col-form-label">{{\App\CPU\translate('email_to_receive_notification')}}</label>
                                    <div class="col-sm-8">
                                        <input type="email" name="notification_email" id="notification_email" class="form-control"
                                            value="{{ old('notification_email', $settings->notification_email ?? '') }}">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-sm-4 col-form-label">{{\App\CPU\translate('email_template_linking')}}</label>
                                    <div class="col-sm-8">
                                        <select name="email_template" id="email_template" class="form-control">
                                            <option value="">-- Select Template --</option>
                                            <option value="template1" {{ old('email_template', $settings->email_template ?? '') == 'template1' ? 'selected' : '' }}>Template 1</option>
                                            <option value="template2" {{ old('email_template', $settings->email_template ?? '') == 'template2' ? 'selected' : '' }}>Template 2</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-left mt-4">
                            <button class="btn btn-primary">{{\App\CPU\translate('save_changes')}}</button>
                        </div>
                    </form>
                </div>

                <!-- Email Settings Tab -->
                <div class="tab-pane fade" id="email-settings" role="tabpanel" aria-labelledby="email-settings-tab">

                    <ul class="nav nav-tabs mt-3" id="email-settings-tabs">
                        <li class="nav-item">
                            <a class="nav-link active"
                               href="javascript:void(0)"
                               data-href="{{ route('branch.abandoned-cart.triggers') }}">
                                {{ \App\CPU\translate('Triggers') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link"
                               href="javascript:void(0)"
                               data-href="{{ route('branch.abandoned-cart.rules.view') }}">
                                {{ \App\CPU\translate('Rules') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link"
                               href="javascript:void(0)"
                               data-href="{{ route('branch.abandoned-cart.templates.view') }}">
                                {{ \App\CPU\translate('Templates') }}
                            </a>
                        </li>
                    </ul>

                    <div id="email-settings-content" class="mt-3 px-3 py-2">
                        {{-- Default content loaded --}}
                        @include('branch-views.abandoned-cart.partials.triggers')
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function () {
        function toggleNotificationSection() {
            if ($('#notify_on_recovery').is(':checked')) {
                $('#notification-extra-fields').slideDown();
            } else {
                $('#notification-extra-fields').slideUp();
            }
        }

        toggleNotificationSection();
        $('#notify_on_recovery').change(toggleNotificationSection);

        // AJAX load email tab content
        $('#email-settings-tabs .nav-link').on('click', function () {
            $('#email-settings-tabs .nav-link').removeClass('active');
            $(this).addClass('active');

            let url = $(this).data('href');
            $('#email-settings-content').html('<p>Loading...</p>');

            $.get(url, function (data) {
                $('#email-settings-content').html(data);
            }).fail(function () {
                $('#email-settings-content').html('<div class="alert alert-danger">Failed to load content.</div>');
            });
        });

         
    });
</script>

<script>
    document.querySelector('input[name="expire_days"]').addEventListener('input', function () {
        if (this.value > 30) {
            this.value = 30;
        }
        if (this.value < 1) {
            this.value = 1;
        }
    });

</script>

<script>
    function save() {
        debugger;
        const enableAbandonedCart = document.getElementById('enable_abandoned_cart');
        const notifyOnRecovery = document.getElementById('notify_on_recovery');
        const notificationEmail = document.getElementById('notification_email');
        const emailTemplate = document.getElementById('email_template');

        if (!enableAbandonedCart.checked) {
            Swal.fire({
                icon: 'warning',
                title: 'Abandoned Cart',
                text: 'Please enable Abandoned Cart to continue!',
                confirmButtonText: 'OK'
            });
            return false;
        }

        if (notifyOnRecovery.checked) {
            if (!notificationEmail.value.trim()) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Abandoned Cart',
                    text: 'Please enter Email!',
                    confirmButtonText: 'OK'
                });
                return false; 
            }   
            
            if (!emailTemplate.value.trim()) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Abandoned Cart',
                    text: 'Please select Email Template!',
                    confirmButtonText: 'OK'
                });
                return false; 
            }
        }

        return true;
    }
</script>


@endpush
