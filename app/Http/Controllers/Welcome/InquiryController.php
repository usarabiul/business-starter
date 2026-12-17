<?php

namespace App\Http\Controllers\Welcome;

use Auth;
use App\Models\Post;
use App\Models\Inquiry;
use App\Support\CustomFields;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// Every website form (contact, booking, quote ...) => inquiries table + mail to admin.
// Form types and their extra fields: config/fields.php 'inquiry'.
class InquiryController extends Controller
{
    public function store(Request $r){

      $types =CustomFields::inquiryTypes();
      $type =(int)$r->input('type',0);
      if(!isset($types[$type])) $type =0;

      // honeypot: bots fill the hidden "website" field => pretend success, save nothing
      if($r->filled('website')){
        return $this->done($r);
      }

      $fields =CustomFields::forInquiry($type);

      $r->validate([
        'name' => 'required|string|max:200',
        'email' => 'nullable|required_without:mobile|email|max:200',
        'mobile' => ['nullable','required_without:email','max:30','regex:/^[0-9+\-\s()]{6,30}$/'],
        'subject' => 'nullable|string|max:250',
        'message' => (!empty($types[$type]['message_required']) ? 'required' : 'nullable').'|string|max:5000',
        'src_id' => 'nullable|integer',
      ] + CustomFields::rules($fields,'fields'), [
        'email.required_without' => 'Please give your email or mobile number.',
        'mobile.required_without' => 'Please give your mobile number or email.',
        'mobile.regex' => 'Please enter a valid mobile number.',
      ], CustomFields::attributes($fields,'fields'));

      $post =$r->src_id ? Post::where('status','active')->find($r->src_id) : null;

      $inquiry =new Inquiry();
      $inquiry->type =$type;
      $inquiry->src_id =$post?->id;
      $inquiry->name =$r->name;
      $inquiry->email =$r->email;
      $inquiry->mobile =$r->mobile;
      $inquiry->subject =$r->subject ?: ($post ? $post->name : null);
      $inquiry->message =$r->message;
      $data =array_filter(CustomFields::clean($fields,$r->input('fields')), fn($v) => $v!==null);
      $inquiry->data =$data ?: null;
      $inquiry->status ='new';
      $inquiry->page_url =mb_substr((string)url()->previous(),0,500);
      $inquiry->ip =$r->ip();
      $inquiry->user_id =Auth::id();
      $inquiry->save();

      $this->sendMails($inquiry);

      return $this->done($r);
    }

    protected function done(Request $r){
      $message ='Thank you! Your request has been sent. We will contact you soon.';
      if($r->ajax() || $r->expectsJson()){
        return response()->json(['success'=>true,'message'=>$message]);
      }
      session()->flash('success',$message);
      return back();
    }

    // mail failure never breaks the form: the inquiry is already saved
    protected function sendMails(Inquiry $inquiry){
      $general =general();
      if(!$general->mail_status) return;

      if(config('fields.inquiry.notify_admin')){
        $toEmail =$general->email ?: $general->mail_from_address;
        $subject ='New '.$inquiry->typeName().' - '.($inquiry->subject ?: $inquiry->name).' | '.$general->title;
        sendMail($toEmail,$general->mail_from_name,$subject,['inquiry'=>$inquiry,'forAdmin'=>true],'mails.InquiryMail');
      }

      if(config('fields.inquiry.auto_reply') && $inquiry->email){
        $subject ='We received your request | '.$general->title;
        sendMail($inquiry->email,$inquiry->name,$subject,['inquiry'=>$inquiry,'forAdmin'=>false],'mails.InquiryMail');
      }
    }
}
