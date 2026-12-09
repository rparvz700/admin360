<div class="btn-group btn-group-sm" role="group" aria-label="Asset actions">
    <a href="{{ route('assets.show', $asset->id) }}" class="btn btn-alt-info" title="View" aria-label="View asset">
        <i class="fa fa-eye"></i>
    </a>
    @can('edit-asset')
        <a href="{{ route('assets.edit', $asset->id) }}" class="btn btn-alt-warning" title="Edit" aria-label="Edit asset">
            <i class="fa fa-pencil-alt"></i>
        </a>
    @endcan
    @can('delete-asset')
        <form action="{{ route('assets.destroy', $asset->id) }}" method="POST" class="d-inline-block"
            onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete asset ' . $asset->asset_tag . '?') }})">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-alt-danger rounded-0 rounded-end" title="Delete" aria-label="Delete asset">
                <i class="fa fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
