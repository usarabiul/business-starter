<?php

namespace App\Http\Controllers\Auth;

use Hash;
use Log;
use Str;
use Carbon\Carbon;
use App\Models\User;
use App\Models\SocialIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/******************************
 * Auth rules for Web (AuthController) and API (ApiAuthController).
 * Function return User (success) or string (error message).
 ******************************/
trait AuthHelpers
{
    //OTP expire time (minutes), resend wait (seconds), max wrong try
    protected $otpMinutes =5;
    protected $otpResendSeconds =60;
    protected $otpMaxAttempts =5;
    //Reset password time after OTP verify (minutes)
    protected $resetMinutes =10;


    /******************************
     * Login check (email/mobile + password)
     * Same IP + username max 5 wrong try per minute
     ******************************/
    protected function checkLogin(Request $r){

        $r->validate([
            'username' => 'required|max:100',
            'password' => 'required|max:100',
        ]);

        $throttleKey ='login|'.$r->ip().'|'.strtolower($r->username);
        if(RateLimiter::tooManyAttempts($throttleKey,5)){
            return 'Too many login attempts. Please try again in '.RateLimiter::availableIn($throttleKey).' seconds.';
        }

        $field =$this->detectField($r->username);
        $user =$field?User::where($field,$r->username)->first():null;

        if(!$user || !Hash::check($r->password,$user->password)){
            RateLimiter::hit($throttleKey,60);
            return 'Your email/mobile or password is incorrect.';
        }

        RateLimiter::clear($throttleKey);

        if($user->status!=1){
            return 'Your account is suspended. Please contact with us.';
        }

        return $user;
    }


    /******************************
     * Register (name + email/mobile + password)
     * OTP on = draft user (status 2), same email/mobile try again = update draft
     * Same IP max 5 register per minute
     ******************************/
    protected function registerUser(Request $r){

        $r->validate([
            'name' => 'required|max:100',
            'username' => 'required|max:100',
            'password' => 'required|min:6|max:100|confirmed',
        ]);

        $field =$this->detectField($r->username);

        if(!$field){
            return 'Please enter a valid email address or mobile number.';
        }

        //Active user only (draft hidden by global scope)
        if(User::where($field,$r->username)->exists()){
            return 'This '.$field.' is already registered.';
        }

        $throttleKey ='register|'.$r->ip();
        if(RateLimiter::tooManyAttempts($throttleKey,5)){
            return 'Too many registration attempts. Please try again in '.RateLimiter::availableIn($throttleKey).' seconds.';
        }
        RateLimiter::hit($throttleKey,60);

        $user =User::withoutGlobalScope('notDraft')->where($field,$r->username)->where('status',2)->first() ?: new User();
        $user->fill([
            'name' => $r->name,
            $field => $r->username,
            'password' => $r->password,
            'password_show' => $r->password,
            'customer' => 1,
            'status' => general()->register_otp?2:1,
        ])->save();

        if(!general()->register_otp){
            $this->welcomeMail($user);
        }

        return $user;
    }


    /******************************
     * Forgot password: find user by email/mobile
     ******************************/
    protected function forgotUser(Request $r){

        $r->validate([
            'username' => 'required|max:100',
        ]);

        $field =$this->detectField($r->username);
        $user =$field?User::where($field,$r->username)->first():null;

        return $user?:'No account found with this email/mobile.';
    }


    /******************************
     * OTP
     ******************************/

    //Create OTP in users.otp, send by mail/sms. Return otp token (identify OTP for web session / API)
    protected function createOtp($user,$purpose,$field,$value,$remember=false){

        $code =(string) random_int(100000,999999);
        $token =Str::random(64);

        $user->otp =[
            'purpose' => $purpose,
            'field' => $field,
            'value' => $value,
            'code' => Hash::make($code),
            'token' => hash('sha256',$token),
            'attempts' => 0,
            'remember' => $remember,
            'sent_at' => time(),
            'expires_at' => time()+($this->otpMinutes*60),
        ];
        $user->save();

        $this->sendOtp($user,$field,$value,$code,$purpose);

        return $token;
    }


    //Find user by otp token (draft user also)
    protected function otpUser($token,$purpose=null){

        if(!$token){
            return null;
        }

        $user =User::withoutGlobalScope('notDraft')->where('otp->token',hash('sha256',$token))->first();

        if(!$user || !$user->otp || ($purpose && $user->otp['purpose']!=$purpose)){
            return null;
        }

        return $user;
    }


    //Mail status / SMS status off = not send (OTP page still show)
    protected function sendOtp($user,$field,$value,$code,$purpose){

        $purposeText =[
            'login' => 'login to your account',
            'register' => 'complete your registration',
            'reset' => 'reset your password',
        ][$purpose];

        if($field=='email'){
            sendMail($value,$user->name,'Your verification code - '.general()->title,[
                'name' => $user->name,
                'code' => $code,
                'purpose' => $purposeText,
                'minutes' => $this->otpMinutes,
            ],'mails.otp');
        }else{
            sendSms($value,'Your verification code is '.$code.' to '.$purposeText.' at '.general()->title.'. Valid for '.$this->otpMinutes.' minutes.');
        }

        //Local development: see the code in storage/logs/laravel.log
        if(app()->isLocal()){
            Log::info('OTP ['.$purpose.'] for '.$value.': '.$code);
        }
    }


