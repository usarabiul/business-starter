{{-- User profile view (shared by admin & customer). Needs: $user, $editUrl (null = no edit permission), $backUrl, $isAdminPage --}}
@push('css')
<style type="text/css">
    .uv-cover{height:110px;background:linear-gradient(135deg,var(--bs-primary,#EA7A9A),#7a5af8);border-radius:.75rem .75rem 0 0;}
    .uv-avatar{width:120px;height:120px;border-radius:50%;object-fit:cover;border:5px solid #fff;box-shadow:0 6px 20px rgba(0,0,0,.12);margin-top:-60px;background:#fff;}
    .uv-name{font-size:1.35rem;font-weight:600;margin:.75rem 0 .25rem;}
    .uv-contact{list-style:none;padding:0;margin:1.25rem 0 0;text-align:left;}
    .uv-contact li{display:flex;align-items:center;gap:.75rem;padding:.6rem 0;border-top:1px solid #f0f1f5;word-break:break-all;}
    .uv-contact i{width:34px;height:34px;flex:0 0 34px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(234,122,154,.12);color:var(--bs-primary,#EA7A9A);}
    .uv-section-title{font-size:1rem;font-weight:600;display:flex;align-items:center;gap:.5rem;margin:0;}
    .uv-section-title i{color:var(--bs-primary,#EA7A9A);}
    .uv-item{padding:.85rem 0;border-bottom:1px dashed #e9ecef;height:100%;}
    .uv-label{font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;color:#8a8fa3;margin-bottom:.2rem;}
    .uv-value{font-weight:500;color:#3d4465;word-break:break-word;}
    .uv-empty{color:#b5b9c7;font-weight:400;font-style:italic;}
    .uv-password{font-family:monospace;letter-spacing:.08em;}
    .uv-eye{cursor:pointer;color:#8a8fa3;margin-left:.5rem;}
</style>
@endpush

@php
    $na ='<span class="uv-empty">Not set</span>';
    $show =function($value) use($na){ return $value!==null && $value!=='' ? e($value) : $na; };
    $accountTypes =array_filter([
        $user->admin ? 'Admin' : null,
        $user->customer ? 'Customer' : null,
        $user->business ? 'Business' : null,
        $user->subscriber ? 'Subscriber' : null,
    ]);
@endphp

<div class="row">
    <div class="col-xl-4 col-lg-5">
        <div class="card">
            <div class="uv-cover"></div>
            <div class="card-body text-center pt-0">
                <img src="{{asset($user->image())}}" class="uv-avatar" alt="{{$user->name}}" />
                <div class="uv-name">{{$user->name}}</div>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    @if($user->admin)
                        @if($user->permission)
                        <span class="badge badge-info">{{$user->permission->name}}</span>
                        @else
                        <span class="badge badge-danger">Un-athorize</span>
                        @endif
                    @endif
                    @if($user->status)
                    <span class="badge badge-success">Active</span>
                    @else
                    <span class="badge badge-danger">Inactive</span>
                    @endif
                </div>

                <ul class="uv-contact">
                    <li><i class="fa fa-envelope"></i><span>{!! $show($user->email) !!}</span></li>
                    <li><i class="fa fa-phone"></i><span>{!! $show($user->mobile) !!}</span></li>
                    <li><i class="fa fa-location-dot"></i><span>{!! $show(trim($user->fullAddress(),', -')) !!}</span></li>
                </ul>

                <div class="d-flex gap-2 mt-3">
                    <a href="{{$backUrl}}" class="btn btn-outline-secondary w-50"><i class="fa fa-arrow-left"></i> Back</a>
                    @if($editUrl)<a href="{{$editUrl}}" class="btn btn-primary w-50"><i class="fa fa-edit"></i> Edit</a>@endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7">
        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="uv-section-title"><i class="fa fa-user"></i> Personal Information</h4>
            </div>
            <div class="card-body pt-2">
                <div class="row">
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Full Name</div><div class="uv-value">{!! $show($user->name) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Gender</div><div class="uv-value">{!! $show($user->gender) !!}</div></div></div>
                    <div class="col-md-6">
                        <div class="uv-item">
                            <div class="uv-label">Email</div>
                            <div class="uv-value">
                                {!! $show($user->email) !!}
                                @if($user->email)
                                    @if($user->email_verified_at)
                                    <span class="badge badge-success ms-1">Verified</span>
                                    @else
                                    <span class="badge badge-warning ms-1">Not Verified</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Mobile</div><div class="uv-value">{!! $show($user->mobile) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Date of Birth</div><div class="uv-value">{!! $show($user->dob ? \Carbon\Carbon::parse($user->dob)->format('d M Y') : null) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Join Date</div><div class="uv-value">{!! $show($user->created_at ? $user->created_at->format('d M Y, h:i A') : null) !!}</div></div></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="uv-section-title"><i class="fa fa-map-location-dot"></i> Address</h4>
            </div>
            <div class="card-body pt-2">
                <div class="row">
                    <div class="col-md-12"><div class="uv-item"><div class="uv-label">Address Line</div><div class="uv-value">{!! $show($user->address_line1) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">City</div><div class="uv-value">{!! $show(optional($user->cityN)->name) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">District</div><div class="uv-value">{!! $show(optional($user->districtN)->name) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Division</div><div class="uv-value">{!! $show(optional($user->divitionN)->name) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Postal Code</div><div class="uv-value">{!! $show($user->postal_code) !!}</div></div></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="uv-section-title"><i class="fa fa-shield-halved"></i> Account</h4>
            </div>
            <div class="card-body pt-2">
                <div class="row">
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Account Type</div><div class="uv-value">{!! $show(implode(', ',$accountTypes)) !!}</div></div></div>
                    <div class="col-md-6">
                        <div class="uv-item">
                            <div class="uv-label">Status</div>
                            <div class="uv-value">{{$user->status?'Active':'Inactive'}}</div>
                        </div>
                    </div>
                    @if($isAdminPage)
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Role</div><div class="uv-value">{!! $show(optional($user->permission)->name) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Admin Since</div><div class="uv-value">{!! $show($user->addedby_at ? \Carbon\Carbon::parse($user->addedby_at)->format('d M Y, h:i A') : null) !!}</div></div></div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Added By</div><div class="uv-value">{!! $show(optional($user->addedBy)->name) !!}</div></div></div>
                    @endif
                    <div class="col-md-6">
                        <div class="uv-item">
                            <div class="uv-label">Social Login</div>
                            <div class="uv-value">
                                @forelse($user->identities as $identity)
                                <span class="badge badge-light text-dark me-1"><i class="fab fa-{{strtolower($identity->provider_name)=='twitter'?'x-twitter':strtolower($identity->provider_name)}}"></i> {{ucfirst($identity->provider_name)}}</span>
                                @empty
                                {!! $na !!}
                                @endforelse
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="uv-item">
                            <div class="uv-label">Password</div>
                            <div class="uv-value">
                                @if($user->password_show)
                                <span class="uv-password" data-password="{{$user->password_show}}">••••••••</span>
                                <i class="fa fa-eye-slash uv-eye" title="Show / Hide"></i>
                                @else
                                {!! $na !!}
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6"><div class="uv-item"><div class="uv-label">Last Updated</div><div class="uv-value">{!! $show($user->updated_at ? $user->updated_at->format('d M Y, h:i A') : null) !!}</div></div></div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('js')
<script type="text/javascript">
    $(document).on('click', '.uv-eye', function () {
        var $pass = $(this).siblings('.uv-password'), show = $(this).hasClass('fa-eye-slash');
        $pass.text(show ? $pass.data('password') : '••••••••');
        $(this).toggleClass('fa-eye-slash fa-eye');
    });
</script>
@endpush
