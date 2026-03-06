@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('branch'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
            <h2 class="h1 mb-0 d-flex align-items-center gap-2">
                <img width="20" src="{{ asset('/public/assets/back-end/img/branch.png') }}" alt="">
                {{ \App\CPU\translate('Branch') }} {{ \App\CPU\translate('Update') }}
            </h2>
             <a class="btn btn--primary" href="{{route('branch.branch.list')}}">
                        <i class="tio-chevron-left"></i>
                        {{\App\CPU\translate('back')}}
                    </a>
        </div>
        <!-- End Page Title -->
        <div class="row g-3">
            <div class="col-sm-12">
                @php($branch_count = \App\Model\Branch::count())


                <form action="{{ route('branch.branch.update', [$branch['id']]) }}"  method="post" onsubmit="return ValidationForm()"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="row g-2">
                        <div class="col-sm-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="tio-user"></i>
                                        {{ \App\CPU\translate('store_information') }}
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-8">
                                            <div class="row g-3">
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label class="input-label"
                                                            for="exampleFormControlInput1">{{ \App\CPU\translate('branch_Name') }}<span class="text-danger">*</span></label>
                                                        <input type="text" name="name" id="name" value="{{ $branch['name'] }}" oninput="this.value = this.value.replace(/[^a-zA-Z0-9 ]/g, '')"
                                                            class="form-control"
                                                            placeholder="{{ \App\CPU\translate('New Branch') }}"  >
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label
                                                            class="input-label">{{ \App\CPU\translate('currency_symbol') }}<span class="text-danger">*</span></label>
                                                        <input type="text" name="currency_symbol" id="currency_symbol" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('Ex: ₹') }}" oninput="this.value = this.value.replace(/[^^\u0020-\u007E\u20A0-\u20CF]/g, '').slice(0,1)"
                                                            value="{{ $branch['currency_symbol'] }}" maxlength="1"  >
                                                    </div>
                                                </div>
                                                @if($non_indian_flag == 1)
                                                <div class="col-12">
                                                    <div class="form-group mb-0">
                                                        <label
                                                            class="input-label">{{ \App\CPU\translate('select_emirate') }} <span class="text-danger">*</span></label>
                                                        <?php
                                                            $selectedAreas = is_array($branch['areas']) ? $branch['areas'] : json_decode($branch['areas'], true);
                                                        ?>
                                                        {{-- Hidden fields to send to controller --}}
                                                        @if($selectedAreas)
                                                            @foreach($selectedAreas as $area)
                                                                <input type="hidden" name="areas[]" value="{{ $area }}">
                                                            @endforeach
                                                        @endif
                                                
                                                        {{-- Disabled select for read-only display --}}
                                                        <select multiple id="mySelect" class="form-control select2" disabled>
                                                            @foreach($filteredAreas as $area)
                                                                <option value="{{ $area['name'] }}" 
                                                                    @if($selectedAreas && in_array($area['name'], $selectedAreas)) selected @endif>
                                                                    {{ $area['name'] }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        
                                                        
                                                    </div>
                                                </div>
                                                @endif
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                         <label
                                                    class="input-label">{{ \App\CPU\translate('first_name') }}<span class="text-danger">*</span></label> 
                                                        <input type="text" id ="first_name" name="first_name" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('first_Name') }}" oninput="this.value = this.value.replace(/[^a-zA-Z ]/g, '')"

                                                            value="{{ $branch['f_name'] }}" maxlength="50"  >
                                                    </div>
                                                </div>

                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                          <label
                                                    class="input-label">{{ \App\CPU\translate('last_name') }}</label> 
                                                        <input type="text" id ="last_name" name="last_name" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('last_Name') }}" oninput="this.value = this.value.replace(/[^a-zA-Z ]/g, '')"
                                                            value="{{ $branch['l_name'] }}" maxlength="50"  >
                                                    </div>
                                                </div>

                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                          <label
                                                    class="input-label">{{ \App\CPU\translate('address') }}<span class="text-danger">*</span></label>  
                                                        <input type="text" id ="street_address" name="street_address" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('street_Address') }}"
                                                            value="{{ $branch['street_address'] }}" maxlength="255"
                                                             >
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                          <label
                                                    class="input-label">{{ \App\CPU\translate('street_address_line_2') }}</label> 
                                                        <input type="text" name="street_address_line_2" id ="street_address_line_2"
                                                            class="form-control"
                                                            placeholder="{{ \App\CPU\translate('street_Address_Line_2') }}"
                                                            value="{{ $branch['street_address_line_2'] }}" maxlength="255"
                                                             >
                                                    </div>
                                                </div> 
                                                
                                                <!--<div class="col-6">-->
                                                <!--    <div class="form-group mb-0">-->
                                                <!--        <label class="input-label">-->
                                                <!--            {{ \App\CPU\translate('country') }}-->
                                                <!--            <span class="text-danger">*</span>-->
                                                <!--        </label>-->
                                                <!--        <select name="country" id="country-select" class="form-control"   onchange="toggleStates()">-->
                                                <!--            <option value="" disabled {{ old('country', $branch['country'] ?? '') == '' ? 'selected' : '' }}>-->
                                                <!--                {{ \App\CPU\translate('select_Country') }}-->
                                                <!--            </option>-->
                                                <!--            <option value="India" {{ old('country', $branch['country'] ?? '') == 'India' ? 'selected' : '' }}>India</option>-->
                                                <!--            <option value="UAE" {{ old('country', $branch['country'] ?? '') == 'UAE' ? 'selected' : '' }}>UAE</option>-->
                                                <!--        </select>-->
                                                <!--    </div>-->
                                                <!--</div>-->
                                                 
                                                  <?php
                                                    $selectedCountry = old('country', $branch['country'] ?? '');
                                                    
                                                    $countries = [
                                                                    'India','United Arab Emirates','Australia','Brazil','Mexico','United States of America',
                                                                    'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Antigua and Barbuda', 'Argentina', 'Armenia',
                                                                    'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium',
                                                                    'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana','Brunei', 'Bulgaria',
                                                                    'Burkina Faso', 'Burundi', 'Cabo Verde', 'Cambodia', 'Cameroon', 'Canada', 'Central African Republic', 'Chad',
                                                                    'Chile', 'China', 'Colombia', 'Comoros', 'Congo (Congo-Brazzaville)', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus',
                                                                    'Czechia (Czech Republic)', 'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic', 'Ecuador', 'Egypt',
                                                                    'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Eswatini (fmr. "Swaziland")', 'Ethiopia', 'Fiji',
                                                                    'Finland', 'France', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala',
                                                                    'Guinea', 'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hungary', 'Iceland', 'Indonesia', 'Iran',
                                                                    'Iraq', 'Ireland', 'Israel', 'Italy', 'Ivory Coast', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya',
                                                                    'Kiribati', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Liechtenstein',
                                                                    'Lithuania', 'Luxembourg', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali', 'Malta', 'Marshall Islands',
                                                                    'Mauritania', 'Mauritius','Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco',
                                                                    'Mozambique', 'Myanmar (formerly Burma)', 'Namibia', 'Nauru', 'Nepal', 'Netherlands', 'New Zealand',
                                                                    'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia', 'Norway', 'Oman', 'Pakistan', 'Palau',
                                                                    'Palestine State', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland', 'Portugal',
                                                                    'Qatar', 'Romania', 'Russia', 'Rwanda', 'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Vincent and the Grenadines',
                                                                    'Samoa', 'San Marino', 'Sao Tome and Principe', 'Saudi Arabia', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone',
                                                                    'Singapore', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia', 'South Africa', 'South Korea', 'South Sudan',
                                                                    'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Tajikistan', 'Tanzania', 'Thailand',
                                                                    'Timor-Leste', 'Togo', 'Tonga', 'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Tuvalu', 'Uganda',
                                                                    'Ukraine', 'United Kingdom', 'United States of America', 'Uruguay', 'Uzbekistan',
                                                                    'Vanuatu', 'Vatican City', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe'
                                                                ];
                                                    
                                                    
                                                    // $countries = [
                                                    //     'India', 'United Arab Emirates', 'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola',
                                                    //     'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan',
                                                    //     'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium',
                                                    //     'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei',
                                                    //     'Bulgaria', 'Cambodia', 'Cameroon', 'Canada', 'Chile', 'China', 'Colombia',
                                                    //     'Costa Rica', 'Croatia', 'Cuba', 'Cyprus', 'Czech Republic', 'Denmark',
                                                    //     'Egypt', 'Estonia', 'Ethiopia', 'Finland', 'France', 'Germany', 'Ghana',
                                                    //     'Greece', 'Hungary', 'Iceland', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Israel',
                                                    //     'Italy', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kuwait', 'Laos', 'Latvia',
                                                    //     'Lebanon', 'Lithuania', 'Luxembourg', 'Malaysia', 'Maldives', 'Mexico', 'Monaco',
                                                    //     'Mongolia', 'Morocco', 'Nepal', 'Netherlands', 'New Zealand', 'Nigeria',
                                                    //     'Norway', 'Oman', 'Pakistan', 'Panama', 'Peru', 'Philippines', 'Poland',
                                                    //     'Portugal', 'Qatar', 'Romania', 'Russia', 'Saudi Arabia', 'Serbia', 'Singapore',
                                                    //     'Slovakia', 'Slovenia', 'South Africa', 'South Korea', 'Spain', 'Sri Lanka',
                                                    //     'Sweden', 'Switzerland', 'Syria', 'Thailand', 'Tunisia', 'Turkey', 'Uganda',
                                                    //     'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Vietnam',
                                                    //     'Yemen', 'Zambia', 'Zimbabwe'
                                                    // ];
                                                ?>
                                                <div class="col-6">
                                                <div class="form-group mb-0">
                                                    <label class="input-label">
                                                        {{ \App\CPU\translate('country') }}
                                                    <span class="text-danger">*</span>
                                                    </label>
                                                    <select name="country" id="country-select" class="form-control"   onchange="toggleStates()">
                                                        <option value="" disabled {{ $selectedCountry == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_Country') }}
                                                        </option>
                                                    @foreach($countries as $country)
                                                        <option value="{{ $country }}" {{ $selectedCountry == $country ? 'selected' : '' }}>
                                                                {{ $country }}
                                                        </option>
                                                    @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                                 
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <div id="state-label" style="display: none;">
                                                            <label class="input-label">
                                                                {{ \App\CPU\translate('state') }}
                                                                <span class="text-danger">*</span>
                                                            </label>
                                                        </div>
                                                
                                                        <?php $selectedState = old('state', $branch['state'] ?? '') ?>
                                                
                                                        <!-- Indian States -->
                                                        <select name="state" id="india-states" class="form-control" style="display: none;">
                                                            <option value="" disabled {{ $selectedState == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_State') }}
                                                            </option>
                                                            @foreach([
                                                                'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat',
                                                                'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra',
                                                                'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim',
                                                                'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal', 'Delhi'
                                                            ] as $state)
                                                                <option value="{{ $state }}" {{ $selectedState == $state ? 'selected' : '' }}>{{ $state }}</option>
                                                            @endforeach
                                                        </select>
                                                
                                                        <!-- UAE Emirates -->
                                                        <select name="state" id="uae-states" class="form-control" style="display: none;">
                                                            <option value="" disabled {{ $selectedState == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_Emirate') }}
                                                            </option>
                                                            @foreach([
                                                                'Abu Dhabi', 'Dubai', 'Sharjah', 'Ajman', 'Fujairah', 'Ras Al Khaimah', 'Umm Al Quwain'
                                                            ] as $emirate)
                                                                <option value="{{ $emirate }}" {{ $selectedState == $emirate ? 'selected' : '' }}>{{ $emirate }}</option>
                                                            @endforeach
                                                        </select>
                                                        
                                                        
                                                        <select name="state" id="australia-states" class="form-control" style="display: none;">
                                                            <option value="" disabled {{ $selectedState == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_States') }}
                                                            </option>
                                                            @foreach([
                                                                'New South Wales', 'Victoria', 'Queensland', 'Western Australia', 'South Australia', 'Tasmania', 
                                                            ] as $australiastates)
                                                                <option value="{{ $australiastates }}" {{ $selectedState == $australiastates ? 'selected' : '' }}>{{ $australiastates }}</option>
                                                            @endforeach
                                                        </select>
                                                        
                                                        <select name="state" id="usa-states" class="form-control" style="display: none;">
                                                            <option value="" disabled {{ $selectedState == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_state') }}
                                                            </option>
                                                            @foreach([
                                                                'Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut',
                                                                'Delaware', 'Florida', 'Georgia', 'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa',
                                                                'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland', 'Massachusetts', 'Michigan',
                                                                'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire',
                                                                'New Jersey', 'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio',
                                                                'Oklahoma', 'Oregon', 'Pennsylvania', 'Rhode Island', 'South Carolina', 'South Dakota',
                                                                'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington', 'West Virginia',
                                                                'Wisconsin', 'Wyoming'
                                                            ] as $usastate)
                                                                <option value="{{ $usastate }}" {{ $selectedState == $usastate ? 'selected' : '' }}>
                                                                    {{ $usastate }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        
                                                        <select name="state" id="brazil-states" class="form-control" style="display: none;">
                                                            <option value="" disabled {{ $selectedState == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_state') }}
                                                            </option>
                                                            @foreach([
                                                                'Acre', 'Alagoas', 'Amapá', 'Amazonas', 'Bahia', 'Ceará', 'Distrito Federal',
                                                                'Espírito Santo', 'Goiás', 'Maranhão', 'Mato Grosso', 'Mato Grosso do Sul',
                                                                'Minas Gerais', 'Pará', 'Paraíba', 'Paraná', 'Pernambuco', 'Piauí',
                                                                'Rio de Janeiro', 'Rio Grande do Norte', 'Rio Grande do Sul', 'Rondônia',
                                                                'Roraima', 'Santa Catarina', 'São Paulo', 'Sergipe', 'Tocantins'
                                                            ] as $brazilstate)
                                                                <option value="{{ $brazilstate }}" {{ $selectedState == $brazilstate ? 'selected' : '' }}>
                                                                    {{ $brazilstate }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        
                                                        <select name="state" id="mexico-states" class="form-control" style="display: none;">
                                                            <option value="" disabled {{ $selectedState == '' ? 'selected' : '' }}>
                                                                {{ \App\CPU\translate('select_state') }}
                                                            </option>
                                                            @foreach([
                                                                'Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas',
                                                                'Chihuahua', 'Ciudad de México', 'Coahuila', 'Colima', 'Durango', 'Estado de México',
                                                                'Guanajuato', 'Guerrero', 'Hidalgo', 'Jalisco', 'Michoacán', 'Morelos', 'Nayarit',
                                                                'Nuevo León', 'Oaxaca', 'Puebla', 'Querétaro', 'Quintana Roo', 'San Luis Potosí',
                                                                'Sinaloa', 'Sonora', 'Tabasco', 'Tamaulipas', 'Tlaxcala', 'Veracruz', 'Yucatán', 'Zacatecas'
                                                            ] as $mexicostate)
                                                                <option value="{{ $mexicostate }}" {{ $selectedState == $mexicostate ? 'selected' : '' }}>
                                                                    {{ $mexicostate }}
                                                                </option>
                                                            @endforeach
                                                        </select>



                                                        
                                                    </div>
                                                </div>
                                                
                                                <!--<div class="col-6">-->
                                                <!--    <div class="form-group mb-0">-->
                                                <!--      <label-->
                                                <!--    class="input-label">{{ \App\CPU\translate('country') }}<span class="text-danger">*</span></label> -->
                                                <!--        <input type="text" name="country" class="form-control"-->
                                                <!--            placeholder="{{ \App\CPU\translate('country') }}"-->
                                                <!--            value="{{ $branch['country'] }}" maxlength="255" required>-->
                                                <!--    </div>-->
                                                <!--</div>-->
                                                
                                                <!--<div class="col-6">-->
                                                <!--    <div class="form-group mb-0">-->
                                                <!--      <label-->
                                                <!--    class="input-label">{{ \App\CPU\translate('state') }}<span class="text-danger">*</span></label> -->
                                                <!--        <input type="text" name="state" class="form-control"-->
                                                <!--            placeholder="{{ \App\CPU\translate('state') }}"-->
                                                <!--            value="{{ $branch['state'] }}" maxlength="255" required>-->
                                                <!--    </div>-->
                                                <!--</div>-->
                                                
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                     <label class="input-label">{{ \App\CPU\translate('city') }}<span class="text-danger">*</span></label> 
                                                        <input type="text"id ="city" name="city" class="form-control"  oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')"
                                                            placeholder="{{ \App\CPU\translate('city') }}" 
                                                            value="{{ $branch['city'] }}" maxlength="50"  >
                                                    </div>
                                                </div>
                                                
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label
                                                    class="input-label">{{ \App\CPU\translate('ZIP_code') }}<span class="text-danger">*</span></label> 
                                                        <input type="number" id="zip_code" name="zip_code" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('ZIP_code') }}" oninput="this.value = this.value.replace(/[^0-9]/g, '')"

                                                            value="{{ $branch['zip_code'] }}" maxlength="6"  >
                                                    </div>
                                                </div>
                                                
                                            </div>
                                        </div>
                                        @php($image_sizes_enable = App\CPU\Helpers::get_business_settings('image_sizes_enable'))
                                        <div class="col-lg-3">
                                            <div class="d-flex flex-column justify-content-center h-100">
                                                <div class="text-center mb-3 text--title">
                                                    {{ \App\CPU\translate('Branch Image') }}
                                                    <small class="text-danger">* ( <?php echo $image_sizes_enable == 0 ? (\App\CPU\translate('ratio') . ' 1:1') : ('320 X 320 ' . \App\CPU\translate('pixels')); ?> )</small>
                                                </div>
                                                <label class="upload--squire">
                                                    <input type="file" name="image" id="customFileEg1" onchange="validateFileSizes(this)"
                                                        class="" value="{{ $branch['image'] }}"
                                                        accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*" hidden>
                                                    <img id="viewer"
                                                        src="{{ asset('storage/app/public/branch') }}/{{ $branch['image'] }}"
                                                        onerror="this.src='{{ asset('public/assets/back-end/img/160x160/img1.jpg') }}'"
                                                        alt="branch image" />
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-lg-12 mt-4">
                                            <div class="row g-3">
                                                <div class="col-sm-6 col-md-4">
                                                    <div class="form-group mb-0">
                                                        <label class="input-label"
                                                            for="exampleFormControlInput1">{{ \App\CPU\translate('phone') }}<span class="text-danger">*</span></label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text" id="ind-code" style="display: none;">+91</span>
                                                                    <span class="input-group-text" id="uae-code" style="display: none;">+971</span>
                                                                </div>
                                                                <input type="phone" name="phone" id="phone"
                                                                    value="{{ $branch['phone'] }}" class="form-control" oninput="validatePhoneInput()"
                                                                    placeholder="{{ \App\CPU\translate('EX : +09853834') }}"
                                                                     >
                                                            </div>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6 col-md-4">
                                                    <div class="form-group mb-0">
                                                        <label class="input-label"
                                                            for="exampleFormControlInput1">{{ \App\CPU\translate('email') }}<span class="text-danger">*</span></label>
                                                        <input type="email" name="email" id="email"
                                                            value="{{ $branch['email'] }}" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('EX : example@example.com') }}" maxlength="250"
                                                             >
                                                    </div>
                                                </div>
                                                <div class="col-sm-6 col-md-4">
                                                    
                                                    <div class="js-form-message form-group">
                                                        <label for="signupSrPassword">{{ \App\CPU\translate('password') }}</label>
                                                        <div class="input-group input-group-merge">
                                                            <input type="password"
                                                                   class="form-control"
                                                                   name="password"
                                                                   id="password"
                                                                   placeholder="8+ characters required"
                                                                   aria-label="8+ characters required"
                                                                   value="{{ old('password', $branch['decrypt_password'] ?? '') }}"
                                                                   maxlength="20">
                                                            <div class="input-group-append">
                                                                <a class="input-group-text" href="javascript:void(0);" onclick="togglePassword()">
                                                                    <i id="changePassIcon" class="tio-hidden-outlined"></i>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!--<div class="form-group mb-0">-->
                                                    <!--    <label class="input-label"-->
                                                    <!--        for="exampleFormControlInput1">{{ \App\CPU\translate('password') }}-->
                                                    <!--        <span class="" style="color: red;font-size: small">* (-->
                                                    <!--            {{ \App\CPU\translate('input if you want to reset.') }}-->
                                                    <!--            )</span></label>-->
                                                    <!--    <div class="position-relative">-->
                                                    <!--        <input type="password" name="password" id="password" class="form-control"-->
                                                    <!--             placeholder="{{\App\CPU\translate('Ex : password')}}" maxlength="8">-->
                                                    <!--    </div>-->

                                                    <!--</div>-->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <br>
                            <div class="col-sm-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">
                                            <i class="tio-poi"></i>
                                            {{ \App\CPU\translate('store_location') }}
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="row g-3">
                                                    <div class="col-12">
                                                        <div class="form-group mb-0">
                                                            <label class="form-label text-capitalize"
                                                                for="latitude">{{ \App\CPU\translate('latitude') }}<span
                                                                    class="form-label-secondary" data-toggle="tooltip"
                                                                    data-placement="right"
                                                                    data-original-title="{{ \App\CPU\translate('click_on_the_map_select_your_defaul_location') }}"><img
                                                                        src="{{ asset('/public/assets/back-end/img/info-circle.svg') }}"
                                                                        alt="{{ \App\CPU\translate('click_on_the_map_select_your_defaul_location') }}"></span></label>
                                                            <input type="text" id="latitude" name="latitude"
                                                                class="form-control"  oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1')"
                                                                placeholder="{{ \App\CPU\translate('Ex:') }} 23.8118428" maxlength="50"
                                                                value="{{ $branch['latitude'] }}"  >
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <div class="form-group mb-0">
                                                            <label class="form-label text-capitalize"
                                                                for="longitude">{{ \App\CPU\translate('longitude') }}<span
                                                                    class="form-label-secondary" data-toggle="tooltip"
                                                                    data-placement="right"
                                                                    data-original-title="{{ \App\CPU\translate('click_on_the_map_select_your_defaul_location') }}"><img
                                                                        src="{{ asset('/public/assets/back-end/img/info-circle.svg') }}"
                                                                        alt="{{ \App\CPU\translate('click_on_the_map_select_your_defaul_location') }}"></span></label>
                                                            <input type="text" name="longitude" class="form-control"
                                                                placeholder="{{ \App\CPU\translate('Ex:') }} 90.356331"  maxlength="50"
                                                                id="longitude" value="{{ $branch['longitude'] }}"  
                                                                oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1')"  >
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <div class="form-group mb-0">
                                                            <label class="input-label">
                                                                <i class="tio-info-outined" data-toggle="tooltip"
                                                                    data-placement="top"
                                                                    title="{{ \App\CPU\translate('This value is the radius from your restaurant location, and customer can order food inside  the circle calculated by this radius.') }}"></i>
                                                                {{ \App\CPU\translate('coverage (km)') }}
                                                            </label>
                                                            <input type="number" name="coverage" min="1"
                                                                max="1000" class="form-control" id='coverage'
                                                                placeholder="{{ \App\CPU\translate('Ex : 3') }}" maxlength="3"
                                                                value="{{ $branch['coverage']??'3' }}"  >
                                                        </div>
                                                    </div>
                                                </div>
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
                                </div>
                            </div>
                        </div>
                        <div class="btn--container justify-content-end mt-3">
                            <!--<button type="reset" class="btn btn--reset">{{ \App\CPU\translate('reset') }}</button>-->
                            <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('update') }}</button>
                        </div>


                </form>
            </div>
        </div>
    </div>
@endsection


@push('script_2')
    <script
        src="https://maps.googleapis.com/maps/api/js?key={{ \App\Model\BusinessSetting::where('type', 'map_api_key')->first()->value }}&libraries=places&v=3.45.8">
    </script>

    <script>
        function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function(e) {
                    $('#viewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#customFileEg1").change(function() {
            readURL(this);
        });


        $(document).ready(function() {
            function initAutocomplete() {
                var myLatLng = {

                    lat: {{$branch['latitude']}},
                    lng: {{$branch['longitude']}}
                };
                const map = new google.maps.Map(document.getElementById("location_map_canvas"), {
                    center: {
                        lat: {{$branch['latitude']}},
                        lng: {{$branch['longitude']}}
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


        $('.__right-eye').on('click', function() {
            if ($(this).hasClass('active')) {
                $(this).removeClass('active')
                $(this).find('i').removeClass('tio-invisible')
                $(this).find('i').addClass('tio-hidden-outlined')
                $(this).siblings('input').attr('type', 'password')
            } else {
                $(this).addClass('active')
                $(this).siblings('input').attr('type', 'text')


                $(this).find('i').addClass('tio-invisible')
                $(this).find('i').removeClass('tio-hidden-outlined')
            }
        })
    </script>
    
      <script>
         function toggleStates() {
            const country = document.getElementById("country-select").value;
            const indiaStates = document.getElementById("india-states");
            const uaeStates = document.getElementById("uae-states");
             
            const australiaStates = document.getElementById('australia-states');
            const usaStates = document.getElementById('usa-states');
            const brazilStates = document.getElementById('brazil-states');
            const mexicoStates = document.getElementById('mexico-states'); 
            
            const indCode = document.getElementById("ind-code");
            const uaeCode = document.getElementById("uae-code");
            
            // Hide and disable both initially
            indiaStates.style.display = "none";
            uaeStates.style.display = "none";
            australiaStates.style.display = "none";
            usaStates.style.display = "none";
            brazilStates.style.display = "none";
            mexicoStates.style.display = "none";

            indiaStates.disabled = true;
            uaeStates.disabled = true;
            australiaStates.disabled = true;
            usaStates.disabled = true;
            brazilStates.disabled = true;
            mexicoStates.disabled = true;

            indCode.style.display = "none";
            uaeCode.style.display = "none";

            const stateLabel = document.getElementById("state-label");

            if (
                country === "India" ||
                country === "United States of America" ||
                country === "Mexico" ||
                country === "Brazil" ||
                country === "Australia"
            ) {
                stateLabel.style.display = "block";
            } else {
                stateLabel.style.display = "none";
            }
            
            
            if (country === "India") {
                indiaStates.style.display = "block";
                indiaStates.disabled = false;
                indCode.style.display = "inline-block";
                 
            } 
            else if (country === "United States of America") {
                usaStates.style.display = "block";
                usaStates.disabled = false;
            } else if (country === "Mexico") {
                mexicoStates.style.display = "block";
                mexicoStates.disabled = false;
            } else if (country === "Brazil") {
                brazilStates.style.display = "block";
                brazilStates.disabled = false;
            } else if (country === "Australia") {
                australiaStates.style.display = "block";
                australiaStates.disabled = false;
            }
    
            validatePhoneInput(); // also call phone validation on country change
        }  
        function validatePhoneInput() {
            const country = document.getElementById('country-select').value;
            const phoneInput = document.getElementById('phone');
    
            if (!phoneInput) return;
    
            // Remove non-digit characters
            phoneInput.value = phoneInput.value.replace(/\D/g, '');
    
            if (country === 'India') {
                phoneInput.maxLength = 10;
                phoneInput.value = phoneInput.value.slice(0, 10);
            } 
            else {
                phoneInput.maxLength = 9;
            }
        }
    
        window.onload = () => {
            toggleStates(); // run initial logic
        };
    </script>
    
   
    
    
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function ValidationForm() {
            debugger;
            let name = document.getElementById('name')?.value.trim();
            let symbol = document.getElementById('currency_symbol')?.value.trim();
            let firstName = document.getElementById('first_name')?.value.trim();
            let streetAddress = document.getElementById('street_address')?.value.trim();
            let countrySelect = document.getElementById('country-select')?.value.trim();
            let indiaStates = document.getElementById('india-states')?.value.trim();
            let uaeStates = document.getElementById('uae-states')?.value.trim();
            let city = document.getElementById('city')?.value.trim();
            let zipCode = document.getElementById('zip_code')?.value.trim();
            let image = document.getElementById('customFileEg1')?.value.trim();
            let phone = document.getElementById('phone')?.value.trim();
            let email = document.getElementById('email')?.value.trim();
            let password = document.getElementById('password')?.value.trim(); 
            let latitude = document.getElementById('latitude')?.value.trim();
            let longitude = document.getElementById('longitude')?.value.trim();
            let coverage = document.getElementById('coverage')?.value.trim(); 
            let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            let australiaStates = document.getElementById('australia-states')?.value.trim();
            let usaStates = document.getElementById('usa-states')?.value.trim();
            let brazilStates = document.getElementById('brazil-states')?.value.trim();
            let mexicoStates = document.getElementById('mexico-states')?.value.trim(); 
    
            if (!name) {
                Swal.fire({
                    icon: 'error',
                    title: 'Branch',
                    text: 'Please Enter the Branch name.'
                });
                return false;
            }
             if (!symbol) {
                Swal.fire({
                    icon: 'error',
                    title: 'Currency Symbol',
                    text: 'Please Enter the Currency Symbol.'
                });
                return false;
            }
             if (!firstName) {
                Swal.fire({
                    icon: 'error',
                    title: 'First Name',
                    text: 'Please Enter the First name.'
                });
                return false;
            }
             if (!streetAddress) {
                Swal.fire({
                    icon: 'error',
                    title: 'Street Address',
                    text: 'Please Enter the Street address.'
                });
                return false;
            }
             if (!countrySelect) {
                Swal.fire({
                    icon: 'error',
                    title: 'Country',
                    text: 'Please select the Country.'
                });
                return false;
            }
            if(countrySelect=='India'){
                 if (!indiaStates) {
                    Swal.fire({
                        icon: 'error',
                        title: 'State',
                        text: 'Please select the State.'
                    });
                    return false;
                }
            }  
             
            if(countrySelect=='Australia'){
                 if (!australiaStates) {
                    Swal.fire({
                        icon: 'error',
                        title: 'State',
                        text: 'Please select the State.'
                    });
                    return false;
                }
            }
             if(countrySelect=='Brazil'){
                 if (!brazilStates) {
                    Swal.fire({
                        icon: 'error',
                        title: 'State',
                        text: 'Please select the State.'
                    });
                    return false;
                }
            }
             if(countrySelect=='United States of America'){
                 if (!usaStates) {
                    Swal.fire({
                        icon: 'error',
                        title: 'State',
                        text: 'Please select the State.'
                    });
                    return false;
                }
            }
             if(countrySelect=='Mexico'){
                 if (!mexicoStates) {
                    Swal.fire({
                        icon: 'error',
                        title: 'State',
                        text: 'Please select the State.'
                    });
                    return false;
                }
            }
             if (!city) {
                Swal.fire({
                    icon: 'error',
                    title: 'City Name',
                    text: 'Please enter the City Name.'
                });
                return false;
            }
             if (!zipCode) {
                Swal.fire({
                    icon: 'error',
                    title: 'Zip Code',
                    text: 'Please enter the Zip Code.'
                });
                return false;
            }
            //  if (!image) {
            //     Swal.fire({
            //         icon: 'error',
            //         title: 'Branch image',
            //         text: 'Please upload the Branch image.'
            //     });
            //     return false;
            // } 
            if (!phone) {
                Swal.fire({
                    icon: 'error',
                    title: 'Phone',
                    text: 'Please Enter the Phone.'
                });
                return false;
            }  if (!email) {
                Swal.fire({
                    icon: 'error',
                    title: 'Email',
                    text: 'Please Enter the Email.'
                });
                return false;
            } if (!emailPattern.test(email)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Email',
                    text: 'Please enter a valid email address.'
                });
                return false; // prevent form submission
            }
            if (!password) {
                Swal.fire({
                    icon: 'error',
                    title: 'Password',
                    text: 'Please Enter the Password.'
                });
                return false;
            } 
            if (!latitude) {
                Swal.fire({
                    icon: 'error',
                    title: 'Name',
                    text: 'Please enter the Latitude.'
                });
                return false;
            }
             if (!longitude) {
                Swal.fire({
                    icon: 'error',
                    title: 'Name',
                    text: 'Please enter the Longitude.'
                });
                return false;
            }
             if (!coverage) {
                Swal.fire({
                    icon: 'error',
                    title: 'Name',
                    text: 'Please enter the Coverage Area.'
                });
                return false;
            }
            return true;
        }
    </script>
     
     <script>
        function togglePassword() {
            const passwordInput = document.getElementById("password");
            const icon = document.getElementById("changePassIcon");
    
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                icon.classList.remove("tio-hidden-outlined");
                icon.classList.add("tio-visible-outlined");
            } else {
                passwordInput.type = "password";
                icon.classList.remove("tio-visible-outlined");
                icon.classList.add("tio-hidden-outlined");
            }
        }
    </script>
    
@endpush
