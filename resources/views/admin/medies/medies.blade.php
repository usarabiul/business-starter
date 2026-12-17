@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle('Medias Library')}}</title>
@endsection @push('css')
<style type="text/css">
    /* Upload drop zone (whole box opens the file picker; files can be dropped too) */
    .fp-drop {
        display: block;
        border: 2px dashed #d5d9e2;
        border-radius: 14px;
        background: #fafbfd;
        padding: 30px 16px;
        text-align: center;
        cursor: pointer;
        margin: 0;
        transition: border-color .2s, background .2s;
    }
    .fp-drop:hover, .fp-drop.dragover { border-color: #28a745; background: #f1fbf4; }
    .fp-drop input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .fp-drop .fp-drop-icon {
        width: 64px; height: 64px; border-radius: 50%;
        background: #e8f6ec; color: #28a745;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 26px; margin-bottom: 10px;
    }
    .fp-drop .fp-drop-title { font-size: 16px; font-weight: 600; color: #333; margin: 0 0 4px; }
    .fp-drop .fp-drop-title span { color: #28a745; text-decoration: underline; }
    .fp-drop .fp-drop-hint { font-size: 12px; color: #888; margin: 0; }
    .upload-actions { display: flex; justify-content: center; margin-top: 12px; }
    .upload-actions .btn i { margin-right: 4px; }
    @media only screen and (max-width: 600px) {
        .fp-drop { padding: 22px 12px; }
        .upload-actions .ajax-btn-wrap, .upload-actions .btn { width: 100%; }
    }

    /* Media grid: columns follow screen width */
    ul.medialists {
        margin: 0;
        padding: 0;
        list-style: none;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: 10px;
    }
    ul.medialists li img {
        width: 100%;
    }
    ul.medialists li {
        border: 1px solid #e3e6ec;
        border-radius: 8px;
        overflow: hidden;
        cursor: pointer;
        position: relative;
        aspect-ratio: 1 / 1;
        background: #f6f7f9;
    }
    ul.medialists li .mediaImagediv img { height: 100%; object-fit: cover; }
    ul.medialists li:hover { border-color: #28a745; }

    .progressdivs {
    }
    .mediaImagediv {
        overflow: hidden;
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        opacity: 1;
        transition: opacity 0.1s;
    }

    /* File details modal */
    .md-modal { cursor: default; }
    .md-modal .modal-content { border: 0; border-radius: 14px; overflow: hidden; }
    .md-modal .modal-header { background: #f8f9fc; }
    .md-modal .modal-title { font-size: 1.05rem; }
    .md-modal .modal-title i { color: #6c757d; margin-right: 6px; }
    .md-preview { background: #f1f2f6; border-radius: 12px; height: 220px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    ul.medialists li .md-preview img { width: auto; max-width: 100%; max-height: 100%; object-fit: contain; }
    .md-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
    .md-chips span { background: #eef1f7; color: #555; border-radius: 20px; padding: 3px 10px; font-size: 12px; }
    .md-chips i { margin-right: 4px; opacity: .7; }
    .md-label { font-size: 12px; font-weight: 600; color: #888; text-transform: uppercase; margin-bottom: 4px; }
    .md-url { background: #f8f9fc !important; font-size: 13px; }
    .md-copy { min-width: 92px; transition: background .2s, border-color .2s; }
    .md-copy.copied { background: #28a745; border-color: #28a745; }
    .md-info { display: grid; grid-template-columns: 110px 1fr; gap: 8px 12px; margin: 0; font-size: 14px; }
    .md-info dt { font-weight: 600; color: #888; }
    .md-info dd { margin: 0; color: #333; word-break: break-word; }
    .md-info dd p:last-child { margin-bottom: 0; }

    @media only screen and (max-width: 600px) {
        .md-info { grid-template-columns: 1fr; gap: 2px; }
        .md-info dd { margin-bottom: 8px; }
        .md-preview { height: 180px; }
    }

    @media only screen and (max-width: 600px) {
        ul.medialists { grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 6px; }
    }
</style>
@endpush @section('contents')

<div class="page-titles">
    <ol class="breadcrumb">
        <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
        <li class="breadcrumb-item">Media Assests</li>
    </ol>
</div>


        <div class="row">
            <div class="col-md-12">
                @include(adminTheme().'alerts')

                @can('medies.add')
                <div class="card">
                    <div class="card-content">
                        <div class="card-body">
                            <form action="{{route('admin.mediesCreate')}}" method="post" enctype="multipart/form-data" class="ajax-form" data-refresh="#mediaListBox" data-reset-on-success>
                                @csrf
                                <label class="fp-drop" id="mediaDrop">
                                    <input type="file" name="images[]" multiple="" required
                                        accept="image/*,.pdf,.docx,.zip,.rar,.mp4,.webm,.mov,.wmv,.mp3"
                                        data-file-preview="#mediaPreview" data-max-mb="25" />
                                    <span class="fp-drop-icon"><i class="fa fa-cloud-upload-alt"></i></span>
                                    <p class="fp-drop-title">Drag &amp; drop files here or <span>browse</span></p>
                                    <p class="fp-drop-hint">Images, PDF, DOCX, ZIP, RAR, MP4, WEBM, MOV, WMV, MP3 · max 25 MB each · pick again to add more</p>
                                </label>
                                <div id="mediaPreview"></div>
                                <div class="upload-actions">
                                    <button type="submit" class="btn btn-success" data-loading-text="Uploading..."><i class="fa fa-upload"></i> Upload</button>
                                </div>
                                <div class="ajax-form-message mt-3"></div>
                            </form>
                        </div>
                    </div>
                </div>
                @endcan

                <form action="{{route('admin.medies')}}" class="mediaAllForm" >
                    <input type="hidden" name="actionType" value="allDelete">
                    <div class="card">
                        <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                            <h4 class="card-title">Media All 
                                @can('medies.delete')
                                <a href="javascript:void(0)" class="btn btn-sm btn-danger mediaAllDeleted">Delete</a>
                                @endcan
                            </h4>
                        </div>
                        <div class="card-content">
                            <div class="ajax-form-message" id="mediaMessage"></div>
                            <div class="card-body moremediesDiv" id="mediaListBox">
                                <div class="dataLastPage" data-lastpage="{{$medies->lastPage()}}" data-nowpage="1"></div>
                                <ul class="postsAuto medialists">
                                    @include(adminTheme().'medies.includes.mediesAll')
                                </ul>
                                <div class="text-center mt-2" style="display: none;">
                                    <div class="loader"><i class="fa fa-spin fa-spinner"></i></div>
                                </div>
                                @if($medies->lastPage() > 1)
                                <div>
                                    <p class="moremedies">
                                        <span class="badge" style="color: white; background: #1c84c6; cursor: pointer;">More ..</span>
                                    </p>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

@endsection @push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>

<script type="text/javascript">
    $(".progressdivs1").hide();
    $(document).ready(function () {
        
        
        // Delete selected files (ajax), then reload the list
        $(".mediaAllDeleted").click(function () {
            var $form = $("form.mediaAllForm");
            if (!$form.find("input[name='mediaid[]']:checked").length) {
                $.ajaxUi.clearAlerts();
                $('#mediaMessage').html($.ajaxUi.alertHtml('danger', 'Please select at least one file.'));
                return false;
            }
            if (!confirm("Are you sure you want to delete selected files?")) return false;
            var $btn = $(this).addClass('disabled');
            $.get($form.attr('action'), $form.serialize()).done(function (res) {
                $.ajaxUi.clearAlerts();
                $('#mediaMessage').html($.ajaxUi.alertHtml(res.success === false ? 'danger' : 'success', res.message || 'Deleted.'));
                $.ajaxUi.refreshParts('#mediaListBox');
            }).fail(function (xhr) {
                $.ajaxUi.clearAlerts();
                $('#mediaMessage').html($.ajaxUi.alertHtml('danger', $.ajaxUi.errorMessage(xhr)));
            }).always(function () {
                $btn.removeClass('disabled');
            });
        });

        // Copy file url: button shows "Copied" then goes back
        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            var $tmp = $('<textarea style="position:fixed;opacity:0;">').val(text).appendTo('body');
            $tmp[0].select();
            var ok = document.execCommand('copy');
            $tmp.remove();
            return ok ? $.Deferred().resolve().promise() : $.Deferred().reject().promise();
        }

        $(document).on("click", ".md-copy", function () {
            var $btn = $(this);
            clearTimeout($btn.data('timer'));
            $.when(copyText($btn.data('copy'))).done(function () {
                $btn.addClass('copied').html('<i class="fa fa-check"></i> <span>Copied</span>');
            }).fail(function () {
                $btn.closest('.input-group').find('.md-url').select();
                $btn.html('<i class="fa fa-times"></i> <span>Failed</span>');
            }).always(function () {
                $btn.data('timer', setTimeout(function () {
                    $btn.removeClass('copied').html('<i class="fa fa-copy"></i> <span>Copy</span>');
                }, 1500));
            });
        });

        $(document).on("click", ".md-url", function () { this.select(); });

        $(".moremediesDiv").on("click", ".moremedies", function () {
            var LP = $(".dataLastPage").attr("data-lastpage");
            var pageWall = parseInt($(".dataLastPage").attr("data-nowpage"));

            if (pageWall < LP) {
                pageWall = pageWall + 1;
                $(".dataLastPage").attr("data-nowpage", pageWall);

                var dataUrl = $(".dataLastPage").attr("data-url");

                if (typeof dataUrl !== typeof undefined && dataUrl !== false) {
                    var url = dataUrl;
                } else {
                    var url = "";
                }

                getPosts(pageWall, url);
            } else {
                $(".moremedies").empty().append("NO Data");
            }

            function getPosts(pageWall, url) {
                $.ajax({
                    url: url + "?page=" + pageWall,
                    dataType: "json",
                    beforeSend: function () {
                        $(".loading").show();
                        $(".loader").show();
                    },
                    complete: function () {
                        $(".loading").hide();
                        $(".loader").hide();
                    },
                })
                    .done(function (data) {
                        $(".postsAuto").append(data.view);

                        // location.hash = pageWall;
                    })
                    .fail(function () {
                        $(".moremedies").html("No More Data.");
                    });
            }
        });
    });
</script>
@endpush
