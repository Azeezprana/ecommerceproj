@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Deal Of The Day Update'))
@push('css_or_js')
    <link href="{{asset('public/assets/back-end/css/tags-input.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex gap-2">
            <img width="20" src="{{asset('/public/assets/back-end/img/flash_deal.png')}}" alt="">
            {{\App\CPU\translate('deal_of_the_day_update')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{route('admin.deal.update',[$deal['id']])}}" method="post" onsubmit="return validateTime()" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" enctype="multipart/form-data">
                        @csrf
                        @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
                        @php($language = $language->value ?? null)
                        @php($default_lang = 'en')

                        @php($default_lang = json_decode($language)[0])
                        <ul class="nav nav-tabs w-fit-content mb-4">
                            @foreach(json_decode($language) as $lang)
                                <li class="nav-item text-capitalize">
                                    <a class="nav-link lang_link {{$lang == $default_lang? 'active':''}}"
                                       href="#"
                                       id="{{$lang}}-link">{{\App\CPU\Helpers::get_language_name($lang).'('.strtoupper($lang).')'}}</a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="row">
                            <div class="col-lg-6">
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
                                    <div class="form-group {{$lang != $default_lang ? 'd-none':''}} lang_form" id="{{$lang}}-form">
                                        <input type="text" name="deal_type" value="flash_deal"  class="d-none">
                                        <label for="name" class="title-color">{{ \App\CPU\translate('Title')}} ({{strtoupper($lang)}})</label>
                                        <input type="text" name="title[]" class="form-control" id="title"
                                                minlength="3"
                                                maxlength="50"
                                                pattern="^(?=.*[A-Za-z0-9])[A-Za-z0-9\-_\.,&\/() ]+$"
                                                oninput="validateTitle(this)"
                                                title="Only letters, numbers, spaces, and - _ . , & / ( ) allowed. Must contain at least one letter or number."
                                                value="{{$lang==$default_lang?$deal['title']:($translate[$lang]['title']??'')}}"
                                                placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('LUX')}}"
                                            {{$lang == $default_lang? 'required':''}}>
                                    </div>
                                    <input type="hidden" name="lang[]" value="{{$lang}}" id="lang">
                                @endforeach
                                
                                <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="start_date" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('start_date') }}</label>
                                                <input type="datetime-local" id="start_date" value="{{ $deal['start_time'] }}" name="start_date"  class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="end_date" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('end_date') }}</label>
                                                <input type="datetime-local" id="end_date" value="{{ $deal['end_time'] }}" name="end_date"  class="form-control">
                                                <small id="timeError" class="text-danger d-none">End Date must be greater than Start Date!</small>
                                            </div>
                                        </div>
                                </div>
                                <!--<div class="form-group">-->
                                <!--    <label for="name" class="title-color">{{ \App\CPU\translate('start_date')}}</label>-->
                                <!--    <input type="date" value="{{date('Y-m-d',strtotime($deal['start_date']))}}" name="start_date" required-->
                                <!--           class="form-control">-->
                                <!--</div>-->
                                <!--<div class="form-group">-->
                                <!--    <label for="name" class="title-color">{{ \App\CPU\translate('end_date')}}</label>-->
                                <!--    <input type="date" value="{{date('Y-m-d', strtotime($deal['end_date']))}}" name="end_date" required-->
                                <!--           class="form-control">-->
                                <!--</div>-->
                            </div>

                            <div class="col-lg-6">
                                <div>
                                    <div class="form-group">
                                        <center>
                                            <img class="border radius-10 ratio-4:1 max-w-655px img-fit" id="viewer"
                                            onerror="this.src='{{asset('public/assets/front-end/img/placeholder.png')}}'" src="{{asset('storage/app/public/deal')}}/{{$deal['banner']}}" alt="banner image"/>
                                        </center>
                                    </div>
                                    <div class="form-group">
                                        <label for="name" class="title-color">{{\App\CPU\translate('Upload')}} {{\App\CPU\translate('Image')}}<span class="text-danger">*</span></label>
                                        <span class="text-info ml-0">( {{\App\CPU\translate('ratio')}} 5:1 )</span>
                                        <div id="imageError" class="text-danger mt-2" style="display: none;"></div>
                                        <div class="custom-file text-left">
                                            <input type="file" name="image" id="customFileUpload" class="custom-file-input"
                                                accept=".jpg, .jpeg, .png, .avif, .webp, image/*">
                                            <label class="custom-file-label" for="customFileUpload">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3">
                            <!--<button type="reset" id="reset" class="btn btn-secondary">{{ \App\CPU\translate('reset')}}</button>-->
                            <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('update')}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!--modal-->
    @include('shared-partials.image-process._image-crop-modal',['modal_id'=>'banner-image-modal','width'=>1100,'margin_left'=>'-65%'])
</div>
@endsection

