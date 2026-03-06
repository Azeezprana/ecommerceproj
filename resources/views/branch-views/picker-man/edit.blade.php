@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Update picker-man'))

@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/deliveryman.png') }}" width="20" alt="">
                {{ \App\CPU\translate('Update_Pickerman') }}
            </h2>
            <a class="btn btn--primary" href="{{url()->previous()}}">
                        <i class="tio-chevron-left"></i>
                        {{\App\CPU\translate('back')}}
                    </a>
        </div>
        <!-- End Page Title -->

        <div class="row">
            <div class="col-12 mb-3">
                <form action="{{ route('branch.picker-man.update', [$picker_man['id']]) }}" method="post"
                    enctype="multipart/form-data">
                    <div class="card">
                        <div class="card-body">

                            @csrf
                            <h5 class="mb-0 page-header-title d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                                <i class="tio-user"></i>
                                {{ \App\CPU\translate('General_Information') }}
                            </h5>
                            <div class="row">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="title-color d-flex"
                                            for="f_name">{{ \App\CPU\translate('select_branch') }} <span style="color: red;">*</span></label></label>
                                        <select 
                                            class="custom-select custom-select text-capitalize min-h-45px"
                                            name="branch_id">
                                            @foreach ($branches as $branch)
                                                <option value="{{ $branch->id }}" {{ $picker_man['branch_id'] == $branch['id'] ? 'selected' : '' }}>
                                                    {{ $branch->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6 col-12">
                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('first') }}
                                            {{ \App\CPU\translate('name') }} <span style="color: red;">*</span></label>
                                        <input type="text" value="{{ $picker_man['f_name'] }}" name="f_name"
                                            class="form-control" placeholder="{{ \App\CPU\translate('New delivery-man') }}"
                                            required>
                                    </div>

                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('last') }}
                                            {{ \App\CPU\translate('name') }} <span style="color: red;">*</span></label>
                                        <input type="text" value="{{ $picker_man['l_name'] }}" name="l_name"
                                            class="form-control" placeholder="{{ \App\CPU\translate('Last Name') }}"
                                            required>
                                    </div>
                                    @php($cc=\App\Model\BusinessSetting::where('type','country_code')->first())
                                    @php($cc = $cc ? ($cc->value === 'IN' ? '91' : ($cc->value === 'AE' ? '971' : 0)) : 0)
                                    <div class="form-group">
                                        <label class="title-color d-flex"
                                            for="exampleFormControlInput1">{{ \App\CPU\translate('phone') }} <span style="color: red;">*</span></label>
                                        <div class="input-group mb-3">
                                            <div class="input-group-prepend">
                                                <select
                                                    class="js-example-basic-multiple js-states js-example-responsive form-control"
                                                    name="country_code" id="colors-selector" required>
                                                    @foreach ($telephone_codes as $code)
                                                        <option value="{{ $code['code'] }}"
                                                            {{ $code['code'] == ($picker_man['country_code']?$picker_man['country_code']:$cc)  ? 'selected' : '' }}>
                                                            {{ $code['name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <input type="text" name="phone" value="{{ $picker_man['phone'] }}"
                                                class="form-control"
                                                placeholder="{{ \App\CPU\translate('Ex : 017********') }}" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 col-12">
                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('identity') }}
                                            {{ \App\CPU\translate('type') }} <span style="color: red;">*</span></label>
                                        <select name="identity_type" class="form-control">
                                            <option value="passport"
                                                {{ $picker_man['identity_type'] == 'passport' ? 'selected' : '' }}>
                                                {{ \App\CPU\translate('passport') }}
                                            </option>
                                            <option value="driving_license"
                                                {{ $picker_man['identity_type'] == 'driving_license' ? 'selected' : '' }}>
                                                {{ \App\CPU\translate('driving') }} {{ \App\CPU\translate('license') }}
                                            </option>
                                            <option value="nid"
                                                {{ $picker_man['identity_type'] == 'nid' ? 'selected' : '' }}>
                                                {{ \App\CPU\translate('nid') }}
                                            </option>
                                            <option value="company_id"
                                                {{ $picker_man['identity_type'] == 'company_id' ? 'selected' : '' }}>
                                                {{ \App\CPU\translate('company') }} {{ \App\CPU\translate('id') }}
                                            </option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('identity') }}
                                            {{ \App\CPU\translate('number') }} <span style="color: red;">*</span></label>
                                        <input type="text" name="identity_number"
                                            value="{{ $picker_man['identity_number'] }}" class="form-control"
                                            placeholder="{{ \App\CPU\translate('Ex : DH-23434-LS') }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('address') }}</label>
                                        <textarea name="address" class="form-control" id="address" rows="1" placeholder="Address">{{ $picker_man['address'] }}</textarea>
                                    </div>


                                </div>
                            </div>
                            @php($image_sizes_enable = App\CPU\Helpers::get_business_settings('image_sizes_enable'))
                            <div class="row">
                                <div class="col-md-6 col-12">
                                    <div class="form-group">
                                        <div class="d-flex mb-2 gap-2 align-items-center">
                                            <label class="title-color mb-0">{{ \App\CPU\translate('pickerman') }}
                                                {{ \App\CPU\translate('image') }} <span style="color: red;">*</span></label>
                                            <span class="text-info"> ( <?php echo $image_sizes_enable == 0 ? (\App\CPU\translate('ratio') . ' 1:1') : ('320 X 320 ' . \App\CPU\translate('pixels')); ?> )</span>
                                        </div>
                                        <div class="form-group">
                                            <div class="custom-file">
                                                <input type="file" name="image" id="customFileEg1"
                                                    class="custom-file-input" 
                                                    accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
                                                <label class="custom-file-label"
                                                    for="customFileEg1">{{ \App\CPU\translate('choose') }}
                                                    {{ \App\CPU\translate('file') }}</label>
                                            </div>
                                        </div>
                                        <center>
                                            <img class="upload-img-view" id="viewer"
                                                src="{{ asset('storage/app/public/delivery-man') . '/' . $picker_man['image'] }}"
                                                onerror="this.src='{{asset('public/assets/back-end/img/160x160/img2.jpg')}}'"
                                                alt="picker-man image" />
                                        </center>
                                    </div>
                                </div>
                                <div class="col-md-6 col-12">

                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('identity') }}
                                            {{ \App\CPU\translate('image') }} <span style="color: red;">*</span></label>
                                        <div>
                                            <div class="row" id="coba">
                                                @foreach (json_decode($picker_man['identity_image'], true) as $img)
                                                    <div class="col-md-4 mb-3">
                                                        <img height="150"
                                                            src="{{ asset('storage/app/public/delivery-man') . '/' . $img }}"
                                                            onerror="this.src='{{asset('public/assets/back-end/img/160x160/img2.jpg')}}'"
                                                            >
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>


                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card mt-3">
                        <!-- End Page Header -->
                        <div class="card-body">
                            <h5 class="mb-0 page-header-title d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                                <i class="tio-user"></i>
                                {{ \App\CPU\translate('Account_Information') }}
                            </h5>
                            <div class="row">

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('email') }} <span style="color: red;">*</span></label>
                                        <input type="email" value="{{ $picker_man['email'] }}" name="email"
                                            class="form-control"
                                            placeholder="{{ \App\CPU\translate('Ex : ex@example.com') }}" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="title-color d-flex">{{ \App\CPU\translate('password') }}</label>
                                        <input type="text" name="password" class="form-control"
                                            placeholder="{{ \App\CPU\translate('Ex : password') }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label
                                            class="title-color d-flex">{{ \App\CPU\translate('confirm_password') }}</label>
                                        <input type="text" name="confirm_password" class="form-control"
                                            placeholder="{{ \App\CPU\translate('Ex : password') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-3 justify-content-end">
                                <button type="reset" id="reset"
                                    class="btn btn-secondary px-4">{{ \App\CPU\translate('reset') }}</button>
                                <button type="submit"
                                    class="btn btn--primary px-4">{{ \App\CPU\translate('submit') }}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('script_2')
    <script>
        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>
    <script>
        function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#viewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#customFileEg1").change(function () {
            readURL(this);
        });
    </script>

    <script src="{{asset('public/assets/back-end/js/spartan-multi-image-picker.js')}}"></script>
    <script type="text/javascript">
        $(function () {
            $("#coba").spartanMultiImagePicker({
                fieldName: 'identity_image[]',
                maxCount: 5,
                rowHeight: 'auto',
                groupClassName: 'col-6 col-md-4',
                maxFileSize: '',
                placeholderImage: {
                    image: '{{asset('public/assets/back-end/img/400x400/img2.jpg')}}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function (index, file) {

                },
                onRenderedPreview: function (index) {

                },
                onRemoveRow: function (index) {

                },
                onExtensionErr: function (index, file) {
                    toastr.error('Please only input png or jpg type file', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function (index, file) {
                    toastr.error('File size too big', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        });
    </script>
@endpush
