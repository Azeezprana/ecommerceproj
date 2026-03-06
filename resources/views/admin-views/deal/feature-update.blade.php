@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Feature Deal Update'))

@push('css_or_js')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex gap-2 align-items-center">
            <img width="20" src="{{asset('/public/assets/back-end/img/featured_deal.png')}}" alt="">
            {{\App\CPU\translate('update_feature_deal')}}
        </h2>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">

<form action="{{route('admin.deal.update',[$deal['id']])}}"
      method="post"
      enctype="multipart/form-data"
      style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
@csrf

@php($language=\App\Model\BusinessSetting::where('type','pnc_language')->first())
@php($language = $language->value ?? '["en"]')
@php($default_lang = json_decode($language)[0])

<!-- Language Tabs -->
<ul class="nav nav-tabs w-fit-content mb-4">
@foreach(json_decode($language) as $lang)
    <li class="nav-item">
        <a href="#" class="nav-link lang_link {{$lang==$default_lang?'active':''}}" id="{{$lang}}-link">
            {{\App\CPU\Helpers::get_language_name($lang)}} ({{strtoupper($lang)}})
        </a>
    </li>
@endforeach
</ul>

<div class="row">

<!-- LEFT -->
<div class="col-lg-6">

@foreach(json_decode($language) as $lang)
<?php
$translatedTitle = '';
foreach($deal['translations'] ?? [] as $t){
    if($t->locale==$lang && $t->key=="title"){
        $translatedTitle = $t->value;
    }
}
?>
<div class="lang_form {{$lang!=$default_lang?'d-none':''}}" id="{{$lang}}-form">
<input type="hidden" name="deal_type" value="feature_deal">
<input type="hidden" name="lang[]" value="{{$lang}}">

<div class="form-group">
<label class="title-color">
{{\App\CPU\translate('title')}} ({{strtoupper($lang)}}) <span class="text-danger">*</span>
</label>
<input type="text"
       name="title[]"
       class="form-control"
       minlength="3"
       maxlength="50"
       value="{{$lang==$default_lang?$deal['title']:$translatedTitle}}"
       placeholder="Ex : LUX"
       {{$lang==$default_lang?'required':''}}
       oninput="validateTitle(this)">
</div>
</div>
@endforeach

<div class="row">
<div class="col-md-6 mt-3">
<label class="title-color">{{\App\CPU\translate('start_date')}} <span class="text-danger">*</span></label>
<input type="datetime-local" id="start_date" name="start_date"
       value="{{$deal['start_time']}}" class="form-control">
</div>

<div class="col-md-6 mt-3">
<label class="title-color">{{\App\CPU\translate('end_date')}} <span class="text-danger">*</span></label>
<input type="datetime-local" id="end_date" name="end_date"
       value="{{$deal['end_time']}}" class="form-control">
<small id="timeError" class="text-danger d-none">
    End Date or Time must be greater than Start Date or Time
</small>
</div>
</div>
</div>

<!-- RIGHT -->
<div class="col-lg-6">

<div class="form-group text-center">
<img id="viewer"
     class="border radius-10 ratio-4:1 max-w-655px img-fit"
     src="{{asset('storage/app/public/deal')}}/{{$deal['banner']}}"
     onerror="this.src='{{asset('public/assets/front-end/img/placeholder.png')}}'">
</div>

<div class="form-group">
<label class="title-color">
{{\App\CPU\translate('Upload Image')}} <span class="text-danger">*</span>
</label>
<span class="text-info">(ratio 5:1)</span>

<div id="imageError" class="text-danger mt-2" style="display:none"></div>

<div class="custom-file">
<input type="file"
       class="custom-file-input"
       id="customFileUpload"
       name="image"
       accept="image/*">
<label class="custom-file-label">{{\App\CPU\translate('choose_file')}}</label>
</div>
</div>
</div>

</div>

<div class="d-flex justify-content-end mt-4">
<button type="submit" class="btn btn--primary">
{{\App\CPU\translate('update')}}
</button>
</div>

