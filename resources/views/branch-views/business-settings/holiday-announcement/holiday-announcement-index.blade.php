@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Holiday Announcement'))


@push('css_or_js')
    <link href="{{ asset('public/assets/back-end/css/tags-input.min.css') }}" rel="stylesheet">
    <link href="{{ asset('public/assets/select2/css/select2.min.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .pagination {
            margin-top: 20px;
            text-align: center; /* Center align the pagination buttons */
        }
        
        .pagination button {
            background-color: #161853; /* Change the background color */
            border: none; /* Remove the border */
            color: #fff; /* Change the text color */
            padding: 8px 16px;
            margin: 0 5px; /* Add margin between buttons */
            cursor: pointer;
            border-radius: 4px; /* Add border radius for rounded corners */
            transition: background-color 0.3s; /* Add transition for smooth hover effect */
        }
        
        .pagination button:hover {
            background-color: #0056b3; /* Change the background color on hover */
        }
        
        .pagination button.active {
            background-color: #0056b3; /* Change the background color for active button */
        }
        
        .pagination button:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }
        
        @media screen and (max-width: 768px) {
        .modal {
          width: 90%;
          height: 90%;
        }
      }
    
       Media query for laptops and larger screens 
      @media screen and (min-width: 769px) {
        .modal {
          width: 50%;
          height: 70%;
        }
      }
        
       
        
        .fixed-header {
            position: sticky !important;
            top: 0;
            background-color: #fff;
            z-index: 1;
        }
        
        .thead-color {
            background-color: #0177cd;
            color:#fff;
        }
        
         /* Adjust styling as needed */
    .btn-group-toggle label.btn input[type="checkbox"] {
        display: none;
    }
    .btn-group-toggle label.btn.active {
        background-color: #007bff !important;
        color: #fff;
    }
    
    .day {
            width: 50px; /* Set your desired width */
            height: 50px; /* Set your desired height */
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 5px;
            padding: 10px;
            
            border: 1px solid #007bff;  /* Initial border color */
            box-shadow: 0 0 10px rgba(0, 0, 0, 0); /* Initial shadow color */
        }
        
        .day:hover {
            border-color: #00ff00; /* Change border color on hover */
            box-shadow: 0 0 10px rgba(0, 255, 0, 0.5); /* Change shadow color on hover */
        }

        .selected {
            background-color: #007bff;
            color: #fff;
            border-color: #007bff !important;
        }
    </style>
@endpush


