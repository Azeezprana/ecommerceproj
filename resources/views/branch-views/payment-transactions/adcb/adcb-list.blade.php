@extends('layouts.back-end.app-branch')
@section('title', \App\CPU\translate('ADCB Payment Transactions'))

@push('css_or_js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <h2 class="h1 mb-0 d-flex align-items-center gap-2">
            <img width="20" src="{{asset('/public/assets/back-end/img/my-bank-info.png')}}" alt="">
            {{\App\CPU\translate('ADCB')}} {{\App\CPU\translate('Payment')}} {{\App\CPU\translate('Transactions')}}
        </h2>
    </div>
    <!-- End Page Title -->
    @include('branch-views.payment-transactions.adcb.adcd-inline-menu')
    
    <div class="card mb-3">
        <div class="card-body">
            <div class="media align-items-center gap-3">
                <div class="avatar avatar-xl">
                    <img class="avatar-img" src="{{ asset('public/assets/back-end') }}/svg/illustrations/order.png"
                        alt="Image Description">
                </div>
                <div class="media-body">
                    <div class="row align-items-center">
                        <div class="col-md mb-1 mb-md-0 d-block"
                            style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                            <div>
                                <h1 class="page-header-title">{{ \App\CPU\translate('ADCB ') }}{{ \App\CPU\translate('Payment ') }}
                                    {{ \App\CPU\translate('Transactions Report') }} {{ \App\CPU\translate('Overview') }}</h1>
                            </div>

                            <div class="row align-items-center">
                                <div class="d-flex col-auto">
                                    <h5 class="text-muted {{ Session::get('direction') === 'rtl' ? 'ml-1' : 'mr-1' }}">
                                        {{ \App\CPU\translate('Admin') }}
                                        :</h5>
                                    <h5 class="text-muted">{{ auth('branch')->user()->name }}</h5>
                                </div>


                            </div>
                        </div>

                        <div class="col-lg-auto">
                            <div class="d-flex">
                                <a class="btn btn-icon btn--primary rounded-circle"
                                    href="{{ route('branch.dashboard') }}">
                                    <i class="tio-home-outlined"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-lg-12">
            <div class="card mb-3">
                <div class="card-body">
                    <form action="{{ route('branch.payment-transaction.adcb-index') }}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-2 d-flex">
                                    <label for="exampleInputEmail1"
                                        class="title-color">{{ \App\CPU\translate('Show data by date range') }}</label>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <select class="js-example-basic-multiple js-states js-example-responsive form-control"
                                    name="type" id="type">
                                    <option value="0" selected disabled>---{{ \App\CPU\translate('Select') }}---
                                    </option>
                                    <option value="all" {{ $type == 'all' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('all') }}
                                    </option>
                                    <option value="R"
                                        {{ $type == 'R' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('refunded')}}
                                    </option>
                                    <option value="Y"
                                        {{ $type == 'Y' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('success')}}
                                    </option>
                                    <option value="N"
                                        {{ $type == 'N' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('failed')}}
                                    </option>
                                    <option value="RF"
                                        {{ $type == 'RF' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Refund_Failed')}}
                                    </option>
                                </select>
                            </div>
                            
                            <div class="col-sm-6 col-lg-3">
                                <div class="mb-3">
                                    <input type="date" value="{{ $from }}" name="from" id="from_date"
                                        class="form-control" required>

                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <div class="mb-3">
                                    <input type="date" name="to" value="{{ $to }}" id="to_date"
                                        class="form-control" required>

                                </div>
                            </div>
                            <div class="col-lg-2">
                                <div class="mb-3">
                                    <button type="submit"
                                        class="btn btn--primary btn-block">{{ \App\CPU\translate('Show') }}</button>
                                </div>
                            </div>
                             
                            
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="card mb-3">
                <div class="card-body">
                    
                    
                    <!-- Data Table Top -->
                    <div class="px-3 py-4">
                        <div class="row g-2 flex-grow-1">
                            <div class="col-sm-8 col-md-6 col-lg-4">
                                <!-- Search -->
                                <form action="{{ url()->current() }}" method="GET">
                                    <div class="input-group input-group-custom input-group-merge">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text">
                                                <i class="tio-search"></i>
                                            </div>
                                        </div>
                                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                                            placeholder="{{ \App\CPU\translate('Search_by_transaction_id')}}" aria-label="Search by ID or name" value="{{ $search }}">
                                        <button type="submit" class="btn btn--primary input-group-text">{{ \App\CPU\translate('Search')}}</button>
                                    </div>
                                </form>
                                <!-- End Search -->
                            </div>
                            <div class="col-sm-4 col-md-6 col-lg-8 d-flex justify-content-end">
                                <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                                    <i class="tio-download-to"></i>
                                    {{\App\CPU\translate('export')}}
                                    <i class="tio-chevron-down"></i>
                                </button>

                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="{{ route('branch.payment-transaction.adcb-export-excel', ['from' => $from, 'to' => $to, 'type' => $type, 'search' => $search]) }}">
                                        <img width="14" src="{{ asset('/public/assets/back-end/img/excel.png') }}">Excel</a></li>
                                </ul>
                            </div>
                        </div>
                        <!-- End Row -->
                    </div>
                    
                    <!-- Table -->
                    <div class="table-responsive datatable-custom">
                        <table
                                class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                                style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                            <thead class="thead-light thead-50 text-capitalize">
                                <tr>
                                    <th class="">{{ \App\CPU\translate('SL') }}</th>
                                    <th>{{ \App\CPU\translate('Details') }}</th>
                                    <th>{{ \App\CPU\translate('transaction_id') }}</th>
                                    <th>{{ \App\CPU\translate('TXN_order_id') }}</th>
                                    <th>{{ \App\CPU\translate('order_id') }}</th>
                                    <th>{{ \App\CPU\translate('date') }}</th>
                                    <th>{{ \App\CPU\translate('order_amount') }}</th>
                                    <th>{{ \App\CPU\translate('payment_status') }}</th>
                                    <th>{{\App\CPU\translate('customer_name')}}</th>
                                    <th>{{\App\CPU\translate('contact_info')}}</th>
                                    <th>{{ \App\CPU\translate('Refund') }}</th>
                                      <th>API Transaction Id</th>  
                                     <th>Approval Code</th>
                                      <th>Card</th>

                                    
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($adcb_transactions as $key => $detail)
                                <tr>
                                    <td>
                                        {{ $adcb_transactions->firstItem() + $key }}
                                    </td>
                                    <td>
                                        <button class="btn btn-primary fetchOrderDetailsBtn" data-order-id="{{ $detail->order_id }}">
                                            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                            <span class="button-text">View Details</span>
                                        </button>
                
                                    </td>
                                    <td>
                                        {{ $detail->transaction_ref ?? '' }}
                                    </td>
                                    <td>
                                        {{ $detail->order_id ?? "" }}
                                    </td>
                                    <td >
                                        @if(isset($detail->order_order_id))
                                        <a class="title-color" href="{{route('branch.orders.details',['id'=>$detail->order_order_id])}}">{{$detail->order_order_id}}</a>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ date('d M Y',strtotime($detail->created_at))}},</div>
                                        <div>{{ date("h:i A",strtotime($detail->created_at)) }}</div>
                                    </td>
                                    <td>
                                        {{ \App\CPU\Helpers::set_symbol($detail->order_amount) }}
                                    </td>
                                    <td>
                                        @if($detail->transaction_status == 'Y')
                                            <span class="badge badge-soft-success"> {{ \App\CPU\translate('Success') }}</span>
                                        @elseif($detail->transaction_status == 'N')
                                            <span class="badge badge-soft-danger"> {{ \App\CPU\translate('Failed') }}</span>
                                        @elseif($detail->transaction_status == 'RF')
                                            <span class="badge badge-soft-danger"> {{ \App\CPU\translate('Refund_Failed') }}</span>
                                        @else
                                            <span class="badge badge-soft-warning"> {{ \App\CPU\translate('Refund') }}</span>
                                        @endif
                                    </td>
                                    @if($detail->customer)
                                    <td>
                                        <a href="{{route('branch.customer.view',[$detail->customer['id']])}}"
                                           class="title-color hover-c1 d-flex align-items-center gap-10">
                                            <img src="{{asset('storage/app/public/profile')}}/{{$detail->customer->image}}"
                                                 onerror="this.src='{{asset('public/assets/back-end/img/160x160/img1.jpg')}}'"
                                                 class="rounded-circle" alt="" width="40">
                                            {{ \Illuminate\Support\Str::limit(($detail->customer['f_name'] ?? '') . ' ' . ($detail->customer['l_name'] ?? ''), 20) }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="mb-1">
                                            <strong><a class="title-color hover-c1" href="mailto:{{$detail->customer->email}}">{{$detail->customer->email}}</a></strong>
        
                                        </div>
                                        <a class="title-color hover-c1" href="tel:{{$detail->customer->phone}}">{{$detail->customer->phone}}</a>
        
                                    </td>
                                    @endif
                                    <td>
                                        @if($detail->transaction_status == 'Y' || $detail->transaction_ref == '100000327')
                                        <button class="btn btn-primary fetchRefundDetailsBtn" data-order-id="{{ $detail->order_id }}">
                                            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                            <span class="button-text">Refund</span>
                                        </button>
                                        @endif
                                    </td>
                                     <td>
                                        {{ $detail->apiTransactionId ?? "" }}
                                    </td>
                                     <td>
                                        {{ $detail->ApprovalCode ?? "" }}
                                    </td>
                                     <td>
                                        {{ $detail->CardNo ?? "" }}
                                    </td>

                                    
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <!-- End Table -->
                    <div class="table-responsive mt-4">
                        <div class="d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {!! $adcb_transactions->links() !!}
                
                        </div>
                    </div>
                    <!-- End Pagination -->
                    @if (count($adcb_transactions) === 0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-120px" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg"
                                alt="Image Description">
                            <p class="mb-0">{{ \App\CPU\translate('No data to show')}}</p>
                        </div>
                    @endif
                    <!-- Table -->
                </div>
            </div>
        </div>
    </div>
    
</div>



<!-- Bootstrap Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="orderDetailsModalLabel">{{ \App\CPU\translate('Transaction Details')}}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="orderDetailsContent">
          <!-- Order details will be inserted here dynamically -->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ \App\CPU\translate('Close')}}</button>
      </div>
    </div>
  </div>
</div>


<!-- Bootstrap Modal -->

<div class="modal fade" id="refundDetailsModal" tabindex="-1" aria-labelledby="refundDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-md"> <!-- Changed from modal-sm to modal-md -->
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="refundDetailsModalLabel">{{ \App\CPU\translate('Refund Amount')}}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="refundForm" action="{{ route('branch.payment-transaction.refund-callback') }}" method="post">
       @csrf
      <div class="modal-body">
        <div id="refundDetailsContent">       
            <input type="hidden" name="order_id" id="order_id">
            <div class="form-group">
                <label for="refund_amount">{{\App\CPU\translate('refund_amount')}} <small class="text-primary">*</small></label>
                <input class="form-control w-100" id="refund_amount" value="{{ old('refund_amount') }}" type="number" min="1" step="0.01" name="refund_amount" required>
                <div class="invalid-feedback">{{\App\CPU\translate('Please enter a valid refund amount')}}!</div>
            </div> 
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ \App\CPU\translate('Close')}}</button>
        <button type="submit" class="btn btn-primary">{{ \App\CPU\translate('Submit Refund')}}</button>
      </div>
      </form>
    </div>
  </div>
