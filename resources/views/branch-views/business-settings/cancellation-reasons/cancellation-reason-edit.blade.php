@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Update Cancellation Reason'))


@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/edit.png') }}" class="w--24" alt="">
                </span>
                <span>
                    {{ \App\CPU\translate('Cancellation') }} {{ \App\CPU\translate('update') }}
                </span>
            </h1>
        </div>
        @include('branch-views.business-settings.business-setup-inline-menu')
        <!-- End Page Header -->
        <div class="card">
            <div class="card-body">
                <form id="cancellationReasonForm"
                    action="{{ route('branch.business-settings.delivery-cancellation-reasons.update', [$cancellations['id']]) }}"
                    method="post">
                    @csrf
                    <div class="row">
                        <div class="col-sm-12 col-md-3 col-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span></label>
                            <select 
                                class="custom-select custom-select text-capitalize min-h-45px"
                                name="branch_id">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ $cancellations['branch_id'] == $branch['id'] ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-12 col-md-3 col-3">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Type') }} <span class="text-danger">*</span></label>
                            <select class="form-control"
                                id="type" name="type" onchange="select_type(this.value)">
                                <option value="null" Selected Disabled>{{ \App\CPU\translate('Select Type') }}</option>
                                <option value="customer" {{ "customer" == $cancellations['type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Customer') }}</option>
                                <option value="delivery" {{ "delivery" == $cancellations['type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Delivery') }}</option>
                                <option value="order_transfer" {{ "order_transfer" == $cancellations['type'] ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('order_transfer_reasons') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-12 col-md-6 col-6">
                            <div class="form-group">
                                <label class="form-label">{{ \App\CPU\translate('Reason') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                   name="reason"
                                   value="{{ $cancellations['reason'] }}"
                                   class="form-control"
                                   maxlength="50"
                                   placeholder="{{ \App\CPU\translate('Ex : Damaged') }}"
                                   required
                                   pattern="[A-Za-z0-9 ]+"
                                   oninput="this.value = this.value.replace(/[^A-Za-z0-9 ]/g, '')">
                            </div>
                        </div>
                       
                    </div>
                    <div class="d-flex justify-content-end pt-3">
                        <!-- <button type="reset" class="btn btn--reset">{{ \App\CPU\translate('reset') }}</button> -->
                        <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('update') }}</button>
                    </div>
                </form>
            </div>
            <!-- End Table -->
        </div>
    </div>

@endsection

@push('script_2')
<script>
        document.getElementById('cancellationReasonForm').addEventListener('submit', function (e) {
            e.preventDefault(); // stop normal submit
        
            const form = this;
            const branchId = form.branch_id.value;
            const type = form.type.value;
            const reason = form.reason.value.trim();
        
            // 🔴 Basic validations
            if (!branchId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Please select a branch'
                });
                return;
            }
        
            if (!type || type === 'null') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Please select a type'
                });
                return;
            }
        
            if (!reason) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Reason is required'
                });
                return;
            }
        
            // 🔴 Alphanumeric validation
            if (!/^[A-Za-z0-9 ]+$/.test(reason)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Input',
                    text: 'Reason must be alphanumeric only'
                });
                return;
            }
        
            // ✅ Confirmation popup
            Swal.fire({
                title: 'Are you sure?',
                text: 'Do you want to save this cancellation reason?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Submit',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33'
            }).then((result) => {
                if (result.value) {
                    form.submit(); // ✅ finally submit
                }
            });
        });
</script>
@endpush
