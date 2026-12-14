<div class="modal-header">
    <h5 class="modal-title">User Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body p-0">
    <div class="card mb-0 shadow-none border-0">
        <div class="card-body">
            <div class="d-flex align-items-center mb-4">
                <div class="flex-shrink-0">
                    @if($user->profile_image)
                        <img src="{{ url('storage/' . $user->profile_image) }}" class="rounded-circle" width="100"
                            height="100" style="object-fit: cover;">
                    @else
                        <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white text-uppercase"
                            style="width: 100px; height: 100px; font-size: 40px;">
                            {{ substr($user->name, 0, 1) }}
                        </div>
                    @endif
                </div>
                <div class="flex-grow-1 ms-3">
                    <h4 class="mb-1">{{ $user->name }}</h4>
                    <p class="text-muted mb-2">
                        @foreach($user->roles as $role)
                            <span class="badge badge-light-primary">{{ $role->name }}</span>
                        @endforeach
                    </p>
                    <div class="badge badge-{{ $user->is_active ? 'success' : 'danger' }}">
                        {{ $user->is_active ? 'Active Account' : 'Inactive Account' }}
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded shadow-sm h-100">
                        <h6 class="text-primary mb-3"><i class="fa fa-info-circle me-2"></i>Contact Information</h6>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><strong>Email:</strong> <span class="text-muted">{{ $user->email }}</span>
                            </li>
                            <li class="mb-2"><strong>Phone:</strong> <span
                                    class="text-muted">{{ $user->phone ?? 'N/A' }}</span></li>
                            <li><strong>Joined:</strong> <span
                                    class="text-muted">{{ $user->created_at->format('M d, Y') }}</span></li>
                        </ul>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded shadow-sm h-100">
                        <h6 class="text-primary mb-3"><i class="fa fa-language me-2"></i>Languages</h6>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><strong>Primary:</strong> <span
                                    class="badge badge-primary">{{ $user->primaryLanguage->name ?? 'None' }}</span></li>
                            <li class="mb-2"><strong>Secondary:</strong> <span
                                    class="badge badge-secondary">{{ $user->secondaryLanguage->name ?? 'None' }}</span>
                            </li>
                            <li><strong>Others:</strong> <span
                                    class="badge badge-light-secondary">{{ $user->otherLanguage->name ?? 'None' }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded shadow-sm h-100">
                        <h6 class="text-primary mb-3"><i class="fa fa-briefcase me-2"></i>Activity Overview</h6>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><strong>Assigned Leads:</strong> <span
                                    class="badge badge-info">{{ $user->assigned_leads_count ?? $user->assignedLeads()->count() }}</span>
                            </li>
                            <li><strong>Total Conversions:</strong> <span
                                    class="badge badge-success">{{ $user->conversions_count ?? $user->conversions()->count() }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded shadow-sm h-100">
                        <h6 class="text-primary mb-3"><i class="fa fa-users me-2"></i>Teams</h6>
                        <div class="d-flex flex-wrap gap-1">
                            @forelse($user->teams as $team)
                                <span class="badge badge-light">{{ $team->name }}</span>
                            @empty
                                <span class="text-muted italic">Not in any team</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    <button type="button" class="btn btn-primary tc-action" data-action="edit" title="Edit profile" aria-label="Edit profile" onclick="editUser({{ $user->id }})"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
</div>