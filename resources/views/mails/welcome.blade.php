@extends('mails.layouts.app')
@section('title', 'Welcome')
@section('content')
<p style="margin:0 0 15px;">Hello {{$datas['user']->name}},</p>
<p style="margin:0 0 20px;">Your account has been created successfully at <strong>{{general()->title}}</strong>.</p>
<p style="text-align:center;margin:0 0 20px;">
    <a href="{{route('login')}}" target="_blank" style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;padding:12px 30px;border-radius:5px;">Login to your account</a>
</p>
<p style="margin:0;">Thank you for joining with us.</p>
@endsection
