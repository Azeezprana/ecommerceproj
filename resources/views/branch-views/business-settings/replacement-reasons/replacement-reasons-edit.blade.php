@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('update_replacement_reason'))


@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/branch/img/edit.png') }}" class="w--24" alt="">
                </span>
                <span>
                    {{ \App\CPU\translate('replacement_reason_') }} {{ \App\CPU\translate('update') }}
                </span>
            </h1>
        </div>
        @include('branch-views.business-settings.business-setup-inline-menu')
        <!-- End Page Header -->
        <div class="card">
            <div class="card-body">
                <form
                    action="{{ route('branch.business-settings.replacement-reasons.update', [$cancellations['id']]) }}"
                    method="post">
                    @csrf
                    <div class="row">
                        <div class="col-sm-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Type') }} <span class="text-danger">*</span></label>
                            <select class="form-control"
                                id="type" name="type" required>
                                <option value Selected disabled>{{ \App\CPU\translate('Select Type') }}</option>
                                <option value="refund" {{ "refund" == $cancellations['type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('refund') }}</option>
                                <option value="replacement" {{ "replacement" == $cancellations['type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('replacement') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-9">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Reason') }} <span class="text-danger">*</span>
                                </label>
                                <input maxlength="50" type="text" value="{{ $cancellations['reason'] }}" name="reason"
                                    class="form-control" required>
                            </div>
                        </div>
                        
                    </div>
                    <div class="d-flex justify-content-end pt-3">
                        <!-- <button type="reset" class="btn btn--reset">{{ \App\CPU\translate('reset') }}</button> -->
                        <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('update') }}</button>
                        <a type="button" href="{{ route('branch.business-settings.replacement-reasons.add-new') }}" class="btn btn-secondary ml-2">{{ \App\CPU\translate('Back') }}</a>
                    </div>
                </form>
            </div>
            <!-- End Table -->
        </div>
    </div>

@endsection

@push('script_2')
@endpush
