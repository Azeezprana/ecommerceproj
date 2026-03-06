<!-- BRANCH SELECTOR -->
<div class="col-lg-3 col-md-6 col-sm-12">
    <div class="form-group">
        <label class="title-color">{{ \App\CPU\translate('Branch') }} <span class="text-danger">*</span></label>

        <div class="input-group">
            <input type="text" id="cwp_branch_name" class="form-control"
                   placeholder="{{ \App\CPU\translate('Select Branch') }}" readonly>
            
            <input type="hidden" id="cwp_branch_id">

            <div class="input-group-append">
                <button type="button" id="openBranchPopup" class="btn btn--primary">
                    <i class="tio-menu-vs-outlined"></i>
                </button>
            </div>
        </div>
        <small id="branchError" class="text-danger d-none">{{ \App\CPU\translate('Branch is required')}}.</small>
    </div>
</div>