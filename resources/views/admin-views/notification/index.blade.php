@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Add new notification'))

@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/push_notification.png')}}" alt="">
                {{\App\CPU\translate('push_notification')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- End Page Header -->
        <div class="row gx-2 gx-lg-3">
            <div class="col-sm-12 col-lg-12 mb-3 mb-lg-2">
                <div class="card">
                    <div class="card-body">
                        <form action="{{route('admin.notification.store')}}" method="post"
                              style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                              enctype="multipart/form-data">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="title-color text-capitalize"
                                               for="exampleFormControlInput1">{{\App\CPU\translate('Title')}} <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="form-control" maxlength="150"
                                               placeholder="{{\App\CPU\translate('New notification')}}"
                                               required>
                                    </div>
                                    <div class="form-group">
                                        <label class="title-color text-capitalize"
                                               for="exampleFormControlInput1">{{\App\CPU\translate('Description')}} <span class="text-danger">*</span></label>
                                        <textarea name="description" maxlength="150" class="form-control" required></textarea>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <center>
                                            <img class="upload-img-view mb-4" id="viewer"
                                                 onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                                 src="{{asset('public/assets/admin/img/900x400/img1.jpg')}}"
                                                 alt="image"/>
                                        </center>
                                        <label
                                            class="title-color text-capitalize">{{\App\CPU\translate('Image')}} <span class="text-danger">*</span></label>
                                        <span class="text-info">({{\App\CPU\translate('Ratio_1:1')}})</span>
                                        <div class="custom-file text-left">
                                            <input type="file" name="image" id="customFileEg1" class="custom-file-input"
                                                   accept="image/png, image/jpeg, .png, .jpg, .jpeg" required>
                                            <label class="custom-file-label"
                                                   for="customFileEg1">{{\App\CPU\translate('Choose file')}}</label>
                                        </div>
                                    </div>
                                </div>
                                {{-- ================= CUSTOMER SELECTION ================= --}}
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="title-color">
                                            {{ \App\CPU\translate('Select Customer') }}
                                            <span class="text-danger">*</span>
                                        </label>
                                
                                        <div class="d-flex gap-4 mt-2">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="customer_type" value="all" checked>
                                                {{ \App\CPU\translate('All Customers') }}
                                            </label>
                                
                                            <label class="cursor-pointer">
                                                <input type="radio" name="customer_type" value="selected">
                                                {{ \App\CPU\translate('Selected Customers') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                {{-- Selected Customer Selector --}}
                                <div class="col-md-6 d-none" id="selectedCustomerBox">
                                    <div class="form-group">
                                        <label class="title-color">
                                            {{ \App\CPU\translate('Select Customer') }}
                                            <span class="text-danger">*</span>
                                        </label>
                                
                                        <div class="input-group">
                                            <input type="text" id="selected_customer_names" class="form-control"
                                                   placeholder="{{ \App\CPU\translate('Select Customer') }}" readonly>
                                
                                            <input type="hidden" name="customer_ids" id="selected_customer_ids">
                                
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn--primary" id="openCustomerPopup">
                                                    <i class="tio-menu-vs-outlined"></i>
                                                </button>
                                            </div>
                                        </div>
                                
                                        <small class="text-danger d-none" id="customerError">
                                            {{ \App\CPU\translate('Customer selection is required') }}
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" id="resource-type">
                                        <label for="resource_id"
                                               class="title-color text-capitalize">{{\App\CPU\translate('resource_type')}}</label>
                                        <select onchange="display_data(this.value)"
                                                class="js-example-responsive form-control w-100"
                                                name="resource_type">
                                            <option value="">{{ \App\CPU\translate('Select an Option')}}</option>
                                            <option value="product">{{ \App\CPU\translate('Product')}}</option>
                                            <option value="category">{{ \App\CPU\translate('Category')}}</option>
                                            <option value="shop">{{ \App\CPU\translate('Shop')}}</option>
                                            <option value="brand">{{ \App\CPU\translate('Brand')}}</option>
                                            <option value="flash_deals">{{ \App\CPU\translate('Deal of the Day')}}</option>
                                            <option value="future_deal">{{ \App\CPU\translate('Future Deal')}}</option>
                                            <option value="happy_hour_deals">{{ \App\CPU\translate('Happy Hour Deals')}}</option>
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-product">
                                        <label for="product_id"
                                               class="title-color text-capitalize">{{\App\CPU\translate('product')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="product_id">
                                            @foreach(\App\Model\Product::active()->get() as $product)
                                                <option value="{{$product['id']}}">{{$product['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-category">
                                        <label for="name"
                                               class="title-color text-capitalize">{{\App\CPU\translate('category')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="category_id">
                                            @foreach(\App\CPU\CategoryManager::parents() as $category)
                                                <option value="{{$category['id']}}">{{$category['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-shop">
                                        <label for="shop_id" class="title-color">{{\App\CPU\translate('shop')}}</label>
                                        <select class="w-100 js-example-responsive form-control" name="shop_id">
                                            @foreach(\App\Model\Shop::active()->get() as $shop)
                                                <option value="{{$shop['id']}}">{{$shop['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group mb-0 d--none" id="resource-brand">
                                        <label for="brand_id"
                                               class="title-color text-capitalize">{{\App\CPU\translate('brand')}}</label>
                                        <select class="js-example-responsive form-control w-100"
                                                name="brand_id">
                                            @foreach(\App\Model\Brand::all() as $brand)
                                                <option value="{{$brand['id']}}">{{$brand['name']}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                {{-- ================= SCHEDULE NOTIFICATION ================= --}}
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="title-color">
                                            {{ \App\CPU\translate('Schedule Notification') }}
                                            <span class="text-danger">*</span>
                                        </label>
                                
                                        <div class="d-flex gap-4 mt-2">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="schedule_type" value="now" checked>
                                                {{ \App\CPU\translate('Send Now') }}
                                            </label>
                                
                                            <label class="cursor-pointer">
                                                <input type="radio" name="schedule_type" value="schedule">
                                                {{ \App\CPU\translate('Set Date & Time') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-3 d-none" id="scheduleFields">

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="start_time" class="title-color text-capitalize">
                                                {{ \App\CPU\translate('start_time') }} <span class="text-danger">*</span>
                                            </label>
                                            <input type="datetime-local" id="start_time" name="start_time" class="form-control">
                                        </div>
                                    </div>
                                
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="end_time" class="title-color text-capitalize">
                                                {{ \App\CPU\translate('end_time') }} <span class="text-danger">*</span>
                                            </label>
                                            <input type="datetime-local" id="end_time" name="end_time" class="form-control">
                                        </div>
                                        <span class="text-danger d-none" id="timeError">
                                            End time must be greater than start time.
                                        </span>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="title-color">
                                                {{ \App\CPU\translate('Time Duration (In Minutes)') }}
                                                <span class="text-danger">*</span>
                                            </label>
                                            <input type="text"
                                                   name="time_duration"
                                                   class="form-control"
                                                   placeholder="Ex: 5"
                                                   maxlength="3"
                                                   oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-3">
                                <!--<button type="reset" class="btn btn-secondary">{{\App\CPU\translate('reset')}} </button>-->
                                <button type="reset" class="btn btn-secondary" id="resetBtn">
                                    {{ \App\CPU\translate('reset') }}
                                </button>
                                <button type="submit" class="btn btn--primary">{{\App\CPU\translate('Send')}}  {{\App\CPU\translate('Notification')}}  </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            {{-- ================= CUSTOMER MODAL ================= --}}
            <div class="modal" id="customerModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
            
                        <div class="modal-header">
                            <h5 class="modal-title">{{ \App\CPU\translate('Customer List') }}</h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
            
                        <div class="modal-body">
            
                            <input type="text" id="customerSearch"
                                   class="form-control mb-3"
                                   placeholder="{{ \App\CPU\translate('Search customer...') }}">
            
                            <table class="table table-bordered">
                                <thead class="thead-light">
                                <tr>
                                    <th></th>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                </tr>
                                </thead>
            
                                <tbody id="customerTableBody">
                                    {{-- AJAX --}}
                                </tbody>
                            </table>
            
                            <button class="btn btn--primary w-100" id="saveCustomerSelection">
                                {{ \App\CPU\translate('Select Customers') }}
                            </button>
            
                        </div>
                    </div>
                </div>
            </div>


            <div class="col-sm-12 col-lg-12 mb-3 mb-lg-2">
                <div class="card">
                    <div class="px-3 py-4">
                        <div class="row align-items-center">
                            <div class="col-sm-4 col-md-6 col-lg-8 mb-2 mb-sm-0">
                                <h5 class="mb-0 text-capitalize d-flex align-items-center gap-2">
                                    {{ \App\CPU\translate('push_notification_table')}}
                                    <span
                                        class="badge badge-soft-dark radius-50 fz-12 ml-1">{{ $notifications->total() }}</span>
                                </h5>
                            </div>
                            <div class="col-sm-8 col-md-6 col-lg-4">
                                <form action="{{ url()->current() }}" method="GET">
                                    <div class="input-group input-group-merge input-group-custom">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text">
                                                <i class="tio-search"></i>
                                            </div>
                                        </div>
                                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                                               placeholder="{{\App\CPU\translate('Search by Title')}}"
                                               aria-label="Search orders" value="{{ $search }}" required>
                                        <button type="submit"
                                                class="btn btn--primary">{{\App\CPU\translate('search')}}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive datatable-custom">
                        <table style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                               class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                            <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th>{{\App\CPU\translate('SL')}} </th>
                                <th>{{\App\CPU\translate('Title')}} </th>
                                <th>{{\App\CPU\translate('Description')}} </th>
                                <th>{{\App\CPU\translate('Time_Slot')}} </th>
                                <th>{{\App\CPU\translate('Time_Duration')}} </th>
                                <th>{{\App\CPU\translate('Image')}} </th>
                                <th>{{\App\CPU\translate('notification_count')}} </th>
                                <th>{{\App\CPU\translate('Status')}} </th>
                                <th>{{\App\CPU\translate('Resend')}} </th>
                                <th class="text-center">{{\App\CPU\translate('Action')}} </th>
                            </tr>

                            </thead>

                            <tbody>
                            @foreach($notifications as $key=>$notification)
                                <tr>
                                    <td>{{$notifications->firstItem()+ $key}}</td>
                                    <td>
                                        <span class="d-block">
                                            {{\Illuminate\Support\Str::limit($notification['title'],30)}}
                                        </span>
                                    </td>
                                    <td>
                                        {{\Illuminate\Support\Str::limit($notification['description'],40)}}
                                    </td>
                                    <td>
                                        @if($notification['schedule_type'] === 'schedule' && $notification['start_time'])
                                            <div>{{ \Carbon\Carbon::parse($notification['start_time'])->format('d M Y h:i A') }}</div>
                                            <div>{{ \Carbon\Carbon::parse($notification['end_time'])->format('d M Y h:i A') }}</div>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        {{ $notification['time_duration'] ?? '' }}
                                    </td>
                                    <td>
                                        <img class="min-w-75" width="75" height="75"
                                             onerror="this.src='{{asset('public/assets/back-end/img/160x160/img2.jpg')}}'"
                                             src="{{asset('storage/app/public/notification')}}/{{$notification['image']}}">
                                    </td>
                                    <td id="count-{{$notification->id}}">{{ $notification['notification_count'] }}</td>
                                    <td>
                                        <label class="switcher">
                                            <input type="checkbox" class="status switcher_input"
                                                   id="{{$notification['id']}}" {{$notification->status == 1?'checked':''}}>
                                            <span class="switcher_control"></span>
                                        </label>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0)" class="btn btn-outline-success square-btn btn-sm"
                                           onclick="resendNotification(this)" data-id="{{ $notification->id }}">
                                            <i class="tio-refresh"></i>
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a class="btn btn-outline--primary btn-sm edit square-btn"
                                               title="{{\App\CPU\translate('Edit')}}"
                                               href="{{route('admin.notification.edit',[$notification['id']])}}">
                                                <i class="tio-edit"></i>
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm delete"
                                               title="{{\App\CPU\translate('Delete')}}"
                                               href="javascript:"
                                               id="{{$notification['id']}}')">
                                                <i class="tio-delete"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        <table class="mt-4">
                            <tfoot>
                            {!! $notifications->links() !!}
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            <!-- End Table -->
        </div>
    </div>

@endsection

@push('script_2')
    <script>
        
        $('#resetBtn').on('click', function (e) {
            e.preventDefault();   // stop default reset
            location.reload();   // full clean state
        });

        
        let selectedCustomerIDs = [];
        let selectedCustomerNames = [];

        // Toggle radio
        $('input[name="customer_type"]').change(function () {
            if ($(this).val() === 'selected') {
                $('#selectedCustomerBox').removeClass('d-none');
            } else {
                $('#selectedCustomerBox').addClass('d-none');
                selectedCustomerIDs = [];
                selectedCustomerNames = [];
                $('#selected_customer_ids').val('');
                $('#selected_customer_names').val('');
            }
        });
        
        // Open popup
        $('#openCustomerPopup').click(function () {
            loadCustomers();
            $('#customerModal').modal('show');
        });
        
        function loadCustomers(page = 1, search = '') {
            $.ajax({
                url: "{{ route('admin.notification.customers') }}",
                type: "GET",
                data: { page, search },
        
                success: function (res) {
        
                    let rows = "";
        
                    res.data.forEach(c => {
                        let checked = selectedCustomerIDs.includes(c.id) ? "checked" : "";
        
                        rows += `
                            <tr>
                                <td>
                                    <input type="checkbox" class="customerCheck"
                                           data-id="${c.id}"
                                           data-name="${c.f_name} ${c.l_name}"
                                           ${checked}>
                                </td>
                                <td>${c.id}</td>
                                <td>${c.f_name} ${c.l_name}</td>
                                <td>${c.phone ?? '-'}</td>
                            </tr>`;
                    });
        
                    // Pagination buttons (same pattern as product popup)
                    let pagination = `
                        <div class="d-flex justify-content-between mt-3">
                            <button class="btn btn-secondary"
                                ${res.prev_page_url ? "" : "disabled"}
                                onclick="loadCustomers(${res.current_page - 1}, $('#customerSearch').val())">
                                Prev
                            </button>
        
                            <button class="btn btn-secondary"
                                ${res.next_page_url ? "" : "disabled"}
                                onclick="loadCustomers(${res.current_page + 1}, $('#customerSearch').val())">
                                Next
                            </button>
                        </div>
                    `;
        
                    $("#customerTableBody").html(rows);
                    $("#customerTableBody").append(`
                        <tr>
                            <td colspan="4">${pagination}</td>
                        </tr>
                    `);
                }
            });
        }
        
        // Search
        $("#customerSearch").keyup(function () {
            loadCustomers(1, $(this).val());
        });
        
        $('input[name="schedule_type"]').change(function () {
            if ($(this).val() === 'schedule') {
                $('#scheduleFields').removeClass('d-none');
            } else {
                $('#scheduleFields').addClass('d-none');
        
                // Clear values when switching back to Send Now
                $('input[name="start_time"]').val('');
                $('input[name="end_time"]').val('');
                $('input[name="time_duration"]').val('');
            }
        });
        
        function display_data(data) {

            $('#resource-product').hide()
            $('#resource-brand').hide()
            $('#resource-category').hide()
            $('#resource-shop').hide()

            if (data === 'product') {
                $('#resource-product').show()
            } else if (data === 'brand') {
                $('#resource-brand').show()
            } else if (data === 'category') {
                $('#resource-category').show()
            } else if (data === 'shop') {
                $('#resource-shop').show()
            }
        }
        
        $(document).on('change', '.customerCheck', function () {
            let id = $(this).data('id');
            let name = $(this).data('name');
            
            if (selectedCustomerIDs.length >= 50) {
                this.checked = false;
    
                Swal.fire(
                    'Limit reached',
                    `You can select up to 50 customers only.`,
                    'warning'
                );
    
                return;
            }
        
            if (this.checked) {
                if (!selectedCustomerIDs.includes(id)) {
                    selectedCustomerIDs.push(id);
                    selectedCustomerNames.push(name);
                }
            } else {
                selectedCustomerIDs = selectedCustomerIDs.filter(v => v !== id);
                selectedCustomerNames = selectedCustomerNames.filter(v => v !== name);
            }
        });
        
        $('#saveCustomerSelection').click(function () {
            if (selectedCustomerIDs.length === 0) {
                Swal.fire('No customers selected', 'Please select at least one customer.', 'warning');
                return;
            }
        
            if (selectedCustomerIDs.length > 50) {
                Swal.fire(
                    'Limit exceeded',
                    `You can select up to 50 customers only. You selected ${selectedCustomerIDs.length}.`,
                    'warning'
                );
                return;
            }
            $('#selected_customer_ids').val(JSON.stringify(selectedCustomerIDs));
            $('#selected_customer_names').val(selectedCustomerNames.join(', '));
            $('#customerModal').modal('hide');
        });
        
        document.addEventListener("DOMContentLoaded", function () {
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');
            const errorElement = document.getElementById('timeError');
            const form = document.querySelector('form'); // 👈 only one form
        
            function getNowLocalISO() {
                const now = new Date();
                now.setSeconds(0);
                now.setMilliseconds(0);
                return now.toISOString().slice(0, 16);
            }
        
            const now = getNowLocalISO();
            startTimeInput.min = now;
            endTimeInput.min = now;
        
            function validateTime(event = null) {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;
        
                if (!startTime || !endTime) {
                    errorElement.classList.add('d-none');
                    return true;
                }
        
                const startDate = new Date(startTime);
                const endDate = new Date(endTime);
        
                // ❌ End must be strictly greater than start
                if (endDate <= startDate) {
                    errorElement.classList.remove('d-none');
                    if (event) event.preventDefault();
                    return false;
                }
        
                // ✅ Valid
                errorElement.classList.add('d-none');
                return true;
            }
        
            startTimeInput.addEventListener('change', function () {
                if (!startTimeInput.value) return;
        
                const startDate = new Date(startTimeInput.value);
                const now = new Date();
        
                const minEndDate = new Date(Math.max(startDate.getTime(), now.getTime()));
                minEndDate.setSeconds(0, 0);
                endTimeInput.min = minEndDate.toISOString().slice(0, 16);
        
                validateTime(); // revalidate to clear error
            });
        
            endTimeInput.addEventListener('change', validateTime);
        
            // 🚫 Block submit if invalid
            form.addEventListener('submit', function (e) {
                if (!validateTime(e)) {
                    e.preventDefault();
                }
            });
        });

        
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
                url: "{{route('admin.notification.status')}}",
                method: 'POST',
                data: {
                    id: id,
                    status: status
                },
                success: function () {
                    toastr.success('{{\App\CPU\translate('Status updated successfully')}}');
                    location.reload();
                }
            });
        });
        $(document).on('click', '.delete', function () {
            var id = $(this).attr("id");
            Swal.fire({
                title: '{{\App\CPU\translate('Are you sure delete this')}} ?',
                text: "{{\App\CPU\translate('You will not be able to revert this')}}!",
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{\App\CPU\translate('Yes')}}, {{\App\CPU\translate('delete it')}}!',
                type: 'warning',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "{{route('admin.notification.delete')}}",
                        method: 'POST',
                        data: {id: id},
                        success: function () {
                            toastr.success('{{\App\CPU\translate('notification deleted successfully')}}');
                            location.reload();
                        }
                    });
                }
            })
        });
    </script>

    <script>
        // function readURL(input) {
        //     if (input.files && input.files[0]) {
        //         var reader = new FileReader();

        //         reader.onload = function (e) {
        //             $('#viewer').attr('src', e.target.result);
        //         }

        //         reader.readAsDataURL(input.files[0]);
        //     }
        // }
      
        function resetViewer() {
            $('#viewer').attr('src', '{{ asset('public/assets/admin/img/900x400/img1.jpg') }}').show();
        }
        
        function readURL(input) {
            const file = input.files[0];
            if (!file) return;
        
            // 1) File size check (2MB)
            const maxSize = 2 * 1024 * 1024; // 2MB
            if (file.size > maxSize) {
                Swal.fire('Image size must not exceed 2 MB.', 'warning');
                input.value = '';
                resetViewer();
                return;
            }
        
            // 2) File type check
            const allowedTypes = ['image/jpeg', 'image/png'];
            if (!allowedTypes.includes(file.type)) {
                Swal.fire('Invalid file format. Please upload a JPG or PNG image.', 'warning');
                input.value = '';
                resetViewer();
                return;
            }
        
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = new Image();
                img.onload = function () {
                    if (img.width !== img.height) {
                        Swal.fire('Please upload an image with a 1:1 aspect ratio', 'warning');
                        input.value = '';
                        resetViewer();
                        return;
                    }
        
                    // Preview
                    $('#viewer').attr('src', e.target.result).show();
                };
                img.src = e.target.result;
            };
        
            reader.readAsDataURL(file);
        }


        $("#customFileEg1").change(function () {
            readURL(this);
        });

        function resendNotification(t) {
            let id = $(t).data('id');

            Swal.fire({
                title: '{{\App\CPU\translate("Are_you_sure?")}}',
                text: '{{\App\CPU\translate('Resend_notification')}}',
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#161853',
                cancelButtonText: '{{\App\CPU\translate("No")}}',
                confirmButtonText: '{{\App\CPU\translate("Yes")}}',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajax({
                        url: '{{ route("admin.notification.resend-notification") }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id: id
                        },
                        beforeSend: function () {
                            $('#loading').show();
                        },
                        success: function (res) {
                            let toasterMessage = res.success ? toastr.success : toastr.info;

                            toasterMessage(res.message, {
                                CloseButton: true,
                                ProgressBar: true
                            });
                            $('#count-' + id).text(parseInt($('#count-' + id).text()) + 1);
                        },
                        complete: function () {
                            $('#loading').hide();
                        }
                    });
                }
            })
        }
    </script>
    <script>
      $(document).ready(function () {
    
        const $form = $('form[action="{{ route('admin.notification.store') }}"]');
    
        $form.on('submit', function (e) {
    
          const title = ($('input[name="title"]').val() || '').trim();
          const description = ($('textarea[name="description"]').val() || '').trim();
          const customerType = $('input[name="customer_type"]:checked').val();
          const scheduleType = $('input[name="schedule_type"]:checked').val();
    
          // Image required check
          const imageInput = document.getElementById('customFileEg1');
          const hasImage = imageInput && imageInput.files && imageInput.files.length > 0;
    
          // ✅ Title
          if (!title) {
            e.preventDefault();
            Swal.fire('Validation Error', 'Title is required.', 'warning');
            $('input[name="title"]').focus();
            return false;
          }
          if (title.length > 150) {
            e.preventDefault();
            Swal.fire('Validation Error', 'Title must be maximum 150 characters.', 'warning');
            $('input[name="title"]').focus();
            return false;
          }
    
          // ✅ Description
          if (!description) {
            e.preventDefault();
            Swal.fire('Validation Error', 'Description is required.', 'warning');
            $('textarea[name="description"]').focus();
            return false;
          }
          if (description.length > 150) {
            e.preventDefault();
            Swal.fire('Validation Error', 'Description must be maximum 150 characters.', 'warning');
            $('textarea[name="description"]').focus();
            return false;
          }
    
          // ✅ Image required
          if (!hasImage) {
            e.preventDefault();
            Swal.fire('Validation Error', 'Please upload the image before submitting.', 'warning');
            return false;
          }
    
          // ✅ Selected customer validation
          if (customerType === 'selected') {
            const idsRaw = ($('#selected_customer_ids').val() || '').trim();
    
            let ids = [];
            try { ids = idsRaw ? JSON.parse(idsRaw) : []; } catch (err) { ids = []; }
    
            if (!ids.length) {
              e.preventDefault();
              Swal.fire('Validation Error', 'Please select at least one customer.', 'warning');
              $('#openCustomerPopup').focus();
              return false;
            }
    
            if (ids.length > 50) {
              e.preventDefault();
              Swal.fire('Limit reached', 'You can select up to 50 customers only.', 'warning');
              return false;
            }
          }
    
          // ✅ Schedule validation
          if (scheduleType === 'schedule') {
            const startTime = ($('#start_time').val() || '').trim();
            const endTime = ($('#end_time').val() || '').trim();
            const durationRaw = ($('input[name="time_duration"]').val() || '').trim();
    
            if (!startTime) {
              e.preventDefault();
              Swal.fire('Validation Error', 'Start time is required.', 'warning');
              $('#start_time').focus();
              return false;
            }
    
            if (!endTime) {
              e.preventDefault();
              Swal.fire('Validation Error', 'End time is required.', 'warning');
              $('#end_time').focus();
              return false;
            }
    
            const startDate = new Date(startTime);
            const endDate = new Date(endTime);
    
            if (endDate <= startDate) {
              e.preventDefault();
              Swal.fire('Validation Error', 'End time must be greater than start time.', 'warning');
              $('#end_time').focus();
              return false;
            }
    
            if (!durationRaw) {
              e.preventDefault();
              Swal.fire('Validation Error', 'Time duration is required.', 'warning');
              $('input[name="time_duration"]').focus();
              return false;
            }
    
            const duration = Number(durationRaw);
            if (!Number.isFinite(duration) || duration <= 0) {
              e.preventDefault();
              Swal.fire('Validation Error', 'Time duration must be a number greater than 0.', 'warning');
              $('input[name="time_duration"]').focus();
              return false;
            }
          }
    
          // ✅ ok submit
          return true;
        });
    
      });
    </script>

@endpush
