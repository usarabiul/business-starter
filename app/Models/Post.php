<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    //Models Information Data
    /********
     * 
     * type ==0 : Page
     * type ==1 : Post
     * type >=10 : package content types (packages/<name>/package.php)
     * 
     * ------------------------
     *  Status==temp, active, inactive
     * ------------------------
     * 
     * Column:
     * 
     * id            =bigint(20):None,
     * name          =varchar(200):null,
     * slug          =varchar(250):null,
     * short_description =text:null,
     * description   =longText:null,
     * view          =bigint(20):0
     * type          =int(1):0
     * seo_title     =varchar(191):null
     * seo_desc      =text:null
     * seo_keyword   =text:null
     * search_key    =text:null
     * status        =varchar(10):null
     * featured       =tinyInt(1):null
     * addedby_id    =bigint(20):null
     * editedby_id   =bigint(20)::null
     * created_at    =timestamp:null
     * updated_at    =timestamp:null
     * 
     * 
     * 
     ****/


    //Image and Banner Functions Start
    /********
     * 
     * *********/

     public function imageFile(){
    	return $this->hasOne(Media::class,'src_id')->where('src_type',1)->where('use_Of_file',1);
    }

    public function image(){
        if($this->imageFile){
            return $this->imageFile->file_url;
        }else{
            return 'medies/noimage.jpg';
        }
    }

    public function bannerFile(){
        return $this->hasOne(Media::class,'src_id')->where('src_type',1)->where('use_Of_file',2);
    }

    public function banner(){
        if($this->bannerFile){
            return $this->bannerFile->file_url;
        }else{
            return 'medies/no-banner.png';
        }
    }

    public function galleryFiles(){
        return $this->hasMany(Media::class,'src_id')->where('src_type',1)->where('use_Of_file',3);
    }

    //Image and Banner Functions End


    //Post Category tag, comments Functions 
    public function postCtgs(){
        return $this->hasMany(PostAttribute::class,'src_id')->where('type',1)->orderBy('drag','asc');
    }

    public function postTags(){
        return $this->hasMany(PostAttribute::class,'src_id')->where('type',2)->orderBy('drag','asc');
    }

    public function postComments(){
        return $this->hasMany(Review::class,'src_id')->where('type',1);
    }

    // custom field values (config/fields.php): post_extras type 2, name=key, description=value
    public function metas(){
        return $this->hasMany(PostExtra::class,'src_id')->where('type',2);
    }

    // $service->meta('price')
    public function meta($key,$default=null){
        $row =$this->metas->firstWhere('name',$key);
        return $row && $row->description!==null && $row->description!=='' ? $row->description : $default;
    }

    public function inquiries(){
        return $this->hasMany(Inquiry::class,'src_id');
    }

    protected static function booted(){
        // custom field values go with the post (bulk + single delete)
        static::deleted(function($post){
            PostExtra::where('type',2)->where('src_id',$post->id)->delete();
        });
    }

    public function postCategories(){
        return $this->belongsToMany(Attribute::class, PostAttribute::class,'src_id','reff_id')->wherePivot('type',1)->orderBy('drag', 'asc');
    }
    
     public function Tags(){
        return $this->belongsToMany(Attribute::class, PostAttribute::class,'src_id','reff_id')->wherePivot('type',2)->orderBy('drag', 'asc');
    }

    public function ctgPosts(){
        return $this->hasMany(PostAttribute::class,'src_id')->where('type',1);
    }

    public function tagPosts(){
        return $this->hasMany(PostAttribute::class,'src_id')->where('type',2);
    }

    public function relatedPosts(){
        return Post::whereHas('ctgPosts',function($q){
                    $q->whereIn('reff_id',$this->ctgPosts->pluck('reff_id'));
                })
                ->whereNot('id',$this->id)
                ->where('status','active')
                ->whereDate('created_at','<=',date('Y-m-d'));
 
    }

    //Post Category tag, comments Functions End


    // Package terms (destinations, departments ...): post_attributes type 3
    public function termLinks(){
        return $this->hasMany(PostAttribute::class,'src_id')->where('type',3)->orderBy('drag','asc');
    }

    public function terms(){
        return $this->belongsToMany(Attribute::class, PostAttribute::class,'src_id','reff_id')->wherePivot('type',3)->orderBy('drag','asc');
    }

    // terms of one term type (attributes.type)
    public function termsOf($termType){
        return $this->terms->where('type',$termType)->values();
    }

    // frontend link of package content (type slug from package.php), blog post or page
    public function link(){
        if($this->type==0) return $this->template=='Front Page' ? route('index') : route('pageView',$this->slug ?: 'no-slug');
        if($this->type==1) return route('blogView',$this->slug ?: 'no-slug');
        $type =\App\Support\Package::type($this->type);
        return $type && $type['slug'] ? route('content.'.$type['key'].'.view',$this->slug ?: 'no-slug') : '#';
    }


    
    public function user(){
    	return $this->belongsTo(User::class,'addedby_id');
    }


}
