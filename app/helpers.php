<?php

use App\Support\Settings;
use App\Models\Media;
use App\Models\Country;
use App\Models\Post;
use App\Models\PostExtra;
use App\Models\Attribute;
use Carbon\Carbon;


// site settings (generals: key = value), loaded once per request
function general(){
  return Settings::instance();
}

function websiteTitle($title=null){
  
  $hasTitle =$title?' - ':'';
  $text =general()->title;
  $text1=general()->subtitle;
  $text2=$text&&$text1?' - ':'';
  return $title.$hasTitle.$text.$text2.$text1;
}

function isMobileDevice() {
  return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo 
|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i" 
, $_SERVER["HTTP_USER_AGENT"] ?? ""); 
}

function adminTheme(){
  $theme=general()->adminTheme.'.';
  if(isMobileDevice()){
    $theme=general()->adminTheme.'.';
  }
  return $theme;
}

// Frontend views of the active theme package: view(welcomeTheme().'index') => packages/<name>/views/index.blade.php
function welcomeTheme(){
  return 'theme::';
}

// public/themes/<name> (package assets, copied on install)
function assetLink(){
  return 'themes/'.general()->theme;
}

// theme can override auth pages: packages/<name>/views/auth/login.blade.php
function authView($name){
  return view()->exists('theme::auth.'.$name) ? 'theme::auth.'.$name : 'auth.'.$name;
}

// layout of auth/error pages: theme layout, or the plain one when no theme
function frontLayout(){
  return \App\Support\Package::active() ? 'theme::layouts.app' : 'layouts.blank';
}

function assetLinkAdmin(){
  return general()->adminTheme;
}

function geoData($type=null,$parent=null,$id=null){

  $data =Country::orderBy('name')->select(['id','type','parent_id','name']);
  if($type){
    $data =$data->where('type',$type);
  }

  if($parent){
    $data =$data->where('parent_id',$parent);
  }

  if($id){
    $data =$data->find($id);
  }else{
    $data =$data->get();
  }
  
  return $data;
}

function bn2enNumber ($number){
  $search_array= array("১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯", "০");
  $replace_array= array("1", "2", "3", "4", "5", "6", "7", "8", "9", "0");
  $en_number = str_replace($search_array, $replace_array, $number);

  return $en_number;
}

function en2bnNumber ($number){
  $search_array= array("1", "2", "3", "4", "5", "6", "7", "8", "9", "0");
  $replace_array= array("১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯", "০");
  $en_number = str_replace($search_array, $replace_array, $number);

  return $en_number;
}

function en2bnMonth($month){
  $search_array= array("January", "February", "March", "April", "May", "June", "July", "August", "September", "October","November","December","Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct","Nov","Dec","01", "02", "03", "04", "05", "06", "07", "08", "09", "10","11","12");
  $replace_array= array("জানুয়ারী", "ফেব্রুয়ারী", "মার্চ", "এপ্রিল", "মে", "জুন", "জুলাই", "আগষ্ট", "সেপ্টেম্বর", "অক্টোবর","নভেম্বর","ডিসেম্বর","জানুয়ারী", "ফেব্রুয়ারী", "মার্চ", "এপ্রিল", "মে", "জুন", "জুলাই", "আগষ্ট", "সেপ্টেম্বর", "অক্টোবর","নভেম্বর","ডিসেম্বর","জানুয়ারী", "ফেব্রুয়ারী", "মার্চ", "এপ্রিল", "মে", "জুন", "জুলাই", "আগষ্ট", "সেপ্টেম্বর", "অক্টোবর","নভেম্বর","ডিসেম্বর");
  $en_number = str_replace($search_array, $replace_array, $month);
  return $en_number;
}

function priceFormat($amount=0)
{
  $formatAmount ='';

  $formatAmount = number_format($amount,0);

  return $formatAmount;

}


function priceFullFormat($amount=0)
{
  $formatAmount ='';

  $amountFormet = number_format($amount,0);
  
  $formatAmount = general()->currency.' '.$amountFormet;
 
  return $formatAmount;

}

//Mail send by General -> Mail Setting. Mail status off = no mail.
function sendMail($toEmail,$toName,$subject,$datas,$template,$attachments=null){

  $general =general();

  if(!$general->mail_status || !$toEmail){
    return false;
  }

  //Driver from Mail Setting. log = no real mail, write in laravel.log (testing)
  if(in_array($general->mail_driver,['sendmail','log'])){
    $mailer =$general->mail_driver;
  }else{
    $mailer ='general_smtp';
  }

  if($mailer=='general_smtp'){
    config(['mail.mailers.general_smtp' => [
      'transport' => 'smtp',
      'scheme' => in_array(strtolower((string)$general->mail_encryption),['ssl','smtps']) || $general->mail_port==465 ? 'smtps' : 'smtp',
      'host' => $general->mail_host,
      'port' => $general->mail_port,
      'username' => $general->mail_username,
      'password' => $general->mail_password,
      'timeout' => 20,
    ]]);
  }

  try {
    Mail::mailer($mailer)->send($template,compact('datas'), function ($message) use ($general,$toEmail,$toName,$subject,$attachments) {
        $message->from($general->mail_from_address, $general->mail_from_name);
        $message->to($toEmail,$toName);
        //To bb mail 
        //$message->cc($ccRecipients);
        //To Replay diffrent mail 
        //$message->replyTo('replyto@example.com', 'Reply To Name');
        
        $message->subject($subject);
        
        if($attachments){
            // Attachments
            foreach ($attachments as $attachment) {
                $message->attach($attachment['path'], [
                    'as' => $attachment['name'],
                    'mime' => $attachment['mime'],
                ]);
            }
        }
        
    });
      return true;
  } catch (\Throwable $ex) {
      Log::error('Mail send fail: '.$ex->getMessage());
      return false;
  }

}

