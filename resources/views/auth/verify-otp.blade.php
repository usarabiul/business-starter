@extends('auth.layouts.app', ['pageTitle'=>'Verification'])
@section('form')
<p>Enter the 6 digit code sent to <strong>{{$destination}}</strong></p>

<form action="{{route('verifyOtp')}}" method="post">
    @csrf
    <div class="sign_in_input">
        <input type="text" class="form-control otp_input" name="code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="------" required autofocus>
    </div>
    <br>
    <button type="submit" class="common_btn w-100 justify-content-center">Verify</button>
</form>

<form action="{{route('resendOtp')}}" method="post" class="text-center mt-3">
    @csrf
    <span id="resendWait" @if(!$resendIn) hidden @endif>Resend code in <b id="resendSeconds">{{$resendIn}}</b>s</span>
    <button type="submit" id="resendBtn" class="btn btn-link p-0" @if($resendIn) hidden @endif>Resend code</button>
</form>

<p class="dont_account"><a href="{{route($otp['purpose']=='register'?'register':($otp['purpose']=='reset'?'forgotPassword':'login'))}}">Back</a></p>
@endsection
@push('auth_js')
<script>
    (function () {
        var seconds = {{$resendIn}};
        if (!seconds) return;
        var timer = setInterval(function () {
            seconds--;
            $('#resendSeconds').text(seconds);
            if (seconds <= 0) {
                clearInterval(timer);
                $('#resendWait').prop('hidden', true);
                $('#resendBtn').prop('hidden', false);
            }
        }, 1000);
    })();
</script>
@endpush
