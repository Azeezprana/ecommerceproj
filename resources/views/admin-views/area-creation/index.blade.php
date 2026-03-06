{{-- resources/views/admin/area/create.blade.php --}}
@extends('layouts.back-end.app')

@section('title','Add Area')

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-header-title">
            {{ \App\CPU\translate('Area Creation') }}
        </h1>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5>Add New Area</h5>
            <a href="{{ route('admin.area-creation.list') }}" class="btn btn-sm btn-primary">{{ \App\CPU\translate('Back')}}</a>
        </div>

        <form method="POST" action="{{ route('admin.area-creation.store') }}" id="areaForm">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6 col-md-12">
                        <label class="form-label">{{ \App\CPU\translate('Branch')}} <span class="text-danger">*</span></label>
                        <select 
                            class="custom-select custom-select text-capitalize min-h-45px"
                            name="branch_id">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}">
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>

                        <label class="form-label mt-3">{{ \App\CPU\translate('Area Name')}} <span class="text-danger">*</span></label>
                        <input type="text"
                           name="area_name"
                           id="area_name"
                           class="form-control"
                           maxlength="100"
                           oninput="allowAreaName(this)"
                           placeholder="Area Name">

                        <label class="form-label mt-3">{{ \App\CPU\translate('Latitude')}} <span class="text-danger">*</span></label>
                        <input type="text" name="latitude" id="latitude"
                           oninput="allowOnlyLatLng(this)"
                           class="form-control"
                           placeholder="Latitude">


                        <label class="form-label mt-3">{{ \App\CPU\translate('Longitude')}} <span class="text-danger">*</span></label>
                        <input type="text" name="longitude" id="longitude"
                           oninput="allowOnlyLatLng(this)"
                           class="form-control"
                           placeholder="Longitude">

                        <label class="form-label mt-3">{{ \App\CPU\translate('Coverage')}} (Km) <span class="text-danger">*</span></label>
                        <input type="text"
                           name="coverage"
                           id="coverage"
                           oninput="allowCoverage(this)"
                           class="form-control"
                           placeholder="Coverage in KM">
                    </div>

                    <div class="col-lg-6 col-md-12">
                        <input id="searchBox" class="form-control mb-2" placeholder="Search location">
                        <div id="map" class="rounded" style="height:380px;"></div>
                    </div>
                </div>
            </div>

            <div class="card-footer text-end">
                <button type="reset" class="btn btn-secondary">{{ \App\CPU\translate('Reset')}}</button>
                <button type="submit" class="btn btn-primary">{{ \App\CPU\translate('Save')}}</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('script_2')
<script src="https://maps.googleapis.com/maps/api/js?key={{ \App\Model\BusinessSetting::where('type','map_api_key')->first()->value }}&libraries=places"></script>

<script>
let map, marker;

function initMap(lat = 20.5937, lng = 78.9629) {
    const center = { lat: parseFloat(lat), lng: parseFloat(lng) };

    map = new google.maps.Map(document.getElementById("map"), {
        zoom: 14,
        center: center
    });

    marker = new google.maps.Marker({ map });

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            setLocation(pos.coords.latitude, pos.coords.longitude);
        });
    }

    const searchBox = new google.maps.places.SearchBox(document.getElementById("searchBox"));
    searchBox.addListener("places_changed", () => {
        const place = searchBox.getPlaces()[0];
        if (place?.geometry) {
            setLocation(place.geometry.location.lat(), place.geometry.location.lng());
        }
    });

    map.addListener("click", e => {
        setLocation(e.latLng.lat(), e.latLng.lng());
    });
}

function setLocation(lat, lng) {
    const location = { lat: parseFloat(lat), lng: parseFloat(lng) };
    marker.setPosition(location);
    map.setCenter(location);

    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;
}

