@forelse($revenues as $revenue)
    <tr>
        <td>{{ $revenue->created_at->format('Y-m-d') }}</td>
        <td>
            <a href="{{ route('admin.leads.show', $revenue->lead_id) }}">
                {{ $revenue->lead->full_name ?? 'N/A' }}
            </a>
        </td>
        <td>{{ $revenue->product->name ?? 'N/A' }}</td>
        <td>{{ $revenue->submittedBy->name ?? 'N/A' }}</td>
        <td>₹{{ number_format($revenue->proposed_amount, 2) }}</td>
        <td>
            @if($revenue->final_amount)
                ₹{{ number_format($revenue->final_amount, 2) }}
            @else
                <span class="text-muted">-</span>
            @endif
        </td>
        <td>
            @if($revenue->status == 'approved')
                <span class="badge badge-success">Approved</span>
            @elseif($revenue->status == 'rejected')
                <span class="badge badge-danger">Rejected</span>
            @else
                <span class="badge badge-warning">Pending</span>
            @endif
        </td>
        <td>
            @if($revenue->status == 'pending')
                <button class="btn btn-primary btn-xs btn-approve" type="button" data-id="{{ $revenue->id }}"
                    data-amount="{{ $revenue->proposed_amount }}"
                    data-url="{{ route('admin.revenues.approve', $revenue->id) }}">
                    Approve/Modify
                </button>
                <button class="btn btn-danger btn-xs btn-reject" type="button" data-id="{{ $revenue->id }}"
                    data-url="{{ route('admin.revenues.reject', $revenue->id) }}">
                    Reject
                </button>
            @else
                <button class="btn btn-warning btn-xs btn-edit-revenue tc-action" type="button" data-id="{{ $revenue->id }}"
                    data-amount="{{ $revenue->final_amount }}" data-remarks="{{ $revenue->remarks }}"
                    data-url="{{ route('admin.revenues.update', $revenue->id) }}" data-action="edit" title="Edit revenue" aria-label="Edit revenue">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </button>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="text-center">No revenue records found.</td>
    </tr>
@endforelse