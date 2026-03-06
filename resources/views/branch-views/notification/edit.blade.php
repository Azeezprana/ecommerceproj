@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Update Notification'))

@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/push_notification.png')}}" alt="">
                {{\App\CPU\translate('push_notification_update')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <!-- End Page Header -->
        <div class="card">
            <div class="card-body">
                <form action="{{route('branch.notification.update',[$notification['id']])}}" method="post"
                        style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                        enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="input-label" for="exampleFormControlInput1">{{\App\CPU\translate('Title')}} <span class="text-danger">*</span></label>
                                <input type="text" value="{{$notification['title']}}" name="title" class="form-control"
                                        placeholder="{{\App\CPU\translate('New notification')}}" required>
                            </div>
                            <div class="form-group mb-0">
                                <label class="input-label" for="exampleFormControlInput1">{{\App\CPU\translate('Description')}} <span class="text-danger">*</span></label>
                                <textarea name="description" class="form-control"
                                            required>{{$notification['description']}}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <center>
                                <img class="upload-img-view mt-4" 
                                    id="viewer"
                                    onerror="this.src='{{asset('public/assets/back-end/img/160x160/img2.jpg')}}'"
                                    src="{{asset('storage/app/public/notification')}}/{{$notification['image']}}"
                                        alt="image"/>
                            </center>
                            <label class="title-color">{{\App\CPU\translate('Image')}} <span class="text-danger">*</span></label>
                            <span class="text-info"> ( {{\App\CPU\translate('Ratio_1:1')}}  )</span>
                            <div class="custom-file">
                                <input type="file" name="image" id="customFileEg1" class="custom-file-input"
                                        accept="image/png, image/jpeg, .png, .jpg, .jpeg">
                                <label class="custom-file-label" for="customFileEg1">{{\App\CPU\translate('Choose file')}}</label>
                            </div>
                        </div>
                        @php
                            $isAllCustomers = $notification->customer_type === 'all';
                        @endphp
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="title-color">
                                    {{ \App\CPU\translate('Customers') }} <span class="text-danger">*</span>
                                </label>
                            
                                <div class="d-flex gap-3">
                                    <label>
                                        <input type="radio"
                                               name="customer_type"
                                               value="all"
                                               {{ $isAllCustomers ? 'checked' : '' }}>
                                        {{ \App\CPU\translate('All Customers') }}
                                    </label>
                            
                                    <label>
                                        <input type="radio"
                                               name="customer_type"
                                               value="selected"
                                               {{ !$isAllCustomers ? 'checked' : '' }}>
                                        {{ \App\CPU\translate('Selected Customers') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="customerSelectorWrapper" class="col-md-6 {{ $isAllCustomers ? 'd-none' : '' }}">
                                <div class="form-group">
                                    <label class="title-color">
                                        {{ \App\CPU\translate('Select Customer') }}
                                    </label>
                            
                                    <div class="input-group">
                                        <input type="text"
                                               id="selected_customer_names"
                                               class="form-control"
                                               placeholder="{{ \App\CPU\translate('Select Customer') }}" readonly>
                            
                                        <input type="hidden"
                                               name="customer_ids"
                                               id="selected_customer_ids"
                                               value="{{ $isAllCustomers ? '' : $notification->customer_id }}">
                            
                                        <div class="input-group-append">
                                            <button type="button"
                                                    class="btn btn--primary"
                                                    id="openCustomerPopup">
                                                <i class="tio-menu-vs-outlined"></i>
                                            </button>
                                        </div>
                                    </div>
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
                                    <option value="product" {{ $notification->resource_type == 'product' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Product') }}
                                    </option>
                                    <option value="category" {{ $notification->resource_type == 'category' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Category') }}
                                    </option>
                                    <option value="shop" {{ $notification->resource_type == 'shop' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Shop') }}
                                    </option>
                                    <option value="brand" {{ $notification->resource_type == 'brand' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Brand') }}
                                    </option>
                                    <option value="flash_deals" {{ $notification->resource_type == 'flash_deals' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Deal of the Day') }}
                                    </option>
                                    <option value="future_deal" {{ $notification->resource_type == 'future_deal' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Future Deal') }}
                                    </option>
                                    <option value="happy_hour_deals" {{ $notification->resource_type == 'happy_hour_deals' ? 'selected' : '' }}>
                                        {{ \App\CPU\translate('Happy Hour Deals') }}
                                    </option>
                                </select>
                                <div class="form-group mb-0 d--none" id="resource-product">
                                    <label class="title-color">{{ \App\CPU\translate('product') }}</label>
                                    <select class="js-example-responsive form-control w-100" name="product_id">
                                        @foreach(\App\Model\Product::active()->get() as $product)
                                            <option value="{{ $product->id }}"
                                                {{ $notification->resource_type == 'product' && $notification->resource_id == $product->id ? 'selected' : '' }}>
                                                {{ $product->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-0 d--none" id="resource-category">
                                    <label class="title-color">{{ \App\CPU\translate('category') }}</label>
                                    <select class="js-example-responsive form-control w-100" name="category_id">
                                        @foreach(\App\CPU\CategoryManager::parents() as $category)
                                            <option value="{{ $category->id }}"
                                                {{ $notification->resource_type == 'category' && $notification->resource_id == $category->id ? 'selected' : '' }}>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-0 d--none" id="resource-shop">
                                    <label class="title-color">{{ \App\CPU\translate('shop') }}</label>
                                    <select class="js-example-responsive form-control w-100" name="shop_id">
                                        @foreach(\App\Model\Shop::active()->get() as $shop)
                                            <option value="{{ $shop->id }}"
                                                {{ $notification->resource_type == 'shop' && $notification->resource_id == $shop->id ? 'selected' : '' }}>
                                                {{ $shop->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-0 d--none" id="resource-brand">
                                    <label class="title-color">{{ \App\CPU\translate('brand') }}</label>
                                    <select class="js-example-responsive form-control w-100" name="brand_id">
                                        @foreach(\App\Model\Brand::all() as $brand)
                                            <option value="{{ $brand->id }}"
                                                {{ $notification->resource_type == 'brand' && $notification->resource_id == $brand->id ? 'selected' : '' }}>
                                                {{ $brand->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        @php
                            $isScheduled = $notification->schedule_type === 'schedule'
                                           && !empty($notification->start_time);
                        @endphp
                        
                        {{-- ================= SCHEDULE NOTIFICATION ================= --}}
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="title-color">
                                    Schedule Notification <span class="text-danger">*</span>
                                </label>
                        
                                <div class="d-flex gap-4 mt-2">
                                    <label class="cursor-pointer">
                                        <input type="radio"
                                               name="schedule_type"
                                               value="now"
                                               {{ !$isScheduled ? 'checked' : '' }}>
                                        Send Now
                                    </label>
                        
                                    <label class="cursor-pointer">
                                        <input type="radio"
                                               name="schedule_type"
                                               value="schedule"
                                               {{ $isScheduled ? 'checked' : '' }}>
                                        Set Date & Time
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 {{ $isScheduled ? '' : 'd-none' }}" id="scheduleFields">

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="title-color">Start Time <span class="text-danger">*</span></label>
                                    <input type="datetime-local"
                                           name="start_time"
                                           id="start_time"
                                           class="form-control"
                                           value="{{ $notification->start_time
                                                ? \Carbon\Carbon::parse($notification->start_time)->format('Y-m-d\TH:i')
                                                : '' }}">
                                </div>
                            </div>
                        
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="title-color">End Time <span class="text-danger">*</span></label>
                                    <input type="datetime-local"
                                           name="end_time"
                                           id="end_time"
                                           class="form-control"
                                           value="{{ $notification->end_time
                                                ? \Carbon\Carbon::parse($notification->end_time)->format('Y-m-d\TH:i')
                                                : '' }}">
                                </div>
                            </div>
                            <span class="text-danger d-none" id="timeError">
                                End time must be greater than start time.
                            </span>
                        
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="title-color">
                                        Time Duration (Minutes) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="time_duration"
                                           class="form-control"
                                           value="{{ $notification->time_duration ?? '' }}"
                                           oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                                </div>
                            </div>
                        
                        </div>





                        <div class="col-12">
                            <div class="d-flex justify-content-end gap-3">
                                <button type="reset" class="btn btn-secondary">{{\App\CPU\translate('reset')}}</button>
                                <button type="submit" class="btn btn--primary">{{\App\CPU\translate('Update')}}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!-- End Table -->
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

@endsection

@push('script_2')
    <script>
        let selectedCustomerIDs = [];
        let selectedCustomerNames = [];
    
        // ===== INIT FROM BACKEND =====
        let rawCustomerIds = $('#selected_customer_ids').val();
    
        if (rawCustomerIds && rawCustomerIds !== 'all') {
            try {
                selectedCustomerIDs = JSON.parse(rawCustomerIds).map(Number);
            } catch (e) {
                selectedCustomerIDs = [];
            }
        }
        
        if (selectedCustomerIDs.length > 0) {
            fetchSelectedCustomerNames(selectedCustomerIDs);
        }
        
        function fetchSelectedCustomerNames(ids) {
            $.ajax({
                url: "{{ route('branch.notification.customers') }}",
                type: "GET",
                data: { ids: ids }, // backend should accept ?ids[]=5&ids[]=6
                success: function (res) {
                    selectedCustomerNames = res.data.map(c => `${c.f_name} ${c.l_name}`);
                    $('#selected_customer_names').val(selectedCustomerNames.join(', '));
                }
            });
        }

    
        // ===== RADIO TOGGLE =====
        $('input[name="customer_type"]').on('change', function () {
            if (this.value === 'selected') {
                $('#customerSelectorWrapper').removeClass('d-none');
            } else {
                $('#customerSelectorWrapper').addClass('d-none');
    
                selectedCustomerIDs = [];
                selectedCustomerNames = [];
    
                $('#selected_customer_ids').val('');
                $('#selected_customer_names').val('');
            }
        });
    
        // ===== OPEN MODAL =====
        $('#openCustomerPopup').on('click', function () {
            loadCustomers();
            $('#customerModal').modal('show');
        });
    
        // ===== LOAD CUSTOMERS (WITH HYDRATION) =====
        function loadCustomers(page = 1, search = '') {
            $.ajax({
                url: "{{ route('branch.notification.customers') }}",
                type: "GET",
                data: { page, search },
                success: function (res) {
    
                    let rows = '';
                    res.data.forEach(c => {
                        let checked = selectedCustomerIDs.includes(c.id);
    
                        if (checked) {
                            selectedCustomerNames.push(`${c.f_name} ${c.l_name}`);
                        }
    
                        rows += `
                            <tr>
                                <td>
                                    <input type="checkbox"
                                           class="customerCheck"
                                           data-id="${c.id}"
                                           data-name="${c.f_name} ${c.l_name}"
                                           ${checked ? 'checked' : ''}>
                                </td>
                                <td>${c.id}</td>
                                <td>${c.f_name} ${c.l_name}</td>
                                <td>${c.phone ?? '-'}</td>
                            </tr>`;
                    });
    
                    $('#customerTableBody').html(rows);
    
                    $('#selected_customer_names').val(
                        selectedCustomerNames.join(', ')
                    );
    
                    // Pagination
                    $('#customerTableBody').append(`
                        <tr>
                            <td colspan="4" class="text-center">
                                <button class="btn btn-secondary mr-2"
                                    ${res.prev_page_url ? '' : 'disabled'}
                                    onclick="loadCustomers(${res.current_page - 1}, $('#customerSearch').val())">
                                    Prev
                                </button>
                                <button class="btn btn-secondary"
                                    ${res.next_page_url ? '' : 'disabled'}
                                    onclick="loadCustomers(${res.current_page + 1}, $('#customerSearch').val())">
                                    Next
                                </button>
                            </td>
                        </tr>
                    `);
                }
            });
        }
    
        // ===== SEARCH =====
        $('#customerSearch').on('keyup', function () {
            loadCustomers(1, $(this).val());
        });
    
        // ===== CHECKBOX CHANGE =====
        $(document).on('change', '.customerCheck', function () {
            let id = Number($(this).data('id'));
            let name = $(this).data('name');
        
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

    
        // ===== SAVE SELECTION =====
        $('#saveCustomerSelection').on('click', function () {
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
        
        function display_data(type) {
            $('#resource-product, #resource-category, #resource-shop, #resource-brand')
                .addClass('d--none');
        
            if (type === 'product') $('#resource-product').removeClass('d--none');
            if (type === 'category') $('#resource-category').removeClass('d--none');
            if (type === 'shop') $('#resource-shop').removeClass('d--none');
            if (type === 'brand') $('#resource-brand').removeClass('d--none');
        }
        
        // 🔥 IMPORTANT: run on page load for EDIT
        $(document).ready(function () {
            let existingType = "{{ $notification->resource_type }}";
            display_data(existingType);
        });
        
        $('input[name="schedule_type"]').on('change', function () {
            if (this.value === 'schedule') {
                $('#scheduleFields').removeClass('d-none');
            } else {
                $('#scheduleFields').addClass('d-none');
    
                // Clear values when switching back to Send Now
                $('input[name="start_time"]').val('');
                $('input[name="end_time"]').val('');
                $('input[name="time_duration"]').val('');
            }
        });
        
        $('form').on('submit', function (e) {
            let customerType = $('input[name="customer_type"]:checked').val();
        
            if (customerType === 'selected') {
                if (selectedCustomerIDs.length === 0) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Customer Required',
                        text: 'Please select at least one customer.',
                        confirmButtonText: 'OK'
                    });
        
                    // make sure selector is visible
                    $('#customerSelectorWrapper').removeClass('d-none');
        
                    return false;
                }
            }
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


        
        function resetViewer() {
            $('#viewer').attr('src', '{{ asset('public/assets/branch/img/900x400/img1.jpg') }}').show();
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
    </script>
@endpush