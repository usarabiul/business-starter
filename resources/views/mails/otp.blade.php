@extends('mails.layouts.app')
@section('title', 'Verification Code')
@section('content')
<p style="margin:0 0 15px;">Hello{{ !empty($datas['name']) ? ' '.$datas['name'] : '' }},</p>
<p style="margin:0 0 20px;">Use the code below to {{$datas['purpose']}}.</p>
<p style="text-align:center;margin:0 0 20px;">
    <span style="display:inline-block;font-size:30px;letter-spacing:8px;font-weight:bold;background:#f1f3f6;padding:12px 25px;border-radius:6px;">{{$datas['code']}}</span>
</p>
<p style="margin:0 0 10px;">This code will expire in {{$datas['minutes']}} minutes.</p>
<p style="margin:0;color:#999;font-size:13px;">If you did not request this, please ignore this email. Do not share this code with anyone.</p>
@endsection
