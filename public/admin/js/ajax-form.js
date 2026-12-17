/*
 * Ajax Form
 * Usage: <form class="ajax-form" ...> — every submit button in the form gets:
 *  - loading state while submitting (no double submit)
 *  - success / error alert (with close) just above the clicked button,
 *    or inside a custom place: <button data-message-target="#id"> or a <div class="ajax-form-message"></div>
 *    (the one nearest to the clicked button is used)
 *  - Laravel validation errors (422) under each field
 *  - submit disabled until all [required] fields are filled
 * Server should return JSON: {success: true, message: '...', images: {key: url}}
 *  optional: redirect: url (go after success), fill: {name: value} (set field values),
 *            deleteUrls: {key: url} (update/show delete link), fields with data-clear-on-success get emptied
 * Form options: data-refresh="#id1,#id2" (reload these parts of the page after success),
 *               data-reset-on-success (reset whole form after success)
 * Events: form gets 'ajax:success' (res) after a successful save; reloaded parts get 'ajax:swapped'.
 * TinyMCE editors are saved into their textarea before submit.
 * Field limit: data-maxlength="200" shows error while typing and blocks submit (text is not cut).
 * Image previews: <img data-preview="key">, delete link: <a data-preview-delete="key">
 */
(function ($) {

    var REQUIRED_MSG = 'Please fill up all required fields.';

    function fieldName(name) {
        // Laravel "items.0.name" => "items[0][name]"
        var parts = name.split('.');
        return parts.length > 1 ? parts[0] + '[' + parts.slice(1).join('][') + ']' : name;
    }

    function alertHtml(type, message) {
        return '<div class="alert alert-' + type + ' alert-dismissible fade show ajax-form-alert mb-3">'
            + '<strong>' + (type === 'success' ? 'Success!' : 'Oops!') + '</strong> ' + $('<span>').text(message).html()
            + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            + '</div>';
    }

    // Where to show messages for a button:
    // 1) <button data-message-target="#id">  2) nearest .ajax-form-message inside the form  3) null => default (around button)
    function messageBox($form, $btn) {
        var target = $btn.data('message-target');
        if (target && $(target).length) return $(target).first();
        var $box = $();
        $btn.parentsUntil($form.parent()).each(function () {
            $box = $(this).find('.ajax-form-message').first();
            return !$box.length;
        });
        return $box.length ? $box : null;
    }

    function showAlert($form, $btn, type, message) {
        var $box = messageBox($form, $btn);
        if ($box) $box.append(alertHtml(type, message));
        else $btn.closest('.ajax-btn-wrap').before(alertHtml(type, message));
    }

    function showRequiredMsg($form, $btn) {
        var html = '<div class="text-danger small mt-2 ajax-required-msg">' + REQUIRED_MSG + '</div>';
        clearAlerts();
        emptyRequired($form).addClass('is-invalid ajax-required-empty');
        var $box = messageBox($form, $btn);
        if ($box) $box.append(html);
        else $btn.closest('.ajax-btn-wrap').append(html);
    }

    function emptyRequired($form) {
        return $form.find('[required]').filter(function () {
            var $f = $(this);
            if ($f.is(':disabled')) return false;
            if ($f.is(':checkbox,:radio')) return !$form.find('[name="' + this.name + '"]:checked').length;
            return !$.trim($f.val());
        });
    }

    function toggleButtons($form) {
        if ($form.data('submitting')) return;
        var invalid = emptyRequired($form).length > 0;
        $form.find('.ajax-btn-wrap > [type=submit]').prop('disabled', invalid);
        if (!invalid) {
            $form.find('.ajax-required-msg').remove();
            $form.find('.ajax-required-empty').removeClass('is-invalid ajax-required-empty');
        }
    }

    // User friendly message for failed request. Server/DB error details are never shown (only in console).
    function errorMessage(xhr) {
        var res = xhr.responseJSON || {};
        if (xhr.status === 419) return 'Session expired. Please reload the page.';
        if (xhr.status === 403) return 'You are not allowed to do this.';
        if (xhr.status === 404) return 'Not found. It may already be deleted.';
        if (xhr.status === 413) return 'File is too large to upload.';
        if (xhr.status === 0) return 'Network error. Please check your connection.';
        if (xhr.status >= 500) {
            if (window.console) console.error('Server error:', res.message || xhr.statusText, res);
            return 'Server error. Please try again later.';
        }
        return res.message || 'Something went wrong. Please try again.';
    }

    // Only the last action's message stays: remove every alert on the page (ajax + page-load flash)
    function clearAlerts() {
        $('.ajax-form-alert, .flash-alert, .ajax-required-msg').remove();
    }

    function clearErrors($form) {
        $form.find('.ajax-form-alert, .ajax-required-msg').remove();
        $form.find('.ajax-invalid-feedback').remove();
        $form.find('.invalid-feedback.d-block').removeClass('d-block');
        $form.find('.is-invalid').removeClass('is-invalid ajax-required-empty');
    }

    // Field inside .input-group (e.g. password + eye icon) => feedback goes after the group
    function feedbackAnchor($field) {
        var $group = $field.closest('.input-group');
        return $group.length ? $group : $field;
    }

    function showFieldError($form, name, message) {
        var $field = $form.find('[name="' + fieldName(name) + '"], [name="' + fieldName(name) + '[]"]').first();
        var row = name.match(/^(.+)\.(\d+)$/);
        // "images.2" on a multi file input with preview => mark the 3rd tile
        var $multi = row ? $form.find('input[type=file][data-file-preview][name="' + fieldName(row[1]) + '[]"]') : $();
        if ($multi.length) {
            var $tile = $($multi.data('file-preview')).find('.fp-tile').eq(parseInt(row[2], 10));
            $tile.addClass('fp-error').find('.fp-size').text(message.replace(/^The [\w.]+ field /, ''));
            return true;
        }
        if (!$field.length && row) {
            // "imageName.2" => 3rd <input name="imageName[]">
            $field = $form.find('[name="' + fieldName(row[1]) + '[]"]').eq(parseInt(row[2], 10));
        }
        // no field on the page (or only a hidden input) => caller shows the message in the alert
        if (!$field.length || $field.is('[type=hidden]')) return false;
        setFieldError($field, message);
        return true;
    }

    function setFieldError($field, message) {
        $field.addClass('is-invalid');
        var $anchor = feedbackAnchor($field);
        var $feedback = $anchor.siblings('.invalid-feedback');
        if ($feedback.length) {
            $feedback.text(message).addClass('d-block');
        } else {
            $anchor.after('<div class="invalid-feedback d-block ajax-invalid-feedback">' + $('<span>').text(message).html() + '</div>');
        }
    }

    function setLoading($form, $btn, loading) {
        $form.data('submitting', loading);
        var $buttons = $form.find('.ajax-btn-wrap > [type=submit]');
        if (loading) {
            $buttons.prop('disabled', true);
            $btn.data('original-html', $btn.html())
                .html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> ' + ($btn.data('loading-text') || 'Saving...'));
        } else {
            $btn.html($btn.data('original-html'));
            $buttons.prop('disabled', false);
            toggleButtons($form);
        }
    }

    function init($form) {
        $form.find('[type=submit]').each(function () {
            if (!$(this).parent().hasClass('ajax-btn-wrap')) {
                $(this).wrap('<div class="ajax-btn-wrap"></div>');
            }
        });
        toggleButtons($form);
    }

    // Disabled buttons get no click event, so the wrapper catches it (button has pointer-events:none)
    $(document).on('click', 'form.ajax-form .ajax-btn-wrap', function (e) {
        var $wrap = $(this), $form = $wrap.closest('form');
        var $btn = $wrap.children('[type=submit]');
        if (!$btn.prop('disabled') || $form.data('submitting')) return;
        showRequiredMsg($form, $btn);
    });

    $(document).on('click', 'form.ajax-form [type=submit]', function () {
        $(this).closest('form').data('submitter', $(this));
    });

    $(document).on('input change', 'form.ajax-form :input', function () {
        var $f = $(this);
        if ($f.hasClass('is-invalid') && !$f.hasClass('ajax-required-empty')) {
            $f.removeClass('is-invalid');
            feedbackAnchor($f).siblings('.ajax-invalid-feedback').remove().end().siblings('.invalid-feedback').removeClass('d-block');
        }
        if ($f.hasClass('ajax-required-empty') && $.trim($f.val())) {
            $f.removeClass('is-invalid ajax-required-empty');
        }
        if ($f.is('[data-maxlength]')) {
            var msg = lengthError($f);
            if (msg) setFieldError($f, msg);
        }
        toggleButtons($f.closest('form'));
    });

    // <input data-maxlength="200"> => error while typing (text is never cut, unlike maxlength)
    function lengthError($f) {
        var max = parseInt($f.data('maxlength'), 10), len = ($f.val() || '').length;
        return len > max ? 'Must not be greater than ' + max + ' characters (now ' + len + ').' : null;
    }

    function tooLongFields($form) {
        return $form.find('[data-maxlength]').filter(function () { return !!lengthError($(this)); });
    }

    // Instant preview: <input type="file" data-preview-input="key"> => <img data-preview="key">
    $(document).on('change', 'input[type=file][data-preview-input]', function () {
        var $img = $('img[data-preview="' + $(this).data('preview-input') + '"]');
        if (!$img.length) return;
        if ($img.data('saved-src') === undefined) $img.data('saved-src', $img.attr('src'));
        var file = this.files && this.files[0];
        $img.attr('src', file && /^image\//.test(file.type) ? URL.createObjectURL(file) : $img.data('saved-src'));
    });

    // Ajax delete: <a href="..." class="ajax-delete" data-preview-delete="key" data-confirm="..." data-fallback="default-img-url">
    // Server returns {success, message, image} — image is the fallback src for img[data-preview="key"]
    // On success no message is shown (the removed image is enough); errors are shown
    $(document).on('click', 'a.ajax-delete', function (e) {
        e.preventDefault();
        var $link = $(this);
        if ($link.data('deleting')) return;
        if (!confirm($link.data('confirm') || 'Are you sure you want to delete this?')) return;

        var key = $link.data('preview-delete');
        var $box = $link.parent();
        clearAlerts();
        $link.data('deleting', true).data('original-html', $link.html())
            .html('<span class="spinner-border spinner-border-sm" role="status"></span>');

        $.ajax({
            url: $link.attr('href'),
            type: $link.data('method') || 'GET',
            dataType: 'json',
            headers: {'Accept': 'application/json'}
        }).done(function (res) {
            if (res.success === false) {
                $box.append(alertHtml('danger', res.message || 'Delete failed.'));
                return;
            }
            if (key) {
                var $img = $('img[data-preview="' + key + '"]');
                var src = res.image || $link.data('fallback');
                if (src) $img.attr('src', src).data('saved-src', src);
                else $img.remove();
                $('input[type=file][data-preview-input="' + key + '"]').val('');
            }
            $link.addClass('d-none');
        }).fail(function (xhr) {
            $box.append(alertHtml('danger', errorMessage(xhr)));
        }).always(function () {
            $link.data('deleting', false).html($link.data('original-html'));
        });
    });

    // After new html is placed: re-init drag sort and checkbox counter
    function afterSwap($el) {
        if ($.fn.sortable) {
            $el.find('.sortable').addBack('.sortable').sortable({handle: '.dragable'});
        }
        if (typeof window.updateCounter === 'function') window.updateCounter();
        $el.trigger('ajax:swapped'); // pages can re-init their widgets in the new html
    }

    // <form data-refresh="#items,#other"> => after success, reload this page and swap those parts
    function refreshParts(selectors) {
        var $parts = $(selectors);
        $parts.addClass('ajax-refreshing');
        $.ajax({url: window.location.href, dataType: 'html'}).done(function (html) {
            var $page = $('<div>').append($.parseHTML(html));
            $parts.each(function () {
                var $new = $page.find('#' + this.id);
                if (this.id && $new.length) {
                    $(this).html($new.html());
                    afterSwap($(this));
                }
            });
        }).always(function () {
            $parts.removeClass('ajax-refreshing');
        });
    }

    // ---------- Multi file preview ----------
    // <input type="file" name="images[]" multiple data-file-preview="#box" data-max-mb="25">
    // Shows a tile per file (image thumbnail or icon), each with a remove button.
    // Picking files again ADDS to the list. The input's FileList is rebuilt (DataTransfer) so
    // removed files are not uploaded. Cleared when the form is reset (after successful upload).
    var FILE_ICONS = {pdf: 'fa-file-pdf', doc: 'fa-file-word', docx: 'fa-file-word', zip: 'fa-file-archive', rar: 'fa-file-archive',
        mp4: 'fa-file-video', webm: 'fa-file-video', mov: 'fa-file-video', wmv: 'fa-file-video', mp3: 'fa-file-audio'};

    function fileSize(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function renderFilePreview(input) {
        var $input = $(input), $box = $($input.data('file-preview'));
        var files = $input.data('picked-files') || [];
        var maxMb = parseFloat($input.data('max-mb')) || 0;
        $box.find('img[data-blob]').each(function () { URL.revokeObjectURL($(this).attr('src')); });
        $box.empty();
        if (!files.length) return;

        var total = 0, $grid = $('<div class="fp-grid"></div>');
        $.each(files, function (i, file) {
            total += file.size;
            var big = maxMb && file.size > maxMb * 1048576;
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            var $tile = $('<div class="fp-tile"></div>').toggleClass('fp-error', !!big).attr('title', file.name);
            if (/^image\//.test(file.type)) {
                $tile.append($('<img data-blob>').attr('src', URL.createObjectURL(file)));
            } else {
                $tile.append('<div class="fp-icon"><i class="fa ' + (FILE_ICONS[ext] || 'fa-file') + '"></i><span>' + $('<span>').text(ext.toUpperCase()).html() + '</span></div>');
            }
            $tile.append($('<div class="fp-name"></div>').text(file.name));
            $tile.append('<div class="fp-size">' + (big ? 'Too large (max ' + maxMb + ' MB)' : fileSize(file.size)) + '</div>');
            $tile.append($('<button type="button" class="fp-remove" title="Remove">&times;</button>').attr('data-index', i));
            $grid.append($tile);
        });
        $box.append('<div class="fp-summary">' + files.length + ' file' + (files.length > 1 ? 's' : '') + ' selected · ' + fileSize(total) +
            ' <a href="javascript:void(0)" class="fp-clear">Remove all</a></div>').append($grid);
    }

    function setPickedFiles(input, files) {
        $(input).data('picked-files', files);
        if (window.DataTransfer) {
            var dt = new DataTransfer();
            $.each(files, function (i, f) { dt.items.add(f); });
            input.files = dt.files;
        }
        renderFilePreview(input);
        $(input).trigger('input'); // re-check required => submit button state
    }

    $(document).on('change', 'input[type=file][data-file-preview]', function () {
        var picked = $(this).data('picked-files') || [];
        $.each(this.files, function (i, f) {
            var dup = picked.some(function (p) { return p.name === f.name && p.size === f.size && p.lastModified === f.lastModified; });
            if (!dup) picked.push(f);
        });
        setPickedFiles(this, picked);
    });

    $(document).on('click', '.fp-remove', function () {
        var input = $('input[type=file][data-file-preview="#' + $(this).closest('[id]').attr('id') + '"]')[0];
        if (!input) return;
        var files = ($(input).data('picked-files') || []).slice();
        files.splice(parseInt($(this).data('index'), 10), 1);
        setPickedFiles(input, files);
    });

    $(document).on('click', '.fp-clear', function () {
        var input = $('input[type=file][data-file-preview="#' + $(this).closest('[id]').attr('id') + '"]')[0];
        if (input) setPickedFiles(input, []);
    });

    // <label class="fp-drop"><input type="file" data-file-preview ...></label> => files can be dropped on it
    $(document).on('dragenter dragover', '.fp-drop', function (e) {
        e.preventDefault();
        $(this).addClass('dragover');
    }).on('dragleave dragend', '.fp-drop', function (e) {
        if (!this.contains(e.relatedTarget)) $(this).removeClass('dragover');
    }).on('drop', '.fp-drop', function (e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        var input = $(this).find('input[type=file]')[0];
        var dropped = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
        if (!input || !dropped || !dropped.length) return;
        var accept = ($(input).attr('accept') || '').toLowerCase().split(',').map($.trim).filter(Boolean);
        var dt = new DataTransfer();
        $.each(dropped, function (i, f) {
            var ext = '.' + f.name.split('.').pop().toLowerCase();
            var ok = !accept.length || accept.some(function (a) {
                return a === ext || (a.slice(-2) === '/*' ? f.type.indexOf(a.slice(0, -1)) === 0 : a === f.type);
            });
            if (ok) dt.items.add(f);
        });
        if (!dt.files.length) return;
        if (!input.multiple) { while (dt.items.length > 1) dt.items.remove(1); }
        input.files = dt.files;
        $(input).trigger('change');
    });

    // form reset (after upload) => clear list and previews
    $(document).on('reset', 'form', function () {
        var form = this;
        setTimeout(function () {
            $(form).find('input[type=file][data-file-preview]').each(function () {
                $(this).data('picked-files', []);
                renderFilePreview(this);
            });
        }, 0);
    });

    function restorePreviews($form) {
        $form.find('input[type=file][data-preview-input]').each(function () {
            var $img = $('img[data-preview="' + $(this).data('preview-input') + '"]');
            if ($img.data('saved-src') !== undefined) $img.attr('src', $img.data('saved-src'));
        });
    }

    $(document).on('submit', 'form.ajax-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.data('submitting')) return;

        var $btn = $form.data('submitter') || $form.find('.ajax-btn-wrap > [type=submit]').first();
        $form.removeData('submitter');

        clearAlerts();
        clearErrors($form);
        if (emptyRequired($form).length) {
            showRequiredMsg($form, $btn);
            return;
        }
        var $tooLong = tooLongFields($form);
        if ($tooLong.length) {
            showAlert($form, $btn, 'danger', 'Validation error. Please check the highlighted fields.');
            $tooLong.each(function () { setFieldError($(this), lengthError($(this))); });
            return;
        }

        setLoading($form, $btn, true);
        if (window.tinymce) window.tinymce.triggerSave();

        $.ajax({
            url: $form.attr('action'),
            type: $form.attr('method') || 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: {'Accept': 'application/json'}
        }).done(function (res) {
            showAlert($form, $btn, res.success === false ? 'danger' : 'success', res.message || 'Saved successfully.');
            if (res.success === false) {
                $form.find('input[type=file]').not('[data-file-preview]').val('');
                return;
            }
            $form.find('input[type=file]').val('');
            $form.find('input[type=file][data-file-preview]').each(function () { $(this).data('picked-files', []); renderFilePreview(this); });
            $form.trigger('ajax:success', [res]); // e.g. close a popup after save
            if (res.redirect) {
                setTimeout(function () { window.location.href = res.redirect; }, 600);
            }
            $form.find('[data-clear-on-success]').val('');
            if ($form.is('[data-reset-on-success]')) {
                $form[0].reset();
                if ($.fn.selectpicker) $form.find('.selectpicker').selectpicker('refresh');
                toggleButtons($form);
            }
            if ($form.data('refresh')) refreshParts($form.data('refresh'));
            $.each(res.fill || {}, function (name, value) {
                $form.find('[name="' + name + '"]').val(value);
            });
            $.each(res.images || {}, function (key, url) {
                if (url) {
                    $('[data-preview="' + key + '"]').attr('src', url).data('saved-src', url);
                    $('[data-preview-delete="' + key + '"]').removeClass('d-none');
                }
            });
            $.each(res.deleteUrls || {}, function (key, url) {
                var $link = $('[data-preview-delete="' + key + '"]');
                if (url) $link.attr('href', url).removeClass('d-none');
                else $link.addClass('d-none');
            });
        }).fail(function (xhr) {
            var res = xhr.responseJSON || {};
            restorePreviews($form);
            $form.find('input[type=file]').not('[data-file-preview]').val(''); // picked files stay so a bad one can be removed
            if (xhr.status === 422 && res.errors) {
                var hidden = [];
                $.each(res.errors, function (name, messages) {
                    if (!showFieldError($form, name, messages[0]) && $.inArray(messages[0], hidden) < 0) hidden.push(messages[0]);
                });
                showAlert($form, $btn, 'danger', hidden.length
                    ? hidden.join(' ') + (hidden.length < Object.keys(res.errors).length ? ' Also check the highlighted fields.' : '')
                    : 'Validation error. Please check the highlighted fields.');
            } else {
                showAlert($form, $btn, 'danger', errorMessage(xhr));
            }
        }).always(function () {
            setLoading($form, $btn, false);
        });
    });

    // shared with ajax-table.js
    $.ajaxUi = {alertHtml: alertHtml, errorMessage: errorMessage, clearAlerts: clearAlerts, afterSwap: afterSwap, refreshParts: refreshParts};

    $(function () {
        $('<style>.ajax-btn-wrap{display:inline-block}.ajax-btn-wrap>[type=submit]:disabled{pointer-events:none}.ajax-refreshing{opacity:.5;pointer-events:none;transition:opacity .2s}'
            + '.fp-summary{font-size:13px;color:#8a8fa3;margin:12px 0 8px}.fp-summary a{color:#e3445e;margin-left:8px}'
            + '.fp-grid{display:flex;flex-wrap:wrap;gap:10px}'
            + '.fp-tile{position:relative;width:110px;border:1px solid #e6e8ef;border-radius:10px;background:#fff;overflow:hidden;text-align:left}'
            + '.fp-tile img{width:100%;height:80px;object-fit:cover;display:block;background:#f4f5f8}'
            + '.fp-icon{height:80px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#f4f5f8;color:#8a8fa3;font-size:28px}'
            + '.fp-icon span{font-size:11px;font-weight:600;margin-top:2px}'
            + '.fp-name{font-size:11px;padding:4px 6px 0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#3d4465}'
            + '.fp-size{font-size:10px;padding:0 6px 5px;color:#a0a4b8}'
            + '.fp-tile.fp-error{border-color:#e3445e}.fp-tile.fp-error .fp-size{color:#e3445e;font-weight:600}'
            + '.fp-remove{position:absolute;top:4px;right:4px;width:22px;height:22px;border:0;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;font-size:15px;line-height:20px;padding:0;cursor:pointer}'
            + '.fp-remove:hover{background:#e3445e}'
            + '</style>').appendTo('head');
        $('form.ajax-form').each(function () { init($(this)); });
    });

})(jQuery);
