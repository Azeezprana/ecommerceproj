@extends('layouts.back-end.app')
@section('title', \App\CPU\translate('SEO'))
@section('content')

<div class="content container-fluid">

    @php
        $meta_title = $find_what_you_need->meta_title ?? '';
        $meta_description = $find_what_you_need->meta_description ?? '';
    @endphp

    {{-- SEO TABS --}}
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link active"
               href="{{ route('admin.seo.create') }}">
                {{ \App\CPU\translate('Find What You Need') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link"
               href="{{ route('admin.seo.footer') }}">
                {{ \App\CPU\translate('Footer') }}
            </a>
        </li>
    </ul>


    <div class="row">
        <div class="col-md-12 mb-10">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        {{ \App\CPU\translate('Add SEO Meta (Find_what_you_need h1 Tag)') }}
                    </h4>
                </div>

                <div class="card-body">

                    <form action="{{ route('admin.seo.find-what-you-need-store') }}"
                          method="POST">
                        @csrf

                        <input type="hidden"
                               name="fwyn_meta_type"
                               value="find_what_you_need">

                        <div class="form-group mt-3">
                            <label>
                                {{ \App\CPU\translate('Meta Title') }}
                                <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="fwyn_meta_title"
                                   class="form-control"
                                   value="{{ old('fwyn_meta_title', $meta_title) }}"
                                   placeholder="{{ \App\CPU\translate('Enter meta title') }}"
                                   required
                                   maxlength="60">
                            <small class="text-muted">
                                {{ \App\CPU\translate('50–60 characters') }}
                            </small>
                        </div>

                        <div class="form-group mt-3" hidden>
                            <label>
                                {{ \App\CPU\translate('Meta Description') }}
                                <span class="text-danger">*</span>
                            </label>
                            <textarea name="fwyn_meta_description"
                                      class="form-control"
                                      rows="4"
                                      placeholder="{{ \App\CPU\translate('Enter description') }}">{{ old('fwyn_meta_description', $meta_description) }}</textarea>
                        </div>

                        <button type="submit"
                                class="btn btn-primary mt-4">
                            {{ \App\CPU\translate('Save') }}
                        </button>

                    </form>

                </div>
            </div>
        </div>
    </div>

</div>
@endsection
