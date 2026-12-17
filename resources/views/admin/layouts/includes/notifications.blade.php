{{-- header notifications grouped by type (App\Support\AdminNotifications); clicking a group marks it seen and opens its list --}}
@php
    $notifyGroups = (new \App\Support\AdminNotifications(Auth::user()))->items();
    $notifyTotal = $notifyGroups->sum('count');
@endphp
<li class="nav-item dropdown notification_dropdown">
    <a class="nav-link ai-icon" href="javascript:void(0)" role="button" data-bs-toggle="dropdown" aria-label="Notifications">
        <i class="fa-regular fa-bell"></i>
        @if($notifyTotal)
        <span class="badge light text-white bg-primary rounded-circle">{{$notifyTotal > 99 ? '99+' : $notifyTotal}}</span>
        @endif
    </a>
    <div class="dropdown-menu rounded dropdown-menu-end admin-notify">
        <div class="notify-head"><strong>Notifications</strong></div>
        <div class="notify-list">
            @forelse($notifyGroups as $group)
            <a href="{{$group['url']}}" class="notify-item">
                <span class="notify-icon text-{{$group['color']}}"><i class="fa-solid {{$group['icon']}}"></i></span>
                <span class="notify-label">{{$group['label']}} <span class="badge bg-{{$group['color']}}">{{$group['count']}}</span></span>
                <small class="notify-time">{{\Carbon\Carbon::parse($group['latest'])->diffForHumans()}}</small>
            </a>
            @empty
            <div class="text-center text-muted py-5">
                <i class="fa-regular fa-bell-slash fs-3 d-block mb-2"></i>No new notifications
            </div>
            @endforelse
        </div>
    </div>
</li>

{{-- inline: the layout's css stack is already printed when the header renders --}}
<style>
    .admin-notify { width: 330px; padding: 0; overflow: hidden; }
    .admin-notify .notify-head { padding: 14px 18px; border-bottom: 1px solid #eee; }
    .admin-notify .notify-list { padding: 8px; }
    .admin-notify .notify-item { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 8px; color: #333; }
    .admin-notify .notify-item:hover { background: #f7f7f9; }
    .admin-notify .notify-icon { width: 38px; height: 38px; border-radius: 50%; background: #f4f4f6; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .admin-notify .notify-label { flex: 1; font-weight: 600; }
    .admin-notify .notify-label .badge { font-size: 11px; margin-left: 4px; vertical-align: middle; }
    .admin-notify .notify-time { color: #999; white-space: nowrap; }
    @media (max-width: 575px) { .admin-notify { width: 290px; } }
</style>
