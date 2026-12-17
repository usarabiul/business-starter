<?php

namespace App\Http\Controllers\Admin;

use Auth;
use File;
use Str;
use Carbon\Carbon;
use App\Models\Post;
use App\Models\Media;
use App\Models\Attribute;
use App\Models\PostAttribute;
use App\Support\Package;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// Package content (packages/<name>/package.php): one controller for every content type and term.
//   content types => posts table (posts.type = type id), extra fields => post_extras
//   terms         => attributes table (attributes.type = term id), linked by post_attributes type 3
class ContentController extends Controller
{
    protected function typeOrFail($key){
        $type =Package::typeByKey($key);
        abort_if(!$type,404);
        return $type;
    }

    protected function termOrFail($key){
        $term =Package::termByKey($key);
        abort_if(!$term,404);
        return $term;
    }

    protected function deleteMedia($srcType,$id){
        foreach(Media::where('src_type',$srcType)->where('src_id',$id)->get() as $media){
            if(File::exists($media->file_url)){
                File::delete($media->file_url);
            }
            $media->delete();
        }
    }

    protected function deletePost(Post $post){
        $this->deleteMedia(1,$post->id);
        foreach(\App\Support\CustomFields::forPost($post->type) as $key=>$f){
            $value =$post->meta($key);
            if($f['type']=='file' && $value && str_starts_with($value,'medies/files/') && is_file(public_path($value))){
                @unlink(public_path($value));
            }
        }
        $post->termLinks()->delete();
        $post->delete();
    }

    // Content List
    public function content(Request $r,$type){
        $type =$this->typeOrFail($type);
        $allPer =!Auth::user()->can($type['key'].'.all');

        if($r->action){
            if(!$r->checkid){
                return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
            }
            $datas =Post::where('type',$type['id'])->whereIn('id',$r->checkid)->get();
            foreach($datas as $data){
                if($allPer && $data->addedby_id!=Auth::id()) continue;
                if($r->action==1){ $data->status='active'; $data->save(); }
                elseif($r->action==2){ $data->status='inactive'; $data->save(); }
                elseif($r->action==3){ $data->featured=true; $data->save(); }
                elseif($r->action==4){ $data->featured=false; $data->save(); }
                elseif($r->action==5){ $this->deletePost($data); }
            }
            return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
        }

        $items =Post::latest()->where('type',$type['id'])->where('status','<>','temp')
          ->where(function($q) use($r,$allPer){
            if($r->search){
                $q->where('name','LIKE','%'.$r->search.'%');
            }
            if($r->startDate){
                $q->whereDate('created_at','>=',$r->startDate);
            }
            if($r->endDate){
                $q->whereDate('created_at','<=',$r->endDate);
            }
            if($r->status=='featured'){
                $q->where('featured',true);
            }elseif($r->status){
                $q->where('status',$r->status);
            }
            if($r->term){
                $q->whereHas('termLinks',fn($t) => $t->where('reff_id',$r->term));
            }
            if($allPer){
                $q->where('addedby_id',Auth::id());
            }
          })
          ->with(['imageFile','metas','terms'])
          ->paginate(25)->withQueryString();

        $total =Post::where('type',$type['id'])->where('status','<>','temp')
          ->selectRaw('count(*) as total')
          ->selectRaw("count(case when status = 'active' then 1 end) as active")
          ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
          ->first();

        $termOptions =Attribute::whereIn('type',$type['terms'])->where('status','<>','temp')->orderBy('name')->get(['id','name','type']);

        return view(adminTheme().'content.index',compact('type','items','total','termOptions'));
    }

