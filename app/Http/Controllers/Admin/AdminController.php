<?php

namespace App\Http\Controllers\Admin;

use Auth;
use Str;
use Hash;
use File;
use DB;
use Image;
use Artisan;
use Session;
use Validator;
use Redirect,Response;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Post;
use App\Models\Transaction;
use App\Models\PostExtra;
use App\Models\Subscriber;
use App\Models\Review;
use App\Models\Inquiry;
use App\Models\Country;
use App\Models\Media;
use App\Models\Attribute;
use App\Models\Permission;
use App\Models\PostAttribute;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    
    public function resizeImage($loadImage,$type,$w,$h){
        
        $img =	$type.$loadImage->file_rename;
        $fullpath ="public/".$loadImage->file_path.'/'.$img;
        $path = public_path($loadImage->file_path.'/');
        
        $image = Image::make($loadImage->file_url);
        $image->fit($w,$h);
        $image->save($path.$img);
        
        if($type=='sm'){
           $loadImage->file_url_sm=$fullpath;
           $loadImage->save(); 
        }elseif($type=='md'){
           $loadImage->file_url_md=$fullpath;
           $loadImage->save(); 
        }elseif($type=='lg'){
           $loadImage->file_url_lg=$fullpath;
           $loadImage->save(); 
        }
        
        return true;
    }
    
    public function dashboard(){
        // pages(0), posts(1) + package content types in one query
        $types =\App\Support\Package::types();
        $content =Post::whereIn('type',array_merge([0,1],array_keys($types)))->where('status','<>','temp')
          ->selectRaw('type, count(*) as total')
          ->selectRaw("count(case when status = 'active' then 1 end) as active")
          ->groupBy('type')->get()->keyBy('type');

        $users =User::where('customer',true)->whereIn('status',[0,1])
          ->selectRaw('count(*) as total')
          ->selectRaw('count(case when status = 1 then 1 end) as active')
          ->first();

        $inquiries =Inquiry::selectRaw('count(*) as total')
          ->selectRaw("count(case when status = 'new' then 1 end) as new")
          ->first();

        $cards =[];
        foreach($types as $t){
          $cards[] =['can'=>$t['key'].'.list', 'route'=>route('admin.content',$t['key']), 'icon'=>$t['icon'], 'label'=>$t['label'], 'num'=>$content[$t['id']]->active ?? 0, 'total'=>$content[$t['id']]->total ?? 0];
        }
        $cards[] =['can'=>'posts.list', 'route'=>route('admin.posts'), 'icon'=>'fa-newspaper', 'label'=>'Blog Posts', 'num'=>$content[1]->active ?? 0, 'total'=>$content[1]->total ?? 0];
        $cards[] =['can'=>'pages.list', 'route'=>route('admin.pages'), 'icon'=>'fa-file-lines', 'label'=>'Pages', 'num'=>$content[0]->active ?? 0, 'total'=>$content[0]->total ?? 0];
        $cards[] =['can'=>'users.list', 'route'=>route('admin.usersCustomer'), 'icon'=>'fa-users', 'label'=>'Users', 'num'=>$users->active, 'total'=>$users->total];
        $cards[] =['can'=>'inquiries.list', 'route'=>route('admin.inquiries'), 'icon'=>'fa-inbox', 'label'=>'New Inquiries', 'num'=>$inquiries->new, 'total'=>$inquiries->total, 'sub'=>number_format($inquiries->total).' total'];

        $latestPosts =Post::latest()->where('type',1)->where('status','<>','temp')->with('imageFile')->limit(5)->get();
        $latestInquiries =Inquiry::latest()->with('post:id,name')->limit(7)->get();

        // inquiries per day, last 30 days (date() works on MySQL + SQLite)
        $from =now()->subDays(29)->startOfDay();
        $perDay =Inquiry::where('created_at','>=',$from)->selectRaw('date(created_at) as d, count(*) as c')->groupBy('d')->pluck('c','d');
        $chart =['labels'=>[], 'values'=>[]];
        for($day =$from->copy(); $day->lte(now()); $day->addDay()){
          $chart['labels'][] =$day->format('d M');
          $chart['values'][] =(int)($perDay[$day->format('Y-m-d')] ?? 0);
        }

        $statusCounts =Inquiry::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c','status');
        $statuses =collect(config('fields.inquiry.statuses',[]))->map(fn($label,$key) => ['label'=>$label, 'count'=>(int)($statusCounts[$key] ?? 0)]);
        $typeCounts =Inquiry::selectRaw('type, count(*) as c')->groupBy('type')->pluck('c','type');
        $inquiryTypes =collect(config('fields.inquiry.types',[]))->map(fn($t,$key) => ['label'=>$t['label'] ?? 'Inquiry', 'count'=>(int)($typeCounts[$key] ?? 0)])->filter(fn($t) => $t['count'] > 0);

        // today / this month at a glance
        $month =now()->startOfMonth();
        $glance =[
          ['label'=>'Inquiries today', 'value'=>Inquiry::whereDate('created_at',today())->count(), 'icon'=>'fa-inbox'],
          ['label'=>'Inquiries this month', 'value'=>Inquiry::where('created_at','>=',$month)->count(), 'icon'=>'fa-calendar-check'],
          ['label'=>'New users this month', 'value'=>User::where('customer',true)->where('created_at','>=',$month)->count(), 'icon'=>'fa-user-plus'],
          ['label'=>'Content added this month', 'value'=>Post::where('status','<>','temp')->where('created_at','>=',$month)->count(), 'icon'=>'fa-pen-to-square'],
          ['label'=>'Subscribers', 'value'=>\App\Models\Subscriber::count(), 'icon'=>'fa-envelope-open-text'],
          ['label'=>'Media files', 'value'=>\App\Models\Media::count(), 'icon'=>'fa-images'],
        ];

        // content overview: active / total per type
        $overview =[];
        foreach(array_merge([['id'=>1,'label'=>'Blog Posts'],['id'=>0,'label'=>'Pages']], array_values($types)) as $t){
          $total =$content[$t['id']]->total ?? 0;
          $overview[] =['label'=>$t['label'], 'total'=>$total, 'active'=>$content[$t['id']]->active ?? 0];
        }

        // recent activity: newest content, users and inquiries together
        $activity =collect()
          ->merge(Post::where('status','<>','temp')->where('type','<>',0)->latest()->limit(5)->get(['id','type','name','created_at'])->map(fn($p) => ['time'=>$p->created_at, 'color'=>'primary', 'text'=>'New '.(($types[$p->type]['singular'] ?? null) ?: ($p->type == 1 ? 'post' : 'item')).': '.($p->name ?: 'Untitled')]))
          ->merge(User::where('customer',true)->latest()->limit(5)->get(['id','name','created_at'])->map(fn($u) => ['time'=>$u->created_at, 'color'=>'success', 'text'=>'New user registered: '.$u->name]))
          ->merge(Inquiry::latest()->limit(5)->get(['id','type','name','created_at'])->map(fn($i) => ['time'=>$i->created_at, 'color'=>'warning', 'text'=>$i->typeName().' from '.$i->name]))
          ->filter(fn($a) => $a['time'])->sortByDesc('time')->take(8)->values();

        $quick =array_values(array_filter([
          ['can'=>'posts.add', 'label'=>'New Post', 'icon'=>'fa-pen', 'route'=>route('admin.postsAction','create')],
          ...array_map(fn($t) => ['can'=>$t['key'].'.add', 'label'=>'New '.$t['singular'], 'icon'=>$t['icon'], 'route'=>route('admin.contentAction',[$t['key'],'create'])], array_values($types)),
          ['can'=>'pages.add', 'label'=>'New Page', 'icon'=>'fa-file-circle-plus', 'route'=>route('admin.pagesAction','create')],
          ['can'=>'medies.list', 'label'=>'Media', 'icon'=>'fa-images', 'route'=>route('admin.medies')],
          ['can'=>'menus.list', 'label'=>'Menus', 'icon'=>'fa-bars', 'route'=>route('admin.menus')],
          ['can'=>'appsSetting.general', 'label'=>'Settings', 'icon'=>'fa-gear', 'route'=>route('admin.setting','general')],
        ], fn($q) => Auth::user()->can($q['can'])));

        $system =[
          'Theme'=>\App\Support\Package::config('name') ?: 'None',
          'Laravel'=>app()->version(),
          'PHP'=>PHP_VERSION,
          'Mail'=>general()->mail_status ? 'On' : 'Off',
          'Debug'=>config('app.debug') ? 'On' : 'Off',
        ];

        return view(adminTheme().'dashboard',compact('cards','latestPosts','latestInquiries','chart','statuses','inquiryTypes','glance','overview','activity','quick','system'));
    }

    // header notification group clicked => whole group seen, then its list page (App\Support\AdminNotifications)
    public function notificationsOpen($type){
        $url =(new \App\Support\AdminNotifications(Auth::user()))->markSeen($type);
        return $url ? redirect($url) : redirect()->route('admin.dashboard');
    }


    public function myProfile(Request $r){

      $user =Auth::user();
      if($r->isMethod('post')){
        if($r->actionType=='profile'){
          $check = $r->validate([
            'name' => 'required|max:100',
            'email' => 'required|max:100|unique:users,email,'.$user->id,
            'mobile' => 'nullable|max:20|unique:users,mobile,'.$user->id,
            'gender' => 'nullable|max:10',
            'address' => 'nullable|max:191',
            'division' => 'nullable|integer',
            'district' => 'nullable|integer',
            'city' => 'nullable|integer',
            'postal_code' => 'nullable|max:10',
            'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
          ]);
  
          $user->name =$r->name;
          $user->mobile =$r->mobile;
          $user->email =$r->email;
          $user->gender =$r->gender;
          $user->address_line1 =$r->address;
          $user->division =$r->division;
          $user->district =$r->district;
          $user->city =$r->city;
          $user->postal_code =$r->postal_code;
          ///////Image UploadStart////////////
          if($r->hasFile('image')){
            $file =$r->image;
            $src  =$user->id;
            $srcType  =6;
            $fileUse  =1;
            $author=Auth::id();
            
            $loadImage =uploadFile($file,$src,$srcType,$fileUse,$author);
            // //Resize Image 
            // $w=250;
            // $h=250;
            // $type='md';
            // $this->resizeImage($loadImage,$type,$w,$h);
            
            // //Resize Image 
            // $w=50;
            // $h=50;
            // $type='sm';
            // $this->resizeImage($loadImage,$type,$w,$h);
            
            // //Resize Image 
            // $w=400;
            // $h=400;
            // $type='lg';
            // $this->resizeImage($loadImage,$type,$w,$h);
            
          }
          ///////Image Upload End////////////
          $user->save();

          return $this->ajaxOrRedirect($r,true,'Your Updated Are Successfully Done!',back(),$this->imageResponse($user,['profile'=>'image']));
        }
        if($r->actionType=='change-password'){
          return $this->userChangePassword($r,$user);
        }
        return back();
      }
        
      return view(adminTheme().'users.myProfile',compact('user'));
      
    }


    //Medias Library Route
  public function medies(Request $r){

    //Check Authorized User
    $allPer = !Auth::user()->can('medies.all');

    //Media Delete All Selected Images Start
    if($r->actionType=='allDelete'){

      if(!$r->mediaid){
        return $this->ajaxOrRedirect($r,false,'Please Select Minimum One File',redirect()->back());
      }

      $check = $r->validate([
          'mediaid' => 'array',
          'mediaid.*' => 'required|integer',
      ]);

      for ($i=0; $i < count($r->mediaid); $i++) {
        $media =Media::find($r->mediaid[$i]);
        if($media){

          if($allPer && $media->addedby_id!=Auth::id()){
            //You are unauthorized Try!!;
          }else{

            if(File::exists($media->file_url)){
                File::delete($media->file_url);
            }
            $media->delete();

          }

        }
      }

      return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted',redirect()->back());
    }

    //Media Delete All Selected Images End


    $medies =Media::latest()->where('src_type',0)
    ->where(function($q) use ($r,$allPer) {

      // Check Permission
      if($allPer){
        $q->where('addedby_id',auth::id()); 
      }

    })
    ->select(['id','file_url','file_size','file_type','file_name','alt_text','caption','description','addedby_id'])
    ->paginate(50);

    // "More" loader asks for json; the list refresh after upload asks for the html page
    if($r->ajax() && $r->wantsJson())
      {

          return Response()->json([
              'success' => true,
              'view' => View(adminTheme().'medies.includes.mediesAll',[
                  'medies'=>$medies
              ])->render()
          ]);
      }

    return view(adminTheme().'medies.medies',compact('medies'));
  }

  public function mediesCreate(Request $r){

      $check = $r->validate([
          'images' => 'required|array',
          'images.*' => 'required|file|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff,pdf,docx,zip,rar,mp4,webm,mov,wmv,mp3|max:25600',
      ]);

     $files=$r->file('images');
      if($files){
          foreach($files as $file){
              $file =$file;
              $src  =null;
              $srcType  =0;
              $fileUse  =0;
              $fileStatus=false;
              $author=Auth::id();
              uploadFile($file,$src,$srcType,$fileUse,$author,$fileStatus);
          }
      }

    return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->back());
     
  }
    
  public function mediesEdit(Request $r, $id){
    $media =Media::find($id);
    if(!$media){
      return $this->ajaxOrRedirect($r,false,'This File Are Not Found',redirect()->back());
    }

    if($media->src_type==0){
      //Check Authorized User
      $allPer = !Auth::user()->can('medies.all');
      if($allPer && $media->addedby_id!=Auth::id()){
        return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.medies'));
      }
    }

    if($r->isMethod('post')){
         // media: alt_text/caption varchar(200), description text
         $r->validate([
             'alt_text' => 'nullable|max:200',
             'caption' => 'nullable|max:200',
             'description' => 'nullable|max:20000',
         ]);
         $media->alt_text=$r->alt_text;
         $media->caption=$r->caption;
         $media->description=$r->description;
         $media->editedby_id=auth::id();
         $media->save();
         return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->back());
    }

    return view(adminTheme().'medies.mediaImageEdit',compact('media'));
  }


  public function mediesDelete(Request $request,$id){

     if($request->ajax())
    {
   
    $media =Media::find($id);
    if(!$media){
      Session()->flash('error','This File Are Not Found');
     return Response()->json([
              'success' => false
          ]);
     }

    // permission checked here (not in route): attached files follow their item's edit permission
    if(!$media->canBeDeletedBy(Auth::user())){
      return Response()->json(['success'=>false,'message'=>'You do not have permission for this action.'],403);
    }

    if(File::exists($media->file_url)){
          File::delete($media->file_url);
    }
    if(File::exists($media->file_url_sm)){
        File::delete($media->file_url_sm);
    }
    if(File::exists($media->file_url_md)){
        File::delete($media->file_url_md);
    }
    if(File::exists($media->file_url_lg)){
        File::delete($media->file_url_lg);
    }
    $media->delete();
      return Response()->json([
              'success' => true
          ]);
    }      

  }

  //Medias Library Route End

  // Page Management Function Start
    
  public function pages(Request $r){

    $allPer = !Auth::user()->can('pages.all');
      // Filter Action Start

    if($r->action){
      if($r->checkid){

      $datas=Post::latest()->where('type',0)->whereIn('id',$r->checkid)->get();

      foreach($datas as $data){
        if($allPer && $data->addedby_id!=Auth::id()){
          // You are unauthorized Try!!
        }else{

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
            //Page Extra Data Delete
            PostExtra::where('type',0)->where('src_id',$data->id)->delete();
            
            //Page Media File Delete
            $medias =Media::latest()->where('src_type',1)->where('src_id',$data->id)->get();
            foreach($medias as $media){
              if(File::exists($media->file_url)){
                File::delete($media->file_url);
              }
              $media->delete();
            }

            $data->delete();

          }

        }


      }

      return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
        }else{
          return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
        }
    }

    //Filter Action End

    $pages=Post::latest()->where('type',0)->where('status','<>','temp')
    ->where(function($q) use ($r,$allPer) {

        if($r->search){
            $q->where('name','LIKE','%'.$r->search.'%');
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
           $q->where('status',$r->status); 
        }

      // Check Permission
      if($allPer){
       $q->where('addedby_id',auth::id()); 
      }

    })
    ->select(['id','name','slug','view','type','template','created_at','addedby_id','status','featured'])
    ->paginate(25)->withQueryString();

    //Total Count Result
    $total = Post::where('status','<>','temp')
    ->where('type',0)
    ->selectRaw('count(*) as total')
    ->selectRaw("count(case when status = 'active' then 1 end) as active")
    ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
    ->first();

    return view(adminTheme().'pages.pagesAll',compact('pages','total'));

  }

  public function pagesAction(Request $r,$action,$id=null){

    if($action=='create'){
        $page =Post::where('type',0)->where('status','temp')->where('addedby_id',Auth::id())->first();
        if(!$page){
          $page =new Post();
          $page->type =0;
          $page->status ='temp';
          $page->addedby_id =Auth::id();
        }
        $page->created_at =Carbon::now();
        $page->save();
  
        return redirect()->route('admin.pagesAction',['edit',$page->id]);
      }
      $page =Post::where('type',0)->find($id);
      if(!$page){
        return $this->ajaxOrRedirect($r,false,'This Page Are Not Found',redirect()->route('admin.pages'));
      }

      //Check Authorized User
      $allPer = !Auth::user()->can('pages.all');
      if($allPer && $page->addedby_id!=Auth::id()){
        return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.pages'));
      }

      if($action=='update' && $r->isMethod('post')){

        $check = $r->validate($this->contentRules([
            'template' => 'nullable|max:100',
            'galleries.*' => 'nullable|integer',
        ] + $this->metaRules(0)), [], $this->metaAttributes(0));

        $page->name=$r->name;
        $page->short_description=$r->short_description;
        $page->description=$r->description;
        $page->seo_title=$r->seo_title;
        $page->seo_description=$r->seo_description;
        $page->seo_keyword=$r->seo_keyword;
        $page->template=$r->template?:null;
        ///////Image Upload Start////////////
        if($r->hasFile('image')){
          $file =$r->image;
          $src  =$page->id;
          $srcType  =1;
          $fileUse  =1;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Image Upload End////////////

        ///////Image Upload Start////////////
        if($r->hasFile('banner')){
          $file =$r->banner;
          $src  =$page->id;
          $srcType  =1;
          $fileUse  =2;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Image Upload End////////////
        $page->auto_slug=$r->slug?true:false;
        $slug =Str::slug($r->slug?:$r->name);
        if($slug==null){
          $page->slug=$page->id;
        }else{
          if(Post::where('type',0)->where('slug',$slug)->whereNotIn('id',[$page->id])->count() >0){
          $page->slug=$slug.'-'.$page->id;
          }else{
          $page->slug=$slug;
          }
        }

        $createDate = $r->created_at ? Carbon::parse($r->created_at . ' ' . Carbon::now()->format('H:i:s')) : Carbon::now();
        if (!$createDate->isSameDay($page->created_at)) {
          $page->created_at = $createDate;
        }
        $page->status =$r->status?'active':'inactive';
        $page->featured =$r->featured?1:0;
        $page->editedby_id =Auth::id();
        $page->save();
        $this->saveMeta($page,$r);
        
        //Gallery posts
        if($r->galleries){

          $page->postTags()->whereNotIn('reff_id',$r->galleries)->delete();

          for ($i=0; $i < count($r->galleries); $i++) {
            $tag = $page->postTags()->where('reff_id',$r->galleries[$i])->first();

              if($tag){}else{
              $tag =new PostAttribute();
              $tag->type=2;
              $tag->src_id=$page->id;
              $tag->reff_id=$r->galleries[$i];
              }
              $tag->save();
         }
       }else{
        $page->postTags()->delete();
       }

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($page,['image'=>'image','banner'=>'banner']));

      }

      if($action=='delete'){
        
        //Page Extra Data Delete
        PostExtra::where('type',0)->where('src_id',$page->id)->delete();

        //Page Media File Delete
        $medies =Media::where('src_type',1)->where('src_id',$page->id)->get();
        foreach ($medies as  $media) {
            if(File::exists($media->file_url)){
                File::delete($media->file_url);
            }
            $media->delete();
        }

        //Page Delete
        $page->delete();
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Done',redirect()->back());

      }

      $extraDatas=PostExtra::where('src_id',$id)->get();
      
      $galleries=Attribute::latest()->where('type',4)->where('status','<>','temp')->where('parent_id',null)
      ->select(['id','name'])
      ->get();

      return view(adminTheme().'pages.pageEdit',compact('page','extraDatas','galleries'));
  }


// Page Management Function End




    //Clients Function

    // Delete attribute (client/brand/slider/gallery/slide) with its media files
    protected function deleteAttributeWithMedia($data){
      $medias =Media::latest()->where('src_type',3)->where('src_id',$data->id)->get();
      foreach($medias as $media){
        if(File::exists($media->file_url)){
          File::delete($media->file_url);
        }
        $media->delete();
      }
      $data->delete();
    }

    // Client/Brand edit rules (max = attributes column size; text column ~64KB => max 20000 chars, safe for 3-byte Bangla)
    protected function attributeContentRules(){
      return [
        'name' => 'required|max:200',
        'short_description' => 'nullable|max:20000',
        'description' => 'nullable|max:20000',
        'seo_title' => 'nullable|max:100',
        'seo_description' => 'nullable|max:500',
        'seo_keyword' => 'nullable|max:2000',
        'created_at' => 'nullable|date',
        'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
        'banner' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
      ];
    }

    // Bulk action for client/brand list: 1=active, 2=inactive, 3=feature, 4=un-feature, 5=delete
    protected function attributeBulkAction(Request $r,$type,$allPer){
      if(!$r->checkid){
        return $this->ajaxOrRedirect($r,false,'Please Need To Select Minimum One Item',redirect()->back());
      }

      $datas=Attribute::latest()->where('type',$type)->whereIn('id',$r->checkid)->get();

      foreach($datas as $data){
        if($allPer && $data->addedby_id!=Auth::id()){
          continue; // You are unauthorized Try!!
        }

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
          $this->deleteAttributeWithMedia($data);
        }
      }

      return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
    }

    public function clients(Request $r){

      $allPer = !Auth::user()->can('clients.all');

      // Filter Action
      if($r->action){
        return $this->attributeBulkAction($r,3,$allPer);
      }

      $clients=Attribute::latest()->where('type',3)->where('status','<>','temp')
        ->where(function($q) use ($r,$allPer) {

          if($r->search){
              $q->where('name','LIKE','%'.$r->search.'%');
          }

          if($r->status){
             $q->where('status',$r->status);
          }

          // Check Permission
          if($allPer){
           $q->where('addedby_id',auth::id());
          }

      })
      ->select(['id','name','slug','type','created_at','addedby_id','status','featured'])
      ->paginate(25)->withQueryString();

      //Total Count Results
      $total = Attribute::where('type',3)->where('status','<>','temp')
      ->selectRaw('count(*) as total')
      ->selectRaw("count(case when status = 'active' then 1 end) as active")
      ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
      ->first();

      return view(adminTheme().'clients.clientsAll',compact('clients','total'));
    }

    public function clientsAction(Request $r,$action,$id=null){
      // Add Client Action Start
      if($action=='create'){

        $client =Attribute::where('type',3)->where('status','temp')->where('addedby_id',Auth::id())->first();
        if(!$client){
          $client =new Attribute();
          $client->type =3;
          $client->status ='temp';
          $client->addedby_id =Auth::id();
        }
        $client->created_at=Carbon::now();
        $client->save();

        return redirect()->route('admin.clientsAction',['edit',$client->id]);

      }

      // Add Client Action End


      $client =Attribute::where('type',3)->find($id);
      if(!$client){
        return $this->ajaxOrRedirect($r,false,'This Client Are Not Found',redirect()->route('admin.clients'));
      }

      //Check Authorized User
      $allPer = !Auth::user()->can('clients.all');
      if($allPer && $client->addedby_id!=Auth::id()){
        return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.clients'));
      }

      // Update Client Action Start
      if($action=='update'){
          $check = $r->validate($this->attributeContentRules());

        $client->name=$r->name;
        $client->short_description=$r->short_description;
        $client->description=$r->description;
        $client->seo_title=$r->seo_title;
        $client->seo_description=$r->seo_description;
        $client->seo_keyword=$r->seo_keyword;

        ///////Image UploadStart////////////

        if($r->hasFile('image')){
          $file =$r->image;
          $src  =$client->id;
          $srcType  =3;
          $fileUse  =1;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }

        ///////Image Upload End////////////

        ///////Banner Upload End////////////

        if($r->hasFile('banner')){

          $file =$r->banner;
          $src  =$client->id;
          $srcType  =3;
          $fileUse  =2;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);

        }

        ///////Banner Upload End////////////

        $slug = Str::slug($r->name);
        if (!$slug) {
            $client->slug = $client->id;
        } else {
            $exists = Attribute::where('type',3)->where('slug', $slug)->where('id', '!=', $client->id)->exists();
            $client->slug = $exists ? $slug . '-' . $client->id : $slug;
        }
        $createDate = $r->created_at ? Carbon::parse($r->created_at . ' ' . Carbon::now()->format('H:i:s')) : Carbon::now();
        if (!$createDate->isSameDay($client->created_at)) {
          $client->created_at = $createDate;
        }

        $client->status =$r->status?'active':'inactive';
        $client->featured =$r->featured?1:0;
        $client->editedby_id =Auth::id();
        $client->save();

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($client,['image'=>'image','banner'=>'banner']));

      }

      // Update Client Action End


      // Delete Client Action Start
      if($action=='delete'){
        $this->deleteAttributeWithMedia($client);
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted',redirect()->route('admin.clients'));
      }
      // Delete Client Action End

      return view(adminTheme().'clients.clientsEdit',compact('client'));
    }


    //Clients Function End

    //Brands Function

    public function brands(Request $r){

      $allPer = !Auth::user()->can('brands.all');

      // Filter Action
      if($r->action){
        return $this->attributeBulkAction($r,2,$allPer);
      }

      $brands=Attribute::latest()->where('type',2)->where('status','<>','temp')
        ->where(function($q) use ($r,$allPer) {

          if($r->search){
              $q->where('name','LIKE','%'.$r->search.'%');
          }


          if($r->status){
             $q->where('status',$r->status);
          }

          // Check Permission
          if($allPer){
           $q->where('addedby_id',auth::id());
          }

      })
      ->select(['id','name','slug','type','created_at','addedby_id','status','featured'])
      ->paginate(25)->withQueryString();

      //Total Count Results
      $total = Attribute::where('type',2)->where('status','<>','temp')
      ->selectRaw('count(*) as total')
      ->selectRaw("count(case when status = 'active' then 1 end) as active")
      ->selectRaw("count(case when status = 'inactive' then 1 end) as inactive")
      ->first();

      return view(adminTheme().'brands.brandsAll',compact('brands','total'));

    }

    public function brandsAction(Request $r,$action,$id=null){
      // Add Brand Action Start
      if($action=='create'){

        $brand =Attribute::where('type',2)->where('status','temp')->where('addedby_id',Auth::id())->first();
        if(!$brand){
          $brand =new Attribute();
          $brand->type =2;
          $brand->status ='temp';
          $brand->addedby_id =Auth::id();
        }
        $brand->created_at =Carbon::now();
        $brand->save();

        return redirect()->route('admin.brandsAction',['edit',$brand->id]);
      }
      // Add Brand Action End

      $brand =Attribute::where('type',2)->find($id);
      if(!$brand){
        return $this->ajaxOrRedirect($r,false,'This Brand Are Not Found',redirect()->route('admin.brands'));
      }

      //Check Authorized User
      $allPer = !Auth::user()->can('brands.all');
      if($allPer && $brand->addedby_id!=Auth::id()){
        return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.brands'));
      }

      // Update Brand Action Start
      if($action=='update'){

          $check = $r->validate($this->attributeContentRules());

          $brand->name=$r->name;
          $brand->short_description=$r->short_description;
          $brand->description=$r->description;
          $brand->seo_title=$r->seo_title;
          $brand->seo_description=$r->seo_description;
          $brand->seo_keyword=$r->seo_keyword;

           ///////Image UploadStart////////////

            if($r->hasFile('image')){
              $file =$r->image;
              $src  =$brand->id;
              $srcType  =3;
              $fileUse  =1;
              $author=Auth::id();
              uploadFile($file,$src,$srcType,$fileUse,$author);
            }

            ///////Image Upload End////////////

            ///////Banner Upload End////////////

            if($r->hasFile('banner')){

              $file =$r->banner;
              $src  =$brand->id;
              $srcType  =3;
              $fileUse  =2;
              $author=Auth::id();
              uploadFile($file,$src,$srcType,$fileUse,$author);

            }

            ///////Banner Upload End////////////
            $slug = Str::slug($r->name);
            if (!$slug) {
                $brand->slug = $brand->id;
            } else {
                $exists = Attribute::where('type',2)->where('slug', $slug)->where('id', '!=', $brand->id)->exists();
                $brand->slug = $exists ? $slug . '-' . $brand->id : $slug;
            }
            $createDate = $r->created_at ? Carbon::parse($r->created_at . ' ' . Carbon::now()->format('H:i:s')) : Carbon::now();
            if (!$createDate->isSameDay($brand->created_at)) {
              $brand->created_at = $createDate;
            }
            $brand->status =$r->status?'active':'inactive';
            $brand->featured =$r->featured?1:0;
            $brand->editedby_id =Auth::id();
            $brand->save();

            return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($brand,['image'=>'image','banner'=>'banner']));

      }
      // Update Brand Action Start

      // Delete Brand Action Start
      if($action=='delete'){
          $this->deleteAttributeWithMedia($brand);
          return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted',redirect()->route('admin.brands'));
      }
      // Delete Brand Action End

      return view(adminTheme().'brands.brandsEdit',compact('brand'));
    }

    //Brands Function End


    //Sliders Function
    public function sliders(Request $r){

      $allPer = !Auth::user()->can('sliders.all');

      $sliders=Attribute::latest()->where('type',1)->where('status','<>','temp')->where('parent_id',null)
      ->where(function($q) use ($allPer) {
          // Check Permission
          if($allPer){
           $q->where('addedby_id',auth::id());
          }
      })
      ->select(['id','name','location','type','created_at','addedby_id','status','featured'])
      ->paginate(25);

      return view(adminTheme().'sliders.slidersAll',compact('sliders'));
    }

    public function slidersAction(Request $r,$action,$id=null){
      //Create Slider Start
      if($action=='create'){
        $slider =Attribute::latest()->where('type',1)->where('addedby_id',Auth::id())->where('status','temp')->first();
        if(!$slider){
          $slider =new Attribute();
          $slider->type =1;
          $slider->status ='temp';
          $slider->addedby_id =Auth::id();
        }
        $slider->created_at =Carbon::now();
        $slider->save();

        return redirect()->route('admin.slidersAction',['edit',$slider->id]);
      }
      //Create Slider End

      $slider =Attribute::where('type',1)->find($id);
      if(!$slider){
        return $this->ajaxOrRedirect($r,false,'This Slider Are Not Found',redirect()->route('admin.sliders'));
      }

      //Check Authorized User
      $allPer = !Auth::user()->can('sliders.all');
      if($allPer && $slider->addedby_id!=Auth::id()){
        return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.sliders'));
      }

      // Update Slider Action Start
      if($action=='update'){

        $check = $r->validate([
            'name' => 'required|max:200',
            'location' => 'nullable|max:100',
            'description' => 'nullable|max:20000',
            'vediolink' => 'nullable|max:100',
            'slideid.*' => 'nullable|integer',
            'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
            'images.*' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:25600',
            'banner' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
        ]);

        $activeSlider =Attribute::where('type',1)->where('location',$r->location)->whereNotIn('id',[$slider->id])->first();

        if($activeSlider && $r->location){
          return $this->ajaxOrRedirect($r,false,'This Location Have Already a slider',redirect()->back());
        }

        $slider->name=$r->name;
        $slider->description=$r->description;
        $slider->location=$r->location;
        $slider->seo_title=$r->vediolink;

        ///////Image UploadStart////////////

        if($r->hasFile('image')){
          $file =$r->image;
          $src  =$slider->id;
          $srcType  =3;
          $fileUse  =1;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }

        ///////Image Upload End////////////

        ///////Banner Upload End////////////

        if($r->hasFile('banner')){

          $file =$r->banner;
          $src  =$slider->id;
          $srcType  =3;
          $fileUse  =2;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);

        }

        ///////Banner Upload End////////////

        ///////Gallery Images UploadStart////////////

        $files=$r->file('images');
        if($files){

            foreach($files as $file)
            {

              $slide =new Attribute();
              $slide->type =1;
              $slide->parent_id =$slider->id;
              $slide->status ='active';
              $slide->addedby_id =Auth::id();
              $slide->save();

              $src  =$slide->id;
              $srcType  =3;
              $fileUse  =1;
              $author  =Auth::id();
              uploadFile($file,$src,$srcType,$fileUse,$author);

            }
          }

        ///////Slide Drag Update Start////////////
        if(isset($r->slideid)){
          for ($i=0; $i < count($r->slideid); $i++) {
            $slide =$slider->sliderItems->find($r->slideid[$i]);
            if($slide){
              $slide->view=$i;
              $slide->save();
            }
          }
        }
        ///////Slide Drag Update End////////////
        $slug = Str::slug($r->name);
        if (!$slug) {
            $slider->slug = $slider->id;
        } else {
            $exists = Attribute::where('type',1)->where('slug', $slug)->where('id', '!=', $slider->id)->exists();
            $slider->slug = $exists ? $slug . '-' . $slider->id : $slug;
        }
        $slider->status =$r->status?'active':'inactive';
        $slider->editedby_id =Auth::id();
        $slider->save();

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($slider,['image'=>'image']));

      }
      // Update Slider Action End

      // Delete Slider Action Start
      if($action=='delete'){
          //Sub Slider Items Delete
          foreach($slider->sliderItems as $slide){
            $this->deleteAttributeWithMedia($slide);
          }

        $this->deleteAttributeWithMedia($slider);

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted',redirect()->route('admin.sliders'));

      }
      // Delete Slider Action End

      return view(adminTheme().'sliders.slidersEdit',compact('slider'));
    }

    public function slideAction(Request $r,$action,$id){
      $slide =Attribute::where('type',1)->find($id);
      if(!$slide){
        return $this->ajaxOrRedirect($r,false,'This Slide Are Not Found',redirect()->route('admin.sliders'));
      }

      // Update Slide Slider Action Start
      if($action=='update'){
          $check = $r->validate([
              'name' => 'nullable|max:200',
              'description' => 'nullable|max:20000',
              'buttonText' => 'nullable|max:100',
              'buttonLink' => 'nullable|max:500',
              'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
              'banner' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
          ]);

        $slide->name =$r->name;
        $slide->seo_title=$r->buttonText?:null;
        $slide->seo_description=$r->buttonLink?:null;
        $slide->description=$r->description;

        ///////Image UploadStart////////////

        if($r->hasFile('image')){
          $file =$r->image;
          $src  =$slide->id;
          $srcType  =3;
          $fileUse  =1;
          $author  =Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }

        ///////Image Upload End////////////

        ///////Banner Upload End////////////

        if($r->hasFile('banner')){

          $file =$r->banner;
          $src  =$slide->id;
          $srcType  =3;
          $fileUse  =2;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);

        }

        ///////Banner Upload End////////////

        $slug =Str::slug($r->name);
        if($slug==null){
          $slide->slug=$slide->id;
        }else{
          if(Attribute::where('type',1)->where('slug',$slug)->whereNotIn('id',[$slide->id])->count() >0){
          $slide->slug=$slug.'-'.$slide->id;
          }else{
          $slide->slug=$slug;
          }
        }
        $slide->status =$r->status?'active':'inactive';
        $slide->editedby_id =Auth::id();
        $slide->save();

        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($slide,['image'=>'image','banner'=>'banner']));

      }
      // Update Slide Slider Action End

      // Delete Slide Slider Action Start
      if($action=='delete'){
        $this->deleteAttributeWithMedia($slide);
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted',redirect()->back());
      }
      // Delete Slide Slider Action End


      return  view(adminTheme().'sliders.slideEdit',compact('slide'));
    }

    //Sliders Function End


    //Galleries Function Start

    public function galleries(Request $r){

      $allPer = !Auth::user()->can('galleries.all');

      $galleries=Attribute::latest()->where('type',4)->where('status','<>','temp')->where('parent_id',null)
      ->where(function($q) use ($allPer) {
          // Check Permission
          if($allPer){
           $q->where('addedby_id',auth::id());
          }
      })
      ->select(['id','name','location','type','created_at','addedby_id','status','featured'])
      ->paginate(25);
      return view(adminTheme().'galleries.galleriesAll',compact('galleries'));

    }

    public function galleriesAction(Request $r,$action,$id=null){

      //Create Gallery Start
      if($action=='create'){
        $gallery =Attribute::latest()->where('type',4)->where('addedby_id',Auth::id())->where('status','temp')->first();
        if(!$gallery){
        $gallery =new Attribute();
        $gallery->type =4;
        $gallery->status ='temp';
        $gallery->addedby_id =Auth::id();
        $gallery->save();
        }else{
        $gallery->created_at =Carbon::now();
        $gallery->save();
        }
        return redirect()->route('admin.galleriesAction',['edit',$gallery->id]);
      }
      //Create Gallery End

      $gallery =Attribute::where('type',4)->find($id);
      if(!$gallery){
        return $this->ajaxOrRedirect($r,false,'This Gallery Are Not Found',redirect()->route('admin.galleries'));
      }

      //Check Authorized User
      $allPer = !Auth::user()->can('galleries.all');
      if($allPer && $gallery->addedby_id!=Auth::id()){
        return $this->ajaxOrRedirect($r,false,'You are unauthorized Try!!',redirect()->route('admin.galleries'));
      }

      //Update Gallery Start
      if($action=='update'){

        $check = $r->validate([
            'name' => 'required|max:200',
            'location' => 'nullable|max:100',
            'description' => 'nullable|max:20000',
            'imageid.*' => 'nullable|integer',
            'imageName.*' => 'nullable|max:200',
            'imageDescription.*' => 'nullable|max:20000',
            'checkid.*' => 'nullable|integer',
            'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
            'images.*' => 'nullable|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff,mp4|max:25600',
            'banner' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
        ]);

        $activeGallery =Attribute::where('type',4)->where('location',$r->location)->whereNotIn('id',[$gallery->id])->first();

        if($activeGallery && $r->location){
          return $this->ajaxOrRedirect($r,false,'This Location Have Already a Gallery',redirect()->back());
        }

        $gallery->name=$r->name;
        $gallery->description=$r->description;
        $gallery->location=$r->location;

        ///////Image UploadStart////////////

        if($r->hasFile('image')){
          $file =$r->image;
          $src  =$gallery->id;
          $srcType  =3;
          $fileUse  =1;
          $author =Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);
        }
        ///////Image Upload End////////////

        ///////Banner Upload End////////////

        if($r->hasFile('banner')){

          $file =$r->banner;
          $src  =$gallery->id;
          $srcType  =3;
          $fileUse  =2;
          $author=Auth::id();
          uploadFile($file,$src,$srcType,$fileUse,$author);

        }

        ///////Banner Upload End////////////

        ///////Gallery Images UploadStart////////////

        $files=$r->file('images');
        if($files){

            foreach($files as $file)
            {

              $file =$file;
              $src  =$gallery->id;
              $srcType  =3;
              $fileUse  =3;
              $fileStatus=false;
              $author=Auth::id();
              uploadFile($file,$src,$srcType,$fileUse,$author,$fileStatus);
            }
          }

        ///////Gallery Images Upload End////////////

        $slug =Str::slug($r->name);
        if($slug==null){
          $gallery->slug=$gallery->id;
        }else{
          if(Attribute::where('type',4)->where('slug',$slug)->whereNotIn('id',[$gallery->id])->count() >0){
          $gallery->slug=$slug.'-'.$gallery->id;
          }else{
          $gallery->slug=$slug;
          }
        }
        $gallery->status =$r->status?'active':'inactive';
        $gallery->editedby_id =Auth::id();
        $gallery->save();

        if(isset($r->imageid)){

          for ($i=0; $i < count($r->imageid); $i++) {
              $image =$gallery->galleryImages()->where('id',$r->imageid[$i])->first();

              if($image){
                $image->drag=$i;
                $image->alt_text=$r->imageName[$i];
                $image->description=$r->imageDescription[$i];
                $image->save();
              }
          }

        }

        if(isset($r->checkid)){

          for ($i=0; $i < count($r->checkid); $i++) {
              $image =$gallery->galleryImages()->where('id',$r->checkid[$i])->first();
              if($image){
                if(File::exists($image->file_url)){
                    File::delete($image->file_url);
                }
               $image->delete();
              }

            }
        }


        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back(),$this->imageResponse($gallery,['image'=>'image']));

      }
      //Update Gallery End

      //Delete Gallery Start
      if($action=='delete'){
        $this->deleteAttributeWithMedia($gallery);
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted',redirect()->route('admin.galleries'));
      }
      //Delete Gallery End

      return view(adminTheme().'galleries.galleriesEdit',compact('gallery'));

    }

    //Galleries Function End





    // User Management Function Start

    public function usersAdmin(Request $r){

      //Filter Actions Start
      if($r->action){
        if(!$r->checkid){
          return $this->ajaxOrRedirect($r,false,'Please Need To Select Minimum One User',redirect()->back());
        }

        $datas=User::latest()->whereIn('status',[0,1])->where('admin',true)->whereIn('id',$r->checkid)->get();

        foreach($datas as $data){

            if($data->id==Auth::id()){
              continue;
            }

            if($r->action==1){
              $data->status=1;
              $data->save();
            }elseif($r->action==2){
              $data->status=0;
              $data->save();
            }elseif($r->action==3){
              $data->featured=true;
              $data->save();
            }elseif($r->action==4){
              $data->featured=false;
              $data->save();
            }elseif($r->action==5){

              //User Media File Delete
              $data->admin=false;
              $data->addedby_at=null;
              $data->permission_id=null;
              $data->addedby_id=null;
              $data->save();

            }

        }

        return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
      }

      //Filter Action End


      $users =User::latest()->whereIn('status',[0,1])->where('admin',true)
      ->where(function($q) use($r) {

          if($r->search){
              $q->where(function($qq) use($r){
                  $qq->where('name','LIKE','%'.$r->search.'%')
                  ->orWhere('email','LIKE','%'.$r->search.'%')
                  ->orWhere('mobile','LIKE','%'.$r->search.'%');
              });
          }

          if($r->role){
             $q->where('permission_id',$r->role);
          }

          if($r->status=='active'){
             $q->where('status',1);
          }elseif($r->status=='inactive'){
             $q->where('status',0);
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

              $q->whereDate('addedby_at','>=',$from)->whereDate('addedby_at','<=',$to);
          }

      })
      ->select(['id','permission_id','name','email','mobile','addedby_at','addedby_id','status'])
      ->paginate(25)->withQueryString();

      //Total Count Results
      $total = User::whereIn('status',[0,1])->where('admin',true)
      ->selectRaw('count(*) as total')
      ->selectRaw("count(case when status = 1 then 1 end) as active")
      ->selectRaw("count(case when status = 0 then 1 end) as inactive")
      ->first();

      $roles =Permission::latest()->where('status','active')->get();

      return view(adminTheme().'users.admins.users',compact('users','total','roles'));
    }

    public function usersAdminAction (Request $r,$action,$id=null){

      //Add Admin User Start
      if($action=='create' && $r->isMethod('post')){

        $r->validate([
            'username' => 'required|max:100',
        ]);

        if(filter_var($r->username, FILTER_VALIDATE_EMAIL)){
          $hasUser =User::latest()->whereIn('status',[0,1])->where('email',$r->username)->first();
        }else{
          $hasUser =User::latest()->whereIn('status',[0,1])->where('mobile',$r->username)->first();
        }

        if(!$hasUser){
            return $this->ajaxOrRedirect($r,false,'This User Are Not Register',redirect()->route('admin.usersAdmin'));
        }

        if($hasUser->admin){
            return $this->ajaxOrRedirect($r,false,'This User Are already Admin Authorize',redirect()->route('admin.usersAdmin'));
        }

        $hasUser->admin=true;
        $hasUser->permission_id=1;
        $hasUser->addedby_at=Carbon::now();
        $hasUser->addedby_id=Auth::id();
        $hasUser->save();

        $editUrl =route('admin.usersAdminAction',['edit',$hasUser->id]);
        return $this->ajaxOrRedirect($r,true,'User Are Successfully Admin Authorize Done!',redirect($editUrl),['redirect'=>$editUrl]);

      }
      //Add Admin User End


      $user=User::whereIn('status',[0,1])->where('admin',true)->find($id);

      if(!$user){
        return $this->ajaxOrRedirect($r,false,'This Admin User Are Not Found',redirect()->route('admin.usersAdmin'));
      }

        if($action=='view'){
          return view(adminTheme().'users.admins.viewUser',compact('user'));
        }

        //Update User Profile Start
        if($action=='update' && $r->isMethod('post')){

            $check = $r->validate([
                 'name' => 'required|max:100|unique:users,name,'.$user->id,
                 'email' => 'required|max:100|unique:users,email,'.$user->id,
                 'mobile' => 'nullable|max:20|unique:users,mobile,'.$user->id,
                 'gender' => 'nullable|max:10',
                 'address' => 'nullable|max:191',
                 'division' => 'nullable|integer',
                 'district' => 'nullable|integer',
                 'city' => 'nullable|integer',
                 'postal_code' => 'nullable|max:10',
                 'role' => 'nullable|numeric',
                 'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',

             ]);

           $user->name =$r->name;
           $user->mobile =$r->mobile;
           $user->email =$r->email;
           $user->gender =$r->gender;
           $user->address_line1 =$r->address;
           $user->division =$r->division;
           $user->district =$r->district;
           $user->city =$r->city;
           $user->postal_code =$r->postal_code;
           $user->permission_id =$r->role;

           ///////Image UploadStart////////////
           if($r->hasFile('image')){
             $file =$r->image;
             $src  =$user->id;
             $srcType  =6;
             $fileUse  =1;
             $author=Auth::id();
             uploadFile($file,$src,$srcType,$fileUse,$author);
           }
           ///////Image Upload End////////////

           $user->status=$r->status?true:false;
           $user->save();

           return $this->ajaxOrRedirect($r,true,'Your Updated Are Successfully Done!',redirect()->route('admin.usersAdminAction',['edit',$user->id]),$this->imageResponse($user,['profile'=>'image']));
        }
        //Update User Profile End

        //Update User Password Start
        if($action=='change-password' && $r->isMethod('post')){
          return $this->userChangePassword($r,$user);
        }
        //Update User Password End

        //Delete User End
        if($action=='delete'){
          if($user->id==Auth::id()){
            return $this->ajaxOrRedirect($r,false,'You Can Not Remove Yourself',redirect()->route('admin.usersAdmin'));
          }

          $user->admin=false;
          $user->addedby_at=null;
          $user->permission_id=null;
          $user->addedby_id=null;
          $user->save();

          return $this->ajaxOrRedirect($r,true,'Admin User Are Removed Successfully Done',redirect()->route('admin.usersAdmin'));
        }
        //Delete User End
        $roles =Permission::latest()->where('status','active')->get();

        return view(adminTheme().'users.admins.editUser',compact('user','roles'));

    }

    protected function userChangePassword(Request $r,$user){

      $r->validate([
          'old_password' => 'required|string|min:8',
          'password' => 'required|string|min:8|confirmed|different:old_password',
      ]);

      if(!Hash::check($r->old_password, $user->password)){
        throw ValidationException::withMessages(['old_password'=>'Current Password Are Not Match']);
      }

      $user->password_show=$r->password;
      $user->password=Hash::make($r->password);
      $user->update();

      return $this->ajaxOrRedirect($r,true,'Password Changed Successfully Done',redirect()->back(),[
        'fill'=>['old_password'=>$r->password],
      ]);
    }



    public function usersCustomer(Request $r){

      //Filter Actions Start
      if($r->action){
        if(!$r->checkid){
          return $this->ajaxOrRedirect($r,false,'Please Need To Select Minimum One User',redirect()->back());
        }

        $datas=User::latest()->whereIn('status',[0,1])->whereIn('id',$r->checkid)->get();

        foreach($datas as $data){

            if($data->id==Auth::id()){
              continue;
            }

            if($r->action==1){
              $data->status=1;
              $data->save();
            }elseif($r->action==2){
              $data->status=0;
              $data->save();
            }elseif($r->action==3){
              $data->featured=true;
              $data->save();
            }elseif($r->action==4){
              $data->featured=false;
              $data->save();
            }elseif($r->action==5){
              $this->deleteUserWithMedia($data);
            }

        }

        return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
      }

      //Filter Action End

      $users =User::latest()->whereIn('status',[0,1])
      ->where(function($q) use($r) {

          if($r->search){
              $q->where(function($qq) use($r){
                  $qq->where('name','LIKE','%'.$r->search.'%')
                  ->orWhere('email','LIKE','%'.$r->search.'%')
                  ->orWhere('mobile','LIKE','%'.$r->search.'%');
              });
          }

          if($r->status=='active'){
             $q->where('status',1);
          }elseif($r->status=='inactive'){
             $q->where('status',0);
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

      })
      ->select(['id','permission_id','name','email','mobile','created_at','addedby_id','status'])
        ->paginate(25)->withQueryString();

      //Total Count Results
      $total = User::whereIn('status',[0,1])
      ->selectRaw('count(*) as total')
      ->selectRaw("count(case when status = 1 then 1 end) as active")
      ->selectRaw("count(case when status = 0 then 1 end) as inactive")
      ->first();

      return view(adminTheme().'users.customers.users',compact('users','total'));
    }

    protected function deleteUserWithMedia($user){
      $userFiles =Media::latest()->where('src_type',6)->where('src_id',$user->id)->get();
      foreach ($userFiles as $media) {
          if(File::exists($media->file_url)){
                File::delete($media->file_url);
            }
          $media->delete();
      }
      $user->delete();
    }


    public function usersCustomerAction(Request $r,$action,$id=null){

      //Add New User Start
      if($action=='create' && $r->isMethod('post')){

        $r->validate([
            'name' => 'required|max:100',
            'email_mobile' => 'required|max:100',
        ]);

        $user =User::where('email',$r->email_mobile)->orWhere('mobile',$r->email_mobile)->first();
        $message ='This User Already Registered';
        if(!$user){
          $password=Str::random(8);
          $user =new User();
          $user->name =$r->name;
          if(filter_var($r->email_mobile, FILTER_VALIDATE_EMAIL)){
            $user->email =$r->email_mobile;
          }else{
            $user->mobile =$r->email_mobile;
          }
          $user->password_show=$password;
          $user->password=Hash::make($password);
          $user->save();
          $message ='User Are Successfully Created!';
        }

        $editUrl =route('admin.usersCustomerAction',['edit',$user->id]);
        return $this->ajaxOrRedirect($r,true,$message,redirect($editUrl),['redirect'=>$editUrl]);
      }
      //Add New User End


      $user=User::whereIn('status',[0,1])->find($id);
      if(!$user){
        return $this->ajaxOrRedirect($r,false,'This User Are Not Found',redirect()->route('admin.usersCustomer'));
      }

      if($action=='view'){
        return view(adminTheme().'users.customers.viewUser',compact('user'));
      }

      //Update User Profile Start
      if($action=='update' && $r->isMethod('post')){

          $check = $r->validate([
                'name' => 'required|max:100',
                'email'  => 'nullable|email|max:100|unique:users,email,' . $user->id . '|required_without:mobile',
                'mobile' => 'nullable|max:20|unique:users,mobile,' . $user->id . '|required_without:email',
                'gender' => 'nullable|max:10',
                'address' => 'nullable|max:191',
                'division' => 'nullable|integer',
                'district' => 'nullable|integer',
                'city' => 'nullable|integer',
                'created_at' => 'nullable|date|max:50',
                'postal_code' => 'nullable|max:10',
                'image' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
            ]);

          $user->name =$r->name;
          $user->mobile =$r->mobile;
          $user->email =$r->email;
          $user->gender =$r->gender;
          $user->address_line1 =$r->address;
          $user->division =$r->division;
          $user->district =$r->district;
          $user->city =$r->city;
          $user->postal_code =$r->postal_code;
          $user->created_at =$r->created_at?:Carbon::now();

          ///////Image UploadStart////////////
          if($r->hasFile('image')){

            $file =$r->image;
            $src  =$user->id;
            $srcType  =6;
            $fileUse  =1;
            $author =Auth::id();
            uploadFile($file,$src,$srcType,$fileUse,$author);
          }
          ///////Image Upload End////////////

          $user->status=$r->status?true:false;
          $user->save();

          return $this->ajaxOrRedirect($r,true,'Your Updated Are Successfully Done!',redirect()->back(),$this->imageResponse($user,['profile'=>'image']));

        }
        //Update User Profile End

        //Update User Password Change Start
        if($action=='change-password' && $r->isMethod('post')){
          return $this->userChangePassword($r,$user);
        }
        //Update User Password Change End

        //Delete User Start
        if($action=='delete'){
          if($user->id==Auth::id()){
            return $this->ajaxOrRedirect($r,false,'You Can Not Delete Yourself',redirect()->back());
          }

          $this->deleteUserWithMedia($user);
          return $this->ajaxOrRedirect($r,true,'User Are Deleted Successfully Deleted!',redirect()->back());
        }
        //Delete User End

      return view(adminTheme().'users.customers.editUser',compact('user'));

    }

    public function subscribes(Request $r){

    // Filter Action Start
      if($r->action){
        if(!$r->checkid){
          return $this->ajaxOrRedirect($r,false,'Please Need To Select Minimum One Subscriber',redirect()->back());
        }

        Subscriber::latest()->whereIn('id',$r->checkid)->delete();

        return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
      }

      //Filter Action End

    $subscribes =Subscriber::latest()
    ->where(function($q) use ($r){

      if($r->search){
            $q->where('email','LIKE','%'.$r->search.'%');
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

    })
    ->paginate(50)->withQueryString();

    return view(adminTheme().'users.subscribes.subscribeAll',compact('subscribes'));
  }


public function userRoles(Request $r){
  $allPer = !Auth::user()->can('adminRoles.all');

  $roles =Permission::oldest('id')
  ->where('status','active')
  ->where(function($q) use($r,$allPer) {

      if($r->search){
          $q->where('name','LIKE','%'.$r->search.'%');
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

     // Check Permission
      if($allPer){
       $q->where('addedby_id',auth::id()); 
      }

  })
  ->select(['id','name','permissions','created_at','addedby_id','status'])
  ->withCount('users')
    ->paginate(25)->withQueryString();

  return view(adminTheme().'users.roles.userRoles',compact('roles'));
}


  public function userRoleAction(Request $r,$action,$id=null){

    if($action=='create'){
        $role  =Permission::where('addedby_id',Auth::id())->where('status','temp')->first();
        if(!$role){
          $role = new Permission();
          $role->status='temp';
          $role->addedby_id=Auth::id();
        }
        $role->created_at=Carbon::now();
        $role->save();

        return redirect()->route('admin.userRoleAction',['edit',$role->id]);
    }

    $role=Permission::find($id);
    if(!$role){
      return $this->ajaxOrRedirect($r,false,'This Role Are Not Found',redirect()->route('admin.userRoles'));
    }
    
    if($action=='update'){

      //Role Update
      $check = $r->validate([
          'name' => 'required|max:100',
          'permission' => 'nullable|array',
      ]);

      $role->name =$r->name;
      // Master Admin keeps full access (its checkboxes are read only), only the name changes
      if($role->id!=1){
        $role->permission =$r->permission?:[]; // saved as JSON (Permission model)
      }
      $role->status ='active';
      $role->save();

      return $this->ajaxOrRedirect($r,true,'Role Updated Are Successfully Done!',redirect()->back());
    }
    
    if($action=='delete'){
      //Master Admin role or a role in use can not be deleted
      if($role->id==1){
        return $this->ajaxOrRedirect($r,false,'Master Admin Role Can Not Be Deleted',redirect()->route('admin.userRoles'));
      }
      if(User::where('permission_id',$role->id)->exists()){
        return $this->ajaxOrRedirect($r,false,'This Role Is Used By Admin Users. Change Their Role First',redirect()->route('admin.userRoles'));
      }

      //Role Delete
      $role->delete();

      return $this->ajaxOrRedirect($r,true,'Role Deleted Are Successfully Done!',redirect()->route('admin.userRoles'));

    }

    return view(adminTheme().'users.roles.userRoleEdit',compact('role'));

  }
    
  // User Management Function End


  // Setting Function Start
  public function setting(Request $r,$type){

    $general =general();
    if($type=='general'){
      return view(adminTheme().'setting.general',compact('general','type'));
    }else if($type=='mail'){
      return view(adminTheme().'setting.mail',compact('general','type'));
    }else if($type=='sms'){
      return view(adminTheme().'setting.sms',compact('general','type'));
    }else if($type=='social'){
      return view(adminTheme().'setting.social',compact('general','type'));
    }else if($type=='document'){
      return view(adminTheme().'setting.document',compact('general','type'));
    }else if(in_array($type,['logo','favicon','banner'])){

      if(File::exists($general->$type)){
            File::delete($general->$type);
      }
      $general->$type=null;
      $general->save();

      $message =ucfirst($type).' Deleted Are Successfully Done!';

      if($r->ajax()){
        return response()->json([
            'success'=>true,
            'message'=>$message,
            'image'=>method_exists($general,$type)?asset($general->$type()):null,
        ]);
      }

      Session()->flash('success',$message);
      return redirect()->back();
    }else if($type=='cache-clear'){

      //return view(adminTheme().'setting.cacheDatabase',compact('general','type'));
      
      Artisan::call('cache:clear');
      Artisan::call('config:clear');
      Artisan::call('config:cache');
      Artisan::call('view:clear');
      Artisan::call('route:clear');
      Artisan::call('clear-compiled');

      Session()->flash('success','Cache Clear Are Successfully Done!');

      return redirect()->route('admin.dashboard');

    }else{
      return redirect()->route('admin.setting','general');
    }

  }


  // setting image (logo, favicon, banner) => medies/Mon_Year/file, old file deleted
  protected function settingImage($file,$old){

    if($old && File::exists($old)){
      File::delete($old);
    }

    $folder =Carbon::now()->format('M').'_'.Carbon::now()->format('Y');
    $img =time().'.'.uniqid().'.'.$file->getClientOriginalExtension();
    $file->move(public_path('medies/'.$folder), $img);

    return 'medies/'.$folder.'/'.$img;
  }

  public function settingUpdate(Request $r,$type){


    $general =general();
    $response =['success'=>true,'message'=>null];
    $redirectType =$type;

    if($type=='general'){

        $check = $r->validate([
            'title' => 'required|max:100',
            'subtitle' => 'nullable|max:200',
            'mobile' => 'nullable|max:100',
            'email' => 'nullable|max:100',
            'currency' => 'nullable|max:10',
            'website' => 'nullable|max:100',
            'meta_author' => 'nullable|max:100',
            'meta_title' => 'nullable|max:200',
            'meta_description' => 'nullable|max:200',
            'logo' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
            'favicon' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
            'banner' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048',
        ]);

        // form field name = setting key
        $general->fill($r->only('title','subtitle','mobile','email','address_one','address_two','currency','website',
            'meta_author','meta_title','meta_keyword','meta_description','script_head','script_body','copyright_text'));

        //Auth Setting (checkbox: off = not sent)
        foreach(['login_status','register_status','forgot_password_status','login_otp','register_otp'] as $key){
            $general->$key =$r->has($key);
        }

        //Images: logo, favicon, banner
        foreach(['logo','favicon','banner'] as $key){
            if($r->hasFile($key)){
                $general->$key =$this->settingImage($r->file($key),$general->$key);
            }
        }
        $general->save();

        $response['message'] ='General Updated Are Successfully Done!';
        $response['images'] =[
            'logo'=>$general->logo?asset($general->logo):null,
            'favicon'=>$general->favicon?asset($general->favicon):null,
        ];

    }


    if($type=='mail'){

      $check = $r->validate([
            'mail_from_address' => 'nullable|max:100',
            'mail_from_name' => 'nullable|max:100',
            'mail_driver' => 'nullable|max:100',
            'mail_host' => 'nullable|max:100',
            'mail_port' => 'nullable|max:100',
            'mail_encryption' => 'nullable|max:100',
            'mail_username' => 'nullable|max:100',
            'mail_password' => 'nullable|max:100',
        ]);

      $general->fill($r->only('mail_from_address','mail_from_name','mail_driver','mail_host','mail_port','mail_encryption','mail_username','mail_password'));
      $general->mail_status =$r->has('mail_status');
      $general->save();

      $response['message'] ='Mail Updated Are Successfully Done!';

    }
    
    if($type=='send-testing-mail'){

        $check = $r->validate([
            'mail_address' => 'required|max:200',
        ]);
        
        if(general()->mail_status && $r->mail_address){
            //Mail Data
            
            $data =array(
                    'title'=>'Test mail for testing',
                    'name'=>'Demo Name',
                    'phone'=>'+8801745454545',
                    'email'=>'demoemail@gmail.com',
                    'subject'=>'Testing Contact Mail for Admin',
                    'comment'=>'We are testing for email testing form admin access . i hope all are successfully working.',
                );
            $datas =array('r'=>$data);
            $template ='mails.ContactMail';
            $toEmail =$r->mail_address?:general()->mail_address;
            $toName =general()->mail_from_name;
            $subject =$r->mail_type.' Mail Testing Form '.general()->title;
            
            $attachments=null;
            if(1==2){
                $attachments[]=array(
                        'path'=>asset($r->bannerFile->file_url),
                        'name'=>$r->bannerFile->file_name,
                        'mime'=>$r->bannerFile->mime_type
                    );
            }
            
            $isSend =sendMail($toEmail,$toName,$subject,$datas,$template);

            if($isSend){
                $response['message'] ='Mail Send Are Successfully Done!.Please chack Email address';
            }else{
                $response =['success'=>false,'message'=>'Mail Send Are Fail!.Please chack Email Setup Configration.'];
            }

        }else{
                $response =['success'=>false,'message'=>'Please Active your Mail status.'];
        }

        $redirectType ='mail';
        
    }

    if($type=='send-testing-sms'){

        $r->validate([
            'mobile_number' => 'required|regex:/^\+?[0-9]{10,15}$/',
        ]);

        if(!general()->sms_status){
            $response =['success'=>false,'message'=>'Please Active your SMS status.'];
        }elseif(sendSms($r->mobile_number,'Test SMS from '.general()->title.'. Your SMS setup is working.')){
            $response['message'] ='SMS Send Are Successfully Done! Please check mobile '.$r->mobile_number;
        }else{
            $response =['success'=>false,'message'=>'SMS Send Are Fail! Please check SMS Setup Configration.'];
        }

        $redirectType ='sms';
    }

    if($type=='sms'){

        $check = $r->validate([
            'sms_type' => 'nullable|max:100',
            'sms_senderid' => 'nullable|max:50',
            'sms_url_nonmasking' => 'nullable|max:200',
            'sms_url_masking' => 'nullable|max:100',
            'sms_username' => 'nullable|max:50',
            'sms_password' => 'nullable|max:50',
        ]);
        
      $general->fill($r->only('sms_type','sms_senderid','sms_url_nonmasking','sms_url_masking','sms_username','sms_password'));
      $general->sms_status =$r->has('sms_status');
      $general->save();

      $response['message'] ='SMS Updated Are Successfully Done!';

    }

    if($type=='social'){
      

        $check = $r->validate([
            'facebook_link' => 'nullable|max:200',
            'twitter_link' => 'nullable|max:200',
            'instagram_link' => 'nullable|max:200',
            'linkedin_link' => 'nullable|max:200',
            'pinterest_link' => 'nullable|max:200',
            'youtube_link' => 'nullable|max:200',
            'whatsapp_link' => 'nullable|max:100',
            'messanger_link' => 'nullable|max:100',
            'fb_app_id' => 'nullable|max:100',
            'fb_app_secret' => 'nullable|max:100',
            'fb_app_redirect_url' => 'nullable|max:200',
            'google_client_id' => 'nullable|max:100',
            'google_client_secret' => 'nullable|max:100',
            'google_client_redirect_url' => 'nullable|max:200',
            'tw_app_id' => 'nullable|max:100',
            'tw_app_secret' => 'nullable|max:100',
            'tw_app_redirect_url' => 'nullable|max:200',
        ]);

        $general->fill($r->only('facebook_link','twitter_link','instagram_link','linkedin_link','pinterest_link','youtube_link',
            'whatsapp_link','messanger_link','fb_app_id','fb_app_secret','fb_app_redirect_url',
            'google_client_id','google_client_secret','google_client_redirect_url','tw_app_id','tw_app_secret','tw_app_redirect_url'));

        //Social Login on/off
        foreach(['facebook_login','google_login','twitter_login'] as $key){
            $general->$key =$r->has($key);
        }
        $general->save();

        $response['message'] ='Social Updated Are Successfully Done!';

    }

    
    if($r->ajax()){
      return response()->json($response);
    }

    if($response['message']){
      Session()->flash($response['success']?'success':'error',$response['message']);
    }
    return redirect()->route('admin.setting',$redirectType);

  }

  // Setting Function End

}
