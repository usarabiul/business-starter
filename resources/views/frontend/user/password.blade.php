@extends(themeView('user.layout'))
@section('customerTitle', 'Change Password')

@section('customerContent')
<div class="dash-card" style="max-width: 620px;">
    <h4 class="mb-1">Change Password</h4>
    <p class="text-muted mb-4">Use at least 8 characters. Do not reuse your current password.</p>
    <form action="{{route('user.changePassword')}}" method="post">
        @csrf
        @foreach(['old_password' => 'Current Password', 'password' => 'New Password', 'password_confirmation' => 'Confirm New Password'] as $field => $label)
        <div class="mb-3">
            <label class="form-label" for="f_{{$field}}">{{$label}} *</label>
            <div class="input-group">
                <input type="password" id="f_{{$field}}" name="{{$field}}" class="form-control @error($field) is-invalid @enderror" required minlength="8" autocomplete="{{$field == 'old_password' ? 'current-password' : 'new-password'}}">
                <button type="button" class="btn btn-outline-secondary toggle-pass" aria-label="Show password"><i class="bi bi-eye-slash"></i></button>
                @error($field)<div class="invalid-feedback">{{$message}}</div>@enderror
            </div>
        </div>
        @endforeach
        <button type="submit" class="btn btn-primary">Update Password <i class="bi bi-shield-check ms-1"></i></button>
    </form>
</div>
@endsection

@push('js')
<script>
    $(document).on('click', '.toggle-pass', function () {
        var $input = $(this).siblings('input'), show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $(this).find('i').toggleClass('bi-eye', show).toggleClass('bi-eye-slash', !show);
    });
</script>
@endpush
