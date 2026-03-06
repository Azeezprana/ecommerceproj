 @extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('media_sales_report'))

@push('css')
    <link rel="stylesheet" href="{{ asset('public/assets/branch/css/custom.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .check--item-wrapper {
            display: flex;
            flex-wrap: wrap;
            margin: 30px -5px -30px -10px;
        }
        .check-item {
            width: 50%;
            max-width: 248px;
            padding: 0 5px 30px;
        }
        .form--check {
            padding-inline-start: 30px !important;
            cursor: pointer;
            margin-bottom: 0;
            position: relative;
        }
        .form-check-input {
            cursor: pointer;
        }
        .filter-btn {
            margin-top: 1.9rem !important;
            width: 100%;
        }
        .select2-container--default .select2-selection--multiple {
            border-color: #e7eaf3;
            padding: 0 .875rem;
            max-height: 10px !important;
        }
    </style>
@endpush

 @section('content')
<div class="content container-fluid">
    <div class="row align-items-center mb-3">
        <div class="col-sm mb-2 mb-sm-0">
            <h1 class="page-header-title d-flex align-items-center g-2px text-capitalize">
                <i class="tio-chart-bar-4 nav-icon"></i> {{ \App\CPU\translate('media_sales_report') }}
            </h1>
        </div>
    </div>

    <div class="row gx-2 gx-lg-3">
        <div class="col-12 mb-3 mb-lg-2">
            <div class="card">
                <div class="card-body">
                    <form name="media_sales_report_form">
                        <div class="row pl-2">
                            <div class="col-6 col-sm-3" hidden>
                                <div class="form-group">
                                    <label class="input-label" for="report_type">
                                        {{ \App\CPU\translate('report_type') }}
                                        <span class="text-danger">*</span>
                                    </label>
                                    <select name="report_type" id="report_type" onchange="change_report_type()" class="form-control js-select2-custom">
                                        <option value="user_wise">{{ \App\CPU\translate('user_wise') }}</option>
                                        <option value="order_wise">{{ \App\CPU\translate('order_wise') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-6 col-sm-3" id="subtype_show" hidden>
                                <div class="form-group">
                                    <label class="input-label" for="sub_type">
                                        {{ \App\CPU\translate('Select Sub Type') }}
                                        <span class="text-danger">*</span>
                                    </label>
                                    <select name="sub_type[]" id="sub_type" class="form-control js-select2-custom multiple" multiple>
                                        {{-- Options will be populated dynamically --}}
                                    </select>
                                </div>
                            </div>
                            
                            @php
                                $today = date('Y-m-d');
                            @endphp
                            
                            <div class="col-6 col-sm-3">
                                <div class="form-group">
                                    <label class="input-label">{{ \App\CPU\translate('from_date') }} <span class="input-label-secondary text-danger">*</span></label>
                                    <input type="date" name="from" id="from_date" class="form-control" max="{{ $today }}">
                                </div>
                            </div>
                            <div class="col-6 col-sm-3">
                                <div class="form-group">
                                    <label class="input-label">{{ \App\CPU\translate('to_date') }} <span class="input-label-secondary text-danger">*</span></label>
                                    <input type="date" name="to" id="to_date" class="form-control" max="{{ $today }}">
                                </div>
                            </div>

                            <!-- <div class="col-6 col-sm-3">-->
                            <!--    <div class="form-group">-->
                            <!--        <label class="input-label">{{\App\CPU\translate('from_date')}} <span-->
                            <!--                class="input-label-secondary text-danger">*</span></label>-->
                            <!--        <input type="date" name="from" value="from" id="from_date" class="form-control">-->
                            <!--    </div>-->
                            <!--</div>-->
                            <!--<div class="col-6 col-sm-3">-->
                            <!--    <div class="form-group">-->
                            <!--        <label class="input-label">{{\App\CPU\translate('to_date')}} <span-->
                            <!--                class="input-label-secondary text-danger">*</span></label>-->
                            <!--        <input type="date" value="to" name="to" id="to_date" class="form-control">-->
                            <!--    </div>-->
                            <!--</div>-->
                        </div>

                        <div class="row justify-content-end">
                            <div class="col-6 col-sm-2" hidden>
                                <div class="form-group">
                                    <button type="button" class="btn btn-primary filter-btn" onclick="generate_pdf()">
                                        {{ \App\CPU\translate('generate_PDF') }}
                                    </button>
                                </div>
                            </div>
                            <div class="col-6 col-sm-2">
                                <div class="form-group">
                                    <button type="button" class="btn btn-primary filter-btn" onclick="generate_excel()">
                                        {{ \App\CPU\translate('generate_Excel') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div> {{-- card-body --}}
            </div> {{-- card --}}
        </div>
    </div>
</div>
@endsection

@push('script_2')
    <script src={{ asset('public/assets/branch/js/global.js') }}></script>
    <script>
        $('#from_date,#to_date').change(function () {
            let fr = $('#from_date').val();
            let to = $('#to_date').val();
            if(fr != ''){
                $('#to_date').attr('required','required');
            }
            if(to != ''){
                $('#from_date').attr('required','required');
            }
            if (fr != '' && to != '') {
                if (fr > to) {
                    $('#from_date').val('');
                    $('#to_date').val('');
                    toastr.error('Invalid date range!', Error, {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            }

        })
        
        
      
        
        function generate_excel(){
            debugger;
            var report_type=document.forms['media_sales_report_form']['report_type'].value;
            var sub_type=document.forms['media_sales_report_form']['sub_type'].value;
            var from_date= document.getElementById('from_date').value;
            var to_date= document.getElementById('to_date').value;
            
             
            if(from_date==''||from_date==null){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('media_sales_report')}}',
                    text: '{{\App\CPU\translate('please_select_the_from_date')}}'
                });
                return false;
            }
            
            if(to_date==''||to_date==null){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('media_sales_report')}}',
                    text: '{{\App\CPU\translate('please_select_the_end_date')}}'
                });
                return false;
            }
            var selectedValues = Array.from(document.getElementById('sub_type').selectedOptions)
                                      .map(option => option.value);
             var url = "{{ route('branch.report.media-sales-generate-excel') }}?from=" + from_date + "&to=" + to_date + "&type=" + report_type + "&sub_type=" + selectedValues;
             window.open(url, '_blank');
        }
        
        
        
        
        
        
        
       
    </script>
    <script>
        var currentPage = 1; // Initial page number
        var totalPages = 0; // Total number of pages
        
        // Function to load GRN data for the specified page
        function loadUserMasters(page) {
            debugger;
            
        }
        
       
    </script>
    <script>
    // JavaScript code to handle the change event of the report type dropdown
    $(document).ready(function() {
        loadUserMasters(1);
        $('#report_type').change(function() {
            change_report_type();
        });
    });

    // Function to change the visibility of the Sub Type select element based on the selected report type
    function change_report_type() {
        debugger;
        const value = $('#report_type').val();
        if (value == "user_wise") {
            loadUserMasters(1);
            $('#subtype_show').show(); // Show the Sub Type select element
            $('#sub_type').prop('disabled', false); // Enable the Sub Type select element
            // Add your logic here for user_wise option
        } else if (value == "order_wise") {
            $('#subtype_show').hide(); // Hide the Sub Type select element
            $('#sub_type').prop('disabled', true); // Disable the Sub Type select element
            // Add your logic here for order_wise option
        }
    }
</script>


<script>
    const fromDate = document.getElementById('from_date');
    const toDate = document.getElementById('to_date');

   function validateDates() {
    const from = new Date(fromDate.value);
    const to = new Date(toDate.value);
    const today = new Date();
    today.setHours(0, 0, 0, 0); // normalize time

    // if (from > today || to > today) {
    //     Swal.fire({
    //         icon: 'warning',
    //         title: 'Invalid Date',
    //         text: 'Dates should not be after today.',
    //     });
    //     return false;
    // }

    if (fromDate.value && toDate.value) {
        if (from > to) {
            Swal.fire({
                icon: 'error',
                title: 'Date Error',
                text: 'From Date cannot be greater than To Date.',
            });
            return false;
        }

        if (to < from) {
            Swal.fire({
                icon: 'error',
                title: 'Date Error',
                text: 'To Date cannot be less than From Date.',
            });
            return false;
        }
    }

    return true;
}


    fromDate.addEventListener('change', validateDates);
    toDate.addEventListener('change', validateDates);
</script>

    
   
@endpush
 