    public function contentAction(Request $r,$type,$action,$id=null){
        $type =$this->typeOrFail($type);

        if($action=='create'){
            $item =Post::where('type',$type['id'])->where('status','temp')->where('addedby_id',Auth::id())->first();
            if(!$item){
                $item =new Post();
                $item->type =$type['id'];
                $item->status ='temp';
                $item->addedby_id =Auth::id();
            }
            $item->created_at =Carbon::now();
            $item->save();
            return redirect()->route('admin.contentAction',[$type['key'],'edit',$item->id]);
        }

        $item =Post::where('type',$type['id'])->find($id);
        if(!$item){
            return $this->ajaxOrRedirect($r,false,'This '.$type['singular'].' Is Not Found',redirect()->route('admin.content',$type['key']));
        }

        if(!Auth::user()->can($type['key'].'.all') && $item->addedby_id!=Auth::id()){
            return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.content',$type['key']));
        }

        if($action=='update'){
            $r->validate($this->contentRules([
                'termid.*' => 'nullable|integer',
                'gallery_image.*' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
            ] + $this->metaRules($type['id'])), [], $this->metaAttributes($type['id']));

            $item->name =$r->name;
            $item->short_description =$r->short_description;
            $item->description =$r->description;
            $item->seo_title =$r->seo_title;
            $item->seo_description =$r->seo_description;
            $item->seo_keyword =$r->seo_keyword;

            if($r->hasFile('image')){
                uploadFile($r->image,$item->id,1,1,Auth::id());
            }
            if($r->hasFile('banner')){
                uploadFile($r->banner,$item->id,1,2,Auth::id());
            }
            foreach($r->file('gallery_image') ?: [] as $file){
                uploadFile($file,$item->id,1,3,Auth::id(),false);
            }

            $item->auto_slug =$r->slug ? true : false;
            $slug =Str::slug($r->slug ?: $r->name);
            if(!$slug){
                $item->slug =$item->id;
            }else{
                $exists =Post::where('type',$type['id'])->where('slug',$slug)->where('id','!=',$item->id)->exists();
                $item->slug =$exists ? $slug.'-'.$item->id : $slug;
            }
            $createDate =$r->created_at ? Carbon::parse($r->created_at.' '.Carbon::now()->format('H:i:s')) : Carbon::now();
            if(!$createDate->isSameDay($item->created_at)){
                $item->created_at =$createDate;
            }
            $item->status =$r->status?'active':'inactive';
            $item->featured =$r->featured?1:0;
            $item->editedby_id =Auth::id();
            $item->save();
            $this->saveMeta($item,$r);

            // terms (only ids of this type's terms)
            $termIds =Attribute::whereIn('type',$type['terms'])->whereIn('id',(array)$r->termid)->pluck('id')->all();
            $item->termLinks()->whereNotIn('reff_id',$termIds)->delete();
            foreach($termIds as $index=>$termId){
                $link =$item->termLinks()->where('reff_id',$termId)->first() ?: new PostAttribute();
                $link->src_id =$item->id;
                $link->reff_id =$termId;
                $link->type =3;
                $link->drag =$index;
                $link->save();
            }

            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($item,['image'=>'image','banner'=>'banner']));
        }

