@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle(ucfirst($type).' Setting')}}</title>
@endsection @push('css')
<style type="text/css"></style>
@endpush @section('contents')
<div class="page-titles">
    <ol class="breadcrumb">
        <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
        <li class="breadcrumb-item">{{ucfirst($type)}} Setting</li>
    </ol>
</div>


@include(adminTheme().'alerts')
<form action="{{route('admin.settingUpdate',$type)}}" method="post" enctype="multipart/form-data" class="ajax-form">
    @csrf
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Social link</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label" >Facebook Link </label>
                                <input type="text" name="facebook_link" value="{{ $general->facebook_link }}" placeholder="Facebook Link" class="form-control {{$errors->has('facebook_link')?'is-invalid':''}}" />
                                @if ($errors->has('facebook_link'))
                                <div class="invalid-feedback">{{ $errors->first('facebook_link') }}</div>
                                @endif
                            </div>

                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label" >Twitter Link</label>
                                <input type="text" name="twitter_link" value="{{ $general->twitter_link }}" placeholder="Twitter Link" class="form-control {{$errors->has('twitter_link')?'is-invalid':''}}" />
                                @if ($errors->has('twitter_link'))
                                <div class="invalid-feedback">{{ $errors->first('twitter_link') }}</div>
                                @endif
                            </div>

                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label" >Instagram Link</label>
                                <input type="text" name="instagram_link" value="{{ $general->instagram_link }}" placeholder="Instagram Link" class="form-control {{$errors->has('instagram_link')?'is-invalid':''}}" />
                                @if ($errors->has('instagram_link'))
                                <div class="invalid-feedback">{{ $errors->first('instagram_link') }}</div>
                                @endif
                            </div>

                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label" >Linkedin Link</label>
                                <input type="text" name="linkedin_link" value="{{ $general->linkedin_link }}" placeholder="Linkedin Link" class="form-control {{$errors->has('linkedin_link')?'is-invalid':''}}" />
                                @if ($errors->has('linkedin_link'))
                                <div class="invalid-feedback">{{ $errors->first('linkedin_link') }}</div>
                                @endif
                            </div>

                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label">Youtube Link</label>
                                <input type="text" name="youtube_link" value="{{ $general->youtube_link }}" placeholder="Youtube Link" class="form-control {{$errors->has('youtube_link')?'is-invalid':''}}" />
                                @if ($errors->has('youtube_link'))
                                <div class="invalid-feedback">{{ $errors->first('youtube_link') }}</div>
                                @endif
                            </div>

                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label">Pinterest Link</label>
                                <input type="text" name="pinterest_link" value="{{ $general->pinterest_link }}" placeholder="Pinterest Link" class="form-control {{$errors->has('pinterest_link')?'is-invalid':''}}" />
                                @if ($errors->has('pinterest_link'))
                                <div class="invalid-feedback">{{ $errors->first('pinterest_link') }}</div>
                                @endif
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label">Whatsapp Link</label>
                                <input type="text" name="whatsapp_link" value="{{ $general->whatsapp_link }}" placeholder="Whatsapp Link" class="form-control {{$errors->has('whatsapp_link')?'is-invalid':''}}" />
                                @if ($errors->has('whatsapp_link'))
                                <div class="invalid-feedback">{{ $errors->first('whatsapp_link') }}</div>
                                @endif
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-12 mb-3">
                                <label class="form-label">Messanger Link</label>
                                <input type="text" name="messanger_link" value="{{ $general->messanger_link }}" placeholder="Messanger Link" class="form-control {{$errors->has('messanger_link')?'is-invalid':''}}" />
                                @if ($errors->has('messanger_link'))
                                <div class="invalid-feedback">{{ $errors->first('messanger_link') }}</div>
                                @endif
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-md">Save changes</button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Social Ingreation</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        @php
                        //provider => [label, id column, secret column, redirect column, login status column]
                        $socialLogins =[
                            'facebook' => ['Facebook', 'fb_app_id', 'fb_app_secret', 'fb_app_redirect_url', 'facebook_login'],
                            'google' => ['Google', 'google_client_id', 'google_client_secret', 'google_client_redirect_url', 'google_login'],
                            'twitter' => ['Twitter (X)', 'tw_app_id', 'tw_app_secret', 'tw_app_redirect_url', 'twitter_login'],
                        ];
                        @endphp
                        @foreach($socialLogins as $provider=>$item)
                        <div class="row align-items-start">
                            <div class="col-xl-3 col-lg-6 col-md-12 mb-3">
                                <label class="form-label">{{$item[0]}} App ID</label>
                                <input type="text" name="{{$item[1]}}" value="{{ $general->{$item[1]} }}" placeholder="{{$item[0]}} App ID" class="form-control {{$errors->has($item[1])?'is-invalid':''}}" />
                                @if ($errors->has($item[1]))
                                <div class="invalid-feedback">{{ $errors->first($item[1]) }}</div>
                                @endif
                            </div>
                            <div class="col-xl-3 col-lg-6 col-md-12 mb-3">
                                <label class="form-label">{{$item[0]}} App Secret</label>
                                <input type="text" name="{{$item[2]}}" value="{{ $general->{$item[2]} }}" placeholder="{{$item[0]}} App Secret" class="form-control {{$errors->has($item[2])?'is-invalid':''}}" />
                                @if ($errors->has($item[2]))
                                <div class="invalid-feedback">{{ $errors->first($item[2]) }}</div>
                                @endif
                            </div>
                            <div class="col-xl-4 col-lg-8 col-md-12 mb-3">
                                <label class="form-label">{{$item[0]}} Redirect Url</label>
                                <input type="text" name="{{$item[3]}}" value="{{ $general->{$item[3]} }}" placeholder="{{route('socialCallback',$provider)}}" class="form-control {{$errors->has($item[3])?'is-invalid':''}}" />
                                @if ($errors->has($item[3]))
                                <div class="invalid-feedback">{{ $errors->first($item[3]) }}</div>
                                @endif
                            </div>
                            <div class="col-xl-2 col-lg-4 col-md-12 mb-3">
                                <label class="form-label">{{$item[0]}} Login</label>
                                <div class="form-check form-switch mt-2">
                                    <input type="checkbox" class="form-check-input" id="{{$item[4]}}" name="{{$item[4]}}" {{$general->{$item[4]}?'checked':''}}>
                                    <label class="form-check-label" for="{{$item[4]}}">Active</label>
                                </div>
                            </div>
                        </div>
                        @endforeach
                        <button type="submit" class="btn btn-primary btn-md">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>


@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
@endpush
