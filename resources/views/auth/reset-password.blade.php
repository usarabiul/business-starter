@extends('auth.layouts.app', ['pageTitle'=>'Set new password'])
@section('form')
<form action="{{route('resetPassword')}}" method="post">
    @csrf
    @include('auth.includes.password', ['name'=>'password', 'label'=>'New Password'])
    @include('auth.includes.password', ['name'=>'password_confirmation', 'label'=>'Confirm Password'])
    <br>
    <button type="submit" class="common_btn w-100 justify-content-center">Reset password</button>
</form>
@endsection
