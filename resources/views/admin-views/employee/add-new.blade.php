@extends('layouts.back-end.app')
@php($prompt_membership_flag = \App\CPU\Helpers::get_business_settings('prompt_membership_flag') ?? 0)
@section('title', \App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi Add' : 'Employee Add'))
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
                {{\App\CPU\translate($prompt_membership_flag == 1 ? 'Add_New_GramaSathi' : 'Add_New_Employee')}}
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
                <form action="{{route('admin.employee.add-new')}}" method="post" enctype="multipart/form-data"
                      style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                    @csrf
                    <div class="card">
                        <div class="card-body">
                            <h5 class="mb-0 page-header-title d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                                <i class="tio-user"></i>
                                {{\App\CPU\translate('General_Information')}}
                            </h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name"
                                               class="title-color">{{\App\CPU\translate('Full Name')}}<span class="text-danger"> *</span></label>
                                        <input type="text" name="name" class="form-control" id="name"
                                               placeholder="{{\App\CPU\translate('Ex')}} : Jhon Doe"
                                               value="{{old('name')}}" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="name" class="title-color">{{\App\CPU\translate('Phone')}}<span class="text-danger"> *</span></label>
                                        <input type="number" name="phone" value="{{old('phone')}}" class="form-control" 
                                               id="phone"
                                               placeholder="{{\App\CPU\translate('Ex')}} : +88017********" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="name" class="title-color">{{\App\CPU\translate('Role')}}<span class="text-danger"> *</span></label>
                                        <select class="form-control" name="role_id">
                                            <option value="0" selected disabled>---{{\App\CPU\translate('select')}}---
                                            </option>
                                            @foreach($rls as $r)
                                                <option
                                                    value="{{$r->id}}" {{old('role_id')==$r->id?'selected':''}}>{{$r->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                    <div class="form-group">
                                        <label class="title-color">
                                            {{ \App\CPU\translate('Village') }} <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="village_name_display"
                                                   name="village_name" placeholder="Select village" readonly>
                                    
                                            {{-- hidden id actually submitted --}}
                                            <input type="hidden" id="village_id" name="village_id">
                                    
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary"
                                                        id="openVillageBrowser">
                                                    <i class="tio-table"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    <div class="form-group">
                                        <label for="name" class="title-color">{{ \App\CPU\translate('Branches')}}<span class="text-danger"> *</span></label>
                                        <select name="branch_ids[]" multiple id="branch_ids" class="js-select2 form-control w-100" multiple="multiple" required>
                                            <option value="all">{{\App\CPU\translate('all_Branch')}}</option>
                                            @foreach($branches as $branch) 
                                            <option value="{{$branch->id}}">{{\App\CPU\translate($branch['name'])}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @php($image_sizes_enable = App\CPU\Helpers::get_business_settings('image_sizes_enable'))
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="name"
                                               class="title-color">{{\App\CPU\translate($prompt_membership_flag == 1 ? 'GramaSathi_image' : 'employee_image')}}</label>
                                        <span class="text-info">( <?php echo $image_sizes_enable == 0 ? (\App\CPU\translate('ratio') . ' 1:1') : ('320 X 320 ' . \App\CPU\translate('pixels')); ?> )</span>
                                        <div class="form-group">
                                            <div class="custom-file text-left">
                                                <input type="file" name="image" id="customFileUpload"
                                                       class="custom-file-input"  onchange="validateFileSize(this)"
                                                       accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*"
                                                       required>
                                                       <span id="fileError" style="color: red;"></span>
                                                <label class="custom-file-label"
                                                       for="customFileUpload">{{\App\CPU\translate('choose')}} {{\App\CPU\translate('file')}}</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-center">
                                        <img class="upload-img-view" id="viewer"
                                             src="{{asset('public\assets\back-end\img\400x400\img2.jpg')}}"
                                             alt="Product thumbnail"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card mt-3">
                        <div class="card-body">
                            <h5 class="mb-0 page-header-title d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                                <i class="tio-user"></i>
                                {{\App\CPU\translate('General_Information')}}
                            </h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="name" class="title-color">{{\App\CPU\translate('Email')}}</label>
                                        <input type="email" name="email" value="{{old('email')}}" class="form-control"
                                               id="email"
                                               placeholder="{{\App\CPU\translate('Ex')}} : ex@gmail.com" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="password"
                                               class="title-color">{{\App\CPU\translate('password')}}</label>
                                        <input type="text" name="password" class="form-control" id="password"
                                               placeholder="{{\App\CPU\translate('Password')}}" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="confirm_password"
                                               class="title-color">{{\App\CPU\translate('confirm_password')}}</label>
                                        <input type="text" name="confirm_password" class="form-control"
                                               id="confirm_password"
                                               placeholder="{{\App\CPU\translate('Confirm Password')}}" required>
                                    </div>
                                </div>
                            </div>
                            @if($prompt_membership_flag == 1)
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('address_type')}}</label>
                                        <select name="address_type" class="form-control">
                                            <option value="home">Home</option>
                                            <option value="office">Office</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('address')}}</label>
                                        <textarea name="address"  id="searchInput" class="form-control" rows="2" placeholder="Full Address"></textarea>
                                    </div>
                                </div>
                                <input type="hidden" name="latitude" id="latitude">
                                <input type="hidden" name="longitude" id="longitude">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('city')}}</label>
                                        <input type="text" name="city" class="form-control" placeholder="City">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('area')}}</label>
                                        <input type="text" name="area" class="form-control" placeholder="Area">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('flat_no')}}</label>
                                        <input type="text" name="flat_no" class="form-control" placeholder="Flat No">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('landmark')}}</label>
                                        <input type="text" name="landmark" class="form-control" placeholder="Landmark">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="title-color">{{\App\CPU\translate('zip')}}</label>
                                        <input type="text" name="zip" class="form-control" placeholder="ZIP Code">
                                    </div>
                                </div>
                            </div>
                            @endif


                            <div class="d-flex justify-content-end gap-3">
                                <button type="reset" id="reset" class="btn btn-secondary px-4">{{\App\CPU\translate('reset')}}</button>
                                <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('submit')}}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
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
            <input type="text"
               class="form-control"
               id="village_name"
               required
               maxlength="50"
               pattern="[A-Za-z\s]+"
               title="Only alphabetical characters allowed. Max 50 characters">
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
    <script>
        function initAutocomplete() {
            var input = document.getElementById('searchInput');
            var autocomplete = new google.maps.places.Autocomplete(input);
            
            autocomplete.addListener('place_changed', function() {
                var place = autocomplete.getPlace();
                if (!place.geometry) {
                    console.log("No details available for input: '" + place.name + "'");
                    return;
                }
                
                // Update hidden lat/lng fields
                document.getElementById('latitude').value = place.geometry.location.lat().toFixed(6);
                document.getElementById('longitude').value = place.geometry.location.lng().toFixed(6);
                
                console.log('Lat: ' + document.getElementById('latitude').value + ', Lng: ' + document.getElementById('longitude').value);
            });
        }
        </script>
        
        @if($prompt_membership_flag == 1)
        <script async defer 
            src="https://maps.googleapis.com/maps/api/js?key={{\App\CPU\Helpers::get_business_settings('map_api_key')}}&libraries=places&callback=initAutocomplete">
        </script>
        @endif

    <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
    <script>
    let villagesIndexUrl  = "{{ route('admin.employee.villages.index') }}";   // GET
    let villagesStoreUrl  = "{{ route('admin.employee.villages.store') }}";   // POST
    let villagesUpdateUrl = "{{ route('admin.employee.villages.update', ':id') }}";

    // Open main browser
    $('#openVillageBrowser').on('click', function () {
        $('#villageSearch').val('');
        loadVillages();
        $('#villageModal').modal('show');
    });
    
    $(document).on('click', '.villagePage', function (e) {
        e.preventDefault();
    
        if ($(this).parent().hasClass('disabled') || $(this).parent().hasClass('active')) {
            return;
        }
    
        let page = $(this).data('page');
        let q = $('#villageSearch').val();
    
        loadVillages(q, page);
    });

    // Search debounce simple
    let searchTimer = null;
    $('#villageSearch').on('keyup', function () {
        clearTimeout(searchTimer);
        let q = $(this).val();
        searchTimer = setTimeout(function(){ loadVillages(q); }, 250);
    });
    
    function loadVillages(q = '', page = 1) {

        $.get(villagesIndexUrl, { q: q, page: page }, function(res) {
            
            let data = res.data || [];
            let rows = '';
    
            if (data.length === 0) {
                rows = '<tr><td colspan="3" class="text-center">No villages found</td></tr>';
            } else {
                $.each(data, function(i, v) {
                    rows += `
                        <tr class="village-row"
                            data-id="${v.id}"
                            data-name="${escapeHtml(v.name)}">
                            <td>${res.from + i}</td>
                            <td>${escapeHtml(v.name)}</td>
                            <td class="text-right">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary editVillage"
                                        data-id="${v.id}" data-name="${escapeHtml(v.name)}">
                                    <i class="tio-edit"></i>
                                </button>
                            </td>
                        </tr>`;
                });
            }
    
            // Build pagination
            let pagination = '';
            if (res.last_page > 1) {
                pagination += '<nav><ul class="pagination justify-content-center">';
    
                // Previous
                pagination += `
                <li class="page-item ${res.prev_page_url ? '' : 'disabled'}">
                    <a class="page-link villagePage" data-page="${res.current_page - 1}" href="#">Prev</a>
                </li>`;
    
                // Page numbers
                for (let i = 1; i <= res.last_page; i++) {
                    pagination += `
                    <li class="page-item ${res.current_page === i ? 'active' : ''}">
                        <a class="page-link villagePage" data-page="${i}" href="#">${i}</a>
                    </li>`;
                }
    
                // Next
                pagination += `
                <li class="page-item ${res.next_page_url ? '' : 'disabled'}">
                    <a class="page-link villagePage" data-page="${res.current_page + 1}" href="#">Next</a>
                </li>`;
    
                pagination += '</ul></nav>';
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
                  <tbody>${rows}</tbody>
                </table>
    
                <div class="mt-3">${pagination}</div>
            `);
    
        }).fail(function() {
            $('#villageTableWrapper').html('<div class="text-danger p-3">Failed to load villages</div>');
        });
    }


    // Utility: escape text for HTML insertion
    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return $('<div/>').text(text).html();
    }

    // select for employee form
    $(document).on('click', '.village-row', function () {
        let id   = $(this).data('id');
        let name = $(this).data('name');

        $('#village_id').val(id);
        $('#village_name_display').val(name);   // visible text filled
        $('#villageModal').modal('hide');
    });

    // open add modal
    $('#btnAddVillage').on('click', function () {
        $('#villageFormModalLabel').text('Add Village');
        $('#village_id_edit').val('');
        $('#village_name').val('');
        $('#villageFormSubmitBtn').text('Save');
        // clear previous errors
        $('#villageForm').find('.is-invalid').removeClass('is-invalid');
        $('#villageForm').find('.invalid-feedback').remove();
        $('#villageModal').modal('hide');
        $('#villageFormModal').modal('show');
    });

    // open edit modal
    $(document).on('click', '.editVillage', function (e) {
        e.stopPropagation();
        $('#villageFormModalLabel').text('Update Village');
        $('#village_id_edit').val($(this).data('id'));
        $('#village_name').val($(this).data('name'));
        $('#villageFormSubmitBtn').text('Update');
        $('#villageForm').find('.is-invalid').removeClass('is-invalid');
        $('#villageForm').find('.invalid-feedback').remove();
        $('#villageModal').modal('hide');
        $('#villageFormModal').modal('show');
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

    <script src="{{asset('public/assets/back-end/js/spartan-multi-image-picker.js')}}"></script>
    <script type="text/javascript">
        $(function () {
            $("#coba").spartanMultiImagePicker({
                fieldName: 'identity_image[]',
                maxCount: 5,
                rowHeight: 'auto',
                groupClassName: 'col-6 col-lg-4',
                maxFileSize: '2048',
                placeholderImage: {
                    image: '{{asset('public/assets/back-end/img/400x400/img2.jpg')}}',
                    width: '100%'
                },
                dropFileLabel: "Drop Here",
                onAddRow: function (index, file) {

                },
                onRenderedPreview: function (index) {

                },
                onRemoveRow: function (index) {

                },
                onExtensionErr: function (index, file) {
                    toastr.error('Please only input png or jpg type file', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                },
                onSizeErr: function (index, file) {
                    toastr.error('File size must be less than 2MB.', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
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
@endpush
