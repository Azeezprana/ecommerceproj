@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('SEO'))
@section('content')

<div class="content container-fluid">

    {{-- SEO TABS --}}
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link"
               href="{{ route('admin.seo.create') }}">
                {{ \App\CPU\translate('Find What You Need') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active">
                {{ \App\CPU\translate('Footer') }}
            </a>
        </li>
    </ul>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('admin.seo.footer-store') }}"
          method="POST">
        @csrf

        @foreach($footerItems as $type => $label)

            @php
                $row = $seoRows[$type] ?? null;
            @endphp

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        {{ \App\CPU\translate($label) }}
                    </h5>
                </div>

                <div class="card-body">

                    {{-- META TITLE --}}
                    <div class="form-group">
                        <label>
                            {{ \App\CPU\translate('Meta Title') }}
                            <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="meta_title[{{ $type }}]"
                               class="form-control"
                               value="{{ old("meta_title.$type", $row->meta_title ?? '') }}"
                               maxlength="60"
                               required>

                        @error("meta_title.$type")
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                        <small class="text-muted">
                            {{ \App\CPU\translate('50–60 characters, avoid duplicates & keyword stuffing') }}
                        </small>
                    </div>

                    {{-- META DESCRIPTION --}}
                    <div class="form-group mt-3">
                        <label>
                            {{ \App\CPU\translate('Meta Description') }}
                            <span class="text-danger">*</span>
                        </label>

                        <textarea name="meta_description[{{ $type }}]"
                                  class="form-control"
                                  rows="3"
                                  maxlength="350"
                                  required>{{ old("meta_description.$type", $row->meta_description ?? '') }}</textarea>

                        @error("meta_description.$type")
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                        <small class="text-muted">
                            {{ \App\CPU\translate('Max 350 (Recommended 15–160 characters)') }}
                        </small>
                    </div>

                </div>
            </div>

        @endforeach

        <button type="submit"
                class="btn btn-primary mt-3">
            {{ \App\CPU\translate('Save Footer SEO') }}
        </button>

    </form>

</div>
@endsection
