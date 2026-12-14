<div class="modal-header">
    <h5 class="modal-title">Lead Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <div class="row">
        <!-- Contact Information -->
        <div class="col-md-6 mb-4">
            <h6 class="border-bottom pb-2"><i class="fa fa-user"></i> Contact Information</h6>
            <table class="table table-sm">
                <tr>
                    <th width="40%">Full Name:</th>
                    <td>{{ $lead->full_name }}</td>
                </tr>
                <tr>
                    <th>Phone:</th>
                    <td><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a></td>
                </tr>
                <tr>
                    <th>Email:</th>
                    <td>
                        @if($lead->email)
                            <a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <!-- Lead Status -->
        <div class="col-md-6 mb-4">
            <h6 class="border-bottom pb-2"><i class="fa fa-info-circle"></i> Lead Status</h6>
            <table class="table table-sm">
                <tr>
                    <th width="40%">Status:</th>
                    <td>
                        <span class="badge"
                            style="background-color: {{ $lead->status?->color ?? '#6c757d' }}">{{ $lead->status?->name ?? 'Unknown' }}</span>
                        @if($lead->subStatus)
                            <i class="fa fa-angle-right mx-1 text-muted"></i>
                            <span class="badge"
                                style="background-color: {{ $lead->subStatus->color ?? '#6c757d' }}">{{ $lead->subStatus->name }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Priority:</th>
                    <td><span
                            class="badge badge-{{ $lead->priority == 'high' ? 'danger' : ($lead->priority == 'medium' ? 'warning' : 'success') }}">{{ ucfirst($lead->priority) }}</span>
                    </td>
                </tr>
                <tr>
                    <th>Assigned To:</th>
                    <td>{{ $lead->assignedUser->name ?? 'Unassigned' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="row">
        <!-- Source & Campaign Information -->
        <div class="col-md-6 mb-4">
            <h6 class="border-bottom pb-2"><i class="fa fa-share-alt"></i> Source & Campaign Information</h6>
            <table class="table table-sm">
                <tr>
                    <th width="40%">Platform:</th>
                    <td><span class="badge badge-light-primary">{{ ucfirst($lead->source_platform) }}</span></td>
                </tr>
                <tr>
                    <th>Campaign:</th>
                    <td>{{ $lead->campaign_name ?? 'N/A' }}</td>
                </tr>
                @if($lead->utm_source)
                    <tr>
                        <th>UTM Source:</th>
                        <td>{{ $lead->utm_source }}</td>
                    </tr>
                @endif
                @if($lead->utm_medium)
                    <tr>
                        <th>UTM Medium:</th>
                        <td>{{ $lead->utm_medium }}</td>
                    </tr>
                @endif
                @if($lead->utm_campaign)
                    <tr>
                        <th>UTM Campaign:</th>
                        <td>{{ $lead->utm_campaign }}</td>
                    </tr>
                @endif
                @if($lead->utm_content)
                    <tr>
                        <th>UTM Content:</th>
                        <td>{{ $lead->utm_content }}</td>
                    </tr>
                @endif
                @if($lead->fbclid)
                    <tr>
                        <th>FBCLID:</th>
                        <td><code class="user-select-all">{{ $lead->fbclid }}</code></td>
                    </tr>
                @endif
            </table>
        </div>

        <!-- Location & Network Info -->
        <div class="col-md-6 mb-4">
            <h6 class="border-bottom pb-2"><i class="fa fa-map-marker"></i> Location & Network Info</h6>
            <table class="table table-sm">
                @if($lead->location)
                    <tr>
                        <th width="40%">Location:</th>
                        <td>{{ $lead->location }}</td>
                    </tr>
                @endif
                <tr>
                    <th width="40%">City:</th>
                    <td>{{ $lead->city ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>State:</th>
                    <td>{{ $lead->state ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>Country:</th>
                    <td>{{ $lead->country ?? 'N/A' }}</td>
                </tr>
                @if($lead->ip_address)
                    <tr>
                        <th>IP Address:</th>
                        <td><code>{{ $lead->ip_address }}</code></td>
                    </tr>
                @endif
                @if($lead->device_type)
                    <tr>
                        <th>Device / User Agent:</th>
                        <td>{{ $lead->device_type }}</td>
                    </tr>
                @endif
                @if($lead->language)
                    <tr>
                        <th>Language:</th>
                        <td>{{ $lead->language }}</td>
                    </tr>
                @endif
            </table>
        </div>
    </div>

    <!-- Additional Information -->
    <div class="row">
        <div class="col-12 mb-3">
            <h6 class="border-bottom pb-2"><i class="fa fa-file-text"></i> Additional Information</h6>
            <table class="table table-sm">
                @if($lead->interested_product)
                    <tr>
                        <th width="20%">Interested In:</th>
                        <td>{{ $lead->interested_product }}</td>
                    </tr>
                @endif
                @if($lead->notes)
                    <tr>
                        <th>Notes:</th>
                        <td>{{ $lead->notes }}</td>
                    </tr>
                @endif
                @if($lead->description)
                    <tr>
                        <th>Company Notes:</th>
                        <td>{{ $lead->description }}</td>
                    </tr>
                @endif
                <tr>
                    <th>Created:</th>
                    <td>{{ $lead->created_at->format('d M Y, h:i A') }} ({{ $lead->created_at->diffForHumans() }})</td>
                </tr>
                <tr>
                    <th>Last Updated:</th>
                    <td>{{ $lead->updated_at->format('d M Y, h:i A') }}</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Call Recordings & Attachments -->
    @if($lead->relationLoaded('attachments'))
        @php
            $recordings = $lead->attachments->where('attachment_type', 'call_recording');
            $otherAttachments = $lead->attachments->where('attachment_type', '!=', 'call_recording');
        @endphp

        @if($recordings->count() > 0)
            <div class="row mb-4">
                <div class="col-12">
                    <h6 class="border-bottom pb-2"><i class="fa fa-phone"></i> Call Recordings ({{ $recordings->count() }})</h6>
                    <div class="recordings-list">
                        @foreach($recordings as $recording)
                            <div class="card mb-2">
                                <div class="card-body p-2">
                                        <div class="w-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0" style="font-size: 14px;">{{ $recording->title }}</h6>
                                                <small class="text-muted">
                                                    {{ $recording->created_at->format('d M, h:i A') }}
                                                    @if($recording->file_size) | {{ $recording->formatted_file_size }} @endif
                                                </small>
                                            </div>
                                            @php
                                                $audioUrl = $recording->url ?: ($recording->file_path ? Storage::disk('public')->url($recording->file_path) : null);
                                            @endphp
                                            @if($audioUrl)
                                                <audio controls class="w-100" style="height: 30px;">
                                                    <source src="{{ $audioUrl }}" type="audio/mpeg">
                                                    Your browser does not support the audio element.
                                                </audio>
                                            @else
                                                <span class="text-muted small">Recording file not available</span>
                                            @endif
                                        </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    @endif

    <!-- Call Records -->
    @if($lead->relationLoaded('callLogs') && $lead->callLogs->count() > 0)
        <div class="row mb-4">
            <div class="col-12">
                <h6 class="border-bottom pb-2"><i class="fa fa-phone"></i> Call Records ({{ $lead->call_logs_count }})</h6>
                <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Dur.</th>
                                <th>Status</th>
                                <th>Rec</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lead->callLogs->sortByDesc('called_at') as $call)
                                <tr>
                                    <td>{{ $call->called_at->format('d M, h:i A') }}</td>
                                    <td>{{ ucfirst($call->call_type) }}</td>
                                    <td>
                                        @if($call->duration)
                                            {{ floor($call->duration / 60) }}m
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-light-{{ $call->status == 'completed' ? 'success' : 'warning' }}">
                                            {{ ucfirst($call->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($call->recording_url)
                                            <div class="d-flex align-items-center gap-2">
                                                <audio controls preload="none" style="height: 25px; width: 120px;">
                                                    <source src="{{ Storage::disk('public')->url($call->recording_url) }}" type="audio/mpeg">
                                                </audio>
                                                <a href="{{ Storage::disk('public')->url($call->recording_url) }}" target="_blank" class="text-primary btn btn-xs btn-light" title="Open in new tab">
                                                    <i class="fa fa-external-link"></i>
                                                </a>
                                            </div>
                                        @else
                                            <span class="text-muted small">No recording</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Activity Timeline -->
    @if($lead->follow_ups_count > 0)
        <div class="row">
            <div class="col-12">
                <h6 class="border-bottom pb-2"><i class="fa fa-history"></i> Recent Follow-ups</h6>
                <div class="timeline-container" style="max-height: 200px; overflow-y: auto;">
                    @foreach($lead->followUps->take(5) as $followUp)
                        <div class="d-flex mb-2">
                            <div class="me-2">
                                <i class="fa fa-circle text-primary" style="font-size: 8px;"></i>
                            </div>
                            <div>
                                <small class="text-muted">{{ $followUp->created_at->format('d M Y') }}</small>
                                <p class="mb-0">{{ $followUp->notes }}</p>
                                @if($followUp->scheduled_at)
                                    <small class="text-info d-block mt-1" style="font-size: 0.85em;"><i class="fa fa-clock-o"></i> Next Schedule: {{ \Carbon\Carbon::parse($followUp->scheduled_at)->format('d M Y, h:i A') }}</small>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    @can('leads.edit')
    <button type="button" class="tc-action btn btn-warning"
        onclick="editLead({{ $lead->id }}); $('#leadModal').modal('hide'); setTimeout(() => $('#leadModal').modal('show'), 300);" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
    @endcan
</div>