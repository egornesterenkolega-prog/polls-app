@if ($paginator->hasPages())
    <div class="pager">
        @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            @if ($page == $paginator->currentPage())<span class="active">{{ $page }}</span>
            @else<a href="{{ $url }}">{{ $page }}</a>@endif
        @endforeach
    </div>
@endif
