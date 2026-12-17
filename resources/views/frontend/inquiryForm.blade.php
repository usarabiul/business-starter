{{--
    Common inquiry / booking form (saved in inquiries table + mail to admin).
    @include('frontend.inquiryForm', ['formType' => 1, 'post' => $tour, 'title' => 'Book This Tour'])
    Params: formType (config fields.inquiry.types key, default 1 with a post, else 0), post (optional), title, button
--}}
@php($iqType = $formType ?? (isset($post) && $post ? 1 : 0))
@php($iqConfig = config('fields.inquiry.types.'.$iqType, config('fields.inquiry.types.0')))
@php($iqFields = \App\Support\CustomFields::forInquiry($iqType))
@php($iqId = 'inquiryForm'.$iqType.(isset($post) && $post ? $post->id : ''))
<div class="inquiry-box">
    @if(!empty($title))<h4 class="inquiry-title">{{$title}}</h4>@endif
    <form action="{{route('inquirySubmit')}}" method="post" class="inquiry-form" id="{{$iqId}}" novalidate>
        @csrf
        <input type="hidden" name="type" value="{{$iqType}}">
        @if(isset($post) && $post)<input type="hidden" name="src_id" value="{{$post->id}}">@endif
        {{-- honeypot: hidden from people, bots fill it --}}
        <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="row g-3">
            <div class="col-md-12">
                <input type="text" name="name" class="form-control" placeholder="Your Name *" value="{{old('name', auth()->user()->name ?? '')}}" required maxlength="200" aria-label="Your name">
            </div>
            <div class="col-md-6">
                <input type="email" name="email" class="form-control" placeholder="Email" value="{{old('email', auth()->user()->email ?? '')}}" maxlength="200" aria-label="Email">
            </div>
            <div class="col-md-6">
                <input type="tel" name="mobile" class="form-control" placeholder="Mobile Number" value="{{old('mobile', auth()->user()->mobile ?? '')}}" maxlength="30" aria-label="Mobile number">
            </div>
            @if(!(isset($post) && $post))
            <div class="col-md-12">
                <input type="text" name="subject" class="form-control" placeholder="Subject" value="{{old('subject')}}" maxlength="250" aria-label="Subject">
            </div>
            @endif

            @foreach($iqFields as $key => $f)
            @php($fName = 'fields['.$key.']')
            @php($fOld = old('fields.'.$key))
            <div class="col-md-{{$f['col']}}">
                @if($f['type']=='checkbox')
                <label class="form-check">
                    <input type="checkbox" class="form-check-input" name="{{$fName}}" value="1" {{$fOld?'checked':''}}>
                    <span class="form-check-label">{{$f['label']}}</span>
                </label>
                @else
                <label class="form-label small mb-1">{{$f['label']}} @if($f['required'])*@endif</label>
                @if($f['type']=='textarea')
                <textarea class="form-control" name="{{$fName}}" rows="3" placeholder="{{$f['placeholder'] ?? ''}}">{{$fOld}}</textarea>
                @elseif($f['type']=='select')
                <select class="form-select" name="{{$fName}}">
                    <option value="">Select</option>
                    @foreach($f['options'] ?? [] as $optValue => $optLabel)
                    <option value="{{$optValue}}" {{(string)$fOld===(string)$optValue?'selected':''}}>{{$optLabel}}</option>
                    @endforeach
                </select>
                @else
                <input type="{{$f['type']}}" class="form-control" name="{{$fName}}" value="{{$fOld}}" placeholder="{{$f['placeholder'] ?? ''}}"
                    @if($f['type']=='number') step="any" @if(isset($f['min'])) min="{{$f['min']}}" @endif @endif
                    @if($f['type']=='date' && !empty($f['future'])) min="{{date('Y-m-d')}}" @endif>
                @endif
                @endif
            </div>
            @endforeach

            <div class="col-md-12">
                <textarea name="message" rows="4" class="form-control" placeholder="Message{{!empty($iqConfig['message_required'])?' *':''}}" maxlength="5000" aria-label="Message">{{old('message')}}</textarea>
            </div>
            <div class="col-md-12">
                <button type="submit" class="btn btn-theme inquiry-submit">{{$button ?? 'Send Request'}} <i class="bi bi-send ms-1"></i></button>
            </div>
            <div class="col-md-12 inquiry-message"></div>
        </div>
    </form>
</div>

@once
@push('js')
<script>
    // ajax submit for every .inquiry-form (works without JS too: normal post + flash message)
    $(document).on('submit', 'form.inquiry-form', function (e) {
        e.preventDefault();
        var $form = $(this), $btn = $form.find('.inquiry-submit'), $msg = $form.find('.inquiry-message');
        if ($form.data('busy')) return;
        $form.data('busy', true);
        var btnHtml = $btn.html();
        $btn.prop('disabled', true).text('Sending...');
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').remove();
        $msg.empty();

        $.ajax({url: $form.attr('action'), type: 'POST', data: $form.serialize(), dataType: 'json', headers: {'X-Requested-With': 'XMLHttpRequest'}})
        .done(function (res) {
            $msg.html('<div class="alert alert-success mb-0">' + $('<span>').text(res.message).html() + '</div>');
            $form[0].reset();
        })
        .fail(function (xhr) {
            var res = xhr.responseJSON || {}, text = 'Something went wrong. Please try again.';
            if (xhr.status === 422 && res.errors) {
                text = 'Please check the highlighted fields.';
                $.each(res.errors, function (name, messages) {
                    var parts = name.split('.');
                    var field = parts.length > 1 ? parts[0] + '[' + parts.slice(1).join('][') + ']' : name;
                    var $field = $form.find('[name="' + field + '"]').first();
                    $field.addClass('is-invalid').after('<div class="invalid-feedback d-block">' + $('<span>').text(messages[0]).html() + '</div>');
                });
            } else if (xhr.status === 429) {
                text = 'Too many requests. Please wait a minute and try again.';
            } else if (xhr.status === 419) {
                text = 'Session expired. Please reload the page and try again.';
            }
            $msg.html('<div class="alert alert-danger mb-0">' + text + '</div>');
        })
        .always(function () {
            $form.data('busy', false);
            $btn.prop('disabled', false).html(btnHtml);
        });
    });
</script>
@endpush
@endonce
