<div class="dropdown d-inline-block">
    <button type="button" class="btn btn-sm btn-alt-secondary dropdown-toggle" id="driverActions{{ $driver->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        Actions
    </button>
    <div class="dropdown-menu dropdown-menu-end fs-sm py-1" aria-labelledby="driverActions{{ $driver->id }}">
        <a class="dropdown-item py-1" href="{{ route('drivers.show', $driver->id) }}">
            <i class="fa fa-eye text-info me-2"></i> View Details
        </a>

        @can('edit-driver')
            <a class="dropdown-item py-1" href="{{ route('drivers.edit', $driver->id) }}">
                <i class="fa fa-pencil-alt text-warning me-2"></i> Edit Driver
            </a>
        @endcan

        @can('delete-driver')
            <div class="dropdown-divider my-1"></div>
            <form action="{{ route('drivers.destroy', $driver->id) }}"
                  method="POST"
                  onsubmit="return confirm('Are you sure you want to delete driver {{ addslashes($driver->name) }} (HR ID: {{ $driver->hr_id }})? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="dropdown-item text-danger py-1">
                    <i class="fa fa-trash-alt me-2"></i> Delete Driver
                </button>
            </form>
        @endcan
    </div>
</div>
