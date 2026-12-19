<?php

namespace App\Http\Controllers\Admin;

use Auth;
use Str;
use File;
use Session;
use Redirect,Response;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Post;
use App\Models\Review;
use App\Models\Country;
use App\Models\Media;
use App\Models\Attribute;
use App\Models\Permission;
use App\Models\PostAttribute;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PostsController extends Controller
{

    //Post Function
    public function posts(Request $r){

      $allPer = !Auth::user()->can('posts.all');

      // Filter Action Start
      if($r->action){
        if (!$r->filled('checkid')) {
          return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
        }

        $datas =Post::where('type', 1)->whereIn('id', $r->checkid)
          ->when($allPer, fn($q) => $q->where('addedby_id', Auth::id()));
        if (in_array($r->action, [1, 2, 3, 4])) {
          // publish needs "posts.publish" (reporter => editor approval)
          if ($r->action == 1) $datas->update(['status' => Auth::user()->can('posts.publish') ? 'active' : 'pending']);
          if ($r->action == 2) $datas->update(['status' => 'inactive']);
          if ($r->action == 3) $datas->update(['featured' => true]);
          if ($r->action == 4) $datas->update(['featured' => false]);
        }elseif($r->action==5){
          foreach($datas->get() as $data){
              Media::where('src_type',1)->where('src_id',$data->id)->get()->each(function ($media) {
                  if (File::exists($media->file_url)) File::delete($media->file_url);
                  $media->delete();
              });
              $data->postCtgs()->delete();
              $data->postTags()->delete();
              $data->postComments()->delete();
              $data->delete();
          }
        }
        return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
      }
      //Filter Action End


      $posts=Post::latest()->where('type',1)->where('status','<>','temp')
        ->where(function($q) use ($r,$allPer) {

          if($r->search){
              $q->where(function($qq) use($r){
                  $qq->where('name','LIKE','%'.$r->search.'%')
                  ->orWhereHas('postCategories',function($qqq) use($r){
                      $qqq->where('name','LIKE','%'.$r->search.'%');
                  });
              });
          }
          
          if($r->startDate || $r->endDate)
          {
              if($r->startDate){
                  $from =$r->startDate;
              }else{
                  $from=Carbon::now()->format('Y-m-d');
              }

              if($r->endDate){
                  $to =$r->endDate;
              }else{
                  $to=Carbon::now()->format('Y-m-d');
              }

              $q->whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to);

          }
        
        if($r->status){
            if($r->status=='featured'){
              $q->where('featured',true); 
            }else{
              $q->where('status',$r->status); 
            }
        }

        // Check Permission
        if($allPer){
          $q->where('addedby_id',auth::id()); 
        }

      })
      ->select(['id','name','slug','view','created_at','addedby_id','status','featured'])
      ->paginate(25)->withQueryString();
      
      //Total Count Results
      $total= Post::where('status','<>','temp')
      ->where('type',1)
      ->selectRaw('count(*) as total')
      ->selectRaw("count(case when status = 'active' then 1 end) as active")
      ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
      ->selectRaw("count(case when status = 'pending' then 1 end) as pending")
      ->selectRaw("count(case when featured = true then 1 end) as featured")
      ->first();


      return view(adminTheme().'posts.postsAll',compact('posts','total'));
    }

    public function postsAction(Request $r,$action,$id=null){
      
      //Add Post  Start
      if($action=='create'){
        $post =Post::where('type',1)->where('status','temp')->where('addedby_id',Auth::id())->first();
        if(!$post){
          $post =new Post();
          $post->type =1;
          $post->status ='temp';
          $post->addedby_id =Auth::id();
        }
        $post->created_at=Carbon::now();
        $post->save();
        return redirect()->route('admin.postsAction',['edit',$post->id]);
      }
      //Add Post  End
      
      $post =Post::where('type',1)->find($id);
      if(!$post){
        return $this->ajaxOrRedirect($r,false,'This Post Are Not Found',redirect()->route('admin.posts'));
      }

      //Check Authorized User
        $allPer = !Auth::user()->can('posts.all');
        if($allPer && $post->addedby_id!=Auth::id()){
          return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.posts'));
        }

      //Update Post  Start
      if($action=='update'){

        $check = $r->validate($this->contentRules([
            'categoryid.*' => 'nullable|integer',
            'tagskey' => 'nullable|max:2000',
        ] + $this->metaRules(1)), [], $this->metaAttributes(1));

        $preTagArray =array_map('trim', explode(',', $post->tags));

        $post->name=$r->name;
        $post->short_description=$r->short_description;
        $post->description=$r->description;
        $post->tags=$r->tagskey;
        $post->seo_title=$r->seo_title;
        $post->seo_description=$r->seo_description;
        $post->seo_keyword=$r->seo_keyword;

        ///////Image Uploard Start////////////
        if($r->hasFile('image')){
   
          $file =$r->image;
          $src  =$post->id;
          $srcType  =1;
          $fileUse  =1;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Image Uploard End////////////

        ///////Banner Uploard Start////////////
        if($r->hasFile('banner')){
          $file =$r->banner;
          $src  =$post->id;
          $srcType  =1;
          $fileUse  =2;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Banner Uploard End////////////
        $post->auto_slug = $r->slug ? true : false;
        $slug = Str::slug($r->slug ?: $r->name);
        if (!$slug) {
            $post->slug = $post->id;
        } else {
            $exists = Post::where('type', 1)->where('slug', $slug)->where('id', '!=', $post->id)->exists();
            $post->slug = $exists ? $slug . '-' . $post->id : $slug;
        }
        $createDate = $r->created_at ? Carbon::parse($r->created_at . ' ' . Carbon::now()->format('H:i:s')) : Carbon::now();
        if (!$createDate->isSameDay($post->created_at)) {
          $post->created_at = $createDate;
        }

        // without "posts.publish" (e.g. Reporter role) an active post waits as "pending" for an editor
        $post->status =$r->status ? (Auth::user()->can('posts.publish') || $post->status=='active' ? 'active' : 'pending') : 'inactive';
        $post->featured =$r->featured?1:0;
        $post->editedby_id =Auth::id();
        $post->save();
        $this->saveMeta($post,$r);

          //Category posts
          if ($r->categoryid) {
              $post->postCtgs()->whereNotIn('reff_id', $r->categoryid)->delete();
              foreach ($r->categoryid as $index => $categoryId){
                $ctg = $post->postCtgs()->where('reff_id', $categoryId)->first();
                if (!$ctg) {
                    $ctg = new PostAttribute();
                    $ctg->src_id = $post->id;
                    $ctg->reff_id = $categoryId;
                    $ctg->type = 1;
                }
                $ctg->drag = $index;
                $ctg->save();
              }
          } else {
              $post->postCtgs()->delete();
          }


          // Post tag Entry
          $tagsArray = array_unique(array_map('trim', explode(',', $post->tags)));
          $diffArray = array_diff($preTagArray, $tagsArray);
          foreach ($diffArray as $tag) {
              $tagPostCount = Post::where('type',1)->where('tags', 'LIKE', '%' . $tag . '%')
                                  ->count();
              if ($tagPostCount == 0) {
                  Attribute::where('type', 7)->where('name', $tag)->delete();
              }
          }

          if($post->tags){
            //Recheck new entry
            foreach($tagsArray as $tag){
              $tagPost =Attribute::where('type',7)->where('name',$tag)->first();
              if(!$tagPost){
                $tagPost =new Attribute();
                $tagPost->type =7;
                $tagPost->name =$tag;
                $tagPost->slug =Str::slug($tag);
                $tagPost->status ='active';
                $tagPost->addedby_id =Auth::id();
                $tagPost->save();
              }
            }
          }
          
          return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($post,['image'=>'image','banner'=>'banner']));

      }
      //Update Post  End

      //Delete Post  Start
      if($action=='delete'){
          $medias =Media::latest()->where('src_type',1)->where('src_id',$post->id)->get();
            foreach($medias as $media){
              if(File::exists($media->file_url)){
                File::delete($media->file_url);
              }
              $media->delete();
            }

          $post->postCtgs()->delete();
          $post->postTags()->delete();
          $post->postComments()->delete();
          $post->delete();

          return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted!',redirect()->route('admin.posts'));
      }
      //Delete Post  End

      $categories =Attribute::where('type',6)->where('status','<>','temp')->where('parent_id',null)->get();
      $tags =Attribute::where('type',7)->where('status','<>','temp')->where('parent_id',null)->get();
      
      return view(adminTheme().'posts.postEdit',compact('post','categories','tags'));
    }
    //Post Function End

    //Post Comments Function Start

    // Bulk action for comments: 1=approve, 2=un-approve, 3=feature, 4=un-feature, 5=delete (with replies)
    protected function commentsBulkAction(Request $r){
      if(!$r->checkid){
        return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
      }

      $datas=Review::latest()->where('type',1)->whereIn('id',$r->checkid)->get();

      foreach($datas as $data){
          if($r->action==1){
            $data->status='active';
            $data->save();
          }elseif($r->action==2){
            $data->status='inactive';
            $data->save();
          }elseif($r->action==3){
            $data->featured=true;
            $data->save();
          }elseif($r->action==4){
            $data->featured=false;
            $data->save();
          }elseif($r->action==5){
            $this->deleteComment($data);
          }
      }

      return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
    }

    // reviews: name/email/title varchar(200), website varchar(100), description text
    protected function commentRules($contentRequired){
      return [
        'name' => 'required|max:200',
        'email' => 'nullable|email|max:200',
        'website' => 'nullable|max:100',
        'content' => ($contentRequired?'required':'nullable').'|max:20000',
      ];
    }

    protected function fillComment($comment,Request $r){
      $comment->name=$r->name;
      $comment->email=$r->email;
      $comment->website=$r->website;
      $comment->description=$r->content;
      $comment->status =$r->status?'active':'inactive';
      $comment->featured =$r->featured?true:false;
    }

    // deletes the comment and all replies under it (any depth)
    protected function deleteComment($comment){
      foreach(Review::where('parent_id',$comment->id)->get() as $reply){
        $this->deleteComment($reply);
      }
      $comment->delete();
    }

    // search name/email/website/comment text + status filter (active=approved, inactive=pending)
    protected function commentsFilter($q,Request $r){
      if($r->search){
        $q->where(function($qq) use($r){
          $qq->where('name','LIKE','%'.$r->search.'%')
          ->orWhere('email','LIKE','%'.$r->search.'%')
          ->orWhere('website','LIKE','%'.$r->search.'%')
          ->orWhere('description','LIKE','%'.$r->search.'%');
        });
      }
      if(in_array($r->status,['active','inactive'])){
        $q->where('status',$r->status);
      }
    }

    protected function commentsTotal($postId=null){
      return Review::where('type',1)->where('status','<>','temp')
      ->when($postId, fn($q) => $q->where('src_id',$postId))
      ->selectRaw('count(*) as total')
      ->selectRaw("count(case when status = 'active' then 1 end) as active")
      ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
      ->first();
    }

    public function postsCommentsAll(Request $r){

      if($r->action){
        return $this->commentsBulkAction($r);
      }

      $comments =Review::latest()->where('type',1)->where('status','<>','temp')
      ->where(fn($q) => $this->commentsFilter($q,$r))
      ->with(['post:id,name,slug','user','parent:id,name'])
      ->withCount('replays')
      ->paginate(25)->withQueryString();

      $total =$this->commentsTotal();

      return view(adminTheme().'posts.comments.postsCommentsAll',compact('comments','total'));
    }

    public function postsComments(Request $r,$id){
        $post =Post::where('type',1)->find($id);
        if(!$post){
          return $this->ajaxOrRedirect($r,false,'This Post Are Not Found',redirect()->route('admin.posts'));
        }

      if($r->action){
        return $this->commentsBulkAction($r);
      }

      // top level comments, replies shown under each (search/status also match replies => show their thread)
      $comments =Review::latest()->where('type',1)->where('src_id',$post->id)->whereNull('parent_id')->where('status','<>','temp')
      ->when($r->search || $r->status, function($q) use($r){
        $q->where(function($qq) use($r){
          $qq->where(fn($q3) => $this->commentsFilter($q3,$r))
          ->orWhereHas('replays',fn($q3) => $this->commentsFilter($q3,$r));
        });
      })
      ->with(['user','replays' => fn($q) => $q->oldest()->with('user')])
      ->paginate(15)->withQueryString();

      $total =$this->commentsTotal($post->id);

      return view(adminTheme().'posts.comments.postsComments',compact('comments','post','total'));
    }

    public function postsCommentsAction(Request $r,$action,$id){

      //Add Comment by admin on a post ($id = post id)
      if($action=='store' && $r->isMethod('post')){
        $post =Post::where('type',1)->find($id);
        if(!$post){
          return $this->ajaxOrRedirect($r,false,'This Post Are Not Found',redirect()->route('admin.posts'));
        }

        $r->validate($this->commentRules(true));

        $comment =new Review();
        $comment->type =1;
        $comment->src_id =$post->id;
        $this->fillComment($comment,$r);
        $comment->addedby_id =Auth::id();
        $comment->save();

        return $this->ajaxOrRedirect($r,true,'Comment Successfully Added',redirect()->route('admin.postsComments',$post->id));
      }

      //Old flow: create => temp comment => edit page (kept for old links)
      if($action=='create'){
        $post =Post::where('type',1)->find($id);
        if(!$post){
          return $this->ajaxOrRedirect($r,false,'This Post Are Not Found',redirect()->route('admin.posts'));
        }
        return redirect()->route('admin.postsComments',$post->id);
      }

      $comment =Review::where('type',1)->find($id);
      if(!$comment){
        return $this->ajaxOrRedirect($r,false,'This Post Comment Are Not Found',redirect()->route('admin.postsCommentsAll'));
      }

      if($action=='replay'){

        if($r->isMethod('post')){

          $r->validate($this->commentRules(true));

          $replay =new Review();
          $replay->type=1;
          $replay->src_id=$comment->src_id;
          $replay->parent_id=$comment->id;
          $this->fillComment($replay,$r);
          $replay->addedby_id=Auth::id();
          $replay->save();

          return $this->ajaxOrRedirect($r,true,'Reply Successfully Added',redirect()->route('admin.postsCommentsAction',['replay',$comment->id]));
        }

        $comment->load(['post:id,name,slug','user','replays' => fn($q) => $q->oldest()->with('user')]);
        return view(adminTheme().'posts.comments.replay',compact('comment'));
      }

      //Approve / Un-approve toggle
      if($action=='status'){
          $comment->status =$comment->status=='active'?'inactive':'active';
          $comment->save();
          return $this->ajaxOrRedirect($r,true,$comment->status=='active'?'Comment Approved':'Comment Un-approved',redirect()->back());
      }

      //Update Comment Post  Start
      if($action=='update'){

        $r->validate($this->commentRules(false));

        $this->fillComment($comment,$r);
        $comment->editedby_id=Auth::id();
        $comment->save();

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back());
      }
      //Update Comment Post  End

      //Delete comment with its replies
      if($action=='delete'){
        $this->deleteComment($comment);
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted!',redirect()->route('admin.postsCommentsAll'));
      }

      return view(adminTheme().'posts.comments.CommentEdit',compact('comment'));
    } 

    //Post Comments Function End

    //Post Category Function
    public function postsCategories(Request $r){
      // Filter Action Start
      if($r->action){
        if($r->checkid){

        $datas=Attribute::where('type',6)->whereIn('id',$r->checkid)->get();

        foreach($datas as $data){

            if($r->action==1){
              $data->status='active';
              $data->save();
            }elseif($r->action==2){
              $data->status='inactive';
              $data->save();
            }elseif($r->action==3){
              $data->featured=true;
              $data->save();
            }elseif($r->action==4){
              $data->featured=false;
              $data->save();
            }elseif($r->action==5){
              
              $medias =Media::latest()->where('src_type',3)->where('src_id',$data->id)->get();
              foreach($medias as $media){
                if(File::exists($media->file_url)){
                  File::delete($media->file_url);
                }
                $media->delete();
              }

              //Post Category sub Category replace
              foreach($data->subctgs as $subctg){
                $subctg->parent_id=$data->parent_id;
                $subctg->save();
              }
              
              $data->delete();
            }

        }

        return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
        }else{
          return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
        }
      }

      //Filter Action End
      $categories =Attribute::latest()->where('type',6)->where('status','<>','temp')
      ->where(function($q) use ($r) {

          if($r->search){
                $q->where('name','LIKE','%'.$r->search.'%');
          }

      })
      ->select(['id','name','slug','parent_id','status','featured','addedby_id','created_at'])
      ->paginate(25)->withQueryString();
      
      return view(adminTheme().'posts.category.postsCategories',compact('categories'));

    }

    public function postsCategoriesAction(Request $r,$action,$id=null){
      
      //Add Category  Start
      if($action=='create'){
        $category =Attribute::latest()->where('type',6)->where('addedby_id',Auth::id())->where('status','temp')->first();
        if(!$category){
          $category =new Attribute();
          $category->type =6;
          $category->status ='temp';
          $category->addedby_id =Auth::id();
          $category->save();
        }
        $category->created_at =Carbon::now();
        $category->save();

        return redirect()->route('admin.postsCategoriesAction',['edit',$category->id]);
      }
      //Add Category  End
      
      
      
      $category =Attribute::where('type',6)->find($id);
      if(!$category){
        return $this->ajaxOrRedirect($r,false,'This Category Are Not Found',redirect()->route('admin.postsCategories'));
      }

      //Update Category Start
      if($action=='update'){

        $check = $r->validate($this->contentRules([
            'parent_id' => 'nullable|integer|not_in:'.$category->id,
        ]));

        $category->name=$r->name;
        $category->description=$r->description;
        $category->seo_title=$r->seo_title;
        $category->seo_description=$r->seo_description;
        $category->seo_keyword=$r->seo_keyword;
        $category->parent_id=$r->parent_id?:null;

        ///////Image Uploard Start////////////
        if($r->hasFile('image')){
          $file =$r->image;
          $src  =$category->id;
          $srcType  =3;
          $fileUse  =1;
          $author  =Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Image Uploard End////////////

        ///////Banner Uploard Start////////////
        if($r->hasFile('banner')){
          $file =$r->banner;
          $src  =$category->id;
          $srcType  =3;
          $fileUse  =2;
          $author  =Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Banner Uploard End////////////
        $slug = Str::slug($r->name);
        if (!$slug) {
            $category->slug = $category->id;
        } else {
            $exists = Attribute::where('type', 6)->where('slug', $slug)->where('id', '!=', $category->id)->exists();
            $category->slug = $exists ? $slug . '-' . $category->id : $slug;
        }
        $createDate = $r->created_at ? Carbon::parse($r->created_at . ' ' . Carbon::now()->format('H:i:s')) : Carbon::now();
        if (!$createDate->isSameDay($category->created_at)) {
          $category->created_at = $createDate;
        }
        $category->status =$r->status?'active':'inactive';
        $category->featured =$r->featured?1:0;
        $category->editedby_id =Auth::id();
        $category->save();
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($category,['image'=>'image','banner'=>'banner']));

      }
      //Update Category End

      //Delete Category Start
      if($action=='delete'){
        
          //Category Media File Delete
          $medias =Media::latest()->where('src_type',3)->where('src_id',$category->id)->get();
          foreach($medias as $media){
            if(File::exists($media->file_url)){
              File::delete($media->file_url);
            }
            $media->delete();
          }

          //Post Category sub Category replace
          foreach($category->subctgs as $subctg){
            $subctg->parent_id=$category->parent_id;
            $subctg->save();
          }
          
          $category->delete();

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->route('admin.postsCategories'));
      }
      //Delete Category End

      $parents =Attribute::where('type',6)->where('status','<>','temp')->where('parent_id',null)->get();

      return view(adminTheme().'posts.category.postCategoryEdit',compact('category','parents'));
    }

    //Post Category Function End

    //Post Tags Function
    public function postsTags(Request $r){

      // Filter Action Start

      if($r->action){
        if($r->checkid){

        $datas=Attribute::where('type',7)->whereIn('id',$r->checkid)->get();

        foreach($datas as $data){

            if($r->action==1){
              $data->status='active';
              $data->save();
            }elseif($r->action==2){
              $data->status='inactive';
              $data->save();
            }elseif($r->action==3){
              $data->featured=true;
              $data->save();
            }elseif($r->action==4){
              $data->featured=false;
              $data->save();
            }elseif($r->action==5){
              $data->delete();
            }

        }

        return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
        }else{
          return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
        }
      }

    //Filter Action End

    $tags =Attribute::latest()->where('type',7)->where('status','<>','temp')
    ->where(function($q) use ($r) {

          if($r->search){
              $q->where('name','LIKE','%'.$r->search.'%');
          }

    })
    ->select(['id','name','slug','parent_id','status','featured','addedby_id','created_at'])
    ->paginate(25)->withQueryString();
      
      return view(adminTheme().'posts.tags.postsTags',compact('tags'));

    }

    public function postsTagsAction(Request $r,$action,$id=null){
      
      //Add Tag Start
      if($action=='create'){
        $tag =Attribute::latest()->where('type',7)->where('addedby_id',Auth::id())->where('status','temp')->first();
        if(!$tag){
        $tag =new Attribute();
        $tag->type =7;
        $tag->status ='temp';
        $tag->addedby_id =Auth::id();
        $tag->save();
        }else{
        $tag->created_at =Carbon::now();
        $tag->save();
        }
        return redirect()->route('admin.postsTagsAction',['edit',$tag->id]);
      }
      //Add Tag End
      
      $tag =Attribute::where('type',7)->find($id);
      if(!$tag){
        return $this->ajaxOrRedirect($r,false,'This Tag Are Not Found',redirect()->route('admin.postsTags'));
      }

      //update Tag Start
      if($action=='update'){
          $check = $r->validate([
              'name' => 'required|max:200',
              'description' => 'nullable|max:20000',
          ]);

          $checkTag =Attribute::where('type',7)->whereNotIn('id',[$tag->id])->where('name',$r->name)->first();

          if($checkTag){
            return $this->ajaxOrRedirect($r,false,'Tag Name Can not use Dublicate!',back());
          }

          $tag->name=$r->name;
          $tag->description=$r->description;
          $slug =Str::slug($r->name);
        if($slug==null){
          $tag->slug=$tag->id;
        }else{
          if(Attribute::where('type',7)->where('slug',$slug)->whereNotIn('id',[$tag->id])->count() >0){
          $tag->slug=$slug.'-'.$tag->id;
          }else{
          $tag->slug=$slug;
          }
        }
        $tag->status =$r->status?'active':'inactive';
        $tag->editedby_id =Auth::id();
        $tag->save();
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->back());
      }
      //update Tag End

      //update Tag Start
      if($action=='delete'){
        $tag->delete();
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted!',redirect()->route('admin.postsTags'));
      }
      //update Tag End
      
      return view(adminTheme().'posts.tags.postsTagsEdit',compact('tag'));
    }

    //Post Tags Function End
}
