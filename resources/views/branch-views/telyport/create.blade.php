@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Telyport Order'))
@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
@section('content')
<div class="content container-fluid">
    <div class="mb-3">
        <h2 class="h1 mb-0">{{ \App\CPU\translate('Create Telyport Order') }}</h2>
    </div>

    <div class="card">
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
        
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
        
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                           <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form action="{{ route('branch.telyport.create') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row">

                    {{-- Order --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Order</label>
                            <select name="order_id" class="form-control" required>
                                <option value="">-- Select Order --</option>
                                @foreach($orders as $order)
                                    @php($addr = json_decode($order->shipping_address_data))
                                    <option value="{{ $order->id }}">#{{ $order->id }} - {{ $addr->contact_person_name ?? 'Customer' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Package Size --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Package Size</label>
                            <select name="package_size" class="form-control" required>
                                <option value="X-Small">X-Small</option>
                                <option value="Small">Small</option>
                                <option value="Medium">Medium</option>
                                <option value="Large">Large</option>
                                <option value="X-Large">X-Large</option>
                                <option value="XX-Large">XX-Large</option>
                                <option value="Quarter-truck-load">Quarter Truck Load</option>
                                <option value="Half-truck-load">Half Truck Load</option>
                                <option value="Full-truck-load">Full Truck Load</option>
                            </select>
                        </div>
                    </div>

                    {{-- Dimensions --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Package Dimensions (LxWxH)</label>
                            <input type="text" name="dimensions" class="form-control" value="20x20x20" required>
                        </div>
                    </div>

                    {{-- Item Types --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Item Types</label>
                            <select name="itemTypes[]" class="js-example-basic-multiple js-states js-example-responsive form-control" multiple required>
                                <option value="Documents">Documents</option>
                                <option value="Food">Food</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>
                    </div>

                    {{-- Number of Items --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Number of Items</label>
                            <input type="number" name="no_of_items" class="form-control" value="1" min="1" required>
                        </div>
                    </div>

                    {{-- Is Fragile --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Is Fragile</label>
                            <select name="isFragile" class="form-control" required>
                                <option value="false">No</option>
                                <option value="true">Yes</option>
                            </select>
                        </div>
                    </div>

                    {{-- Is Secure --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Is Secure</label>
                            <select name="isSecure" class="form-control" required>
                                <option value="false">No</option>
                                <option value="true">Yes</option>
                            </select>
                        </div>
                    </div>

                    {{-- Package Message --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Package Message</label>
                            <input type="text" name="message" class="form-control" placeholder="e.g., Auto booked order">
                        </div>
                    </div>

                    {{-- Instructions --}}
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Instructions</label>
                            <textarea name="instructions" class="form-control" rows="3" placeholder="Any additional delivery instructions..."></textarea>
                        </div>
                    </div>

                    {{-- Urgency Level --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Urgency</label>
                            <select name="urgency_level" class="form-control" required>
                                <option value="NOW">Now</option>
                                <option value="RUSH">Rush</option>
                                <option value="XPRESS">Xpress</option>
                                <option value="SAMEDAY">Same Day</option>
                                <option value="STANDARD">Standard</option>
                            </select>
                        </div>
                    </div>

                    {{-- Direction --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Direction</label>
                            <select name="direction" class="form-control" required>
                                <option value="SEND">Send</option>
                                <option value="RECEIVE">Receive</option>
                            </select>
                        </div>
                    </div>

                    {{-- isReadyToShip --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Is Ready To Ship?</label>
                            <select name="isReadyToShip" class="form-control" required>
                                <option value="true">Yes</option>
                                <option value="false">No</option>
                            </select>
                        </div>
                    </div>

                    {{-- Disable OTP Sender --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Disable OTP for Sender</label>
                            <select name="otp_disable_sender" class="form-control">
                                <option value="false">No</option>
                                <option value="true">Yes</option>
                            </select>
                        </div>
                    </div>

                    {{-- Disable OTP Receiver --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Disable OTP for Receiver</label>
                            <select name="otp_disable_receiver" class="form-control">
                                <option value="false">No</option>
                                <option value="true">Yes</option>
                            </select>
                        </div>
                    </div>

                    {{-- Ignore Phone Check Receiver --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Ignore Phone Check (Receiver)</label>
                            <select name="ignore_receiver_check" class="form-control">
                                <option value="false">No</option>
                                <option value="true">Yes</option>
                            </select>
                        </div>
                    </div>

                    {{-- Ignore Phone Check Sender --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Ignore Phone Check (Sender)</label>
                            <select name="ignore_sender_check" class="form-control">
                                <option value="false">No</option>
                                <option value="true">Yes</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="scheduled_datetime">Scheduled Delivery Time</label>
                            <input type="datetime-local" class="form-control" name="scheduled_datetime" id="scheduled_datetime">
                        </div>
                    </div>

                    {{-- Submit --}}
                    <div class="col-12 mt-3">
                        <button type="submit" class="btn btn-primary">Create Telyport Order</button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('script')
<script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
<script>
    $(".js-example-theme-single").select2({
        theme: "classic"
    });

    $(".js-example-responsive").select2({
        width: 'resolve'
    });
</script>
@endpush