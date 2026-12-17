<?php

namespace App\Http\Controllers\Welcome;


use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Imagick\Driver;
use Auth;
use DB;
use Hash;
use Pdf;
use Str;
use Artisan;
use Session;
use Mail;
use Carbon\Carbon;
use App\Models\Country;
use App\Models\Post;
use App\Models\Media;
use App\Models\PostExtra;
use App\Models\User;
use App\Models\Attribute;
use App\Models\Review;
use App\Models\Subscriber;
use App\Mail\TestMail;
use App\Support\Package;
use App\Support\CustomFields;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cookie;


class WelcomeController extends Controller implements HasMiddleware
{
    // no theme package => no frontend, everything goes to /login (admin panel only)
    public static function middleware(): array
    {
        return [new Middleware(function($request, $next){
            if(!Package::active()){
                return redirect()->route('login');
            }
            return $next($request);
        }, except: ['imageView','imageView2','geo_filter','language','siteMapXml'])];
    }


	public function geo_filter($id){

      $datas=Country::where('parent_id',$id)->get();

      $geoData =View('geofilter',compact('datas'))->render();

       return Response()->json([
              'success' => true,
              'geoData' => $geoData,
            ]);
    }

    public function imageView(Request $r){
        if($r->imageUrl && is_numeric($r->weight) && is_numeric($r->height)){
          $image = Image::make($r->imageUrl)->fit($r->weight,$r->height)->response();
        }else{
          $image = Image::make('public/medies/noimage.jpg')->fit(200,200)->response();
        }
        return $image;
    }

    public function imageView2(Request $r,$template=null,$image=null){
        $weight=null;
        $height=null;

        if(is_numeric($r->w)){
          $weight=$r->w;
        }
        if(is_numeric($r->h)){
          $height=$r->h;
        }

        $filePath='public/medies/noimage.jpg';

        if($image){
            $file =Media::where('file_rename',$image)->select(['file_url'])->first();
            if($file){
                $filePath = $file->file_url;
            }
        }

        $mImage =Image::make($filePath);
        if($weight && $height){
            $mImage=$mImage->fit($weight,$height);
        }
        $mImage=$mImage->response();

        return $mImage;
    }
    public function siteMapXml(Request $r){

      // type 0=page, 1=blog post, package content types with a frontend slug ("featured" needed for priority)
      $pages = Post::latest()->where('type',0)->where('status','active')->select(['slug','updated_at','status','featured'])->limit(200)->get();
      $posts = Post::latest()->where('type',1)->where('status','active')->select(['slug','updated_at','status','featured'])->limit(500)->get();
      $typeIds = collect(\App\Support\Package::types())->filter(fn($t) => $t['slug'])->keys()->all();
      $products = Post::latest()->whereIn('type',$typeIds ?: [-1])->where('status','active')->select(['type','slug','updated_at','status','featured'])->limit(500)->get();

      return response()->view('siteMap',compact('pages','posts','products'))->header('Content-Type', 'text/xml');
    }
    public function language($lang=null){
      if($lang){
          Session::put('lang',$lang);
      }else{
          Session::put('lang','en');
      }
      return redirect()->back();
    }

    // Active blog posts with what cards need
    protected function blogPosts(){
      return Post::where('type',1)->where('status','active')
        ->whereDate('created_at','<=',Carbon::now())
        ->with(['imageFile','user:id,name','postCategories']);
    }

    // unique views (blog + content): once per browser, post ids kept in the "viewed_posts" cookie (1 year, last 300 ids).
    // bots that name themselves (search engines, link previews, scripts) are skipped. counted without touching updated_at
    protected function countView(Post $post){
      $agent =(string)request()->userAgent();
      if($agent==='' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|lighthouse|headless|curl|wget|python|scrapy|httpclient|okhttp|go-http|java\//i',$agent)){
        return;
      }
      $viewed =array_filter(explode(',',(string)request()->cookie('viewed_posts')));
      if(in_array((string)$post->id,$viewed,true)){
        return;
      }
      DB::table('posts')->where('id',$post->id)->increment('view');
      $viewed[] =$post->id;
      Cookie::queue('viewed_posts',implode(',',array_slice($viewed,-300)),60*24*365);
    }

