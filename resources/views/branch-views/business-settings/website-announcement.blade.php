@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('announcement'))

@push('css_or_js')
    <link href="{{ asset('public/assets/select2/css/select2.min.css')}}" rel="stylesheet">
    <link href="{{ asset('public/assets/back-end/css/custom.css')}}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img width="20" src="{{asset('/public/assets/back-end/img/announcement.png')}}" alt="">
                {{\App\CPU\translate('Announcement_Setup')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <form action="{{ route('branch.business-settings.create-announcement') }}" method="POST"
                enctype="multipart/form-data">
            @csrf
            @if (isset($announcement))
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">{{\App\CPU\translate('announcement_setup')}}</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-10 align-items-center mb-2">
                            <input type="radio" name="announcement_status"
                                    value="1" {{$announcement['status']==1?'checked':''}}>
                            <label class="title-color mb-0">{{\App\CPU\translate('Active')}}</label>
                        </div>
                        <div class="d-flex gap-10 align-items-center mb-4">
                            <input type="radio" name="announcement_status"
                                    value="0" {{$announcement['status']==0?'checked':''}}>
                            <label class="title-color mb-0">{{\App\CPU\translate('Inactive')}}</label>
                        </div>
                        <div class="d-flex flex-wrap gap-4">
                            <div class="form-group text-center">
                                <label class="title-color">{{\App\CPU\translate('background_color')}}</label>
                                <input type="color" name="announcement_color"
                                        value="{{ $announcement['color'] }}" id="background-color"
                                        class="form-control form-control_color">
                                <div class="title-color mb-4 mt-3" id="background-color-set">{{ $announcement['color'] }}</div>
                            </div>
                            <div class="form-group text-center">
                                <label class="title-color">{{\App\CPU\translate('text_color')}}</label>
                                <input type="color" name="text_color" id="text-color" value="{{ $announcement['text_color'] }}"
                                        class="form-control form-control_color">
                                <div class="title-color mb-4 mt-3" id="text-color-set">{{ $announcement['text_color'] }}</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="title-color d-flex">{{\App\CPU\translate('text')}}</label>
                            <input class="form-control" type="text" name="announcement"
                                    value="{{ $announcement['announcement'] }}">
                        </div>

                        <div class="justify-content-end d-flex">
                            <button type="submit" class="btn btn--primary px-4">{{\App\CPU\translate('publish')}}</button>
                        </div>
                    </div>
                </div>
            @endif
        </form>
        </br>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{\App\CPU\translate('announcement_list')}} <span class="badge badge-soft-dark radius-50 fz-14 ml-1">{{count($announcements)}}</span></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="datatable" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};" class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th>{{\App\CPU\translate('SL')}}</th>
                                <th>{{\App\CPU\translate('Announcement')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Colour')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Text Colour')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Active')}} {{\App\CPU\translate('status')}}</th>
                                <th class="text-center">{{\App\CPU\translate('Action')}}</th>
                            </tr>
                        </thead>
                         <tbody>
                             @foreach($announcements as $k=>$a)
                             <tr>
                                <td scope="row">{{$announcements->firstItem()+$k}}</td>
                                <td>
                                    <span class="media-body title-color hover-c1">
                                        {{\Illuminate\Support\Str::limit($a['announcement'])}}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <input type="color" disabled
                                        value="{{ $a['color'] }}"
                                        class="form-control">
                                     {{$a['color']}}
                                </td>
                                <td class="text-center">
                                    <input type="color"  disabled
                                        value="{{ $a['text_color'] }}"
                                        class="form-control">
                                     {{$a['text_color']}}
                                </td>
                                <td class="text-center">
                                    <label class="mx-auto switcher">
                                        <input type="checkbox" class="status switcher_input"
                                                id="{{$a['id']}}" {{$a->status == 1?'checked':''}}>
                                        <span class="switcher_control"></span>
                                    </label>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-2">
                                        <a class="btn btn-outline--primary btn-sm square-btn"
                                            title="{{\App\CPU\translate('Edit')}}"
                                            href="{{route('branch.business-settings.announcement-edit',[$a['id']])}}">
                                            <i class="tio-edit"></i>
                                        </a>
                                        <a class="btn btn-outline-danger btn-sm square-btn" href="javascript:"
                                            title="{{\App\CPU\translate('Delete')}}"
                                            onclick="form_alert('announcement-{{$a['id']}}','Want to delete this item ?')">
                                            <i class="tio-delete"></i>
                                        </a>
                                    </div>
                                    <form action="{{route('branch.business-settings.announcement-delete',[$a['id']])}}"
                                            method="post" id="announcement-{{$a['id']}}">
                                        @csrf @method('delete')
                                    </form>
                                </td>
                             </tr>
                             @endforeach
                         </tbody>
                    </table>
                </div>
                <div class="table-responsive mt-4">
                    <div class="px-4 d-flex justify-content-lg-end">
                        <!-- Pagination -->
                        {{$announcements->links()}}
                    </div>
                </div>
                
                @if(count($announcements)==0)
                    <div class="text-center p-4">
                        <img class="mb-3 w-160" src="{{asset('public/assets/back-end')}}/svg/illustrations/sorry.svg" alt="Image Description">
                        <p class="mb-0">{{\App\CPU\translate('No data to show')}}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
    
    
@endsection

@push('script_2')
    <script>
        $('#background-color').on('change', function(){
            let background_color = $('#background-color').val();
            $('#background-color-set').text(background_color);
        });
        $('#text-color').on('change', function(){
            let text_color = $('#text-color').val();
            $('#text-color-set').text(text_color);
        });
    </script>
    <script>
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
                url: "{{route('branch.business-settings.announcement-status')}}",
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
    </script>
@endpush
