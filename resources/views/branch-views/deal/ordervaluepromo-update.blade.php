@extends('layouts.back-end.app-branch')
@section('title', \App\CPU\translate('Order Value Promo Update'))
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
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
        <h2 class="h1 mb-0 text-capitalize d-flex gap-2 align-items-center">
            <img width="20" src="{{asset('/public/assets/back-end/img/featured_deal.png')}}" alt="">
            {{\App\CPU\translate('update_orders_Value_Promo')}}
        </h2>
        <a class="btn btn--primary" href="{{route('branch.deal.happyhour')}}">
                            <i class="tio-chevron-left"></i>
                            {{\App\CPU\translate('back')}}
                        </a>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form action="{{route('branch.deal.update_order_promo',[$deal['id']])}}" onsubmit="return validateTime()" 
                              style="text-align: {{Session::get('direction') === 'rtl' ? 'right' : 'left'}};" 
                              method="post" enctype="multipart/form-data">
                            @csrf
                            @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
                            @php($language = $language->value ?? null)
                            @php($default_lang = 'en')
                            @php($default_lang = json_decode($language)[0])
    
                            <!-- Language Tabs -->
                            <ul class="nav nav-tabs w-fit-content mb-4">
                                @foreach(json_decode($language) as $lang)
                                    <li class="nav-item text-capitalize">
                                        <a class="nav-link lang_link {{$lang == $default_lang ? 'active' : ''}}"
                                           href="#"
                                           id="{{$lang}}-link">{{ \App\CPU\Helpers::get_language_name($lang) . '(' . strtoupper($lang) . ')'}}</a>
                                    </li>
                                @endforeach
                            </ul>
    
                            <div class="row">
                                <!-- Left Column -->
                                 <div class="col-lg-4">
                                        @foreach(json_decode($language) as $lang)
                                            <div class="{{$lang != $default_lang ? 'd-none':''}} lang_form" id="{{$lang}}-form"> 
                                                <div class="form-group">
                                                    <label for="name" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('Title')}} ({{strtoupper($lang)}})<span style="color: red;">*</span></label>
                                                    <input maxlength="90" type="text" name="title[]" value="{{ $deal['title'] }}" class="form-control" id="title"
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
                                            {{ \App\CPU\translate('order_value') }}<span style="color: red;">*</span>
                                        </label>
                                        <input type="text" maxlength="8" id="order_value" name="order_value" value="{{ $deal['order_value'] }}" class="form-control" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1');">
                                    </div>
                                </div>
                               <?php 
                                    $selected_product_ids = []; 
                                    if ($deal->product_id) { 
                                        $selected_product_ids = json_decode($deal->product_id, 1);
                                    }
                                    $product = \App\Model\Product::where('free_product_status', 1)->get();
                                ?>
 
                               <div class="col-md-4">
                                <div class="form-group">
                                    <label for="free_products" class="title-color font-weight-medium text-capitalize">
                                        {{ \App\CPU\translate('free_products') }}<span style="color: red;">*</span>
                                    </label>
                                    <select id="free_products" name="free_products[]" multiple="multiple" class="form-control select2">
                                        <option value="all">{{ \App\CPU\translate('Select All') }}</option>
                                        @foreach($product as $item)
                                            <option value="{{ $item->id }}"
                                                @if(in_array((string) $item->id, $selected_product_ids)) selected @endif>
                                                {{ $item->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                                
                                
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="order_limit" class="title-color font-weight-medium text-capitalize">
                                            {{ \App\CPU\translate('order_limit') }}<span style="color: red;">*</span>
                                        </label> 
                                        <input type="text" maxlength="2" id="order_limit" name="order_limit" value="{{ $deal['order_limit'] }}" class="form-control"   oninput="this.value = this.value.replace(/[^0-9]/g, '').replace(/^0+/, '').slice(0, 2);">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="quantity" class="title-color font-weight-medium text-capitalize">
                                            {{ \App\CPU\translate('quantity') }}<span style="color: red;">*</span>
                                        </label>
                                        <input type="text" id="quantity" name="quantity" value="{{ $deal['quantity'] }}" maxlength="4" class="form-control" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 4);">
                                        
                                    </div>
                                </div>  
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="start_time" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('start_date') }}<span style="color: red;">*</span></label>
                                        <input type="datetime-local" id="start_time" value="{{ $deal['start_time'] }}" name="start_time" class="form-control">
                                    </div>
                                </div>
                            </div>   
                            <div class="row"> 
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="end_time" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('end_date') }}<span style="color: red;">*</span></label>
                                        <input type="datetime-local" id="end_time" value="{{ $deal['end_time'] }}" name="end_time" class="form-control">
                                        <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                    </div>
                                </div>
                            </div>
                     
    
                            <!-- Buttons -->
                            <div class="d-flex justify-content-end gap-3 mt-3">
                                <!--<button type="reset" id="reset" class="btn btn-secondary px-4">{{ \App\CPU\translate('reset')}}</button>-->
                                <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('update')}}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>



</div>
@endsection

@push('script')
     <script>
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
    
                // endTimeInput.min = minEnd.toISOString().slice(0, 16);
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
    
                 if (!titleInputs[0].value.trim()) {
                    Swal.fire('Title', 'Please enter the Tittle.', 'error');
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
    
                // If "Select All" is selected
                if (selected && selected.includes('all')) {
                    let allOptions = [];
                    $('#free_products option').each(function () {
                        if ($(this).val() !== 'all') {
                            allOptions.push($(this).val());
                        }
                    });
    
                    // Set all options as selected
                    $('#free_products').val(allOptions).trigger('change');
                }
            });
        });
    </script>
    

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
    </script>
    <script>
        function mbimagereadURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#mbImageviewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#mbimageFileUploader").change(function () {
            mbimagereadURL(this);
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
    
    <script>
        

        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>
    @include('shared-partials.image-process._script',[
     'id'=>'banner-image-modal',
     'height'=>170,
     'width'=>1050,
     'multi_image'=>false,
     'route'=>route('image-upload')
     ])

@endpush
