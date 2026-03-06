<!-- CUSTOMER TYPE SELECTOR -->
<div class="col-lg-3 col-md-6 col-sm-12">
    <div class="form-group">
        <label class="title-color">{{ \App\CPU\translate('Customer Type') }} <span class="text-danger">*</span></label>

        <div class="input-group">
            <input type="text" id="cwp_customer_type_name" class="form-control"
                   placeholder="{{ \App\CPU\translate('Select Customer Type') }}" readonly>

            <input type="hidden" id="cwp_customer_type_id">

            <div class="input-group-append">
                <button type="button" id="openCustomerTypePopup" class="btn btn--primary">
                    <i class="tio-menu-vs-outlined"></i>
                </button>
            </div>
        </div>
        <small id="customerTypeError" class="text-danger d-none">{{ \App\CPU\translate('Customer type is required')}}.</small>
    </div>
</div>