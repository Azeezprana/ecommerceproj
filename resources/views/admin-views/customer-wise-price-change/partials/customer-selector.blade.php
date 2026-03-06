<!-- CUSTOMER SELECTOR -->
<div class="col-lg-3 col-md-6 col-sm-12">
    <div class="form-group">
        <label class="title-color">{{ \App\CPU\translate('Customer') }} <span class="text-danger">*</span></label>

        <div class="input-group">
            <input type="text" id="cwp_customer_name" class="form-control"
                   placeholder="{{ \App\CPU\translate('Select Customer') }}" readonly>

            <input type="hidden" id="cwp_customer_id">

            <div class="input-group-append">
                <button type="button" id="openCustomerPopup" class="btn btn--primary">
                    <i class="tio-menu-vs-outlined"></i>
                </button>
            </div>
        </div>
        <small id="customerError" class="text-danger d-none">{{ \App\CPU\translate('Customer is required')}}.</small>
    </div>
</div>