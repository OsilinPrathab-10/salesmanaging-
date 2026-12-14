<div class="table-responsive">
    <table class="table table-bordered">
        <tbody>
            <tr>
                <th width="30%">Name</th>
                <td>{{ $customer->name }}</td>
            </tr>
            <tr>
                <th>Email</th>
                <td>{{ $customer->email ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Phone</th>
                <td>{{ $customer->phone }}</td>
            </tr>
            <tr>
                <th>Location</th>
                <td>{{ $customer->city ?? '-' }}, {{ $customer->state ?? '-' }}</td>
            </tr>
            <tr>
                <th>Product</th>
                <td>{{ $customer->product->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Assigned To</th>
                <td>{{ $customer->assignedUser->name ?? 'Unassigned' }}</td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    @if($customer->is_active)
                        <span class="badge badge-success">Active</span>
                    @else
                        <span class="badge badge-danger">Inactive</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Joined Date</th>
                <td>{{ $customer->created_at->format('d M Y, h:i A') }}</td>
            </tr>
        </tbody>
    </table>
</div>

@if($customer->lead)
    <div class="mt-4">
        <h5>Origin Lead Details</h5>
        <table class="table table-bordered mt-2">
            <tbody>
                <tr>
                    <th width="30%">Lead Source</th>
                    <td>
                        @if($customer->lead->source_icon)
                            <img src="{{ $customer->lead->source_icon }}" alt="source" style="width: 20px; height: 20px;"
                                class="me-1">
                        @endif
                        {{ ucfirst($customer->lead->source_platform ?? 'N/A') }}
                    </td>
                </tr>
                <tr>
                    <th>Lead Created</th>
                    <td>{{ $customer->lead->created_at->format('d M Y') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
@endif