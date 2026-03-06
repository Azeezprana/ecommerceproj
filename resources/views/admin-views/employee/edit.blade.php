@extends('layouts.back-end.app')
@php
    $prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0;
@endphp
@section('title', \App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi Edit' : 'Employee Edit'))
@push('css_or_js')
    <link href="{{asset('public/assets/back-end')}}/css/select2.min.css" rel="stylesheet"/>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0/js/select2.min.js"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
     <style>
       .select2-selection__choice{
           padding : 0px 20px !important;
       }
   </style>
@endpush

@section('content')
<div class="content container-fluid">
    <!-- Page Title -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3 justify-content-between">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{asset('/public/assets/back-end/img/add-new-employee.png')}}" alt="">
            {{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi_Update' : 'Employee_Update')}}
        </h2>
        <a class="btn btn--primary" href="{{url()->previous()}}">
                        <i class="tio-chevron-left"></i>
                        {{\App\CPU\translate('back')}}
                    </a>
    </div>
    <!-- End Page Title -->

    <!-- Content Row -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi' : 'Employee')}} {{\App\CPU\translate('Update')}} {{\App\CPU\translate('form')}}</h5>
                </div>
                <div class="card-body">
                    <form action="{{route('admin.employee.update',[$e['id']])}}" method="post" enctype="multipart/form-data"
                          style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                        @csrf
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="name" class="title-color">{{\App\CPU\translate('Name')}}<span class="text-danger"> *</span></label>
                                    <input type="text" name="name" value="{{$e['name']}}" class="form-control" id="name"
                                           placeholder="{{\App\CPU\translate('Ex')}} : Jhon Doe">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="phone" class="title-color">{{\App\CPU\translate('Phone')}}<span class="text-danger"> *</span></label>
                                    <input type="number" value="{{$e['phone']}}" required name="phone" class="form-control" id="phone"
                                           placeholder="{{\App\CPU\translate('Ex')}} : +88017********">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="email" class="title-color">{{\App\CPU\translate('Email')}}<span class="text-danger"> *</span></label>
                                    <input type="email" value="{{$e['email']}}" name="email" class="form-control" id="email"
                                           placeholder="{{\App\CPU\translate('Ex')}} : ex@gmail.com" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="password" class="title-color">{{\App\CPU\translate('Password')}}</label><small> ( {{\App\CPU\translate('input if you want to change')}} )</small>
                                    <input type="text" name="password" class="form-control" id="password"
                                           placeholder="{{\App\CPU\translate('Password')}}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="title-color">{{\App\CPU\translate('Role')}}<span class="text-danger"> *</span></label>
                                    <select class="form-control" name="role_id">
                                            <option value="0" selected disabled>---{{\App\CPU\translate('select')}}---</option>
                                            @foreach($rls as $r)
                                                <option
                                                    value="{{$r->id}}" {{$r['id']==$e['admin_role_id']?'selected':''}}>{{$r->name}}</option>
                                            @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="name" class="title-color">{{ \App\CPU\translate('Branches')}}<span class="text-danger"> *</span></label>
                                    <select name="branch_ids[]" multiple id="branch_ids" class="js-select2 form-control w-100" multiple="multiple" required>
                                        <option value="all" {{"all"==$e['branch_access']?'selected':''}}>{{\App\CPU\translate('all_Branch')}}</option>
                                        @php
                                            $selectedIds = $e['branch_access']; // Replace with your dynamic value
                                            $selectedIdsArray = explode(',', $selectedIds); // Convert to an array
                                        @endphp
                                        @foreach($branches as $branch) 
                                        <option value="{{$branch->id}}" {{ in_array($branch->id, $selectedIdsArray) ? 'selected' : '' }}>{{\App\CPU\translate($branch['name'])}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                <div class="col-md-4 form-group">
                                    <label class="title-color">
                                        {{ \App\CPU\translate('Village') }} <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="text"
                                               class="form-control"
                                               id="village_name_display"
                                               name="village_name"
                                               value="{{ $e->village_id ? ($e->village->name ?? '') : '' }}"
                                               placeholder="Select village"
                                               readonly>
                                
                                        <input type="hidden"
                                               id="village_id"
                                               name="village_id"
                                               value="{{ $e->village_id ?? '' }}">
                                
                                        <div class="input-group-append">
                                            <button type="button"
                                                    class="btn btn-outline-secondary"
                                                    id="openVillageBrowser">
                                                <i class="tio-table"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                
                                @php($image_sizes_enable = App\CPU\Helpers::get_business_settings('image_sizes_enable'))
                                <div class="col-md-4 form-group">
                                    <div class="form-group">
                                        <label for="customFileUpload" class="title-color">{{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi_image' : 'employee_image')}}</label>
                                        <span class="text-danger">( <?php echo $image_sizes_enable == 0 ? (\App\CPU\translate('ratio') . ' 1:1') : ('320 X 320 ' . \App\CPU\translate('pixels')); ?> )</span>
                                        <div class="custom-file text-left">
                                            <input type="file" name="image" id="customFileUpload" class="custom-file-input" onchange="validateFileSize(this)"
                                                accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
                                                <span id="fileError" style="color: red;"></span>
                                            <label class="custom-file-label" for="customFileUpload">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                        </div>
                                    </div>
                                    <div class="text-center">
                                        <img class="upload-img-view" id="viewer"
                                        onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                        src="{{asset('storage/app/public/admin')}}/{{$e['image']}}" alt="Employee thumbnail"/>
                                    </div>
                                </div>
                                
                                @if($prompt_membership_flag == 1)
                                    {{-- Contact & Address Type --}}
                                    <div class="col-md-4 form-group">
                                        <label class="title-color">{{\App\CPU\translate('address_type')}}</label>
                                        <select name="address_type" class="form-control">
                                            <option value="home" {{ ($address->address_type ?? 'home') == 'home' ? 'selected' : '' }}>Home</option>
                                            <option value="office" {{ ($address->address_type ?? '') == 'office' ? 'selected' : '' }}>Office</option>
                                        </select>
                                    </div>
                                
                                    {{-- Address & City --}}
                                    <div class="col-md-4 form-group">
                                        <label class="title-color">{{\App\CPU\translate('address')}}</label>
                                        <textarea name="address" id="searchInput" class="form-control" rows="2">{{ old('address', $address->address ?? '') }}</textarea>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label class="title-color">{{\App\CPU\translate('city')}}</label>
                                        <input type="text" name="city" value="{{ old('city', $address->city ?? '') }}" class="form-control" required>
                                    </div>
                                
                                    {{-- Area, Flat, Landmark, Zip --}}
                                    <div class="col-md-3 form-group">
                                        <label class="title-color">{{\App\CPU\translate('area')}}</label>
                                        <input type="text" name="area" value="{{ old('area', $address->area ?? '') }}" class="form-control">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="title-color">{{\App\CPU\translate('flat_no')}}</label>
                                        <input type="text" name="flat_no" value="{{ old('flat_no', $address->flat_no ?? '') }}" class="form-control">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="title-color">{{\App\CPU\translate('landmark')}}</label>
                                        <input type="text" name="landmark" value="{{ old('landmark', $address->landmark ?? '') }}" class="form-control">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="title-color">{{\App\CPU\translate('zip')}}</label>
                                        <input type="text" name="zip" value="{{ old('zip', $address->zip ?? '') }}" class="form-control">
                                    </div>
                                
                                    {{-- Hidden lat/lng --}}
                                    <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $address->latitude ?? '') }}">
                                    <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $address->longitude ?? '') }}">
                                @endif

                            </div>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('Update')}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!--modal-->
    @include('shared-partials.image-process._image-crop-modal',['modal_id'=>'employee-image-modal'])
    <!--modal-->