    // Home: theme view gets its own data with helpers (contentQuery(), termList() ...)
    public function index(Request $r){
      $latestPosts =$this->blogPosts()->latest()->limit(6)->get();
    	return view(welcomeTheme().'index',compact('latestPosts'));
    }

    /*
    | Package content list with filters (any content type of package.php that has a 'slug'):
    |   ?search=  ?<term slug>=<term item slug> (e.g. ?destination=coxs-bazar)  ?f[field]=value (exact)
    |   ?min_<field>= ?max_<field>= (number fields)  ?sort=latest|popular|<field>_low|<field>_high|date
    */
    protected function contentListing(Request $r,array $type,$term=null){
      $query =contentQuery($type['key']);

      if($term){
        $query->whereHas('termLinks', fn($q) => $q->whereIn('reff_id',$term->subCtgs->pluck('id')->push($term->id)));
      }
      foreach($type['terms'] as $termId){
        $t =Package::term($termId);
        if($t && $t['slug'] && $r->filled($t['slug']) && is_string($r->input($t['slug']))){
          $query->whereHas('terms', fn($q) => $q->where('attributes.type',$termId)->where('attributes.slug',$r->input($t['slug'])));
        }
      }

      if($r->filled('search') && is_string($r->search)){
        $search =mb_substr($r->search,0,100);
        $query->where(fn($q) => $q->where('name','LIKE','%'.$search.'%')->orWhere('short_description','LIKE','%'.$search.'%'));
      }

      $fields =CustomFields::forPost($type['id']);
      $metaSql =fn($key,$cast=false) => "(select ".($cast?"CAST(description AS DECIMAL(14,2))":"description")." from post_extras where post_extras.src_id=posts.id and post_extras.type=2 and post_extras.name='".$key."' limit 1)";
      foreach($fields as $key=>$f){
        $v =$r->input('f.'.$key);
        if(is_scalar($v) && $v!==''){
          $query->whereRaw($metaSql($key).' = ?',[(string)$v]);
        }
        if($f['type']=='number'){
          if(is_numeric($r->input('min_'.$key))) $query->whereRaw($metaSql($key,true).' >= ?',[$r->input('min_'.$key)]);
          if(is_numeric($r->input('max_'.$key))) $query->whereRaw($metaSql($key,true).' <= ?',[$r->input('max_'.$key)]);
        }
      }

      $sort =(string)$r->sort;
      if(preg_match('/^([a-z0-9_]+)_(low|high)$/',$sort,$m) && isset($fields[$m[1]])){
        $cast =$fields[$m[1]]['type']=='number';
        $query->orderByRaw($metaSql($m[1],$cast).' is null')->orderByRaw($metaSql($m[1],$cast).' '.($m[2]=='low'?'asc':'desc'));
      }elseif($sort=='popular'){
        $query->orderByDesc('view');
      }elseif($sort=='name'){
        $query->orderBy('name');
      }elseif(!empty($type['order_by'])){
        // package.php 'order_by' => ['event_date','asc'] (meta field)
        [$field,$dir] =$type['order_by'];
        $query->orderByRaw($metaSql($field).' is null')->orderByRaw($metaSql($field).' '.($dir=='asc'?'asc':'desc'));
      }else{
        $query->orderByDesc('featured')->latest();
      }

      return $query->paginate($type['per_page'])->withQueryString();
    }

    // typeId / termId come from the route defaults (App\Support\Package::routes)
    public function contentList(Request $r){
      $type =Package::type($r->route('typeId'));
      $items =$this->contentListing($r,$type);
      $term =null;
      return view(welcomeTheme().$type['key'].'.index',compact('type','items','term'));
    }

