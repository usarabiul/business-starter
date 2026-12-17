@extends('auth.layouts.app', ['pageTitle'=>'Forgot password'])
@section('form')
<p>Enter your email or mobile. We will send you a verification code.</p>

<form action="{{route('forgotPassword')}}" method="post">
    @csrf
    <div class="sign_in_input">
        <label for="username">Email or Mobile*</label>
        <input type="text" class="form-control" id="username" name="username" value="{{old('username')}}" placeholder="Email or Mobile" required autofocus>
    </div>
    <br>
    <button type="submit" class="common_btn w-100 justify-content-center">Send code</button>

    @if(general()->login_status)
    <p class="dont_account">Remember password ? <a href="{{route('login')}}">Sign in</a></p>
    @endif
</form>
@endsection
