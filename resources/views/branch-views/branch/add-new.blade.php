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
                {{ \App\CPU\translate('Add') }} {{ \App\CPU\translate('New') }} {{ \App\CPU\translate('Branch') }}
            </h2>
            <a class="btn btn--primary" href="{{route('branch.branch.list')}}">
                        <i class="tio-chevron-left"></i>
                        {{\App\CPU\translate('back')}}
                    </a>
        </div>
        <!-- End Page Title -->
        <div class="row g-3">
            <div class="col-sm-12">
                <form action="{{ route('branch.branch.store') }}" method="post" onsubmit="return ValidationForm()" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-2">
                        <div class="col-sm-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="tio-user"></i>
                                        {{ \App\CPU\translate('branch information') }}
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-lg-8">
                                            <div class="row g-3">
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label
                                                            class="input-label">{{ \App\CPU\translate('branch_name') }}<span class="text-danger">*</span></label>
                                                        <input type="text" id="name" name="name" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('Ex: xyz Branch') }}" oninput="this.value = this.value.replace(/[^a-zA-Z0-9 ]/g, '')"
                                                            value="{{ old('name') }}" maxlength="100" >
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label
                                                            class="input-label">{{ \App\CPU\translate('currency_symbol') }}<span class="text-danger">*</span></label>
                                                        <input type="text" id="currency_symbol" name="currency_symbol" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('Ex: ₹') }}" oninput="this.value = this.value.replace(/[^^\u0020-\u007E\u20A0-\u20CF]/g, '').slice(0,1)"
                                                            value="{{ old('currency_symbol') }}" maxlength="1">
                                                    </div>
                                                </div>
                                                @if($non_indian_flag == 1)
                                                <div class="col-12">
                                                    <div class="form-group mb-0">
                                                        <label
                                                            class="input-label">{{ \App\CPU\translate('select_emirate') }} <span class="text-danger">*</span></label>
                                                        <select id="mySelect" name="areas[]" multiple class="form-control select2" data-theme="bootstrap4">
                                                            @foreach($filteredAreas as $area)
                                                                <option value="{{ $area['name'] }}">{{ $area['name'] }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <!-- Multi-select -->
                                                

                                                </div>
                                                @endif
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                      <label
                                                            class="input-label">{{ \App\CPU\translate('first_name') }}<span class="text-danger">*</span></label>  
                                                        <input type="text" id="first_name" name="first_name" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('first_Name') }}" oninput="this.value = this.value.replace(/[^a-zA-Z ]/g, '')"
                                                            value="{{ old('first_name') }}" maxlength="50" >
                                                    </div>
                                                </div>

                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                      <label
                                                            class="input-label">{{ \App\CPU\translate('last_name') }}</label> 
                                                        <input type="text" id="last_name" name="last_name" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('last_Name') }}" oninput="this.value = this.value.replace(/[^a-zA-Z ]/g, '')"

                                                            value="{{ old('last_name') }}" maxlength="50">
                                                    </div>
                                                </div>

                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                     <label
                                                            class="input-label">{{ \App\CPU\translate('address') }}<span class="text-danger">*</span></label> 
                                                        <input type="text" name="street_address" id="street_address" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('street_Address') }}"
                                                            value="{{ old('street_address') }}" maxlength="50" >
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label
                                                            class="input-label">{{ \App\CPU\translate('street_address_line_2') }}</label>  
                                                        <input type="text"  id="street_address_line_2" name="street_address_line_2"
                                                            class="form-control"
                                                            placeholder="{{ \App\CPU\translate('street_Address_Line_2') }}"
                                                            value="{{ old('street_address_line_2') }}" maxlength="50"
                                                            >
                                                    </div>
                                                </div>
                                                
                                               <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label class="input-label">
                                                            {{ \App\CPU\translate('country') }}
                                                            <span class="text-danger">*</span>
                                                        </label>
                                                        <select name="country" id="country-select" class="form-control" onchange="toggleStates()">
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_Country') }}</option>
                                                            @php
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
                                                            @endphp
                                                        
                                                            @foreach ($countries as $country)
                                                                <option value="{{ $country }}" {{ old('country') == $country ? 'selected' : '' }}>{{ $country }}</option>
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
                                                
                                                        <!-- Indian States -->
                                                        <select name="state" id="india-states" class="form-control"  style="display: none;">
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_State') }}</option>
                                                            <option value="Andhra Pradesh">Andhra Pradesh</option>
                                                            <option value="Arunachal Pradesh">Arunachal Pradesh</option>
                                                            <option value="Assam">Assam</option>
                                                            <option value="Bihar">Bihar</option>
                                                            <option value="Chhattisgarh">Chhattisgarh</option>
                                                            <option value="Goa">Goa</option>
                                                            <option value="Gujarat">Gujarat</option>
                                                            <option value="Haryana">Haryana</option>
                                                            <option value="Himachal Pradesh">Himachal Pradesh</option>
                                                            <option value="Jharkhand">Jharkhand</option>
                                                            <option value="Karnataka">Karnataka</option>
                                                            <option value="Kerala">Kerala</option>
                                                            <option value="Madhya Pradesh">Madhya Pradesh</option>
                                                            <option value="Maharashtra">Maharashtra</option>
                                                            <option value="Manipur">Manipur</option>
                                                            <option value="Meghalaya">Meghalaya</option>
                                                            <option value="Mizoram">Mizoram</option>
                                                            <option value="Nagaland">Nagaland</option>
                                                            <option value="Odisha">Odisha</option>
                                                            <option value="Punjab">Punjab</option>
                                                            <option value="Rajasthan">Rajasthan</option>
                                                            <option value="Sikkim">Sikkim</option>
                                                            <option value="Tamil Nadu">Tamil Nadu</option>
                                                            <option value="Telangana">Telangana</option>
                                                            <option value="Tripura">Tripura</option>
                                                            <option value="Uttar Pradesh">Uttar Pradesh</option>
                                                            <option value="Uttarakhand">Uttarakhand</option>
                                                            <option value="West Bengal">West Bengal</option>
                                                            <option value="Delhi">Delhi</option>
                                                        </select>
                                                
                                                        <!-- UAE Emirates -->
                                                        <select name="state" id="uae-states" class="form-control" style="display: none;"  >
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_Emirate') }}</option>
                                                            <option value="Abu Dhabi">Abu Dhabi</option>
                                                            <option value="Dubai">Dubai</option>
                                                            <option value="Sharjah">Sharjah</option>
                                                            <option value="Ajman">Ajman</option>
                                                            <option value="Fujairah">Fujairah</option>
                                                            <option value="Ras Al Khaimah">Ras Al Khaimah</option>
                                                            <option value="Umm Al Quwain">Umm Al Quwain</option>
                                                        </select>
                                                        
                                                         <select name="state" id="australia-states" class="form-control" style="display: none;"  >
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_Emirate') }}</option>
                                                            <option value="New South Wales">New South Wales</option>
                                                            <option value="Victoria">Victoria</option>
                                                            <option value="Queensland">Queensland</option>
                                                            <option value="Western Australia">Western Australia</option>
                                                            <option value="South Australia">South Australia</option>
                                                            <option value="Tasmania">Tasmania</option> 
                                                        </select>
                                                        
                                                        <select name="state" id="usa-states" class="form-control" style="display: none;">
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_state') }}</option>
                                                            <option value="Alabama">Alabama</option>
                                                            <option value="Alaska">Alaska</option>
                                                            <option value="Arizona">Arizona</option>
                                                            <option value="Arkansas">Arkansas</option>
                                                            <option value="California">California</option>
                                                            <option value="Colorado">Colorado</option>
                                                            <option value="Connecticut">Connecticut</option>
                                                            <option value="Delaware">Delaware</option>
                                                            <option value="Florida">Florida</option>
                                                            <option value="Georgia">Georgia</option>
                                                            <option value="Hawaii">Hawaii</option>
                                                            <option value="Idaho">Idaho</option>
                                                            <option value="Illinois">Illinois</option>
                                                            <option value="Indiana">Indiana</option>
                                                            <option value="Iowa">Iowa</option>
                                                            <option value="Kansas">Kansas</option>
                                                            <option value="Kentucky">Kentucky</option>
                                                            <option value="Louisiana">Louisiana</option>
                                                            <option value="Maine">Maine</option>
                                                            <option value="Maryland">Maryland</option>
                                                            <option value="Massachusetts">Massachusetts</option>
                                                            <option value="Michigan">Michigan</option>
                                                            <option value="Minnesota">Minnesota</option>
                                                            <option value="Mississippi">Mississippi</option>
                                                            <option value="Missouri">Missouri</option>
                                                            <option value="Montana">Montana</option>
                                                            <option value="Nebraska">Nebraska</option>
                                                            <option value="Nevada">Nevada</option>
                                                            <option value="New Hampshire">New Hampshire</option>
                                                            <option value="New Jersey">New Jersey</option>
                                                            <option value="New Mexico">New Mexico</option>
                                                            <option value="New York">New York</option>
                                                            <option value="North Carolina">North Carolina</option>
                                                            <option value="North Dakota">North Dakota</option>
                                                            <option value="Ohio">Ohio</option>
                                                            <option value="Oklahoma">Oklahoma</option>
                                                            <option value="Oregon">Oregon</option>
                                                            <option value="Pennsylvania">Pennsylvania</option>
                                                            <option value="Rhode Island">Rhode Island</option>
                                                            <option value="South Carolina">South Carolina</option>
                                                            <option value="South Dakota">South Dakota</option>
                                                            <option value="Tennessee">Tennessee</option>
                                                            <option value="Texas">Texas</option>
                                                            <option value="Utah">Utah</option>
                                                            <option value="Vermont">Vermont</option>
                                                            <option value="Virginia">Virginia</option>
                                                            <option value="Washington">Washington</option>
                                                            <option value="West Virginia">West Virginia</option>
                                                            <option value="Wisconsin">Wisconsin</option>
                                                            <option value="Wyoming">Wyoming</option>
                                                        </select>
                                                         
                                                        <select name="state" id="brazil-states" class="form-control" style="display: none;">
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_state') }}</option>
                                                            <option value="Acre">Acre</option>
                                                            <option value="Alagoas">Alagoas</option>
                                                            <option value="Amapá">Amapá</option>
                                                            <option value="Amazonas">Amazonas</option>
                                                            <option value="Bahia">Bahia</option>
                                                            <option value="Ceará">Ceará</option>
                                                            <option value="Distrito Federal">Distrito Federal</option> <!-- Federal District -->
                                                            <option value="Espírito Santo">Espírito Santo</option>
                                                            <option value="Goiás">Goiás</option>
                                                            <option value="Maranhão">Maranhão</option>
                                                            <option value="Mato Grosso">Mato Grosso</option>
                                                            <option value="Mato Grosso do Sul">Mato Grosso do Sul</option>
                                                            <option value="Minas Gerais">Minas Gerais</option>
                                                            <option value="Pará">Pará</option>
                                                            <option value="Paraíba">Paraíba</option>
                                                            <option value="Paraná">Paraná</option>
                                                            <option value="Pernambuco">Pernambuco</option>
                                                            <option value="Piauí">Piauí</option>
                                                            <option value="Rio de Janeiro">Rio de Janeiro</option>
                                                            <option value="Rio Grande do Norte">Rio Grande do Norte</option>
                                                            <option value="Rio Grande do Sul">Rio Grande do Sul</option>
                                                            <option value="Rondônia">Rondônia</option>
                                                            <option value="Roraima">Roraima</option>
                                                            <option value="Santa Catarina">Santa Catarina</option>
                                                            <option value="São Paulo">São Paulo</option>
                                                            <option value="Sergipe">Sergipe</option>
                                                            <option value="Tocantins">Tocantins</option>
                                                        </select>
                                                         
                                                        <select name="state" id="mexico-states" class="form-control" style="display: none;">
                                                            <option value="" disabled selected>{{ \App\CPU\translate('select_state') }}</option>
                                                            <option value="Aguascalientes">Aguascalientes</option>
                                                            <option value="Baja California">Baja California</option>
                                                            <option value="Baja California Sur">Baja California Sur</option>
                                                            <option value="Campeche">Campeche</option>
                                                            <option value="Chiapas">Chiapas</option>
                                                            <option value="Chihuahua">Chihuahua</option>
                                                            <option value="Ciudad de México">Ciudad de México</option> <!-- Federal Entity -->
                                                            <option value="Coahuila">Coahuila</option>
                                                            <option value="Colima">Colima</option>
                                                            <option value="Durango">Durango</option>
                                                            <option value="Estado de México">Estado de México</option>
                                                            <option value="Guanajuato">Guanajuato</option>
                                                            <option value="Guerrero">Guerrero</option>
                                                            <option value="Hidalgo">Hidalgo</option>
                                                            <option value="Jalisco">Jalisco</option>
                                                            <option value="Michoacán">Michoacán</option>
                                                            <option value="Morelos">Morelos</option>
                                                            <option value="Nayarit">Nayarit</option>
                                                            <option value="Nuevo León">Nuevo León</option>
                                                            <option value="Oaxaca">Oaxaca</option>
                                                            <option value="Puebla">Puebla</option>
                                                            <option value="Querétaro">Querétaro</option>
                                                            <option value="Quintana Roo">Quintana Roo</option>
                                                            <option value="San Luis Potosí">San Luis Potosí</option>
                                                            <option value="Sinaloa">Sinaloa</option>
                                                            <option value="Sonora">Sonora</option>
                                                            <option value="Tabasco">Tabasco</option>
                                                            <option value="Tamaulipas">Tamaulipas</option>
                                                            <option value="Tlaxcala">Tlaxcala</option>
                                                            <option value="Veracruz">Veracruz</option>
                                                            <option value="Yucatán">Yucatán</option>
                                                            <option value="Zacatecas">Zacatecas</option>
                                                        </select>

                                                        
                                                    </div>
                                                    
                                                    
                                                </div>

                                                
                                                <!-- <div class="col-6">-->
                                                <!--    <div class="form-group mb-0">-->
                                                <!--        <label-->
                                                <!--            class="input-label">{{ \App\CPU\translate('country') }}<span class="text-danger">*</span></label>  -->
                                                <!--        <input type="text" name="country" class="form-control"-->
                                                <!--            placeholder="{{ \App\CPU\translate('country') }}"-->
                                                <!--            value="{{ old('country') }}" maxlength="255" required>-->
                                                <!--    </div>-->
                                                <!--</div>-->
                                                
                                                <!--<div class="col-6">-->
                                                <!--    <div class="form-group mb-0">-->
                                                <!--   <label-->
                                                <!--            class="input-label">{{ \App\CPU\translate('state') }}<span class="text-danger">*</span></label>  -->
                                                <!--        <input type="text" name="state" class="form-control"-->
                                                <!--            placeholder="{{ \App\CPU\translate('state') }}"-->
                                                <!--            value="{{ old('state') }}" maxlength="255" required>-->
                                                <!--    </div>-->
                                                <!--</div>-->
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                        <label class="input-label">{{ \App\CPU\translate('city') }}<span class="text-danger">*</span></label>  
                                                        <input type="text" id="city" name="city" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('city') }}"  oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')"
                                                            value="{{ old('city') }}" maxlength="50"  >
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-group mb-0">
                                                         <label
                                                            class="input-label">{{ \App\CPU\translate('ZIP_code') }}<span class="text-danger">*</span></label>  
                                                        <input type="text" id="zip_code" name="zip_code" class="form-control"
                                                            placeholder="{{ \App\CPU\translate('ZIP_code') }}" oninput="this.value = this.value.replace(/[^0-9]/g, '')"

                                                            value="{{ old('zip_code') }}" maxlength="6"  >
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
                                                        class=""
                                                        accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*"
                                                          hidden>
                                                    <img id="viewer"
                                                        src="{{ asset('public\assets\back-end\img\400x400\img2.jpg') }}"
                                                        alt="banner image" />
                                                </label>
                                            </div>
                                        </div>

                                    </div>
                                    <div class="col-lg-12 mt-4">
                                        <div class="row g-3">
                                            <div class="col-sm-6 col-md-4">
                                                <div class="form-group mb-0">
                                                    <label class="input-label">{{ \App\CPU\translate('phone') }}<span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text" id="ind-code" style="display: none;">+91</span>
                                                            <span class="input-group-text" id="uae-code" style="display: none;">+971</span>
                                                        </div>
                                                        <input type="tel" id="phone" name="phone" class="form-control"
                                                            value="{{ old('phone') }}" maxlength="10" oninput="validatePhoneInput()"
                                                            placeholder="{{ \App\CPU\translate('EX : 9853834') }}">
                                                    </div>
                                                </div>
                                            </div>

                                            
                                            <div class="col-sm-6 col-md-4">
                                                <div class="form-group mb-0">
                                                    <label class="input-label">{{ \App\CPU\translate('email') }}<span class="text-danger">*</span></label>
                                                    <input type="email" id="email" name="email" class="form-control"
                                                        value="{{ old('email') }}" maxlength="250"
                                                        placeholder="{{ \App\CPU\translate('EX : example@example.com') }}"
                                                         >
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-md-4">
                                                
                                                <div class="js-form-message form-group">
                                                    <label for="si-password">{{ \App\CPU\translate('password') }}</label>
                                                    <div class="input-group input-group-merge">
                                                        <input type="password"
                                                               class="form-control"
                                                               name="password"
                                                               id="password"
                                                               placeholder="8+ characters required"
                                                               aria-label="8+ characters required"
                                                                
                                                               maxlength="20">
                                                        <div class="input-group-append">
                                                            <a class="input-group-text" href="javascript:void(0);" onclick="togglePassword()">
                                                                <i id="changePassIcon" class="tio-hidden-outlined"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>

                                                
                                                <!--<div class="form-group mb-0">-->
                                                <!--    <label-->
                                                <!--        class="input-label">{{ \App\CPU\translate('password') }}<span class="text-danger">*</span></label>-->
                                                <!--    <div class="position-relative">-->
                                                <!--        <input type="password" id="password" name="password" class="form-control"-->
                                                <!--            minlength="8"-->
                                                <!--            placeholder="{{ \App\CPU\translate('Ex: 5+ Character') }}" maxlength="8"-->
                                                <!--            maxlength="255" value="{{ old('password') }}"  >-->

                                                <!--    </div>-->
                                                <!--</div>-->
                                            </div>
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
                                    {{ \App\CPU\translate('branch location') }}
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
                                                    <input type="text" id="latitude" name="latitude" maxlength="50"
                                                        class="form-control" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1')"
                                                        placeholder="{{ \App\CPU\translate('Ex:') }} 23.8118428"
                                                        value="{{ old('latitude') }}"  >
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
                                                    <input type="text" name="longitude" class="form-control" maxlength="50"
                                                        placeholder="{{ \App\CPU\translate('Ex:') }} 90.356331"  
                                                        id="longitude" value="{{ old('longitude') }}" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1')" >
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
                                                    <input type="number" id="coverage" name="coverage" min="1" max="1000" 
                                                        class="form-control"
                                                        placeholder="{{ \App\CPU\translate('Ex : 3') }}" maxlength="3"
                                                        value="{{ old('coverage') }}"  >
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6" id="location_map_div">
                                        <input id="pac-input" class="controls rounded" data-toggle="tooltip"
                                            data-placement="right"
                                            data-original-title="{{ \App\CPU\translate('search_your_location_here') }}"
                                            type="text" placeholder="{{ \App\CPU\translate('search_here') }}" />
                                        <div id="location_map_canvas" class="overflow-hidden rounded"
                                            style="height: 100%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
            </div>
            <div class="btn--container justify-content-end mt-3" style="float:right;">
                <button type="reset" class="btn btn--reset">{{ \App\CPU\translate('reset') }}</button>
                <button type="submit" class="btn btn--primary">{{ \App\CPU\translate('submit') }}</button>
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
            // ✅ Initialize Google Maps
            function initAutocomplete() {
                const mapCanvas = document.getElementById("location_map_canvas");
                if (!mapCanvas) return;
        
                const geocoder = new google.maps.Geocoder();
        
                // ✅ Try user location
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(position) {
                        const myLatLng = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        };
        
                        loadMap(myLatLng, geocoder);
                    }, function() {
                        // Fallback if denied
                        loadMap({ lat: 20.5937, lng: 78.9629 }, geocoder); // India center
                    });
                } else {
                    loadMap({ lat: 20.5937, lng: 78.9629 }, geocoder);
                }
            }
        
            // ✅ Load map and set up events
            function loadMap(myLatLng, geocoder) {
                const map = new google.maps.Map(document.getElementById("location_map_canvas"), {
                    center: myLatLng,
                    zoom: 13,
                    mapTypeId: "roadmap",
                });
        
                const marker = new google.maps.Marker({
                    position: myLatLng,
                    map: map,
                    draggable: true,
                });
        
                // Fill lat/lng
                document.getElementById('latitude').value = myLatLng.lat;
                document.getElementById('longitude').value = myLatLng.lng;
        
                // Reverse geocode
                geocodeLatLng(geocoder, myLatLng);
        
                // On map click
                google.maps.event.addListener(map, 'click', function(mapsMouseEvent) {
                    const coordinates = mapsMouseEvent.latLng.toJSON();
                    marker.setPosition(coordinates);
                    map.panTo(coordinates);
        
                    document.getElementById('latitude').value = coordinates.lat;
                    document.getElementById('longitude').value = coordinates.lng;
        
                    geocodeLatLng(geocoder, coordinates);
                });
        
                // Search box
                const input = document.getElementById("pac-input");
                const searchBox = new google.maps.places.SearchBox(input);
                map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);
        
                map.addListener("bounds_changed", () => {
                    searchBox.setBounds(map.getBounds());
                });
        
                let markers = [];
        
                searchBox.addListener("places_changed", () => {
                    const places = searchBox.getPlaces();
                    if (places.length === 0) return;
        
                    markers.forEach(marker => marker.setMap(null));
                    markers = [];
        
                    const bounds = new google.maps.LatLngBounds();
        
                    places.forEach((place) => {
                        if (!place.geometry || !place.geometry.location) return;
        
                        const mrkr = new google.maps.Marker({
                            map,
                            title: place.name,
                            position: place.geometry.location,
                        });
        
                        google.maps.event.addListener(mrkr, "click", function() {
                            document.getElementById('latitude').value = this.position.lat();
                            document.getElementById('longitude').value = this.position.lng();
                            geocodeLatLng(geocoder, this.position.toJSON());
                        });
        
                        markers.push(mrkr);
        
                        if (place.geometry.viewport) {
                            bounds.union(place.geometry.viewport);
                        } else {
                            bounds.extend(place.geometry.location);
                        }
        
                        // Update lat/lng fields immediately
                        document.getElementById('latitude').value = place.geometry.location.lat();
                        document.getElementById('longitude').value = place.geometry.location.lng();
        
                        geocodeLatLng(geocoder, place.geometry.location.toJSON());
                    });
        
                    map.fitBounds(bounds);
                });
            }
        
            // ✅ Convert coordinates to readable address
            function geocodeLatLng(geocoder, coordinates) {
                const latlng = new google.maps.LatLng(coordinates.lat, coordinates.lng);
                geocoder.geocode({ 'latLng': latlng }, function(results, status) {
                    if (status === google.maps.GeocoderStatus.OK && results[0]) {
                        document.getElementById('address').value = results[0].formatted_address;
                    }
                });
            }
            initAutocomplete();
            
            $('#mySelect').select2({
                theme: 'bootstrap4',
                placeholder: 'Select areas',
                allowClear: true
            });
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
            
            let australiaStates = document.getElementById('australia-states')?.value.trim();
            let usaStates = document.getElementById('usa-states')?.value.trim();
            let brazilStates = document.getElementById('brazil-states')?.value.trim();
            let mexicoStates = document.getElementById('mexico-states')?.value.trim(); 
            
            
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
             if (!image) {
                Swal.fire({
                    icon: 'error',
                    title: 'Branch image',
                    text: 'Please upload the Branch image.'
                });
                return false;
            }  if (!phone) {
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
                    title: 'Latitude',
                    text: 'Please enter the Latitude.'
                });
                return false;
            }
             if (!longitude) {
                Swal.fire({
                    icon: 'error',
                    title: 'Longitude',
                    text: 'Please enter the Longitude.'
                });
                return false;
            }
             if (!coverage) {
                Swal.fire({
                    icon: 'error',
                    title: 'Coverage Area',
                    text: 'Please enter the Coverage Area.'
                });
                return false;
            }
            return true;
        }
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