</div>




@endsection

@push('script')

<script>
$(document).ready(function() {
   $(document).on('click', '.fetchRefundDetailsBtn', function() {
        let $btn = $(this);
        let orderId = $btn.data('order-id');
    
        if (!orderId) {
            alert("Order ID is required!");
            return;
        }
    
        // Assign the order ID to the hidden input field
        $('#order_id').val(orderId);
    
        // Show loading spinner and disable button
        $btn.find('.spinner-border').removeClass('d-none');
        $btn.find('.button-text').text('Loading...');
        $btn.prop('disabled', true);
    
        // Show the modal
        $('#refundDetailsModal').modal('show');
    
        // Simulate API call delay
        setTimeout(function () {
            $btn.find('.spinner-border').addClass('d-none');
            $btn.find('.button-text').text('Refund');
            $btn.prop('disabled', false);
        }, 1000);
    });

    $(document).on('click', '.fetchOrderDetailsBtn', function() {
        debugger;
        let $btn = $(this); // Get the clicked button
        let orderId = $btn.data('order-id');

        if (!orderId) {
            alert("Order ID is required!");
            return;
        }

        // Show loading spinner and disable button
        $btn.find('.spinner-border').removeClass('d-none');
        $btn.find('.button-text').text('Loading...');
        $btn.prop('disabled', true);

        $.ajax({
            url: "{{ url('/') }}/branch/payment-transaction/adcb-get-order-details/" + orderId,
            type: "GET",
            dataType: "json",
            success: function(response) {
                debugger;
                let orderDetailsHTML = '';

                if (response.error) {
                    orderDetailsHTML = `<p class="text-danger">${response.error}</p>`;
                } else {
                    orderDetailsHTML = `
                        <h5>Order ID: ${response.orderId}</h5>
                        <p><strong>Client Request ID:</strong> ${response.clientRequestId}</p>
                        <p><strong>API Trace ID:</strong> ${response.apiTraceId}</p>
                        <hr>
                        
                        <h4>Billing Information</h4>
                        <p><strong>Name:</strong> ${response.billing?.name || "N/A"}</p>
                        <p><strong>Mobile:</strong> ${response.billing?.contact?.mobilePhone || "N/A"}</p>
                        <p><strong>Email:</strong> ${response.billing?.contact?.email || "N/A"}</p>
                        <hr>
                        
                        <h4>Address Inforamtion</h4>
                        <p><strong>Address:</strong> ${response.billing?.address?.address1 || "N/A"}</p>
                        <p><strong>City:</strong> ${response.billing?.address?.city || "N/A"}</p>
                        <p><strong>Postal Code:</strong> ${response.billing?.address?.postalCode || "N/A"}</p>
                        <p><strong>Country:</strong> ${response.billing?.address?.country || "N/A"}</p>
                        <hr>
                        
                        <h5>Transactions</h5>
                    `;

                    if (response.transactions && response.transactions.length > 0) {
                        response.transactions.forEach((transaction, index) => {
                            orderDetailsHTML += `
                                <div class="card mb-3">
                                    <div class="card-header bg-danger text-white">
                                        Transaction #${index + 1} - ${transaction.transactionState || "N/A"} - Approval Code: ${transaction.approvalCode || "N/A"}
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Transaction ID:</strong> ${transaction.ipgTransactionId || "N/A"}</p>
                                        <p><strong>Transaction Type:</strong> ${transaction.transactionType || "N/A"}</p>
                                        <p><strong>Card Brand:</strong> ${transaction.paymentMethodDetails?.paymentMethodBrand || "N/A"} - **** ${transaction.paymentToken?.last4 || "N/A"}</p>
                                        <p><strong>Country:</strong> ${transaction.country || "N/A"}</p>
                                        <p><strong>Terminal ID:</strong> ${transaction.terminalId || "N/A"}</p>
                                        <p><strong>Merchant ID:</strong> ${transaction.merchantId || "N/A"}</p>
                                        <p><strong>Amount:</strong> ${transaction.transactionAmount?.total || "N/A"} ${transaction.transactionAmount?.currency || ""}</p>
                                        <p><strong>Approval Code:</strong> ${transaction.approvalCode || "N/A"}</p>
                                        <p><strong>Transaction Time:</strong> ${transaction.transactionTime ? new Date(transaction.transactionTime * 1000).toLocaleString() : "N/A"}</p>
                                        <p><strong>Scheme Transaction ID:</strong> ${transaction.schemeTransactionId || "N/A"}</p>
                    
                                        <h5>Processor Details</h5>
                                        <p><strong>Reference Number:</strong> ${transaction.processor?.referenceNumber || "N/A"}</p>
                                        <p><strong>Authorization Code:</strong> ${transaction.processor?.authorizationCode || "N/A"}</p>
                                        <p><strong>Response Code:</strong> ${transaction.processor?.responseCode || "N/A"}</p>
                                        <p><strong>Response Message:</strong> ${transaction.processor?.responseMessage || "N/A"}</p>
                    
                                        <h5>AVS Response</h5>
                                        <p><strong>Street Match:</strong> ${transaction.processor?.avsResponse?.streetMatch || "N/A"}</p>
                                        <p><strong>Postal Code Match:</strong> ${transaction.processor?.avsResponse?.postalCodeMatch || "N/A"}</p>
                    
                                        <h5>Additional Details</h5>
                                        <p><strong>Invoice Number:</strong> ${transaction.additionalDetails?.invoiceNumber || "N/A"}</p>
                                    </div>
                                </div>
                            `;
                        });
                    } else {
                        orderDetailsHTML += `<p class="text-danger">No transactions found.</p>`;
                    }
                }

                $('#orderDetailsContent').html(orderDetailsHTML);
                $('#orderDetailsModal').modal('show');
            },
            error: function(xhr) {
                let errorMessage = "An error occurred!";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                $('#orderDetailsContent').html(`<p class="text-danger">${errorMessage}</p>`);
                
                $('#orderDetailsModal').modal('show');
            },
            complete: function() {
                // Hide loading spinner and enable button
                $btn.find('.spinner-border').addClass('d-none');
                $btn.find('.button-text').text('View Details');
                $btn.prop('disabled', false);
            }
        });
    });
});


$('#refundForm').on('submit', function(e) {
    let refundAmount = $('#refund_amount').val();

    if (!refundAmount || refundAmount <= 0) {
        $('#refund_amount').addClass('is-invalid');
        e.preventDefault(); // Prevent form submission
    } else {
        $('#refund_amount').removeClass('is-invalid');
    }
});
</script>


@endpush