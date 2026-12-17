{{-- One comment / review card.
     Params: $comment, $showPost (bool), $checkbox (bool), $showReplyLink (bool, default true),
             $kind ('comment' = blog comment) --}}
@php
    $showReplyLink =$showReplyLink ?? true;
    $kind =$kind ?? 'comment';
    $isReview =$kind=='review';
    $actionRoute ='admin.postsCommentsAction';
    $listRoute ='admin.postsComments';
    $viewRoute ='blogView';
    $word =$isReview ? 'review' : 'comment';
    $isAdmin =$comment->user && $comment->user->admin;
@endphp
<div class="cm-item {{$comment->status=='active'?'':'cm-pending'}}">
    @if($checkbox ?? false)
    <div class="cm-check">
        <input class="form-check-input" type="checkbox" name="checkid[]" value="{{$comment->id}}">
    </div>
    @endif
    <img src="{{asset($comment->image())}}" class="cm-avatar" alt="{{$comment->name}}">
    <div class="cm-body">
        <div class="cm-head">
            <span class="cm-name">{{$comment->name ?: 'No Name'}}</span>
            @if($isAdmin)
            <span class="badge badge-primary cm-pill">Admin</span>
            @endif
            @if($comment->status=='active')
            <span class="badge badge-success cm-pill">Approved</span>
            @else
            <span class="badge badge-warning cm-pill">Pending</span>
            @endif
            @if($comment->featured)
            <i class="fa fa-star" style="color:#faca51;" title="Featured"></i>
            @endif
            <span class="cm-date"><i class="fa fa-clock"></i> {{$comment->created_at?$comment->created_at->format('d M Y, h:i A'):''}}</span>

            <div class="cm-actions">
                <a href="{{route($actionRoute,['status',$comment->id])}}" class="btn {{$comment->status=='active'?'btn-outline-warning':'btn-outline-success'}} ajax-row-action" data-confirm="false">
                    @if($comment->status=='active')<i class="fa fa-eye-slash"></i> Unapprove @else<i class="fa fa-check"></i> Approve @endif
                </a>
                @if($showReplyLink)
                <a href="{{route($actionRoute,['replay',$comment->parent_id?:$comment->id])}}" class="btn btn-outline-info"><i class="fa fa-reply"></i> Reply</a>
                @endif
                <a href="{{route($actionRoute,['edit',$comment->id])}}" class="btn btn-outline-primary"><i class="fa fa-edit"></i></a>
                <a href="{{route($actionRoute,['delete',$comment->id])}}" class="btn btn-outline-danger ajax-row-action" data-confirm="Delete this {{$word}}{{$comment->parent_id?'':' and its replies'}}?"><i class="fa fa-trash"></i></a>
            </div>
        </div>

        @if($isReview && !$comment->parent_id)
        <div class="cm-stars" title="{{$comment->rating}} out of 5">
            @for($s=1;$s<=5;$s++)<i class="fa fa-star {{$s <= $comment->rating ? 'on' : ''}}"></i>@endfor
            @if($comment->title)<b class="ms-1">{{$comment->title}}</b>@endif
        </div>
        @endif

        <div class="cm-meta">
            @if($comment->email)<a href="mailto:{{$comment->email}}">{{$comment->email}}</a>@endif
            @if($comment->website) · <a href="{{Str::startsWith($comment->website,'http')?$comment->website:'//'.$comment->website}}" rel="nofollow noopener" target="_blank">{{$comment->website}}</a>@endif
            @if($comment->parent_id && $comment->relationLoaded('parent') && $comment->parent)
             · <i class="fa fa-reply"></i> Reply to <b>{{$comment->parent->name}}</b>
            @endif
        </div>

        {{-- visitor text: always escaped (no HTML from public comments/reviews) --}}
        <div class="cm-text">{!! nl2br(e(strip_tags($comment->description))) !!}</div>

        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if(($showPost ?? false) && $comment->post)
            <a href="{{route($listRoute,$comment->post->id)}}" class="cm-post" title="All {{$word}}s of this {{$isReview?'service':'post'}}">
                <i class="fa {{$isReview?'fa-briefcase':'fa-file-alt'}}"></i> <span>{{$comment->post->name}}</span>
            </a>
            <a href="{{route($viewRoute,$comment->post->slug?:'no-slug')}}" target="_blank" class="cm-post" title="View on website"><i class="fa fa-external-link-alt"></i></a>
            @endif
            @if(isset($comment->replays_count) && $comment->replays_count > 0 && $showReplyLink)
            <a href="{{route($actionRoute,['replay',$comment->id])}}" class="cm-post"><i class="fa fa-comments"></i> {{$comment->replays_count}} {{$comment->replays_count>1?'Replies':'Reply'}}</a>
            @endif
        </div>
    </div>
</div>