@section('content')



    <div class="content container-fluid">


        <div class="pb-2">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ asset('/public/assets/back-end/img/business-setup.png') }}" alt="">
                {{ \App\CPU\translate('Business_Setup') }}
            </h2>
        </div>



        @include('branch-views.business-settings.business-setup-inline-menu')

        <div class="card mb-2">
            <div class="card-header">
                <h5 class="card-title">
                    <span class="card-header-icon">
                        <i class="tio-calendar-month"></i>
                    </span> <span>{{ \App\CPU\translate('Holiday Announcement') }}</span>
                </h5>
                <label class="switcher">
                    <input type="checkbox" onchange="status_change(this)" data-id="time_slot" class="status switcher_input"
                        data-url="{{ route('branch.business-settings.holiday-announcement.holiday-announcement-status-change') }}"
                        {{ isset($holiday_announcement_status) && $holiday_announcement_status->value == 1 ? 'checked' : '' }}>
                    <span class="switcher_control"></span>
                </label>
            </div>
            <div class="card-body holiday-announcement-disable">
               
               <div class="row">
                   <div class="col-md-6">
                       <div class="card">
                           <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <span class="card-header-icon">
                                        <i class="tio-calender"></i>
                                    </span> <span>{{ \App\CPU\translate('Vacation Plan') }}</span>
                                </h5>
                                <button type="button" class="btn btn--primary btn-sm" data-toggle="modal" data-target="#vacationModalCenter">
                                    {{ \App\CPU\translate('add') }}
                                </button>
                            </div>

                           <div class="card-body">
                               <div class="row">
                                   <div class="table-responsive datatable-custom">
                                        <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table table-hover">
                                           
                                            <tbody id="vacation-table" class="">
                                                
                                            </tbody>
                                        </table>
                                        <div id="vacation-pagination-buttons" class="pagination"></div> <!-- Container for pagination buttons -->
        
                                        <!--<div class="page-area" id="pagination">-->
                                            <!-- Pagination links will be loaded here via AJAX -->
                                        <!--</div>-->
                                        
                                    </div>
                               </div>
                           </div>
                       </div>
                   </div>
                   <div class="col-md-4" hidden>
                       <div class="card">
                           <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <span class="card-header-icon">
                                        <i class="tio-calender"></i>
                                    </span> <span>{{ \App\CPU\translate('Working Hours') }}</span>
                                </h5>
                                <button type="button" class="btn btn--primary btn-sm" data-toggle="modal" data-target="#workinghoursModalCenter">
                                    {{ \App\CPU\translate('add') }}
                                </button>
                            </div>

                           <div class="card-body">
                               <div class="row">
                                   <div class="table-responsive datatable-custom">
                                        <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table table-hover">
                                           
                                            <tbody id="working-hours-table" class="">
                                                
                                            </tbody>
                                        </table>
                                        <div id="working-hours-pagination-buttons" class="pagination"></div> <!-- Container for pagination buttons -->
        
                                        <div class="page-area" id="pagination">
                                             Pagination links will be loaded here via AJAX 
                                        </div>
                                        
                                    </div>
                               </div>
                           </div>
                       </div>
                   </div>
                   <div class="col-md-6">
                       <div class="card">
                           <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <span class="card-header-icon">
                                        <i class="tio-calender"></i>
                                    </span> <span>{{ \App\CPU\translate('weekly Off') }}</span>
                                </h5>
                                <button type="button" class="btn btn--primary btn-sm" data-toggle="modal" data-target="#weeklyoffModalCenter">
                                    {{ \App\CPU\translate('add') }}
                                </button>
                            </div>

                           <div class="card-body">
                               <div class="row">
                                   <div class="table-responsive datatable-custom">
                                        <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table table-hover">
                                           
                                            <tbody id="week-offs-table" class="">
                                                
                                            </tbody>
                                        </table>
                                        <div id="week-offs-pagination-buttons" class="pagination"></div> <!-- Container for pagination buttons -->
        
                                        <!--<div class="page-area" id="pagination">-->
                                            <!-- Pagination links will be loaded here via AJAX -->
                                        <!--</div>-->
                                        
                                    </div>
                               </div>
                           </div>
                       </div>
                   </div>
               </div>
               <hr/>
               <div class="card">
                   <div class="card-header">
                       <h5 class="card-title">
                            <span class="card-header-icon">
                                <i class="tio-add-circle"></i>
                            </span> <span>{{ \App\CPU\translate('Holiday Reasons') }}</span>
                        </h5>
                   </div>
                   <div class="card-body">
                       <form name="reason_form">
                       <div class="row">
                              <input hidden type="text" minlength="1" maxlength=50 id="id" name="id">
                               <div class="col-md-6 form-group" hidden>
                                    <label class="title-color">
                                        {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span>    </label>
                                    <select class="form-control"
                                        id="branch_id" name="branch_id">
                                        <option value="null" Selected Disabled>Select Branch</option>
                                        @foreach ($branches as $branch)
                                            <option value="{{ $branch['id'] }}">
                                                {{ $branch['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                               <div class="col-md-12 form-group">
                                    <label class="title-color" for="sku_name">{{ \App\CPU\translate('Reason') }}
                                        <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" minlength="3" maxlength=50 id="reason" name="reason" 
                                           class="form-control" value="{{ old('reason') }}"
                                           oninput="this.value = this.value.replace(/[^A-Za-z0-9 &_#]/g, '').toUpperCase();"
                                           placeholder="{{ \App\CPU\translate('Enter Reason') }}" required>
                                        <div id="invalid-reason-feedback" class="invalid-feedback" style="display: none;">
                                            {{ \App\CPU\translate('Enter Reason.') }}
                                       </div>
                                </div>
                                
                                <div class="col-12">
                                    <div class="d-flex flex-wrap gap-2 justify-content-end">
                                        <button type="button" onclick="reset_reason()" class="btn btn-secondary">{{\App\CPU\translate('reset')}}</button>
                                        <button type="button" id="addRecordButton" onclick="store_reason()" class="btn btn--primary">
                                            <span class="btn-text">{{\App\CPU\translate('submit')}}</span>
                                            <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                                        </button>
                                        <button type="button" id="updateRecordButton" onclick="update_store_reason()" class="btn btn--primary">
                                            <span class="btn-text">{{\App\CPU\translate('update')}}</span>
                                            <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                                        </button>
                                    </div>
                                </div>
                            
                       </div>
                       </form>
                   </div>
               </div>
               <hr/>
               <div class="card">
                   <div class="card-header">
                       <h5 class="card-title">
                            <span class="card-header-icon">
                                <i class="tio-calendar-month"></i>
                            </span> <span>{{ \App\CPU\translate('Reasons List') }}</span>
                        </h5>
                   </div>
                   <div class="card-body">
                       <div class="row gx-2 gx-lg-3">
                            <div class="col-sm-12 col-lg-12 mb-3 mb-lg-2">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-sm-12 col-lg-12 mb-3 mb-lg-2">
                                                <div class="w-100">
                                                    <div class="row">
                                                        <div class="col-12 col-sm-12 col-md-12 col-lg-12 col-xl-12">
                                                            
                                                            <div class="input-group input-group-merge input-group-flush">
                                                                <div class="input-group-prepend">
                                                                    <div class="input-group-text">
                                                                        <i class="tio-search"></i>
                                                                    </div>
                                                                </div>
                                                                <input id="datatableSearch_" type="search" name="search" class="form-control"
                                                                       placeholder="{{ \App\CPU\translate('search_by_reason') }}"
                                                                       aria-label="Search Reason"  required>
                                                            </div>
                                                        
                                                        </div>
                                                    </div>
                                                </div>
                                                <br>
                                                <div class="table-responsive datatable-custom">
                                                    <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table table-hover">
                                                        <thead class="thead-color">
                                                            <tr>
                                                                <th>{{\App\CPU\translate('#')}}</th>
                                                                <th hidden>{{\App\CPU\translate('Id')}}</th>
                                                                <th>{{\App\CPU\translate('Reason')}}</th>
                                                                <th style="text-align: center;">{{\App\CPU\translate('Status')}}</th>
                                                                <th style="text-align: center;">{{ \App\CPU\translate('Action') }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="grn-table" class="">
                                                            
                                                        </tbody>
                                                    </table>
                                                    <div id="pagination-buttons" class="pagination"></div> <!-- Container for pagination buttons -->
                    
                                                    <!--<div class="page-area" id="pagination">-->
                                                        <!-- Pagination links will be loaded here via AJAX -->
                                                    <!--</div>-->
                                                    
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                   </div>
               </div>
               
           </div>

    </div>


    <div class="modal fade" id="weeklyoffModalCenter" tabindex="-1" role="dialog" aria-labelledby="weeklyoffModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">{{ \App\CPU\translate('Weekly Off') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <h5>{{ \App\CPU\translate('Select Days') }}</h5>
                        <div class="btn-group-toggle" data-toggle="buttons">
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Monday"> Mon
                            </label>
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Tuesday"> Tue
                            </label>
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Wednesday"> Wed
                            </label>
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Thursday"> Thu
                            </label>
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Friday"> Fri
                            </label>
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Saturday"> Sat
                            </label>
                            <label class="btn day">
                                <input type="checkbox" name="days[]" value="Sunday"> Sun
                            </label>
                            <!-- Add more days as needed -->
                        </div>
                    </div>
                    </br>
                    <form name="week_off_form">
                    <div class="col-md-12 form-group">
                        <label class="title-color">
                            {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span>    </label>
                        <select class="form-control"
                            id="week_branch_id" name="week_branch_id">
                            <option value="null" Selected Disabled>Select Branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch['id'] }}">
                                    {{ $branch['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" id="submitDays" class="btn btn-primary">Submit</button>
                </div>
            </div>
        </div>
    </div>

    
    
    <div class="modal fade" id="workinghoursModalCenter" tabindex="-1" role="dialog" aria-labelledby="workinghoursModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">{{ \App\CPU\translate('working_hours') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form name="working_hours_form">
                        <div class="row">
                            <div class="col-sm-6">
                                <input type="text" hidden id="wh_id" name="wh_id" class="form-control">
                                <div class="form-group">
                                    <label class="form-label"> {{ \App\CPU\translate('Time') }}
                                        {{ \App\CPU\translate('Start') }} <span class="text-danger">*</span></label>
                                    <input type="time" id="start_time" name="start_time" class="form-control" value="10:30:00"
                                        placeholder="{{ \App\CPU\translate('Ex : 10:30 am') }}" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label class="form-label"> {{ \App\CPU\translate('Time') }}
                                        {{ \App\CPU\translate('Ends') }} <span class="text-danger">*</span></label>
                                    <input type="time"  id="end_time" name="end_time" class="form-control" value="19:30:00"
                                        placeholder="{{ \App\CPU\translate('5:45 pm') }}" required>
                                </div>
                            </div>
                            <div class="col-md-12 form-group">
                                <label class="title-color">
                                    {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span>    </label>
                                <select class="form-control"
                                    id="wh_branch_id" name="wh_branch_id">
                                    <option value="null" Selected Disabled>Select Branch</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch['id'] }}">
                                            {{ $branch['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                    
                    
                </div>
                <div class="modal-footer">
                    <button type="button" id="workingHoursStore" onclick="working_hours_store()" class="btn btn-primary">
                        <span class="btn-text">{{\App\CPU\translate('submit')}}</span>
                        <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="workinghourstestModalCenter" tabindex="-1" role="dialog" aria-labelledby="workinghourstestModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">{{ \App\CPU\translate('working_hours') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form name="working_hours_form_ts">
                        <div class="row">
                            <div class="col-sm-6">
                                <input type="text" hidden id="whh_id" name="wh_id" class="form-control">
                                <div class="form-group">
                                    <label class="form-label"> {{ \App\CPU\translate('Time') }}
                                        {{ \App\CPU\translate('Start') }} <span class="text-danger">*</span></label>
                                    <input type="time" id="start_time_ts" name="start_time_ts" class="form-control" value="10:30:00"
                                        placeholder="{{ \App\CPU\translate('Ex : 10:30 am') }}" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label class="form-label"> {{ \App\CPU\translate('Time') }}
                                        {{ \App\CPU\translate('Ends') }} <span class="text-danger">*</span></label>
                                    <input type="time"  id="end_time_ts" name="end_time_ts" class="form-control" value="19:30:00"
                                        placeholder="{{ \App\CPU\translate('5:45 pm') }}" required>
                                </div>
                            </div>
                            <div class="col-md-12 form-group">
                                <label class="title-color">
                                    {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span>    </label>
                                <select class="form-control"
                                    id="whh_branch_id" name="whh_branch_id">
                                    <option value="null" Selected Disabled>Select Branch</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch['id'] }}">
                                            {{ $branch['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                    
                    
                </div>
                <div class="modal-footer">
                    <button type="button" id="workingHoursStore" onclick="working_hours_store()" class="btn btn-primary">
                        <span class="btn-text">{{\App\CPU\translate('submit')}}</span>
                        <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="vacationModalCenter" tabindex="-1" role="dialog" aria-labelledby="vacationModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="vacationModalLongTitle">{{ \App\CPU\translate('vacation_plan') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form name="vacation_form">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Start') }} {{ \App\CPU\translate('Date') }} <span class="text-danger">*</span> </label>
                                <input type="date" name="start_date" id="start_date" class="form-control" 
                                    placeholder="{{ \App\CPU\translate('Ex : 10:30 am') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Ends') }} {{ \App\CPU\translate('Date') }} <span class="text-danger">*</span>
                                     </label>
                                <input type="date" name="end_date" id="end_date" class="form-control" 
                                    placeholder="{{ \App\CPU\translate('5:45 pm') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label class="form-label"> {{ \App\CPU\translate('Reason') }} <span class="text-danger">*</span>
                                     </label>
                                <select class="form-control"
                                        id="vacation_reasons" name="vacation_reasons">
                                        <option value="null" Selected Disabled>Select Reason</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="title-color">
                                {{ \App\CPU\translate('Select Branch') }} <span class="text-danger">*</span>    </label>
                            <select class="form-control"
                                id="vacation_branch_id" name="vacation_branch_id">
                                <option value="null" Selected Disabled>Select Branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch['id'] }}">
                                        {{ $branch['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" id='vacationStore' onclick="vacation_store()" class="btn btn-primary">
                        <span class="btn-text">{{\App\CPU\translate('submit')}}</span>
                        <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>



@endsection

@push('script')
    <script src="{{ asset('public/assets/back-end') }}/js/tags-input.min.js"></script>
    
    <script>
        $(".js-example-responsive").select2({
            theme: "classic",
            placeholder: "Select Country",
            allowClear: true,

        });
        $('.select2-search__field').css('width', '100%');

        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
        
        
        var currentPage = 1; // Initial page number
        var totalPages = 0; 
        
        function loadReasonMasater(page){
            $.ajax({
                url: '{{ route("branch.business-settings.holiday-announcement.reason-list") }}', // Remove page parameter
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    populateSelect(response);
                    var holidatReasonData = response; // Assuming response contains all GRN data
                    var count_of_holiday_reason_masters = holidatReasonData.length;
                    $('#count_of_holiday_reason_masters').text(count_of_holiday_reason_masters);
        
                    // Pagination parameters
                    var pageSize = 10; // Number of items per page
                    totalPages = Math.ceil(count_of_holiday_reason_masters / pageSize);
        
                    // Calculate start and end index for the current page
                    var startIndex = (page - 1) * pageSize;
                    var endIndex = Math.min(startIndex + pageSize - 1, count_of_holiday_reason_masters - 1);
                    
                    // Display data for the current page
                    var tableHtml = '';
                    for (var i = startIndex; i <= endIndex; i++) {
                        var reason = holidatReasonData[i];
                        var modifiedIndex = i + 1;
                        
                        tableHtml += '<tr>';
                        tableHtml += '<td>' + modifiedIndex + '</td>';
                        tableHtml += '<td hidden>' + reason.id + '</td>';
                        tableHtml += '<td>' + reason.reason + '</td>';
                        tableHtml += `<td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox" onchange="status_change_row(this, '${reason.id}', '${reason.status ? 0 : 1}')" data-id="row_reason" class="status switcher_input" ${reason.status == 1 ? 'checked' : ''}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>`;
                        tableHtml += `<td><div class="d-flex justify-content-center gap-2"><button class="btn btn-outline-primary  btn-sm square-btn" onclick="reason_edit(this, '${reason.id}')"><i class="tio-edit"></i></button><button class="btn btn-outline-danger btn-sm square-btn" onclick="reason_delete(this, '${reason.id}')"><i class="tio-delete"></i></button></div>
                                        </td>`;
                         tableHtml += '</tr>';
                    }
                    $('#grn-table').html(tableHtml);
                    updatePaginationButtons(page);
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                }
            });
        }
        
        function loadvacationMasater(page){
            $.ajax({
                url: '{{ route("branch.business-settings.holiday-announcement.vacation-list") }}', // Remove page parameter
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    
                    var vacationData = response; // Assuming response contains all GRN data
                    var count_of_vacationData = vacationData.length;
                    $('#count_of_vacationData').text(count_of_vacationData);
        
                    // Pagination parameters
                    var pageSize = 10; // Number of items per page
                    totalPages = Math.ceil(count_of_vacationData / pageSize);
        
                    // Calculate start and end index for the current page
                    var startIndex = (page - 1) * pageSize;
                    var endIndex = Math.min(startIndex + pageSize - 1, count_of_vacationData - 1);
                    
                    // Display data for the current page
                    var tableHtml = '';
                    for (var i = startIndex; i <= endIndex; i++) {
                        var reason = vacationData[i];
                        var modifiedIndex = i + 1;
                        
                        tableHtml += '<tr>';
                        // tableHtml += '<td>' + modifiedIndex + '</td>';
                        tableHtml += '<td hidden>' + reason.id + '</td>';
                        if (reason.start_date == reason.end_date) {
                            tableHtml += '<td><span style="font-size: smaller;">' + reason.reason_name + '<b> ( '+ reason.branch.name +' ) </b><br>' + '<span style="font-weight: bold;">' +formatDate(reason.start_date) + '</span></span></td>';
                        } else {
                            tableHtml += '<td><span style="font-size: smaller;">' +  reason.reason_name + '<b> ( ' + reason.branch.name +' ) </b><br>' + '<span style="font-weight: bold;">' + formatDate(reason.start_date) + '-' + formatDate(reason.end_date) + '</span></span></td>';
                        }
                        tableHtml += `<td><div class="d-flex justify-content-center gap-2"><button class="btn btn-outline-danger btn-sm square-btn" onclick="vacation_delete(this,'${reason.id}')"><i class="tio-delete"></i></button></div>
                                        </td>`;
                         tableHtml += '</tr>';
                    }
                    $('#vacation-table').html(tableHtml);
                    //updatePaginationButtons(page);
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                }
            });
        }
        
        function loadworkingHoursMasater(page){
            $.ajax({
                url: '{{ route("branch.business-settings.holiday-announcement.working-list") }}', // Remove page parameter
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    
                    var workingHoursData = response; // Assuming response contains all GRN data
                    var count_of_workingHoursData = workingHoursData.length;
                    $('#count_of_vacationData').text(count_of_workingHoursData);
        
                    // Pagination parameters
                    var pageSize = 10; // Number of items per page
                    totalPages = Math.ceil(count_of_workingHoursData / pageSize);
        
                    // Calculate start and end index for the current page
                    var startIndex = (page - 1) * pageSize;
                    var endIndex = Math.min(startIndex + pageSize - 1, count_of_workingHoursData - 1);
                    
                    // Display data for the current page
                    var tableHtml = '';
                    for (var i = startIndex; i <= endIndex; i++) {
                        var reason = workingHoursData[i];
                        var modifiedIndex = i + 1;
                        
                        tableHtml += '<tr>';
                        // tableHtml += '<td>' + modifiedIndex + '</td>';
                        tableHtml += '<td hidden>' + reason.id + '</td>';
                        
                        tableHtml += '<td><span style="font-size: smaller;">'+ reason.branch.name +'<br><span style="font-weight: bold;">' + formatTime(reason.start_time) + '-' + formatTime(reason.end_time) + '</span></span></td>';

                        tableHtml += `<td><div class="d-flex justify-content-center gap-2"><button class="btn btn-outline-primary btn-sm square-btn" onclick="working_hours_edit(this,'${reason.id}','${reason.start_time}','${reason.end_time}','${reason.branch_id}')"><i class="tio-edit"></i></button></div>
                                        </td>`;
                         tableHtml += '</tr>';
                    }
                    $('#working-hours-table').html(tableHtml);
                    //updatePaginationButtons(page);
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                }
            });
        }
        
        function loadWeeOffsMasater(page){
            $.ajax({
                url: '{{ route("branch.business-settings.holiday-announcement.week-offs-list") }}', // Remove page parameter
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    
                    var workingHoursData = response; // Assuming response contains all GRN data
                    var count_of_workingHoursData = workingHoursData.length;
                    $('#count_of_vacationData').text(count_of_workingHoursData);
        
                    // Pagination parameters
                    var pageSize = 10; // Number of items per page
                    totalPages = Math.ceil(count_of_workingHoursData / pageSize);
        
                    // Calculate start and end index for the current page
                    var startIndex = (page - 1) * pageSize;
                    var endIndex = Math.min(startIndex + pageSize - 1, count_of_workingHoursData - 1);
                    
                    // Display data for the current page
                    var tableHtml = '';
                    for (var i = startIndex; i <= endIndex; i++) {
                        var reason = workingHoursData[i];
                        var modifiedIndex = i + 1;
                        
                        tableHtml += '<tr>';
                        // tableHtml += '<td>' + modifiedIndex + '</td>';
                        tableHtml += '<td hidden>' + reason.id + '</td>';
                        
                        tableHtml += '<td><span style="font-size: smaller;">'+ reason.branch.name +'<br><span style="font-weight: bold;">' + decodeWeekOffData(reason.week_offs) + '</span></span></td>';

                        tableHtml += `<td><div class="d-flex justify-content-center gap-2"><button class="btn btn-outline-danger btn-sm square-btn" onclick="week_off_delete(this,'${reason.id}')"><i class="tio-delete"></i></button></div>
                                        </td>`;
                         tableHtml += '</tr>';
                    }
                    $('#week-offs-table').html(tableHtml);
                    //updatePaginationButtons(page);
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                }
            });
        }
        
        function decodeWeekOffData(weekOffs) {
            let days = JSON.parse(weekOffs);
            let formattedDays = days.join(', ');
            formattedDays = formattedDays.replace(/"/g, ''); // Remove double quotes
            return formattedDays;
        }
        
        function formatDate(dateString) {
            const options = { day: 'numeric', month: 'long', year: 'numeric', weekday: 'short' };
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', options);
        }
        
        function formatTime(timeString) {
            const time = new Date('1970-01-01T' + timeString); // Appending a dummy date to use Date object
            return time.toLocaleTimeString('en-US', { hour: 'numeric', minute: 'numeric', hour12: true });
        }
        
        function populateSelect(data) {
            debugger;
            const selectElement = document.getElementById('vacation_reasons');
        
            // Clear existing options
            selectElement.innerHTML = '';
            const optionElement = document.createElement('option');
            optionElement.text = "Select Reason";
            optionElement.value = "null";
            selectElement.add(optionElement);
            // Add options based on the data
            data.forEach(option => {
                if(option.status == 1){
                    const optionElement = document.createElement('option');
                    optionElement.text = option.reason;
                    optionElement.value = option.id;
                    selectElement.add(optionElement);
                }
                
            });
        }
        
        function updatePaginationButtons(currentPage) {
            var paginationHtml = '';
            paginationHtml += '<button onclick="previousPage()" ' + (currentPage === 1 ? 'disabled' : '') + '>&laquo; Previous</button>';
            for (var i = 1; i <= totalPages; i++) {
                paginationHtml += '<button onclick="loadReasonMasater(' + i + ')"' + (i === currentPage ? ' class="active"' : '') + '>' + i + '</button>';
            }
            paginationHtml += '<button onclick="nextPage()" ' + (currentPage === totalPages ? 'disabled' : '') + '>Next &raquo;</button>';
            $('#pagination-buttons').html(paginationHtml);
        }
        
        // Function to go to the previous page
        function previousPage() {
            if (currentPage > 1) {
                loadReasonMasater(currentPage - 1);
                currentPage--;
            }
        }
        
        // Function to go to the next page
        function nextPage() {
            if (currentPage < totalPages) {
                loadReasonMasater(currentPage + 1);
                currentPage++;
            }
        }
        
        $(document).ready(function() {
            document.getElementById('addRecordButton').style.display = 'inline-block';
            document.getElementById('updateRecordButton').style.display = 'none';
            $('#datatableSearch_').on('keyup', function(){
                var searchText = $(this).val().toLowerCase();
                $.ajax({
                    url: '{{ route("branch.business-settings.holiday-announcement.reason-list") }}', // Remove page parameter
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var reasonMasters = response; 
                        var filteredData = reasonMasters.filter(function(reason) {
                        
                            var reasonValue = (reason.reason || '').toString().toLowerCase();
                            
                            return  reasonValue.includes(searchText);
                        });
                        var pageSize = 10; // Number of items per page
                        totalPages = Math.ceil(filteredData.length / pageSize);
                        updatePaginationButtons(currentPage);
                        var startIndex = (currentPage - 1) * pageSize;
                        var endIndex = Math.min(startIndex + pageSize - 1, filteredData.length - 1);
                        var tableHtml = '';
                        for (var i = startIndex; i <= endIndex; i++) {
                            var reasonsData = filteredData[i];
                            var modifiedIndex = i + 1;
                            tableHtml += '<tr>';
                            tableHtml += '<td>' + modifiedIndex + '</td>';
                            tableHtml += '<td hidden>' + reasonsData.id + '</td>';
                            tableHtml += '<td>' + reasonsData.reason + '</td>';
                            tableHtml += `<td class="text-center">
                                        <label class="mx-auto switcher">
                                            <input type="checkbox" onchange="status_change_row(this, '${reasonsData.id}', '${reasonsData.status ? 0 : 1}')" data-id="row_reason" class="status switcher_input" ${reasonsData.status == 1 ? 'checked' : ''}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>`;
                            tableHtml += `<td><div class="d-flex justify-content-center gap-2"><button class="btn btn-outline-primary  btn-sm square-btn" onclick="reason_edit(this, '${reason.id}')"><i class="tio-edit"></i></button><button class="btn btn-outline-danger btn-sm square-btn" onclick="reason_delete(this, '${reason.id}')"><i class="tio-delete"></i></button></div>
                                </td>`;
                            tableHtml += '</tr>';
                        }
                        $('#grn-table').html(tableHtml);
                        updatePaginationButtons(page);
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                    }
                });
            });
            $('#grn-table tr').on('click', function(){
                $(this).toggleClass('selected');
            });
            loadReasonMasater(currentPage);
            loadvacationMasater(currentPage);
            loadworkingHoursMasater(currentPage);
            loadWeeOffsMasater(currentPage);
        });
        
        function reason_delete(t, id) {
            debugger;
            //let url = $(t).data('url');
           
            

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to delete this',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: '{{ route("branch.business-settings.holiday-announcement.reason-delete") }}',
                        method: 'GET',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            debugger;
                            if (data.status === 1) {
                                Swal.fire({
                                        type: 'success',
                                        title: '{{\App\CPU\translate('hoilday_creation')}}',
                                        text: data.message
                                  }).then((result)=>{
                                      
                                       loadReasonMasater(currentPage);
                                  });
                               
                               
                            }
                        }
                    });
                }
            })
        }
        
        function scrollToTop() {
            document.documentElement.scrollTop = 0; // For modern browsers
            document.body.scrollTop = 0; // For older browsers
        }
        
        function reason_edit(t, id) {
            debugger;
            //let url = $(t).data('url');
          
            

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to edit this',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: '{{ route("branch.business-settings.holiday-announcement.reason-edit") }}',
                        method: 'GET',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            debugger;
                            document.forms['reason_form']['branch_id'].value=data.branch_id;
                            document.getElementById('reason').value=data.reason;
                            document.getElementById('id').value=data.id;
                            document.getElementById('addRecordButton').style.display = 'none';
                            document.getElementById('updateRecordButton').style.display = 'inline-block';
                             scrollToTop();
                        }
                    });
                }
            })
        }
        
        function update_store_reason(){
        debugger;
        let button = "#updateRecordButton";
       
           //var branch_id = document.forms['reason_form']['branch_id'].value;
           var reason= document.getElementById('reason').value;
           var id= document.getElementById('id').value;
        //   if(branch_id==''||branch_id=="null"||branch_id==null){
        //         Swal.fire({
        //             type: 'error',
        //             title: '{{\App\CPU\translate('hoilday_creation')}}',
        //             text: '{{\App\CPU\translate('please_select_the_branch')}}'
        //         });
        //         return false;
        //     }
           if(reason==''||reason==null){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('hoilday_creation')}}',
                    text: '{{\App\CPU\translate('please_enter_the_reason')}}'
                });
                return false;
            }
            
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            
            $.post({
                url: '{{route('branch.business-settings.holiday-announcement.update-reason')}}',
                data: {
                    // 'branch_id' : branch_id,
                    'reason'    : reason,
                    'id'        : id
                },
                beforeSend: function () {
                    //$('#loading').removeClass('d-none');
                    showLoader(button);
                },
                success: function (data) {
                    if(data.status==1){
                        Swal.fire({
                            type: 'success',
                            title: '{{\App\CPU\translate('hoilday_creation')}}',
                            text: data.message
                      }).then((result)=>{
                          var currentPage=1;
                          loadReasonMasater(currentPage);
                           //document.forms['reason_form']['branch_id'].value="null";
                           document.getElementById('reason').value='';
                           document.getElementById('addRecordButton').style.display = 'inline-block';
                            document.getElementById('updateRecordButton').style.display = 'none';
                      }); 
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '{{\App\CPU\translate('hoilday_creation')}}',
                            text: data.message
                        });
                        return false;
                    }
                    
                },
                complete: function () {
                    // $('#loading').addClass('d-none');
                    hideLoader(button);
                },
            });
        }
        
        
        function showLoader(button) {
            $(button).prop("disabled", true);                 // disable button
            $(button).find(".btn-text").addClass("d-none");   // hide text
            $(button).find(".spinner-border").removeClass("d-none"); // show spinner
        }
        
        function hideLoader(button) {
            $(button).prop("disabled", false);
            $(button).find(".btn-text").removeClass("d-none");
            $(button).find(".spinner-border").addClass("d-none");
        }
    </script>
    <script>
        debugger;
        let holiday_announcement_status =
            {{ isset($holiday_announcement_status) ? $holiday_announcement_status->value : 0 }};


        if (holiday_announcement_status == 0) {
            debugger;
            $(".holiday-announcement-disable").hide();
        }


        function status_change(t) {
            debugger;
            let url = $(t).data('url');
            let checked = $(t).prop("checked");
            let status = checked === true ? 1 : 0;
        
            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to change status',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    // ✅ User clicked "Yes"
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: url,
                        method: 'POST',
                        data: {
                            status: status
                        },
                        success: function(data) {
                            if (data.status === true) {
                                toastr.success(data.message);
                                if (status === 0) {
                                    $(t).parents('.card-header').siblings('.card-body').hide();
                                    $(t).parents('.card-header').siblings('.table-responsive').hide();
                                } else if (status === 1) {
                                    $(t).parents('.card-header').siblings('.card-body').show();
                                    $(t).parents('.card-header').siblings('.table-responsive').show();
                                }
                            }
                            location.reload();
                        }
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    // ❌ User clicked "No"
                    location.reload();
                }
            });
        }

        
        // function status_change(t) {
        //     debugger;
        //     let url = $(t).data('url');
        //     let checked = $(t).prop("checked");
        //     let status = checked === true ? 1 : 0;
        
        //     $.ajaxSetup({
        //         headers: {
        //             'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
        //         }
        //     });
        
        //     $.ajax({
        //         url: url,
        //         method: 'POST',
        //         data: {
        //             status: status
        //         },
        //         success: function (data) {
        //             if (data.status === true) {
        //                 toastr.success(data.message);
        //                 if (status === 0) {
        //                     $(t).parents('.card-header').siblings('.card-body').hide();
        //                     $(t).parents('.card-header').siblings('.table-responsive').hide();
        //                 } else if (status === 1) {
        //                     $(t).parents('.card-header').siblings('.card-body').show();
        //                     $(t).parents('.card-header').siblings('.table-responsive').show();
        //                 }
        //             } else {
        //                 toastr.error(data.message || 'Something went wrong!');
        //             }
        //         },
        //         error: function () {
        //             toastr.error('Failed to update status. Please try again.');
        //         }
        //     });
        // }

        
        
        
        // function status_change_row(t, id, value) {
        //     debugger;
        //     //let url = $(t).data('url');
        //     let checked = $(t).prop("checked");
        //     let status = checked === true ? 1 : 0;

        //     Swal.fire({
        //         title: 'Are you sure?',
        //         text: 'Want to change status',
        //         type: 'warning',
        //         showCancelButton: true,
        //         confirmButtonColor: '#3085d6',
        //         cancelButtonColor: '#d33',
        //         cancelButtonText: 'No',
        //         confirmButtonText: 'Yes',
        //         reverseButtons: true
        //     }).then((result) => {
        //         if (result.value) {
        //             $.ajaxSetup({
        //                 headers: {
        //                     'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
        //                 }
        //             });
        //             $.ajax({
        //                 url: '{{ route("branch.business-settings.holiday-announcement.reason-status-update") }}',
        //                 method: 'GET',
        //                 data: {
        //                     status: status,
        //                     id: id
        //                 },
        //                 success: function(data) {
        //                     debugger;
        //                     if (data.status === 1) {
        //                         Swal.fire({
        //                                 type: 'success',
        //                                 title: '{{\App\CPU\translate('hoilday_creation')}}',
        //                                 text: data.message
        //                           }).then((result)=>{
                                      
        //                               loadReasonMasater(1);
        //                           });
                               
                               
        //                     }
        //                 }
        //             });
        //         }
        //     })
        // }
        
        
        function status_change_row(t, id, value) {
            debugger;
            let checked = $(t).prop("checked");
            let status = checked === true ? 1 : 0;
        
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
        
            $.ajax({
                url: '{{ route("branch.business-settings.holiday-announcement.reason-status-update") }}',
                method: 'GET',
                data: {
                    status: status,
                    id: id
                },
                success: function (data) {
                    if (data.status === 1) {
                        toastr.success(data.message);
                        loadReasonMasater(1); // ✅ reload list after update
                    } else {
                        toastr.error(data.message || 'Something went wrong!');
                        // revert switch if failed
                        $(t).prop("checked", !checked);
                    }
                },
                error: function () {
                    toastr.error('Failed to update status. Please try again.');
                    // revert switch if request error
                    $(t).prop("checked", !checked);
                }
            });
        }

        
        
    </script>
    <script>
    function timeslot_from_validate(){
        let branch_id = document.forms["timeslotform"]["branch_id"].value;
        if(branch_id==''||branch_id==null||branch_id=="null"){
            Swal.fire({
                type: 'error',
                title: 'Time Slot Creation',
                text: 'Please Select the Branch'
            });
            return false;
        }
    }
    
    function select_type(value){
        debugger;
        if(value=='delivery'){
            
            document.getElementById('min_order_qty_show').style.display = 'none';
        }else{
            document.getElementById('min_order_qty_show').style.display = 'inline-block';
        }
        
        
        
        
    }
    
    function store_reason(){
        debugger;
        let button = "#addRecordButton";
        
       //var branch_id = document.forms['reason_form']['branch_id'].value;
       var reason= document.getElementById('reason').value;
    //   if(branch_id==''||branch_id=="null"||branch_id==null){
    //         Swal.fire({
    //             type: 'error',
    //             title: '{{\App\CPU\translate('hoilday_creation')}}',
    //             text: '{{\App\CPU\translate('please_select_the_branch')}}'
    //         });
    //         return false;
    //     }
       if(reason==''||reason==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('hoilday_creation')}}',
                text: '{{\App\CPU\translate('please_enter_the_reason')}}'
            });
            return false;
        }
        
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        $.post({
            url: '{{route('branch.business-settings.holiday-announcement.reason-store')}}',
            data: {
                // 'branch_id' : branch_id,
                'reason'    : reason,
            },
            beforeSend: function () {
                //$('#loading').removeClass('d-none');
                showLoader(button);
            },
            success: function (data) {
                if(data.status==1){
                    Swal.fire({
                        type: 'success',
                        title: '{{\App\CPU\translate('hoilday_creation')}}',
                        text: data.message
                  }).then((result)=>{
                      var currentPage=1;
                      loadReasonMasater(currentPage);
                       //document.forms['reason_form']['branch_id'].value="null";
                       document.getElementById('reason').value='';
                       
                  }); 
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '{{\App\CPU\translate('hoilday_creation')}}',
                        text: data.message
                    });
                }
                
            },
            complete: function () {
                // $('#loading').addClass('d-none');
                hideLoader(button);
            },
        });
    }
    
    
    </script>
    <script>
    // JavaScript to handle day selection
    const days = document.querySelectorAll('.day');
    days.forEach(day => {
        debugger;
        day.addEventListener('click', () => {
            day.classList.toggle('selected');
           const selectedDays = document.querySelectorAll('.day input[type="checkbox"]:checked');
            if (selectedDays.length > 2) {
                Swal.fire({
                        type: 'error',
                        title: '{{\App\CPU\translate('week_off_creation')}}',
                        text: '{{\App\CPU\translate('Select Upto Three Days')}}'
                  })
                  document.querySelectorAll('.day input[type="checkbox"]:checked')=false;
                  return false;
            }
        });
    });
    
    
    
    $('#start_date, #end_date').change(function() {
        let fr = $('#start_date').val();
        let to = $('#end_date').val();
    
        // Check if start date is not empty
        if (fr != '') {
            $('#end_date').attr('required', 'required');
        }
    
        // Check if end date is not empty
        if (to != '') {
            $('#start_date').attr('required', 'required');
        }
    
        // Check if both start and end dates are selected
        if (fr != '' && to != '') {
            // Convert selected dates to Date objects for comparison
            let startDate = new Date(fr);
            let endDate = new Date(to);
    
            // Check if start date is after end date
            if (startDate > endDate) {
                $('#start_date').val('');
                $('#end_date').val('');
                toastr.error('Invalid date range!', Error, {
                    closeButton: true,
                    progressBar: true
                });
            }
    
            // Check if either start or end date is in the past
            let currentDate = new Date();
            if (startDate < currentDate || endDate < currentDate) {
                $('#start_date').val('');
                $('#end_date').val('');
                toastr.error('Please Select Future Dates!', Error, {
                    closeButton: true,
                    progressBar: true
                });
            }
        }
    });

        
    function vacation_store(){
        debugger;
        let button = "#vacationStore";
        
        var vacation_reasons = document.forms['vacation_form']['vacation_reasons'].value;
        var vacation_branch_id = document.forms['vacation_form']['vacation_branch_id'].value;
        var start_date= document.getElementById('start_date').value;
         var end_date= document.getElementById('end_date').value;
         if(start_date==''||start_date==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('vacation')}}',
                text: '{{\App\CPU\translate('please_select_the_start_date')}}'
            });
            return false;
        }
        
        if(end_date==''||end_date==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('vacation')}}',
                text: '{{\App\CPU\translate('please_select_the_end_date')}}'
            });
            return false;
        }
        if(vacation_reasons==''||vacation_reasons=="null"||vacation_reasons==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('vacation')}}',
                text: '{{\App\CPU\translate('please_select_the_reason ')}}'
            });
            return false;
        }
        
        if(vacation_branch_id==''||vacation_branch_id=="null"||vacation_branch_id==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('vacation')}}',
                text: '{{\App\CPU\translate('please_select_the_branch ')}}'
            });
            return false;
        }
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $.post({
            url: '{{route('branch.business-settings.holiday-announcement.vacation-store')}}',
            data: {
                'start_date' : start_date,
                'end_date'   : end_date,
                'reason'     : vacation_reasons,
                'branch_id'  : vacation_branch_id
            },
            beforeSend: function () {
                showLoader(button);
                //$('#loading').removeClass('d-none');
            },
            success: function (data) {
                if(data.status==1){
                    Swal.fire({
                        type: 'success',
                        title: '{{\App\CPU\translate('vacation')}}',
                        text: data.message
                  }).then((result)=>{
                      document.forms['vacation_form']['vacation_reasons'].value="null";
                      document.forms['vacation_form']['vacation_branch_id'].value="null";
                      document.getElementById('start_date').value="";
                      document.getElementById('end_date').value="";
                      $('#vacationModalCenter').modal('hide');
                      loadvacationMasater(1);
                  }); 
                } 
                if(data.status==0){
                    Swal.fire({
                        type: 'error',
                        title: '{{\App\CPU\translate('vacation')}}',
                        text: data.message
                  }).then((result)=>{
                      document.getElementById('start_date').value="";
                      document.getElementById('end_date').value="";
                      $('#vacationModalCenter').modal('show');
                      loadvacationMasater(1);
                  }); 
                } 
                
            },
            complete: function () {
                //$('#loading').addClass('d-none');
                hideLoader(button);
            },
        });
       
    }
    
        function vacation_delete(t, id) {
            debugger;
            //let url = $(t).data('url');
           
            

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to delete this',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: '{{ route("branch.business-settings.holiday-announcement.vacation-delete") }}',
                        method: 'GET',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            debugger;
                            if (data.status === 1) {
                                Swal.fire({
                                        type: 'success',
                                        title: '{{\App\CPU\translate('vacation')}}',
                                        text: data.message
                                  }).then((result)=>{
                                        
                                       loadvacationMasater(1);
                                  });
                               
                               
                            }
                        }
                    });
                }
            })
        }
        
        function week_off_delete(t, id) {
            debugger;
            //let url = $(t).data('url');
           
            

            Swal.fire({
                title: 'Are you sure?',
                text: 'Want to delete this',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                cancelButtonText: 'No',
                confirmButtonText: 'Yes',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: '{{ route("branch.business-settings.holiday-announcement.week-off-delete") }}',
                        method: 'GET',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            debugger;
                            if (data.status === 1) {
                                Swal.fire({
                                        type: 'success',
                                        title: '{{\App\CPU\translate('week_off')}}',
                                        text: data.message
                                  }).then((result)=>{
                                      
                                       loadWeeOffsMasater(1);
                                  });
                               
                               
                            }
                        }
                    });
                }
            })
        }
        
        function working_hours_store(){
        debugger;
        let button = "#workingHoursStore";
        
        
        var start_time= document.getElementById('start_time').value;
         var end_time= document.getElementById('end_time').value;
         var wh_branch_id = document.forms['working_hours_form']['wh_branch_id'].value;
         if(start_time==''||start_time==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('working_hours')}}',
                text: '{{\App\CPU\translate('please_select_the_start_time')}}'
            });
            return false;
        }
        
        if(end_time==''||end_time==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('working_hours')}}',
                text: '{{\App\CPU\translate('please_select_the_end_time')}}'
            });
            return false;
        }
        
        
        if(wh_branch_id==''||wh_branch_id=="null"||wh_branch_id==null){
            Swal.fire({
                type: 'error',
                title: '{{\App\CPU\translate('working_hours')}}',
                text: '{{\App\CPU\translate('please_select_the_branch ')}}'
            });
            return false;
        }
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $.post({
            url: '{{route('branch.business-settings.holiday-announcement.working-hours-store')}}',
            data: {
                'start_time' : start_time,
                'end_time'   : end_time,
                'branch_id'  : wh_branch_id
            },
            beforeSend: function () {
                //$('#loading').removeClass('d-none');
                showLoader(button);
            },
            success: function (data) {
                if(data.status==1){
                    Swal.fire({
                        type: 'success',
                        title: '{{\App\CPU\translate('working_hours')}}',
                        text: data.message
                  }).then((result)=>{
                      document.forms['working_hours_form']['wh_branch_id'].value="null";
                      document.getElementById('start_time').value="";
                      document.getElementById('end_time').value="";
                      $('#workinghoursModalCenter').modal('hide');
                      loadworkingHoursMasater(1);
                  }); 
                } 
                if(data.status==0){
                    Swal.fire({
                        type: 'error',
                        title: '{{\App\CPU\translate('working_hours')}}',
                        text: data.message
                  }).then((result)=>{
                      document.getElementById('start_time').value="";
                      document.getElementById('end_time').value="";
                      $('#workinghoursModalCenter').modal('show');
                      loadworkingHoursMasater(1);
                  }); 
                } 
                
            },
            complete: function () {
                //$('#loading').addClass('d-none');
                hideLoader(button);
            },
        });
       
    }
    
    function working_hours_edit(t,id,starttime,endtime,branchId){
        debugger;
       document.getElementById('whh_id').value=id;
       document.getElementById('start_time_ts').value=starttime;
       document.getElementById('end_time_ts').value=endtime;
       document.forms['working_hours_form_ts']['whh_branch_id'].value=branchId;
       $('#workinghourstestModalCenter').modal('show');
       loadworkingHoursMasater(1);
       
       
    }
    
    document.addEventListener("DOMContentLoaded", function() {
        const submitButton = document.getElementById('submitDays');
        submitButton.addEventListener('click', function() {
            const selectedDays = [];
            const days = document.querySelectorAll('.day');
    
            days.forEach(day => {
                if (day.classList.contains('selected')) {
                    selectedDays.push(day.querySelector('input').value);
                }
            });
            if(selectedDays.length<=0){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('week_off')}}',
                    text: '{{\App\CPU\translate('please_select_the_week_off ')}}'
                });
                return false;
            }
            var branch_id=document.forms['week_off_form']['week_branch_id'].value;
            if(branch_id==''||branch_id=="null"||branch_id==null){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('week_off')}}',
                    text: '{{\App\CPU\translate('please_select_the_branch ')}}'
                });
                return false;
            }
            

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $.post({
                url: '{{route('branch.business-settings.holiday-announcement.post-week-offs')}}',
                data: {
                    'branch_id' : branch_id,
                    'week_offs'   : selectedDays,
                },
                beforeSend: function () {
                    //$('#loading').removeClass('d-none');
                    showLoader(submitButton);
                },
                success: function (data) {
                    if(data.status==1){
                        Swal.fire({
                            type: 'success',
                            title: '{{\App\CPU\translate('week_off')}}',
                            text: data.message
                      }).then((result)=>{
                          
                          $('#weeklyoffModalCenter').modal('hide');
                          document.forms['week_off_form']['week_branch_id'].value="null";
                        //   document.getElementById('start_time').value="";
                        //   document.getElementById('end_time').value="";
                        //   $('#workinghoursModalCenter').modal('hide');
                        loadWeeOffsMasater(1);
                      }); 
                    } 
                    if(data.status==0){
                        Swal.fire({
                            type: 'error',
                            title: '{{\App\CPU\translate('week_off')}}',
                            text: data.message
                      }).then((result)=>{
                        //   document.getElementById('start_time').value="";
                        //   document.getElementById('end_time').value="";
                          $('#workinghoursModalCenter').modal('show');
                        //   loadworkingHoursMasater(1);
                      }); 
                    } 
                    
                },
                complete: function () {
                    //$('#loading').addClass('d-none');
                    hideLoader(submitButton);
                },
            });
    
            // Here you can send the selectedDays array to the server or perform any other actions.
        });
    });
    
    function reset_reason(){
        document.forms['reason_form']['branch_id'].value="null";
        document.getElementById('reason').value='';
    }
        
    

</script>
@endpush