//SMS send by General -> SMS Setting. SMS status off = no SMS.
function sendSms($to,$msg){

  $general =general();

  if(!$general->sms_status || !$to){
    return false;
  }

  //BD number 01XXXXXXXXX => 8801XXXXXXXXX
  $to =preg_replace('/\D/','',$to);
  if(strlen($to)==11 && str_starts_with($to,'01')){
    $to ='88'.$to;
  }

  $params =[
    'username' => $general->sms_username,
    'password' => $general->sms_password,
    'number' => $to,
    'message' => $msg,
  ];

  if($general->sms_type=='Non Masking'){
    $url =$general->sms_url_nonmasking;
  }else{
    $url =$general->sms_url_masking;
    $params['senderid'] =$general->sms_senderid;
  }

  if(!$url){
    return false;
  }

  try {
    return Http::timeout(20)->get($url,$params)->successful();
  } catch (\Throwable $ex) {
    Log::error('SMS send fail: '.$ex->getMessage());
    return false;
  }

}

function slider($location=null){
  return Attribute::latest()->where('type',1)->where('status','active')->where('location',$location)->first();
}

function menu($location=null){
  return Attribute::latest()->where('type',8)->where('status','active')->where('location',$location)->first();
}

function page($id=null){
  return Post::where('type',0)->find($id);
}

function pageTemplate($template=null){
  return Post::where('type',0)->where('template',$template)->first();
}

// Url of an active page found by template (e.g. 'Contact Us'), else by slug, else $fallback. Cached per request.
function pageUrl($template=null,$slug=null,$fallback=null){
  static $cache =[];
  $key =$template.'|'.$slug;
  if(!array_key_exists($key,$cache)){
    $page =null;
    if($template){
      $page =Post::where('type',0)->where('status','active')->where('template',$template)->first(['slug','template']);
    }
    if(!$page && $slug){
      $page =Post::where('type',0)->where('status','active')->where('slug',$slug)->first(['slug','template']);
    }
    $cache[$key] =$page ? ($page->template=='Front Page' ? route('index') : route('pageView',$page->slug)) : null;
  }
  return $cache[$key] ?: $fallback;
}

function uploadFile($file,$src,$srcType,$fileUse,$author=null,$fileStatus=true){


  if($fileStatus){
      $media = Media::where('src_type',$srcType)->where('use_Of_file',$fileUse)->where('src_id',$src)->first();
  }else{
      $media = null;
  }

  if(!$media){
    $media =new Media();
    }else{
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
    }
    
    $name = basename($file->getClientOriginalName(), '.'.$file->getClientOriginalExtension());
    $fullname = basename($file->getClientOriginalName());
    $ext =strtolower($file->getClientOriginalExtension());
    $size =$file->getSize();
    $mimeType = $file->getMimeType();

    $year =carbon::now()->format('Y');
    $month =carbon::now()->format('M');
    $folder = $month.'_'.$year;

    $img =time().'.'.uniqid().'.'.$file->getClientOriginalExtension();
    $path ="medies/".$folder;
    $fullpath ="medies/".$folder.'/'.$img;
    $media->src_type=$srcType;
    $media->use_Of_file=$fileUse;
    $media->src_id=$src;
    $media->file_name=Str::limit($fullname,250);
    $media->alt_text=Str::limit($name,250);
    $media->file_rename=Str::limit($img,100);
    $media->file_size=$size;
    $media->mine_type=$mimeType;
    if($ext=='png' || $ext=='jpeg' || $ext=='svg' || $ext=='gif' || $ext=='jpg' || $ext=='webp'){
      $media->file_type=1;
      }elseif($ext=='pdf'){
      $media->file_type=2;
      }elseif($ext=='docx'){
      $media->file_type=3;
      }elseif($ext=='zip' || $ext=='rar'){
      $media->file_type=4;
      }elseif($ext=='mp4' || $ext=='webm' || $ext=='mov' || $ext=='wmv'){
      $media->file_type=5;
      }elseif($ext=='mp3'){
      $media->file_type=6;
    }
    $file->move(public_path($path), $img);
    $media->file_url =$fullpath;
    $media->file_path =$path;
    $media->addedby_id=$author;
    $media->save();

    return $media;

}
// Active content of a theme package type (key from package.php 'types'), with what cards need.
// e.g. contentQuery('tours')->where('featured',true)->limit(6)->get()
function contentQuery($key){
  $type =\App\Support\Package::typeByKey($key);
  return Post::where('type',$type['id'] ?? -1)->where('status','active')
    ->whereDate('created_at','<=',now())
    ->with(['imageFile','metas','terms']);
}

// Active items of a theme package term (key from package.php 'terms') with active content count
function termList($key,$limit=null){
  $term =\App\Support\Package::termByKey($key);
  return Attribute::where('type',$term['id'] ?? -1)->where('status','active')->whereNull('parent_id')
    ->with('imageFile')
    ->withCount(['termPosts as items_count' => fn($q) => $q->whereHas('post', fn($p) => $p->where('status','active'))])
    ->orderByDesc('featured')->orderBy('name')
    ->when($limit, fn($q) => $q->limit($limit))
    ->get();
}

// theme view if the package has it, else the shared one: themeView('user.dashboard') => theme::user.dashboard or frontend.user.dashboard
function themeView($name){
  return view()->exists('theme::'.$name) ? 'theme::'.$name : 'frontend.'.$name;
}
