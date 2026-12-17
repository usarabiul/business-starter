@extends('auth.layouts.app', ['pageTitle'=>'Create your account'])
@section('form')
<form action="{{route('register')}}" method="post">
    @csrf
    <div class="sign_in_input">
        <label for="name">Full Name*</label>
        <input type="text" class="form-control" id="name" name="name" value="{{old('name')}}" placeholder="Full Name" required autofocus>
    </div>

    <div class="sign_in_input">
        <label for="username">Email or Mobile*</label>
        <input type="text" class="form-control" id="username" name="username" value="{{old('username')}}" placeholder="Email or Mobile" required>
    </div>

    @include('auth.includes.password', ['name'=>'password', 'label'=>'Password'])
    @include('auth.includes.password', ['name'=>'password_confirmation', 'label'=>'Confirm Password'])

    <br>
    <button type="submit" class="common_btn w-100 justify-content-center">Sign up</button>

    @include('auth.includes.social')

    @if(general()->login_status)
    <p class="dont_account">Already have an account ? <a href="{{route('login')}}">Sign in</a></p>
    @endif
</form>
@endsection
