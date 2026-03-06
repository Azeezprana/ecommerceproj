@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('support_Reasons'))


@push('css_or_js')
@endpush


@section('content')
<div class="content container-fluid">
    <div class="pb-2">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{ asset('/public/assets/back-end/img/business-setup.png') }}" alt="">
            {{ \App\CPU\translate('Business_Setup') }}
        </h2>
    </div>
    @include('branch-views.business-settings.business-setup-inline-menu')
    <div class="card mb-2">
        <div class="card-header">
            <h5 class="card-title">
                <span class="card-header-icon">
                    <i class="tio-clock"></i>
                </span> <span>{{ \App\CPU\translate('support_Reasons') }}</span>
            </h5>
            <label class="switcher">
                <input type="checkbox" onchange="status_change(this)" data-id="support_reason" class="status switcher_input"
                    data-url="{{ route('branch.business-settings.support-reason.status-change') }}" {{ isset($support_reason_status) && $support_reason_status == 1 ? 'checked' : '' }}>
                <span class="switcher_control"></span>
            </label>
        </div>
        <div class="card-body">
            <form action="{{ route('branch.business-settings.support-reason.update',['id' => $support_reason->id]) }}" 
                  name="support_form" 
                  method="post">
                @csrf
                <div class="row">
                    <div class="col-12">
                        <div class="form-group">
                            <label class="title-color d-flex">
                                {{ \App\CPU\translate('reason') }} <span class="text-danger">*</span>
                            </label>
                            <input class="form-control" 
                                   type="text" 
                                   name="reason_title" 
                                   id="reason_title"
                                   maxlength="50"
                                   value="{{$support_reason->reason_title ?? ''}}"
                                   required
                                   oninput="validateReason(this)"
                                   placeholder="{{ \App\CPU\translate('Ex: Damaged') }}">
                            <small id="reason_error" class="form-text text-danger" style="display:none;">
                                Only letters, numbers & spaces allowed. Max 50 characters.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end pt-3">
                    <button type="submit" class="btn btn--primary mr-2">
                        {{ \App\CPU\translate('update') }}
                    </button>
                    <button type="reset" class="btn btn-secondary mr-2">
                        {{ \App\CPU\translate('reset') }}
                    </button>
                    <a href="{{ route('branch.business-settings.support-reason.add-new') }}" class="btn btn--primary">
                        {{ \App\CPU\translate('Back') }}
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('script')
<script>
    function validateReason(input) {
        let regex = /^[A-Za-z0-9 ]*$/; // allow only alphanumeric + space
        let errorMsg = document.getElementById("reason_error");
    
        if (!regex.test(input.value)) {
            errorMsg.style.display = "block";
            input.value = input.value.replace(/[^A-Za-z0-9 ]/g, ''); // auto-remove invalid chars
        } else {
            errorMsg.style.display = "none";
        }
    
        if (input.value.length > 50) {
            input.value = input.value.substring(0, 50); // enforce max 50 chars
        }
    }
</script>
@endpush