<!-- PRODUCT SELECTOR -->
<div class="col-lg-3 col-md-6 col-sm-12">
    <div class="form-group">
        <label class="title-color">{{ \App\CPU\translate('Products') }} <span class="text-danger">*</span></label>

        <div class="input-group">
            <input type="text" id="cwp_product_name" class="form-control"
                   placeholder="{{ \App\CPU\translate('Select Product') }}" readonly>

            <input type="hidden" id="cwp_product_id">

            <div class="input-group-append">
                <button type="button" id="openProductPopup" class="btn btn--primary">
                    <i class="tio-menu-vs-outlined"></i>
                </button>
            </div>
        </div>
        <small id="productError" class="text-danger d-none">{{ \App\CPU\translate('Product is required')}}.</small>
    </div>
</div>