{{-- Custom fields of config/fields.php 'posts' group. Params: $post (Post), $title (optional) --}}
@php($cfFields = \App\Support\CustomFields::forPost($post->type))
@if($cfFields)
<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">{{$title ?? 'Extra Information'}}</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <div class="row">
                @foreach($cfFields as $cfKey => $cf)
                @php($cfName = 'meta['.$cfKey.']')
                @php($cfValue = $post->meta($cfKey))
                <div class="col-md-{{$cf['col']}} mb-3">
                    @if($cf['type']=='checkbox')
                    <div class="form-check mt-md-4">
                        <input type="checkbox" class="form-check-input" id="meta_{{$cfKey}}" name="{{$cfName}}" value="1" {{$cfValue?'checked':''}} {{$cf['required']?'required':''}}>
                        <label class="form-check-label" for="meta_{{$cfKey}}">{{$cf['label']}}</label>
                    </div>
                    @else
                    <label class="form-label" for="meta_{{$cfKey}}">{{$cf['label']}} @if($cf['required'])<span class="text-danger">*</span>@endif</label>
                    @if($cf['type']=='textarea')
                    <textarea class="form-control" id="meta_{{$cfKey}}" name="{{$cfName}}" rows="3" placeholder="{{$cf['placeholder'] ?? ''}}" data-maxlength="{{$cf['max'] ?? 5000}}" {{$cf['required']?'required':''}}>{{$cfValue}}</textarea>
                    @elseif($cf['type']=='file')
                    <input type="file" class="form-control" id="meta_{{$cfKey}}" name="{{$cfName}}" accept="{{isset($cf['mimes']) ? '.'.str_replace(',',',.',$cf['mimes']) : ''}}" />
                    @if($cfValue)
                    <div class="mt-1 small">
                        <a href="{{asset($cfValue)}}" target="_blank"><i class="fa fa-file"></i> {{basename($cfValue)}}</a>
                        <label class="ms-2 text-danger"><input type="checkbox" class="form-check-input" name="meta_remove[{{$cfKey}}]" value="1"> Remove</label>
                    </div>
                    @endif
                    @elseif($cf['type']=='select')
                    <select class="form-control" id="meta_{{$cfKey}}" name="{{$cfName}}" {{$cf['required']?'required':''}}>
                        <option value="">Select {{$cf['label']}}</option>
                        @foreach($cf['options'] ?? [] as $optValue => $optLabel)
                        <option value="{{$optValue}}" {{(string)$cfValue===(string)$optValue?'selected':''}}>{{$optLabel}}</option>
                        @endforeach
                    </select>
                    @else
                    <input type="{{$cf['type']}}" class="form-control" id="meta_{{$cfKey}}" name="{{$cfName}}" value="{{$cfValue}}"
                        placeholder="{{$cf['placeholder'] ?? ''}}"
                        @if($cf['type']=='number') step="any" @if(isset($cf['min'])) min="{{$cf['min']}}" @endif @if(isset($cf['max'])) max="{{$cf['max']}}" @endif
                        @elseif(in_array($cf['type'],['text','tel'])) data-maxlength="{{$cf['max'] ?? 250}}"
                        @endif
                        {{$cf['required']?'required':''}} />
                    @endif
                    @endif
                    @if(!empty($cf['help']))<small class="text-muted">{{$cf['help']}}</small>@endif
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif
