@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Banner'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    @php($scheduler_wise_banners = \App\CPU\Helpers::get_business_settings('scheduler_wise_banners'))
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-1 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/banner.png')}}" alt="">
                {{\App\CPU\translate('banner')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Content Row -->
        <div class="row pb-4 d--none" id="main-banner"
             style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0 text-capitalize">{{ \App\CPU\translate('banner_form')}}</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{route('admin.banner.store')}}" method="post" enctype="multipart/form-data"
                              class="banner_form">
                            @csrf
                            <div class="row g-3 align-items-end">
                                <div class="col-md-6">

                                    <input type="hidden" id="id" name="id">
                                    <div class="form-group">
                                        <label for="name"
                                               class="title-color text-capitalize">{{\App\CPU\translate('banner_type')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="banner_type" required id="banner_type_select">
                                            <option value="Main Banner">{{ \App\CPU\translate('Main Banner')}}</option>
                                            <option
                                                value="Footer Banner">{{ \App\CPU\translate('Footer Banner')}}</option>
                                            <option
                                                value="Popup Banner">{{ \App\CPU\translate('Popup Banner')}}</option>
                                            <option
                                                value="Main Section Banner">{{ \App\CPU\translate('Main Section Banner')}}</option>
                                            <option
                                                value="Coupon Banner">{{ \App\CPU\translate('Coupon Banner')}}</option>
                                            <!--<option -->
                                            <!--    value="Welcome Banner">{{ \App\CPU\translate('Welcome Banner')}}</option>-->
                                            @if(theme_root_path() == 'theme_aster')
                                            <option
                                                value="Header Banner">{{ \App\CPU\translate('Header Banner')}}</option>
                                            <option
                                                value="Sidebar Banner">{{ \App\CPU\translate('Sidebar Banner')}}</option>
                                            <option
                                                value="Top Side Banner">{{ \App\CPU\translate('Top Side Banner')}}</option>
                                            @endif
                                        </select>
                                    </div>
                                    
                                    @if($scheduler_wise_banners == 1)
                                        <div class="form-group">
                                            <label for="start_time" class="title-color text-capitalize">
                                                {{ \App\CPU\translate('start_time') }}
                                            </label>
                                            <input type="datetime-local" name="start_time" class="form-control">
                                        </div>
                                    
                                        <div class="form-group">
                                            <label for="end_time" class="title-color text-capitalize">
                                                {{ \App\CPU\translate('end_time') }}
                                            </label>
                                            <input type="datetime-local" name="end_time" class="form-control">
                                        </div>
                                    @endif

                                    {{-- Welcome Banner Fields --}}
                                    <div class="welcome-banner-fields d--none">
                                    
                                        <div class="form-group mt-4">
                                            <label class="title-color text-capitalize">Display Order <span class="text-danger">*</span></label>
                                        
                                            <select name="display_order" class="form-control" required>
                                                <option value="">Select Order</option>
                                                @for($i = 1; $i <= 10; $i++)
                                                    <option value="{{ $i }}">{{ $i }}</option>
                                                @endfor
                                            </select>
                                        </div>

                                    
                                        <div class="form-group mt-4">
                                            <label class="title-color text-capitalize">
                                                Auto Scroll Time (Seconds)
                                            </label>
                                        
                                            <input type="number"
                                                   name="auto_scroll_time"
                                                   id="auto_scroll_time"
                                                   class="form-control"
                                                   min="0"
                                                   max="5"
                                                   step="1"
                                                   placeholder="0 - 5">
                                        </div>
                                    </div>

                                    <div class="form-group" id="resource-type">
                                        <label for="resource_id"
                                               class="title-color text-capitalize">{{\App\CPU\translate('resource_type')}}</label>
                                        <select onchange="display_data(this.value)"
                                                class="js-example-responsive form-control w-100"
                                                name="resource_type" required>
                                            <option value="product">{{ \App\CPU\translate('Product')}}</option>
                                            <option value="category">{{ \App\CPU\translate('Category')}}</option>
                                            <option value="shop">{{ \App\CPU\translate('Shop')}}</option>
                                            <option value="brand">{{ \App\CPU\translate('Brand')}}</option>
                                            <option value="flash_deals">{{ \App\CPU\translate('Deal of the Day')}}</option>
                                            <option value="future_deal">{{ \App\CPU\translate('Future Deal')}}</option>
                                            <option value="happy_hour_deals">{{ \App\CPU\translate('Happy Hour Deals')}}</option>
                                        </select>
                                    </div>

                                    <div class="form-group mb-0" id="resource-product">
                                        <label for="product_id"
                                               class="title-color text-capitalize">{{\App\CPU\translate('product')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="product_id">
                                            @foreach(\App\Model\Product::active()->get() as $product)
                                                <option value="{{$product['id']}}">{{$product['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-category">
                                        <label for="name"
                                               class="title-color text-capitalize">{{\App\CPU\translate('category')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="category_id">
                                            @foreach(\App\CPU\CategoryManager::parents() as $category)
                                                <option value="{{$category['id']}}">{{$category['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-shop">
                                        <label for="shop_id" class="title-color">{{\App\CPU\translate('shop')}}</label>
                                        <select class="w-100 js-example-responsive form-control" name="shop_id">
                                            @foreach(\App\Model\Shop::active()->get() as $shop)
                                                <option value="{{$shop['id']}}">{{$shop['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-brand">
                                        <label for="brand_id"
                                               class="title-color text-capitalize">{{\App\CPU\translate('brand')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="brand_id">
                                            @foreach(\App\Model\Brand::all() as $brand)
                                                <option value="{{$brand['id']}}">{{$brand['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mt-4 mb-0">
                                        <label for="url" id="url_lable" class="title-color text-capitalize">{{ \App\CPU\translate('banner_URL')}}</label>
                                        <input type="url" name="url" class="form-control" id="url" placeholder="{{ translate('Enter_url') }}">
                                    </div>

                                    {{-- For Theme Fashion - New input Field - Start --}}
                                    @if(theme_root_path() == 'theme_fashion')
                                    <div class="form-group mt-4 input_field_for_main_banner">
                                        <label for="button_text" class="title-color text-capitalize">{{ translate('Button_Text')}}</label>
                                        <input type="text" name="btn_text" class="form-control" id="button_text" placeholder="{{ translate('Enter_button_text') }}">
                                    </div>
                                    <div class="form-group mt-4 mb-0 input_field_for_main_banner">
                                        <label for="background_color" class="title-color text-capitalize">{{ \App\CPU\translate('background_color')}}</label>
                                        <input type="color" name="background_color" class="form-control" id="background_color" value="#fee440">
                                    </div>
                                    @endif
                                    {{-- For Theme Fashion - New input Field - End --}}

                                </div>
                                <div class="col-md-6 d-flex flex-column justify-content-end">
                                    <div>
                                        <center class="mb-30 mx-auto">
                                            <img
                                                class="ratio-4:1"
                                                id="mbImageviewer"
                                                src="{{asset('public/assets/front-end/img/placeholder.png')}}"
                                                alt="banner image"/>
                                        </center>
                                        <label for="name"
                                         class="title-color text-capitalize">{{ \App\CPU\translate('Image')}}</label>
                                        <span class="text-info" id="theme_ratio">( {{\App\CPU\translate('ratio')}} 4:1 )</span>
                                        <div class="custom-file text-left">
                                            <input type="file" name="image" id="mbimageFileUploader"
                                                class="custom-file-input"
                                                accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .webp, .avif, .tiff|image/*">
                                            <label class="custom-file-label title-color"
                                                for="mbimageFileUploader">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                        </div>
                                        <div id="imageError" class="text-danger mt-2" style="display: none;"></div>
                                        {{-- For Theme Fashion - New input Field - Start --}}
                                        @if(theme_root_path() == 'theme_fashion')
                                        <div class="form-group mt-4 input_field_for_main_banner">
                                            <label for="title" class="title-color text-capitalize">{{ translate('Title')}}</label>
                                            <input type="text" name="title" class="form-control" id="title" placeholder="{{ translate('Enter_banner_title') }}">
                                        </div>
                                        <div class="form-group mb-0 input_field_for_main_banner">
                                            <label for="sub_title" class="title-color text-capitalize">{{ translate('Sub_Title')}}</label>
                                            <input type="text" name="sub_title" class="form-control" id="sub_title" placeholder="{{ translate('Enter_banner_sub_title') }}">
                                        </div>
                                        @endif
                                        {{-- For Theme Fashion - New input Field - End --}}

                                    </div>
                                </div>
                                <div class="col-12 d-flex justify-content-end flex-wrap gap-10">
                                    <button class="btn btn-secondary cancel px-4" type="reset">{{ \App\CPU\translate('reset')}}</button>
                                    <button id="add" type="submit"
                                            class="btn btn--primary px-4">{{ \App\CPU\translate('save')}}</button>
                                    <button id="update"
                                       class="btn btn--primary d--none text-white">{{ \App\CPU\translate('update')}}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row" id="banner-table">
            <div class="col-md-12">
                <div class="card">
                    <div class="px-3 py-4">
                        <div class="row align-items-center">
                            <div class="col-md-4 col-lg-6 mb-2 mb-md-0">
                                <h5 class="mb-0 text-capitalize d-flex gap-2">
                                    {{ \App\CPU\translate('banner_table')}}
                                    <span
                                        class="badge badge-soft-dark radius-50 fz-12">{{ $banners->total() }}</span>
                                </h5>
                            </div>
                            <div class="col-md-8 col-lg-6">
                                <div
                                    class="d-flex align-items-center justify-content-md-end flex-wrap flex-sm-nowrap gap-2">
                                    <!-- Search -->
                                    <form action="{{ url()->current() }}" method="GET">
                                        <div class="input-group input-group-merge input-group-custom">
                                            <div class="input-group-prepend">
                                                <div class="input-group-text">
                                                    <i class="tio-search"></i>
                                                </div>
                                            </div>
                                            <input id="datatableSearch_" type="search" name="search"
                                                   class="form-control"
                                                   placeholder="{{ \App\CPU\translate('Search_by_Banner_Type')}}"
                                                   aria-label="Search orders" value="{{ $search }}">
                                            <button type="submit" class="btn btn--primary">
                                                {{ \App\CPU\translate('Search')}}
                                            </button>
                                        </div>
                                    </form>
                                    <!-- End Search -->

                                    <div id="banner-btn">
                                        <button id="main-banner-add" class="btn btn--primary text-nowrap">
                                            <i class="tio-add"></i>
                                            {{ \App\CPU\translate('add_banner')}}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="columnSearchDatatable"
                               style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                               class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                            <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th class="pl-xl-5">{{\App\CPU\translate('SL')}}</th>
                                <th>{{\App\CPU\translate('image')}}</th>
                                <th>{{\App\CPU\translate('banner_type')}}</th>
                                <th>{{\App\CPU\translate('slot_time')}}</th>
                                <th>{{\App\CPU\translate('published')}}</th>
                                <th class="text-center">{{\App\CPU\translate('action')}}</th>
                            </tr>
                            </thead>
                            @foreach($banners as $key=>$banner)
                                <tbody>
                                <tr id="data-{{$banner->id}}">
                                    <td class="pl-xl-5">{{$banners->firstItem()+$key}}</td>
                                    <td>
                                        <img class="ratio-4:1" width="80"
                                             onerror="this.src='{{asset('public/assets/front-end/img/placeholder.png')}}'"
                                             src="{{asset('storage/app/public/banner')}}/{{$banner['photo']}}">
                                    </td>
                                    <td>{{\App\CPU\translate(str_replace('_',' ',$banner->banner_type))}}</td>
                                    <td>
                                        @if(isset($banner->start_time))
                                        <div>{{date('d M Y h:i A',strtotime($banner->start_time))}} - </div>
                                        <div>{{date('d M Y h:i A',strtotime($banner->end_time))}}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <label class="switcher">
                                            <input type="checkbox" class="switcher_input status"
                                                   id="{{$banner->id}}" <?php if ($banner->published == 1) echo "checked" ?>>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-10 justify-content-center">
                                            <a class="btn btn-outline--primary btn-sm cursor-pointer edit"
                                               title="{{ \App\CPU\translate('Edit')}}"
                                               href="{{route('admin.banner.edit',[$banner['id']])}}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm cursor-pointer delete"
                                               title="{{ \App\CPU\translate('Delete')}}"
                                               id="{{$banner['id']}}">
                                                <i class="tio-delete"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                </tbody>
                            @endforeach
                        </table>
                    </div>

                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {{$banners->links()}}
                        </div>
                    </div>

                    @if(count($banners)==0)
                        <div class="text-center p-4">
                            <img class="mb-3 w-160"
                                 src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg"
                                 alt="Image Description">
                            <p class="mb-0">{{ \App\CPU\translate('No_data_to_show')}}</p>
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
            const input = document.getElementById('auto_scroll_time');
            if (!input) return;
        
            input.addEventListener('input', function () {
                if (this.value === '') return;
        
                // Allow only 0–5
                if (!/^[0-5]$/.test(this.value)) {
                    this.value = '';
                }
            });
        
            input.addEventListener('keydown', function (e) {
                // Block everything except numbers 0–5, backspace, delete, arrows, tab
                if (
                    !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab'].includes(e.key) &&
                    !['0','1','2','3','4','5'].includes(e.key)
                ) {
                    e.preventDefault();
                }
            });
        });
        
        $(document).on('ready', function () {
            theme_wise_ration();
        });

        function theme_wise_ration(){
            let banner_type = $('#banner_type_select').val();
            let theme = '{{ theme_root_path() }}';
            let theme_ratio = {!! json_encode(THEME_RATIO) !!};
            let get_ratio= theme_ratio[theme][banner_type];

            $('#theme_ratio').text(get_ratio);
        }

        $('#banner_type_select').on('change',function(){
            theme_wise_ration();
        });

        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            // dir: "rtl",
            width: 'resolve'
        });

        function display_data(data) {

            $('#resource-product').hide()
            $('#resource-brand').hide()
            $('#resource-category').hide()
            $('#resource-shop').hide()

            if (data === 'product') {
                $('#resource-product').show()
            } else if (data === 'brand') {
                $('#resource-brand').show()
            } else if (data === 'category') {
                $('#resource-category').show()
            } else if (data === 'shop') {
                $('#resource-shop').show()
            }
        }
    </script>
    <script>

        function fbimagereadURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#fbImageviewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#fbimageFileUploader").change(function () {
            fbimagereadURL(this);
        });

        function pbimagereadURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#pbImageviewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#pbimageFileUploader").change(function () {
            pbimagereadURL(this);
        });

    </script>
    <script>
        $('#main-banner-add').on('click', function () {
            $('#main-banner').show();
        });

        $('.cancel').on('click', function () {
            $('.banner_form').attr('action', "{{route('admin.banner.store')}}");
            $('#main-banner').hide();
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
                url: "{{route('admin.banner.status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function (data) {
                    if (data == 1) {
                        toastr.success('{{\App\CPU\translate('Banner_published_successfully')}}');
                    } else {
                        toastr.success('{{\App\CPU\translate('Banner_unpublished_successfully')}}');
                    }
                }
            });
        });

        $(document).on('click', '.delete', function () {
            var id = $(this).attr("id");
            Swal.fire({
                title: "{{\App\CPU\translate('Are_you_sure_delete_this_banner')}}?",
                text: "{{\App\CPU\translate('You_will_not_be_able_to_revert_this')}}!",
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{\App\CPU\translate('Yes')}}, {{\App\CPU\translate('delete_it')}}!',
                type: 'warning',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "{{route('admin.banner.delete')}}",
                        method: 'POST',
                        data: {id: id},
                        success: function (response) {
                            console.log(response)
                            toastr.success('{{\App\CPU\translate('Banner_deleted_successfully')}}');
                            $('#data-' + id).hide();
                        }
                    });
                }
            })
        });
    </script>
    <!-- Page level plugins -->
    <!-- New Added JS - Start -->
    <script>
        $('#banner_type_select').on('change',function(){
            let input_value = $(this).val();
            // Reset all
            $('#resource-type').show();
            $('#resource-product').show();
            $('#resource-brand').show();
            $('#resource-category').show();
            $('#resource-shop').show();
            $('#url').closest('.form-group').show();
            $('.welcome-banner-fields').addClass('d--none');

            if (input_value == "Main Banner") {
                $('.input_field_for_main_banner').removeClass('d-none');
            } else {
                $('.input_field_for_main_banner').addClass('d-none');
            }
            
            if(input_value == "Coupon Banner"){
                $('#resource-type').hide()
                $('#resource-product').hide()
                $('#resource-brand').hide()
                $('#resource-category').hide()
                $('#resource-shop').hide()
                $('#url_lable').text('Coupon Code');
                document.getElementById("url").setAttribute("type", "text");
            }
            else if (input_value === "Welcome Banner") {
                $('#resource-type').hide();
                $('#resource-product').hide();
                $('#resource-brand').hide();
                $('#resource-category').hide();
                $('#resource-shop').hide();
                $('#url').closest('.form-group').hide();
        
                $('.welcome-banner-fields').removeClass('d--none');
            } 
            // Default
            else {
                $('#url_lable').text('Banner URL');
                $('#url').attr('type', 'url');
            }
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelector("form").addEventListener("submit", function (event) {
                let startTime = document.querySelector("input[name='start_time']").value;
                let endTime = document.querySelector("input[name='end_time']").value;
    
                // Check if either field is filled but the other is empty
                if ((startTime && !endTime) || (!startTime && endTime)) {
                    event.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Input',
                        text: "Both start time and end time are required if one is selected!"
                    });
                    return false;
                }
    
                // Convert datetime strings to Date objects for proper comparison
                if (startTime && endTime) {
                    let startDate = new Date(startTime);
                    let endDate = new Date(endTime);
    
                    if (startDate >= endDate) {
                        event.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid Time Selection',
                            text: "End time must be greater than start time!"
                        });
                        return false;
                    }
                }
            });
        });
    </script>
    <script>
       const fileInput = document.getElementById('mbimageFileUploader');
        const bannerTypeSelect = document.getElementById('banner_type_select');
        const previewImg = document.getElementById('mbImageviewer');
        const originalSrc = previewImg.getAttribute('src');
        
        fileInput.addEventListener('change', function (event) {
            const file = event.target.files[0];
            const errorDiv = document.getElementById('imageError');
            errorDiv.style.display = 'none';
            errorDiv.textContent = '';
        
            if (!file) return;
        
            // ===== Check file size (example: 30KB limit - keep commented if not needed) =====
            // if (file.size > 30 * 1024) {
            //     Swal.fire({
            //         icon: 'error',
            //         title: 'File Size Error',
            //         text: `Image size must be less than 30KB`,
            //     }).then(() => {
            //         event.target.value = '';
            //         previewImg.src = originalSrc;
            //     });
            //     return;
            // }
        
            // ===== Get selected banner type and set dimension requirements =====
            let aspectRatio = null;
            let requiredWidth = null;
            let requiredHeight = null;
        
            switch (bannerTypeSelect.value) {
                case 'Main Banner':
                case 'Popup Banner':
                    aspectRatio = 2; // 2:1
                    requiredWidth = 1200;
                    requiredHeight = 600;
                    break;
                case 'Footer Banner':
                case 'Main Section Banner':
                case 'Coupon Banner':
                    aspectRatio = 4; // 4:1
                    requiredWidth = 1200;
                    requiredHeight = 300;
                    break;
                case 'Welcome Banner':  
                    aspectRatio = null;
                    requiredWidth = 600;
                    requiredHeight = 600;
                    break;
                case 'Header Banner':
                    aspectRatio = null; // Exact dimensions only
                    requiredWidth = 585;
                    requiredHeight = 160;
                    break;
                case 'Sidebar Banner':
                    // 🚨 No validation for Sidebar Banner
                    break;
                case 'Top Side Banner':
                    aspectRatio = null; // Exact dimensions only
                    requiredWidth = 205;
                    requiredHeight = 500;
                    break;
            }
        
            // ===== Image dimension check =====
            const img = new Image();
            const objectUrl = URL.createObjectURL(file);
        
            img.onload = function () {
                const width = img.width;
                const height = img.height;
                const ratio = width / height;
        
                let valid = true;
                let errorMessage = '';
        
                // ✅ Skip validation for Sidebar Banner
                if (bannerTypeSelect.value !== 'Sidebar Banner') {
                    if (aspectRatio) {
                        // Check aspect ratio OR exact required size
                        if (Math.abs(ratio - aspectRatio) > 0.05 && !(width === requiredWidth && height === requiredHeight)) {
                            valid = false;
                            errorMessage = `Image upload failed. Please upload an image with a ${aspectRatio}:1 ratio.`;
                        }
                    } else {
                        // Exact dimension match only
                        if (!(width === requiredWidth && height === requiredHeight)) {
                            valid = false;
                            errorMessage = `Please upload an image with dimensions exactly ${requiredWidth}×${requiredHeight}px.`;
                        }
                    }
                }
        
                if (!valid) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Image Dimension Error',
                        text: errorMessage,
                    }).then(() => {
                        event.target.value = '';
                        previewImg.src = originalSrc;
                    });
                    URL.revokeObjectURL(objectUrl);
                    return;
                }
        
                // ✅ If all checks pass (or sidebar banner), set preview
                previewImg.src = objectUrl;
                URL.revokeObjectURL(objectUrl);
            };
        
            img.src = objectUrl;
        });

    </script>
    <!-- New Added JS - End -->
@endpush
