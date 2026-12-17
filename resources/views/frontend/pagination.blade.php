{{-- @include('frontend.pagination', ['paginator' => $posts]) --}}
@if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->hasPages())
<nav aria-label="Pagination">
    <ul class="pagination">
        <li class="page-item {{$paginator->onFirstPage()?'disabled':''}}">
            <a class="page-link" href="{{$paginator->previousPageUrl() ?: '#'}}" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>
        </li>
        @foreach($paginator->getUrlRange(max(1, $paginator->currentPage()-2), min($paginator->lastPage(), $paginator->currentPage()+2)) as $pageNo => $pageLink)
        <li class="page-item {{$pageNo==$paginator->currentPage()?'active':''}}"><a class="page-link" href="{{$pageLink}}">{{$pageNo}}</a></li>
        @endforeach
        <li class="page-item {{$paginator->hasMorePages()?'':'disabled'}}">
            <a class="page-link" href="{{$paginator->nextPageUrl() ?: '#'}}" aria-label="Next"><i class="bi bi-chevron-right"></i></a>
        </li>
    </ul>
</nav>
@endif
