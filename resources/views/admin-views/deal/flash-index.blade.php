@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Deal of the Day'))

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
            {{\App\CPU\translate('deal_of_the_day')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form id="dealForm" action="{{route('admin.deal.flash')}}" method="post" onsubmit="return validateTime()" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" enctype="multipart/form-data">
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
                                        <input type="text" name="deal_type" value="flash_deal"  class="d-none">
                                        <div class="form-group">
                                            <label for="name" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('Title')}} ({{strtoupper($lang)}})</label>
                                            <input type="text"
                                                   name="title[]"
                                                   class="form-control"
                                                   id="title"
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
                                            <input type="datetime-local" id="start_date" name="start_date"  class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="end_time" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('end_time') }}
                                            </label>
                                            <input type="datetime-local" id="end_date" name="end_date" class="form-control">
                                            <small id="timeError" class="text-danger d-none">End time must be greater than start time!</small>
                                        </div>
                                    </div> 
                               </div>
                                 <div class="alert alert-danger d-none" id="timeError">
                                    End time must be greater than start time.
                                </div>
                                
                                
                                <!--<div class="form-group">-->
                                <!--    <label for="name" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('start_date')}}</label>-->
                                <!--    <input type="date" name="start_date" required class="form-control">-->
                                <!--</div>-->
                                <!--<div class="form-group">-->
                                <!--    <label for="name" class="title-color font-weight-medium text-capitalize">{{ \App\CPU\translate('end_date')}}</label>-->
                                <!--    <input type="date" name="end_date" required class="form-control">-->
                                <!--</div>-->
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <div class="text-center">
                                        <img class="border radius-10 ratio-4:1 max-w-655px w-100" id="viewer"
                                            src="{{asset('public/assets/front-end/img/placeholder.png')}}" alt="banner image"/>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="name" class="title-color font-weight-medium text-capitalize">{{\App\CPU\translate('Upload_image')}}<span class="text-danger">*</span></label>
                                    <span class="text-info ml-1">( {{\App\CPU\translate('ratio')}} 5:1 )</span>
                                    <div id="imageError" class="text-danger mt-2" style="display: none;"></div>
                                    <div class="custom-file text-left">
                                        <!--<input type="file" name="image" id="customFileUpload" class="custom-file-input"-->
                                        <!--    accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">-->
                                        <input type="file" 
                                               name="image" 
                                               id="customFileUpload" 
                                               class="custom-file-input"
                                               accept=".jpg, .jpeg, .png,.avif, .webp, image/*">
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

    <div class="row mt-20">
        <div class="col-md-12">
            <div class="card">
                <div class="px-3 py-4">
                    <div class="row align-items-center">
                        <div class="col-sm-4 col-md-6 col-lg-8 mb-2 mb-sm-0">
                            <h5 class="mb-0 text-capitalize d-flex gap-2">
                                {{ \App\CPU\translate('deal_of_the_day_table')}}
                                <span class="badge badge-soft-dark radius-50 fz-12">{{ $flash_deal->total() }}</span>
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
                            class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                        <thead class="thead-light thead-50 text-capitalize">
                        <tr>
                            <th>{{ \App\CPU\translate('SL')}}</th>
                            <th>{{ \App\CPU\translate('Branch')}}</th>
                            <th>{{ \App\CPU\translate('deal_Id')}}</th>
                            <th>{{ \App\CPU\translate('Image')}}</th>
                            <th>{{ \App\CPU\translate('Title')}}</th>
                            <th>{{ \App\CPU\translate('Duration')}}</th>
                            <th>{{ \App\CPU\translate('status')}}</th>
                            <th>{{ \App\CPU\translate('active_products')}}</th>
                            <th>{{ \App\CPU\translate('publish')}}</th>
                            <th class="text-center">{{ \App\CPU\translate('action')}}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($flash_deal as $k=>$deal)
                            <tr>
                                <td>{{$flash_deal->firstItem()+ $k}}</td>
                                <td class="text-center text-capitalize">
                                        <span class="badge badge-soft-info fz-12">
                                           {{ $deal->Branch['name'] ?? ''}}
                                        </span>
                                    </td>
                                <td>{{$deal->id}}</td>
                                <td>

                                    <img class="ratio-5:1" width="100"

                                         onerror="this.src='{{asset('public/assets/front-end/img/placeholder.png')}}'"

                                         src="{{asset('storage/app/public/deal')}}/{{$deal['banner']}}">

                                </td>
                                <td><span class="font-weight-semibold">{{$deal['title']}}</span></td>
                                <!--<td>{{date('d-M-y',strtotime($deal['start_date']))}} - {{date('d-M-y',strtotime($deal['end_date']))}}</td> -->
                                <td>
                                    <div>
                                       {{ !empty($deal['start_time']) ? date('D d M Y h:i A', strtotime($deal['start_time'])) : '' }} 
                                    </div>
                                    <div>   
                                       {{ !empty($deal['start_time']) ? date('D d M Y h:i A', strtotime($deal['end_time'])) : '' }}
                                    </div> 
                                </td>   
                                   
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
                                <!--    @if(\Carbon\Carbon::parse($deal['end_time'])->isPast())-->
                                <!--        <span class="badge badge-soft-danger">{{ \App\CPU\translate('expired')}} </span>-->
                                <!--    @else-->
                                <!--        <span class="badge badge-soft-success"> {{ \App\CPU\translate('active')}} </span>-->
                                <!--    @endif-->
                                <!--</td> -->
                                <td>{{ $deal->products_count }}</td>
                                <td>
                                    <label class="switcher">
                                        <input type="checkbox" class="switcher_input status check_uncheck"
                                                id="{{$deal['id']}}" {{$deal->status == 1?'checked':''}}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>
                                
                                 <?php
                                        $now = \Carbon\Carbon::now();
                                        $start = \Carbon\Carbon::parse($deal['start_time']);
                                        $end = \Carbon\Carbon::parse($deal['end_time']);
                                  ?>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-10">
                                        <a class="h-30 d-flex gap-2 align-items-center btn btn-soft-info btn-sm border-info" href="{{route('admin.deal.add-product',[$deal['id']])}}">
                                            <img src="{{asset('/public/assets/back-end/img/plus.svg')}}" class="svg" alt="">
                                            {{\App\CPU\translate('Add Product')}}
                                        </a>


                                        @if($now->lt($start))
                                                <a title="{{\App\CPU\translate('Edit')}}"
                                                    href="{{route('admin.deal.update',[$deal['id']])}}"
                                                    class="btn btn-outline--primary btn-sm edit">
                                                    <i class="tio-edit"></i>
                                                </a>
                                            @else
                                                <button title="{{ trans('Edit (Disabled)') }}" class="btn btn-outline-secondary btn-sm" disabled>
                                                    <i class="tio-edit"></i>
                                                </button>
                                            @endif

                                        <!--<a title="{{\App\CPU\translate('Edit')}}"-->
                                        <!--    href="{{route('admin.deal.update',[$deal['id']])}}"-->
                                        <!--    class="btn btn-outline--primary btn-sm edit">-->
                                        <!--    <i class="tio-edit"></i>-->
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
                        {{$flash_deal->links()}}
                    </div>
                </div>

                @if(count($flash_deal)==0)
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
    <!-- Page level plugins -->
       <script src="{{asset('public/assets/back-end')}}/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <!-- Page level custom scripts -->

    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    <script>
        
        $(document).ready(function () {

        const dealForm       = $("#dealForm");
        const startTimeInput = $("#start_date");
        const endTimeInput   = $("#end_date");
        const titleInput     = $("#title");
        const imageInput     = $("#customFileUpload");
    
        /* =========================
           DEAL FORM VALIDATION ONLY
        ========================== */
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
        dealForm.on("submit", function (e) {
    
            const startTime = startTimeInput.val();
            const endTime   = endTimeInput.val();
            const title     = titleInput.val();
            const image     = imageInput.val();
            
            const startStr = startTimeInput.val();
            const endStr   = endTimeInput.val();
        
            const start = parseLocalDateTime(startStr);
            const end   = parseLocalDateTime(endStr);
        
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
    
            if (!title) {
                e.preventDefault();
                Swal.fire('Title Error', 'Please enter title', 'error');
                titleInput.focus();
                return false;
            }
    
            if (!startTime) {
                e.preventDefault();
                Swal.fire('Time Error', 'Please select start time', 'error');
                startTimeInput.focus();
                return false;
            }
    
            if (!endTime) {
                e.preventDefault();
                Swal.fire('Time Error', 'Please select end time', 'error');
                endTimeInput.focus();
                return false;
            }
    
            if (new Date(endTime) <= new Date(startTime)) {
                e.preventDefault();
                Swal.fire('Invalid Time', 'End time must be greater than start time', 'error');
                endTimeInput.focus();
                return false;
            }
    
            if (!image) {
                e.preventDefault();
                Swal.fire('Image Error', 'Please upload deal image', 'error');
                return false;
            }
    
            return true;
        });

    
        /* =========================
           IMAGE VALIDATION
        ========================== */
        function showError(message, input) {
            $("#imageError").text(message).show();
            input.value = "";
            $('#viewer').attr('src', "{{asset('public/assets/front-end/img/placeholder.png')}}");
            $('.custom-file-label').text("{{ \App\CPU\translate('choose_file') }}");
        }
    
        function readURL(input) {
            if (input.files && input.files[0]) {
                var file = input.files[0];
                $("#imageError").hide();
    
                const allowedTypes = ['image/jpeg','image/png','image/avif','image/webp'];
    
                if (!allowedTypes.includes(file.type)) {
                    showError("Invalid image format", input);
                    return;
                }
    
                if (file.size > 2 * 1024 * 1024) {
                    showError("Image size must be less than 2MB", input);
                    return;
                }
    
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = new Image();
                    img.src = e.target.result;
    
                    img.onload = function () {
                        const ratio = img.width / img.height;
                        if (Math.abs(ratio - 5) > 0.05) {
                            showError("Image ratio must be 5:1", input);
                            return;
                        }
    
                        $('#viewer').attr('src', e.target.result);
                        $('.custom-file-label').text(file.name);
                    };
                };
                reader.readAsDataURL(file);
            }
        }
    
        $("#customFileUpload").on("change", function () {
            readURL(this);
        });
    
    });
    
    /* =========================
       STATUS TOGGLE (UNCHANGED)
    ========================== */
    $(document).on('change', '.status', function () {
    
        const id = $(this).attr("id");
        const status = $(this).prop("checked") ? 1 : 0;
    
        $.ajax({
            url: "{{route('admin.deal.status-update')}}",
            method: 'POST',
            data: {
                id: id,
                status: status,
                _token: "{{csrf_token()}}"
            },
            success: function () {
                toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                setTimeout(() => location.reload(), 1000);
            }
        });
    });
        
        
    //      $(document).ready(function () {
    //          debugger;
             
    //           const startTimeInput = document.getElementById('start_date');
    //           const endTimeInput = document.getElementById('end_date');
    //           const titleInput  = document.getElementById('title')

    // // ✅ Validate on form submit
    //         $("form").on("submit", function (e) {
    //             const startTime = startTimeInput.value;
    //             const endTime = endTimeInput.value;
    //             const title = titleInput.value; 
                
    //              if (!title) {
    //                 e.preventDefault();
    //                 Swal.fire({
    //                     icon: 'error',
    //                     title: 'Title',
    //                     text: 'Please select enter Title',
    //                 }).then(() => {
    //                     startTimeInput.focus();
    //                 });
    //                 return false;
    //             }
        
    //             if (!startTime) {
    //                 e.preventDefault();
    //                 Swal.fire({
    //                     icon: 'error',
    //                     title: 'Missing Start Time',
    //                     text: 'Please select the start time',
    //                 }).then(() => {
    //                     startTimeInput.focus();
    //                 });
    //                 return false;
    //             }
        
    //             if (!endTime) {
    //                 e.preventDefault();
    //                 Swal.fire({
    //                     icon: 'error',
    //                     title: 'Missing End Time',
    //                     text: 'Please select the end time',
    //                 }).then(() => {
    //                     endTimeInput.focus();
    //                 });
    //                 return false;
    //             }
    //         });

    //         function showError(message, input) {
    //             console.log(message);
    //             $("#imageError").text(message).show();   // show error in div
    //             input.value = "";                        // reset file input
    //             $('#viewer').attr('src', "{{asset('public/assets/front-end/img/placeholder.png')}}"); // reset preview
    //             $('.custom-file-label').text("{{ \App\CPU\translate('choose_file') }}"); // reset label
    //         }
        
    //         function readURL(input) {
    //             if (input.files && input.files[0]) {
    //                 var file = input.files[0];
    //                 $("#imageError").hide(); // clear old error
        
    //                 // 0️⃣ Check file type
                    
    //                 var allowedTypes = [
    //                     'image/jpeg',
    //                     'image/png',
    //                     'image/avif',
    //                     'image/webp'
    //                 ];


    //                 if (!allowedTypes.includes(file.type)) {
    //                     showError("Invalid file format. Please upload a JPG or PNG or AVIF or WEBP image.", input);
    //                     return;
    //                 }
        
    //                 // 1️⃣ Check file size (<= 2 MB)
    //                 if (file.size > 2 * 1024 * 1024) {
    //                     showError("Image size must not exceed 2 MB.", input);
    //                     return;
    //                 }
        
    //                 // 2️⃣ Check image ratio (5:1)
    //                 var reader = new FileReader();
    //                 reader.onload = function (e) {
    //                     var img = new Image();
    //                     img.src = e.target.result;
    //                     img.onload = function () {
    //                         var ratio = img.width / img.height;
    //                         var expected = 5 / 1;
        
    //                         if (Math.abs(ratio - expected) > 0.05) {
    //                             showError("Please upload an image with a 5:1 aspect ratio.", input);
    //                             return;
    //                         }
        
    //                         // ✅ Passed all checks → preview
    //                         $('#viewer').attr('src', e.target.result);
    //                         $('.custom-file-label').text(file.name); // show file name in label
    //                     };
    //                 };
    //                 reader.readAsDataURL(file);
    //             }
    //         }
        
    //         // bind change event
    //         $("#customFileUpload").change(function () {
    //             readURL(this);
    //         });
    //     });

    //     $(".js-example-theme-single").select2({
    //         theme: "classic"
    //     });

    //     $(".js-example-responsive").select2({
    //         width: 'resolve'
    //     });

    //     // Call the dataTables jQuery plugin
    //     $(document).ready(function () {
    //         $('#dataTable').DataTable();
    //     });

    //     $(document).on('change', '.status', function () {
    //         var id = $(this).attr("id");
    //         if ($(this).prop("checked") == true) {
    //             var status = 1;
    //         } else if ($(this).prop("checked") == false) {
    //             var status = 0;
    //         }
    //         $.ajaxSetup({
    //             headers: {
    //                 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
    //             }
    //         });
    //         $.ajax({
    //             url: "{{route('admin.deal.status-update')}}",
    //             method: 'POST',
    //             data: {
    //                 id: id,
    //                 status: status
    //             },
    //             success: function () {
    //                 toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
    //                 setTimeout(function (){
    //                     location.reload()
    //                 },1000);
    //             }
    //         });
    //     });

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

        
            function validateTime(event = null) {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
            
                if (!startTime || !endTime) return true;
            
                const startDate = new Date(startTime);
                const endDate = new Date(endTime);
            
                // ❌ Full datetime check
                if (endDate <= startDate) {
                    errorElement.classList.remove('d-none');
                    event?.preventDefault();
                    return false;
                }
            
                // 🔹 Time-only check (HH:mm)
                const startMinutes = startDate.getHours() * 60 + startDate.getMinutes();
                const endMinutes = endDate.getHours() * 60 + endDate.getMinutes();
            
                if (endMinutes == startMinutes) {
                    errorElement.classList.remove('d-none');
                    event?.preventDefault();
                    return false;
                }
            
                // ✅ Valid
                errorElement.classList.add('d-none');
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
                const title = document.getElementById('title').value;
                const imageInput = document.getElementById("customFileUpload");
                const imageError = document.getElementById("imageError");
            
                // Title
                if (!title) {
                    event.preventDefault();
                    Swal.fire('Title', 'Please enter title', 'error');
                    return false;
                }
            
                // Start / End datetime
                if (!startTime || !endTime) {
                    event.preventDefault();
                    Swal.fire('Time', 'Start time and End time are required', 'error');
                    return false;
                }
            
                // Datetime + time validation
                if (!validateTime(event)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Time Selection',
                        text: 'End time must be greater than start time'
                    });
                    return false;
                }
            
                // Image validation
                if (!imageInput.value) {
                    event.preventDefault();
                    imageError.textContent = "{{ \App\CPU\translate('Please upload a deal image before submitting') }}";
                    imageError.style.display = "block";
                    Swal.fire('Image', 'Please upload a deal image', 'error');
                    return false;
                }
            
                return true;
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
