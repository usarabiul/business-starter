<?php

namespace App\Http\Controllers;

use Auth;
use Hash;
use App\Models\Inquiry;
use App\Support\Package;
use App\Support\CustomFields;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

// User panel (/user/*): logic here, views from the theme package (theme::user.*)
// Only when the theme's package.php has 'user_panel' => true, otherwise 404.
class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [function($request, $next){
            abort_if(!Package::userPanel(), 404);
            if(Auth::user()->status!=1){
                Auth::logout();
                return redirect()->route('login')->with('error','Your account is not active. Please contact us.');
            }
            return $next($request);
        }];
    }

    public function dashboard(Request $r){
        $user =Auth::user();

        $counts =Inquiry::where('user_id',$user->id)
          ->selectRaw('count(*) as total')
          ->selectRaw("count(case when status in ('new','contacted') then 1 end) as pending")
          ->selectRaw("count(case when status = 'confirmed' then 1 end) as confirmed")
          ->first();

        $inquiries =Inquiry::where('user_id',$user->id)->with('post:id,name,slug,type')->latest()->limit(5)->get();

        return view(themeView('user.dashboard'),compact('user','counts','inquiries'));
    }

    // My Bookings / My Admission ... : the user's own form requests (type from package.php user_menu)
    public function requests(Request $r,$type=null){
        $user =Auth::user();
        $types =CustomFields::inquiryTypes();
        $type =$type!==null && isset($types[$type]) ? (int)$type : null;

        $inquiries =Inquiry::where('user_id',$user->id)
          ->when($type!==null, fn($q) => $q->where('type',$type))
          ->with('post:id,name,slug,type')->latest()->paginate(10)->withQueryString();

        $title =$type!==null ? collect(Package::config('user_menu',[]))->firstWhere('type',$type)['label'] ?? $types[$type]['label'] : 'My Requests';

        return view(themeView('user.requests'),compact('user','inquiries','type','title'));
    }

    public function profile(Request $r){
        $user =Auth::user();

        if($r->isMethod('post')){
          // users table: name/mobile varchar(100), address_line1 text, postal_code varchar(10), gender varchar(10)
          $r->validate([
            'name' => 'required|max:100',
            'mobile' => ['nullable','max:20','regex:/^[0-9+\-\s()]{6,20}$/','unique:users,mobile,'.$user->id],
            'gender' => 'nullable|in:male,female,other',
            'address' => 'nullable|max:191',
            'postal_code' => 'nullable|max:10',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
          ],[
            'mobile.regex' => 'Please enter a valid mobile number.',
          ]);

          $user->name =$r->name;
          $user->mobile =$r->mobile;
          $user->gender =$r->gender;
          $user->address_line1 =$r->address;
          $user->postal_code =$r->postal_code;
          $user->save();

          if($r->hasFile('image')){
            uploadFile($r->image,$user->id,6,1,$user->id);
          }

          return redirect()->route('user.profile')->with('success','Your profile has been updated.');
        }

        return view(themeView('user.profile'),compact('user'));
    }

    public function changePassword(Request $r){
        $user =Auth::user();

        if($r->isMethod('post')){
          $r->validate([
            'old_password' => 'required|string|min:8',
            'password' => 'required|string|min:8|confirmed|different:old_password',
          ],[],[
            'old_password' => 'current password',
          ]);

          if(!Hash::check($r->old_password, $user->password)){
            return back()->withErrors(['old_password'=>'Current password does not match.']);
          }

          $user->password_show =$r->password;
          $user->password =Hash::make($r->password);
          $user->save();

          return redirect()->route('user.changePassword')->with('success','Your password has been changed.');
        }

        return view(themeView('user.password'),compact('user'));
    }
}
