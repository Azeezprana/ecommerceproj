@php
    $totalPages = ceil($total / $perPage);
@endphp

@if($totalPages > 1)
<ul class="pagination">
    {{-- Prev --}}
    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
        <a class="page-link"
           href="{{ route($routeName, ['import_id' => $import_id, 'page' => $page - 1]) }}">
            &laquo;
        </a>
    </li>

    {{-- Page numbers --}}
    @for($i = 1; $i <= $totalPages; $i++)
        <li class="page-item {{ $i == $page ? 'active' : '' }}">
            <a class="page-link"
               href="{{ route($routeName, ['import_id' => $import_id, 'page' => $i]) }}">
               {{ $i }}
            </a>
        </li>
    @endfor

    {{-- Next --}}
    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
        <a class="page-link"
           href="{{ route($routeName, ['import_id' => $import_id, 'page' => $page + 1]) }}">
            &raquo;
        </a>
    </li>
</ul>
@endif
