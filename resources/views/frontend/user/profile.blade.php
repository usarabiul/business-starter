@extends(themeView('user.layout'))
@section('customerTitle', 'Profile')

@section('customerContent')
<div class="dash-card">
    <h4 class="mb-4">My Profile</h4>
    <form action="{{route('user.profile')}}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
            <img src="{{asset($user->image())}}" alt="{{$user->name}}" class="rounded-circle" style="width:84px;height:84px;object-fit:cover;" id="profilePreview">
            <div>
                <label class="btn btn-outline-primary btn-sm mb-1" for="profileImage"><i class="bi bi-camera me-1"></i>Change Photo</label>
                <input type="file" name="image" id="profileImage" class="d-none" accept="image/*">
                <div class="small text-muted">JPG, PNG or WEBP, max 2 MB</div>
                @error('image')<div class="text-danger small">{{$message}}</div>@enderror
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="pName">Full Name *</label>
                <input type="text" id="pName" name="name" class="form-control @error('name') is-invalid @enderror" value="{{old('name', $user->name)}}" required maxlength="100">
                @error('name')<div class="invalid-feedback">{{$message}}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pEmail">Email</label>
                <input type="email" id="pEmail" class="form-control" value="{{$user->email}}" disabled>
                <div class="form-text">Email can not be changed.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pMobile">Mobile</label>
                <input type="tel" id="pMobile" name="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{old('mobile', $user->mobile)}}" maxlength="20">
                @error('mobile')<div class="invalid-feedback">{{$message}}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pGender">Gender</label>
                <select id="pGender" name="gender" class="form-select @error('gender') is-invalid @enderror">
                    <option value="">Select</option>
                    @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                    <option value="{{$value}}" @selected(old('gender', $user->gender) == $value)>{{$label}}</option>
                    @endforeach
                </select>
                @error('gender')<div class="invalid-feedback">{{$message}}</div>@enderror
            </div>
            <div class="col-md-8">
                <label class="form-label" for="pAddress">Address</label>
                <input type="text" id="pAddress" name="address" class="form-control @error('address') is-invalid @enderror" value="{{old('address', $user->address_line1)}}" maxlength="191">
                @error('address')<div class="invalid-feedback">{{$message}}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pPostal">Postal Code</label>
                <input type="text" id="pPostal" name="postal_code" class="form-control @error('postal_code') is-invalid @enderror" value="{{old('postal_code', $user->postal_code)}}" maxlength="10">
                @error('postal_code')<div class="invalid-feedback">{{$message}}</div>@enderror
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Save Changes <i class="bi bi-check2 ms-1"></i></button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('js')
<script>
    // preview the chosen photo before saving
    $('#profileImage').on('change', function () {
        var file = this.files && this.files[0];
        if (file && file.type.indexOf('image/') === 0) $('#profilePreview').attr('src', URL.createObjectURL(file));
    });
</script>
@endpush
