<div class="col-xs-12">
    @if ($disk->expires_at > now())
        <div class="panel panel-info">
            <div class="panel-body text-info">
                dCache is connected through your Helmholtz AAI account. You need to re-authorize the connection <span title="{{$disk->expires_at}}">{{$disk->expires_at->diffForHumans()}}</span> to keep using this storage disk. BIIGLE will notify you in time.
            </div>
        </div>
    @else
        <p class="text-warning">
            Your Helmholtz AAI authorization for this storage disk has expired. Extend the storage disk to re-authorize it.
        </p>
    @endif
</div>
<div class="col-xs-12">
    <div class="form-group @error('pathPrefix') has-error @enderror">
        <label>Path Prefix (optional)</label>
        <input type="text" name="pathPrefix" class="form-control" value="{{old('pathPrefix', $disk->options['pathPrefix'] ?? '')}}" placeholder="/path/to/directory">
        @error('pathPrefix')
            <p class="help-block">{{$message}}</p>
        @else
            <p class="help-block">Optional path prefix to use for all file paths.</p>
        @enderror
    </div>
</div>
