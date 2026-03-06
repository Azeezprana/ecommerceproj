 @extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('pre_booking_orders'))

@push('css')
    <link rel="stylesheet" href="{{ asset('public/assets/branch/css/custom.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"> 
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
                <i class="tio-chart-bar-4 nav-icon"></i> {{ \App\CPU\translate('PRE_BOOKING_ORDERS') }}
            </h1>
        </div>
    </div>

    <div class="row gx-2 gx-lg-3">
        <div class="col-12 mb-3 mb-lg-2">
            <div class="card">
                <div class="card-body">
                    <form name="pre_booking_orders_report_form">
                        <div class="row pl-2"> 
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
                           <div class="col-12 col-sm-3 d-flex align-items-end">
                                <div class="form-group w-100">
                                    <button type="button" class="btn btn-primary w-70 filter-btn" onclick="generate_excel()">
                                       <i class="fa fa-download"> {{ \App\CPU\translate('Export') }}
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
        
         function formatDate(date) {
            var d = new Date(date),
                month = '' + (d.getMonth() + 1),
                day = '' + d.getDate(),
                year = d.getFullYear();

            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;

            return [year, month, day].join('-');
        }

        window.onload = function () {
            var today = new Date();
            var threeMonthsAgo = new Date();
            threeMonthsAgo.setMonth(today.getMonth() - 3);

            var fromDateInput = document.getElementById("from_date");
            var toDateInput = document.getElementById("to_date");

            // Set restrictions for from_date
            fromDateInput.setAttribute("min", formatDate(threeMonthsAgo));
            fromDateInput.setAttribute("max", formatDate(today));

            // Set restrictions for to_date
            toDateInput.setAttribute("max", formatDate(today));

            // ✅ Auto-adjust to_date when from_date changes
            fromDateInput.addEventListener("change", function () {
                toDateInput.setAttribute("min", fromDateInput.value);
            });
        };
        
        
        function generate_excel(){
            debugger;
             
            var from_date= document.getElementById('from_date').value;
            var to_date= document.getElementById('to_date').value;
            
             
            if(from_date==''||from_date==null){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('pre_booking_orders_report')}}',
                    text: '{{\App\CPU\translate('please_select_the_from_date')}}'
                });
                return false;
            }
            
            if(to_date==''||to_date==null){
                Swal.fire({
                    type: 'error',
                    title: '{{\App\CPU\translate('pre_booking_orders_report')}}',
                    text: '{{\App\CPU\translate('please_select_the_end_date')}}'
                });
                return false;
            } 
            
             var url = "{{ route('branch.report.pre-booking-orders-excel') }}?from=" + from_date + "&to=" + to_date + "&type=";
             window.open(url, '_blank');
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
 
