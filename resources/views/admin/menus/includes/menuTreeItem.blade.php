{{-- one menu item + its sub items (nestable tree, max 3 levels like the frontend header) --}}
<li class="dd-item" data-id="{{$item->id}}">
    <div class="dd-handle {{$item->menuName() ? '' : 'mt-missing'}}">
        <i class="fa-solid fa-grip-vertical mt-grip"></i>
        @if($item->icon)
        <span class="mt-icon">{!!$item->icon!!}</span>
        @elseif($item->imageFile)
        <img src="{{asset($item->image())}}" class="mt-img" alt="">
        @endif
        <span class="mt-name">{{$item->menuName() ?: 'Not Found'}}</span>
        <span class="mt-type">
            @if($item->menu_type==1) Page @elseif($item->menu_type==2) Post Category @elseif($item->menu_type==3) Theme Term @else Custom @endif
        </span>
    </div>
    <div class="mt-actions">
        <a href="{{route('admin.menusItemsAction',['edit',$item->id])}}" class="mt-edit" title="Edit"><i class="fa fa-edit"></i></a>
        <label class="mb-0" title="Select to delete"><input class="checkbox" type="checkbox" name="checkid[]" value="{{$item->id}}"></label>
    </div>
    @if($item->subMenus->count() && $level < 3)
    <ol class="dd-list">
        @foreach($item->subMenus as $sub)
        @include(adminTheme().'menus.includes.menuTreeItem',['item'=>$sub,'level'=>$level+1])
        @endforeach
    </ol>
    @endif
</li>
