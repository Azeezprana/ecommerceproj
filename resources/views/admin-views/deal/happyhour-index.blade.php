@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Happy Hours'))
@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/flash_deal.png')}}" alt="">
                {{\App\CPU\translate('happy_hours')}}
            </h2>
        </div>
        <!-- End Page Title -->

       <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{route('admin.deal.flash_happyhours')}}" method="post" onsubmit="return validateTime()" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" enctype="multipart/form-data">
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
                            <div class="col-lg-6">
                                @foreach(json_decode($language) as $lang)
                                    <div class="{{$lang != $default_lang ? 'd-none':''}} lang_form" id="{{$lang}}-form">
                                        <input type="text" name="deal_type" value="happy_hours"  class="d-none">
                                        <div class="form-group">
                                            <label for="name" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('Title')}} ({{strtoupper($lang)}})</label>
                                            <input type="text"
                                                   name="title[]"
                                                   class="form-control"
                                                   id="title_{{ $lang }}"
                                                   minlength="3"
                                                   maxlength="50"
                                                   pattern="^(?=.*[A-Za-z0-9])[A-Za-z0-9\-_\.,&\/() ]+$"
                                                   oninput="validateTitle(this)"
                                                   title="Only letters, numbers, spaces, and - _ . , & / ( ) allowed. Must contain at least one letter or number."
                                                   placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('LUX')}}"
                                                   {{$lang == $default_lang ? 'required' : ''}}>
                                        </div>
                                    </div>
                                    <input type="hidden" name="lang[]" value="{{$lang}}" id="lang">
                                @endforeach
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="start_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('start_time') }}
                                            </label>
                                            <input type="datetime-local" id="start_time" name="start_time" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="end_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('end_time') }}
                                            </label>
                                            <input type="datetime-local" id="end_time" name="end_time" class="form-control">
                                            <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="alert alert-danger d-none" id="timeError">
                                    End time must be greater than start time.
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <div class="text-center">
                                        <img class="border radius-10 ratio-4:1 max-w-655px w-100" id="viewer"
                                            src="{{asset('public/assets/front-end/img/placeholder.png')}}" alt="banner image"/>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="name" class="title-color font-weight-medium text-capitalize">{{\App\CPU\translate('Upload_image')}}</label>
                                    <span class="text-info ml-1">( {{\App\CPU\translate('ratio')}} 5:1 )</span>
                                    <div class="custom-file text-left">
                                        <input type="file"
                                               name="image"
                                               id="customFileUpload"
                                               onchange="validateFileSize(this)"
                                               class="custom-file-input"
                                               accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
                                        
                                        <div id="imageError" class="text-danger mt-2 d-none"></div>
                                       
                                            <span id="fileError" style="color: red;"></span>
                                        <label class="custom-file-label text-capitalize" for="customFileUpload">{{\App\CPU\translate('choose_file')}}</label>
                                    </div>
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
                                    {{ \App\CPU\translate('happy_hours')}} {{ \App\CPU\translate('Deals')}}
                                    <span class="badge badge-soft-dark radius-50 fz-12">{{ $happy_deals->total() }}</span>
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
                                               placeholder="{{\App\CPU\translate('Search by Title')}}" aria-label="Search orders" value="{{ $search }}" required>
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
                            <th>{{ \App\CPU\translate('happy_hour_Id')}}</th>
                            <th>{{ \App\CPU\translate('Title')}}</th>
                            <th>{{ \App\CPU\translate('Duration')}}</th>
                            <th>{{ \App\CPU\translate('status')}}</th>
                            <th>{{ \App\CPU\translate('active_products')}}</th>
                            <th>{{ \App\CPU\translate('publish')}}</th>
                            <th class="text-center">{{ \App\CPU\translate('action')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($happy_deals as $deal)
                                <tr>
                                    <th>{{ $loop->iteration }}</th> <!-- Iteration number -->
                                    <td class="text-center text-capitalize">
                                        <span class="badge badge-soft-info fz-12">
                                           {{ $deal->Branch['name'] ?? ''}}
                                        </span>
                                    </td>
                                    <td>{{$deal->id}}</td>
                                    <td>{{ $deal['title'] }}</td> <!-- Deal title -->
                                    <td>
                                        <div>
                                            {{ date('d M Y h:i A', strtotime($deal['start_time'])) }} -
                                        </div>
                                        <div>
                                            {{ date('d M Y h:i A', strtotime($deal['end_time'])) }}
                                        </div> </td>  
                                    <?php
                                        $now = \Carbon\Carbon::now();
                                        $start = \Carbon\Carbon::parse($deal->start_time);
                                        $end = \Carbon\Carbon::parse($deal->end_time);
                                    ?>    
                                    <td>
                                        {{-- 🔴 Deal manually disabled --}}
                                        @if ($deal->status == 0)
                                            <span class="badge badge-soft-secondary">
                                                {{ \App\CPU\translate('disabled') }}
                                            </span>
                                    
                                        {{-- 🔴 Deal expired --}}
                                        @elseif ($now->greaterThan($end))
                                            <span class="badge badge-soft-danger">
                                                {{ \App\CPU\translate('expired') }}
                                            </span>
                                    
                                        {{-- 🟡 Deal not started yet --}}
                                        @elseif ($now->lessThan($start))
                                            <span class="badge badge-soft-warning">
                                                {{ \App\CPU\translate('in-active') }}
                                            </span>
                                    
                                        {{-- 🟢 Deal is live --}}
                                        @else
                                            <span class="badge badge-soft-success">
                                                {{ \App\CPU\translate('active') }}
                                            </span>
                                        @endif
                                    </td>
                                    <!--<td>-->
                                    <!--  @if($deal['status'] == 1) <!-- Status field determines if it's active -->
                                    <!--    <span class="badge badge-soft-success"> {{ \App\CPU\translate('active') }} </span>-->
                                    <!--@else-->
                                    <!--    <span class="badge badge-soft-danger"> {{ \App\CPU\translate('expired') }} </span>-->
                                    <!--@endif-->
                                    <!--</td> <!-- Status of the deal based on end date -->
                                    <td>{{ $deal->products_count }}</td>
                                    <td>
                                        <label class="switcher">
                                            <input type="checkbox" class="switcher_input status check_uncheck" id="{{ $deal['id'] }}" {{ $deal['status'] == 1 ? 'checked' : '' }}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td> <!-- Status toggle button -->
                                    
                                    <?php
                                        $now = \Carbon\Carbon::now();
                                        $start = \Carbon\Carbon::parse($deal['start_time']);
                                        $end = \Carbon\Carbon::parse($deal['end_time']);
                                    ?>
                            
                                    <td>
                                        <div class="d-flex align-items-center justify-content-center gap-10">
                                            <a class="h-30 d-flex gap-2 align-items-center btn btn-soft-info btn-sm border-info" href="{{ route('admin.deal.add-product-happy-hour',[$deal['id']]) }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="9" height="9" viewBox="0 0 9 9" fill="none" class="svg replaced-svg">
                                                    <path d="M9 3.9375H5.0625V0H3.9375V3.9375H0V5.0625H3.9375V9H5.0625V5.0625H9V3.9375Z" fill="#00A3AD"></path>
                                                </svg>
                                                {{ \App\CPU\translate('Add_Product') }}
                                            </a>
                            
                                            @if($now->lt($start))
                                                <a title="{{ trans('Edit') }}" href="{{ route('admin.deal.happy-edit', [$deal['id']]) }}" class="btn btn-outline--primary btn-sm">
                                                    <i class="tio-edit"></i>
                                                </a>
                                            @else
                                                <button title="{{ trans('Edit (Disabled)') }}" class="btn btn-outline-secondary btn-sm" disabled>
                                                    <i class="tio-edit"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td> <!-- Action buttons -->
                                </tr>
                            @endforeach

                            </tbody>
                        </table>
                    </div>


                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {{$happy_deals->links()}}
                        </div>
                    </div>

                    @if(count($happy_deals)==0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                            <p class="mb-0">{{\App\CPU\translate('No data to show')}}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
     <script>
         
         document.addEventListener("DOMContentLoaded", function () {

    const form = document.querySelector("form");
    const startInput = document.getElementById("start_time");
    const endInput = document.getElementById("end_time");
    const timeError = document.getElementById("timeError");

    const imageInput = document.getElementById("customFileUpload");
    const imageError = document.getElementById("imageError");
    const viewer = document.getElementById("viewer");

    /* ---------------- SET MIN DATE (NO BACK DATE) ---------------- */
    const now = new Date();
    const nowISO = now.toISOString().slice(0,16);

    startInput.min = nowISO;
    endInput.min   = nowISO;

    /* ---------------- TITLE ---------------- */
    window.validateTitle = function(el){
        el.value = el.value.replace(/[^A-Za-z0-9\-_\.,&\/() ]/g,'');
        if(el.value.startsWith(' ')){
            el.value = el.value.trimStart();
        }
        if(el.value.length > 0 && el.value.length < 3){
            el.setCustomValidity("Minimum 3 characters required");
        }else{
            el.setCustomValidity("");
        }
    };

    /* ---------------- START DATE CHANGE ---------------- */
    startInput.addEventListener("change", function () {

        if (!startInput.value) return;

        const startDate = new Date(startInput.value);

        // Set END min = START
        endInput.min = startInput.value;

        // Set END max = START + 3 months
        const maxEndDate = new Date(startDate);
        maxEndDate.setMonth(maxEndDate.getMonth() + 3);
        endInput.max = maxEndDate.toISOString().slice(0,16);

        // Reset invalid end date
        if (endInput.value) {
            const endDate = new Date(endInput.value);
            if (endDate < startDate || endDate > maxEndDate) {
                endInput.value = "";
            }
        }

        hideTimeError();
    });

    /* ---------------- END DATE CHANGE ---------------- */
    endInput.addEventListener("change", function () {

        if (!startInput.value) {
            endInput.value = "";
            Swal.fire("Start Date Required", "Please select start date first", "error");
            return;
        }

        const startDate = new Date(startInput.value);
        const endDate   = new Date(endInput.value);

        const maxEndDate = new Date(startDate);
        maxEndDate.setMonth(maxEndDate.getMonth() + 3);

        if (endDate < startDate) {
            showTimeError("End date must be greater than start date");
            endInput.value = "";
            return;
        }

        if (endDate > maxEndDate) {
            showTimeError("End date can be selected only up to 3 months from start date");
            endInput.value = "";
            return;
        }

        hideTimeError();
    });

    /* ---------------- IMAGE ---------------- */
    function validateImage(){
        if(!imageInput.value){
            imageError.textContent = "Please upload an image";
            imageError.classList.remove("d-none");
            return Promise.resolve(false);
        }

        const file = imageInput.files[0];
        const allowed = ["image/jpeg","image/png","image/webp","image/avif"];

        if(!allowed.includes(file.type)){
            imageError.textContent = "Invalid image format";
            imageError.classList.remove("d-none");
            return Promise.resolve(false);
        }

        if(file.size > 2 * 1024 * 1024){
            imageError.textContent = "Image must be under 2MB";
            imageError.classList.remove("d-none");
            return Promise.resolve(false);
        }

        return new Promise(resolve=>{
            const reader = new FileReader();
            reader.onload = function(e){
                const img = new Image();
                img.onload = function(){
                    const ratio = img.width / img.height;
                    if(Math.abs(ratio - 5) > 0.05){
                        imageError.textContent = "Image ratio must be 5:1";
                        imageError.classList.remove("d-none");
                        resolve(false);
                    }else{
                        imageError.classList.add("d-none");
                        viewer.src = e.target.result;
                        resolve(true);
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }
    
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

    /* ---------------- FORM SUBMIT ---------------- */
    form.addEventListener("submit", async function(e){
        e.preventDefault();
        
        const startTime = startInput.value;
        const endTime   = endInput.value;
        
        const start = parseLocalDateTime(startTime);
        const end   = parseLocalDateTime(endTime);
    
        const startMinutes = getMinutesOfDay(start);
        const endMinutes   = getMinutesOfDay(end);
    
        if (endMinutes <= startMinutes) {
    
            e.preventDefault();
    
            Swal.fire(
                'Invalid Time',
                'End time must be greater than start time',
                'error'
            );
    
            endTimeInput.focus();
            return false;
        }

        if (!startInput.value || !endInput.value) {
            Swal.fire("Time Required", "Please select start and end date", "error");
            return;
        }

        const imgOk = await validateImage();
        if (!imgOk) {
            Swal.fire("Image Error", "Invalid image upload", "error");
            return;
        }

        form.submit();
    });

    /* ---------------- IMAGE PREVIEW ---------------- */
    imageInput.addEventListener("change", validateImage);

    /* ---------------- LANGUAGE SWITCH ---------------- */
    document.querySelectorAll(".lang_link").forEach(link=>{
        link.addEventListener("click",function(e){
            e.preventDefault();
            document.querySelectorAll(".lang_link").forEach(l=>l.classList.remove("active"));
            document.querySelectorAll(".lang_form").forEach(f=>f.classList.add("d-none"));
            this.classList.add("active");
            document.getElementById(this.id.split("-")[0]+"-form").classList.remove("d-none");
        });
    });

    /* ---------------- ERROR HELPERS ---------------- */
    function showTimeError(msg){
        timeError.textContent = msg;
        timeError.classList.remove("d-none");
    }

    function hideTimeError(){
        timeError.textContent = "";
        timeError.classList.add("d-none");
    }

});
         
    //     document.addEventListener("DOMContentLoaded", function () {
        
    //     const form = document.querySelector("form");
    //     const startInput = document.getElementById("start_time");
    //     const endInput = document.getElementById("end_time");
    //     const timeError = document.getElementById("timeError");
    //     const imageInput = document.getElementById("customFileUpload");
    //     const imageError = document.getElementById("imageError");
    //     const viewer = document.getElementById("viewer");
        
    //     /* ---------------- TITLE ---------------- */
    //     window.validateTitle = function(el){
    //         el.value = el.value.replace(/[^A-Za-z0-9\-_\.,&\/() ]/g,'');
    //         if(el.value.startsWith(' ')){
    //             el.value = el.value.trimStart();
    //         }
    //         if(el.value.length>0 && el.value.length<3){
    //             el.setCustomValidity("Minimum 3 characters required");
    //         }else{
    //             el.setCustomValidity("");
    //         }
    //     };
        
    //     /* ---------------- TIME ---------------- */
    //     function validateTime(){
    //         if(!startInput.value || !endInput.value){
    //             Swal.fire("Time","Start & End time required","error");
    //             return false;
    //         }
    //         const start = new Date(startInput.value);
    //         const end   = new Date(endInput.value);
        
    //         // 🔹 Time-only check (HH:mm)
    //         const startMinutes = start.getHours() * 60 + start.getMinutes();
    //         const endMinutes = end.getHours() * 60 + end.getMinutes();
            
    //         if(end <= start){
    //             timeError.classList.remove("d-none");
    //             return false;
    //         }
            
    //         if(endMinutes <= startMinutes){
    //             timeError.classList.remove("d-none");
    //             return false;
    //         }
    //         timeError.classList.add("d-none");
    //         return true;
    //     }
        
    //     /* ---------------- IMAGE ---------------- */
    //     function validateImage(){
    //         if(!imageInput.value){
    //             imageError.textContent = "Please upload an image";
    //             imageError.classList.remove("d-none");
    //             return Promise.resolve(false);
    //         }
        
    //         const file = imageInput.files[0];
    //         const allowed = ["image/jpeg","image/png","image/webp","image/avif"];
        
    //         if(!allowed.includes(file.type)){
    //             imageError.textContent = "Invalid image format";
    //             imageError.classList.remove("d-none");
    //             return Promise.resolve(false);
    //         }
        
    //         if(file.size > 2 * 1024 * 1024){
    //             imageError.textContent = "Image must be under 2MB";
    //             imageError.classList.remove("d-none");
    //             return Promise.resolve(false);
    //         }
        
    //         return new Promise(resolve=>{
    //             const reader = new FileReader();
    //             reader.onload = function(e){
    //                 const img = new Image();
    //                 img.onload = function(){
    //                     const ratio = img.width / img.height;
    //                     if(Math.abs(ratio - 5) > 0.05){
    //                         imageError.textContent = "Image ratio must be 5:1";
    //                         imageError.classList.remove("d-none");
    //                         resolve(false);
    //                     }else{
    //                         imageError.classList.add("d-none");
    //                         viewer.src = e.target.result;
    //                         resolve(true);
    //                     }
    //                 };
    //                 img.src = e.target.result;
    //             };
    //             reader.readAsDataURL(file);
    //         });
    //     }
        
    //     /* ---------------- SUBMIT ---------------- */
    //     form.addEventListener("submit", async function(e){
    //         e.preventDefault();
        
    //         if(!validateTime()) return;
        
    //         const imgOk = await validateImage();
    //         if(!imgOk){
    //             Swal.fire("Image","Invalid image upload","error");
    //             return;
    //         }
        
    //         form.submit();
    //     });
        
    //     /* ---------------- PREVIEW ---------------- */
    //     imageInput.addEventListener("change", validateImage);
        
    //     /* ---------------- LANGUAGE SWITCH ---------------- */
    //     document.querySelectorAll(".lang_link").forEach(link=>{
    //         link.addEventListener("click",function(e){
    //             e.preventDefault();
    //             document.querySelectorAll(".lang_link").forEach(l=>l.classList.remove("active"));
    //             document.querySelectorAll(".lang_form").forEach(f=>f.classList.add("d-none"));
    //             this.classList.add("active");
    //             document.getElementById(this.id.split("-")[0]+"-form").classList.remove("d-none");
    //         });
    //     });
        
    //     });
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
        $(document).on('change', '.featured', function () {
            var id = $(this).attr("id");
            if ($(this).prop("checked") == true) {
                var featured = 1;
            } else if ($(this).prop("checked") == false) {
                var featured = 0;
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('admin.deal.featured-update')}}",
                method: 'POST',
                data: {
                    id: id,
                    featured: featured
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    // location.reload();
                }
            });
        });
        $(document).on('change', '.status', function () {
            var id = $(this).attr("id");
            if ($(this).prop("checked") === true) {
                var status = 1;
            } else if ($(this).prop("checked") === false) {
                var status = 0;
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('admin.deal.happy-status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    setTimeout(function (){
                        location.reload();
                    },1000);
                }
            });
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
@endpush
