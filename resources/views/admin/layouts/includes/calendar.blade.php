{{-- header calendar: view only (month view, prev / next / today) --}}
<li class="nav-item dropdown notification_dropdown">
    <a class="nav-link" href="javascript:void(0)" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Calendar">
        <i class="flaticon-381-calendar-1"></i>
    </a>
    <div class="dropdown-menu rounded dropdown-menu-end admin-calendar" id="adminCalendar">
        <div class="cal-head">
            <button type="button" class="cal-nav" data-step="-1" aria-label="Previous month"><i class="fa-solid fa-chevron-left"></i></button>
            <strong class="cal-title"></strong>
            <button type="button" class="cal-nav" data-step="1" aria-label="Next month"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
        <div class="cal-grid cal-week"></div>
        <div class="cal-grid cal-days"></div>
        <div class="cal-foot">
            <span class="cal-today-text"></span>
            <button type="button" class="cal-today-btn">Today</button>
        </div>
    </div>
</li>

@push('js')
<script>
    (function () {
        var box = document.getElementById('adminCalendar');
        if (!box) return;
        var today = new Date(), view = new Date(today.getFullYear(), today.getMonth(), 1);
        var weekNames = ['Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri']; // week starts on Saturday (BD)
        var monthName = {month: 'long', year: 'numeric'};

        box.querySelector('.cal-week').innerHTML = weekNames.map(function (d) { return '<span>' + d + '</span>'; }).join('');
        box.querySelector('.cal-today-text').textContent = today.toLocaleDateString('en-GB', {weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'});

        function render() {
            var y = view.getFullYear(), m = view.getMonth();
            var offset = (new Date(y, m, 1).getDay() + 1) % 7; // Sat = 0
            var days = new Date(y, m + 1, 0).getDate(), prevDays = new Date(y, m, 0).getDate();
            var cells = [];
            for (var i = offset; i > 0; i--) cells.push('<span class="muted">' + (prevDays - i + 1) + '</span>');
            for (var d = 1; d <= days; d++) {
                var isToday = d === today.getDate() && m === today.getMonth() && y === today.getFullYear();
                var weekend = (offset + d - 1) % 7 === 6; // Friday
                cells.push('<span class="' + (isToday ? 'today' : '') + (weekend ? ' weekend' : '') + '">' + d + '</span>');
            }
            for (var n = 1; cells.length % 7; n++) cells.push('<span class="muted">' + n + '</span>');
            box.querySelector('.cal-days').innerHTML = cells.join('');
            box.querySelector('.cal-title').textContent = view.toLocaleDateString('en-US', monthName);
        }

        box.addEventListener('click', function (e) {
            var nav = e.target.closest('.cal-nav');
            if (nav) view.setMonth(view.getMonth() + Number(nav.dataset.step));
            else if (e.target.closest('.cal-today-btn')) view = new Date(today.getFullYear(), today.getMonth(), 1);
            else return;
            render();
        });
        render();
    })();
</script>
@endpush

{{-- inline: the layout's css stack is already printed when the header renders --}}
<style>
    .admin-calendar { width: 320px; padding: 18px; }
    .admin-calendar .cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .admin-calendar .cal-title { font-size: 16px; color: #222; }
    .admin-calendar .cal-nav { width: 34px; height: 34px; border: 0; border-radius: 50%; background: rgba(var(--bs-primary-rgb), .1); color: var(--bs-primary); }
    .admin-calendar .cal-nav:hover { background: var(--bs-primary); color: #fff; }
    .admin-calendar .cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; }
    .admin-calendar .cal-week span { font-size: 12px; font-weight: 600; color: #999; padding-bottom: 6px; }
    .admin-calendar .cal-days span { height: 36px; line-height: 36px; border-radius: 50%; font-size: 14px; color: #333; }
    .admin-calendar .cal-days span:not(.muted):hover { background: rgba(var(--bs-primary-rgb), .1); }
    .admin-calendar .cal-days .muted { color: #ccc; }
    .admin-calendar .cal-days .weekend { color: var(--bs-danger, #dc3545); }
    .admin-calendar .cal-days .today { background: var(--bs-primary) !important; color: #fff; font-weight: 700; box-shadow: 0 4px 12px rgba(var(--bs-primary-rgb), .4); }
    .admin-calendar .cal-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; border-top: 1px solid #eee; margin-top: 12px; padding-top: 12px; font-size: 13px; color: #777; }
    .admin-calendar .cal-today-btn { border: 0; background: var(--bs-primary); color: #fff; border-radius: 20px; padding: 5px 14px; font-size: 13px; }
</style>
