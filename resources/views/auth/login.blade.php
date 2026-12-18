@extends('auth.layouts.app', ['pageTitle'=>'Sign in your account'])
@section('form')
<form action="{{route('login')}}" method="post">
    @csrf
    <div class="sign_in_input">
        <label for="username">Email or Mobile*</label>
        <input type="text" class="form-control" id="username" name="username" value="{{old('username')}}" placeholder="Email or Mobile" required autofocus>
    </div>

    @include('auth.includes.password', ['name'=>'password', 'label'=>'Password'])

    <div class="sign_in_input d-flex flex-wrap justify-content-between align-items-center">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" {{old('remember')?'checked':''}}>
            <label class="form-check-label" for="rememberMe">Remember Me</label>
        </div>
        @if(general()->forgot_password_status)
        <a href="{{route('forgotPassword')}}">Forgot password ?</a>
        @endif
    </div>
    <br>
    <button type="submit" class="common_btn w-100 justify-content-center">Sign in</button>

    @include('auth.includes.social')

    @if(general()->register_status && \App\Support\Package::userPanel())
    <p class="dont_account">Don't have an account ? <a href="{{route('register')}}">Sign Up for free</a></p>
    @endif
</form>
@endsection
