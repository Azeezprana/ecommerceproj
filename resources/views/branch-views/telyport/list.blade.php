@extends('layouts.back-end.app-branch')
@push('css_or_js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@endpush

@section('title', 'Telyport Orders')

@section('content')
<div class="content container-fluid">
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{asset('/public/assets/back-end/img/delivery.png')}}" alt="">
            Telyport Orders
            <span class="badge badge-soft-dark radius-50">{{ $order_list->total() }}</span>
        </h2>
    </div>

    <div class="card">
        <div class="p-3">
            <div class="row justify-content-between align-items-center">
                <div class="col-12 col-md-4">
                    <form action="{{ url()->current() }}" method="GET">
                        <div class="input-group input-group-merge input-group-custom">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="tio-search"></i>
                                </div>
                            </div>
                            <input type="search" name="search" class="form-control"
                                placeholder="Search by order ID, name, phone" value="{{ $search }}">
                            <button type="submit" class="btn btn--primary">Search</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Table -->
        <div class="table-responsive datatable-custom">
            <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                <thead class="thead-light thead-50 text-capitalize">
                    <tr>
                        <th>SL</th>
                        <th>Order ID</th>
                        <th>Business Order ID</th>
                        <th>Telyport Order ID</th>
                        <th>Order Date</th>
                        <th>Delivery Date</th>
                        <th>Customer Info</th>
                        <th>Pickup Address</th>
                        <th>Delivery Address</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($order_list as $key => $order)
                    <tr>
                        <td>{{ $order_list->firstItem() + $key }}</td>
                        <td>{{ $order->nrtc_order_id }}</td>
                        <td>{{ $order->business_order_id }}</td>
                        <td>{{ $order->telyport_order_id }}</td>
                        <td>{{ $order->order_date ? $order->order_date->format('d M Y, h:iA') : '-' }}</td>
                        <td>{{ $order->delivery_date ? $order->delivery_date->format('d M Y, h:iA') : '-' }}</td>
                        <td>
                            <div>{{ $order->customer_name }}</div>
                            <div>
                                <a href="tel:{{ $order->customer_phone }}">{{ $order->customer_phone }}</a>
                            </div>
                        </td>
                        <td>{{ $order->pickup_address }}</td>
                        <td>{{ $order->customer_address }}</td>
                        <td>
                            <span class="badge badge-soft-primary">{{ ucfirst($order->telyport_status) }}</span>
                        </td>
                        <td class="text-center">
                            <button 
                                class="btn btn-outline--primary btn-sm btn-order-details" 
                                data-url="{{ route('branch.telyport.details', ['id' => $order->id]) }}"
                                title="View Telyport Order Details"
                                type="button"
                            >
                                <i class="tio-invisible"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="table-responsive mt-4">
            <div class="px-4 d-flex justify-content-lg-end">
                {!! $order_list->links() !!}
            </div>
        </div>

        @if($order_list->count() == 0)
            <div class="text-center p-4">
                <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                <p class="mb-0">No data to show</p>
            </div>
        @endif
    </div>
</div>

<div class="modal fade" id="orderDetailsModal" tabindex="-1" role="dialog" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="orderDetailsModalLabel">Telyport Order Details</h5>
        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="text-center my-2">
            <span class="spinner-border spinner-border-sm d-none" id="orderDetailsLoading"></span>
        </div>
        <div id="orderDetailsContent"></div>
      </div>
    </div>
  </div>
</div>

@endsection

@push('script')
<script>
$(document).ready(function() {
    $('.btn-order-details').on('click', function () {
        let url = $(this).data('url');
        $('#orderDetailsContent').html(''); // Clear content
        $('#orderDetailsLoading').removeClass('d-none'); // Show spinner
        $('#orderDetailsModal').modal('show');
        
        $.get(url)
            .done(function(response) {
                $('#orderDetailsLoading').addClass('d-none');
                if(response.status === 'success') {
                    $('#orderDetailsContent').html(renderOrderHtml(response.data));
                } else {
                    $('#orderDetailsContent').html('<div class="alert alert-danger">' + (response.message || 'Error loading order details') + '</div>');
                }
            })
            .fail(function(xhr) {
                $('#orderDetailsLoading').addClass('d-none');
                $('#orderDetailsContent').html('<div class="alert alert-danger">Unable to fetch details.</div>');
            });
    });

    // Example render function (customize as per your API structure)
    function renderOrderHtml(data) {
        if (!data || !data.orderID) {
            return '<div class="alert alert-warning">No detailed data received.</div>';
        }
        return `
            <table class="table table-bordered">
                <tr><th>Order ID</th><td>${data.orderID}</td></tr>
                <tr><th>Status</th><td>${data.orderStatus || '-'}</td></tr>
                <tr><th>Tracking ID</th><td>${data.trackingID || '-'}</td></tr>
                <tr><th>Tracking Link</th><td>${data.trackingLink ? `<a href="${data.trackingLink}" target="_blank">Track Order</a>` : '-'}</td></tr>
                <tr><th>Created At</th><td>${data.createdTimestamp ? new Date(data.createdTimestamp * 1000).toLocaleString() : '-'}</td></tr>
                <tr><th>Pickup Address</th><td>${data.pickLocation ? formatAddress(data.pickLocation) : '-'}</td></tr>
                <tr><th>Dropoff Address</th><td>${data.dropLocation ? formatAddress(data.dropLocation) : '-'}</td></tr>
            </table>
        `;
    }
    // Helper for address object
    function formatAddress(addr) {
        if (!addr) return '-';
        return [addr.address, addr.house_no, addr.landmark, addr.pincode].filter(Boolean).join(', ');
    }
});
</script>
@endpush