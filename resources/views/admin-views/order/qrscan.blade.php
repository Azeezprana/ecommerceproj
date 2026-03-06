@extends('layouts.back-end.app')

@php
    $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
@endphp

@section('title', \App\CPU\translate('QR Scan'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        #reader {
            width: 300px;
            margin: auto;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 8px;
        }
    </style>
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{asset('/public/assets/back-end/img/add-new-employee.png')}}" alt="">
            {{ \App\CPU\translate('QR Scanner') }}
        </h2>
        <a class="btn btn--primary" href="{{ url()->previous() }}">
            <i class="tio-chevron-left"></i>
            {{ \App\CPU\translate('back') }}
        </a>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body text-center">

                    <h5 class="mb-3">{{ \App\CPU\translate('Scan QR Code') }}</h5>

                    <button class="btn btn--primary mb-3" id="startScan">
                        <i class="tio-camera"></i>
                        {{ \App\CPU\translate('Scan from Camera') }}
                    </button>
                    <button class="btn btn--secondary mb-3 ml-2" id="switchCamera" style="display:none;">
                        <i class="tio-refresh"></i>
                        {{ \App\CPU\translate('Switch Camera') }}
                    </button>

                    <div id="reader" style="display:none;"></div>

                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('script')
@push('script')
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
    let html5QrCode;
    let cameras = [];
    let currentCameraIndex = 0;
    let isScanning = false;

    function startScanner(cameraId) {

        $('#reader').show();

        html5QrCode.start(
            cameraId,
            {
                fps: 10,
                qrbox: 250
            },
            (decodedText) => {

                html5QrCode.stop().then(() => {
                    $('#reader').hide();
                });

                toastr.success('QR scanned successfully');

                window.location.href =
                    "{{ url('/admin/orders/details') }}/" + decodedText;
            },
            (error) => {
                // ignore scan errors
            }
        );
    }

    $('#startScan').on('click', function () {

        if (isScanning) return;

        isScanning = true;
        html5QrCode = new Html5Qrcode("reader");

        Html5Qrcode.getCameras().then(devices => {

            cameras = devices;

            if (!cameras.length) {
                toastr.error('No camera found on this device');
                return;
            }

            // Show switch camera button only if multiple cameras
            if (cameras.length > 1) {
                $('#switchCamera').show();
            }

            startScanner(cameras[currentCameraIndex].id);

        }).catch(err => {
            toastr.error('Camera permission denied');
            console.error(err);
        });
    });

    $('#switchCamera').on('click', function () {

        if (!cameras.length) return;

        currentCameraIndex = (currentCameraIndex + 1) % cameras.length;

        toastr.info('Switching camera');

        html5QrCode.stop().then(() => {
            startScanner(cameras[currentCameraIndex].id);
        });
    });
</script>
@endpush



