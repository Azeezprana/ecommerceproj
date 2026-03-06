<!-- @php
    $totalPages = ceil($total / $perPage);

    // Range for display (pages around current)
    $start = max(1, $page - 3);
    $end   = min($totalPages, $page + 3);

    // Base URL (GET page only)
    $baseUrl = route('admin.excel_upload_management.area_creation_excel_upload');
@endphp

@if($totalPages > 1)
<ul class="pagination pagination-sm mb-0">

    {{-- Previous --}}
    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
        <a class="page-link"
           href="{{ $baseUrl }}?page={{ $page - 1 }}&show={{ $type }}">‹</a>
    </li>

    {{-- Left dots --}}
    @if($start > 1)
        <li class="page-item">
            <a class="page-link"
               href="{{ $baseUrl }}?page=1&show={{ $type }}">1</a>
        </li>
        <li class="page-item disabled"><span class="page-link">...</span></li>
    @endif

    {{-- Page numbers --}}
    @for($i = $start; $i <= $end; $i++)
        <li class="page-item {{ $page == $i ? 'active' : '' }}">
            <a class="page-link"
               href="{{ $baseUrl }}?page={{ $i }}&show={{ $type }}">{{ $i }}</a>
        </li>
    @endfor

    {{-- Right dots --}}
    @if($end < $totalPages)
        <li class="page-item disabled"><span class="page-link">...</span></li>
        <li class="page-item">
            <a class="page-link"
               href="{{ $baseUrl }}?page={{ $totalPages }}&show={{ $type }}">{{ $totalPages }}</a>
        </li>
    @endif

    {{-- Next --}}
    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
        <a class="page-link"
           href="{{ $baseUrl }}?page={{ $page + 1 }}&show={{ $type }}">›</a>
    </li>

</ul>
@endif -->



@php
    // Total pages
    $totalPages = (int) ceil($total / $perPage);

    // Visible pages (current ± 3)
    $start = max(1, $page - 3);
    $end   = min($totalPages, $page + 3);

    // Base URL for pagination links
    $baseUrl = route('admin.excel_upload_management.area_creation_excel_upload');
@endphp

@if($totalPages > 1)
<ul class="pagination pagination-sm mb-0">

    {{-- Previous --}}
    <li class="page-item {{ $page <= 1 ? 'disabled' : '' }}">
        <a class="page-link"
           href="{{ $baseUrl }}?page={{ $page - 1 }}&show={{ $type }}">‹</a>
    </li>

    {{-- Left dots --}}
    @if($start > 1)
        <li class="page-item">
            <a class="page-link"
               href="{{ $baseUrl }}?page=1&show={{ $type }}">1</a>
        </li>
        <li class="page-item disabled">
            <span class="page-link">...</span>
        </li>
    @endif

    {{-- Page numbers --}}
    @for($i = $start; $i <= $end; $i++)
        <li class="page-item {{ $page == $i ? 'active' : '' }}">
            <a class="page-link"
               href="{{ $baseUrl }}?page={{ $i }}&show={{ $type }}">
                {{ $i }}
            </a>
        </li>
    @endfor

    {{-- Right dots --}}
    @if($end < $totalPages)
        <li class="page-item disabled">
            <span class="page-link">...</span>
        </li>
        <li class="page-item">
            <a class="page-link"
               href="{{ $baseUrl }}?page={{ $totalPages }}&show={{ $type }}">
                {{ $totalPages }}
            </a>
        </li>
    @endif

    {{-- Next --}}
    <li class="page-item {{ $page >= $totalPages ? 'disabled' : '' }}">
        <a class="page-link"
           href="{{ $baseUrl }}?page={{ $page + 1 }}&show={{ $type }}">›</a>
    </li>

</ul>
@endif
