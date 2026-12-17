<?php

namespace App\Http\Controllers\Auth;

use Auth;
use Hash;
use Log;
use Session;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

/******************************
 * Web Auth. Rules in AuthHelpers (same for API).
 ******************************/
class AuthController extends Controller
{
    use AuthHelpers;


    /******************************
     * Login
     * Setting: login_status, login_otp
     ******************************/
    public function login(Request $r){

        if(!general()->login_status){
            return $this->disabled('Login is currently disabled.');
        }

        if(!$r->isMethod('post')){
            return view(authView('login'));
        }

        $user =$this->checkLogin($r);
        if(is_string($user)){
            return back()->withInput()->with('error',$user);
        }

        if(general()->login_otp){
            $field =$this->detectField($r->username);
            return $this->startOtp($user,'login',$field,$r->username,$r->boolean('remember'));
        }

        return $this->loginAndRedirect($user,$r->boolean('remember'));
    }


    /******************************
     * Register
     * Setting: register_status, register_otp
     ******************************/
    public function register(Request $r){

        // no user panel in the theme => no frontend users
        if(!\App\Support\Package::userPanel()){
            abort(404);
        }

        if(!general()->register_status){
            return $this->disabled('Registration is currently disabled.');
        }

        if(!$r->isMethod('post')){
            return view(authView('register'));
        }

        $user =$this->registerUser($r);
        if(is_string($user)){
            return back()->withInput()->withErrors(['username'=>$user]);
        }

        if(general()->register_otp){
            $field =$this->detectField($r->username);
            return $this->startOtp($user,'register',$field,$r->username);
        }

        return $this->loginAndRedirect($user);
    }


    /******************************
     * Verify OTP (login, register, reset)
     ******************************/
    public function verifyOtp(Request $r){

        $user =$this->otpUser(Session::get('otp_token'));

        if(!$user){
            return redirect()->route('login')->with('error','Your verification session has expired. Please try again.');
        }

        $otp =$user->otp;

        if(!$r->isMethod('post')){
            $destination =$this->maskDestination($otp['field'],$otp['value']);
            $resendIn =$this->resendWait($user);
            return view('auth.verify-otp',compact('otp','destination','resendIn'));
        }

        $r->validate([
            'code' => 'required|digits:6',
        ]);

        $error =$this->checkOtp($user,$r->code);
        if($error){
            return back()->with('error',$error);
        }

        Session::forget('otp_token');
        $resetToken =$this->completeOtp($user);

        if($otp['purpose']=='reset'){
            Session::put('reset_token',$resetToken);
            return redirect()->route('resetPassword');
        }

        return $this->loginAndRedirect($user,$otp['remember']??false);
    }


    public function resendOtp(){

        $user =$this->otpUser(Session::get('otp_token'));

        if(!$user){
            return redirect()->route('login')->with('error','Your verification session has expired. Please try again.');
        }

        $wait =$this->resendWait($user);
        if($wait>0){
            return back()->with('error','Please wait '.$wait.' seconds to resend code.');
        }

        $otp =$user->otp;

        return $this->startOtp($user,$otp['purpose'],$otp['field'],$otp['value'],$otp['remember']??false,'A new verification code has been sent.');
    }


    /******************************
     * Forgot Password -> OTP -> Reset Password
     * Setting: forgot_password_status
     ******************************/
    public function forgotPassword(Request $r){

        if(!general()->forgot_password_status){
            return $this->disabled('Forgot password is currently disabled.');
        }

        if(!$r->isMethod('post')){
            return view('auth.forgot-password');
        }

        $user =$this->forgotUser($r);
        if(is_string($user)){
            return back()->withInput()->with('error',$user);
        }

        $field =$this->detectField($r->username);

        return $this->startOtp($user,'reset',$field,$r->username);
    }


    public function resetPassword(Request $r){

        if(!general()->forgot_password_status){
            return $this->disabled('Forgot password is currently disabled.');
        }

        $user =$this->resetUser(Session::get('reset_token'));

        if(!$user){
            return redirect()->route('forgotPassword')->with('error','Your reset session has expired. Please try again.');
        }

        if(!$r->isMethod('post')){
            return view('auth.reset-password');
        }

        $r->validate([
            'password' => 'required|min:6|max:100|confirmed',
        ]);

        $this->resetPasswordFor($user,$r->password);
        Session::forget('reset_token');

        return redirect()->route('login')->with('success','Your password has been reset successfully. Please login.');
    }


    /******************************
     * Confirm Password (route middleware: password.confirm)
     ******************************/
    public function confirmPassword(Request $r){

        if(!$r->isMethod('post')){
            return view('auth.confirm-password');
        }

        $r->validate([
            'password' => 'required|max:100',
        ]);

        if(!Hash::check($r->password,Auth::user()->password)){
            return back()->with('error','Your password is incorrect.');
        }

        $r->session()->passwordConfirmed();

        return redirect()->intended(route('admin.dashboard'));
    }


    /******************************
     * Social Login (Google, Facebook, Twitter/X)
     * Setting: Social Setting (keys + login on/off)
     ******************************/
    public function socialRedirect($provider){

        $driver =$this->socialConfig($provider);
        if(!$driver){
            return redirect()->route('login')->with('error','This login option is not available.');
        }

        return Socialite::driver($driver)->redirect();
    }


    public function socialCallback(Request $r,$provider){

        $driver =$this->socialConfig($provider);
        if(!$driver){
            return redirect()->route('login')->with('error','This login option is not available.');
        }

        try {
            $socialUser =Socialite::driver($driver)->user();
        } catch (\Throwable $e) {
            Log::error('Social login fail: '.$e->getMessage());
            return redirect()->route('login')->with('error','Social login failed. Please try again.');
        }

        $user =$this->socialLoginUser($provider,$socialUser);
        if(is_string($user)){
            return redirect()->route('login')->with('error',$user);
        }

        return $this->loginAndRedirect($user,true);
    }


    public function logout(Request $r){
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('index');
    }



    /******************************
     * Web only functions
     ******************************/

    //Create OTP, keep token in session, go to verify page
    private function startOtp($user,$purpose,$field,$value,$remember=false,$message=null){

        Session::put('otp_token',$this->createOtp($user,$purpose,$field,$value,$remember));

        return redirect()->route('verifyOtp')->with('success',$message?:'We have sent a 6 digit verification code to your '.$field.'.');
    }


    private function loginAndRedirect($user,$remember=false){

        Auth::login($user,$remember);
        Session::regenerate();

        $home =$user->admin?route('admin.dashboard'):(\App\Support\Package::userPanel()?route('user.dashboard'):route('index'));

        return redirect()->intended($home);
    }


    private function disabled($message){
        return response()->view('auth.disabled',compact('message'),403);
    }

}