</div>
<div class="modal" id="villageModal">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="villageModalLabel">Village List</h5>
                <button type="button" class="close" data-dismiss="modal"
                        aria-label="Close" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
             </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <div class="d-flex mb-3">
                          <button class="btn btn-primary mr-2" id="btnAddVillage">
                            +Add
                          </button>
                          <input type="text" class="form-control" id="villageSearch"
                                 placeholder="Search...">
                        </div>
                
                        <div class="table-responsive" id="villageTableWrapper">
                          {{-- filled by JS --}}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Add / Edit modal --}}
<div class="modal" id="villageFormModal">
  <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="villageFormModalLabel"></h5>
          <button type="button" class="close" data-dismiss="modal"
                  aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form id="villageForm">
          @csrf
          <input type="hidden" id="village_id_edit">
          <div class="form-group">
            <label>Village</label>
            <input type="text" class="form-control" id="village_name" maxlength="50"
               pattern="[A-Za-z\s]+" required>
          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-secondary"
                      data-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary"
                      id="villageFormSubmitBtn">Save</button>
            </div>
          </form>
        </div>
      </div>
  </div>
</div>
@endsection

@push('script')

    @if($prompt_membership_flag == 1)
    <script>
    function initAutocomplete() {
        var input = document.getElementById('searchInput');
        var autocomplete = new google.maps.places.Autocomplete(input);
        
        autocomplete.addListener('place_changed', function() {
            var place = autocomplete.getPlace();
            if (!place.geometry) return;
            
            document.getElementById('latitude').value = place.geometry.location.lat().toFixed(6);
            document.getElementById('longitude').value = place.geometry.location.lng().toFixed(6);
        });
    }
    </script>
    <script async defer 
        src="https://maps.googleapis.com/maps/api/js?key={{\App\CPU\Helpers::get_business_settings('map_api_key')}}&libraries=places&callback=initAutocomplete">
    </script>
    @endif

    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    
    <script>
        /* ===============================
           URL DEFINITIONS
        ================================ */
        let villagesIndexUrl  = "{{ route('admin.employee.villages.index') }}";
        let villagesStoreUrl  = "{{ route('admin.employee.villages.store') }}";
        let villagesUpdateUrl = "{{ route('admin.employee.villages.update', ':id') }}";
        
        /* ===============================
           OPEN VILLAGE BROWSER
        ================================ */
        $('#openVillageBrowser').on('click', function () {
            $('#villageSearch').val('');
            loadVillages('', 1);
            $('#villageModal').modal('show');
        });
        
        /* ===============================
           SEARCH (DEBOUNCE)
        ================================ */
        let searchTimer = null;
        $('#villageSearch').on('keyup', function () {
            clearTimeout(searchTimer);
            let q = $(this).val();
            searchTimer = setTimeout(function () {
                loadVillages(q, 1);
            }, 300);
        });
        
        /* ===============================
           LOAD VILLAGES (MAIN FUNCTION)
        ================================ */
        function loadVillages(searchQuery = '', pageNumber = 1) {
        
            $.ajax({
                url: villagesIndexUrl,
                type: 'GET',
                data: {
                    q: searchQuery,
                    page: pageNumber
                },
                success: function (res) {
        
                    let rowsHtml = '';
        
                    if (!res.data || res.data.length === 0) {
                        rowsHtml = `<tr>
                            <td colspan="3" class="text-center">No villages found</td>
                        </tr>`;
                    } else {
                        $.each(res.data, function (index, village) {
                            rowsHtml += `
                                <tr class="village-row"
                                    data-id="${village.id}"
                                    data-name="${escapeHtml(village.name)}">
                                    <td>${(res.current_page - 1) * res.per_page + index + 1}</td>
                                    <td>${escapeHtml(village.name)}</td>
                                    <td class="text-right">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary editVillage"
                                                data-id="${village.id}"
                                                data-name="${escapeHtml(village.name)}">
                                            <i class="tio-edit"></i>
                                        </button>
                                    </td>
                                </tr>`;
                        });
                    }
        
                    /* ===============================
                       PAGINATION (FIXED)
                    ================================ */
                    let paginationHtml = '';
        
                    if (res.last_page > 1) {
                        paginationHtml += `<nav>
                            <ul class="pagination justify-content-center">`;
        
                        // Prev
                        paginationHtml += `
                            <li class="page-item ${res.current_page === 1 ? 'disabled' : ''}">
                                <a href="#" class="page-link villagePage"
                                   data-page="${res.current_page - 1}">Prev</a>
                            </li>`;
        
                        // Pages
                        for (let i = 1; i <= res.last_page; i++) {
                            paginationHtml += `
                                <li class="page-item ${res.current_page === i ? 'active' : ''}">
                                    <a href="#" class="page-link villagePage"
                                       data-page="${i}">${i}</a>
                                </li>`;
                        }
        
                        // Next
                        paginationHtml += `
                            <li class="page-item ${res.current_page === res.last_page ? 'disabled' : ''}">
                                <a href="#" class="page-link villagePage"
                                   data-page="${res.current_page + 1}">Next</a>
                            </li>`;
        
                        paginationHtml += `
                            </ul>
                        </nav>`;
                    }
        
                    $('#villageTableWrapper').html(`
                        <table class="table table-bordered table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="width:70px;">S.No</th>
                                    <th>Village List</th>
                                    <th class="text-right" style="width:140px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>${rowsHtml}</tbody>
                        </table>
                        <div class="mt-3">${paginationHtml}</div>
                    `);
                },
                error: function () {
                    $('#villageTableWrapper').html(
                        '<div class="text-danger p-3">Failed to load villages</div>'
                    );
                }
            });
        }
        
        /* ===============================
           PAGINATION CLICK HANDLER (MISSING EARLIER)
        ================================ */
        $(document).on('click', '.villagePage', function (e) {
            e.preventDefault();
        
            let page = $(this).data('page');
            let q = $('#villageSearch').val() || '';
        
            if (!page || page < 1) return;
        
            loadVillages(q, page);
        });
        
        /* ===============================
           ESCAPE HTML
        ================================ */
        function escapeHtml(text) {
            return $('<div/>').text(text || '').html();
        }
        
        /* ===============================
           SELECT VILLAGE
        ================================ */
        $(document).on('click', '.village-row', function () {
            $('#village_id').val($(this).data('id'));
            $('#village_name_display').val($(this).data('name'));
            $('#villageModal').modal('hide');
        });
        
        /* ===============================
           OPEN ADD MODAL
        ================================ */
        $('#btnAddVillage').on('click', function () {
            $('#villageFormModalLabel').text('Add Village');
            $('#village_id_edit').val('');
            $('#village_name').val('');
            $('#villageFormSubmitBtn').text('Save');
            $('#villageModal').modal('hide');
            $('#villageFormModal').modal('show');
        });
        
        /* ===============================
           OPEN EDIT MODAL
        ================================ */
        $(document).on('click', '.editVillage', function (e) {
            e.stopPropagation();
            $('#villageFormModalLabel').text('Update Village');
            $('#village_id_edit').val($(this).data('id'));
            $('#village_name').val($(this).data('name'));
            $('#villageFormSubmitBtn').text('Update');
            $('#villageModal').modal('hide');
            $('#villageFormModal').modal('show');
        });
        
        /* ===============================
           INITIAL LOAD
        ================================ */
        $(document).ready(function () {
            loadVillages('', 1);
        });
        
        // submit add / edit
        $('#villageForm').on('submit', function (e) {
            e.preventDefault();
    
            let id   = $('#village_id_edit').val();
            let url = id ? villagesUpdateUrl.replace(':id', id) : villagesStoreUrl;
            let type = id ? 'PUT' : 'POST';
    
            // clear previous errors
            $('#villageForm').find('.is-invalid').removeClass('is-invalid');
            $('#villageForm').find('.invalid-feedback').remove();
    
            $.ajax({
                url: url,
                type: type,
                data: {
                    _token: "{{ csrf_token() }}",
                    name: $('#village_name').val()
                },
                success: function (res) {
                    // server returns {status, message, data: {id,name}}
                    let created = res && res.data ? res.data : res;
                    $('#villageFormModal').modal('hide');
    
                    // reload grid (pass current search)
                    loadVillages($('#villageSearch').val());
                    if (id) {
                        toastr.success('Village updated successfully');
                    } else {
                        toastr.success('Village added successfully');
                    }
    
                    // if user just created a new one, auto select it
                    if (!id && created && created.id) {
                        $('#village_id').val(created.id);
                        $('#village_name_display').val(created.name);
                        $('#villageModal').modal('hide');
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON) {
                        // validation errors
                        let errors = xhr.responseJSON.errors || (xhr.responseJSON.message ? {name: [xhr.responseJSON.message]} : {});
                        if (errors.name) {
                            let $input = $('#village_name');
                            $input.addClass('is-invalid');
                            $input.after(`<div class="invalid-feedback">${errors.name.join(', ')}</div>`);
                        }
                    } else {
                        // other error
                        toastr.error("Something went wrong");
                    }
                }
            });
        });
    </script>
    
    <script>
        function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();

                reader.onload = function (e) {
                    $('#viewer').attr('src', e.target.result);
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#customFileUpload").change(function () {
            readURL(this);
        });


        $(".js-example-theme-single").select2({
            theme: "classic"
        });

        $(".js-example-responsive").select2({
            width: 'resolve'
        });
    </script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.2.1/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.4/js/select2.min.js"></script>
    <script>
        $(document).ready(function () {
            // Initialize Select2
            $(".js-select2").select2({
                closeOnSelect: false,
                placeholder: "{{\App\CPU\translate('Select Branches')}}",
                allowClear: true,
                tags: true,
            });
        });
    </script>

    @include('shared-partials.image-process._script',[
   'id'=>'employee-image-modal',
   'height'=>200,
   'width'=>200,
   'multi_image'=>false,
   'route'=>route('image-upload')
   ])
@endpush
