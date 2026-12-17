<?php

namespace App\Http\Controllers\Api;

use Log;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Auth\AuthHelpers;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

/******************************
 * API Auth (Sanctum token). Rules in AuthHelpers (same as Web).
 * Response: {success, message, data}
 * Header: Accept: application/json, Authorization: Bearer {token}
 ******************************/
class ApiAuthController extends Controller
{
    use AuthHelpers;


    /******************************
     * Which auth features are active (app can show/hide screens)
     ******************************/
    public function settings(){

        $general =general();

        return $this->success([
            'login' => $general->login_status,
            'register' => $general->register_status,
            'forgot_password' => $general->forgot_password_status,
            'login_otp' => $general->login_otp,
            'register_otp' => $general->register_otp,
            'social' => [
                'google' => $general->google_login,
                'facebook' => $general->facebook_login,
                'twitter' => $general->twitter_login,
            ],
        ]);
    }


    /******************************
     * Login
     * body: username, password, device_name(optional)
     ******************************/
    public function login(Request $r){

        if(!general()->login_status){
            return $this->error('Login is currently disabled.',403);
        }

        $user =$this->checkLogin($r);
        if(is_string($user)){
            return $this->error($user,str_starts_with($user,'Too many')?429:422);
        }

        if(general()->login_otp){
            $field =$this->detectField($r->username);
            return $this->otpResponse($user,$this->createOtp($user,'login',$field,$r->username));
        }

        return $this->tokenResponse($user,$r,'Login successfully.');
    }


    /******************************
     * Register
     * body: name, username(email/mobile), password, password_confirmation, device_name(optional)
     ******************************/
    public function register(Request $r){

        if(!general()->register_status){
            return $this->error('Registration is currently disabled.',403);
        }

        $user =$this->registerUser($r);
        if(is_string($user)){
            return str_starts_with($user,'Too many')
                ? $this->error($user,429)
                : $this->error($user,422,['username'=>[$user]]);
        }

        if(general()->register_otp){
            $field =$this->detectField($r->username);
            return $this->otpResponse($user,$this->createOtp($user,'register',$field,$r->username));
        }

        return $this->tokenResponse($user,$r,'Registration successfully.',201);
    }


    /******************************
     * Verify OTP
     * body: otp_token, code, device_name(optional)
     * login/register => token, reset => reset_token
     ******************************/
    public function verifyOtp(Request $r){

        $r->validate([
            'otp_token' => 'required|string',
            'code' => 'required|digits:6',
        ]);

        $user =$this->otpUser($r->otp_token);
        if(!$user || !in_array($user->otp['purpose'],['login','register','reset'])){
            return $this->error('Invalid or expired verification. Please try again.',422);
        }

        $error =$this->checkOtp($user,$r->code);
        if($error){
            return $this->error($error,422);
        }

        $purpose =$user->otp['purpose'];
        $resetToken =$this->completeOtp($user);

        if($purpose=='reset'){
            return $this->success([
                'reset_token' => $resetToken,
                'expires_in' => $this->resetMinutes*60,
            ],'Verified. Now set your new password.');
        }

        return $this->tokenResponse($user,$r,$purpose=='register'?'Registration successfully.':'Login successfully.');
    }


    /******************************
     * Resend OTP
     * body: otp_token
     ******************************/
    public function resendOtp(Request $r){

        $r->validate([
            'otp_token' => 'required|string',
        ]);

        $user =$this->otpUser($r->otp_token);
        if(!$user || !in_array($user->otp['purpose'],['login','register','reset'])){
            return $this->error('Invalid or expired verification. Please try again.',422);
        }

        $wait =$this->resendWait($user);
        if($wait>0){
            return $this->error('Please wait '.$wait.' seconds to resend code.',429,[],['resend_in'=>$wait]);
        }

        $otp =$user->otp;

        return $this->otpResponse($user,$this->createOtp($user,$otp['purpose'],$otp['field'],$otp['value']),'A new verification code has been sent.');
    }


    /******************************
     * Forgot password
     * body: username(email/mobile)
     ******************************/
    public function forgotPassword(Request $r){

        if(!general()->forgot_password_status){
            return $this->error('Forgot password is currently disabled.',403);
        }

        $user =$this->forgotUser($r);
        if(is_string($user)){
            return $this->error($user,404);
        }

        $field =$this->detectField($r->username);

        return $this->otpResponse($user,$this->createOtp($user,'reset',$field,$r->username));
    }


    /******************************
     * Reset password
     * body: reset_token, password, password_confirmation
     ******************************/
    public function resetPassword(Request $r){

        if(!general()->forgot_password_status){
            return $this->error('Forgot password is currently disabled.',403);
        }

        $r->validate([
            'reset_token' => 'required|string',
            'password' => 'required|min:6|max:100|confirmed',
        ]);

        $user =$this->resetUser($r->reset_token);
        if(!$user){
            return $this->error('Your reset session has expired. Please try again.',422);
        }

        $this->resetPasswordFor($user,$r->password);

        //Password changed = logout all devices
        $user->tokens()->delete();

        return $this->success([],'Your password has been reset successfully. Please login.');
    }


    /******************************
     * Social login (mobile app get provider access token)
     * body: access_token, device_name(optional)
     ******************************/
    public function social(Request $r,$provider){

        $r->validate([
            'access_token' => 'required|string',
        ]);

        $driver =$this->socialConfig($provider);
        if(!$driver){
            return $this->error('This login option is not available.',403);
        }

        try {
            $socialUser =Socialite::driver($driver)->userFromToken($r->access_token);
        } catch (\Throwable $e) {
            Log::error('API social login fail: '.$e->getMessage());
            return $this->error('Social login failed. Invalid access token.',401);
        }

        $user =$this->socialLoginUser($provider,$socialUser);
        if(is_string($user)){
            return $this->error($user,403);
        }

        return $this->tokenResponse($user,$r,'Login successfully.');
    }


    /******************************
     * Logged in user (Bearer token)
     ******************************/
    public function user(Request $r){
        return $this->success(['user'=>$this->userData($r->user())]);
    }


    //Logout this device (all=1 => all devices)
    public function logout(Request $r){

        if($r->boolean('all')){
            $r->user()->tokens()->delete();
        }else{
            $r->user()->currentAccessToken()->delete();
        }

        return $this->success([],'Logout successfully.');
    }



    /******************************
     * API response functions
     ******************************/

    private function tokenResponse($user,Request $r,$message,$status=200){

        $token =$user->createToken($r->input('device_name')?:'api')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userData($user),
        ],$message,$status);
    }


    private function otpResponse($user,$otpToken,$message=null){

        $otp =$user->otp;

        return $this->success([
            'otp_required' => true,
            'otp_token' => $otpToken,
            'purpose' => $otp['purpose'],
            'sent_to' => $this->maskDestination($otp['field'],$otp['value']),
            'expires_in' => $this->otpMinutes*60,
            'resend_in' => $this->otpResendSeconds,
        ],$message?:'We have sent a 6 digit verification code to your '.$otp['field'].'.');
    }


    private function userData($user){
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'email_verified' => (bool)$user->email_verified_at,
            'type' => $user->admin?'admin':'customer',
            'image' => asset($user->image()),
        ];
    }


    private function success($data=[],$message='Success',$status=200){
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => (object)$data,
        ],$status);
    }


    private function error($message,$status=400,$errors=[],$data=[]){
        $response =[
            'success' => false,
            'message' => $message,
        ];
        if($errors){
            $response['errors'] =$errors;
        }
        if($data){
            $response['data'] =$data;
        }
        return response()->json($response,$status);
    }

}
