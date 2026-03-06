@extends('layouts.back-end.app')

@section('title', 'Schema Generator')

@section('content')

<div class="container-fluid">
    <h2 class="text-center">Database Schema Generator</h2>
    <hr>

    <!-- Generate FULL Schema -->
    <form action="{{ route('admin.schema-generator.full') }}" method="POST">
        @csrf
        <button class="btn btn-primary w-100 mb-3">Generate Entire DB Schema</button>
    </form>
    <br/>
    <form action="{{ route('admin.schema-generator.update') }}" method="POST">
        @csrf
        <button class="btn btn-primary w-100">Generate FULL Schema Update SQL</button>
    </form>
    <br/>
    @if($generated_sql)
        <h4>Full Database Schema</h4>
        <textarea class="form-control" rows="25">{{ $generated_sql }}</textarea>

        <form action="{{ route('admin.schema-generator.download') }}" method="POST" class="mt-3">
            @csrf
            <input type="hidden" name="sql" value="{{ $generated_sql }}">
            <button class="btn btn-success w-100">Download full-database-schema.sql</button>
        </form>
    @endif
</div>

@endsection