    public function contentView(Request $r){
      $type =Package::type($r->route('typeId'));
      $item =contentQuery($type['key'])->where('slug',$r->route('slug'))->first();
      if(!$item){
        return abort('404');
      }
      $this->countView($item);
      $item->load('galleryFiles','bannerFile');

      $termIds =$item->termLinks()->pluck('reff_id');
      $related =contentQuery($type['key'])->where('id','<>',$item->id)
        ->when($termIds->count(), fn($q) => $q->whereHas('termLinks', fn($t) => $t->whereIn('reff_id',$termIds)))
        ->orderByDesc('featured')->latest()->limit(3)->get();

      return view(welcomeTheme().$type['key'].'.show',compact('type','item','related'));
    }

    // term page (destination, department ...): theme view "<term key>" or the list view of its first content type
    public function termView(Request $r){
      $termId =(int)$r->route('termId');
      $termConfig =Package::term($termId);
      $term =Attribute::where('type',$termId)->where('status','active')->where('slug',$r->route('slug'))->with(['subCtgs','imageFile','bannerFile'])->first();
      if(!$term){
        return abort('404');
      }
      $type =collect(Package::types())->first(fn($t) => in_array($termId,$t['terms']) && $t['slug']);
      $items =$type ? $this->contentListing($r,$type,$term) : collect();

      $view =view()->exists(welcomeTheme().$termConfig['key']) ? welcomeTheme().$termConfig['key'] : welcomeTheme().$type['key'].'.index';
      return view($view,compact('type','items','term','termConfig'));
    }

    // Blog lists (category, tag, archive, author, search, latest) => theme::blog.index with a heading
    protected function blogList($posts,$heading,$extra=[]){
      return view(welcomeTheme().'blog.index',array_merge(compact('posts','heading'),$extra));
    }

    public function blogCategory($slug){
      $category =Attribute::where('type',6)->where('status','active')->where('slug',$slug)->first();
      if(!$category){
        return abort('404');
      }
      $posts =$this->blogPosts()->whereHas('ctgPosts', fn($q) => $q->where('reff_id',$category->id))->latest()->paginate(12);
      return $this->blogList($posts,$category->name,compact('category'));
    }

    public function blogTag($slug){
      $tag =Attribute::where('type',7)->where('status','active')->where('slug',$slug)->first();
      if(!$tag){
        return abort('404');
      }
      $posts =$this->blogPosts()->whereHas('tagPosts', fn($q) => $q->where('reff_id',$tag->id))->latest()->paginate(12);
      return $this->blogList($posts,'Tag: '.$tag->name,compact('tag'));
    }

    public function blogArchives($slug){
      // $slug is a month like '2025-07'
      try{
        $date =Carbon::createFromFormat('Y-m-d', $slug.'-01')->startOfMonth();
      }catch(\Throwable $e){
        return abort('404');
      }
      $posts =$this->blogPosts()->whereYear('created_at',$date->year)->whereMonth('created_at',$date->month)->latest()->paginate(12);
      return $this->blogList($posts,'Archive: '.$date->format('F Y'),compact('date'));
    }

    public function blogAuthor($id,$slug){
      $author =User::find($id);
      if(!$author){
        return abort('404');
      }
      $posts =$this->blogPosts()->where('addedby_id',$author->id)->latest()->paginate(12);
      return $this->blogList($posts,$author->name,compact('author'));
    }

    protected function showBlogPost(Post $post){
      $this->countView($post);
      $post->load(['imageFile','user:id,name','postCategories','Tags']);
      $relatedPosts =$post->relatedPosts()->with('imageFile')->limit(3)->get();
      $comments =$post->postComments()->whereNull('parent_id')->where('status','active')
        ->with(['replays' => fn($q) => $q->where('status','active')])
        ->latest()->paginate(10);
      return view(welcomeTheme().'blog.show',compact('post','relatedPosts','comments'));
    }

    public function blogView($slug){
      $post =Post::where('type',1)->where('status','active')->where('slug',$slug)->first();
      if(!$post){
        return abort('404');
      }
      return $this->showBlogPost($post);
    }

