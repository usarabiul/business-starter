{{--
    Role permission matrix from config/permissions.php (groups). Keys (permission[module][action]) are what the app checks, do not rename.
    "all" = can manage items added by other users too. "list" = can open the list (and see the menu).
    Params: $role, $readonly (Master Admin: everything shown checked, it always has all permissions)
--}}
@php($granted = json_decode($role->permission ?: '[]', true) ?: [])
@php($readonly = $readonly ?? false)
@php($groups = config('permissions.groups', []))

<div class="perm-wrap {{$readonly?'perm-readonly':''}}">
    <div class="perm-toolbar">
        <div>
            <strong>Permissions</strong>
            <span class="perm-count text-muted small ms-1"></span>
        </div>
        @unless($readonly)
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-success perm-all" data-check="1"><i class="fa fa-check-double"></i> Select all</button>
            <button type="button" class="btn btn-sm btn-outline-secondary perm-all" data-check="0"><i class="fa fa-times"></i> Clear</button>
        </div>
        @endunless
    </div>

    @foreach($groups as $groupName => $modules)
    <div class="perm-group">
        <div class="perm-group-title">{{$groupName}}</div>
        @foreach($modules as $module => [$label, $icon, $actions])
        <div class="perm-row">
            <div class="perm-module">
                <span class="perm-icon"><i class="fa {{$icon}}"></i></span>
                <span class="perm-label">{{$label}}</span>
                @unless($readonly)
                <label class="perm-rowall" title="Select all of {{$label}}">
                    <input type="checkbox" class="form-check-input perm-row-toggle"> All
                </label>
                @endunless
            </div>
            <div class="perm-actions">
                @foreach($actions as $action => $actionLabel)
                <label class="perm-pill" @if($action=='all') title="Can manage items added by other users too" @elseif($action=='list') title="Can open the list and see the menu" @endif>
                    <input type="checkbox" name="permission[{{$module}}][{{$action}}]" {{($readonly || isset($granted[$module][$action]))?'checked':''}} {{$readonly?'disabled':''}}>
                    <span><i class="fa fa-check"></i> {{$actionLabel}}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @endforeach
</div>

@once
@push('css')
<style type="text/css">
    .perm-toolbar { display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .perm-group { border: 1px solid #eef0f4; border-radius: 12px; margin-bottom: 16px; overflow: hidden; }
    .perm-group-title { background: #f8f9fc; padding: 10px 16px; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: .5px; color: #777; }
    .perm-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 20px; padding: 12px 16px; border-top: 1px solid #f1f2f6; }
    .perm-module { display: flex; align-items: center; gap: 10px; width: 260px; flex-shrink: 0; }
    .perm-icon { width: 34px; height: 34px; border-radius: 9px; background: #f1f2f6; color: #666; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .perm-label { font-weight: 600; color: #333; flex: 1; }
    .perm-rowall { font-size: 12px; color: #888; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; margin: 0; }
    .perm-rowall input { margin: 0; }
    .perm-actions { display: flex; flex-wrap: wrap; gap: 8px; flex: 1; }
    .perm-pill { margin: 0; cursor: pointer; position: relative; }
    .perm-pill input { position: absolute; opacity: 0; pointer-events: none; }
    .perm-pill span { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; border-radius: 20px; border: 1px solid #dfe3ea; background: #fff; color: #666; font-size: 13px; transition: all .15s; user-select: none; }
    .perm-pill span i { font-size: 10px; opacity: 0; width: 0; transition: all .15s; }
    .perm-pill:hover span { border-color: #28a745; }
    .perm-pill input:checked + span { background: #e8f6ec; border-color: #28a745; color: #1e7e34; }
    .perm-pill input:checked + span i { opacity: 1; width: 10px; }
    .perm-pill input:focus-visible + span { box-shadow: 0 0 0 3px rgba(40,167,69,.25); }
    .perm-readonly .perm-pill { cursor: default; }
    .perm-readonly .perm-pill:hover span { border-color: #dfe3ea; }
    .perm-readonly .perm-pill input:checked + span { border-color: #28a745; }
    @media (max-width: 767px) {
        .perm-module { width: 100%; }
        .perm-row { padding: 12px; }
    }
</style>
@endpush
@push('js')
<script type="text/javascript">
    $(function () {
        function permSync() {
            $('.perm-row').each(function () {
                var $boxes = $(this).find('.perm-actions input');
                $(this).find('.perm-row-toggle').prop('checked', $boxes.length && $boxes.filter(':checked').length === $boxes.length);
            });
            var $all = $('.perm-actions input');
            $('.perm-count').text('(' + $all.filter(':checked').length + ' of ' + $all.length + ' selected)');
        }
        $(document).on('change', '.perm-row-toggle', function () {
            $(this).closest('.perm-row').find('.perm-actions input').prop('checked', this.checked);
            permSync();
        });
        $(document).on('change', '.perm-actions input', permSync);
        $(document).on('click', '.perm-all', function () {
            $('.perm-actions input').prop('checked', $(this).data('check') == 1);
            permSync();
        });
        permSync();
    });
</script>
@endpush
@endonce
