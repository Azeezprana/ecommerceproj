@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Happy Hours Update'))
@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
        <h2 class="h1 mb-0 text-capitalize d-flex gap-2 align-items-center">
            <img width="20" src="{{asset('/public/assets/back-end/img/featured_deal.png')}}" alt="">
            {{\App\CPU\translate('update_happy_hours')}}
        </h2>
        <a class="btn btn--primary" href="{{route('admin.deal.happyhour')}}">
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
                        <form action="{{route('admin.deal.update_happy',[$deal['id']])}}" onsubmit="return validateTime()" 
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
                                <div class="col-lg-6">
                                    <!-- Language Forms -->
                                    <div class="row">
                                        <div class="col-md-12">
                                        @foreach(json_decode($language) as $lang)
                                            <?php
                                            if (count($deal['translations'])) {
                                                $translate = [];
                                                foreach ($deal['translations'] as $t) {
                                                    if ($t->locale == $lang && $t->key == "title") {
                                                        $translate[$lang]['title'] = $t->value;
                                                    }
                                                }
                                            }
                                            ?>
                                            <div class="form-group {{$lang != $default_lang ? 'd-none' : ''}} lang_form" id="{{$lang}}-form">
                                                <input type="text" name="deal_type" value="happy_hours" class="d-none">
                                                <label for="name" class="title-color text-capitalize">{{ \App\CPU\translate('title')}} ({{strtoupper($lang)}})</label>
                                                <input type="text" name="title[]" class="form-control" id="title"
                                                        minlength="3"
                                                        maxlength="50"
                                                        pattern="^(?=.*[A-Za-z0-9])[A-Za-z0-9\-_\.,&\/() ]+$"
                                                        oninput="validateTitle(this)"
                                                        title="Only letters, numbers, spaces, and - _ . , & / ( ) allowed. Must contain at least one letter or number."
                                                       value="{{$lang == $default_lang ? $deal['title'] : ($translate[$lang]['title'] ?? '')}}" 
                                                       maxlength="100" placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('LUX')}}"
                                                       
                                                       {{$lang == $default_lang ? 'required' : ''}}>
                                            </div>
                                            <input type="hidden" name="lang[]" value="{{$lang}}" id="lang">
                                        @endforeach
                                        </div>
                                    </div>
    
                                    <!-- Time Inputs -->
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="start_time" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('start_time') }}</label>
                                                <input type="datetime-local" id="start_time" value="{{ $deal['start_time'] }}" name="start_time" required class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="end_time" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('end_time') }}</label>
                                                <input type="datetime-local" id="end_time" value="{{ $deal['end_time'] }}" name="end_time" required class="form-control">
                                                <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @php($image_sizes_enable = App\CPU\Helpers::get_business_settings('image_sizes_enable'))
                                <!-- Right Column -->
                                <div class="col-lg-6">
                                    <div>
                                            <center>
                                                <img
                                                    class="ratio-4:1"
                                                    id="mbImageviewer"
                                                    src="{{asset('storage/app/public/deal')}}/{{$deal['banner']}}"
                                                    onerror='this.src="{{asset('public/assets/front-end/img/placeholder.png')}}"'
                                                    alt=""/>
                                            </center>
                                            <label for="name" class="mt-3">{{ \App\CPU\translate('Image')}}</label><span
                                                class="ml-1 text-info">( <?php echo $image_sizes_enable == 0 ? (\App\CPU\translate('ratio') . ' 5:1') : ('1600 X 320 ' . \App\CPU\translate('pixels')); ?> )</span>
                                            <br>
                                            <div class="custom-file text-left">
                                               <input type="file" name="image" id="mbimageFileUploader" class="custom-file-input" onchange="validatesFileSize(this)"
                                                        accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
                                                        <span id="fileError" style="color: red;"></span>
                                                <label class="custom-file-label"
                                                        for="mbimageFileUploader">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                            </div>
                                        </div>
                                </div>
                            </div>
    
                            <!-- Buttons -->
                            <div class="d-flex justify-content-end gap-3 mt-3">
                                <button type="reset" id="reset" class="btn btn-secondary" hidden>{{ \App\CPU\translate('reset')}}</button>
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
    const endTimeInput   = document.getElementById('end_time');
    const errorElement   = document.getElementById('timeError');
    const form           = document.querySelector("form");

    /* ---------- DISABLE PAST DATE ---------- */
    const now = new Date();
    const nowISO = now.toISOString().slice(0,16);

    startTimeInput.min = nowISO;
    endTimeInput.min   = nowISO;

    /* ---------- VALIDATE TIME ---------- */
    function validateTime(event) {

        const startTime = startTimeInput.value;
        const endTime   = endTimeInput.value;

        if (!startTime || !endTime) {
            return true;
        }

        const startDate = new Date(startTime);
        const endDate   = new Date(endTime);

        // ❌ End before or equal to start
        if (endDate <= startDate) {
            showError("End time must be greater than start time");
            event?.preventDefault();
            return false;
        }

        // ❌ End date more than 3 months
        const maxEndDate = new Date(startDate);
        maxEndDate.setMonth(maxEndDate.getMonth() + 3);

        if (endDate > maxEndDate) {
            showError("End date can be selected only up to 3 months from start date");
            event?.preventDefault();
            return false;
        }

        hideError();
        return true;
    }

    /* ---------- START TIME CHANGE ---------- */
    startTimeInput.addEventListener('change', function () {

        if (!startTimeInput.value) return;

        const startDate = new Date(startTimeInput.value);

        // Set end min = start
        endTimeInput.min = startTimeInput.value;

        // Set end max = start + 3 months
        const maxEndDate = new Date(startDate);
        maxEndDate.setMonth(maxEndDate.getMonth() + 3);
        endTimeInput.max = maxEndDate.toISOString().slice(0,16);

        // Reset invalid end value
        if (endTimeInput.value) {
            const endDate = new Date(endTimeInput.value);
            if (endDate < startDate || endDate > maxEndDate) {
                endTimeInput.value = "";
            }
        }

        hideError();
    });

    /* ---------- END TIME CHANGE ---------- */
    endTimeInput.addEventListener('change', function () {

        if (!startTimeInput.value) {
            endTimeInput.value = "";
            Swal.fire({
                icon: 'error',
                title: 'Start Time Required',
                text: 'Please select start time first'
            });
            return;
        }

        validateTime();
    });

    /* ---------- FORM SUBMIT ---------- */
    form.addEventListener("submit", function (event) {

        const startTime = startTimeInput.value;
        const endTime   = endTimeInput.value;

        // ❌ Only one selected
        if ((startTime && !endTime) || (!startTime && endTime)) {
            event.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Input',
                text: 'Both start time and end time are required'
            });
            return false;
        }

        // ❌ Time validation failed
        if (!validateTime(event)) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid Time Selection',
                text: errorElement.textContent || "Invalid date/time selection"
            });
            return false;
        }
    });

    /* ---------- ERROR HELPERS ---------- */
    function showError(msg) {
        errorElement.textContent = msg;
        errorElement.classList.remove('d-none');
    }

    function hideError() {
        errorElement.textContent = "";
        errorElement.classList.add('d-none');
    }

});
        
        
        // document.addEventListener("DOMContentLoaded", function () {
        //     const startTimeInput = document.getElementById('start_time');
        //     const endTimeInput = document.getElementById('end_time');
        //     const errorElement = document.getElementById('timeError');
    
        //     function validateTime(event) {
        //         debugger;
        //         const startTime = startTimeInput.value;
        //         const endTime = endTimeInput.value;
    
        //         if (startTime && endTime) {
        //             let startDate = new Date(startTime);
        //             let endDate = new Date(endTime);
    
        //             if (startDate >= endDate) {
        //                 errorElement.classList.remove('d-none'); // Show error message
        //                 event?.preventDefault(); // Prevent form submission if triggered
        //                 return false;
        //             } else {
        //                 errorElement.classList.add('d-none'); // Hide error message
        //                 return true;
        //             }
        //         }
        //     }
    
        //     startTimeInput.addEventListener('change', validateTime);
        //     endTimeInput.addEventListener('change', validateTime);
    
        //     document.querySelector("form").addEventListener("submit", function (event) {
        //         debugger;
        //         debugger;
        //         const startTime = startTimeInput.value;
        //         const endTime = endTimeInput.value;
    
        //         if ((startTime && !endTime) || (!startTime && endTime)) {
        //             event.preventDefault();
        //             Swal.fire({
        //                 icon: 'error',
        //                 title: 'Invalid Input',
        //                 text: "Both start time and end time are required if one is selected!"
        //             });
        //             return false;
        //         }
    
        //         if (!validateTime(event)) {
        //             Swal.fire({
        //                 icon: 'error',
        //                 title: 'Invalid Time Selection',
        //                 text: "End time must be greater than start time!"
        //             });
        //             return false;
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
        

        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>
    
    <script>
        function validateTitle(el) {
            // Remove invalid characters
            el.value = el.value.replace(/[^A-Za-z0-9\-_\.,&\/() ]/g, '');
        
            // Live minlength check
            if (el.value.length > 0 && el.value.length < 3) {
                el.setCustomValidity('Minimum 3 characters required');
            } else {
                el.setCustomValidity('');
            }
        }
    </script>
    @include('shared-partials.image-process._script',[
     'id'=>'banner-image-modal',
     'height'=>170,
     'width'=>1050,
     'multi_image'=>false,
     'route'=>route('image-upload')
     ])

@endpush