    public function blogSearch(Request $r){
      $search =mb_substr(trim((string)$r->search),0,100);
      $posts =$this->blogPosts()->when($search!=='', fn($q) => $q->where('name','LIKE','%'.$search.'%'))
        ->latest()->paginate(12)->withQueryString();
      return $this->blogList($posts,'Search: '.$search,compact('search'));
    }

    public function blogComments(Request $r,$slug){
      $post =Post::where('type',1)->where('status','active')->where('slug',$slug)->first();
      if(!$post){
        return abort('404');
      }

      // reviews table: name/email/website varchar(191), description text
      $r->validate([
          'name' => 'required|max:191',
          'email' => 'required|email|max:191',
          'website' => 'nullable|max:191',
          'comment' => 'required|max:5000',
      ]);

      $comment =new Review();
      if(Auth::check()){
        $comment->addedby_id=Auth::id();
      }
      $comment->src_id=$post->id;
      $comment->type=1;
      $comment->name=$r->name;
      $comment->email=$r->email;
      $comment->website=$r->website;
      $comment->description=$r->comment;
      $comment->status='inactive'; // shown after admin approves
      $comment->save();

      Session()->flash('success','Thank you! Your comment will be visible after approval.');

      return back();
    }


    public function pageView(Request $r,$slug){

      $page =Post::whereIn('type',[0,1])->where('status','active')->where('slug',$slug)->first();

      if(!$page){
        return abort('404');
      }

      if($page->type==1){
          return $this->showBlogPost($page);
      }

      if($page->template=='Front Page'){
        return redirect()->route('index');
      }

      if($page->template=='Contact Us'){
        return view(welcomeTheme().'pages.contact',compact('page'));
      }

      if($page->template=='About Us'){
        return view(welcomeTheme().'pages.about',compact('page'));
      }

      if($page->template=='Latest Blog'){
        $posts =$this->blogPosts()->latest()->paginate(12);
        $heading =$page->name;
        return view(welcomeTheme().'blog.index',compact('posts','page','heading'));
      }

      // theme page templates (package.php 'templates' => ['Principal Message' => 'pages.principal'])
      if($page->template && ($view =Package::config('templates.'.$page->template))){
        return view(welcomeTheme().$view,compact('page'));
      }

      return view(welcomeTheme().'pages.page',compact('page'));

    }

    public function contactMail(Request $r){
      // old contact form (phone field) => saved as Contact inquiry (inquiries table) + mail
      $r->merge(['type'=>0,'mobile'=>$r->mobile ?: $r->phone]);
      return app(InquiryController::class)->store($r);
    }

    public function search(Request $r){

      $search =mb_substr(trim((string)$r->search),0,100);
      $results =collect();

      if($search!==''){
        $typeIds =collect(Package::types())->filter(fn($t) => $t['slug'])->keys()->all();
        $results =Post::whereIn('type',array_merge([0,1],$typeIds))->where('status','active')
          ->whereDate('created_at','<=',Carbon::now())
          ->where(fn($q) => $q->where('name','LIKE','%'.$search.'%')->orWhere('short_description','LIKE','%'.$search.'%'))
          ->with('imageFile')
          ->orderByRaw('type > 1 desc')->latest()
          ->paginate(12)->withQueryString();
      }

      return view(welcomeTheme().'search',compact('results','search'));

    }

    // Newsletter (admin: Users Manage > Subscribes List)
    public function subscribe(Request $r){

      $email =trim((string)$r->email);

      if(filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email)<=100){
        $subscriber =Subscriber::where('email',$email)->first();

        if(!$subscriber){
          $subscriber =new Subscriber();
          $subscriber->email=$email;
          $subscriber->user_id=Auth::id();
          $subscriber->status='active';
          $subscriber->save();
          $status=true;
          $message ='Thank you! You are subscribed.';
        }else{
          $status=true;
          $message ='You are already subscribed. Thank you!';
        }

      }else{
        $status=false;
        $message ='Please enter a valid email address.';
      }

      if(request()->ajax()){
        return Response()->json([
                'success' => $status,
                'message' => $message,
              ], $status?200:422);
      }

      Session()->flash($status?'success':'error',$message);
      return redirect()->back();

    }

}