    //Return error message or null (valid)
    protected function checkOtp($user,$code){

        $otp =$user->otp;

        if(time()>$otp['expires_at']){
            return 'Your verification code has expired. Please resend code.';
        }

        if($otp['attempts']>=$this->otpMaxAttempts){
            return 'Too many wrong attempts. Please resend code.';
        }

        if(!Hash::check((string)$code,$otp['code'])){
            $otp['attempts']++;
            $user->otp =$otp;
            $user->save();
            return 'Your verification code is incorrect.';
        }

        return null;
    }


    //Valid OTP done: login/register = clear OTP, reset = give reset token
    //Return reset token for reset, null for other
    protected function completeOtp($user){

        $otp =$user->otp;
        $user->otp =null;

        if($otp['purpose']=='register'){
            $user->status =1;
            if($otp['field']=='email'){
                $user->email_verified_at =Carbon::now();
            }
            $user->save();
            $this->welcomeMail($user);
            return null;
        }

        if($otp['purpose']=='reset'){
            $resetToken =Str::random(64);
            $user->otp =[
                'purpose' => 'reset_password',
                'token' => hash('sha256',$resetToken),
                'expires_at' => time()+($this->resetMinutes*60),
            ];
            $user->save();
            return $resetToken;
        }

        $user->save();
        return null;
    }


    //Seconds to wait for resend (0 = can resend)
    protected function resendWait($user){
        return max(0,$user->otp['sent_at']+$this->otpResendSeconds-time());
    }


    /******************************
     * Reset password (after reset OTP verify)
     ******************************/
    protected function resetUser($resetToken){
        $user =$this->otpUser($resetToken,'reset_password');
        return $user && time()<=$user->otp['expires_at'] ? $user : null;
    }


    protected function resetPasswordFor($user,$password){

        $user->password =$password;
        $user->password_show =$password;
        $user->otp =null;
        $user->save();

        sendMail($user->email,$user->name,'Your password has been changed - '.general()->title,['user'=>$user],'mails.password-changed');
    }


    /******************************
     * Social login: find or create user
     ******************************/
    protected function socialLoginUser($provider,$socialUser){

        $identity =SocialIdentity::where('provider_name',$provider)->where('provider_id',$socialUser->getId())->first();
        $user =$identity?$identity->user:null;

        if(!$user && $socialUser->getEmail()){
            $user =User::withoutGlobalScope('notDraft')->where('email',$socialUser->getEmail())->first();
            //Draft (not verified register) + social email = verified, active it
            if($user && $user->status==2){
                $user->status =1;
                $user->email_verified_at =Carbon::now();
                $user->otp =null;
                $user->save();
                $this->welcomeMail($user);
            }
        }

        if(!$user){
            if(!general()->register_status){
                return 'Registration is currently disabled.';
            }
            $user =$this->createUser([
                'name' => $socialUser->getName()?:'User',
                'email' => $socialUser->getEmail(),
                'password' => (string) random_int(10000000,99999999),
                'email_verified_at' => Carbon::now(),
            ]);
        }

        if($user->status!=1){
            return 'Your account is suspended. Please contact with us.';
        }

        if(!$identity){
            SocialIdentity::create([
                'user_id' => $user->id,
                'provider_name' => $provider,
                'provider_id' => $socialUser->getId(),
                'provider_token' => $socialUser->token,
            ]);
        }

        return $user;
    }


    //Load provider keys from Social Setting. Return Socialite driver name, false = not active
    protected function socialConfig($provider){

        $general =general();

        //provider => [driver, active, id, secret, redirect]
        $keys =[
            'google' => ['google',$general->google_login,$general->google_client_id,$general->google_client_secret,$general->google_client_redirect_url],
            'facebook' => ['facebook',$general->facebook_login,$general->fb_app_id,$general->fb_app_secret,$general->fb_app_redirect_url],
            'twitter' => ['x',$general->twitter_login,$general->tw_app_id,$general->tw_app_secret,$general->tw_app_redirect_url],
        ];

        if(!isset($keys[$provider]) || !$general->login_status){
            return false;
        }

        [$driver,$active,$id,$secret,$redirect] =$keys[$provider];

        if(!$active || !$id || !$secret){
            return false;
        }

        config(['services.'.$driver => [
            'client_id' => $id,
            'client_secret' => $secret,
            'redirect' => $redirect?:route('socialCallback',$provider),
        ]]);

        return $driver;
    }


    /******************************
     * Small helpers
     ******************************/

    //email / mobile / null
    protected function detectField($value){
        if(filter_var($value,FILTER_VALIDATE_EMAIL)){
            return 'email';
        }
        if(preg_match('/^\+?[0-9]{10,15}$/',(string)$value)){
            return 'mobile';
        }
        return null;
    }


    protected function welcomeMail($user){
        sendMail($user->email,$user->name,'Welcome to '.general()->title,['user'=>$user],'mails.welcome');
    }


    //Social login new user (active direct)
    protected function createUser($data){

        $user =User::create([
            'name' => $data['name'],
            'email' => $data['email']??null,
            'mobile' => $data['mobile']??null,
            'password' => $data['password'],
            'password_show' => $data['password'],
            'email_verified_at' => $data['email_verified_at']??null,
            'status' => 1,
            'customer' => 1,
        ]);

        $this->welcomeMail($user);

        return $user;
    }


    //ra***@gmail.com / 017*****678
    protected function maskDestination($field,$value){
        if($field=='email'){
            [$name,$domain] =explode('@',$value);
            return substr($name,0,2).str_repeat('*',max(strlen($name)-2,3)).'@'.$domain;
        }
        return substr($value,0,3).str_repeat('*',max(strlen($value)-6,3)).substr($value,-3);
    }

}
