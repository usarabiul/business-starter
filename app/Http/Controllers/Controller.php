<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    // Ajax request => JSON {success, message, ...extra}, otherwise flash message + redirect
    protected function ajaxOrRedirect(Request $r, $success, $message, $redirect, $extra=[]){
      if($r->ajax()){
        return response()->json(array_merge(['success'=>$success,'message'=>$message],$extra));
      }
      session()->flash($success?'success':'error',$message);
      return $redirect;
    }

    // Custom fields of a post type (config/fields.php 'posts'), inputs named meta[key]
    protected function metaRules($postType){
      return \App\Support\CustomFields::rules(\App\Support\CustomFields::forPost($postType),'meta');
    }

    protected function metaAttributes($postType){
      return \App\Support\CustomFields::attributes(\App\Support\CustomFields::forPost($postType),'meta');
    }

    // save meta[key] values in post_extras (type 2); empty value => row removed
    protected function saveMeta($post, Request $r){
      $fields =\App\Support\CustomFields::forPost($post->type);
      if(!$fields) return;
      $values =\App\Support\CustomFields::clean($fields,$r->input('meta'));

      // file fields: new upload replaces the old file, meta_remove[key] removes it
      foreach($fields as $key => $f){
        if($f['type']!='file') continue;
        $old =$post->meta($key);
        $file =$r->file('meta.'.$key);
        if($file || $r->input('meta_remove.'.$key)){
          if($old && str_starts_with($old,'medies/files/') && is_file(public_path($old))) @unlink(public_path($old));
          $values[$key] =null;
        }
        if($file){
          $name =\Str::slug(pathinfo($file->getClientOriginalName(),PATHINFO_FILENAME)) ?: 'file';
          $name =$name.'-'.time().rand(10,99).'.'.strtolower($file->getClientOriginalExtension());
          $file->move(public_path('medies/files'),$name);
          $values[$key] ='medies/files/'.$name;
        }
      }
      foreach($values as $key => $value){
        $row =\App\Models\PostExtra::where('type',2)->where('src_id',$post->id)->where('name',$key)->first();
        if($value===null){
          if($row) $row->delete();
          continue;
        }
        if(!$row){
          $row =new \App\Models\PostExtra();
          $row->type =2;
          $row->src_id =$post->id;
          $row->name =$key;
          $row->status ='active';
          $row->addedby_id =auth()->id();
        }
        $row->description =$value;
        $row->editedby_id =auth()->id();
        $row->save();
      }
      $post->unsetRelation('metas');
    }

    // Common rules for posts/attributes content (sizes = DB columns: name 200, slug 250, seo_title 100;
    // text columns ~64KB => max 20000 chars, safe for 3-byte Bangla). $extra adds/overrides rules.
    protected function contentRules($extra=[]){
      $image ='nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg,webp,bmp,tiff|max:2048';
      return array_merge([
        'name' => 'required|max:200',
        'slug' => 'nullable|max:250',
        'short_description' => 'nullable|max:20000',
        'description' => 'nullable|max:20000',
        'seo_title' => 'nullable|max:100',
        'seo_description' => 'nullable|max:500',
        'seo_keyword' => 'nullable|max:2000',
        'created_at' => 'nullable|date',
        'image' => $image,
        'banner' => $image,
      ],$extra);
    }

    // Image data for ajax-form.js (preview + delete link)
    // $keys: previewKey => image method name (relation is method.'File'), e.g. ['image'=>'image','banner'=>'banner']
    protected function imageResponse($model, $keys){
      $model =$model->fresh();
      $images =[];
      $deleteUrls =[];
      foreach($keys as $key=>$method){
        $file =$model->{$method.'File'};
        $images[$key] =asset($model->$method());
        $deleteUrls[$key] =$file?route('admin.mediesDelete',$file->id):null;
      }
      return ['images'=>$images,'deleteUrls'=>$deleteUrls];
    }
}
