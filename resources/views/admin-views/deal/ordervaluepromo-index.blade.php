@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Order Value Promo'))
@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
    /* Selected tags style */
    .select2-selection__choice {
        background-color: #4CAF50 !important; /* Green background */
        color: white !important;
        border: none !important;
        padding: 3px 8px !important;
        border-radius: 4px !important;
        font-size: 14px;
    }

    /* Hover on options */
    .select2-results__option--highlighted {
        background-color: #007bff !important; /* Bootstrap primary */
        color: white !important;
    }

    /* Dropdown options */
    .select2-container--default .select2-results__option {
        font-size: 14px;
        padding: 8px 12px;
    }

    /* Dropdown box */
    .select2-container .select2-selection--multiple {
        min-height: 42px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        padding: 5px;
        background-color: #f8f9fa;
    }

    /* Placeholder text */
    .select2-container--default .select2-selection--multiple .select2-search__field {
        color: #6c757d;
    }

    /* Adjust select box width */
    .select2-container {
        width: 100% !important;
    }
</style>
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/flash_deal.png')}}" alt="">
                {{\App\CPU\translate('orders_Value_Promo')}}
            </h2>
        </div>
        <!-- End Page Title -->

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{route('admin.deal.order_value_promo')}}" method="post" onsubmit="return validateTime()" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" enctype="multipart/form-data">
                                @csrf
                                @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
                                @php($language = $language->value ?? null)
                                @php($default_lang = 'en')
        
                                @php($default_lang = json_decode($language)[0])
                                <ul class="nav nav-tabs w-fit-content mb-4">
                                    @foreach(json_decode($language) as $lang)
                                        <li class="nav-item text-capitalize font-weight-medium">
                                            <a class="nav-link lang_link {{$lang == $default_lang? 'active':''}}"
                                               href="#"
                                               id="{{$lang}}-link">{{\App\CPU\Helpers::get_language_name($lang).'('.strtoupper($lang).')'}}</a>
                                        </li>
                                    @endforeach
                                </ul>
        
                                <div class="row">
                                    <div class="col-lg-4">
                                        @foreach(json_decode($language) as $lang)
                                            <div class="{{$lang != $default_lang ? 'd-none':''}} lang_form" id="{{$lang}}-form"> 
                                                <div class="form-group">
                                                    <label for="name" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('Title')}} ({{strtoupper($lang)}})<span style="color: red;">*</span></label>
                                                    <input maxlength="90" type="text" name="title[]" class="form-control" id="title"
                                                        placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('LUX')}}"
                                                        
                                                        {{$lang == $default_lang? ' ':''}}>
                                                </div>
                                            </div>
                                            <input type="hidden" name="lang[]" value="{{$lang}}" id="lang">
                                        @endforeach 
                                      
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="order_value" class="title-color font-weight-medium text-capitalize">
                                                Order Value<span style="color: red;">*</span>
                                            </label>
                                            <input type="text" maxlength="8" id="order_value" name="order_value" class="form-control" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1');">
                                        </div>
                                    </div>
                                    
                                  <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="free_products" class="title-color font-weight-medium text-capitalize">
                                            Free Products<span style="color: red;">*</span>
                                        </label>
                                        <select id="free_products" name="free_products[]" multiple="multiple" class="form-control select2">
                                            <option value="all">{{ \App\CPU\translate('Select All') }}</option>
                                            @foreach($free_products as $item)
                                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
        
        
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="order_limit" class="title-color font-weight-medium text-capitalize">
                                                Order Limit<span style="color: red;">*</span>
                                            </label> 
                                            <input type="text" maxlength="2" id="order_limit" name="order_limit" class="form-control"   oninput="this.value = this.value.replace(/[^0-9]/g, '').replace(/^0+/, '').slice(0, 2);">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="quantity" class="title-color font-weight-medium text-capitalize">
                                                Quantity<span style="color: red;">*</span>
                                            </label>
                                            <input type="text" id="quantity" name="quantity" maxlength="4" class="form-control" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 4);">
                                            
                                        </div>
                                    </div>
                                     <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="start_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('start_date') }}<span style="color: red;">*</span>
                                            </label>
                                            <input type="datetime-local" id="start_time" name="start_time" class="form-control">
                                        </div>
                                    </div> 
                                    
                                </div> 
                                
                                 <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="end_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('end_date') }}<span style="color: red;">*</span>
                                            </label>
                                            <input type="datetime-local" id="end_time" name="end_time" class="form-control">
                                            <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                        </div>
                                    </div>
                                </div> 
                                    
                                <div class="d-flex justify-content-end gap-3">
                                    <button type="reset" id="reset" class="btn btn-secondary px-4">{{ \App\CPU\translate('reset')}}</button>
                                    <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('submit')}}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <!--modal-->
             <div class="row mt-20">
                <div class="col-md-12">
                    <div class="card">
                        <div class="px-3 py-4">
                            <div class="row align-items-center">
                                <div class="col-sm-4 col-md-6 col-lg-8 mb-2 mb-sm-0">
                                    <h5 class="mb-0 text-capitalize align-items-center d-flex gap-2">
                                        {{ \App\CPU\translate('order_Value')}} {{ \App\CPU\translate('Promo')}}
                                        <span class="badge badge-soft-dark radius-50 fz-12">{{ $order_value_promo->total() }}</span>
                                    </h5>
                                </div>
                                <div class="col-sm-8 col-md-6 col-lg-4">
                                    <!-- Search -->
                                    <form action="{{ url()->current() }}" method="GET">
                                        <div class="input-group input-group-merge input-group-custom">
                                            <div class="input-group-prepend">
                                                <div class="input-group-text">
                                                    <i class="tio-search"></i>
                                                </div>
                                            </div>
                                            <input id="datatableSearch_" type="search" name="search" class="form-control"
                                                   placeholder="{{\App\CPU\translate('Search by Title')}}" aria-label="Search orders" value="{{ $search }}">
                                            <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                                        </div>
                                    </form>
                                    <!-- End Search -->
                                </div>
                            </div>
                        </div>
    
                        <div class="table-responsive">
                            <table id="datatable"
                                    style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                                    class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                                <thead class="thead-light thead-50 text-capitalize">
                                <tr>
                                    <th>{{ \App\CPU\translate('SL')}}</th>
                                <th>{{ \App\CPU\translate('Branch')}}</th>
                                <th>{{ \App\CPU\translate('Title')}}</th>
                                <th>{{ \App\CPU\translate('bill_value')}}</th>
                                <th>{{ \App\CPU\translate('free_products')}}</th>
                                <th>{{ \App\CPU\translate('quantity')}}</th>
                                <th>{{ \App\CPU\translate('order_Limit')}}</th>
                                <th>{{ \App\CPU\translate('duration')}}</th>
                                <th>{{ \App\CPU\translate('status')}}</th>
                                <th class="text-center">{{ \App\CPU\translate('action')}}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($order_value_promo as $deal)
                                    <tr>
                                        <th>{{ $loop->iteration }}</th> <!-- Iteration number -->
                                        <td class="text-center text-capitalize">
                                            <span class="badge badge-soft-info fz-12">
                                               {{ $deal->Branch['name'] ?? ''}}
                                            </span>
                                        </td>
                                        <td>{{ $deal['title'] }}</td> <!-- Deal title -->
                                         <td>{{ $deal['order_value'] }}</td>
                                        
                                      <?php
                                            $productIds = json_decode($deal['product_id'], true) ?? [];
                                            $products = \App\Model\Product::whereIn('id', $productIds)->pluck('name')->toArray();
                                        ?> 
                                       <td>
                                            @foreach($products as $product)
                                                {{ $product }}<br>
                                            @endforeach
                                        </td>
                                        <td>{{ $deal['quantity'] }}</td>
                                        <td>{{ $deal['order_limit'] }}</td>
                                         <td>
                                            <div>
                                                 {{ date('d M Y h:i A', strtotime($deal['start_time'])) }} -
                                            </div>
                                            <div>   
                                                {{ date('d M Y h:i A', strtotime($deal['end_time'])) }}
                                            </div> 
                                        </td>  
                                        <?php
                                         $end_time = \Carbon\Carbon::parse($deal['end_time'])->format('Y-m-d H:i:s');
                                        ?>
                                        <td>
                                            <label class="switcher">
                                                
                                                <input type="checkbox" class="switcher_input status check_uncheck" @if(\Carbon\Carbon::parse($end_time)->isPast()) disabled @endif
                                                        id="{{$deal['id']}}" {{$deal->status == 1?'checked':''}}>
                                                
                                                <span class="switcher_control"></span>
                                            </label>
                                        </td>
                                        
                                         <?php
                                            $today = \Carbon\Carbon::now()->format('Y-m-d');
                                            $today_time = \Carbon\Carbon::now()->format('Y-m-d H:i:s');
                                            $start = \Carbon\Carbon::parse($deal['start_time'])->format('Y-m-d');
                                            $end = \Carbon\Carbon::parse($deal['end_time'])->format('Y-m-d');
                                            $end_time = \Carbon\Carbon::parse($deal['end_time'])->format('Y-m-d H:i:s');
                                            $disableDelete = ($today >= $start && $today <= $end);
                                            $start_time =\Carbon\Carbon::parse($deal['start_time'])->format('Y-m-d H:i:s'); 
                                            $disableEdit = ($today_time >= $start_time);
                                        ?>
                                       
                                     
                                        
                                       <td>
                                        <div class="d-flex align-items-center justify-content-center gap-10">
                                            <!--@if(\Carbon\Carbon::parse($end_time)->isFuture())-->
                                            <!-- <a title="{{ trans('Edit') }}" href="{{ route('admin.deal.order-promo-edit', [$deal['id']]) }}" class="btn btn-outline--primary btn-sm edit">-->
                                            <!--    <i class="tio-edit"></i>-->
                                            <!--</a>-->
                                            <!--@else-->
                                            <!--    <a class="btn btn-outline--warning btn-sm edit" disabled title="edit disabled for today's deal">-->
                                            <!--        <i class="tio-edit"></i>-->
                                            <!--    </a>-->
                                            <!--@endif-->
                                            
                                            @if(!$disableEdit) 
                                                <a title="{{ trans('Edit') }}" 
                                                   href="{{ route('admin.deal.order-promo-edit', [$deal['id']]) }}" 
                                                   class="btn btn-outline--primary btn-sm edit">
                                                    <i class="tio-edit"></i>
                                                </a>
                                            @else 
                                                <a class="btn btn-outline--warning btn-sm edit" 
                                                   disabled 
                                                   title="Edit disabled: Promo has expired">
                                                    <i class="tio-edit"></i>
                                                </a>
                                            @endif
                                            
                                            <!-- <a title="{{ trans('view') }}" href="{{ route('admin.deal.happy-edit', [$deal['id']]) }}" class="btn btn-outline--primary btn-sm view">-->
                                            <!--    <i class="tio-view"></i>-->
                                            <!--</a>-->
                            
                            
                                            <!-- @if ($disableDelete)-->
                                            <!--    <button class="btn btn-secondary btn-sm" disabled title="Delete disabled for today's deal">-->
                                            <!--        <i class="tio-delete"></i>-->
                                            <!--    </button>-->
                                            <!--@else-->
                                            <!--    <a href="javascript:void(0);"-->
                                            <!--       class="btn btn-outline--primary btn-sm delete-button"-->
                                            <!--       data-id="{{ $deal['id'] }}"-->
                                            <!--       title="{{ trans('Delete') }}">-->
                                            <!--       <i class="tio-delete"></i>-->
                                            <!--    </a>-->
                                            <!--@endif-->
                            
                                            <!--<a href="javascript:void(0);" -->
                                            <!--   class="btn btn-outline--primary btn-sm delete-button" -->
                                            <!--   data-id="{{ $deal['id'] }}" -->
                                            <!--   title="{{ trans('Delete') }}">-->
                                            <!--    <i class="tio-delete"></i>-->
                                            <!--</a>-->

                                        </div>
                                    </td>
                                      
                                    </tr>
                                @endforeach
    
                                </tbody>
                            </table>
                        </div>
    
    
                        <div class="table-responsive mt-4">
                            <div class="px-4 d-flex justify-content-lg-end">
                                <!-- Pagination -->
                                {{$order_value_promo->links()}}
                            </div>
                        </div>
    
                        @if(count($order_value_promo)==0)
                            <div class="text-center p-4">
                                <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                                <p class="mb-0">{{\App\CPU\translate('No data to show')}}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
 
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
    

    <script>
        $(".lang_link").click(function (e) {
            e.preventDefault();
            $(".lang_link").removeClass('active');
            $(".lang_form").addClass('d-none');
            $(this).addClass('active');

            let form_id = this.id;
            let lang = form_id.split("-")[0];
            console.log(lang);
            $("#" + lang + "-form").removeClass('d-none');
            if (lang == '{{$default_lang}}') {
                $(".from_part_2").removeClass('d-none');
            } else {
                $(".from_part_2").addClass('d-none');
            }
        });

        $(document).ready(function () {
            $('#dataTable').DataTable();
        });
        
          function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#viewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }
        
        $("#customFileUpload").change(function () {
            readURL(this);
        });
    </script>

    <script>
        // $(document).on('change', '.featured', function () {
        //     var id = $(this).attr("id");
        //     if ($(this).prop("checked") == true) {
        //         var featured = 1;
        //     } else if ($(this).prop("checked") == false) {
        //         var featured = 0;
        //     }
        //     $.ajaxSetup({
        //         headers: {
        //             'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
        //         }
        //     });
        //     $.ajax({
        //         url: "{{route('admin.deal.featured-update')}}",
        //         method: 'POST',
        //         data: {
        //             id: id,
        //             featured: featured
        //         },
        //         success: function () {
        //             toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
        //             // location.reload();
        //         }
        //     });
        // });
        
        
         $(document).on('change', '.check_uncheck', function () {
            const maxActive = 3;
            const checkedBoxes = $('.check_uncheck:checked');
        
            if ($(this).is(':checked') && checkedBoxes.length > maxActive) {
                $(this).prop('checked', false); // revert change
                Swal.fire({
                    icon: 'warning',
                    title: 'Limit Reached',
                    text: 'You have reached the maximum limit for promos. You cannot create more than 3.',
                    confirmButtonText: 'OK'
                });
                return;
            }
        
            // Proceed with AJAX if limit is not exceeded
            var id = $(this).attr("id");
            var status = $(this).prop("checked") ? 1 : 0;
        
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
        
            $.ajax({
                url: "{{route('admin.deal.order-value-status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    setTimeout(function () {
                        location.reload();
                    }, 1000);
                }
            });
        });
        
        // $(document).on('change', '.status', function () {
        //     var id = $(this).attr("id");
        //     if ($(this).prop("checked") === true) {
        //         var status = 1;
        //     } else if ($(this).prop("checked") === false) {
        //         var status = 0;
        //     }
        //     $.ajaxSetup({
        //         headers: {
        //             'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
        //         }
        //     });
        //     $.ajax({
        //         url: "{{route('admin.deal.order-value-status')}}",
        //         method: 'POST',
        //         data: {
        //             id: id,
        //             status: status
        //         },
        //         success: function () {
        //             toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
        //             setTimeout(function (){
        //                 location.reload();
        //             },1000);
        //         }
        //     });
        // });
        
        

    </script>
 

    <script>
        $(document).ready(function () {
            // color select select2
            $('.color-var-select').select2({
                templateResult: colorCodeSelect,
                templateSelection: colorCodeSelect,
                escapeMarkup: function (m) {
                    return m;
                }
            });

            function colorCodeSelect(state) {
                var colorCode = $(state.element).val();
                if (!colorCode) return state.text;
                return "<span class='color-preview' style='background-color:" + colorCode + ";'></span>" + state.text;
            }
        });
    </script>
    
    <script>
        $(document).ready(function () {
            $('#free_products').select2({
                placeholder: "{{ \App\CPU\translate('Select free products') }}",
                width: 'resolve'
            });
    
            $('#free_products').on('change', function () {
                let selected = $(this).val();
     
                if (selected && selected.includes('all')) {
                    let allOptions = [];
                    $('#free_products option').each(function () {
                        if ($(this).val() !== 'all') {
                            allOptions.push($(this).val());
                        }
                    });
     
                    $('#free_products').val(allOptions).trigger('change');
                }
            });
        });
    </script>
    
    
    <script>
        function getMinutesOfDay(date) {
            return date.getHours() * 60 + date.getMinutes();
        }
        
        function parseLocalDateTime(str) {
            if (!str) return null;
        
            const [datePart, timePart] = str.split("T");
            const [y, m, d] = datePart.split("-").map(Number);
            const [hh, mm] = timePart.split(":").map(Number);
        
            return new Date(y, m - 1, d, hh, mm, 0, 0);
        }
        document.addEventListener("DOMContentLoaded", function () {
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');
            const errorElement = document.getElementById('timeError');
    
            function getNowLocalISO() {
                const now = new Date();
                now.setSeconds(0, 0);
                return now.toISOString().slice(0, 16);
            }
    
            function addMonths(date, months) {
                const result = new Date(date);
                result.setMonth(result.getMonth() + months);
                return result;
            }
    
            function updateStartAndEndTimeConstraints() {
                const nowISO = getNowLocalISO();
                // startTimeInput.min = nowISO;
    
                const startTime = startTimeInput.value;
                if (!startTime) return;
    
                const startDate = new Date(startTime);
                const now = new Date();
                const minEnd = new Date(Math.max(startDate, now));
                const maxEnd = addMonths(startDate, 3);
    
                endTimeInput.min = minEnd.toISOString().slice(0, 16);
                endTimeInput.max = maxEnd.toISOString().slice(0, 16);
            }
    
            function validateTimeFields() {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
    
                if (!startTime || !endTime) return true;
    
                const startDate = new Date(startTime);
                const endDate = new Date(endTime);
                const maxEndDate = addMonths(startDate, 3);
    
                if (startDate < new Date()) {
                    Swal.fire('Invalid Time', 'Start time cannot be in the past.', 'error');
                    return false;
                }
    
                if (startDate >= endDate || endDate > maxEndDate) {
                    errorElement.classList.remove('d-none');
                    return false;
                } else {
                    errorElement.classList.add('d-none');
                    return true;
                }
            }
    
            function validateForm(event) {
                const titleInputs = document.querySelectorAll('input[name="title[]"]');
                const orderValue = document.getElementById('order_value').value.trim();
                const freeProducts = document.getElementById('free_products');
                const orderLimit = document.getElementById('order_limit').value.trim();
                const quantity = document.getElementById('quantity').value.trim();
                const startTime = startTimeInput.value.trim();
                const endTime = endTimeInput.value.trim();
                
                const start = parseLocalDateTime(startTime);
                const end   = parseLocalDateTime(endTime);
            
                const startMinutes = getMinutesOfDay(start);
                const endMinutes   = getMinutesOfDay(end);
            
                if (endMinutes <= startMinutes) {
            
                    event.preventDefault();
            
                    Swal.fire(
                        'Invalid Time',
                        'End time must be greater than start time',
                        'error'
                    );
            
                    endTimeInput.focus();
                    return false;
                }
    
                if (!titleInputs[0].value.trim()) {
                    Swal.fire('Title', 'Please enter the Title.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (!orderValue) {
                    Swal.fire('Bill value', 'Please Enter the Bill value.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (freeProducts.selectedOptions.length === 0) {
                    Swal.fire('Free Products', 'Please select the Free Products.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (!orderLimit) {
                    Swal.fire('Order Limit', 'Please enter the Order Limit.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (!quantity) {
                    Swal.fire('Quantity', 'Please Enter the Quantity.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (!startTime) {
                    Swal.fire('Start Date', 'Please select a Start Date.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (!endTime) {
                    Swal.fire('End Date', 'Please select an End Date.', 'error');
                    event.preventDefault();
                    return false;
                }
    
                if (!validateTimeFields()) {
                    event.preventDefault();
                    return false;
                }
    
                return true;
            }
    
            startTimeInput.addEventListener('change', () => {
                updateStartAndEndTimeConstraints();
                validateTimeFields();
            });
    
            endTimeInput.addEventListener('change', validateTimeFields);
    
            document.querySelector("form").addEventListener("submit", validateForm);
    
            // Initialize constraints on page load
            updateStartAndEndTimeConstraints();
        });
    </script>




    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.delete-button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const dealId = this.getAttribute('data-id');

                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to delete this?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('admin.deal.delete-order-value-product') }}",  
                            method: "POST",
                            data: {
                                _token: '{{ csrf_token() }}',
                                id: dealId
                            },
                            success: function (response) {
                                toastr.success('{{ \App\CPU\translate('Deleted successfully') }}');
                                setTimeout(() => {
                                    location.reload();
                                }, 1000);
                            },
                            error: function () {
                                toastr.error('{{ \App\CPU\translate('Something went wrong') }}');
                            }
                        });
                    }
                });
            });
        });
    });
</script>

<script>
    document.getElementById('reset').addEventListener('click', function () {
        debugger;
        // Reset the form
        form = this.closest('form');
        form=" ";
 
        $('#free_products').val(null).trigger('change');
    });
</script>





    
@endpush
