@extends('layouts.back-end.app-branch')

@section('title',\App\CPU\translate('refund_settings'))

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-4 pb-2">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{asset('/public/assets/back-end/img/business-setup.png')}}" alt="">
            {{\App\CPU\translate('Business_Setup')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <!-- Inlile Menu -->
    @include('branch-views.business-settings.business-setup-inline-menu')
    <!-- End Inlile Menu -->


    <div class="card">
        <div class="card-header">
            <h5 class="text-center"><i class="tio-settings-outlined"></i>
                 {{\App\CPU\translate('refund_request_after_order_within')}}
            </h5>

        </div>
        <div class="card-body">
             @php($refund_day_limit=\App\CPU\Helpers::get_business_settings('refund_day_limit'))

            <form action="{{route('branch.refund-section.refund-update')}}" method="post">
                @csrf
                <div class="row">
                    <div class="col-12">
                        <div class="form-group">
                            <label class="input-label d-flex" for="name">{{\App\CPU\translate('days')}} <span class="text-danger">*</span></label>
                            <input 
                                type="number" 
                                class="form-control col-12" 
                                name="refund_day_limit" 
                                min="0" 
                                max="30" 
                                value="{{ $refund_day_limit }}" 
                                required
                                oninput="this.value = Math.max(this.min, Math.min(this.max, this.value));">
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn--primary">{{\App\CPU\translate('submit')}}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
