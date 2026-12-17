/*
 * Ajax Table (needs ajax-form.js loaded first)
 *
 * <form class="ajax-filter" data-target="#usersTable"> ...filters... </form>
 * <div class="ajax-table-message"></div>                     (optional: alerts go here)
 * <div id="usersTable" class="ajax-table"> ...table + pagination + bulk form... </div>
 *
 * The page is fetched again and only #usersTable is swapped (no controller change for listing).
 *  - Filter: submit, select/date change, typing (debounce) => reload, URL updated
 *  - Pagination links (.pager a, .pagination a) inside the table => reload
 *  - <a data-filter-name="status" data-filter-value="active"> => set filter field and reload
 *  - <a href="..." data-ajax-load="#usersTable"> => clear filters and load href (refresh button)
 *  - <form class="ajax-bulk"> inside table (action + checkid[]) => JSON {success, message, redirect?}, then reload or go to redirect
 *    <option data-no-confirm> runs the action without the confirm box
 *  - <a class="ajax-row-action" data-confirm="..."> inside table => JSON {success, message}, then reload
 */
(function ($) {

    var pushed = false;

    function alertHtml(type, message) {
        return $.ajaxUi.alertHtml(type, message);
    }

    function showMessage($table, type, message) {
        var $box = $table.data('message') ? $($table.data('message')) : $table.prevAll('.ajax-table-message').first();
        if (!$box.length) {
            $box = $('<div class="ajax-table-message"></div>').insertBefore($table);
        }
        $.ajaxUi.clearAlerts();
        $box.html(alertHtml(type, message));
    }

    function currentUrl($table) {
        return $table.data('url') || window.location.href;
    }

    function filterFormOf($table) {
        return $('form.ajax-filter[data-target="#' + $table.attr('id') + '"]');
    }

    function updateCounter() {
        if (typeof window.updateCounter === 'function') window.updateCounter();
    }

    function load($table, url, push) {
        var old = $table.data('xhr');
        if (old) old.abort();

        $table.addClass('ajax-table-loading');
        var xhr = $.ajax({url: url, dataType: 'html'}).done(function (html) {
            var $new = $('<div>').append($.parseHTML(html)).find('#' + $table.attr('id'));
            if (!$new.length) {
                window.location.href = url;
                return;
            }
            $table.html($new.html()).data('url', url);
            if (push && url !== window.location.href) {
                history.pushState({ajaxTable: true}, '', url);
                pushed = true;
            }
            $.ajaxUi.afterSwap($table);
        }).fail(function (xhr) {
            if (xhr.statusText === 'abort') return;
            showMessage($table, 'danger', 'Failed to load data. Please try again.');
        }).always(function () {
            $table.removeClass('ajax-table-loading');
        });
        $table.data('xhr', xhr);
    }

    function reload($table) {
        load($table, currentUrl($table), false);
    }

    // ---------- Filter ----------
    function submitFilter($form) {
        var $table = $($form.data('target'));
        var params = $.grep($form.serializeArray(), function (f) { return f.value !== ''; });
        var url = $form.attr('action').split('?')[0] + (params.length ? '?' + $.param(params) : '');
        load($table, url, true);
    }

    $(document).on('submit', 'form.ajax-filter', function (e) {
        e.preventDefault();
        submitFilter($(this));
    });

    $(document).on('change', 'form.ajax-filter select, form.ajax-filter input[type=date]', function () {
        submitFilter($(this).closest('form'));
    });

    $(document).on('input', 'form.ajax-filter input[type=text], form.ajax-filter input[type=search]', function () {
        var $form = $(this).closest('form');
        clearTimeout($form.data('timer'));
        $form.data('timer', setTimeout(function () { submitFilter($form); }, 500));
    });

    // link inside the table, or outside with data-target="#tableId"
    $(document).on('click', '[data-filter-name]', function (e) {
        var $table = $(this).closest('.ajax-table');
        if (!$table.length) $table = $($(this).data('target'));
        var $form = filterFormOf($table);
        if (!$form.length) return;
        e.preventDefault();
        $(this).closest('ul').find('a').removeClass('fw-bold');
        $(this).addClass('fw-bold');
        var name = $(this).data('filter-name');
        var $field = $form.find('[name="' + name + '"]');
        if (!$field.length) $field = $('<input type="hidden">').attr('name', name).appendTo($form);
        $field.val($(this).data('filter-value') || '');
        submitFilter($form);
    });

    // ---------- Links ----------
    $(document).on('click', '.ajax-table .pager a, .ajax-table .pagination a', function (e) {
        e.preventDefault();
        load($(this).closest('.ajax-table'), $(this).attr('href'), true);
    });

    $(document).on('click', 'a[data-ajax-load]', function (e) {
        var $table = $($(this).data('ajax-load'));
        if (!$table.length) return;
        e.preventDefault();
        var $form = filterFormOf($table);
        $form.find('input:not([type=hidden]), select, textarea').val('');
        $form.find('input[type=hidden]:not([name=_token])').val('');
        $table.prevAll('.ajax-table-message').first().empty();
        load($table, $(this).attr('href'), true);
    });

    // ---------- Check all ----------
    $(document).on('change', '.ajax-table #checkall', function () {
        $(this).closest('.ajax-table').find("input[name='checkid[]']").prop('checked', this.checked);
        updateCounter();
    });

    $(document).on('change', ".ajax-table input[name='checkid[]']", updateCounter);

    // ---------- Bulk action ----------
    $(document).on('submit', '.ajax-table form.ajax-bulk', function (e) {
        e.preventDefault();
        var $form = $(this), $table = $form.closest('.ajax-table');
        var $btn = $form.find('[type=submit], button:not([type])').first();

        if (!$form.find('[name=action]').val()) {
            showMessage($table, 'danger', 'Please select an action.');
            return;
        }
        if (!$form.find("input[name='checkid[]']:checked").length) {
            showMessage($table, 'danger', 'Please select at least one item.');
            return;
        }
        // <option data-no-confirm> (e.g. Print Invoice) runs without asking
        var noConfirm = $form.find('[name=action] option:selected').is('[data-no-confirm]');
        if (!noConfirm && !confirm($form.data('confirm') || 'Are you sure you want to do this action?')) return;

        var html = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span>');

        $.ajax({
            url: $form.attr('action'),
            type: $form.attr('method') || 'GET',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            showMessage($table, res.success === false ? 'danger' : 'success', res.message || 'Action completed.');
            if (res.success !== false && res.redirect) { window.location.href = res.redirect; return; }
            if (res.success !== false) reload($table);
        }).fail(function (xhr) {
            showMessage($table, 'danger', $.ajaxUi.errorMessage(xhr));
        }).always(function () {
            $btn.prop('disabled', false).html(html);
        });
    });

    // ---------- Row action (delete / remove) ----------
    $(document).on('click', '.ajax-table a.ajax-row-action', function (e) {
        e.preventDefault();
        var $link = $(this), $table = $link.closest('.ajax-table');
        var ask = $link.data('confirm'); // data-confirm="false" => no confirm (e.g. approve toggle)
        if (ask !== false && !confirm(ask || 'Are you sure?')) return;

        $table.addClass('ajax-table-loading');
        $.ajax({
            url: $link.attr('href'),
            type: $link.data('method') || 'GET',
            dataType: 'json'
        }).done(function (res) {
            // no message from server (e.g. media delete) => the removed row is enough
            if (res.success === false) showMessage($table, 'danger', res.message || 'Action failed.');
            else if (res.message) showMessage($table, 'success', res.message);
            else $.ajaxUi.clearAlerts();
            reload($table);
        }).fail(function (xhr) {
            showMessage($table, 'danger', $.ajaxUi.errorMessage(xhr));
            $table.removeClass('ajax-table-loading');
        });
    });

    // Browser back/forward after ajax navigation => load that URL normally
    $(window).on('popstate', function () {
        if (pushed) window.location.reload();
    });

    $(function () {
        $('<style>.ajax-table{transition:opacity .2s}.ajax-table-loading{opacity:.5;pointer-events:none}</style>').appendTo('head');
    });

})(jQuery);
