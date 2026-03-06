@php($branch_id = session()->get('admin_branch_id') ?? 1)
@php($cancellation_reasons = App\Model\CancellationReason::active()->where(['type'=>'customer'])
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })->get())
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
                    <input type="hidden" name="order_id" id="current_cancel_order_id">
                     <div class="col-md-12 col-lg-12 form-group">
                         <label for="reason" class="title-color font-weight-medium d-flex">{{ \App\CPU\translate('Cancellation Reasons') }}</label>
                         <select
                            class="form-control select_picker select2"
                            onchange="change_cancellation_reason(this.value)"
                            name="reason"
                            required>
                            <option disabled selected value="null">
                                {{ \App\CPU\translate('Select_reason') }}
                            </option>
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
                     <br/>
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