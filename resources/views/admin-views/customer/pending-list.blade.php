@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Pending Customer List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        /* Custom styling for rejected rows */
        .rejected-row {
            border-left: 5px solid #f44336; /* Red border for rejected rows */
        }
        /* ✅ Fix: highlight the entire row (Bootstrap table styles can override tr background) */
        .rejected-row td{
            background-color: #f8d7da !important; /* Light red background */
        }

        /* ---------- Custom Popup Styling (Improved) ---------- */

        /* Make sure backdrop is visible */
        .modal-backdrop.show {
            opacity: 0.55 !important;
        }

        /* ✅ Z-INDEX FIX (IMPORTANT)
           Your template uses custom z-index. Backdrop was ABOVE rejectModal, so you couldn't type/click.
           Now: backdrop < rejectModal < customPopupModal  */
        .modal-backdrop {
            z-index: 20000 !important;
        }
        #rejectModal {
            z-index: 20010 !important;
        }
        #addCreditModal {
            z-index: 20010 !important;
        }

        #customPopupModal {
            z-index: 20020 !important;
        }

        /* Better popup look (Custom Alert/Confirm) */
        .custom-popup {
            border-radius: 14px;
            box-shadow: 0 18px 55px rgba(0, 0, 0, 0.22);
            overflow: hidden;
        }

        #customPopupTitle {
            font-weight: 600;
        }

        #customPopupMessage {
            font-size: 15px;
            line-height: 1.55;
            color: #6c757d;
            word-break: break-word;
        }

        .custom-popup .modal-header {
            padding: 14px 16px 6px 16px;
        }

        .custom-popup .modal-body {
            padding: 10px 18px 6px 18px;
        }

        .custom-popup .modal-footer {
            padding: 12px 16px 16px 16px;
            justify-content: center;
            gap: 10px;
        }

        .custom-popup .close {
            outline: none;
        }

        /* Optional: slightly bigger buttons */
        .custom-popup .btn {
            min-width: 110px;
            border-radius: 8px;
        }

        /* Prevent background shift when modal opens
           NOTE: Do NOT force padding-right:0, it breaks Bootstrap modal focus/backdrop in some templates */
        body.modal-open {
            overflow: hidden;
        }

        /* ✅ Reject modal: add same shadow/rounded like your validation popup */
        .reject-popup {
            border-radius: 14px;
            box-shadow: 0 18px 55px rgba(0, 0, 0, 0.22);
            overflow: hidden;
        }
        .reject-popup .modal-header {
            padding: 14px 16px 6px 16px;
        }
        .reject-popup .modal-body {
            padding: 10px 18px 6px 18px;
        }
        .reject-popup .modal-footer {
            padding: 12px 16px 16px 16px;
            justify-content: center;
            gap: 10px;
        }
        .reject-popup .btn {
            min-width: 110px;
            border-radius: 8px;
        }
        #pageLoader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 30000;
        }
        
        #pageLoader .loader-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.65);
        }
        
        #pageLoader .loader-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            color: #377dff;
            font-weight: 500;
        }


    </style>
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-4">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/customer.png')}}" alt="">
                {{\App\CPU\translate('Pending_Customer_List')}}
                <span class="badge badge-soft-dark radius-50">{{ $totalPendingRejected }}</span>
            </h2>
        </div>

        <!-- Tabs for navigation -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link {{ request()->is('admin/customer/list') ? 'active' : '' }}" href="{{ route('admin.customer.list') }}">
                    {{ \App\CPU\translate('All Customers') }}
                </a>
            </li>
            <li class="nav-item">
                @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                    <a class="nav-link {{ request()->is('admin/customer/pending-approval') ? 'active' : '' }}" href="{{ route('admin.customer.pending-approval') }}">
                        {{ \App\CPU\translate('Pending for Approval/Rejected Customers') }}
                    </a>
                @endif
            </li>
        </ul>

        <div class="card">
            <div class="mt-4">
                <!-- Search and Buttons -->
                <form action="{{ route('admin.customer.pending-approval') }}" method="GET">
                    <div class="d-flex justify-content-between mb-3">
                        <!-- Search form for filtering -->
                        <div class="col-sm-8 col-md-6 col-lg-6 d-flex">
                            <!-- Search -->
                            <div class="input-group input-group-merge input-group-custom flex-grow-1">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">
                                        <i class="tio-search"></i>
                                    </div>
                                </div>
                                <input id="datatableSearch_" type="search" name="search" class="form-control"
                                       placeholder="{{\App\CPU\translate('Search by Membership ID, Customer Code, Name')}}"
                                       aria-label="Search orders" value="{{ $search }}">
                                <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                            </div>
                        </div>

                        <!-- Buttons (right side) -->
                        <div class="col-sm-2 col-md-4 col-lg-4 action-buttons d-flex align-items-center">
                            <button type="button" class="btn btn-success mr-2" id="bulkApproveBtn">Approve</button>
                            <button type="button" class="btn btn-danger" id="bulkRejectBtn">Reject</button>
                        </div>
                    </div>
                </form>

                <!-- Table for pending customers -->
                <div class="table-responsive datatable-custom">
                    <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th><input type="checkbox" id="selectAll" /></th>
                                <th>{{ \App\CPU\translate('SL') }}</th>
                                <th>{{ \App\CPU\translate('customer_code') }}</th>
                                <th>{{ \App\CPU\translate('customer_name') }}</th>
                                <th>{{ \App\CPU\translate('membership_ID') }}</th>
                                <th>{{ \App\CPU\translate('contact_info') }}</th>
                                <th>{{ \App\CPU\translate('address') }}</th>
                                <th>{{ \App\CPU\translate('village') }}</th>
                                <th>{{ \App\CPU\translate('status') }}</th>
                                <th>{{ \App\CPU\translate('Credit') }}</th>
                                <th>{{ \App\CPU\translate('Remarks') }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($customers as $key => $customer)
                                <tr class="{{ $customer->approval_status == 2 ? 'rejected-row' : '' }}">
                                    <td><input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" class="customer-checkbox"></td>
                                    <td>{{ $customers->firstItem() + $key }}</td>
                                    <td>{{ $customer->id }}</td>
                                    <td>{{ $customer->f_name }} {{ $customer->l_name }}</td>
                                    <td>{{ $customer->prompt_membership_id }}</td>
                                    <td>{{ $customer->email }}<br>{{ $customer->phone }}</td>
                                    <td>{{ $customer->street_address }}</td>
                                    <td>{{ $customer->village->name ?? 'N/A' }}</td>
                                    <td>{{ $customer->approval_status == 0 ? 'Pending' : ($customer->approval_status == 1 ? 'Approved' : 'Rejected') }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="font-weight-bold text-primary">
                                                ₹{{ number_format($customer->wallet_balance ?? 0, 2) }}
                                            </span>
                                    
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary add-credit-btn"
                                                data-customer-id="{{ $customer->id }}"
                                                data-current-balance="{{ $customer->wallet_balance ?? 0 }}"
                                            >
                                                Add
                                            </button>
                                        </div>
                                    </td>
                                    <td>{{ $customer->rejection_reason ?? 'N/A' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-4">
                    <div class="d-flex justify-content-lg-end">
                        {!! $customers->links() !!}
                    </div>
                </div>
            </div>
        </div>

    </div>


    <!-- Rejection Reason Modal -->
    <div class="modal fade"
         id="rejectModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="rejectModalLabel"
         aria-hidden="true"
         data-backdrop="static"
         data-keyboard="false">

        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content reject-popup">

                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Reject Customers</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form action="{{ route('admin.customer.reject') }}" method="POST" id="rejectForm">
                    @csrf
                    <div class="modal-body">
                        <label for="rejectionReason">Reason For Rejection</label>
                        <input
                            type="text"
                            name="rejection_reason"
                            class="form-control"
                            id="rejectionReason"
                            maxlength="15"
                            required
                        >
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            Close
                        </button>

                        <!-- ✅ Reject button hidden by default, shows only when reason entered -->
                        <button type="submit" class="btn btn-danger" id="rejectSubmitBtn" style="display:none;">
                            Reject
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <!-- Custom Alert / Confirm Modal (Improved) -->
    <div class="modal fade" id="customPopupModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content custom-popup">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title" id="customPopupTitle">Message</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body text-center pt-2">
                    <p id="customPopupMessage" class="mb-0"></p>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary px-4" id="customPopupCancelBtn">
                        Cancel
                    </button>
                    <button type="button" class="btn btn-primary px-4" id="customPopupOkBtn">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Credit Modal -->
    <div class="modal fade"
         id="addCreditModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="addCreditModalLabel"
         aria-hidden="true"
         data-backdrop="static"
         data-keyboard="false">
    
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content reject-popup">
    
                <div class="modal-header">
                    <h5 class="modal-title" id="addCreditModalLabel">
                        Add Credit
                    </h5>
                    <button type="button"
                            class="close"
                            data-dismiss="modal"
                            aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
    
                <div class="modal-body">
    
                    <!-- Hidden values -->
                    <input type="hidden" id="creditCustomerId">
                    <input type="hidden" id="currentBalance">
    
                    <div class="form-group">
                        <label for="creditAmount">
                            Amount
                        </label>
                        <input
                            type="number"
                            id="creditAmount"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            placeholder="Enter amount"
                            required
                        >
                    </div>
                    <div id="creditError" class="text-danger"></div>
    
                    <div class="form-group">
                        <label for="creditReference">
                            Reference
                        </label>
                        <input
                            type="text"
                            id="creditReference"
                            class="form-control"
                            maxlength="100"
                            placeholder="Enter reference"
                            required
                        >
                    </div>
    
                </div>
    
                <div class="modal-footer justify-content-center">
                    <button type="button"
                            class="btn btn-secondary"
                            data-dismiss="modal">
                        Cancel
                    </button>
    
                    <button type="button"
                            class="btn btn-primary"
                            id="creditSubmitBtn">
                        Submit
                    </button>
                </div>
    
            </div>
        </div>
    </div>

    
    <div id="pageLoader" style="display:none;">
        <div class="loader-backdrop"></div>
        <div class="loader-content">
            <div class="spinner-border text-primary" role="status"></div>
            <div class="mt-2">Processing, please wait...</div>
        </div>
    </div>

@endsection

@push('script_2')
<script>
    
    function showPageLoader() {
        $('#pageLoader').fadeIn(150);
    }
    
    function hidePageLoader() {
        $('#pageLoader').fadeOut(150);
    }
    
    $(document).on('click', '.add-credit-btn', function () {
        $('#creditCustomerId').val($(this).data('customer-id'));
        $('#currentBalance').val($(this).data('current-balance'));
        $('#creditAmount').val('');
        $('#creditReference').val('');
        $('#addCreditModal').modal('show');
    });
    
    $('#addCreditModal').on('show.bs.modal', function () {
        $('#creditError').addClass('d-none').text('');
    });
    
    $('#creditSubmitBtn').click(function () {
        let amount = parseFloat($('#creditAmount').val());
        let reference = $('#creditReference').val().trim();
    
        if (!amount || amount <= 0 || !reference) {
            showCustomAlert('Amount and Reference are required', 'Validation');
            return;
        }
    
        showCustomConfirm(
            'Do you want to ADD this amount or REPLACE existing balance?',
            function onAdd() {
                processCredit('add');
            },
            function onReplace() {
                processCredit('replace');
            },
            'Confirm Credit Action',
            'Add',
            'Replace',
            'btn-success'
        );
    });
    
    function processCredit(actionType) {
        let currentBalance = parseFloat($('#currentBalance').val()) || 0;
        let enteredAmount  = parseFloat($('#creditAmount').val()) || 0;
        let finalAmount    = 0;
        let creditReference = $('#creditReference').val() || '';

        if (actionType === 'add') {
            finalAmount = enteredAmount;
        } else {
            // REPLACE
            if (enteredAmount < currentBalance) {
                $('#creditError')
                    .removeClass('d-none')
                    .text('Replacement amount cannot be less than existing balance');
            
                return;
            }
    
            finalAmount = enteredAmount - currentBalance;
        }
    
        if (finalAmount <= 0) {
            showCustomAlert('No credit change required', 'Validation');
            return;
        }
    
        showPageLoader();
    
        $.ajax({
            url: "{{ route('admin.customer.wallet.add-fund') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                customer_id: $('#creditCustomerId').val(),
                amount: finalAmount,
                referance: creditReference
            },
            success: function () {
                $('#addCreditModal').modal('hide');
                showCustomAlert('Credit updated successfully', 'Success');
                setTimeout(() => location.reload(), 700);
            },
            error: function () {
                showCustomAlert('Something went wrong', 'Error');
            },
            complete: function () {
                hidePageLoader();
            }
        });
    }



    
    // Ensure backdrop is enabled (some admin templates override it)
    if ($.fn.modal && $.fn.modal.Constructor && $.fn.modal.Constructor.DEFAULTS) {
        $.fn.modal.Constructor.DEFAULTS.backdrop = true;
    }

    // Autofocus the reject input when modal opens (helps typing immediately)
    $('#rejectModal').on('shown.bs.modal', function () {
        $('#rejectionReason').trigger('focus');

        // ✅ clear and hide reject button whenever modal opens
        $('#rejectionReason').val('');
        $('#rejectSubmitBtn').hide();
    });

    // ✅ Show/Hide Reject button based on reason text
    $(document).on('input', '#rejectionReason', function () {
        var val = ($(this).val() || '').trim();
        if (val.length > 0) {
            $('#rejectSubmitBtn').show();
        } else {
            $('#rejectSubmitBtn').hide();
        }
    });

    // ---------- Custom Popup Helpers (Alert + Confirm) ----------
    function showCustomAlert(message, title = 'Message', okText = 'OK') {
        $('#customPopupTitle').text(title);
        $('#customPopupMessage').html(message);

        // Alert: Only OK button
        $('#customPopupCancelBtn').hide();
        $('#customPopupOkBtn').text(okText)
            .removeClass('btn-success btn-danger btn-secondary btn--primary')
            .addClass('btn-primary');

        $('#customPopupModal').modal({
            backdrop: true,
            keyboard: true
        });

        $('#customPopupOkBtn').off('click').on('click', function() {
            $('#customPopupModal').modal('hide');
        });
    }

    function showCustomConfirm(message, onYes, onNo, title = 'Confirm', yesText = 'Yes', noText = 'No', yesBtnClass = 'btn-success') {
        $('#customPopupTitle').text(title);
        $('#customPopupMessage').html(message);

        // Confirm: show Cancel + OK
        $('#customPopupCancelBtn').show().text(noText);
        $('#customPopupOkBtn').text(yesText)
            .removeClass('btn-primary btn-success btn-danger btn-secondary btn--primary')
            .addClass(yesBtnClass);

        $('#customPopupModal').modal({
            backdrop: true,
            keyboard: true
        });

        $('#customPopupOkBtn').off('click').on('click', function() {
            $('#customPopupModal').modal('hide');
            if (typeof onYes === 'function') onYes();
        });

        $('#customPopupCancelBtn').off('click').on('click', function() {
            $('#customPopupModal').modal('hide');
            if (typeof onNo === 'function') onNo();
        });
    }

    // Select/Deselect all checkboxes
    $('#selectAll').change(function() {
        $('.customer-checkbox').prop('checked', this.checked);
    });

    // Bulk approve - Custom confirmation popup (no logic change)
    $('#bulkApproveBtn').click(function() {
        var selectedIds = [];
        $('.customer-checkbox:checked').each(function() {
            let row = $(this).closest('tr');
            let credit = parseFloat(row.find('.credit-amount').val()) || 0;
            creditError = false;
            if (credit <= 0) {
                creditError = true;
            }
            selectedIds.push($(this).val());
        });
        if (selectedIds.length === 0) {
            showCustomAlert('Please select customers to approve', 'Validation');
            return;
        }
    
        if (creditError) {
            showCustomAlert(
                'Credit limit must be added before approving customers',
                'Validation'
            );
            return;
        }
        if (selectedIds.length > 0) {
            showCustomConfirm(
                'Are you sure you want to approve the selected customers?',
                function onYes() {
                    $.ajax({
                        url: "{{ route('admin.customer.approve') }}",
                        method: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            customer_ids: selectedIds
                        },
                        success: function(response) {
                            if (response.message) {
                                showCustomAlert(response.message, 'Success');
                                setTimeout(function(){ location.reload(); }, 700);
                            } else {
                                showCustomAlert('Unexpected response from the server', 'Error');
                            }
                        },
                        error: function(xhr) {
                            var errorMessage = xhr.responseJSON && xhr.responseJSON.message
                                ? xhr.responseJSON.message
                                : 'Something went wrong.';
                            showCustomAlert(errorMessage, 'Error');
                        }
                    });
                },
                function onNo() {
                    // do nothing
                },
                'Approve Customers',
                'Approve',
                'Cancel',
                'btn-success'
            );
        } else {
            showCustomAlert('Please select customers to approve', 'Validation');
        }
    });

    // Bulk reject - Collect rejection reason and send
    $('#bulkRejectBtn').click(function() {
        var selectedIds = [];
        $('.customer-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if (selectedIds.length > 0) {
            // open with static backdrop to prevent accidental close
            $('#rejectModal').modal({
                backdrop: 'static',
                keyboard: false,
                focus: true
            });
        } else {
            showCustomAlert('Please select customers to reject', 'Validation');
        }
    });

    // Bulk reject - Collect rejection reason and send
    $('#rejectForm').submit(function(e) {
        e.preventDefault();

        var selectedIds = [];
        $('.customer-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });

        var rejectionReason = $('#rejectionReason').val();

        if (selectedIds.length > 0 && rejectionReason) {
            $.ajax({
                url: "{{ route('admin.customer.reject') }}",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    customer_ids: selectedIds,
                    rejection_reason: rejectionReason
                },
                success: function(response) {
                    // FIX: close reject modal first (prevents modal stacking/backdrop fight)
                    $('#rejectModal').modal('hide');

                    if (response.message) {
                        showCustomAlert(response.message, 'Success');
                        setTimeout(function(){ location.reload(); }, 700);
                    } else {
                        setTimeout(function(){ location.reload(); }, 300);
                    }
                },
                error: function(xhr) {
                    // FIX: close reject modal first (optional but helps)
                    $('#rejectModal').modal('hide');

                    var errorMessage = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Something went wrong.';
                    showCustomAlert(errorMessage, 'Error');
                }
            });
        } else {
            showCustomAlert('Please select customers to reject and provide a rejection reason', 'Validation');
        }
    });
</script>
@endpush
