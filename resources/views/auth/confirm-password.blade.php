@extends('auth.layouts.app', ['pageTitle'=>'Confirm password'])
@section('form')
<p>This is a secure area. Please confirm your password to continue.</p>

<form action="{{route('password.confirm')}}" method="post">
    @csrf
    @include('auth.includes.password', ['name'=>'password', 'label'=>'Password'])
    <br>
    <button type="submit" class="common_btn w-100 justify-content-center">Confirm</button>
</form>
@endsection
