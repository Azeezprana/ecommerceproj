@extends('theme-views.layouts.app')

@section('title', $meta_title ?? (translate('FAQ')))

@push('css_or_js')
<style>
    *{
  margin:0;
  padding:0;
  box-sizing:border-box;
}

body{
  font-family:"Rubik", sans-serif;
}

.faq{
  padding:50px 25px;
}

.headings{
  text-transform:capitalize;
  text-align:center;
}

.section-heading{
  font-size:40px;
  color:#131313;
}

.sub-heading{
  margin:20px auto 0;
  max-width:45ch;
  color:#939393;
  line-height:1.6;
}

.que-container{
  max-width:1200px;
  margin:50px auto 0;
}

.question{
  border-top:1px solid #131313;
}

.question:last-child{
  border-bottom:1px solid #131313;
}

.question button{
  width:100%;
  display:flex;
  justify-content:space-between;
  align-items:center;
  background-color:transparent;
  font-size:20px;
  color:#131313;
  text-transform:capitalize;
  font-family:inherit;
  font-weight:500;
  letter-spacing:1px;
  padding:25px 20px 25px 0;
  border:none;
  cursor:pointer;
  transition:color 0.3s;
}

.question button i {
  color:#ff7a00;
  transition:transform 0.3s;
}

.question p{
  color:#939393;
  line-height:1.6;
  height:0;
  overflow:hidden;
  transition:all 0.3s;
}

.question button.show + p{
  padding-bottom:25px;
  height:auto;
}

.question button.show{
  color:#ff7a00;
}

.question button.show i{
  transform:rotate(180deg);
}
</style>
    <meta property="og:image" content="{{asset('storage/app/public/company')}}/{{$web_config['web_logo']->value}}"/>
    <meta property="og:title" content="FAQ of {{$web_config['name']->value}} "/>
    <meta property="og:url" content="{{env('APP_URL')}}">
    <meta property="og:description" content="{!! substr($web_config['about']->value,0,100) !!}">

    <meta property="twitter:card" content="{{asset('storage/app/public/company')}}/{{$web_config['web_logo']->value}}"/>
    <meta property="twitter:title" content="FAQ of {{$web_config['name']->value}}"/>
    <meta property="twitter:url" content="{{env('APP_URL')}}">
    <meta property="twitter:description" content="{!! substr($web_config['about']->value,0,100) !!}">
@endpush

@section('content')
    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 pt-3 mb-sm-5">
        <div class="page-title overlay py-5" style="--opacity: .5" data-bg-img="{{ theme_asset('assets/img/media/page-title-bg.png') }}">
            <div class="container">
                <h1 class="absolute-white text-center">{{ translate('FAQ') }}</h1>
            </div>
        </div>
        @php  $helps = collect($helps)->sortBy('ranking')->values()->all();
        $length = count($helps); @endphp
     
        <div class="container">
            <div class="my-4">
                <div class="accordion accordion-flush" id="accordionFlushExample">
                    @for($i=0;$i<$length;$i++)
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="flush-heading{{ $helps[$i]['id'] }}">
                            <button class="accordion-button collapsed text-dark fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapse{{ $helps[$i]['id'] }}" aria-expanded="false" aria-controls="flush-collapse{{ $helps[$i]['id'] }}">
                                {{ $helps[$i]['question'] }}
                            </button>
                        </h2>
                        <div id="flush-collapse{{ $helps[$i]['id'] }}" class="accordion-collapse collapse {{ $i == 0 ? 'show' : '' }}" aria-labelledby="flush-heading{{ $helps[$i]['id'] }}" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body">
                                {{ $helps[$i]['answer'] }}
                            </div>
                        </div>
                    </div>
                    @endfor
                </div>
            </div>
        </div>
    </main>
    <!-- End Main Content -->
@endsection

