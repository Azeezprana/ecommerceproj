@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Feature Deal'))
@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/featured_deal.png')}}" alt="">
                {{\App\CPU\translate('feature_deal')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                     <div class="card-body">
                        <form id="dealForm" action="{{route('admin.deal.flash')}}" onsubmit="return validateTime()" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" method="post" enctype="multipart/form-data">
                            @csrf
                            @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
                            @php($language = $language->value ?? null)
                            @php($default_lang = 'en')

                            @php($default_lang = json_decode($language)[0])
                            <ul class="nav nav-tabs w-fit-content mb-4">
                                @foreach(json_decode($language) as $lang)
                                    <li class="nav-item text-capitalize">
                                        <a class="nav-link lang_link {{$lang == $default_lang? 'active':''}}" href="#"
                                           id="{{$lang}}-link">{{\App\CPU\Helpers::get_language_name($lang).'('.strtoupper($lang).')'}}</a>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="row">
                                {{-- Left side: form fields --}}
                                <div class="col-lg-6">
                                    {{-- Hidden Deal Type --}}
                                    <input type="hidden" name="deal_type" value="feature_deal">
                            
                                    {{-- Title per language --}}
                                    @foreach(json_decode($language) as $lang)
                                        <div class="{{ $lang != $default_lang ? 'd-none' : '' }} lang_form" id="{{ $lang }}-form">
                                            <div class="form-group">
                                                <label for="title_{{ $lang }}" class="title-color text-capitalize">
                                                    {{ \App\CPU\translate('Title') }} ({{ strtoupper($lang) }})<span class="text-danger">*</span>
                                                </label>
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
                                        <input type="hidden" name="lang[]" value="{{ $lang }}">
                                    @endforeach
                            
                                    <div class="form-row">
                                        {{-- Start DateTime --}}
                                        <div class="form-group col-md-6">
                                            <label for="start_date" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('Start Date') }}<span class="text-danger">*</span>
                                            </label>
                                            <input type="datetime-local" id="start_date" name="start_date" class="form-control">
                                        </div>
                            
                                        {{-- End DateTime --}}
                                        <div class="form-group col-md-6">
                                            <label for="end_date" class="title-color font-weight-medium text-capitalize">
                                                {{ \App\CPU\translate('End Date') }}<span class="text-danger">*</span>
                                            </label>
                                            <input type="datetime-local" id="end_date" name="end_date" class="form-control">
                                            <small id="timeError" class="text-danger d-none">
                                                {{ \App\CPU\translate('End time must be greater than start time!') }}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            
                                {{-- Right side: image preview + upload --}}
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
                                            <input type="file" name="image" id="customFileUpload" class="custom-file-input"
                                                accept=".jpg, .jpeg, .png,.avif, .webp, image/*">
                                            <label class="custom-file-label text-capitalize" for="customFileUpload">{{\App\CPU\translate('choose_file')}}</label>
                                        </div>
                                    </div>
                                     
                                </div>
                               
                            </div>

                            <div class="d-flex justify-content-end gap-3">
                                <button type="reset" id="reset" class="btn btn-secondary">{{ \App\CPU\translate('reset')}}</button>
                                <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('submit')}}</button>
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
                                    {{ \App\CPU\translate('feature_deal')}} {{ \App\CPU\translate('Table')}}
                                    <span class="badge badge-soft-dark radius-50 fz-12">{{ $flash_deals->total() }}</span>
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
                                <th>{{ \App\CPU\translate('Feature_Id')}}</th>
                                <th>{{ \App\CPU\translate('Image')}}</th>
                                <th>{{ \App\CPU\translate('Title')}}</th>
                                <th>{{ \App\CPU\translate('Duration')}}</th>
                                <!--<th>{{ \App\CPU\translate('End Date')}}</th>-->
                                <th>{{ \App\CPU\translate('active')}} / {{ \App\CPU\translate('expired')}}</th>
                                <th>{{ \App\CPU\translate('status')}}</th>
                                <th class="text-center">{{ \App\CPU\translate('action')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($flash_deals as $k=>$deal)
                                <tr>
                                    <th>{{$k+1}}</th>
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
                                    <td>{{$deal['title']}}</td>
                                     <td>
                                        <div>
                                            {{ !empty($deal['start_time']) ? date('D d M Y h:i A', strtotime($deal['start_time'])) : '' }} 
                                        </div>
                                        <div>   
                                            {{ !empty($deal['start_time']) ? date('D d M Y h:i A', strtotime($deal['end_time'])) : '' }} 
                                        </div> 
                                     </td>  
                                    <!--<td>{{date('d-M-y',strtotime($deal['start_time']))}}</td>-->
                                    <!--<td>{{date('d-M-y',strtotime($deal['end_time']))}}</td>-->
                                    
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
                                    <!--    <span class="badge badge-soft-danger"> {{ \App\CPU\translate('expired')}} </span>-->
                                    <!--    @else-->
                                    <!--    <span class="badge badge-soft-success"> {{ \App\CPU\translate('active')}} </span>-->
                                    <!--    @endif-->
                                    <!--</td>-->
                                    <td>
                                        <label class="switcher">
                                            <input type="checkbox" class="switcher_input status"
                                                    id="{{$deal['id']}}" {{$deal->status == 1?'checked':''}}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    
                                      <?php
                                        $now = \Carbon\Carbon::now();
                                        $start = \Carbon\Carbon::parse($deal['start_time']);
                                        $end = \Carbon\Carbon::parse($deal['end_time']);
                                    ?>
                                    
                                    <td>
                                        <div class="d-flex align-items-center justify-content-center gap-10">
                                            <a class="h-30 d-flex gap-2 align-items-center btn btn-soft-info btn-sm border-info" href="{{route('admin.deal.add-product',[$deal['id']])}}">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="9" height="9" viewBox="0 0 9 9" fill="none" class="svg replaced-svg">
                                                    <path d="M9 3.9375H5.0625V0H3.9375V3.9375H0V5.0625H3.9375V9H5.0625V5.0625H9V3.9375Z" fill="#00A3AD"></path>
                                                </svg>
                                                {{\App\CPU\translate('Add_Product')}}
                                            </a>
                                            
                                             @if($now->lt($start))
                                                <a title="{{ trans ('Edit')}}" href="{{route('admin.deal.edit',[$deal['id']])}}" class="btn btn-outline--primary btn-sm edit">
                                                    <i class="tio-edit"></i>
                                                </a>
                                            @else
                                                <button title="{{ trans('Edit (Disabled)') }}" class="btn btn-outline-secondary btn-sm" disabled>
                                                    <i class="tio-edit"></i>
                                                </button>
                                            @endif

                                            <!--<a title="{{ trans ('Edit')}}" href="{{route('admin.deal.edit',[$deal['id']])}}" class="btn btn-outline--primary btn-sm edit">-->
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
                            {{$flash_deals->links()}}
                        </div>
                    </div>

                    @if(count($flash_deals)==0)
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
   <script src="{{asset('public/assets/back-end')}}/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    <script>
    //      $(document).ready(function () {
    //          debugger;
             
    //          const startTimeInput = document.getElementById('start_date');
    //           const endTimeInput = document.getElementById('end_date');
              

    // // ✅ Validate on form submit
    //         $("form").on("submit", function (e) {
    //             const startTime = startTimeInput.value;
    //             const endTime = endTimeInput.value;
                
                
                  
        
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
    //                  var allowedTypes = [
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
    //             url: "{{route('admin.deal.feature-status')}}",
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
    
        $(document).ready(function () {
            debugger;
            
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
        
            const startTimeInput = document.getElementById('start_date');
            const endTimeInput   = document.getElementById('end_date');
        
            // ✅ Validate ONLY DEAL FORM
            $("#dealForm").on("submit", function (e) {
        
                const startTime = startTimeInput.value;
                const endTime   = endTimeInput.value;
                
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
                $('#viewer').attr(
                    'src',
                    "{{asset('public/assets/front-end/img/placeholder.png')}}"
                ); // reset preview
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
                        showError(
                            "Invalid file format. Please upload a JPG or PNG or AVIF or WEBP image.",
                            input
                        );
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
                                showError(
                                    "Please upload an image with a 5:1 aspect ratio.",
                                    input
                                );
                                return;
                            }
        
                            // ✅ Passed all checks → preview
                            $('#viewer').attr('src', e.target.result);
                            $('.custom-file-label').text(file.name);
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
        
        /* ================= SELECT2 ================= */
        $(".js-example-theme-single").select2({
            theme: "classic"
        });
        
        $(".js-example-responsive").select2({
            width: 'resolve'
        });
        
        /* ================= DATATABLE ================= */
        $(document).ready(function () {
            $('#dataTable').DataTable();
        });
        
        /* ================= STATUS TOGGLE ================= */
        $(document).on('change', '.status', function () {
        
            var id = $(this).attr("id");
            var status = $(this).prop("checked") ? 1 : 0;
        
            $.ajax({
                url: "{{route('admin.deal.feature-status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: "{{csrf_token()}}"
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    setTimeout(function () {
                        location.reload();
                    }, 1000);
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
                url: "{{route('admin.deal.feature-status')}}",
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
                //const title = document.getElementById('title').value;
                const imageInput = document.getElementById("customFileUpload");
                const imageError = document.getElementById("imageError");
            
                // Title
                // if (!title) {
                //     event.preventDefault();
                //     Swal.fire('Title', 'Please enter title', 'error');
                //     return false;
                // }
            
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

     
    
    //  <script>
    //     document.addEventListener("DOMContentLoaded", function () {
    //         debugger;
    //         const startTimeInput = document.getElementById('start_date');
    //         const endTimeInput = document.getElementById('end_date');
    //         const errorElement = document.getElementById('timeError');
    
    //         function validateTime(event) {
    //             debugger;
    //             const startTime = startTimeInput.value;
    //             const endTime = endTimeInput.value;
    
    //             if (!startTime && !endTime) {
    //                 return true; 
    //             }
    
    //             if (startTime && endTime) {
    //                 let startDate = new Date(startTime);
    //                 let endDate = new Date(endTime);
    
    //                 if (startDate >= endDate) {
    //                     errorElement.classList.remove('d-none'); // Show error message
    //                     event?.preventDefault(); // Prevent form submission if triggered
    //                     return false;
    //                 } else {
    //                     errorElement.classList.add('d-none'); // Hide error message
    //                     return true;
    //                 }
    //             }
    //         }
    
    //         startTimeInput.addEventListener('change', validateTime);
    //         endTimeInput.addEventListener('change', validateTime);
    
    //         document.querySelector("form").addEventListener("submit", function (event) {
    //             debugger;
    //             debugger;
    //             const startTime = startTimeInput.value;
    //             const endTime = endTimeInput.value;
    
    //             if ((startTime && !endTime) || (!startTime && endTime)) {
    //                 event.preventDefault();
    //                 Swal.fire({
    //                     icon: 'error',
    //                     title: 'Invalid Input',
    //                     text: "Both start time and end time are required if one is selected!"
    //                 });
    //                 return false;
    //             }
    
    //             if (!validateTime(event)) {
    //                 Swal.fire({
    //                     icon: 'error',
    //                     title: 'Invalid Time Selection',
    //                     text: "End time must be greater than start time!"
    //                 });
    //                 return false;
    //             }
    //         });
    //     });
    // </script>
    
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
