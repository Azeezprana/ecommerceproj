@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('types_of_benefits'))

@push('css_or_js')

@endpush
@section('content')
<div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/users.png')}}" alt="">
                {{\App\CPU\translate('types_of_benefits')}}
            </h2>
        </div>
        <!-- End Page Title -->
        
        <!-- Inlile Menu -->
        @include('branch-views.membership.membership-settings')
        <!-- End Inlile Menu -->
        
        <div class="card mb-2">
            <div class="card-header">
               <h4 class="h4 mb-0 text-capitalize d-flex align-items-center gap-2">
                    <img width="20" src="{{asset('/public/assets/back-end/img/users.png')}}" alt="">
                    {{\App\CPU\translate('types_of_benefits_for_membership')}}
                </h4>
            </div>
            <form 
                @if(isset($type) && $type == "edit") 
                    action="{{route('branch.membership.membership-benefit-update')}}"
                    
                @else 
                    action="{{route('branch.membership.membership-benefit-store')}}" 
                @endif 
                method="post"  enctype="multipart/form-data">
                @csrf
                <div class="card-body" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                    <div class="row align-items-end">
                        @if(isset($type) && $type == "edit" && isset($membership_benefy))
                            <input type="hidden" value="{{$membership_benefy->id}}" name="id"/>
                        @endif
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="membership_type">{{\App\CPU\translate('membership_type')}} 
                                    <small class="text-danger">*</small>
                                </label>
                                <select class="form-control" name="membership_type" id="membership_type">
                                    <option value=null>{{\App\CPU\translate('Select_Type')}}</option>
                                    <option value="basic" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy))  
                                        {{$membership_benefy->membership_type == "basic" ? 'selected' : '' }}
                                    @endif>
                                        {{\App\CPU\translate('basic')}}
                                    </option>
                                    <option value="premium" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                        {{$membership_benefy->membership_type == "premium" ? 'selected' : '' }}
                                    @endif>
                                        {{\App\CPU\translate('premium')}}
                                    </option>
                                    <option value="gold" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                        {{$membership_benefy->membership_type == "premium" ? 'selected' : '' }}
                                    @endif>
                                        {{\App\CPU\translate('gold')}}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="reg-fn">{{\App\CPU\translate('description')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <input class="form-control" minlength=01 maxlength=50 type="text" name="description"
                                        @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                            value="{{$membership_benefy->description ?? ""}}" 
                                        @else 
                                            value="{{old('description')}}" 
                                        @endif
                                       style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="benefit_type">{{\App\CPU\translate('benefit_type')}} 
                                    <small class="text-danger">*</small>
                                </label>
                                <select class="form-control" name="benefit_type" id="benefit_type">
                                    <option value=null>{{\App\CPU\translate('Select_Benefit_Type')}}</option>
                                    <option value="cashback" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                        {{$membership_benefy->benefit_type == "cashback" ? 'selected' : '' }}
                                    @endif>
                                        {{\App\CPU\translate('cashback')}}
                                    </option>
                                    <option value="delivery_free" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                        {{$membership_benefy->benefit_type == "delivery_free" ? 'selected' : '' }}
                                    @endif>
                                        {{\App\CPU\translate('free_delivery_charge')}}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4" id="cashback_type_group" 
                        @if(isset($type) && $type == "edit" && isset($membership_benefy) && $membership_benefy->benefit_type == "cashback")  
                        @else 
                        style="display: none;" 
                        @endif>
                            <div class="form-group">
                                <label for="cashback_type">{{\App\CPU\translate('cashback_type')}} 
                                    <small class="text-danger">*</small>
                                </label>
                                <select class="form-control" name="cashback_type" id="cashback_type">
                                    <option value="flat" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                        {{$membership_benefy->cashback_type == "cashback" ? 'selected' : '' }} 
                                    @endif>
                                        {{\App\CPU\translate('flat')}}
                                    </option>
                                    <option value="percent" 
                                    @if(isset($type) && $type == "edit" && isset($membership_benefy)) 
                                        {{$membership_benefy->cashback_type == "cashback" ? 'selected' : '' }}
                                    @endif>
                                        {{\App\CPU\translate('percent')}}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4" id="cashback_group" 
                        @if(isset($type) && $type == "edit" && isset($membership_benefy) && $membership_benefy->cashback_amount>0)  @else style="display: none;" @endif
                        >
                            <div class="form-group">
                                <label for="cashback">{{\App\CPU\translate('cashback')}} 
                                    <small class="text-danger">*</small>
                                </label>
                                <input class="form-control"  @if(isset($type) && $type == "edit" && isset($membership_benefy)) value="{{$membership_benefy->cashback_amount}}" @else value="{{old('cashback')}}" @endif type="text" name="cashback"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="3"
                                       style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                            </div>
                        </div>
                    </div>
                    <div class="row justify-content-end gap-3 mt-3">
                        @if(isset($type) && $type == "edit")
                        @else
                        <button type="reset" class="btn btn-secondary">{{ \App\CPU\translate('reset') }}</button>
                        @endif
                        <button type="submit" class="btn btn--primary">
                            @if(isset($type) && $type == "edit") 
                                {{ \App\CPU\translate('Update') }} 
                            @else 
                                {{ \App\CPU\translate('Save') }} 
                            @endif
                        </button>
                    </div>
                </div>
            </form>
            
            

            
        </div>
        <div class="card mb-2">
            <!-- Table -->
            <div class="table-responsive datatable-custom">
                <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                                style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}}">
                    <thead class="thead-light thead-50 text-capitalize">
                         <tr>
                            <th class="text-center">{{\App\CPU\translate('Action')}}</th>
                            <th class="">{{\App\CPU\translate('SL')}}</th>
                            <th>{{\App\CPU\translate('membership')}} {{\App\CPU\translate('type')}}</th>
                            <th>{{ \App\CPU\translate('benefit') }} {{ \App\CPU\translate('type') }}</th>
                            <th class="text-center">{{\App\CPU\translate('status')}} </th>
                            <th>{{\App\CPU\translate('cashback')}} {{\App\CPU\translate('type')}}</th>
                            <th>{{\App\CPU\translate('cashback')}} </th>
                            <th>{{\App\CPU\translate('description')}} </th>
                         </tr>
                    </thead>
                    <tbody>
                        @forelse($membership_benefits as $key=>$membership_benefit)
                        <tr>
                            <td>
                                <div class="d-flex justify-content-center align-items-center gap-10">
                                    <a  class="btn btn-outline--primary btn-sm edit"
                                        title="{{\App\CPU\translate('edit')}}"
                                        href="{{route('branch.membership.membership-benefit-edit',[$membership_benefit['id']])}}">
                                        <i class="tio-edit"></i></a>
                                    <a class="btn btn-outline-danger btn-sm delete" href="javascript:"
                                        onclick="form_alert('membership-{{$membership_benefit['id']}}','Want to remove this information ?')"
                                        title="{{ \App\CPU\translate('Delete')}}">
                                        <i class="tio-delete"></i>
                                    </a>
                                    <form action="{{route('branch.membership.membership-benefit-delete',[$membership_benefit['id']])}}"
                                            method="post" id="membership-{{$membership_benefit['id']}}">
                                        @csrf @method('delete')
                                    </form>
                                </div>
                            </td>
                            <td>{{$membership_benefits->firstitem()+$key}}</td>
                            <td>
                                {{\App\CPU\translate($membership_benefit->membership_type ?? "")}}
                            </td>
                            <td>
                                {{\App\CPU\translate($membership_benefit->benefit_type ?? "")}}
                            </td>
                            <td class="text-center">
                                <label class="mx-auto switcher">
                                    <input type="checkbox" class="switcher_input status"
                                           id="{{$membership_benefit['id']}}" {{$membership_benefit->is_active == 1?'checked':''}}>
                                    <span class="switcher_control"></span>
                                </label>
                            </td>
                            <td>
                                {{\App\CPU\translate($membership_benefit->cashback_type ?? "")}}
                            </td>
                            <td>
                                {{\App\CPU\Helpers::currency_converter($membership_benefit->cashback_amount ?? 0)}}
                            </td>
                            <td>
                                {{\App\CPU\translate($membership_benefit->description ?? "")}}
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="text-center p-4">
                                        <img class="mb-3 w-160" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}" alt="Image Description">
                                        <p class="mb-0">{{\App\CPU\translate('No_data_found')}}</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-responsive mt-4">
                <div class="px-4 d-flex justify-content-lg-end">
                    <!-- Pagination -->
                    {!! $membership_benefits->links() !!}
                </div>
            </div>
        </div>
        
</div>
@endsection

@push('script')
    <script>
        document.getElementById('benefit_type').addEventListener('change', function () {
            const cashbackTypeGroup = document.getElementById('cashback_type_group');
            const cashbackGroup = document.getElementById('cashback_group');
    
            if (this.value === 'cashback') {
                cashbackTypeGroup.style.display = 'block';
                cashbackGroup.style.display = 'block';
            } else {
                cashbackTypeGroup.style.display = 'none';
                cashbackGroup.style.display = 'none';
            }
        });
        
        
        $(document).on('change', '.status', function () {
            var id = $(this).attr("id");
            if ($(this).prop("checked") == true) {
                var status = 1;
            } else if ($(this).prop("checked") == false) {
                var status = 0;
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('branch.membership.membership-benefit-status-update')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function (data) {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                }
            });
        });
    </script>
@endpush