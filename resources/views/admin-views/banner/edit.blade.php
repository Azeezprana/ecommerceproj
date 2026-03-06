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
                {{\App\CPU\translate('banner_update_form')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Content Row -->
        <div class="row" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form action="{{route('admin.banner.update',[$banner['id']])}}" method="post" enctype="multipart/form-data"
                              class="banner_form">
                            @csrf
                            @method('put')
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <input type="hidden" id="id" name="id">
                                        {{-- <label for="name" class="title-color text-capitalize">{{ \App\CPU\translate('banner_URL')}}</label> --}}
                                        {{-- <input type="text" name="url" class="form-control" value="{{$banner['url']}}" required> --}}
                                    </div>

                                    <div class="form-group">
                                        <label for="name" class="title-color text-capitalize">{{\App\CPU\translate('banner_type')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="banner_type" required id="banner_type_select">
                                            <option value="Main Banner" {{$banner['banner_type']=='Main Banner'?'selected':''}}>Main Banner</option>
                                            <option value="Footer Banner" {{$banner['banner_type']=='Footer Banner'?'selected':''}}>Footer Banner</option>
                                            <option value="Popup Banner" {{$banner['banner_type']=='Popup Banner'?'selected':''}}>Popup Banner</option>
                                            <option value="Main Section Banner" {{$banner['banner_type']=='Main Section Banner'?'selected':''}}>{{ \App\CPU\translate('Main Section Banner')}}</option>
                                            <option value="Coupon Banner" {{$banner['banner_type']=='Coupon Banner'?'selected':''}}>{{ \App\CPU\translate('Coupon Banner')}}</option>
                                            <!--<option value="Welcome Banner" {{$banner['banner_type']=='Welcome Banner'?'selected':''}}>{{ \App\CPU\translate('Welcome Banner')}}</option>-->
                                            @if(theme_root_path() == 'theme_aster')
                                                <option value="Header Banner" {{$banner['banner_type']=='Header Banner'?'selected':''}}>{{ \App\CPU\translate('Header Banner')}}</option>
                                                <option value="Sidebar Banner" {{$banner['banner_type']=='Sidebar Banner'?'selected':''}}>{{ \App\CPU\translate('Sidebar Banner')}}</option>
                                                <option value="Top Side Banner" {{$banner['banner_type']=='Top Side Banner'?'selected':''}}>{{ \App\CPU\translate('Top Side Banner')}}</option>
                                            @endif
                                        </select>
                                    </div>
                                    
                                    @if($scheduler_wise_banners == 1)
                                    
                                    <div class="form-group">
                                        <label for="name"
                                               class="title-color text-capitalize">{{\App\CPU\translate('start_time')}}</label>
                                        <input type="datetime-local" name="start_time" class="form-control" value="{{$banner['start_time']}}"
                                            placeholder="{{ \App\CPU\translate('Ex : 10:30 am') }}">
                                    </div>
                                    
                                    
                                    
                                    <div class="form-group">
                                        <label for="name"
                                               class="title-color text-capitalize">{{\App\CPU\translate('end_time')}}</label>
                                        <input type="datetime-local" name="end_time" class="form-control" value="{{$banner['end_time']}}"
                                              placeholder="{{ \App\CPU\translate('5:45 pm') }}">
                                    </div>
                                    
                                    @endif
                                    
                                    {{-- Welcome Banner Fields --}}
                                    <div id="welcome_banner_fields" class="{{ $banner['banner_type']!='Welcome Banner' ? 'd-none' : '' }}">
                                    
                                        <div class="form-group">
                                            <label class="title-color">Display Order <span class="text-danger">*</span></label>
                                            <select name="display_order" class="form-control">
                                                <option value="">Select</option>
                                                @for($i=1;$i<=10;$i++)
                                                    <option value="{{ $i }}" {{ $banner['display_order']==$i?'selected':'' }}>
                                                        {{ $i }}
                                                    </option>
                                                @endfor
                                            </select>
                                        </div>
                                    
                                        <div class="form-group">
                                            <label class="title-color">Auto Scroll Time (Seconds)</label>
                                            <input type="number"
                                                   name="auto_scroll_time"
                                                   class="form-control"
                                                   min="0"
                                                   max="5"
                                                   value="{{ $banner['auto_scroll_time'] ?? 0 }}">
                                        </div>
                                    
                                    </div>


                                    <div class="form-group" id="resource-type">
                                        <label for="resource_id" class="title-color text-capitalize">{{\App\CPU\translate('resource_type')}}</label>
                                        <select onchange="display_data(this.value)"
                                                class="js-example-responsive form-control w-100"
                                                name="resource_type">
                                            <option value="product" {{$banner['resource_type']=='product'?'selected':''}}>Product</option>
                                            <option value="category" {{$banner['resource_type']=='category'?'selected':''}}>Category</option>
                                            <option value="shop" {{$banner['resource_type']=='shop'?'selected':''}}>Shop</option>
                                            <option value="brand" {{$banner['resource_type']=='brand'?'selected':''}}>Brand</option>
                                            <option value="flash_deals"{{$banner['resource_type']=='flash_deals'?'selected':''}}>Deal of the Day</option>
                                            <option value = "future_deal" {{$banner ['resource_type'] =='future_deal' ? 'selected': ''}}>Future Deal</option>
                                            <option value = "happy_hour_deals" {{$banner['resource_type'] =='happy_hour_deals' ? 'selected' : ''}}>Happy Hour Deals</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-0" id="resource-product" style="display: {{$banner['resource_type']=='product'?'block':'none'}}">
                                        <label for="product_id" class="title-color text-capitalize">{{\App\CPU\translate('product')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="product_id">
                                            @foreach(\App\Model\Product::active()->get() as $product)
                                                <option value="{{$product['id']}}" {{$banner['resource_id']==$product['id']?'selected':''}}>{{$product['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0" id="resource-category" style="display: {{$banner['resource_type']=='category'?'block':'none'}}">
                                        <label for="name" class="title-color text-capitalize">{{\App\CPU\translate('category')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="category_id">
                                            @foreach(\App\CPU\CategoryManager::parents() as $category)
                                                <option value="{{$category['id']}}" {{$banner['resource_id']==$category['id']?'selected':''}}>{{$category['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0" id="resource-shop" style="display: {{$banner['resource_type']=='shop'?'block':'none'}}">
                                        <label for="shop_id" class="title-color text-capitalize">{{\App\CPU\translate('shop')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="shop_id">
                                            @foreach(\App\Model\Shop::active()->get() as $shop)
                                                <option value="{{$shop['id']}}" {{$banner['resource_id']==$shop['id']?'selected':''}}>{{$shop['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0" id="resource-brand" style="display: {{$banner['resource_type']=='brand'?'block':'none'}}">
                                        <label for="brand_id" class="title-color text-capitalize">{{\App\CPU\translate('brand')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="brand_id">
                                            @foreach(\App\Model\Brand::all() as $brand)
                                                <option value="{{$brand['id']}}" {{$banner['resource_id']==$brand['id']?'selected':''}}>{{$brand['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mt-4 mb-0">
                                        <label for="url" id="url_lable" class="title-color text-capitalize">{{ \App\CPU\translate('banner_URL')}}</label>
                                        <input type="url" name="url" class="form-control" id="url" placeholder="{{ translate('Enter_url') }}" value="{{$banner['url']}}">
                                    </div>

                                    {{-- For Theme Fashion - New input Field - Start --}}
                                    @if(theme_root_path() == 'theme_fashion')
                                    <div class="form-group mt-4 input_field_for_main_banner {{$banner['banner_type'] !='Main Banner'?'d-none':''}}">
                                        <label for="button_text" class="title-color text-capitalize">{{ translate('Button_Text')}}</label>
                                        <input type="text" name="btn_text" class="form-control" id="button_text" placeholder="{{ translate('Enter_button_text') }}" value="{{$banner['button_text']}}">
                                    </div>
                                    <div class="form-group mt-4 mb-0 input_field_for_main_banner {{$banner['banner_type'] !='Main Banner'?'d-none':''}}">
                                        <label for="background_color" class="title-color text-capitalize">{{ \App\CPU\translate('background_color')}}</label>
                                        <input type="color" name="background_color" class="form-control" id="background_color" value="{{$banner['background_color']}}">
                                    </div>
                                    @endif
                                    {{-- For Theme Fashion - New input Field - End --}}

                                </div>
                                <div class="col-md-6 d-flex flex-column justify-content-end">
                                    <div>
                                        <center>
                                            <img
                                                class="ratio-4:1"
                                                id="mbImageviewer"
                                                src="{{asset('storage/app/public/banner')}}/{{$banner['photo']}}"
                                                onerror='this.src="{{asset('public/assets/front-end/img/placeholder.png')}}"'
                                                alt=""/>
                                        </center>
                                        <label for="name" class="mt-3">{{ \App\CPU\translate('Image')}}</label><span
                                            class="ml-1 text-info" id="theme_ratio">( {{\App\CPU\translate('ratio')}} 4:1 )</span>
                                        <br>
                                        <div class="custom-file text-left">
                                            <input type="file" name="image" id="mbimageFileUploader"
                                                    class="custom-file-input"
                                                    accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .webp, .avif, .tiff|image/*">
                                            <label class="custom-file-label"
                                                    for="mbimageFileUploader">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                        </div>
                                        <div id="imageError" class="text-danger mt-2" style="display: none;"></div>

                                         {{-- For Theme Fashion - New input Field - Start --}}
                                         @if(theme_root_path() == 'theme_fashion')
                                         <div class="form-group mt-4 input_field_for_main_banner {{$banner['banner_type'] !='Main Banner'?'d-none':''}}">
                                             <label for="title" class="title-color text-capitalize">{{ translate('Title')}}</label>
                                             <input type="text" name="title" class="form-control" id="title" placeholder="{{ translate('Enter_banner_title') }}" value="{{$banner['title']}}">
                                         </div>
                                         <div class="form-group mb-0 input_field_for_main_banner {{$banner['banner_type'] !='Main Banner'?'d-none':''}}">
                                             <label for="sub_title" class="title-color text-capitalize">{{ translate('Sub_Title')}}</label>
                                             <input type="text" name="sub_title" class="form-control" id="sub_title" placeholder="{{ translate('Enter_banner_sub_title') }}" value="{{$banner['sub_title']}}">
                                         </div>
                                         @endif
                                         {{-- For Theme Fashion - New input Field - End --}}

                                    </div>
                                </div>

                                <div class="col-md-12 d-flex justify-content-end gap-3">
                                    <button type="reset" class="btn btn-secondary px-4">{{ \App\CPU\translate('reset')}}</button>
                                    <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('update')}}</button>
                                </div>
                            </div>
                        </form>
                    </div>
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
            
            $('#resource-type').show();
            $('#resource-product').show();
            $('#resource-brand').show();
            $('#resource-category').show();
            $('#resource-shop').show();
            $('#url').closest('.form-group').show();
            $('.welcome-banner-fields').addClass('d--none');

            if (banner_type == "Main Banner") {
                $('.input_field_for_main_banner').removeClass('d-none');
            } else {
                $('.input_field_for_main_banner').addClass('d-none');
            }
            
            if(banner_type == "Coupon Banner"){
                $('#resource-type').hide()
                $('#resource-product').hide()
                $('#resource-brand').hide()
                $('#resource-category').hide()
                $('#resource-shop').hide()
                $('#url_lable').text('Coupon Code');
                document.getElementById("url").setAttribute("type", "text");
            }
            else if (banner_type === "Welcome Banner") {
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
            const bannerType = $('#banner_type_select').val();

            // 🔒 Guard condition
            if (bannerType === 'Coupon Banner' || bannerType === 'Welcome Banner') {
                $('#resource-product, #resource-brand, #resource-category, #resource-shop').hide();
                return;
            }
            $('#resource-product').hide()
            $('#resource-brand').hide()
            $('#resource-category').hide()
            $('#resource-shop').hide()

            if (data === 'product' ) {
                $('#resource-product').show()
            } else if (data === 'brand') {
                $('#resource-brand').show()
            } else if (data === 'category') {
                $('#resource-category').show()
            } else if (data === 'shop') {
                $('#resource-shop').show()
            }
        }
        
        $(document).ready(function () { 
        const selectedType = $('select[name="resource_type"]').val(); 
        display_data(selectedType);

    });
        
    </script>

    <!-- New Added JS - Start -->
    <script>
        // $('#banner_type_select').on('change',function(){
        //     let input_value = $(this).val();
        //     if (input_value == "Main Banner") {
        //         $('.input_field_for_main_banner').removeClass('d-none');
        //     } else {
        //         $('.input_field_for_main_banner').addClass('d-none');
        //     }
            
        //     if(input_value == "Coupon Banner"){
        //         $('#resource-type').hide()
        //         $('#resource-product').hide()
        //         $('#resource-brand').hide()
        //         $('#resource-category').hide()
        //         $('#resource-shop').hide()
        //         $('#url_lable').text('Coupon Code');
        //         document.getElementById("url").setAttribute("type", "text");
        //     }else{
        //         $('#resource-type').show()
        //         $('#resource-product').show()
        //         $('#resource-brand').show()
        //         $('#resource-category').show()
        //         $('#resource-shop').show()
        //         $('#url_lable').text('Banner URL');
        //         document.getElementById("url").setAttribute("type", "url");
        //     }
        // });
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
