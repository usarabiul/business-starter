@extends('auth.layouts.app', ['pageTitle'=>'Not available'])
@section('form')
<div class="alert alert-warning">{{$message}}</div>
<a href="{{route('index')}}" class="common_btn w-100 justify-content-center">Return Home</a>
@endsection
