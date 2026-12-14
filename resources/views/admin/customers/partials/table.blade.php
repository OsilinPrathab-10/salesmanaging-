@forelse($customers as $customer)
    <tr>
        <td>{{ $customer->created_at->format('Y-m-d') }}</td>
        <td>
            <div class="d-flex align-items-center">
                @if($customer->lead && $customer->lead->source_icon)
                    <img src="{{ $customer->lead->source_icon }}" alt="source" class="img-fluid me-2"
                        style="width: 20px; height: 20px;">
                @endif
                <div>
                    <h6 class="mb-0">{{ $customer->name }}</h6>
                    <small class="text-muted">{{ $customer->phone }}</small>
                </div>
            </div>
        </td>
        <td>{{ $customer->product->name ?? 'N/A' }}</td>
        <td>{{ $customer->city ?? '-' }} / {{ $customer->state ?? '-' }}</td>
        <td>{{ $customer->assignedUser->name ?? 'Unassigned' }}</td>
        <td>
            @if($customer->is_active)
                <span class="badge badge-success">Active</span>
            @else
                <span class="badge badge-danger">Inactive</span>
            @endif
        </td>
        <td>
            <button class="tc-action btn btn-info btn-xs btn-view-customer" type="button" data-id="{{ $customer->id }}"
                data-url="{{ route('admin.customers.show', $customer->id) }}" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center">No customers found.</td>
    </tr>
@endforelse