window.onload = () => initMap();
</script>
<script>
    document.getElementById('areaForm').addEventListener('submit', function (e) {
        e.preventDefault();
    
        const areaNameInput  = document.getElementById('area_name');
        const latitudeInput  = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');
        const coverageInput  = document.getElementById('coverage');
    
        const areaName  = areaNameInput.value.trim();
        const latitude  = latitudeInput.value.trim();
        const longitude = longitudeInput.value.trim();
        const coverage  = coverageInput.value.trim();
    
        // 🔴 Area name
        if (!areaName) {
            return showError('Area name is required');
        }
    
        if (!/^[a-zA-Z0-9 ]+$/.test(areaName)) {
            return showError('Area name must be alphanumeric only');
        }
    
        if (areaName.length > 100) {
            return showError('Area name must not exceed 100 characters');
        }
    
        // 🔴 Latitude empty check
        if (!latitude) {
            return showError('Latitude is required');
        }
    
        // 🔴 Longitude empty check
        if (!longitude) {
            return showError('Longitude is required');
        }
    
        // 🔴 Latitude format + range
        if (!isValidLatLng(latitude, 'lat')) {
            return showError('Latitude must be between -90 and 90 with up to 6 decimal places');
        }
    
        // 🔴 Longitude format + range
        if (!isValidLatLng(longitude, 'lng')) {
            return showError('Longitude must be between -180 and 180 with up to 6 decimal places');
        }
    
        // 🔴 Coverage
        if (!coverage) {
            return showError('Coverage is required');
        }
    
        if (isNaN(coverage) || coverage <= 0 || coverage > 999.99) {
            return showError('Coverage must be between 0.01 and 999.99 Km');
        }
    
        // ✅ All validations passed
        this.submit();
    });
    
    // Helper function
    function isValidLatLng(value, type) {
        const regex = type === 'lat'
            ? /^-?\d{1,2}(\.\d{1,20})?$/
            : /^-?\d{1,3}(\.\d{1,20})?$/;
    
        if (!regex.test(value)) return false;
    
        const num = parseFloat(value);
    
        return type === 'lat'
            ? num >= -90 && num <= 90
            : num >= -180 && num <= 180;
    }
    
    // SweetAlert popup
    function showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: message,
            confirmButtonText: 'OK'
        });
    }
</script>
<script>
    function allowOnlyLatLng(el, type = 'lat') {
        // Remove invalid characters
        el.value = el.value.replace(/[^0-9\.\-]/g, '');
    
        // Allow only one minus at start
        if (el.value.indexOf('-') > 0) {
            el.value = el.value.replace('-', '');
        }
    
        // Allow only one decimal
        if ((el.value.match(/\./g) || []).length > 1) {
            el.value = el.value.substring(0, el.value.length - 1);
        }
    
        // Split integer & decimal
        let [intPart, decPart] = el.value.replace('-', '').split('.');
    
        // 🔒 Restrict integer digits
        if (type === 'lat' && intPart.length > 2) {
            intPart = intPart.substring(0, 2);
        }
    
        if (type === 'lng' && intPart.length > 3) {
            intPart = intPart.substring(0, 3);
        }
    
        // 🔒 Restrict decimals to 6 digits
        if (decPart) {
            decPart = decPart.substring(0, 20);
        }
    
        // Rebuild value
        el.value =
            (el.value.startsWith('-') ? '-' : '') +
            intPart +
            (decPart !== undefined ? '.' + decPart : '');
    }
    function allowAreaName(el) {
        // Allow only letters, numbers and spaces
        el.value = el.value.replace(/[^a-zA-Z0-9 ]/g, '');
    
        // Prevent multiple spaces
        el.value = el.value.replace(/\s{2,}/g, ' ');
    }
    function allowCoverage(el) {
        // Remove invalid characters
        el.value = el.value.replace(/[^0-9.]/g, '');
    
        // Allow only one decimal
        if ((el.value.match(/\./g) || []).length > 1) {
            el.value = el.value.substring(0, el.value.length - 1);
        }
    
        let parts = el.value.split('.');
    
        // Max 3 digits before decimal
        if (parts[0].length > 3) {
            parts[0] = parts[0].substring(0, 3);
        }
    
        // Max 2 digits after decimal
        if (parts[1]) {
            parts[1] = parts[1].substring(0, 2);
        }
    
        el.value = parts.join('.');
    
        // Max value enforcement
        if (parseFloat(el.value) > 999.99) {
            el.value = '999.99';
        }
    }
</script>
@endpush
