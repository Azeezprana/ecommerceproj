@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Corporate Update'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{asset('/public/assets/back-end/img/corporate_creation.png')}}" alt="">
            {{\App\CPU\translate('corporate_update')}}
        </h2>
    </div>
    <!-- End Page Title -->
</div>
@endsection