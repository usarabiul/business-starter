@foreach($medies as $media)
@php($mUrl = asset($media->file_url))
@php($mSize = $media->file_size >= 1048576 ? round($media->file_size / 1048576, 1).' MB' : max(1, round($media->file_size / 1024)).' KB')
<li>
    <div class="mediaImagediv" data-bs-toggle="modal"  data-bs-target="#default{{$media->id}}">
        <img src="{{asset($media->image())}}" />
    </div>

    <div style="top: 0; position: absolute;">
        <input type="checkbox" name="mediaid[]" value="{{$media->id}}" />
    </div>

    @can('medies.add')
    <div style="top: 0; right: 0; position: absolute; background: #ffffff; padding: 2px 5px;">
        <a href="{{route('admin.mediesEdit',$media->id)}}" target="_blank"> <i class="fa fa-edit"></i></a>
    </div>
    @endcan

    <!-- Modal -->
    <div class="modal fade text-left md-modal" id="default{{$media->id}}" tabindex="-1" role="dialog" >
       <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    	 <div class="modal-content">
    	   <div class="modal-header">
    		 <h4 class="modal-title"><i class="fa fa-file-image"></i> File Details</h4>
    		 <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    	   </div>
    	   <div class="modal-body">
    	   	    <div class="row g-4">
    	   	        <div class="col-md-5">
    	   	            <div class="md-preview">
    	   	                <img src="{{asset($media->image())}}" alt="{{$media->alt_text}}">
    	   	            </div>
    	   	            <div class="md-chips">
    	   	                <span><i class="fa fa-file"></i> {{strtoupper($media->file_type ?: pathinfo($media->file_url, PATHINFO_EXTENSION))}}</span>
    	   	                <span><i class="fa fa-database"></i> {{$mSize}}</span>
    	   	            </div>
    	   	        </div>
    	   	        <div class="col-md-7">
    	   	            <label class="md-label">File URL</label>
    	   	            <div class="input-group input-group-sm mb-3">
    	   	                <input type="text" class="form-control md-url" value="{{$mUrl}}" readonly>
    	   	                <button type="button" class="btn btn-primary md-copy" data-copy="{{$mUrl}}" title="Copy URL">
    	   	                    <i class="fa fa-copy"></i> <span>Copy</span>
    	   	                </button>
    	   	            </div>

    	   	            <dl class="md-info">
    	   	                <dt>File Name</dt><dd>{{$media->file_name ?: '—'}}</dd>
    	   	                <dt>Alt Tag</dt><dd>{{$media->alt_text ?: '—'}}</dd>
    	   	                <dt>Caption</dt><dd>{{$media->caption ?: '—'}}</dd>
    	   	                <dt>Description</dt><dd>{!! $media->description ?: '—' !!}</dd>
    	   	                <dt>Author</dt><dd>{{$media->user?$media->user->name:'No Author'}}</dd>
    	   	            </dl>
    	   	        </div>
    	   	    </div>
    	   </div>
    	   <div class="modal-footer">
    	       <a href="{{$mUrl}}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fa fa-external-link-alt"></i> Open</a>
    	       @can('medies.add')<a href="{{route('admin.mediesEdit',$media->id)}}" target="_blank" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i> Edit</a>@endcan
    	   </div>
    	 </div>
       </div>
     </div>
    
</li>
@endforeach
