@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Corporate Add'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img width=20 src="{{asset('/public/assets/back-end/img/corporate_creation.png')}}" alt="">
            {{\App\CPU\translate('corporate_creation')}}
        </h2>
    </div>
    <!-- End Page Title -->
    
    <!-- Inlile Menu -->
    @include('branch-views.coupon.coupon-settings-inline-menu')
    <!-- End Inlile Menu -->
    
    <!-- Content Row -->
    <div class="row">
        <div class="col-sm-12 col-lg-12 mb-3 mb-lg-2">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('branch.coupon.store-corporate') }}" onsubmit="return add();" method="POST">
                        @csrf
                        <div class="row">
                            <!-- Corporate Name -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('corporate_name') }} <span style="color: red;">*</span></label>
                                <input type="text" id="corporate_name" name="corporate_name" class="form-control"  
                                   minlength="3" maxlength="600"
                                   oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s&-]/g, '')"
                                   title="Only alphabets, numbers, spaces, & and - allowed"
                                    
                                   >
                            </div>
                    
                            <!-- Email -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('email') }} <span style="color: red;">*</span></label>
                                <input type="email" id="email" name="email" class="form-control"  
                                   minlength="6" maxlength="100"
                                    >
                            </div>
                            
                            @php($cc=\App\Model\BusinessSetting::where('type','country_code')->first())
                            @php($cc=$cc?$cc->value:0)
                            <!-- Country Dropdown -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('country') }} <span style="color: red;">*</span></label>
                                <!--<select id="country" name="country" onchange=getCities(this.value) class="form-control  js-select2-custom">-->
                                <select id="country" name="country" onchange="getCities(this.value); checkMobileLength(this.value)" class="form-control js-select2-custom">
                                    <option value="AF" {{ $cc?($cc=='AF'?'selected':''):'' }} >Afghanistan</option>
                                    <option value="AX" {{ $cc?($cc=='AX'?'selected':''):'' }} >Åland Islands</option>
                                    <option value="AL" {{ $cc?($cc=='AL'?'selected':''):'' }} >Albania</option>
                                    <option value="DZ" {{ $cc?($cc=='DZ'?'selected':''):'' }}>Algeria</option>
                                    <option value="AS" {{ $cc?($cc=='AS'?'selected':''):'' }}>American Samoa</option>
                                    <option value="AD" {{ $cc?($cc=='AD'?'selected':''):'' }}>Andorra</option>
                                    <option value="AO" {{ $cc?($cc=='AO'?'selected':''):'' }}>Angola</option>
                                    <option value="AI" {{ $cc?($cc=='AI'?'selected':''):'' }}>Anguilla</option>
                                    <option value="AQ" {{ $cc?($cc=='AQ'?'selected':''):'' }}>Antarctica</option>
                                    <option value="AG" {{ $cc?($cc=='AG'?'selected':''):'' }}>Antigua and Barbuda</option>
                                    <option value="AR" {{ $cc?($cc=='AR'?'selected':''):'' }}>Argentina</option>
                                    <option value="AM" {{ $cc?($cc=='AM'?'selected':''):'' }}>Armenia</option>
                                    <option value="AW" {{ $cc?($cc=='AW'?'selected':''):'' }}>Aruba</option>
                                    <option value="AU" {{ $cc?($cc=='AU'?'selected':''):'' }}>Australia</option>
                                    <option value="AT" {{ $cc?($cc=='AT'?'selected':''):'' }}>Austria</option>
                                    <option value="AZ" {{ $cc?($cc=='AZ'?'selected':''):'' }}>Azerbaijan</option>
                                    <option value="BS" {{ $cc?($cc=='BS'?'selected':''):'' }}>Bahamas</option>
                                    <option value="BH" {{ $cc?($cc=='BH'?'selected':''):'' }}>Bahrain</option>
                                    <option value="BD" {{ $cc?($cc=='BD'?'selected':''):'' }}>Bangladesh</option>
                                    <option value="BB" {{ $cc?($cc=='BB'?'selected':''):'' }}>Barbados</option>
                                    <option value="BY" {{ $cc?($cc=='BY'?'selected':''):'' }}>Belarus</option>
                                    <option value="BE" {{ $cc?($cc=='BE'?'selected':''):'' }}>Belgium</option>
                                    <option value="BZ" {{ $cc?($cc=='BZ'?'selected':''):'' }}>Belize</option>
                                    <option value="BJ" {{ $cc?($cc=='BJ'?'selected':''):'' }}>Benin</option>
                                    <option value="BM" {{ $cc?($cc=='BM'?'selected':''):'' }}>Bermuda</option>
                                    <option value="BT" {{ $cc?($cc=='BT'?'selected':''):'' }}>Bhutan</option>
                                    <option value="BO" {{ $cc?($cc=='BO'?'selected':''):'' }}>Bolivia, Plurinational State
                                        of
                                    </option>
                                    <option value="BQ" {{ $cc?($cc=='BQ'?'selected':''):'' }}>Bonaire, Sint Eustatius and
                                        Saba
                                    </option>
                                    <option value="BA" {{ $cc?($cc=='BA'?'selected':''):'' }}>Bosnia and Herzegovina
                                    </option>
                                    <option value="BW" {{ $cc?($cc=='BW'?'selected':''):'' }}>Botswana</option>
                                    <option value="BV" {{ $cc?($cc=='BV'?'selected':''):'' }}>Bouvet Island</option>
                                    <option value="BR" {{ $cc?($cc=='BR'?'selected':''):'' }}>Brazil</option>
                                    <option value="IO" {{ $cc?($cc=='IO'?'selected':''):'' }}>British Indian Ocean
                                        Territory
                                    </option>
                                    <option value="BN" {{ $cc?($cc=='BN'?'selected':''):'' }}>Brunei Darussalam</option>
                                    <option value="BG" {{ $cc?($cc=='BG'?'selected':''):'' }}>Bulgaria</option>
                                    <option value="BF" {{ $cc?($cc=='BF'?'selected':''):'' }}>Burkina Faso</option>
                                    <option value="BI" {{ $cc?($cc=='BI'?'selected':''):'' }}>Burundi</option>
                                    <option value="KH" {{ $cc?($cc=='KH'?'selected':''):'' }}>Cambodia</option>
                                    <option value="CM" {{ $cc?($cc=='CM'?'selected':''):'' }}>Cameroon</option>
                                    <option value="CA" {{ $cc?($cc=='CA'?'selected':''):'' }}>Canada</option>
                                    <option value="CV" {{ $cc?($cc=='CV'?'selected':''):'' }}>Cape Verde</option>
                                    <option value="KY" {{ $cc?($cc=='KY'?'selected':''):'' }}>Cayman Islands</option>
                                    <option value="CF" {{ $cc?($cc=='CF'?'selected':''):'' }}>Central African Republic
                                    </option>
                                    <option value="TD" {{ $cc?($cc=='TD'?'selected':''):'' }}>Chad</option>
                                    <option value="CL" {{ $cc?($cc=='CL'?'selected':''):'' }}>Chile</option>
                                    <option value="CN" {{ $cc?($cc=='CN'?'selected':''):'' }}>China</option>
                                    <option value="CX" {{ $cc?($cc=='CX'?'selected':''):'' }}>Christmas Island</option>
                                    <option value="CC" {{ $cc?($cc=='CC'?'selected':''):'' }}>Cocos (Keeling) Islands
                                    </option>
                                    <option value="CO" {{ $cc?($cc=='CO'?'selected':''):'' }}>Colombia</option>
                                    <option value="KM" {{ $cc?($cc=='KM'?'selected':''):'' }}>Comoros</option>
                                    <option value="CG" {{ $cc?($cc=='CG'?'selected':''):'' }}>Congo</option>
                                    <option value="CD" {{ $cc?($cc=='CD'?'selected':''):'' }}>Congo, the Democratic Republic
                                        of the
                                    </option>
                                    <option value="CK" {{ $cc?($cc=='CK'?'selected':''):'' }}>Cook Islands</option>
                                    <option value="CR" {{ $cc?($cc=='CR'?'selected':''):'' }}>Costa Rica</option>
                                    <option value="CI" {{ $cc?($cc=='CI'?'selected':''):'' }}>Côte d'Ivoire</option>
                                    <option value="HR" {{ $cc?($cc=='HR'?'selected':''):'' }}>Croatia</option>
                                    <option value="CU" {{ $cc?($cc=='CU'?'selected':''):'' }}>Cuba</option>
                                    <option value="CW" {{ $cc?($cc=='CW'?'selected':''):'' }}>Curaçao</option>
                                    <option value="CY" {{ $cc?($cc=='CY'?'selected':''):'' }}>Cyprus</option>
                                    <option value="CZ" {{ $cc?($cc=='CZ'?'selected':''):'' }}>Czech Republic</option>
                                    <option value="DK" {{ $cc?($cc=='DK'?'selected':''):'' }}>Denmark</option>
                                    <option value="DJ" {{ $cc?($cc=='DJ'?'selected':''):'' }}>Djibouti</option>
                                    <option value="DM" {{ $cc?($cc=='DM'?'selected':''):'' }}>Dominica</option>
                                    <option value="DO" {{ $cc?($cc=='DO'?'selected':''):'' }}>Dominican Republic</option>
                                    <option value="EC" {{ $cc?($cc=='EC'?'selected':''):'' }}>Ecuador</option>
                                    <option value="EG" {{ $cc?($cc=='EG'?'selected':''):'' }}>Egypt</option>
                                    <option value="SV" {{ $cc?($cc=='SV'?'selected':''):'' }}>El Salvador</option>
                                    <option value="GQ" {{ $cc?($cc=='GQ'?'selected':''):'' }}>Equatorial Guinea</option>
                                    <option value="ER" {{ $cc?($cc=='ER'?'selected':''):'' }}>Eritrea</option>
                                    <option value="EE" {{ $cc?($cc=='EE'?'selected':''):'' }}>Estonia</option>
                                    <option value="ET" {{ $cc?($cc=='ET'?'selected':''):'' }}>Ethiopia</option>
                                    <option value="FK" {{ $cc?($cc=='FK'?'selected':''):'' }}>Falkland Islands (Malvinas)
                                    </option>
                                    <option value="FO" {{ $cc?($cc=='FO'?'selected':''):'' }}>Faroe Islands</option>
                                    <option value="FJ" {{ $cc?($cc=='FJ'?'selected':''):'' }}>Fiji</option>
                                    <option value="FI" {{ $cc?($cc=='FI'?'selected':''):'' }}>Finland</option>
                                    <option value="FR" {{ $cc?($cc=='FR'?'selected':''):'' }}>France</option>
                                    <option value="GF" {{ $cc?($cc=='GF'?'selected':''):'' }}>French Guiana</option>
                                    <option value="PF" {{ $cc?($cc=='PF'?'selected':''):'' }}>French Polynesia</option>
                                    <option value="TF" {{ $cc?($cc=='TF'?'selected':''):'' }}>French Southern Territories
                                    </option>
                                    <option value="GA" {{ $cc?($cc=='GA'?'selected':''):'' }}>Gabon</option>
                                    <option value="GM" {{ $cc?($cc=='GM'?'selected':''):'' }}>Gambia</option>
                                    <option value="GE" {{ $cc?($cc=='GE'?'selected':''):'' }}>Georgia</option>
                                    <option value="DE" {{ $cc?($cc=='DE'?'selected':''):'' }}>Germany</option>
                                    <option value="GH" {{ $cc?($cc=='GH'?'selected':''):'' }}>Ghana</option>
                                    <option value="GI" {{ $cc?($cc=='GI'?'selected':''):'' }}>Gibraltar</option>
                                    <option value="GR" {{ $cc?($cc=='GR'?'selected':''):'' }}>Greece</option>
                                    <option value="GL" {{ $cc?($cc=='GL'?'selected':''):'' }}>Greenland</option>
                                    <option value="GD" {{ $cc?($cc=='GD'?'selected':''):'' }}>Grenada</option>
                                    <option value="GP" {{ $cc?($cc=='GP'?'selected':''):'' }}>Guadeloupe</option>
                                    <option value="GU" {{ $cc?($cc=='GU'?'selected':''):'' }}>Guam</option>
                                    <option value="GT" {{ $cc?($cc=='GT'?'selected':''):'' }}>Guatemala</option>
                                    <option value="GG" {{ $cc?($cc=='GG'?'selected':''):'' }}>Guernsey</option>
                                    <option value="GN" {{ $cc?($cc=='GN'?'selected':''):'' }}>Guinea</option>
                                    <option value="GW" {{ $cc?($cc=='GW'?'selected':''):'' }}>Guinea-Bissau</option>
                                    <option value="GY" {{ $cc?($cc=='GY'?'selected':''):'' }}>Guyana</option>
                                    <option value="HT" {{ $cc?($cc=='HT'?'selected':''):'' }}>Haiti</option>
                                    <option value="HM" {{ $cc?($cc=='HM'?'selected':''):'' }}>Heard Island and McDonald
                                        Islands
                                    </option>
                                    <option value="VA" {{ $cc?($cc=='VA'?'selected':''):'' }}>Holy See (Vatican City
                                        State)
                                    </option>
                                    <option value="HN" {{ $cc?($cc=='HN'?'selected':''):'' }}>Honduras</option>
                                    <option value="HK" {{ $cc?($cc=='HK'?'selected':''):'' }}>Hong Kong</option>
                                    <option value="HU" {{ $cc?($cc=='HU'?'selected':''):'' }}>Hungary</option>
                                    <option value="IS" {{ $cc?($cc=='IS'?'selected':''):'' }}>Iceland</option>
                                    <option value="IN" {{ $cc?($cc=='IN'?'selected':''):'' }}>India</option>
                                    <option value="ID" {{ $cc?($cc=='ID'?'selected':''):'' }}>Indonesia</option>
                                    <option value="IR" {{ $cc?($cc=='IR'?'selected':''):'' }}>Iran, Islamic Republic of
                                    </option>
                                    <option value="IQ" {{ $cc?($cc=='IQ'?'selected':''):'' }}>Iraq</option>
                                    <option value="IE" {{ $cc?($cc=='IE'?'selected':''):'' }}>Ireland</option>
                                    <option value="IM" {{ $cc?($cc=='IM'?'selected':''):'' }}>Isle of Man</option>
                                    <option value="IL" {{ $cc?($cc=='IL'?'selected':''):'' }}>Israel</option>
                                    <option value="IT" {{ $cc?($cc=='IT'?'selected':''):'' }}>Italy</option>
                                    <option value="JM" {{ $cc?($cc=='JM'?'selected':''):'' }}>Jamaica</option>
                                    <option value="JP" {{ $cc?($cc=='JP'?'selected':''):'' }}>Japan</option>
                                    <option value="JE" {{ $cc?($cc=='JE'?'selected':''):'' }}>Jersey</option>
                                    <option value="JO" {{ $cc?($cc=='JO'?'selected':''):'' }}>Jordan</option>
                                    <option value="KZ" {{ $cc?($cc=='KZ'?'selected':''):'' }}>Kazakhstan</option>
                                    <option value="KE" {{ $cc?($cc=='KE'?'selected':''):'' }}>Kenya</option>
                                    <option value="KI" {{ $cc?($cc=='KI'?'selected':''):'' }}>Kiribati</option>
                                    <option value="KP" {{ $cc?($cc=='KP'?'selected':''):'' }}>Korea, Democratic People's
                                        Republic of
                                    </option>
                                    <option value="KR" {{ $cc?($cc=='KR'?'selected':''):'' }}>Korea, Republic of</option>
                                    <option value="KW" {{ $cc?($cc=='KW'?'selected':''):'' }}>Kuwait</option>
                                    <option value="KG" {{ $cc?($cc=='KG'?'selected':''):'' }}>Kyrgyzstan</option>
                                    <option value="LA" {{ $cc?($cc=='LA'?'selected':''):'' }}>Lao People's Democratic
                                        Republic
                                    </option>
                                    <option value="LV" {{ $cc?($cc=='LV'?'selected':''):'' }}>Latvia</option>
                                    <option value="LB" {{ $cc?($cc=='LB'?'selected':''):'' }}>Lebanon</option>
                                    <option value="LS" {{ $cc?($cc=='LS'?'selected':''):'' }}>Lesotho</option>
                                    <option value="LR" {{ $cc?($cc=='LR'?'selected':''):'' }}>Liberia</option>
                                    <option value="LY" {{ $cc?($cc=='LY'?'selected':''):'' }}>Libya</option>
                                    <option value="LI" {{ $cc?($cc=='LI'?'selected':''):'' }}>Liechtenstein</option>
                                    <option value="LT" {{ $cc?($cc=='LT'?'selected':''):'' }}>Lithuania</option>
                                    <option value="LU" {{ $cc?($cc=='LU'?'selected':''):'' }}>Luxembourg</option>
                                    <option value="MO" {{ $cc?($cc=='MO'?'selected':''):'' }}>Macao</option>
                                    <option value="MK" {{ $cc?($cc=='MK'?'selected':''):'' }}>Macedonia, the former Yugoslav
                                        Republic of
                                    </option>
                                    <option value="MG" {{ $cc?($cc=='MG'?'selected':''):'' }}>Madagascar</option>
                                    <option value="MW" {{ $cc?($cc=='MW'?'selected':''):'' }}>Malawi</option>
                                    <option value="MY" {{ $cc?($cc=='MY'?'selected':''):'' }}>Malaysia</option>
                                    <option value="MV" {{ $cc?($cc=='MV'?'selected':''):'' }}>Maldives</option>
                                    <option value="ML" {{ $cc?($cc=='ML'?'selected':''):'' }}>Mali</option>
                                    <option value="MT" {{ $cc?($cc=='MT'?'selected':''):'' }}>Malta</option>
                                    <option value="MH" {{ $cc?($cc=='MH'?'selected':''):'' }}>Marshall Islands</option>
                                    <option value="MQ" {{ $cc?($cc=='MQ'?'selected':''):'' }}>Martinique</option>
                                    <option value="MR" {{ $cc?($cc=='MR'?'selected':''):'' }}>Mauritania</option>
                                    <option value="MU" {{ $cc?($cc=='MU'?'selected':''):'' }}>Mauritius</option>
                                    <option value="YT" {{ $cc?($cc=='YT'?'selected':''):'' }}>Mayotte</option>
                                    <option value="MX" {{ $cc?($cc=='MX'?'selected':''):'' }}>Mexico</option>
                                    <option value="FM" {{ $cc?($cc=='FM'?'selected':''):'' }}>Micronesia, Federated States
                                        of
                                    </option>
                                    <option value="MD" {{ $cc?($cc=='MD'?'selected':''):'' }}>Moldova, Republic of</option>
                                    <option value="MC" {{ $cc?($cc=='MC'?'selected':''):'' }}>Monaco</option>
                                    <option value="MN" {{ $cc?($cc=='MN'?'selected':''):'' }}>Mongolia</option>
                                    <option value="ME" {{ $cc?($cc=='ME'?'selected':''):'' }}>Montenegro</option>
                                    <option value="MS" {{ $cc?($cc=='MS'?'selected':''):'' }}>Montserrat</option>
                                    <option value="MA" {{ $cc?($cc=='MA'?'selected':''):'' }}>Morocco</option>
                                    <option value="MZ" {{ $cc?($cc=='MZ'?'selected':''):'' }}>Mozambique</option>
                                    <option value="MM" {{ $cc?($cc=='MM'?'selected':''):'' }}>Myanmar</option>
                                    <option value="NA" {{ $cc?($cc=='NA'?'selected':''):'' }}>Namibia</option>
                                    <option value="NR" {{ $cc?($cc=='NR'?'selected':''):'' }}>Nauru</option>
                                    <option value="NP" {{ $cc?($cc=='NP'?'selected':''):'' }}>Nepal</option>
                                    <option value="NL" {{ $cc?($cc=='NL'?'selected':''):'' }}>Netherlands</option>
                                    <option value="NC" {{ $cc?($cc=='NC'?'selected':''):'' }}>New Caledonia</option>
                                    <option value="NZ" {{ $cc?($cc=='NZ'?'selected':''):'' }}>New Zealand</option>
                                    <option value="NI" {{ $cc?($cc=='NI'?'selected':''):'' }}>Nicaragua</option>
                                    <option value="NE" {{ $cc?($cc=='NE'?'selected':''):'' }}>Niger</option>
                                    <option value="NG" {{ $cc?($cc=='NG'?'selected':''):'' }}>Nigeria</option>
                                    <option value="NU" {{ $cc?($cc=='NU'?'selected':''):'' }}>Niue</option>
                                    <option value="NF" {{ $cc?($cc=='NF'?'selected':''):'' }}>Norfolk Island</option>
                                    <option value="MP" {{ $cc?($cc=='MP'?'selected':''):'' }}>Northern Mariana Islands
                                    </option>
                                    <option value="NO" {{ $cc?($cc=='NO'?'selected':''):'' }}>Norway</option>
                                    <option value="OM" {{ $cc?($cc=='OM'?'selected':''):'' }}>Oman</option>
                                    <option value="PK" {{ $cc?($cc=='PK'?'selected':''):'' }}>Pakistan</option>
                                    <option value="PW" {{ $cc?($cc=='PW'?'selected':''):'' }}>Palau</option>
                                    <option value="PS" {{ $cc?($cc=='PS'?'selected':''):'' }}>Palestinian Territory,
                                        Occupied
                                    </option>
                                    <option value="PA" {{ $cc?($cc=='PA'?'selected':''):'' }}>Panama</option>
                                    <option value="PG" {{ $cc?($cc=='PG'?'selected':''):'' }}>Papua New Guinea</option>
                                    <option value="PY" {{ $cc?($cc=='PY'?'selected':''):'' }}>Paraguay</option>
                                    <option value="PE" {{ $cc?($cc=='PE'?'selected':''):'' }}>Peru</option>
                                    <option value="PH" {{ $cc?($cc=='PH'?'selected':''):'' }}>Philippines</option>
                                    <option value="PN" {{ $cc?($cc=='PN'?'selected':''):'' }}>Pitcairn</option>
                                    <option value="PL" {{ $cc?($cc=='PL'?'selected':''):'' }}>Poland</option>
                                    <option value="PT" {{ $cc?($cc=='PT'?'selected':''):'' }}>Portugal</option>
                                    <option value="PR" {{ $cc?($cc=='PR'?'selected':''):'' }}>Puerto Rico</option>
                                    <option value="QA" {{ $cc?($cc=='QA'?'selected':''):'' }}>Qatar</option>
                                    <option value="RE" {{ $cc?($cc=='RE'?'selected':''):'' }}>Réunion</option>
                                    <option value="RO" {{ $cc?($cc=='RO'?'selected':''):'' }}>Romania</option>
                                    <option value="RU" {{ $cc?($cc=='RU'?'selected':''):'' }}>Russian Federation</option>
                                    <option value="RW" {{ $cc?($cc=='RW'?'selected':''):'' }}>Rwanda</option>
                                    <option value="BL" {{ $cc?($cc=='BL'?'selected':''):'' }}>Saint Barthélemy</option>
                                    <option value="SH" {{ $cc?($cc=='SH'?'selected':''):'' }}>Saint Helena, Ascension and
                                        Tristan da Cunha
                                    </option>
                                    <option value="KN" {{ $cc?($cc=='KN'?'selected':''):'' }}>Saint Kitts and Nevis</option>
                                    <option value="LC" {{ $cc?($cc=='LC'?'selected':''):'' }}>Saint Lucia</option>
                                    <option value="MF" {{ $cc?($cc=='MF'?'selected':''):'' }}>Saint Martin (French part)
                                    </option>
                                    <option value="PM" {{ $cc?($cc=='PM'?'selected':''):'' }}>Saint Pierre and Miquelon
                                    </option>
                                    <option value="VC" {{ $cc?($cc=='VC'?'selected':''):'' }}>Saint Vincent and the
                                        Grenadines
                                    </option>
                                    <option value="WS" {{ $cc?($cc=='WS'?'selected':''):'' }}>Samoa</option>
                                    <option value="SM" {{ $cc?($cc=='SM'?'selected':''):'' }}>San Marino</option>
                                    <option value="ST" {{ $cc?($cc=='ST'?'selected':''):'' }}>Sao Tome and Principe</option>
                                    <option value="SA" {{ $cc?($cc=='SA'?'selected':''):'' }}>Saudi Arabia</option>
                                    <option value="SN" {{ $cc?($cc=='SN'?'selected':''):'' }}>Senegal</option>
                                    <option value="RS" {{ $cc?($cc=='RS'?'selected':''):'' }}>Serbia</option>
                                    <option value="SC" {{ $cc?($cc=='SC'?'selected':''):'' }}>Seychelles</option>
                                    <option value="SL" {{ $cc?($cc=='SL'?'selected':''):'' }}>Sierra Leone</option>
                                    <option value="SG" {{ $cc?($cc=='SG'?'selected':''):'' }}>Singapore</option>
                                    <option value="SX" {{ $cc?($cc=='SX'?'selected':''):'' }}>Sint Maarten (Dutch part)
                                    </option>
                                    <option value="SK" {{ $cc?($cc=='SK'?'selected':''):'' }}>Slovakia</option>
                                    <option value="SI" {{ $cc?($cc=='SI'?'selected':''):'' }}>Slovenia</option>
                                    <option value="SB" {{ $cc?($cc=='SB'?'selected':''):'' }}>Solomon Islands</option>
                                    <option value="SO" {{ $cc?($cc=='SO'?'selected':''):'' }}>Somalia</option>
                                    <option value="ZA" {{ $cc?($cc=='ZA'?'selected':''):'' }}>South Africa</option>
                                    <option value="GS" {{ $cc?($cc=='GS'?'selected':''):'' }}>South Georgia and the South
                                        Sandwich Islands
                                    </option>
                                    <option value="SS" {{ $cc?($cc=='SS'?'selected':''):'' }}>South Sudan</option>
                                    <option value="ES" {{ $cc?($cc=='ES'?'selected':''):'' }}>Spain</option>
                                    <option value="LK" {{ $cc?($cc=='LK'?'selected':''):'' }}>Sri Lanka</option>
                                    <option value="SD" {{ $cc?($cc=='SD'?'selected':''):'' }}>Sudan</option>
                                    <option value="SR" {{ $cc?($cc=='SR'?'selected':''):'' }}>Suriname</option>
                                    <option value="SJ" {{ $cc?($cc=='SJ'?'selected':''):'' }}>Svalbard and Jan Mayen
                                    </option>
                                    <option value="SZ" {{ $cc?($cc=='SZ'?'selected':''):'' }}>Swaziland</option>
                                    <option value="SE" {{ $cc?($cc=='SE'?'selected':''):'' }}>Sweden</option>
                                    <option value="CH" {{ $cc?($cc=='CH'?'selected':''):'' }}>Switzerland</option>
                                    <option value="SY" {{ $cc?($cc=='SY'?'selected':''):'' }}>Syrian Arab Republic</option>
                                    <option value="TW" {{ $cc?($cc=='TW'?'selected':''):'' }}>Taiwan, Province of China
                                    </option>
                                    <option value="TJ" {{ $cc?($cc=='TJ'?'selected':''):'' }}>Tajikistan</option>
                                    <option value="TZ" {{ $cc?($cc=='TZ'?'selected':''):'' }}>Tanzania, United Republic of
                                    </option>
                                    <option value="TH" {{ $cc?($cc=='TH'?'selected':''):'' }}>Thailand</option>
                                    <option value="TL" {{ $cc?($cc=='TL'?'selected':''):'' }}>Timor-Leste</option>
                                    <option value="TG" {{ $cc?($cc=='TG'?'selected':''):'' }}>Togo</option>
                                    <option value="TK" {{ $cc?($cc=='TK'?'selected':''):'' }}>Tokelau</option>
                                    <option value="TO" {{ $cc?($cc=='TO'?'selected':''):'' }}>Tonga</option>
                                    <option value="TT" {{ $cc?($cc=='TT'?'selected':''):'' }}>Trinidad and Tobago</option>
                                    <option value="TN" {{ $cc?($cc=='TN'?'selected':''):'' }}>Tunisia</option>
                                    <option value="TR" {{ $cc?($cc=='TR'?'selected':''):'' }}>Turkey</option>
                                    <option value="TM" {{ $cc?($cc=='TM'?'selected':''):'' }}>Turkmenistan</option>
                                    <option value="TC" {{ $cc?($cc=='TC'?'selected':''):'' }}>Turks and Caicos Islands
                                    </option>
                                    <option value="TV" {{ $cc?($cc=='TV'?'selected':''):'' }}>Tuvalu</option>
                                    <option value="UG" {{ $cc?($cc=='UG'?'selected':''):'' }}>Uganda</option>
                                    <option value="UA" {{ $cc?($cc=='UA'?'selected':''):'' }}>Ukraine</option>
                                    <option value="AE" {{ $cc?($cc=='AE'?'selected':''):'' }}>United Arab Emirates</option>
                                    <option value="GB" {{ $cc?($cc=='GB'?'selected':''):'' }}>United Kingdom</option>
                                    <option value="US" {{ $cc?($cc=='US'?'selected':''):'' }}>United States</option>
                                    <option value="UM" {{ $cc?($cc=='UM'?'selected':''):'' }}>United States Minor Outlying
                                        Islands
                                    </option>
                                    <option value="UY" {{ $cc?($cc=='UY'?'selected':''):'' }}>Uruguay</option>
                                    <option value="UZ" {{ $cc?($cc=='UZ'?'selected':''):'' }}>Uzbekistan</option>
                                    <option value="VU" {{ $cc?($cc=='VU'?'selected':''):'' }}>Vanuatu</option>
                                    <option value="VE" {{ $cc?($cc=='VE'?'selected':''):'' }}>Venezuela, Bolivarian Republic
                                        of
                                    </option>
                                    <option value="VN" {{ $cc?($cc=='VN'?'selected':''):'' }}>Viet Nam</option>
                                    <option value="VG" {{ $cc?($cc=='VG'?'selected':''):'' }}>Virgin Islands, British
                                    </option>
                                    <option value="VI" {{ $cc?($cc=='VI'?'selected':''):'' }}>Virgin Islands, U.S.</option>
                                    <option value="WF" {{ $cc?($cc=='WF'?'selected':''):'' }}>Wallis and Futuna</option>
                                    <option value="EH" {{ $cc?($cc=='EH'?'selected':''):'' }}>Western Sahara</option>
                                    <option value="YE" {{ $cc?($cc=='YE'?'selected':''):'' }}>Yemen</option>
                                    <option value="ZM" {{ $cc?($cc=='ZM'?'selected':''):'' }}>Zambia</option>
                                    <option value="ZW" {{ $cc?($cc=='ZW'?'selected':''):'' }}>Zimbabwe</option>
                                </select>
                            </div>
                    
                            <!-- City Dropdown -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('city') }} <span style="color: red;">*</span></label>
                                <select name="city" id="company_city" onchange="getAreas(this.value)" required  class="form-control"  >
                                      <!--<option value="" disabled selected>Please select a city</option>-->
                                </select>
                            </div>
                    
                            <!-- Area Dropdown -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('area') }} <span style="color: red;">*</span></label>
                                <select name="area" id="area"  class="form-control"  >
                                    
                                </select>
                            </div>
                    
                            <!-- Address -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('address') }} <span style="color: red;">*</span></label>
                                <input type="text" name="address" id="address" class="form-control"   minlength="10" maxlength="250" >
                            </div>
                    
                            <!-- Contact Person -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('contact_person') }} <span style="color: red;">*</span></label>
                                <input type="text" id="contact_person" name="contact_person" class="form-control"  
                                   oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')"
                                   minlength="3" maxlength="50"
                                   title="Only alphabets and spaces allowed"
                                    >
                            </div>
                    
                            <!-- Mobile Number -->
                            
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('mobile_number') }} <span style="color: red;">*</span></label>
                                <input type="text" name="mobile_number" id="mobile_number" class="form-control"   
                                   oninput="handleMobileInput()" 
                                   maxlength="10"
                                   title="Enter 10 digits for India or 9 digits for UAE"
                                   >
                            </div>
                            
                            <!--<div class="col-md-6 col-lg-4 form-group">-->
                            <!--    <label>{{ \App\CPU\translate('mobile_number') }} <span style="color: red;">*</span></label>-->
                            <!--    <input type="text" name="mobile_number" id="mobile_number" class="form-control"   -->
                            <!--       oninput="handleMobileInput()" -->
                            <!--       maxlength="10"-->
                            <!--       title="Enter 10 digits for India or 9 digits for UAE"-->
                            <!--        >-->
                            <!--</div>-->
                    
                            <!-- Estimated No of Employees -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('estimated_no_of_employees') }}</label>
                                <input type="number" id="estimated_employees" name="estimated_employees" class="form-control"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '');
                                if(this.value > 99999) this.value = 99999;
                                if(this.value < 1) this.value = '';"
                                   min="1" max="99999"
                                   >
                            </div>
                    
                            <!-- Discount Type -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('discount_type') }} <span style="color: red;">*</span></label>
                                <select name="discount_type" id="discount_type" class="form-control"   onchange="handleDiscountType(this.value)">
                                    <option value="">-- Select --</option>
                                    <option value="percentage">Percentage</option>
                                    <option value="amount">Amount</option>
                                </select>
                                <!--@error('discount_type') <div class="text-danger">{{ $message }}</div> @enderror-->
                            </div>
                    
                            <!-- Discount Amount -->
                            <div class="col-md-6 col-lg-4 form-group">
                                <label>{{ \App\CPU\translate('discount_amount') }} <span style="color: red;">*</span></label>
                                <input type="text" name="discount_amount" class="form-control"  
                                       id="discount_amount" step="0.01"
                                       min="0" max="100" oninput="validateDiscountInput(this)">
                                <!--@error('discount_amount') <div class="text-danger">{{ $message }}</div> @enderror-->
                            </div>
                    
                            <!-- Other Details -->
                            <div class="col-12 form-group">
                                <label>{{ \App\CPU\translate('other_details') }} </label>
                                <textarea name="other_details" id="other_details" class="form-control"
                                  maxlength="500"
                                 oninput="this.value = this.value.replace(/[<>{}]/g, '')"
                                  title="No special characters like < > { } allowed">{{ old('other_details') }}</textarea>

                            </div>
                    
                            <!-- URL (readonly) -->
                            <div class="col-md-6 col-lg-6 form-group">
                                <label>{{ \App\CPU\translate('coupon_uRL') }} <span style="color: red;">*</span></label>
                                <input type="text" name="coupon_url" id="coupon_url" class="form-control" readonly
                                   minlength="10" maxlength="255"
                                   pattern="https?://.+"
                                    
                                   >

                            </div>
                    
                            <!-- Generate URL Button -->
                            <div class="col-md-6 col-lg-6 form-group d-flex align-items-end">
                                <button type="button" class="btn btn-primary" onclick="generateCouponURL()">Generate URL</button>
                            </div>
                        </div>
                    
                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-success mt-3">{{ \App\CPU\translate('submit') }}</button>
                    </form>
                </div>
            </div>
            <div class="card mt-20">
                <div class="px-3 py-4">
                    <div class="row align-items-center">
                        <div class="col-lg-4">
                            <!-- Search -->
                            <form action="{{ url()->current() }}" method="GET">
                                <div class="input-group input-group-custom input-group-merge">
                                    <div class="input-group-prepend">
                                        <div class="input-group-text">
                                            <i class="tio-search"></i>
                                        </div>
                                    </div>
                                    <input id="datatableSearch_" type="search" name="search" class="form-control"
                                           placeholder="{{\App\CPU\translate('Search Title')}}" aria-label="Search Title"
                                          >
                                    <button type="submit" class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-8 mt-3 mt-lg-0 d-flex flex-wrap gap-3 justify-content-lg-end">
                            
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="datatable" 
                           style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};" 
                           class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th>{{ \App\CPU\translate('SL') }}</th>
                                <th>{{ \App\CPU\translate('Corporate Name') }}</th>
                                <th>{{ \App\CPU\translate('Email Id') }}</th>
                                <th>{{ \App\CPU\translate('Address') }}</th>
                                <th>{{ \App\CPU\translate('Contact Person') }}</th>
                                <th>{{ \App\CPU\translate('Mobile Number') }}</th>
                                <th>{{ \App\CPU\translate('Discount Type') }}</th>
                                <th>{{ \App\CPU\translate('Discount') }}</th>
                                <th>{{ \App\CPU\translate('Status') }}</th>
                                <th>{{ \App\CPU\translate('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($corporate_coupons as $k => $p)
                                <tr>
                                    <td>{{ $corporate_coupons->firstItem() + $k }}</td>
                                    <td class="text-center">{{ $p->corporate_name }}</td>
                                    <td class="text-center">{{ $p->email }}</td>
                                    <td class="text-center">{{ $p->address }}</td>
                                    <td class="text-center">{{ $p->contact_person }}</td>
                                    <td class="text-center">{{ $p->mobile_number }}</td>
                                    <td class="text-center text-capitalize">{{ $p->discount_type }}</td>
                                    <td class="text-center">
                                        @if($p->discount_type == 'percentage')
                                            {{ $p->discount_amount }}%
                                        @else
                                            {{ number_format($p->discount_amount, 2) }}
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox" class="status switcher_input"
                                                    id="{{$p['id']}}" {{$p->status == 1?'checked':''}}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                   
                                    <td>
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="javascript:void(0);" class="btn btn-outline-info btn-sm square-btn"
                                               title="View"
                                               data-toggle="modal"
                                               data-target="#couponDetailModal"
                                               onclick="showCouponDetails(this)"
                                               data-corporate_name="{{ $p->corporate_name }}"
                                               data-email="{{ $p->email }}"
                                               data-country="{{ $p->country }}"
                                               data-city="{{ $p->city }}"
                                               data-area="{{ $p->area }}"
                                               data-address="{{ $p->address }}"
                                               data-contact_person="{{ $p->contact_person }}"
                                               data-mobile_number="{{ $p->mobile_number }}"
                                               data-estimated_employees="{{ $p->estimated_employees }}"
                                               data-discount_type="{{ ucfirst($p->discount_type) }}"
                                               data-discount_amount="{{ $p->discount_amount }}"
                                               data-status="{{ ucfirst($p->status) }}"
                                               data-coupon_url="{{ $p->coupon_url }}"
                                               data-other_details="{{ $p->other_details }}">
                                               <i class="tio-invisible"></i>
                                            </a>

                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Corporate Coupon Detail Modal -->
<div class="modal fade" id="couponDetailModal" tabindex="-1" aria-labelledby="couponDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ \App\CPU\translate('Corporate Details') }}</h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="{{ \App\CPU\translate('Close') }}"></button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr><th>{{ \App\CPU\translate('Corporate Name') }}</th><td id="view_corporate_name"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Email') }}</th><td id="view_email"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Country') }}</th><td id="view_country"></td></tr>
                        <tr><th>{{ \App\CPU\translate('City') }}</th><td id="view_city"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Area') }}</th><td id="view_area"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Address') }}</th><td id="view_address"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Contact Person') }}</th><td id="view_contact_person"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Mobile Number') }}</th><td id="view_mobile_number"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Estimated Employees') }}</th><td id="view_estimated_employees"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Discount Type') }}</th><td id="view_discount_type"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Discount Amount') }}</th><td id="view_discount_amount"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Status') }}</th><td id="view_status"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Coupon URL') }}</th><td id="view_coupon_url"></td></tr>
                        <tr><th>{{ \App\CPU\translate('Other Details') }}</th><td id="view_other_details"></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection
@push('script')
<script>
    const APP_URL = "{{ rtrim(config('app.url'), '/') }}";

    function generateCouponURL() {
        const name = document.querySelector('input[name="corporate_name"]').value.trim();
        const timestamp = Date.now();

        if (name) {
            const slug = name.replace(/[^a-zA-Z0-9 ]/g, '') // remove special chars
                            .replace(/\s+/g, '-')
                            .toLowerCase();
            document.getElementById('coupon_url').value = `${APP_URL}/coupon/${slug}-${timestamp}`;
        } else {
            alert('Please enter Corporate Name to generate URL');
        }
    }
    
    
    $(document).on('change', '.status', function () {
            var id = $(this).attr("id");
            if ($(this).prop("checked") == true) {
                var status = 1;
            } else if ($(this).prop("checked") == false) {
                var status = 0;
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('branch.coupon.corporate-status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function (data) {
                    if(data.success == true) {
                        toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    }
                    else if(data.success == false) {
                        toastr.error('{{\App\CPU\translate('Status updated failed. Product must be approved')}}');
                        setTimeout(function(){
                            location.reload();
                        }, 2000);
                    }
                }
            });
        });
    
    function showCouponDetails(btn) {
        debugger;
        const data = btn.dataset;

        document.getElementById('view_corporate_name').innerText = data.corporate_name;
        document.getElementById('view_email').innerText = data.email;
        document.getElementById('view_country').innerText = data.country;
        document.getElementById('view_city').innerText = data.city;
        document.getElementById('view_area').innerText = data.area;
        document.getElementById('view_address').innerText = data.address;
        document.getElementById('view_contact_person').innerText = data.contact_person;
        document.getElementById('view_mobile_number').innerText = data.mobile_number;
        document.getElementById('view_estimated_employees').innerText = data.estimated_employees;
        document.getElementById('view_discount_type').innerText = data.discount_type;
        document.getElementById('view_discount_amount').innerText = 
            data.discount_type === 'Percentage' ? `${data.discount_amount}%` : `AED ${parseFloat(data.discount_amount).toFixed(2)}`;
        document.getElementById('view_status').innerText = data.status;
        document.getElementById('view_coupon_url').innerHTML = `<a href="${data.coupon_url}" target="_blank">${data.coupon_url}</a>`;
        document.getElementById('view_other_details').innerText = data.other_details || '-';
    }
    
   
    
    
    
    $(document).ready(function () {
        debugger;
        var country_code = getCountryName();
    
        // Load cities first
        getCities(country_code).then(function () {
            debugger;
            // Once cities are loaded, load areas
            var city_code = getCityName();
            getAreas(city_code);
        });
    });

</script>
<script>
    // function handleDiscountType(value) {
    //     const input = document.getElementById('discount_amount');

    //     if (value == 'percentage') {
    //         input.setAttribute('placeholder', '0 to 100 (e.g., 25.50)');
    //         input.setAttribute('maxlength', '5');
    //         input.setAttribute('pattern', '^\\d{2}\\.\\d{2}$');
    //     } else if (value === 'flat') {
    //         input.setAttribute('placeholder', 'Enter flat amount');
    //         input.setAttribute('maxlength', '7');
    //         input.removeAttribute('pattern'); // or set custom flat pattern
    //     }
    // }


    function handleDiscountType(value) {
        const input = document.getElementById('discount_amount');
        
        input.value = ''; // Clear input
        input.removeEventListener('input', restrictFlatInput);
        input.removeEventListener('input', restrictPercentageInput);
    
        if (value === 'percentage') {
            input.setAttribute('placeholder', '0 to 100 (e.g., 25.50)');
            input.setAttribute('maxlength', '6');
            input.addEventListener('input', restrictPercentageInput);
        } else if (value === 'amount') {
            input.setAttribute('placeholder', 'Up to 9999.99');
            input.setAttribute('maxlength', '7');
            input.addEventListener('input', restrictFlatInput);
        }
    }



    function validateDiscountInput(input) {
        // Prevent < > { } and allow only digits and .
        input.value = input.value.replace(/[<>{}]/g, '').replace(/[^0-9.]/g, '');
    }

    // Run on page load if value is pre-selected
    document.addEventListener('DOMContentLoaded', function () {
        const selected = document.getElementById('discount_type').value;
        if (selected) handleDiscountType(selected);
    });
    
    function restrictPercentageInput(e) {
        const input = e.target;
        let value = input.value;
    
        // Allow only digits and one dot
        value = value.replace(/[^0-9.]/g, '');
    
        const parts = value.split('.');
    
        // Allow only one decimal point
        if (parts.length > 2) {
            value = parts[0] + '.' + parts[1];
        }
    
        // Max 2 digits before decimal
        if (parts[0].length > 2) {
            parts[0] = parts[0].slice(0, 2);
        }
    
        // Max 2 digits after decimal
        if (parts[1]) {
            parts[1] = parts[1].slice(0, 2);
            value = parts[0] + '.' + parts[1];
        } else {
            value = parts[0] + (value.includes('.') ? '.' : '');
        }
    
        // Final check: limit max to 100
        const num = parseFloat(value);
        if (!isNaN(num) && num > 100) {
            value = '100';
        }
    
        input.value = value;
    }
    
    function restrictFlatInput(e) {
        const input = e.target;
        let value = input.value;
    
        // Allow only digits and one dot
        value = value.replace(/[^0-9.]/g, '');
    
        const parts = value.split('.');
    
        // Allow only one decimal point
        if (parts.length > 2) {
            value = parts[0] + '.' + parts[1];
        }
    
        // Max 4 digits before decimal
        if (parts[0].length > 4) {
            parts[0] = parts[0].slice(0, 4);
        }
    
        // Max 2 digits after decimal
        if (parts[1]) {
            parts[1] = parts[1].slice(0, 2);
            value = parts[0] + '.' + parts[1];
        } else {
            value = parts[0] + (value.includes('.') ? '.' : '');
        }
    
        input.value = value;
    }

    
    
    
</script>

<script>
    
    let isAE = false; 
    function checkMobileLength(countryCode) {
        const mobileInput = document.getElementById('mobile_number');
        if (!mobileInput) return;

        // ✅ Clear the input value
        mobileInput.value = '';
            isAE = (countryCode === 'AE');
        // Set max length and pattern based on selected country
        if (countryCode === 'IN') {
            mobileInput.setAttribute('maxlength', '10'); 
            mobileInput.setAttribute('title', 'Enter 10-digit mobile number for India');
        }else if(countryCode === 'AE') {
            mobileInput.setAttribute('maxlength', '9'); 
            mobileInput.setAttribute('title', 'Enter 9-digit mobile number');
            mobileInput.value = '5';
        } else {
            mobileInput.setAttribute('maxlength', '9'); 
            mobileInput.setAttribute('title', 'Enter 9-digit mobile number');
        }
    }
    
     function handleMobileInput() {
        const input = document.getElementById('mobile_number');
        let value = input.value.replace(/[^0-9]/g, '');
    
        if (isAE) {
            // Always force it to start with '5'
            if (!value.startsWith('5')) {
                value = '5' + value.replace(/^5*/, '');
            }
            // Prevent deleting first digit
            input.value = value;
        } else {
            input.value = value;
        }
    }

    // ✅ Trigger validation on initial load
    document.addEventListener('DOMContentLoaded', function () {
        const countrySelect = document.getElementById('country');
        if (countrySelect) {
            checkMobileLength(countrySelect.value);
        }
    });
</script>

<!--<script>-->
<!--    function checkMobileLength(countryCode) {-->
<!--        const mobileInput = document.getElementById('mobile_number');-->
<!--        if (!mobileInput) return;-->

         
<!--        mobileInput.value = '';-->
 
<!--        if (countryCode === 'IN') {-->
<!--            mobileInput.setAttribute('maxlength', '10');-->
<!--            mobileInput.setAttribute('pattern', '^[0-9]{10}$');-->
<!--            mobileInput.setAttribute('title', 'Enter 10-digit mobile number for India');-->
<!--        } else {-->
<!--            mobileInput.setAttribute('maxlength', '9');-->
<!--            mobileInput.setAttribute('pattern', '^[0-9]{9}$');-->
<!--            mobileInput.setAttribute('title', 'Enter 9-digit mobile number for selected country');-->
<!--        }-->
<!--    }-->
 
<!--    document.addEventListener('DOMContentLoaded', function () {-->
<!--        const countrySelect = document.getElementById('country');-->
<!--        if (countrySelect) {-->
<!--            checkMobileLength(countrySelect.value);-->
<!--        }-->
<!--    });-->
<!--</script>-->

<script>
    function add(){
        const corporateName = document.getElementById('corporate_name').value;
        const email = document.getElementById('email').value;
        const country = document.getElementById('country').value;
        const companyCity = document.getElementById('company_city').value;
        const area = document.getElementById('area').value;
        const address = document.getElementById('address').value;
        const contactPerson = document.getElementById('contact_person').value;
        const mobileNumber = document.getElementById('mobile_number').value;
        const estimatedEmployees = document.getElementById('estimated_employees').value;
        const discountType = document.getElementById('discount_type').value;
        const discountAmount = document.getElementById('discount_amount').value;
        const otherDetails = document.getElementById('other_details').value;
        const couponUrl = document.getElementById('coupon_url').value; 
         
        
        if(!corporateName){ 
            Swal.fire({
                title: 'Corporate Name',
                text: 'Please enter Corporate Name.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
        }
        else if(!email){
            Swal.fire({
                title: 'Email',
                text: 'Please enter Email.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        }
        // else if(!country){
            
            
        // }
        else if(!companyCity||companyCity=="null"){
            Swal.fire({
                title: 'City',
                text: 'Please select City.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        } else if(!area||area=="null"){
            Swal.fire({
                title: 'Area',
                text: 'Please select Area.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        } else if(!address){
             Swal.fire({
                title: 'Address',
                text: 'Please enter Address.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        }else if(!contactPerson){
             Swal.fire({
                title: 'Contact Person',
                text: 'Please enter Contact Person.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        } else if(!mobileNumber){
             Swal.fire({
                title: 'Mobile Number',
                text: 'Please enter Mobile Number.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        }  else if(country === 'AE' && mobileNumber.length !== 9){
            Swal.fire({
                title: 'Mobile Number',
                text: 'Mobile Number must Enter 9 digits.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
        }
        // else if(!estimatedEmployees){
        //     Swal.fire({
        //         title: 'Estimated Employees',
        //         text: 'Please enter Estimated Employees.',
        //         icon: 'warning',
        //         confirmButtonText: 'OK'
        //     });
        //     return false; 
            
        // } 
        else if(!discountType){
             Swal.fire({
                title: 'Discount Type',
                text: 'Please select Discount Type.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        } else if(!discountAmount){
             Swal.fire({
                title: 'Discount Amount',
                text: 'Please enter Discount Amount.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        }  else if(!couponUrl){
              Swal.fire({
                title: 'Coupon URL',
                text: 'Please generate Coupon URL.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return false; 
            
        }
    }
</script>






@endpush