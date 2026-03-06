@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('Brand Add'))

@push('css_or_js')
    <link href="{{asset('public/assets/back-end')}}/css/select2.min.css" rel="stylesheet"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <h2 class="h1 mb-0 d-flex align-items-center gap-2">
            <img width="20" src="{{asset('/public/assets/back-end/img/brand.png')}}" alt="">
            {{\App\CPU\translate('Brand')}} {{\App\CPU\translate('Setup')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-3">
                <div class="card-body" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                    <form action="{{route('admin.brand.add-new')}}" method="post" enctype="multipart/form-data">
                        @csrf

                        @php($default_lang = json_decode($language)[0])
                        <ul class="nav nav-tabs w-fit-content mb-4">
                            @foreach(json_decode($language) as $lang)
                                <li class="nav-item">
                                    <a class="nav-link lang_link {{$lang == $default_lang? 'active':''}}" href="#"
                                        id="{{$lang}}-link">{{ucfirst(\App\CPU\Helpers::get_language_name($lang)).'('.strtoupper($lang).')'}}</a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="row">
                            <div class="col-md-6">
                                @foreach(json_decode($language) as $index => $lang)
                                    <div class="form-group {{$lang != $default_lang ? 'd-none':''}} lang_form"
                                            id="{{$lang}}-form">
                                        <label for="name_{{$lang}}" class="title-color">
                                            {{ \App\CPU\translate('Brand_Name')}}
                                            <span class="text-danger">*</span> ({{strtoupper($lang)}})
                                        </label>

                                        <input
                                            type="text"
                                            name="name[]"
                                            class="form-control"
                                            id="name_{{$lang}}"
                                            value="{{ old('name.'.$index) }}"
                                            placeholder="{{\App\CPU\translate('Ex')}} : {{\App\CPU\translate('LUX')}}"
                                            {{$lang == $default_lang? 'required':''}}
                                        >
                                    </div>
                                    <input type="hidden" name="lang[]" value="{{$lang}}">
                                @endforeach

                                <div class="form-group">
                                    <label for="customFileUpload" class="title-color">
                                        {{ \App\CPU\translate('Brand_Logo')}}
                                        <span class="text-danger">*</span>
                                    </label>
                                    <span class="ml-1 text-info">( {{\App\CPU\translate('ratio')}} 1:1 )</span>

                                    <div class="custom-file text-left" required>
                                        <input
                                            type="file"
                                            name="image"
                                            id="customFileUpload"
                                            class="custom-file-input"
                                            accept=".jpg,.jpeg,.png,.gif,.bmp,.tif,.webp,.avif,.tiff,image/*"
                                        >
                                        <label class="custom-file-label" for="customFileUpload">
                                            {{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}
                                        </label>
                                    </div>
                                </div>

                                <div id="imageError" class="text-danger mt-2" style="display: none;"></div>

                                {{-- Meta Title --}}
                                <div class="form-group">
                                    <label for="meta_title" class="title-color">
                                        {{ \App\CPU\translate('Meta_Title') }}
                                    </label>
                                    <input type="text"
                                           name="meta_title"
                                           id="meta_title"
                                           class="form-control"
                                           value="{{ old('meta_title') }}"
                                           maxlength="60"
                                           placeholder="{{ \App\CPU\translate('Ex') }} : {{ \App\CPU\translate('Best Luxury Brands') }}">
                                </div>

                                {{-- Meta Description --}}
                                <div class="form-group">
                                    <label for="meta_description" class="title-color">
                                        {{ \App\CPU\translate('Meta_Description') }}
                                    </label>
                                    <textarea name="meta_description"
                                              id="meta_description"
                                              rows="3"
                                              class="form-control"
                                              placeholder="{{ \App\CPU\translate('Ex') }} : {{ \App\CPU\translate('Buy premium branded products at best prices') }}">{{ old('meta_description') }}</textarea>
                                </div>
                            </div>

                            <div class="col-md-6 mb-4">
                                <div class="text-center">
                                    <img class="upload-img-view" id="viewer"
                                        src="{{asset('public\assets\back-end\img\400x400\img2.jpg')}}"
                                        alt="banner image"/>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-3 justify-content-end">
                            <button type="reset" id="reset" class="btn btn-secondary px-4">{{ \App\CPU\translate('reset')}}</button>
                            <button type="submit" class="btn btn--primary px-4">{{ \App\CPU\translate('submit')}}</button>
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
        $(".lang_link").click(function (e) {
            e.preventDefault();
            $(".lang_link").removeClass('active');
            $(".lang_form").addClass('d-none');
            $(this).addClass('active');

            let form_id = this.id;
            let lang = form_id.split("-")[0];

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

    <script>
        $(document).ready(function() {
            $('#dataTable').DataTable();
        });
        $(document).on('click', '.delete', function () {
            var id = $(this).attr("id");
            Swal.fire({
                title: '{{\App\CPU\translate('are_you_sure?')}}',
                text: "{{\App\CPU\translate('You_will_not_be_able_to_revert_this!')}}",
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{\App\CPU\translate('Yes')}} {{\App\CPU\translate('delete_it')}}!'
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "{{route('admin.brand.delete')}}",
                        method: 'POST',
                        data: {id: id},
                        success: function () {
                            toastr.success('{{\App\CPU\translate('Brand_deleted_successfully')}}');
                            location.reload();
                        }
                    });
                }
            })
        });
    </script>
@endpush
