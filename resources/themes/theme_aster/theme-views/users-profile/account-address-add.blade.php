@extends('theme-views.layouts.app')

@section('title', translate('My_Address').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))
@push('css_or_js')
    <link rel="stylesheet" href="{{ theme_asset('assets/plugins/select2/css/select2.min.css') }}">
    <style>
        .select2{
            max-width: 100%;
            border-radius: 0.375rem;
            border: 1px solid #ced4da;
        }
        
         /* Overlay to block UI */
        #location-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            font-size: 18px;
            z-index: 9999;
        }
    </style>
@endpush

@section('content')
<div id="location-overlay">
    <p>Please allow location access to continue using this page.</p>
</div>
    @php($country_code = App\CPU\Helpers::get_business_settings('country_code'))
    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 py-3 mb-5">
        <div class="container">
            <div class="row g-3">
                <!-- Sidebar-->
                @include('theme-views.partials._profile-aside')
                <div class="col-lg-9">
                    <div class="card h-100">
                        <div class="card-body p-lg-4">
                            <div class="mt-4">
                                <form action="{{route('address-store')}}" method="post">
                                    @csrf
                                    <div class="row gy-4">
                                        <div class="col-md-6">
                                            <div class="">
                                                <h6 class="fw-semibold text-muted mb-3">{{translate('Choose_Label')}}</h6>
                                                <ul class="option-select-btn flex-wrap style--two gap-4 mb-4">
                                                    <li>
                                                        <label>
                                                            <input type="radio" name="addressAs" value="home" hidden checked>
                                                            <span><i class="bi bi-house"></i></span>
                                                        </label>
                                                        {{translate('Home')}}
                                                    </li>
                                                    <li>
                                                        <label>
                                                            <input type="radio" name="addressAs" value="permanent" hidden="">
                                                            <span><i class="bi bi-paperclip"></i></span>
                                                        </label>
                                                        {{translate('Permanent')}}
                                                    </li>
                                                    <li>
                                                        <label>
                                                            <input type="radio" name="addressAs" value="office" hidden="">
                                                            <span><i class="bi bi-briefcase"></i></span>
                                                        </label>
                                                        {{translate('Office')}}
                                                    </li>
                                                </ul>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label for="name">{{translate('Contact_Person')}} <span style="color: red;">*</span></label>
                                                <input type="text" id="name" class="form-control" maxlength="50" name="name" placeholder="{{translate('Ex:_Jhon_Doe')}}" required>
                                            </div>
                                            @php($cc = $country_code ? ($country_code === 'IN' ? '+91' : ($country_code === 'AE' ? '+971' : 0)) : 0)
                                            <div class="form-group mb-3">
                                                <label for="phone">{{translate('Phone')}} <span style="color: red;">*</span></label>
                                                <div class="input-group">
                                                    <!-- Country Code Dropdown -->
                                                    <div class="input-group-prepend">
                                                        <select id="country_code" name="country_code" class="form-select" style="max-width: 120px;" required>
                                                            <option value="+971"  {{ $cc == +971  ? 'selected' : '' }}>+971 (UAE)</option>
                                                            <option value="+91" {{ $cc == +91 ? 'selected' : '' }}>+91 (India)</option>
                                                        </select>
                                                    </div>
                                                
                                                    <!-- Phone Number Input -->
                                                    <input
                                                        type="text"
                                                        id="phone"
                                                        name="phone"
                                                        class="form-control"
                                                        value="{{ old('phone') }}"
                                                        placeholder="{{ translate('Ex: 505662949') }}"
                                                        maxlength="10"
                                                        oninput="validatePhone(this)"
                                                        title="Phone number must be 9 or 10 digits depending on country"
                                                        required
                                                    />
                                                </div>
                                            </div>

                                            <div class="form-group mb-3 ">
                                                <label for="country">{{translate('Country')}} <span style="color: red;">*</span></label>
                                                <select name="country" id="country" onchange="getCities(this.value)" class="form-control select_picker" required>
                                                    <option value="" disabled selected>{{translate('Select_Country')}}</option>
                                                    @foreach($countries as $d)
                                                        <option value="{{ $d['name'] }}">{{ $d['name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!--<div class="form-group mb-3">-->
                                            <!--    <label for="city">{{translate('City')}}</label>-->
                                            <!--    <input class="form-control" type="text" id="address-city" name="city" required>-->
                                            <!--</div>-->
                                            <div class="form-group mb-3">
                                                <label for="city">{{translate('City')}} <span style="color: red;">*</span></label>
                                                @if($country_code != 'IN')
                                                    <select name="city" id="city" onchange="getAreas(this.value)" class="form-control select_picker select2" required>
                                                         
                                                    </select>
                                                @else
                                                    <input type="text" name="city" id="city" maxlength="50" class="form-control" placeholder="Hyderabad">
                                                @endif
                                            </div>
                                            
                                            <div class="form-group mb-3">
                                                
                                                @if($country_code != 'IN')
                                                    <label for="area">{{translate('area')}} <span style="color: red;">*</span></label>
                                                    <select name="area" id="area" class="form-control select_picker select2" required>
                                                         
                                                    </select>
                                                @else
                                                    <label for="area">{{translate('area')}} </label>
                                                    <input type="text" name="area" id="area" maxlength="50" class="form-control" placeholder="Malkajgiri">
                                                @endif
                                            </div>
                                            
                                            <div class="form-group mb-3">
                                                <label for="apartment_number">{{ $country_code === 'IN' ? translate('Flat No') : translate('Apartment No') }} <span style="color: red;">*</span> </label>
                                                <input type="text" id="apartment_number" class="form-control" maxlength="50" name="apartment_number" placeholder="{{translate('Ex:9-125')}}" required>
                                            </div>
                                            
                                            <div class="form-group mb-3">
                                                <label for="apartment_name">{{ translate('building_name')}} <span style="color: red;">*</span> </label>
                                                <input type="text" id="apartment_name" class="form-control" maxlength="150" name="apartment_name" placeholder="{{translate('Ex:Beach Rotana Residences')}}" required>
                                            </div>
                                            
                                            <div class="form-group mb-3">
                                                <label for="landmark">{{ $country_code === 'IN' ? translate('Landmark (Optional)') : translate('Street Name & Number') }}</label>
                                                <input type="text" id="landmark" class="form-control" name="landmark" maxlength="150" placeholder="{{translate('Ex:Abu Dhabi Street')}}">
                                            </div>

                                            <div class="form-group">
                                                <label for="zip-code">
                                                    {{ translate('Zip_Code') }}
                                                    @if($country_code == 'IN')
                                                        <span style="color: red;">*</span>
                                                    @endif
                                                </label>
                                                @if($zip_restrict_status)
                                                    <select name="zip" id="" class="form-control select2 select_picker"  data-live-search="true" {{ $country_code == 'IN' ? 'required' : '' }}>
                                                        @foreach($zip_codes as $code)
                                                            <option value="{{ $code->zipcode }}">{{ $code->zipcode }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input class="form-control" type="text" id="zip" name="zip" {{ $country_code == 'IN' ? 'required' : '' }}>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-md-6 mt-5 mt-md-0">
                                            <div class="d-flex justify-content-end mb-5">
                                                <a href="{{ route('user-profile') }}" class="btn-link text-secondary d-flex align-items-baseline">
                                                    <i class="bi bi-chevron-left fs-12"></i> {{translate('Go_back')}}
                                                </a>
                                            </div>

                                            <h6 class="fw-semibold text-muted mb-3">{{translate('Choose_Address_Type')}} <span style="color: red;">*</span></h6>
                                            <div class="d-flex flex-wrap style--two gap-4 mb-3">
                                                <div>
                                                    <label class="d-flex align-items-center gap-2 cursor-pointer">
                                                        <input type="radio" name="is_billing" checked="" value="1">
                                                        {{translate('Billing_Address')}}
                                                    </label>
                                                </div>
                                                <div>
                                                    <label class="d-flex align-items-center gap-2 cursor-pointer">
                                                        <input type="radio" name="is_billing" value="0">
                                                        {{translate('Shipping_Address')}}
                                                    </label>
                                                </div>
                                            </div>

                                            <div class="mb-3 ">
                                                <input id="pac-input"  class="controls rounded __inline-46" title="{{translate('search_your_location_here')}}" type="text" placeholder="{{translate('search_here')}}"/>
                                                <div class="dark-support rounded w-100 __h-14rem" id="location_map_canvas"></div>
                                            </div>

                                            <div class="form-group">
                                                <label for="address">{{translate('Address')}} <span style="color: red;">*</span></label>
                                                <textarea name="address" id="address" readonly rows="5" class="form-control" placeholder="{{translate('Ex:_1216_Dhaka')}}" required></textarea>
                                                <strong class="text-primary">Note: please select your delivery location on map to add the address</strong>
                                            </div>
                                        </div>
                                        <input type="hidden" id="latitude"
                                               name="latitude" class="form-control d-inline"
                                               placeholder="Ex : -94.22213" value="{{$default_location?$default_location['lat']:0}}" required readonly>
                                        <input type="hidden"
                                               name="longitude" class="form-control"
                                               placeholder="Ex : 103.344322" id="longitude" value="{{$default_location?$default_location['lng']:0}}" required >
                                        <div class="col-12">
                                            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center">
                                                <label class="custom-checkbox"></label>
                                                <div class="d-flex justify-content-end gap-3">
                                                    <button type="reset" class="btn btn-secondary">{{translate('Reset')}}</button>
                                                    <button type="submit" class="btn btn-primary">{{translate('Add_Address')}}</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>


    <!-- End Main Content -->
@endsection
@push('script')
    <script src="{{ theme_asset('assets/plugins/select2/js/select2.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('.select_picker').select2();
            var country_code = getCountryName();
            getCities(country_code);
            var city_code = getCityName();
            getAreas(city_code);
        });
        
        // Safe JS - only targets input field, ignores select dropdown
        document.addEventListener('DOMContentLoaded', function() {
            const zipInput = document.getElementById('zip');
            
            // Only apply to text input (not select dropdown)
            if (zipInput && zipInput.tagName === 'INPUT') {
                zipInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/\D/g, '').slice(0, 6);
                });
            }
        });


    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key={{\App\CPU\Helpers::get_business_settings('map_api_key')}}&callback=initAutocomplete&libraries=places&v=3.49" defer></script>

    <script>

        function initAutocomplete() {
            const overlay = document.getElementById("location-overlay");
    
            // **Force location access**
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        let userLat = position.coords.latitude;
                        let userLng = position.coords.longitude;
    
                        overlay.style.display = "none"; // Hide the overlay after permission is granted
    
                        loadMap(userLat, userLng); // Initialize map with user's location
                    },
                    (error) => {
                        console.log("error", error);
                        alert("Location access is required! Please allow location access and reload the page.");
                        location.reload(); // Reload page if location is denied
                    }
                );
            } else {
                alert("Geolocation is not supported by your browser.");
                location.reload();
            }
        }
    
        function loadMap(lat, lng) {
            let myLatLng = { lat: lat, lng: lng };
    
            const map = new google.maps.Map(document.getElementById("location_map_canvas"), {
                center: myLatLng,
                zoom: 13,
                mapTypeId: "roadmap",
            });
    
            let marker = new google.maps.Marker({
                position: myLatLng,
                map: map,
            });
    
            marker.setMap(map);
            var geocoder = new google.maps.Geocoder();
    
            // **Function to update address**
            function setAddress(lat, lng) {
                let latlng = new google.maps.LatLng(lat, lng);
                marker.setPosition(latlng);
                map.panTo(latlng);
                document.getElementById('latitude').value = lat;
                document.getElementById('longitude').value = lng;
    
                geocoder.geocode({ 'latLng': latlng }, function (results, status) {
                    if (status == google.maps.GeocoderStatus.OK && results[0]) {
                        document.getElementById('address').value = results[0].formatted_address;
                    }
                });
            }
    
            // **Click event to update location**
            google.maps.event.addListener(map, 'click', function (mapsMouseEvent) {
                let coordinates = mapsMouseEvent.latLng.toJSON();
                setAddress(coordinates.lat, coordinates.lng);
            });
    
            // **Search Box Functionality**
            const input = document.getElementById("pac-input");
            const searchBox = new google.maps.places.SearchBox(input);
            map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);
    
            map.addListener("bounds_changed", () => {
                searchBox.setBounds(map.getBounds());
            });
    
            let markers = [];
    
            searchBox.addListener("places_changed", () => {
                const places = searchBox.getPlaces();
                if (places.length == 0) return;
    
                markers.forEach((marker) => marker.setMap(null));
                markers = [];
    
                const bounds = new google.maps.LatLngBounds();
                places.forEach((place) => {
                    if (!place.geometry || !place.geometry.location) {
                        console.log("Returned place contains no geometry");
                        return;
                    }
    
                    let mrkr = new google.maps.Marker({
                        map,
                        title: place.name,
                        position: place.geometry.location,
                    });
    
                    google.maps.event.addListener(mrkr, "click", function () {
                        setAddress(this.position.lat(), this.position.lng());
                    });
    
                    markers.push(mrkr);
    
                    if (place.geometry.viewport) {
                        bounds.union(place.geometry.viewport);
                    } else {
                        bounds.extend(place.geometry.location);
                    }
                });
    
                map.fitBounds(bounds);
            });
    
            // **Auto-set initial address**
            setAddress(lat, lng);
        }

        $(document).on('ready', function () {
            initAutocomplete();
        });
        $(document).on("keydown", "input", function(e) {
            if (e.which==13) e.preventDefault();
        });
    </script>
@endpush