        if($action=='delete'){
            $this->deletePost($item);
            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->route('admin.content',$type['key']));
        }

        $termGroups =[];
        foreach($type['terms'] as $termId){
            if($term =Package::term($termId)){
                $termGroups[] =['term'=>$term, 'items'=>Attribute::where('type',$termId)->where('status','<>','temp')->whereNull('parent_id')->with('subCtgs')->orderBy('name')->get()];
            }
        }
        $checked =$item->termLinks()->pluck('reff_id')->all();

        return view(adminTheme().'content.edit',compact('type','item','termGroups','checked'));
    }

    // Terms (destinations, departments ...)
    public function terms(Request $r,$type){
        $term =$this->termOrFail($type);
        $allPer =!Auth::user()->can($term['key'].'.all');

        if($r->action){
            if(!$r->checkid){
                return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
            }
            foreach(Attribute::where('type',$term['id'])->whereIn('id',$r->checkid)->get() as $data){
                if($allPer && $data->addedby_id!=Auth::id()) continue;
                if($r->action==1){ $data->status='active'; $data->save(); }
                elseif($r->action==2){ $data->status='inactive'; $data->save(); }
                elseif($r->action==3){ $data->featured=true; $data->save(); }
                elseif($r->action==4){ $data->featured=false; $data->save(); }
                elseif($r->action==5){ $this->deleteTerm($data); }
            }
            return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
        }

        $items =Attribute::latest()->where('type',$term['id'])->where('status','<>','temp')
          ->where(function($q) use($r,$allPer){
            if($r->search){
                $q->where('name','LIKE','%'.$r->search.'%');
            }
            if($r->status){
                $q->where('status',$r->status);
            }
            if($allPer){
                $q->where('addedby_id',Auth::id());
            }
          })
          ->with(['imageFile','parent'])
          ->withCount('termPosts')
          ->paginate(25)->withQueryString();

        $total =Attribute::where('type',$term['id'])->where('status','<>','temp')
          ->selectRaw('count(*) as total')
          ->selectRaw("count(case when status = 'active' then 1 end) as active")
          ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
          ->first();

        return view(adminTheme().'content.terms',compact('term','items','total'));
    }

    protected function deleteTerm(Attribute $data){
        $this->deleteMedia(3,$data->id);
        foreach($data->subCtgs as $sub){
            $sub->parent_id =$data->parent_id;
            $sub->save();
        }
        PostAttribute::where('type',3)->where('reff_id',$data->id)->delete();
        $data->delete();
    }

    public function termsAction(Request $r,$type,$action,$id=null){
        $term =$this->termOrFail($type);

        if($action=='create'){
            $item =Attribute::where('type',$term['id'])->where('status','temp')->where('addedby_id',Auth::id())->first();
            if(!$item){
                $item =new Attribute();
                $item->type =$term['id'];
                $item->status ='temp';
                $item->addedby_id =Auth::id();
            }
            $item->created_at =Carbon::now();
            $item->save();
            return redirect()->route('admin.termsAction',[$term['key'],'edit',$item->id]);
        }

        $item =Attribute::where('type',$term['id'])->find($id);
        if(!$item){
            return $this->ajaxOrRedirect($r,false,'This '.$term['singular'].' Is Not Found',redirect()->route('admin.terms',$term['key']));
        }
        if(!Auth::user()->can($term['key'].'.all') && $item->addedby_id!=Auth::id()){
            return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.terms',$term['key']));
        }

        if($action=='update'){
            $r->validate($this->contentRules([
                'parent_id' => 'nullable|integer|not_in:'.$item->id,
            ]));

            $item->name =$r->name;
            $item->description =$r->description;
            $item->seo_title =$r->seo_title;
            $item->seo_description =$r->seo_description;
            $item->seo_keyword =$r->seo_keyword;
            $item->parent_id =$term['parent'] && $r->parent_id && Attribute::where('type',$term['id'])->where('id',$r->parent_id)->exists() ? $r->parent_id : null;

            if($r->hasFile('image')){
                uploadFile($r->image,$item->id,3,1,Auth::id());
            }
            if($r->hasFile('banner')){
                uploadFile($r->banner,$item->id,3,2,Auth::id());
            }

            $slug =Str::slug($r->name);
            if(!$slug){
                $item->slug =$item->id;
            }else{
                $exists =Attribute::where('type',$term['id'])->where('slug',$slug)->where('id','!=',$item->id)->exists();
                $item->slug =$exists ? $slug.'-'.$item->id : $slug;
            }
            $item->status =$r->status?'active':'inactive';
            $item->featured =$r->featured?1:0;
            $item->editedby_id =Auth::id();
            $item->save();

            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($item,['image'=>'image','banner'=>'banner']));
        }

        if($action=='delete'){
            $this->deleteTerm($item);
            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->route('admin.terms',$term['key']));
        }

        $parents =Attribute::where('type',$term['id'])->where('status','<>','temp')->whereNull('parent_id')->where('id','<>',$item->id)->orderBy('name')->get();

        return view(adminTheme().'content.termEdit',compact('term','item','parents'));
    }
}
