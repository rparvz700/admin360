<div class="dropdown d-inline-block">
    <button type="button" class="btn btn-sm btn-alt-secondary dropdown-toggle" id="vehicleActions{{ $vehicle->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        Actions
    </button>
    <div class="dropdown-menu dropdown-menu-end fs-sm py-1" aria-labelledby="vehicleActions{{ $vehicle->id }}">
        <a class="dropdown-item py-1" href="{{ route('vehicles.show', $vehicle->id) }}">
            <i class="fa fa-eye text-info me-2"></i> View Details
        </a>

        @can('edit-vehicle')
            <a class="dropdown-item py-1" href="{{ route('vehicles.edit', $vehicle->id) }}">
                <i class="fa fa-pencil-alt text-warning me-2"></i> Edit Vehicle
            </a>
        @endcan

        @can('delete-vehicle')
            <div class="dropdown-divider my-1"></div>
            <form action="{{ route('vehicles.destroy', $vehicle->id) }}"
                  method="POST"
                  onsubmit="return confirm('Are you sure you want to delete vehicle {{ addslashes($vehicle->registration_number) }}?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="dropdown-item text-danger py-1">
                    <i class="fa fa-trash-alt me-2"></i> Delete Vehicle
                </button>
            </form>
        @endcan
    </div>
</div>

