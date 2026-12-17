<?php

namespace App\Http\Controllers\Admin;

use Auth;
use Str;
use File;
use Session;
use Redirect,Response;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Attribute;
use App\Models\Post;
use App\Models\Media;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MenusController extends Controller
{
  
    //Menus Route

    public function menus(Request $r){
        
      $allPer = !Auth::user()->can('menus.all');
    
      $menus =Attribute::latest()->where('type',8)->where('parent_id',null)->where('status','<>','temp')
      ->where(function($q) use ($allPer) {
          // Check Permission
          if($allPer){
           $q->where('addedby_id',auth::id()); 
          }
      })
      ->select(['id','name','location','addedby_id','status'])
      ->paginate(100);
      return view(adminTheme().'menus.menusAll',compact('menus'));
      
    }

    public function menusAction(Request $r,$action,$id=null){

      //Add Menu  Start
        if($action=='create'){
            $menu =Attribute::latest()->where('type',8)->where('parent_id',null)->where('addedby_id',Auth::id())->where('status','temp')->first();
            if(!$menu){
            $menu =new Attribute();
            $menu->status ='temp';
            $menu->type =8;
            $menu->addedby_id =Auth::id();
            $menu->save();
            }else{
            $menu->created_at =Carbon::now();
            $menu->save();
            }
            
            return redirect()->route('admin.menusAction',['edit',$menu->id]);
        }
        //Add Menu  End
    
    
        if($r->ajax() && $action=='menuFilter'){

            // ids go to int columns, location/menulocation to varchar(100), addtype to tinyint
            $r->validate([
                'location' => 'nullable|max:100',
                'menulocation' => 'nullable|max:100',
                'addmenuitem' => 'nullable|integer',
                'addtype' => 'nullable|integer|between:0,3',
                'parentItem' => 'nullable|integer',
                'nextLavelMenu' => 'nullable|integer',
                'backmenuitem' => 'nullable|integer',
                'removeItem' => 'nullable|integer',
            ]);

            $menu =null;
            if($r->location){
                $menu =Attribute::where('type',8)->where('location',$r->location)->first();
            }
            
            if($r->addmenuitem){
                $menu =Attribute::where('type',8)->where('location',$r->menulocation)->first();
                if(!$menu){
                    $menu = new Attribute();
                    $menu->status ='active';
                    $menu->type =8;
                    $menu->location =$r->menulocation;
                    $menu->name=$r->menulocation;
                    $menu->addedby_id =Auth::id();
                    $menu->save();
                }
                
                $parent =Attribute::where('type',8)->find($menu->category_id);
                if(!$parent){
                    $parent =$menu;
                }
                
                
                if($r->parentItem && $menu->id!=$r->parentItem){
                    $menu =$menu->MenuItems()->find($r->parentItem);
                }
                if($menu){
                    $items =new  Attribute();
                    $items->parent_id=$menu->id;
                    $items->category_id=$parent->id;
                    $items->type=8;
                    $items->src_id= $r->addmenuitem;
                    $items->menu_type=$r->addtype?:0;
                    $items->status='active';
                    $items->addedby_id=auth::id();
                    $items->save();
                }
                
            }
            
            if($r->nextLavelMenu){
                $menu =Attribute::where('type',8)->where('location',$r->menulocation)->first();
                if($menu){
                    $menu =$menu->MenuItems()->find($r->nextLavelMenu);
                }
            }
            if($r->backmenuitem){
                $menu =Attribute::where('type',8)->find($r->backmenuitem);
            }
            
            if($r->removeItem){
                $menu =Attribute::where('type',8)->where('location',$r->menulocation)->first();
                if($menu){
                $item =$menu->MenuItems()->find($r->removeItem);
                if($item){
                    $this->deleteMenuAndSubItems($item);
                    //   $menu =Attribute::where('type',8)->find($item->parent_id);
                    //   $item->delete();
                }
                }
            }
            
            
            
            $menuView =View(adminTheme().'menus.includes.menuSelection',compact('menu'))->render();
            
            return Response()->json([
                'success' => true,
                'viewData' => $menuView
            ]);
        }
      
      
        $menu =Attribute::where('type',8)->find($id);
        if(!$menu){
            return $this->ajaxOrRedirect($r,false,'This Menu Are Not Found',redirect()->route('admin.menus'));
        }
        //Check Authorized User
        $allPer = !Auth::user()->can('menus.all');
        if($allPer && $menu->addedby_id!=Auth::id()){
          return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.menus'));
        }

        // sub levels are edited in the main tree now (old "+" sub pages)
        if($action=='edit' && $menu->parent_id && $menu->category_id){
            return redirect()->route('admin.menusAction',['edit',$menu->category_id]);
        }

        //Update Menu  Start
        if($action=='updateSerial'){
             if($r->menuids){

                for ($i =0; $i < count($r->menuids); $i++){
                    if($item =Attribute::find($r->menuids[$i])){
                    $item->view=$i;
                    $item->save();
                    }
                }
            }
            
            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->back());
            
        }
        if($action=='update'){
            $r->validate([
                'name' => 'required|max:200',
                'location' => 'nullable|max:100',
                'menuids.*' => 'nullable|integer',
                'tree' => 'nullable|json|max:100000',
                'checkid.*' => 'nullable|integer',
            ]);

            $parent =Attribute::where('type',8)->find($menu->category_id);
            if(!$parent){
                $parent =$menu;
            }

            if($r->location){
                $location =Attribute::where('type',8)->where('location', $r->location)->whereNotIn('id',[$parent->id])->get();
                if($location->count() > 0){
                    return $this->ajaxOrRedirect($r,false,'"'.$r->location.'" Already Use',back());
                }
            }

            $parent->name=$r->name;
            $parent->location=$r->location;
            $parent->status =$r->status?'active':'inactive';
            $parent->editedby_id =Auth::id();
            $parent->save();

            // drag & drop tree: [{id, children:[{id, children:[...]}]}] => parent + order of every item
            if($r->tree){
                $tree =json_decode($r->tree,true);
                if(is_array($tree)){
                    $this->saveMenuTree($tree,$parent->id,$parent->id,1);
                }
            }

            if($r->checkid){

                for ($i =0; $i < count($r->checkid); $i++){
                    if($item =Attribute::find($r->checkid[$i])){
                        //Menus sub Menu Delete
                        $this->deleteMenuAndSubItems($item);
                    }
                }
            }

            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back());
        }
        //Update Menu  End

        //Delete Menu  Start
        if($action=='delete'){

            $items=Attribute::where('type',8)->where('category_id',$menu->id)->where('status','<>','temp')->get();
            foreach ($items as $item) {
                //Menu  Media File Delete
                $medies =Media::where('src_type',3)->where('src_id',$item->id)->get();
                foreach ($medies as  $media) {
                    if(File::exists($media->file_url)){
                        File::delete($media->file_url);
                    }
                    $media->delete();
                }
                $item->delete();  
            }
            $menu->delete();

            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted!',redirect()->route('admin.menus'));
        }
        //Delete Menu End
        
        $pages =Post::latest()->where('type',0)->where('status','<>','temp')->get();
 
        $blogCategories =Attribute::latest()->where('type',6)->where('parent_id',null)->where('status','<>','temp')->get();
        // terms of the active theme package (destinations, departments ...)
        $productCategories =Attribute::whereIn('type',array_keys(\App\Support\Package::terms()))->where('parent_id',null)->where('status','<>','temp')->orderBy('type')->orderBy('name')->get();
        $parent =Attribute::where('type',8)->find($menu->category_id);
        if(!$parent){
            $parent =$menu;
        }
      
        return view(adminTheme().'menus.menuEdit',compact('menu','pages','blogCategories','productCategories','parent'));

    }
    
    
    // only items of this menu are moved; deeper than 3 levels (frontend header max) is kept on level 3
    protected function saveMenuTree(array $nodes,$parentId,$rootId,$level){
        foreach(array_values($nodes) as $i=>$node){
            $id =(int)($node['id'] ?? 0);
            $item =Attribute::where('type',8)->where('category_id',$rootId)->find($id);
            if(!$item) continue;
            $item->parent_id =$parentId;
            $item->view =$i;
            $item->save();
            if(!empty($node['children']) && is_array($node['children'])){
                $level < 3
                    ? $this->saveMenuTree($node['children'],$item->id,$rootId,$level+1)
                    : $this->saveMenuTree($node['children'],$parentId,$rootId,$level);
            }
        }
    }

    public function deleteMenuAndSubItems($item) {
        // Delete related media files
        $media = Media::where('src_type', 3)->where('src_id', $item->id)->get();
        foreach ($media as $m) {
            if (File::exists($m->file_url)) {
                File::delete($m->file_url);
            }
            $m->delete();
        }
    
        // Delete the item itself
        $item->delete();
    
        // Recursively delete sub-items
        foreach ($item->subMenus as $sub) {
            $this->deleteMenuAndSubItems($sub);
        }
    }

    
    
    public function menusItemsPost(Request $r,$id){
        
        $menu =Attribute::where('type',8)->find($id);
        if(!$menu){
          return $this->ajaxOrRedirect($r,false,'This Menu Are Not Found',redirect()->route('admin.menus'));
        }

      
        if($r->menuname){
            $check = $r->validate([
              'menuname' => 'required|max:200',
              'menulink' => 'required|max:250',
              'parent' => 'required|integer',
            ]);
        }elseif($r->pages){
          $check = $r->validate([
              'pages.*' => 'required|integer',
              'parent' => 'required|integer',
            ]);
        }elseif($r->blogCategories){
          $check = $r->validate([
              'blogCategories.*' => 'required|integer',
              'parent' => 'required|integer',
            ]);
        }elseif($r->productCategories){
          $check = $r->validate([
              'productCategories.*' => 'required|integer',
              'parent' => 'required|integer',
            ]);
        }else{
            return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',back());
        }

        // menu_type == 0=Custom Link, 1=Pages, 2=Post Categories, 3=Theme Terms (package);

        if($r->menuname){
        $items =new  Attribute();
        $items->type=8;
        $items->parent_id=$menu->id;
        $items->category_id=$r->parent;
        $items->name=$r->menuname;
        $items->slug=$r->menulink;
        $items->menu_type=0;
        $items->status='active';
        $items->addedby_id=auth::id();
        $items->save();
        }

        if($r->pages){
            for ($i =0; $i < count($r->pages); $i++){

              $items =new  Attribute();
              $items->parent_id=$menu->id;
              $items->category_id=$r->parent;
              $items->type=8;
              $items->src_id= $r->pages[$i];
              $items->menu_type=1;
              $items->status='active';
              $items->addedby_id=auth::id();
              $items->save();

          }
        }

        if($r->blogCategories){
            for ($i =0; $i < count($r->blogCategories); $i++){

              $items =new  Attribute();
              $items->parent_id=$menu->id;
              $items->category_id=$r->parent;
              $items->type=8;
              $items->src_id= $r->blogCategories[$i];
              $items->menu_type=2;
              $items->status='active';
              $items->addedby_id=auth::id();
              $items->save();

          }
        }

        if($r->productCategories){
            for ($i =0; $i < count($r->productCategories); $i++){

              $items =new  Attribute();
              $items->parent_id=$menu->id;
              $items->category_id=$r->parent;
              $items->type=8;
              $items->src_id= $r->productCategories[$i];
              $items->menu_type=3;
              $items->status='active';
              $items->addedby_id=auth::id();
              $items->save();

          }
        }


    return $this->ajaxOrRedirect($r,true,'Menu Item Successfully Added',redirect()->back());

    }

    public function menusItemsAction(Request $r,$action,$id){
      $item =Attribute::where('type',8)->find($id);
      if(!$item){
        return $this->ajaxOrRedirect($r,false,'This Menu Item Are Not Found',redirect()->route('admin.menus'));
      }

      //Update Menu Items Start
      if($action=='update'){

            // Custom link (menu_type 0) needs its own name; others use page/category name
            $check = $r->validate([
                'name' => ($item->menu_type==0?'required':'nullable').'|max:200',
                'link' => 'nullable|max:250',
                'icon' => 'nullable|max:100',
                'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            ]);
    
            
           $item->name=$r->name;
           $item->slug=$r->link;
            
            ///////Image Uploard Start////////////
            if($r->hasFile('image')){
                $file =$r->image;
                $src  =$item->id;
                $srcType  =3;
                $fileUse  =1;
                uploadFile($file,$src,$srcType,$fileUse);
            }
            ///////Image Uploard End////////////

          $item->icon=$r->icon;
          $item->target =$r->target?true:false;
          $item->save();
    
          return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($item,['image'=>'image']));

      }
      //Update Menu Items End

      // popup on menu page loads only the form
      if($r->ajax()){
        return response()->json(['success'=>true,'html'=>view(adminTheme().'menus.includes.menuItemForm',compact('item'))->render()]);
      }

      return view(adminTheme().'menus.menuItemEdit',compact('item'));

    }





}
