<div class="d-flex gap-2 justify-content-end">

    <button class="btn btn--primary" id="submitBtn">
        <i class="tio-checkmark-circle-outlined"></i> {{ \App\CPU\translate('Add') }}
    </button>

    <button class="btn btn-warning" id="resetBtn">
        <i class="tio-refresh"></i> {{ \App\CPU\translate('Reset') }}
    </button>

    <button class="btn btn-danger" id="cancelBtn">
        <i class="tio-clear-circle-outlined"></i> {{ \App\CPU\translate('Cancel') }}
    </button>

    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="tio-arrow-left-circle"></i> {{ \App\CPU\translate('Back') }}
    </a>

</div>


