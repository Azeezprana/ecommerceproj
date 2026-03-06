@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('membership'))

@push('css_or_js')
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0/js/select2.min.js"></script>
<style>
 
     .select2-container--default .select2-selection--multiple {
        border-color: #e7eaf3;
        padding: 0 .875rem;
        max-height: 10px !important;
        overflow-y :scroll;
    }
    
    
    
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        position: relative;
        background-color: #377dff;
        border-color: transparent;
        padding-right: 1.6125rem;
        line-height: normal;
    }
</style>
@endpush
@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/users.png')}}" alt="">
                {{\App\CPU\translate('membership')}}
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
                    {{\App\CPU\translate('membership')}}
                </h4>
            </div>
            <div class="card-body">
                <form 
                @if(isset($type) && $type == "edit" && isset($membership_item)) 
                    action="{{route('branch.membership.update')}}"  
                @else
                    action="{{route('branch.membership.store')}}"  
                @endif
                method="post"  enctype="multipart/form-data">
                    @csrf
                    @if(isset($type) && $type == "edit" && isset($membership_item)) 
                        <input type="hidden" value="{{$membership_item->id}}" name="id">
                    @endif
                    <div class="row align-items-end">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="reg-fn">{{\App\CPU\translate('membership_type')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <select class="js-example-basic-multiple js-states js-example-responsive form-control" name="membership_type" id="membership_type">
                                    <option value=null>{{\App\CPU\translate('Select Membership')}}</option>
                                    <option value="basic"
                                     @if(isset($type) && $type == "edit" && isset($membership_item))
                                     {{$membership_item->membership_type == "basic" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('basic')}}</option>
                                    <option value="premium"
                                    @if(isset($type) && $type == "edit" && isset($membership_item))
                                     {{$membership_item->membership_type == "premium" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('premium')}}</option>
                                    <option value="gold"
                                     @if(isset($type) && $type == "edit" && isset($membership_item))
                                        {{$membership_item->membership_type == "gold" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('gold')}}</option>
                                </select>
                            </div>
                        </div>
                        <!--<div class="col-sm-4">-->
                        <!--    <div class="form-group">-->
                        <!--        <label for="reg-fn">{{\App\CPU\translate('description')}}-->
                        <!--            <small class="text-danger">*</small>-->
                        <!--        </label>-->
                        <!--        <input class="form-control" minlength=01 maxlength=50 type="text" name="description"-->
                        <!--                @if(isset($type) && $type == "edit" && isset($membership_item)) -->
                        <!--                    value="{{$membership_item->description}}" -->
                        <!--                @else -->
                        <!--                    value="{{old('description')}}" -->
                        <!--                @endif-->
                        <!--               style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" required>-->
                        <!--    </div>-->
                        <!--</div>-->
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="reg-fn">{{\App\CPU\translate('plan_type')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <select class="js-example-basic-multiple js-states js-example-responsive form-control" name="plan_type" id="plan_type">
                                    <option value=null>{{\App\CPU\translate('Select Plan')}}</option>
                                    <option value="1_month"
                                     @if(isset($type) && $type == "edit" && isset($membership_item))
                                     {{$membership_item->plan_type == "1_month" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('1_Month')}}</option>
                                    <option value="3_months"
                                    @if(isset($type) && $type == "edit" && isset($membership_item))
                                     {{$membership_item->plan_type == "3_months" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('3_Months')}}</option>
                                    <option value="6_months"
                                     @if(isset($type) && $type == "edit" && isset($membership_item))
                                        {{$membership_item->plan_type == "6_months" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('6_Months')}}</option>
                                    <option value="12_months"
                                     @if(isset($type) && $type == "edit" && isset($membership_item))
                                        {{$membership_item->plan_type == "12_months" ? 'selected' : '' }}
                                     @endif
                                    >{{\App\CPU\translate('12_Months')}}</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="price">{{\App\CPU\translate('price')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <input class="form-control" type="text" name="price"
                                       id="price"
                                       oninput="validatePrice('price')"
                                       @if(isset($type) && $type == "edit" && isset($membership_item)) 
                                            value="{{$membership_item->price}}" 
                                        @else 
                                            value="{{old('price')}}" 
                                        @endif
                                         
                                       style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" required>
                            </div>
                        </div>
                        
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="offer_price">{{\App\CPU\translate('offer_price')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <input class="form-control" type="text" name="offer_price"
                                       id="offer_price"
                                        @if(isset($type) && $type == "edit" && isset($membership_item)) 
                                            value="{{$membership_item->offer_price}}" 
                                        @else 
                                            value="{{old('offer_price')}}" 
                                        @endif
                                              
                                       oninput="validatePrice('offer_price')"
                                       style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="benefit_types">{{\App\CPU\translate('benefit_types')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <select name="benefit_types[]" id="benefit_types" multiple style="width: 100%;">
                                    <option value="">{{\App\CPU\translate('Select Benefits')}}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="reg-fn">{{\App\CPU\translate('start_date')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <input type="date" name="from" 
                                @if(isset($type) && $type == "edit" && isset($membership_item)) 
                                    value="{{$membership_item->start_date}}" 
                                @else 
                                    value="{{old('from')}}" 
                                @endif
                                id="from_date" class="form-control" onchange="validateDates()">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="reg-fn">{{\App\CPU\translate('end_date')}}
                                    <small class="text-danger">*</small>
                                </label>
                                <input type="date" name="to" 
                                @if(isset($type) && $type == "edit" && isset($membership_item)) 
                                    value="{{$membership_item->end_date}}" 
                                @else 
                                    value="{{old('to')}}" 
                                @endif
                                id="to_date" class="form-control" onchange="validateDates()">
                            </div>
                        </div>
                    </div>
                    <div class="row justify-content-end gap-3 mt-3">
                        @if(isset($type) && $type == "edit")
                        
                        @else
                            <button type="reset"
                                class="btn btn-secondary">{{ \App\CPU\translate('reset') }}</button>
                        @endif
                        <button type="submit"
                            class="btn btn--primary">@if(isset($type) && $type == "edit" && isset($membership_item)) {{ \App\CPU\translate('Update') }} @else {{ \App\CPU\translate('Save') }} @endif</button>
                    </div>
                </form>
                
            </div>
            
            
            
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
                            <th class="">{{\App\CPU\translate('branch')}} {{\App\CPU\translate('name')}}</th>
                            <th>{{\App\CPU\translate('Plan_Type')}}</th>
                            <!--<th>{{\App\CPU\translate('membership')}} {{\App\CPU\translate('id')}}</th>-->
                            <th>{{ \App\CPU\translate('membership') }} {{ \App\CPU\translate('type') }}</th>
                            <th>{{ \App\CPU\translate('benefit') }} {{ \App\CPU\translate('type') }}</th>
                            <th>{{ \App\CPU\translate('start') }} {{ \App\CPU\translate('date') }} - {{ \App\CPU\translate('end') }} {{ \App\CPU\translate('date') }}</th> 
                            <th>{{\App\CPU\translate('price')}}</th>
                            <th>{{\App\CPU\translate('offer_price')}}</th>
                            <th class="text-center">{{\App\CPU\translate('status')}} </th>
                            
                         </tr>
                    </thead>
                    <tbody>
                        @forelse($memberships as $key=>$membership)
                        <tr>
                            <td>
                                <div class="d-flex justify-content-center align-items-center gap-10">
                                    <a  class="btn btn-outline--primary btn-sm edit"
                                        title="{{\App\CPU\translate('edit')}}"
                                        href="{{route('branch.membership.edit',[$membership['id']])}}">
                                        <i class="tio-edit"></i></a>
                                    <a class="btn btn-outline-danger btn-sm delete" href="javascript:"
                                        onclick="form_alert('membership-{{$membership['id']}}','Want to remove this information ?')"
                                        title="{{ \App\CPU\translate('Delete')}}">
                                        <i class="tio-delete"></i>
                                    </a>
                                    <form action="{{route('branch.membership.delete',[$membership['id']])}}"
                                            method="post" id="membership-{{$membership['id']}}">
                                        @csrf @method('delete')
                                    </form>
                                </div>
                            </td>
                            <td>{{$memberships->firstitem()+$key}}</td>
                            <td class="text-center text-capitalize">
                                <span class="badge badge-soft-info fz-12">
                                    {{ \App\CPU\translate($membership->branch['name'] ?? null) }}
                                </span>
                            </td>
                            <td>
                                {{\App\CPU\translate($membership->plan_type ?? "")}}
                            </td>
                            <!--<td>-->
                            <!--    {{\App\CPU\translate($membership->id ?? "")}}-->
                            <!--</td>-->
                            <td>
                                {{\App\CPU\translate($membership->membership_type ?? "")}}
                            </td>
                            <!--<td>-->
                            <!--    {{\App\CPU\translate($membership->membership_benefit->membership_type ?? "")}} - -->
                            <!--    {{\App\CPU\translate($membership->membership_benefit->benefit_type ?? "")}} -->
                            <!--    {{\App\CPU\translate($membership->membership_benefit->cashback_type ?? "")}}-->
                            <!--    ( {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($membership->membership_benefit->cashback_amount??0))}} )-->
                            <!--</td>-->
                            @php 
                              $firstBenefitId = explode(',', $membership->membership_benefit_id)[0] ?? null;
                         
                              $firstBenefit = \App\Model\MembershipBenefit::find($firstBenefitId);
                            @endphp
                           <td>{{ $firstBenefit->membership_type }}
                                  {{ $firstBenefit->benefit_type }}
                                  {{ $firstBenefit->cashback_type }}
                                   ( {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($membership->membership_benefit->cashback_amount??0))}} )
                           </td>
                            <!--<td>-->
                                
                            <!--    {{\App\CPU\translate($membership->membership_benefit->membership_type ?? "")}} - -->
                            <!--    {{\App\CPU\translate($membership->membership_benefit->benefit_type ?? "")}} -->
                            <!--     {{\App\CPU\translate($membership->membership_benefit->cashback_type ?? "")}}-->
                               
                            <!--    ( {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($membership->membership_benefit->cashback_amount??0))}} )-->
                            <!--</td>-->
                            
                            
                            <!-- <td>-->
                            <!--   {{ \App\CPU\translate(($membership->membership_benefit->start_date ?? "") . " - " . ($membership->membership_benefit->end_date ?? "")) }} -->
                            <!--</td>-->
                            <td>
                               
                               {{ \App\CPU\translate(
                                    ($membership->start_date ? \Carbon\Carbon::parse($membership->start_date)->format('d-m-Y') : '') . 
                                    ' - ' . 
                                    ($membership->end_date ? \Carbon\Carbon::parse($membership->end_date)->format('d-m-Y') : '')
                                ) }}
                            </td>
                            
                            <td>
                                {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($membership->price))}}
                            </td>
                            <td>
                                {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($membership->offer_price))}}
                            </td>
                            <td class="text-center">
                                <label class="mx-auto switcher">
                                    <input type="checkbox" class="switcher_input status"
                                           id="{{$membership['id']}}" {{$membership->is_active == 1?'checked':''}}>
                                    <span class="switcher_control"></span>
                                </label>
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
                    {!! $memberships->links() !!}
                </div>
            </div>
        </div>
</div>
@endsection

@push('script')
<script>
    $(document).ready(function () {
        const $benefitsDropdown = $('#benefit_types'); // jQuery selector for benefits dropdown
    
        // Initialize Select2 for better multi-select functionality
        $benefitsDropdown.select2({
            placeholder: '{{ \App\CPU\translate("Select Benefits") }}',
            allowClear: true,
            width: '100%'
        });
    
        // Function to fetch and populate benefits options
        function fetchBenefits(selectedType, membershipItemIds = []) {
            $benefitsDropdown.empty(); // Clear existing options
            $benefitsDropdown.append('<option value="null" disabled  >{{ \App\CPU\translate("Select Benefits") }}</option>'); // Add default option
    
            if (selectedType) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')    
                    }
                });
    
                $.ajax({
                    url: '{{ url("/") }}/branch/membership/membership-benefits/' + selectedType,
                    data: { 'type': selectedType },
                    method: 'GET',
                    success: function (response) {
                        response.forEach(function (benefit) {
                            const isSelected = membershipItemIds.includes(benefit.id.toString()) ? 'selected' : '';
                            const option = `<option value="${benefit.id}" ${isSelected}>
                                ${benefit.membership_type} - ${benefit.benefit_type} (${benefit.cashback_type}) (${benefit.cashback_amount})
                            </option>`;
                            $benefitsDropdown.append(option);
                        });
    
                        // Refresh the Select2 dropdown to reflect new options
                        $benefitsDropdown.trigger('change');
                    },
                    error: function (xhr, status, error) {
                        console.error('Error fetching benefits:', error);
                        alert('{{ \App\CPU\translate("Unable to fetch membership benefits.") }}');
                    }
                });
            }
        }
    
        // Initial population of dropdown in edit mode
        @if(isset($type) && $type == "edit" && isset($membership_item))
            const isEditMode = true;
            const membershipItemIds = {!! json_encode($membership_item->membership_benefit_id ?? []) !!}; // Array of selected benefit IDs
            const selectedType = '{{ $membership_item->membership_type ?? "" }}';
            fetchBenefits(selectedType, membershipItemIds); // Fetch benefits for edit mode
        @else
            const isEditMode = false;
            const membershipItemIds = []; // Empty array when not in edit mode
            const selectedType = ''; // Empty when not in edit mode
        @endif
    
        // Handle change event for membership type dropdown
        $('#membership_type').on('change', function () {
            const selectedType = this.value;
            fetchBenefits(selectedType); // Fetch benefits dynamically based on selected type
        });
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
                url: "{{route('branch.membership.status-update')}}",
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
    
    function validateDates() {
        const startDate = document.getElementById('from_date').value;
        const endDate = document.getElementById('to_date').value;
        // Check if end date is before the start date
        if (startDate && endDate && new Date(endDate) < new Date(startDate)) {
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate("Date")}}',
                text: '{{\App\CPU\translate("The end date must be greater than or equal to the start date.")}}'
            });
            document.getElementById('to_date').value = ''; // Clear the end date field
            return false;
        }
    }
    
    
    function validatePrice(fieldId) {
        const priceField = document.getElementById('price');
        const offerPriceField = document.getElementById('offer_price');
        const inputField = document.getElementById(fieldId);

        // Remove non-numeric characters
        inputField.value = inputField.value.replace(/[^0-9]/g, '');

        // Ensure the value is at most 3 digits long
        if (inputField.value.length > 5) {
            inputField.value = inputField.value.slice(0, 5);
        }

        // If offer_price is entered, ensure it's not greater than price
        if (priceField.value && offerPriceField.value && parseInt(offerPriceField.value) > parseInt(priceField.value)) {
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate("Price")}}',
                text: '{{\App\CPU\translate("Offer price cannot be greater than the price.")}}'
            });
            offerPriceField.value = ''; // Clear the offer_price field
        }
    }

</script>
@endpush