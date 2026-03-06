@extends('layouts.back-end.app')

@section('title','Update Area')

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-header-title">
            {{ \App\CPU\translate('Area Update') }}
        </h1>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5> {{ \App\CPU\translate('Area Update') }}</h5>
            <a href="{{ route('admin.area-creation.list') }}" class="btn btn-sm btn-primary">{{ \App\CPU\translate('Back')}}</a>
        </div>

        <form method="POST" action="{{ route('admin.area-creation.update',[$area['id']]) }}" id="areaForm">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6 col-md-12">
                        <label class="form-label">{{ \App\CPU\translate('Branch')}} <span class="text-danger">*</span></label>
                        <select 
                            class="custom-select custom-select text-capitalize min-h-45px"
                            name="branch_id">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ $area['branch_id'] == $branch['id'] ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>

                        <label class="form-label mt-3">{{ \App\CPU\translate('Area Name')}} <span class="text-danger">*</span></label>
                        <input type="text"
                           name="area_name"
                           id="area_name"
                           value="{{ $area['area_name'] }}"
                           class="form-control"
                           maxlength="100"
                           oninput="allowAreaName(this)"
                           placeholder="Area Name">

                        <label class="form-label mt-3">{{ \App\CPU\translate('Latitude')}} <span class="text-danger">*</span></label>
                        <input type="text" name="latitude" id="latitude"
                           value="{{ $area['latitude'] }}"
                           oninput="allowOnlyLatLng(this)"
                           class="form-control"
                           placeholder="Latitude">


                        <label class="form-label mt-3">{{ \App\CPU\translate('Longitude')}} <span class="text-danger">*</span></label>
                        <input type="text" name="longitude" id="longitude"
                           value="{{ $area['longitude'] }}"
                           oninput="allowOnlyLatLng(this)"
                           class="form-control"
                           placeholder="Longitude">

                        <label class="form-label mt-3">{{ \App\CPU\translate('Coverage')}} (Km) <span class="text-danger">*</span></label>
                        <input type="text"
                           name="coverage"
                           id="coverage"
                           value="{{ $area['coverage'] }}"
                           oninput="allowCoverage(this)"
                           class="form-control"
                           placeholder="Coverage in KM">

                    </div>

                    <div class="col-md-6" id="location_map_div">
                        <input id="pac-input" class="controls rounded" data-toggle="tooltip"
                            data-placement="right"
                            data-original-title="{{ \App\CPU\translate('search_your_location_here') }}"
                            type="text"
                            placeholder="{{ \App\CPU\translate('search_here') }}" />
                        <div id="location_map_canvas" class="overflow-hidden rounded"
                            style="height: 100%"></div>
                    </div>
                </div>
            </div>

            <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary">{{ \App\CPU\translate('Update')}}</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('script_2')
<script
        src="https://maps.googleapis.com/maps/api/js?key={{ \App\Model\BusinessSetting::where('type', 'map_api_key')->first()->value }}&libraries=places&v=3.45.8">
    </script>

<script>
$(document).ready(function() {
    function initAutocomplete() {
        var myLatLng = {

            lat: {{$area['latitude']}},
            lng: {{$area['longitude']}}
        };
        const map = new google.maps.Map(document.getElementById("location_map_canvas"), {
            center: {
                lat: {{$area['latitude']}},
                lng: {{$area['longitude']}}
            },
            zoom: 13,
            mapTypeId: "roadmap",
        });

        var marker = new google.maps.Marker({
            position: myLatLng,
            map: map,
        });

        marker.setMap(map);
        var geocoder = geocoder = new google.maps.Geocoder();
        google.maps.event.addListener(map, 'click', function(mapsMouseEvent) {
            var coordinates = JSON.stringify(mapsMouseEvent.latLng.toJSON(), null, 2);
            var coordinates = JSON.parse(coordinates);
            var latlng = new google.maps.LatLng(coordinates['lat'], coordinates['lng']);
            marker.setPosition(latlng);
            map.panTo(latlng);

            document.getElementById('latitude').value = coordinates['lat'];
            document.getElementById('longitude').value = coordinates['lng'];


            geocoder.geocode({
                'latLng': latlng
            }, function(results, status) {
                if (status == google.maps.GeocoderStatus.OK) {
                    if (results[1]) {
                        document.getElementById('address').innerHtml = results[1]
                            .formatted_address;
                    }
                }
            });
        });
        // Create the search box and link it to the UI element.
        const input = document.getElementById("pac-input");
        const searchBox = new google.maps.places.SearchBox(input);
        map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);
        // Bias the SearchBox results towards current map's viewport.
        map.addListener("bounds_changed", () => {
            searchBox.setBounds(map.getBounds());
        });
        let markers = [];
        // Listen for the event fired when the user selects a prediction and retrieve
        // more details for that place.
        searchBox.addListener("places_changed", () => {
            const places = searchBox.getPlaces();

            if (places.length == 0) {
                return;
            }
            // Clear out the old markers.
            markers.forEach((marker) => {
                marker.setMap(null);
            });
            markers = [];
            // For each place, get the icon, name and location.
            const bounds = new google.maps.LatLngBounds();
            places.forEach((place) => {
                if (!place.geometry || !place.geometry.location) {
                    console.log("Returned place contains no geometry");
                    return;
                }
                var mrkr = new google.maps.Marker({
                    map,
                    title: place.name,
                    position: place.geometry.location,
                });
                google.maps.event.addListener(mrkr, "click", function(event) {
                    document.getElementById('latitude').value = this.position.lat();
                    document.getElementById('longitude').value = this.position
                        .lng();
                });

                markers.push(mrkr);

                if (place.geometry.viewport) {
                    // Only geocodes have viewport.
                    bounds.union(place.geometry.viewport);
                } else {
                    bounds.extend(place.geometry.location);
                }
            });
            map.fitBounds(bounds);
        });
    };
    initAutocomplete();
});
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
