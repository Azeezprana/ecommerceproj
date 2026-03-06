@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Brand Edit'))

@push('css_or_js')
    <link href="{{asset('public/assets/back-end')}}/css/select2.min.css" rel="stylesheet"/>
    <link href="{{asset('public/assets/back-end/css/croppie.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <h2 class="h1 mb-0 align-items-center d-flex gap-2">
            <img width="20" src="{{asset('/public/assets/back-end/img/brand.png')}}" alt="">
            {{\App\CPU\translate('Brand')}} {{\App\CPU\translate('Update')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                    <form action="{{route('admin.brand.update',[$b['id']])}}" method="post" enctype="multipart/form-data">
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
                                           id="{{$lang}}-link">{{ucfirst(\App\CPU\Helpers::get_language_name($lang)).'('.strtoupper($lang).')'}}</a>
                                    </li>
                                @endforeach
                            </ul>
                        <div class="row">
                            <div class="col-md-6">
                                @foreach(json_decode($language) as $lang)
                                        <?php
                                        if (count($b['translations'])) {
                                            $translate = [];
                                            foreach ($b['translations'] as $t) {
                                                if ($t->locale == $lang && $t->key == "name") {
                                                    $translate[$lang]['name'] = $t->value;
                                                }
                                            }
                                        }
                                        ?>
                                    <div class="form-group {{$lang != $default_lang ? 'd-none':''}} lang_form"
                                            id="{{$lang}}-form">
                                        <label class="title-color" for="name">{{ \App\CPU\translate('Brand_Name')}} ({{strtoupper($lang)}})</label>
                                        <input type="text" name="name[]" value="{{$lang==$default_lang?$b['name']:($translate[$lang]['name']??'')}}"
                                                class="form-control" id="name"
                                                placeholder="{{ \App\CPU\translate('Ex')}} : {{ \App\CPU\translate('LUX')}}" {{$lang == $default_lang? 'required':''}}>
                                    </div>
                                    <input type="hidden" name="lang[]" value="{{$lang}}">
                                @endforeach
                                <div class="form-group">
                                    <label class="title-color" for="brand">{{ \App\CPU\translate('Brand_Logo')}}</label>
                                    <span class="ml-2 text-info">{{ \App\CPU\translate('ratio')}} 1:1</span>
                                    <div class="custom-file text-left">
                                        <input type="file" name="image" id="customFileUpload" class="custom-file-input"
                                            accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .webp, .avif, .tiff|image/*">
                                        <label class="custom-file-label" for="customFileUpload">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                    </div>
                                </div>
                                <div id="imageError" class="text-danger mt-2" style="display: none;"></div>
                                
                                {{-- Meta Title --}}
                                <div class="form-group">
                                    <label class="title-color" for="meta_title">{{ \App\CPU\translate('Meta_Title') }}</label>
                                    <input type="text"
                                           name="meta_title"
                                           id="meta_title"
                                           value="{{ old('meta_title', $b['meta_title'] ?? '') }}"
                                           class="form-control"
                                           maxlength="60"
                                           placeholder="{{ \App\CPU\translate('Ex') }} : {{ \App\CPU\translate('Best Luxury Brands') }}">
                                </div>
                                
                                {{-- Meta Description --}}
                                <div class="form-group">
                                    <label class="title-color" for="meta_description">{{ \App\CPU\translate('Meta_Description') }}</label>
                                    <textarea name="meta_description"
                                              id="meta_description"
                                              rows="3"
                                              class="form-control"
                                              placeholder="{{ \App\CPU\translate('Ex') }} : {{ \App\CPU\translate('Buy premium branded products at best prices') }}">{{ old('meta_description', $b['meta_description'] ?? '') }}</textarea>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="text-center">
                                    <img class="upload-img-view" id="viewer"
                                        onerror="this.src='{{asset('public/assets/back-end/img/160x160/img2.jpg')}}'"
                                        src="{{asset('storage/app/public/brand')}}/{{$b['image']}}" alt="banner image"/>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3">
                            <button type="reset" id="reset" class="btn btn-secondary px-4">{{ \App\CPU\translate('reset')}}</button>
                            <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('update')}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!--modal-->
    @include('shared-partials.image-process._image-crop-modal',['modal_id'=>'brand-image-modal','width'=>1000,'margin_left'=>'-53%'])
    <!--modal-->
</div>
@endsection

@push('script')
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
            document.getElementById('customFileUpload').addEventListener('change', function (e) {
                const file = e.target.files[0];
                const errorDiv = document.getElementById('imageError');
                const viewer = document.getElementById('viewer');
                errorDiv.style.display = 'none';
                errorDiv.textContent = '';
            
                // If no file, do nothing (or reset preview to placeholder if you want)
                if (!file) return;
            
                // Validate file size (<= 30KB)
                // if (file.size > 30 * 1024) {
                //     errorDiv.style.display = 'block';
                //     errorDiv.textContent = 'Image size should not exceed 30KB!';
                //     e.target.value = '';
                //     // Optionally reset viewer to default/placeholder
                //     viewer.src = "{{asset('public/assets/back-end/img/900x400/img1.jpg')}}";
                //     return;
                // }
            
                // Validate image dimensions (512x512)
                const reader = new FileReader();
                reader.onload = function (event) {
                    const img = new Image();
                    img.onload = function () {
                        if (img.width !== 500 || img.height !== 500) {
                            errorDiv.style.display = 'block';
                            errorDiv.textContent = 'Image upload failed. Please upload an image with a 1:1 ratio!';
                            e.target.value = '';
                            // Optionally reset viewer to default/placeholder
                            viewer.src = "{{asset('public/assets/back-end/img/900x400/img1.jpg')}}";
                        } else {
                            // Only update the viewer if all checks pass
                            viewer.src = event.target.result;
                        }
                    };
                    img.src = event.target.result;
                };
                reader.readAsDataURL(file);
            });
        });
    </script>
    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    <script>
        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>

@endpush
