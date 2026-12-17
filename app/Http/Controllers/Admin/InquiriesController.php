<?php

namespace App\Http\Controllers\Admin;

use Auth;
use App\Models\Post;
use App\Models\Inquiry;
use App\Support\CustomFields;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// Website form submissions (contact, booking, quote ...). Types/statuses: config/fields.php 'inquiry'.
class InquiriesController extends Controller
{
    protected function statuses(){
      return config('fields.inquiry.statuses', []);
    }

    // action = a status key (mark as) or "delete"
    protected function bulkAction(Request $r){
      if(!$r->checkid){
        return $this->ajaxOrRedirect($r,false,'Please Select Minimum One Item',redirect()->back());
      }
      $r->validate([
        'checkid' => 'array',
        'checkid.*' => 'integer',
        'action' => 'required|in:delete,'.implode(',',array_keys($this->statuses())),
      ]);

      $query =Inquiry::whereIn('id',$r->checkid);
      if($r->action=='delete'){
        $query->delete();
      }else{
        $query->update(['status'=>$r->action,'editedby_id'=>Auth::id(),'updated_at'=>now()]);
      }

      return $this->ajaxOrRedirect($r,true,'Action Successfully Completed!',redirect()->back());
    }

    public function inquiries(Request $r){

      if($r->action){
        return $this->bulkAction($r);
      }

      $inquiries =Inquiry::latest()
      ->when($r->search, function($q) use($r){
        $q->where(function($qq) use($r){
          $qq->where('name','LIKE','%'.$r->search.'%')
          ->orWhere('email','LIKE','%'.$r->search.'%')
          ->orWhere('mobile','LIKE','%'.$r->search.'%')
          ->orWhere('subject','LIKE','%'.$r->search.'%')
          ->orWhere('message','LIKE','%'.$r->search.'%');
        });
      })
      ->when(array_key_exists((string)$r->status,$this->statuses()), fn($q) => $q->where('status',$r->status))
      ->when($r->filled('type') && array_key_exists((int)$r->type,CustomFields::inquiryTypes()), fn($q) => $q->where('type',(int)$r->type))
      ->when($r->src_id, fn($q) => $q->where('src_id',(int)$r->src_id))
      ->with('post:id,name,slug,type')
      ->paginate(25)->withQueryString();

      // status counts follow the type/post filter
      $counts =Inquiry::query()
      ->when($r->filled('type'), fn($q) => $q->where('type',(int)$r->type))
      ->when($r->src_id, fn($q) => $q->where('src_id',(int)$r->src_id))
      ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c','status');

      $types =CustomFields::inquiryTypes();
      $statuses =$this->statuses();
      $forPost =$r->src_id ? Post::select(['id','name'])->find($r->src_id) : null;

      return view(adminTheme().'inquiries.inquiriesAll',compact('inquiries','counts','types','statuses','forPost'));
    }

    public function inquiriesAction(Request $r,$action,$id){

      $inquiry =Inquiry::find($id);
      if(!$inquiry){
        return $this->ajaxOrRedirect($r,false,'This Inquiry Are Not Found',redirect()->route('admin.inquiries'));
      }

      if($action=='update' && $r->isMethod('post')){
        $r->validate([
          'status' => 'required|in:'.implode(',',array_keys($this->statuses())),
          'note' => 'nullable|string|max:5000',
        ]);
        $inquiry->status =$r->status;
        $inquiry->note =$r->note;
        $inquiry->editedby_id =Auth::id();
        $inquiry->save();
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Updated',redirect()->back());
      }

      if($action=='delete'){
        $inquiry->delete();
        return $this->ajaxOrRedirect($r,true,'Your Are Successfully Deleted!',redirect()->route('admin.inquiries'));
      }

      if($action=='view'){
        if(!$inquiry->read_at){
          $inquiry->read_at =now();
          $inquiry->save();
        }
        $inquiry->load(['post:id,name,slug,type','user:id,name,email','editedBy:id,name']);
        $statuses =$this->statuses();
        return view(adminTheme().'inquiries.inquiryView',compact('inquiry','statuses'));
      }

      return redirect()->route('admin.inquiries');
    }
}
