@push('css')
<style type="text/css">
    .cm-list{display:flex;flex-direction:column;gap:12px;}
    .cm-item{display:flex;gap:12px;padding:14px;border:1px solid #eef0f4;border-radius:12px;background:#fff;transition:box-shadow .2s;}
    .cm-item:hover{box-shadow:0 4px 16px rgba(0,0,0,.06);}
    .cm-item.cm-pending{background:#fff8f8;border-color:#ffd9de;}
    .cm-check{padding-top:12px;}
    .cm-avatar{width:44px;height:44px;flex:0 0 44px;border-radius:50%;object-fit:cover;background:#f1f2f6;}
    .cm-body{flex:1;min-width:0;}
    .cm-head{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;}
    .cm-name{font-weight:600;color:#3d4465;}
    .cm-date{color:#a0a4b8;font-size:12px;}
    .cm-meta{color:#8a8fa3;font-size:12px;margin-top:2px;word-break:break-all;}
    .cm-meta a{color:#8a8fa3;}
    .cm-text{margin:8px 0 6px;color:#555;white-space:normal;word-break:break-word;}
    .cm-actions{margin-left:auto;display:flex;flex-wrap:wrap;gap:6px;}
    .cm-actions .btn{padding:3px 10px;font-size:12px;border-radius:20px;}
    .cm-post{display:inline-flex;align-items:center;gap:6px;font-size:12px;background:#f5f6fa;border-radius:20px;padding:3px 10px;color:#555;max-width:100%;}
    .cm-post span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .cm-replies{margin:10px 0 0 22px;padding-left:16px;border-left:2px solid #f0e3e8;display:flex;flex-direction:column;gap:10px;}
    .cm-replies .cm-item{padding:10px;border-radius:10px;}
    .cm-replies .cm-avatar{width:34px;height:34px;flex-basis:34px;}
    .cm-pill{font-size:11px;border-radius:20px;padding:2px 8px;}
    .cm-empty{text-align:center;color:#b5b9c7;padding:40px 10px;}
    .cm-empty i{font-size:40px;display:block;margin-bottom:8px;}
    .cm-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;}
    .cm-toolbar .statuslist{margin:0;}
    .cm-stars{margin-top:4px;font-size:13px;color:#555;}
    .cm-stars .fa-star{color:#dfe1e8;}
    .cm-stars .fa-star.on{color:#f6b500;}
    .rv-summary{display:flex;flex-wrap:wrap;gap:20px;align-items:center;}
    .rv-avg{text-align:center;min-width:110px;}
    .rv-avg .num{font-size:2.4rem;font-weight:700;color:#3d4465;line-height:1;}
    .rv-bars{flex:1;min-width:200px;}
    .rv-bar{display:flex;align-items:center;gap:8px;font-size:12px;color:#8a8fa3;margin:3px 0;}
    .rv-bar .track{flex:1;height:8px;background:#f1f2f6;border-radius:8px;overflow:hidden;}
    .rv-bar .fill{height:100%;background:#f6b500;border-radius:8px;}
    .rv-bar a{color:#8a8fa3;white-space:nowrap;}
    .rv-pick{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:4px;}
    .rv-pick input{display:none;}
    .rv-pick label{font-size:24px;color:#dfe1e8;cursor:pointer;margin:0;}
    .rv-pick input:checked ~ label, .rv-pick label:hover, .rv-pick label:hover ~ label{color:#f6b500;}
    @media (max-width: 575px){
        .cm-item{padding:10px;gap:8px;}
        .cm-avatar{width:36px;height:36px;flex-basis:36px;}
        .cm-actions{margin-left:0;width:100%;}
        .cm-replies{margin-left:8px;padding-left:10px;}
    }
</style>
@endpush