@push('script')
     <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    
     
    <script>
        $(document).ready(function () {
             debugger;
             
             const startTimeInput = document.getElementById('start_date');
              const endTimeInput = document.getElementById('end_date');
              const titleInput  = document.getElementById('title')

    // ✅ Validate on form submit
            $("form").on("submit", function (e) {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
                const title = titleInput.value; 
                
                 if (!title) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Title',
                        text: 'Please select enter Title',
                    }).then(() => {
                        startTimeInput.focus();
                    });
                    return false;
                }
        
                if (!startTime) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing Start Time',
                        text: 'Please select the start time',
                    }).then(() => {
                        startTimeInput.focus();
                    });
                    return false;
                }
        
                if (!endTime) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing End Time',
                        text: 'Please select the end time',
                    }).then(() => {
                        endTimeInput.focus();
                    });
                    return false;
                }
            });

            function showError(message, input) {
                console.log(message);
                $("#imageError").text(message).show();   // show error in div
                input.value = "";                        // reset file input
                $('#viewer').attr('src', "{{asset('public/assets/front-end/img/placeholder.png')}}"); // reset preview
                $('.custom-file-label').text("{{ \App\CPU\translate('choose_file') }}"); // reset label
            }
        
            function readURL(input) {
                if (input.files && input.files[0]) {
                    var file = input.files[0];
                    $("#imageError").hide(); // clear old error
        
                    // 0️⃣ Check file type
                     var allowedTypes = [
                        'image/jpeg',
                        'image/png',
                        'image/avif',
                        'image/webp'
                    ];
                    if (!allowedTypes.includes(file.type)) {
                        showError("Invalid file format. Please upload a JPG or PNG or AVIF or WEBP image.", input);
                        return;
                    }
        
                    // 1️⃣ Check file size (<= 2 MB)
                    if (file.size > 2 * 1024 * 1024) {
                        showError("Image size must not exceed 2 MB.", input);
                        return;
                    }
        
                    // 2️⃣ Check image ratio (5:1)
                    var reader = new FileReader();
                    reader.onload = function (e) {
                        var img = new Image();
                        img.src = e.target.result;
                        img.onload = function () {
                            var ratio = img.width / img.height;
                            var expected = 5 / 1;
        
                            if (Math.abs(ratio - expected) > 0.05) {
                                showError("Please upload an image with a 5:1 aspect ratio.", input);
                                return;
                            }
        
                            // ✅ Passed all checks → preview
                            $('#viewer').attr('src', e.target.result);
                            $('.custom-file-label').text(file.name); // show file name in label
                        };
                    };
                    reader.readAsDataURL(file);
                }
            }
        
            // bind change event
            $("#customFileUpload").change(function () {
                readURL(this);
            });
        });
 

        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>

    <!-- Page level custom scripts -->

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
        document.addEventListener("DOMContentLoaded", function () {
            const startTimeInput = document.getElementById('start_date');
            const endTimeInput = document.getElementById('end_date');
            const errorElement = document.getElementById('timeError');
        
            // Get current datetime in ISO format and trim seconds and milliseconds
            function getNowLocalISO() {
                const now = new Date();
                now.setSeconds(0);
                now.setMilliseconds(0);
                return now.toISOString().slice(0, 16);
            }
        
            // Set min attribute on load
            const now = getNowLocalISO();
            startTimeInput.min = now;
            endTimeInput.min = now;
            
            function setEndDateLimits(startDateStr) {
                const startDate = new Date(startDateStr);
                const now = new Date();
    
                // Set min: max of start date or now
                const minEndDate = new Date(Math.max(startDate.getTime(), now.getTime()));
                minEndDate.setSeconds(0, 0);
                endTimeInput.min = minEndDate.toISOString().slice(0, 16);
    
                // Set max: 1 month after start date
                const maxEndDate = new Date(startDate);
                maxEndDate.setMonth(maxEndDate.getMonth() + 1);
                endTimeInput.max = maxEndDate.toISOString().slice(0, 16);
            }
        
            function validateTime(event) {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
                
               if (!startTime && !endTime) return true;
               if (startTime) setEndDateLimits(startTime);
               
                if (!startTime && !endTime) {
                    return true;
                }
        
                if (startTime) {
                    // Make sure endTime can't be set before startTime or now
                    const startDate = new Date(startTime);
                    const minEnd = new Date(Math.max(startDate.getTime(), new Date().getTime()));
                    const minEndISO = new Date(minEnd.setSeconds(0, 0)).toISOString().slice(0, 16);
                    endTimeInput.min = minEndISO;
                }
        
                if (startTime && endTime) {
                    let startDate = new Date(startTime);
                    let endDate = new Date(endTime);
                    
                    // 🔹 Time-only check (HH:mm)
                    const startMinutes = startDate.getHours() * 60 + startDate.getMinutes();
                    const endMinutes = endDate.getHours() * 60 + endDate.getMinutes();
                
        
                    if (startDate >= endDate) {
                        errorElement.classList.remove('d-none');
                        event?.preventDefault();
                        return false;
                    } else if(endMinutes == startMinutes){
                        errorElement.classList.remove('d-none');
                        event?.preventDefault();
                        return false;
                    }else {
                        errorElement.classList.add('d-none');
                        return true;
                    }
                    
                    
                   
                }
        
                return true;
            }
        
            startTimeInput.addEventListener('change', function () {
                validateTime();
                if (startTimeInput.value) {
                    const startDate = new Date(startTimeInput.value);
                    const now = new Date();
                    const minEndDate = new Date(Math.max(startDate, now));
                    endTimeInput.min = new Date(minEndDate.setSeconds(0, 0)).toISOString().slice(0, 16);
                }
            });
        
            endTimeInput.addEventListener('change', validateTime);
        
            document.querySelector("form").addEventListener("submit", function (event) {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
        
                if ((startTime && !endTime) || (!startTime && endTime)) {
                    event.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Input',
                        text: "Both start time and end time are required if one is selected!"
                    });
                    return false;
                }
        
                if (!validateTime(event)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Time Selection',
                        text: "End time must be greater than start time!"
                    });
                    return false;
                }
            });
        });
    </script>
    
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll("input[name='title[]']").forEach(function(input) {
            input.addEventListener("keydown", function(e) {
                if (e.key === " " && this.selectionStart === 0) {
                    e.preventDefault(); // block space if it's the first character
                }
            });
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
