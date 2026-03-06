@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Platform_fee'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/business-setup.png')}}" alt="">
                {{\App\CPU\translate('Business_Setup')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- Inlile Menu -->
        @include('admin-views.business-settings.business-setup-inline-menu')
        <!-- End Inlile Menu -->

        <form action="{{ route('admin.business-settings.platform-fee.update') }}" method="POST"
                enctype="multipart/form-data">
            @csrf
            @if(session()->get('admin_branch_id') == "all")
            <span class="text-danger">{{\App\CPU\translate('Note: Showing main branch details.')}}</span>
            @endif
            <!-- Business Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0 text-capitalize d-flex gap-1">
                        <i class="tio-briefcase"></i>
                        {{ \App\CPU\translate('platform_fee') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="title-color d-flex">
                                    {{ \App\CPU\translate('platform_fee') }}
                                </label>

                                <input type="number"
                                    name="platform_percentage"
                                    class="form-control"
                                    min="0"
                                    step="0.001"
                                    oninput="validateNumberInput(this)"
                                    value="{{ $platform_percentage }}"
                                    placeholder="Enter platform %">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Submit')}}</button>
            </div>
        </form>
    </div>
@endsection

@push('script')
    <script src="{{asset('public/assets/back-end')}}/js/tags-input.min.js"></script>
    <script src="{{ asset('public/assets/select2/js/select2.min.js')}}"></script>


    <script>
        @php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
        @php($language = $language->value ?? null)
        let language = {{$language}};
        $('#language').val(language);
    </script>
    
    <script>
    function validateNumberInput(input) {
        const value = input.value;
        // Allow empty
        if (value === '') return;
    
        // Regular expression: 1-6 digits before decimal, optional decimal, up to 3 digits after
        const regex = /^(\d{1,6})(\.\d{0,3})?$/;
    
        // If input does NOT match, revert to previous valid value
        if (!regex.test(value)) {
            // Remove last entered character
            input.value = input.value.slice(0, -1);
        }
    }
    </script>
    
@endpush
