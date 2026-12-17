@extends('mails.layouts.app')
@section('title', 'Password Changed')
@section('content')
<p style="margin:0 0 15px;">Hello {{$datas['user']->name}},</p>
<p style="margin:0 0 20px;">Your account password has been changed successfully.</p>
<p style="margin:0;color:#999;font-size:13px;">If you did not do this, please contact us immediately.</p>
@endsection
