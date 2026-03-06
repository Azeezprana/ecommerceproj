<!-- Customer Type Add Modal -->
<div class="modal fade" id="customertypeModalCenter" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h5 class="modal-title">{{ \App\CPU\translate('Add New Customer Type') }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body">

                <form action="{{ route('admin.customer.customer-type.store') }}" method="POST">
                    @csrf

                    <div class="form-group">
                        <label class="form-label">
                            {{ \App\CPU\translate('Customer Type') }}
                            <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                           name="customer_type"
                           id="customer_type_input"
                           class="form-control @error('customer_type') is-invalid @enderror"
                           placeholder="{{ \App\CPU\translate('Enter Customer Type') }}"
                           maxlength="50"
                           oninput="this.value = this.value.replace(/[^A-Za-z0-9 ]/g, '')"
                           required>

                        @error('customer_type')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <!-- Buttons -->
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            {{ \App\CPU\translate('Cancel') }}
                        </button>

                        <button type="submit" class="btn btn-primary">
                            <i class="tio-add"></i> {{ \App\CPU\translate('Add') }}
                        </button>
                    </div>

                </form>

            </div>

        </div>
    </div>
</div>

<script>
document.getElementById("customer_type_input").addEventListener("input", function () {
    if (this.value.length > 50) {
        this.value = this.value.substring(0, 50);
        Swal.fire("Limit Exceeded", "Maximum 50 characters allowed.", "warning");
    }
});
</script>
