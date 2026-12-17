<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    use HasFactory;
    //Models Information Data
    /********
     * type ==0 : Category
     * type ==1 : Slider
     * type ==2 : Brand
     * type ==3 : Client
     * type ==4 : Galleries
     * type ==5 : Portfolio
     * type ==6 : Blog Category
     * type ==7 : Blog Tags
     * type ==8 : Menus
     * 
     * ------------------------
     *  Status==temp, active, inactive
     * ------------------------
     * 
     * Column:
     * id            =bigint(20):None, 
     * name          =varchar(191):null,
     * slug          =varchar(255):null,
     * parent_id     =bigint(20):null
     * category_id   =bigint(20):null
     * src_id        =bigint(20):null
     * short_description = text():null
     * description   =text():null
     * view          =bigint(20):0
     * menu_type     =tinyint(1):null 0=Custom Link, 1=Pages, 2=Post Categories, 3=Service Categories;
     * location      =varchar(200):null
     * target        =tinyint(1):0
     * icon          =varchar(200):null
     * seo_title     =varchar(200):null
     * seo_description  =text:null
     * seo_keyword   =text:null
     * data_counts   =longtext:null json format For Reports Count
     * type          =int(1):0 0=Category, 1=Slider, 2=Brand, 3=Client, 4=Galleries, 5=Portfolio, 6=Blog Category, 7=Blog Tags 8=Menus
     * status        =varchar(10):temp temp, active, inactive
     * featured      =tinyint(1):0
     * addedby_id    =bigint(20):null
     * editedby_id   =bigint(20)::null
     * created_at    =timestamp:null
     * updated_at    =timestamp:null
     * 
     * 
     * *********/


    //Image and Banner Functions Start
    /********
     * 
     * *********/
    public function imageFile(){
        return $this->hasOne(Media::class,'src_id')->where('src_type',3)->where('use_Of_file',1);
    }

    public function image(){
        if($this->imageFile){
            return $this->imageFile->file_url;
        }else{
            return 'medies/noimage.jpg';
        }
    }

    public function bannerFile(){
        return $this->hasOne(Media::class,'src_id')->where('src_type',3)->where('use_Of_file',2);
    }

    public function banner(){
        if($this->bannerFile){
            return $this->bannerFile->file_url;
        }else{
            return 'medies/no-banner.png';
        }
    }
    

    public function galleryImages(){
        return $this->hasMany(Media::class,'src_id')->where('src_type',3)->where('use_Of_file',3)->orderBy('drag','asc');
    }

    //Image and Banner Functions End


    public function subCtgs(){
        return $this->hasMany(Attribute::class,'parent_id')->where('status','<>','temp');
    }

    public function parent(){
        return $this->belongsTo(Attribute::class,'parent_id')->where('status','<>','temp');
    }

    public function subAttributes(){
        return $this->hasMany(Attribute::class,'parent_id')->where('status','<>','temp');
    }
    
    public function posts(){
        return $this->belongsToMany(Post::class,PostAttribute::class,'reff_id','src_id');
    }

    public function activePosts(){
        return Post::whereHas('ctgPosts',function($q){
            $q->where('reff_id',$this->id);
          })
          ->where(function($qq){
            $qq->where('status','active');
          })
          ->whereDate('created_at','<=',date('Y-m-d'));
 
    }

    public function ctgPosts(){
        return $this->hasMany(PostAttribute::class,'reff_id')->where('type',1);
    }

    // package content linked to this term (post_attributes type 3)
    public function termPosts(){
        return $this->hasMany(PostAttribute::class,'reff_id')->where('type',3);
    }

    // frontend link of a package term (slug from package.php)
    public function link(){
        $term =\App\Support\Package::term($this->type);
        return $term && $term['slug'] ? route('term.'.$term['key'],$this->slug ?: 'no-slug') : '#';
    }

    public function tagPosts(){
        return $this->hasMany(PostAttribute::class,'reff_id')->where('type',2);
    }

    //Slider Functions Start
    
    public function subSliders(){
        return $this->hasMany(Attribute::class,'parent_id')->where('status','active')->orderBy('view','asc');
    }

    public function sliderItems(){
        return $this->hasMany(Attribute::class,'parent_id')->orderBy('view','asc');
    }

    //Slider Functions End
    

    //Menu Functions Start
    /********
     * Note: menu_type ==1 : Custom Link
     *       menu_type ==2 : blog Category
     *       menu_type ==3 : Service Category
     * 
     * *********/

    public function pageLink(){
       return $this->belongsTo(Post::class,'src_id')->where('type',0)->where('status','<>','temp');
    }

    public function blogCtgLink(){
       return $this->belongsTo(Attribute::class,'src_id')->where('type',6)->where('status','<>','temp');
    }

    // menu_type 3: term of the theme package
    public function termLink(){
       return $this->belongsTo(Attribute::class,'src_id')->where('status','<>','temp');
    }
    

    
    public function subMenus(){
        return $this->hasMany(Attribute::class,'parent_id')->where('status','<>','temp')->orderBy('view','asc');
    }
    
    public function MenuItems(){
        return $this->hasMany(Attribute::class,'category_id')->where('status','<>','temp')->orderBy('view','asc');
    }

    //Menu Slug
    public function menuLink(){

        if($this->menu_type==1){
            if($this->pageLink){
                if($this->pageLink->template=='Front Page'){
                    return route("index");
                }else{
                    return route('pageView',$this->pageLink->slug);
                }
            }

        }elseif($this->menu_type==2){
            if($this->blogCtgLink){
                return route('blogCategory',$this->blogCtgLink->slug);
            }
        }elseif($this->menu_type==3){
            return $this->termLink ? $this->termLink->link() : '#';
        }else{
            return $this->slug ? (preg_match('~^(https?:|mailto:|tel:|#)~',$this->slug) ? $this->slug : url($this->slug)) : '#';
        }

    }

    //Menu Name
    public function menuName(){

        if($this->menu_type==1){
            if($this->pageLink){
                return $this->pageLink->name;
            }

        }elseif($this->menu_type==2){
            if($this->blogCtgLink){
                return $this->blogCtgLink->name;
            }
        }elseif($this->menu_type==3){
            return $this->termLink?->name;
        }else{
            return $this->name;
        }
        
    }

    //Menu Name
    public function menuSlug(){

        if($this->menu_type==1){
            if($this->pageLink){
                if($this->pageLink->template=='Front Page'){
                    return "";
                }else{
                    return $this->pageLink->slug;
                }
                
            }

        }elseif($this->menu_type==2){
            if($this->blogCtgLink){
                return $this->blogCtgLink->slug;
            }
        }else{
            return $this->slug;
        }

    }
    
    //********************************
    //Menu Functions End
    
    public function user(){
        return $this->belongsTo(User::class,'addedby_id');
    }
}
