<form action="{{route('admin.menusItemsPost',$menu->id)}}" method="post" class="ajax-form" data-refresh="#menuItems" data-reset-on-success>
    @csrf
    <input type="hidden" name="parent" value="{{$parent->id}}" />
    <div class="mb-3">
        <label class="form-label">Menu Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control {{$errors->has('menuname')?'error':''}}" name="menuname" data-maxlength="200" placeholder="e.g. Hot Deals" value="{{old('menuname')}}" required />
        @if ($errors->has('menuname'))
        <div class="invalid-feedback">{{ $errors->first('menuname') }}</div>
        @endif
    </div>
    <div class="mb-3">
        <label class="form-label">Menu Link <span class="text-danger">*</span></label>
        <input type="text" class="form-control {{$errors->has('menulink')?'error':''}}" name="menulink" data-maxlength="250" placeholder="e.g. shop?on_sale=1 or https://..." value="{{old('menulink')}}" required />
        @if ($errors->has('menulink'))
        <div class="invalid-feedback">{{ $errors->first('menulink') }}</div>
        @endif
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-plus"></i> Add to Menu</button>
</form>
