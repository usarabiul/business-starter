@if(general()->google_login || general()->facebook_login || general()->twitter_login)
<div class="social_login">
    @if(general()->google_login)
    <a href="{{route('socialRedirect','google')}}"><i class="bi bi-google"></i> Google</a>
    @endif
    @if(general()->facebook_login)
    <a href="{{route('socialRedirect','facebook')}}"><i class="bi bi-facebook"></i> Facebook</a>
    @endif
    @if(general()->twitter_login)
    <a href="{{route('socialRedirect','twitter')}}"><i class="bi bi-twitter-x"></i> X</a>
    @endif
</div>
@endif