</form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection



  
@push('script')
        <script src="{{asset('public/assets/back-end')}}/js/select2.min.js"></script>
        <script>
        document.addEventListener("DOMContentLoaded", function () {
        
        const form = document.querySelector("form");
        const startInput = document.getElementById("start_date");
        const endInput = document.getElementById("end_date");
        const imageInput = document.getElementById("customFileUpload");
        const imageError = document.getElementById("imageError");
        const timeError  = document.getElementById("timeError");
        
        /* ---------------- TITLE ---------------- */
        window.validateTitle = function(el){
            el.value = el.value.replace(/[^A-Za-z0-9\-_\.,&\/() ]/g,'');
            if(el.value.startsWith(' ')){
                el.value = el.value.trimStart();
            }
            if(el.value.length>0 && el.value.length<3){
                el.setCustomValidity("Minimum 3 characters required");
            }else{
                el.setCustomValidity("");
            }
        }
        
        /* ---------------- TIME ---------------- */
        function validateTime(){
            if(!startInput.value || !endInput.value){
                Swal.fire("Time","Start & End time required","error");
                return false;
            }
            const start = new Date(startInput.value);
            const end   = new Date(endInput.value);
            
            // 🔹 Time-only check (HH:mm)
            const startMinutes = start.getHours() * 60 + start.getMinutes();
            const endMinutes = end.getHours() * 60 + end.getMinutes();
            if(end<=start){
                timeError.classList.remove("d-none");
                Swal.fire("Invalid Time","End must be greater","error");
                return false;
            }
            
            if(endMinutes == startMinutes){
                timeError.classList.remove("d-none");
                Swal.fire("Invalid Time","End must be greater","error");
                return false;
            }
            timeError.classList.add("d-none");
            return true;
        }
        
        /* ---------------- IMAGE ---------------- */
        function validateImage(){
            if(!imageInput.value) return Promise.resolve(true);
            const file = imageInput.files[0];
            const allowed = ["image/jpeg","image/png","image/avif","image/webp"];
        
            if(!allowed.includes(file.type)){
                imageError.textContent="Invalid image format";
                imageError.style.display="block";
                return Promise.resolve(false);
            }
            if(file.size>2*1024*1024){
                imageError.textContent="Image must be under 2MB";
                imageError.style.display="block";
                return Promise.resolve(false);
            }
        
            return new Promise(resolve=>{
                const reader=new FileReader();
                reader.onload=e=>{
                    const img=new Image();
                    img.onload=()=>{
                        const ratio=img.width/img.height;
                        if(Math.abs(ratio-5)>0.05){
                            imageError.textContent="Image ratio must be 5:1";
                            imageError.style.display="block";
                            resolve(false);
                        }else{
                            imageError.style.display="none";
                            resolve(true);
                        }
                    };
                    img.src=e.target.result;
                };
                reader.readAsDataURL(file);
            });
        }
        
        /* ---------------- SUBMIT ---------------- */
        form.addEventListener("submit", async function(e){
            e.preventDefault();
            if(!validateTime()) return;
            const imageOk = await validateImage();
            if(!imageOk) return;
            form.submit();
        });
        
        /* ---------------- PREVIEW ---------------- */
        imageInput.addEventListener("change",function(){
            if(this.files && this.files[0]){
                const reader=new FileReader();
                reader.onload=e=>viewer.src=e.target.result;
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        /* ---------------- LANG SWITCH ---------------- */
        document.querySelectorAll(".lang_link").forEach(link=>{
            link.addEventListener("click",function(e){
                e.preventDefault();
                document.querySelectorAll(".lang_link").forEach(l=>l.classList.remove("active"));
                document.querySelectorAll(".lang_form").forEach(f=>f.classList.add("d-none"));
                this.classList.add("active");
                document.getElementById(this.id.split("-")[0]+"-form").classList.remove("d-none");
            });
        });
        
        });
        </script>
        
        <script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll("input[name='title[]']").forEach(function(input) {
            input.addEventListener("keydown", function(e) {
                if (e.key === " " && this.selectionStart === 0) {
                    e.preventDefault(); // block space if it's the first character
                }
            });
        });
    });
    </script>
    
   
@endpush


    
    



