<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">{{\App\CPU\translate('Ready to Leave')}}?</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">{{\App\CPU\translate('Select "Logout" below if you are ready to end your current session')}}.</div>
            <div class="modal-footer">
                <form action="{{route('admin.auth.logout')}}" method="post">
                    @csrf
                    <button class="btn btn-danger" type="button" data-dismiss="modal">{{\App\CPU\translate('Cancel')}}</button>
                    <button class="btn btn--primary" type="submit">{{\App\CPU\translate('Logout')}}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="popup-modal">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <center>
                            <h2 class="__color-8a8a8a">
                                <i class="tio-shopping-cart-outlined"></i> You have new order, Check Please.
                            </h2>
                            <hr>
                            <button onclick="check_order()" class="btn btn--primary">Ok, let me check</button>
                        </center>
                    </div>
                     <div class="col-12" style="text-align: right;">
                        <button onclick="closePopup()" class="btn btn-secondary" style="margin-left: 10px; background-color: orange; color: white;">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal" id="popup-customer-modal">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <center>
                            <h2 class="__color-8a8a8a">
                                <i class="tio-shopping-cart-outlined"></i> New Customer on boarded, Check Please.
                            </h2>
                            <hr>
                            <button onclick="check_customer()" class="btn btn--primary">Ok, let me check</button>
                        </center>
                    </div>
                     <div class="col-12" style="text-align: right;">
                        <button onclick="closeCustomerPopup()" class="btn btn-secondary" style="margin-left: 10px; background-color: orange; color: white;">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<div class="modal" id="popup-support-modal">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <center>
                            <h2 class="__color-8a8a8a">
                                <i class="tio-shopping-cart-outlined"></i> Customer has raised a new ticket.
                            </h2>
                            <hr>
                            <button onclick="support_ticket()" class="btn btn--primary">Ok, let me check</button>
                        </center>
                    </div>
                    <div class="col-12" style="text-align: right;">
                        <button onclick="closeSupportPopup()" class="btn btn-secondary" style="margin-left: 10px; background-color: orange; color: white;">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


@php($cancellation_reasons = App\Model\CancellationReason::active()->where(['type'=>'customer'])->get())
<!-- Modal -->
<div class="modal fade" id="cancellationReasonModel" tabindex="-1" aria-labelledby="cancellationReasonModelLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancellationReasonModelLabel">{{translate('Cancel Action')}}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.orders.cancel-reason') }}" method="POST">
            @csrf
            <div class="modal-body">
                <p>{{translate('Are you sure you want to cancel this action')}}?</p>
                    <input type="hidden" name="id" id="current_cancel_order_id">
                    <input type="hidden" name="order_status" id="current_cancel_order_status">
                     <div class="col-md-12 col-lg-12 form-group">
                         <label for="reason" class="title-color font-weight-medium d-flex">{{ \App\CPU\translate('Cancellation Reasons') }}</label>
                         <select
                            class="form-control select_picker select2"
                            onchange="change_cancellation_reason(this.value)"
                            name="reason"
                            required>
                           
                            @foreach ($cancellation_reasons as $cancellation_reason)
                                <option value="{{ $cancellation_reason->id }}">
                                    {{ $cancellation_reason->reason }}
                                </option>
                            @endforeach
                            <option value="0">
                                {{ \App\CPU\translate('other') }}
                            </option>
                        </select>
                     </div>
                     <div class="col-md-12 col-lg-12 form-group" id="enter_reason_form" style="display:none;">
                        <label for="enter_reason" class="title-color font-weight-medium d-flex">
                            {{ \App\CPU\translate('Enter Reason') }}
                        </label>
                        <textarea class="form-control" minlength="1" id="enter_reason" maxlength="255" name="enter_reason" placeholder="Reason for cancellation"></textarea>
                    </div>
                
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{translate('Close')}}</button>
                <button type="submit" class="btn btn-danger">{{translate('Confirm Cancellation')}}</button>
            </div>
            </form>
        </div>
    </div>
</div>
@php($rejection_reasons = App\Model\SupportReason::active()->where(['reason_type'=>'ORDER'])->get())

<div class="modal fade" id="rejectionReasonModel" tabindex="-1" aria-labelledby="rejectionReasonModelLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rejectionReasonModelLabel">{{ translate('Reject Order') }}</h5>
                <button type="button" class="btn-close" data-dismiss="modal">x</button>
            </div>

            <form action="{{ route('admin.orders.reject-reason') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <p>{{ translate('Are you sure you want to reject this order?') }}</p>

                    <input type="hidden" name="id" id="rejection_order_id">
                    <input type="hidden" name="order_status" value="rejected">

                    <label class="title-color font-weight-medium d-flex">
                        {{ translate('Rejection Reasons') }}
                    </label>

                    <select class="form-control select2" name="reason" required>
                        @foreach ($rejection_reasons as $reason)
                            <option value="{{ $reason->id }}">{{ $reason->reason_title ?? '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        {{ translate('Close') }}
                    </button>
                    <button type="submit" class="btn btn-danger">
                        {{ translate('Confirm Rejection') }}
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>