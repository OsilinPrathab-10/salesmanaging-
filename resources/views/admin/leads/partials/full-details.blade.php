<div id="full-lead-detail-content">
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6"><h3>Lead Details</h3></div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.leads.index') }}">Leads</a></li>
                        <li class="breadcrumb-item active">Lead Details</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">

                    {{-- ══ CARD HEADER: Name + Badge + Actions ══ --}}
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="mb-0">{{ $lead->full_name }}</h5>
                                <span class="badge" style="background-color:{{ $lead->status?->color ?? '#6c757d' }};font-size:.8em;">
                                    {{ $lead->status?->name ?? 'Unknown' }}
                                </span>
                                @if(($lead->reentry_count ?? 0) > 0)
                                    <span class="badge" style="background:#fd7e14;font-size:.78em;"
                                          title="Re-entered {{ $lead->reentry_count }} time(s)">
                                        <i class="fa fa-refresh"></i> Re-entry &times;{{ $lead->reentry_count }}
                                    </span>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                @if(request()->ajax())
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="closeLeadDetail()">
                                        <i class="fa fa-arrow-left"></i> Back
                                    </button>
                                @else
                                    <a href="{{ route('admin.leads.index') }}" class="btn btn-secondary btn-sm">
                                        <i class="fa fa-arrow-left"></i> Back
                                    </a>
                                @endif
                                @can('leads.edit')
                                <button type="button" class="tc-action btn btn-warning btn-sm" onclick="editLead({{ $lead->id }})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                @endcan
                                <button type="button"
                                    class="btn btn-{{ $lead->is_proper ? 'primary' : 'outline-primary' }} btn-sm"
                                    onclick="toggleProperLead({{ $lead->id }})">
                                    <i class="fa fa-{{ $lead->is_proper ? 'check-circle' : 'circle-o' }}"></i>
                                    {{ $lead->is_proper ? 'Proper Lead' : 'Mark Proper' }}
                                </button>
                                <button type="button" class="btn btn-info btn-sm" onclick="reassignLead({{ $lead->id }})">
                                    <i class="fa fa-exchange"></i> Reassign
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" onclick="reportLead({{ $lead->id }})">
                                    <i class="fa fa-flag"></i> Report
                                </button>
                                <button type="button" class="btn btn-warning btn-sm" onclick="blockLead({{ $lead->id }})">
                                    <i class="fa fa-ban"></i> Block
                                </button>
                                @can('leads.delete')
                                    <button type="button" class="tc-action btn btn-danger btn-sm" onclick="deleteLead({{ $lead->id }})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                @endcan
                            </div>
                        </div>

                        {{-- Pre-compute re-entries so tab badge and tab pane share the same collection --}}
                        @php
                            $reentryAssignments = $lead->assignments
                                ->filter(fn($a) => str_contains(strtolower($a->reason ?? ''), 're-entry'))
                                ->sortBy('created_at')
                                ->values();
                        @endphp

                        {{-- ══ TAB NAV ══ --}}
                        <ul class="nav nav-tabs border-tab mt-3" id="leadDetailTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" data-bs-toggle="tab"
                                        data-bs-target="#tab-info" type="button" role="tab">
                                    <i class="fa fa-user me-1"></i> Lead Info
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="tab"
                                        data-bs-target="#tab-reentries" type="button" role="tab">
                                    <i class="fa fa-refresh me-1"></i> Re-Entries
                                    @if($reentryAssignments->count() > 0)
                                        <span class="badge ms-1" style="background:#fd7e14;font-size:.72em;">
                                            {{ $reentryAssignments->count() }}
                                        </span>
                                    @endif
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="tab"
                                        data-bs-target="#tab-calls" type="button" role="tab">
                                    <i class="fa fa-phone me-1"></i> Call Records
                                    @if($lead->call_logs_count > 0)
                                        <span class="badge badge-light-primary ms-1" style="font-size:.72em;">
                                            {{ $lead->call_logs_count }}
                                        </span>
                                    @endif
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="tab"
                                        data-bs-target="#tab-timeline" type="button" role="tab">
                                    <i class="fa fa-history me-1"></i> Full Interaction Timeline
                                </button>
                            </li>
                        </ul>
                    </div>{{-- /card-header --}}

                    <div class="card-body">
                        <div class="tab-content" id="leadDetailTabsContent">

                            {{-- ══════════════════════════════════════════════ --}}
                            {{--  TAB 1 — LEAD INFO                            --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            <div class="tab-pane fade show active" id="tab-info" role="tabpanel">

                                <div class="row">
                                    {{-- Contact --}}
                                    <div class="col-md-6 mb-4">
                                        <h6 class="border-bottom pb-2"><i class="fa fa-user"></i> Contact Information</h6>
                                        <table class="table table-sm">
                                            <tr><th width="40%">Full Name:</th><td>{{ $lead->full_name }}</td></tr>
                                            <tr><th>Phone:</th><td><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a></td></tr>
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
                                    {{-- Status --}}
                                    <div class="col-md-6 mb-4">
                                        <h6 class="border-bottom pb-2"><i class="fa fa-info-circle"></i> Lead Status</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="40%">Status:</th>
                                                <td>
                                                    <span class="badge" style="background-color:{{ $lead->status?->color ?? '#6c757d' }}">
                                                        {{ $lead->status?->name ?? 'Unknown' }}
                                                    </span>
                                                    @if($lead->subStatus)
                                                        <i class="fa fa-angle-right mx-1 text-muted"></i>
                                                        <span class="badge" style="background-color:{{ $lead->subStatus->color ?? '#6c757d' }}">
                                                            {{ $lead->subStatus->name }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Priority:</th>
                                                <td>
                                                    <span class="badge badge-{{ $lead->priority == 'high' ? 'danger' : ($lead->priority == 'medium' ? 'warning' : 'success') }}">
                                                        {{ ucfirst($lead->priority) }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr><th>Assigned To:</th><td>{{ $lead->assignedUser->name ?? 'Unassigned' }}</td></tr>
                                            <tr>
                                                <th>Is Proper:</th>
                                                <td>
                                                    @if($lead->is_proper)
                                                        <span class="badge badge-success">Yes</span>
                                                    @else
                                                        <span class="badge badge-light">No</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                <div class="row">
                                    {{-- Source --}}
                                    <div class="col-md-6 mb-4">
                                        <h6 class="border-bottom pb-2"><i class="fa fa-share-alt"></i> Source &amp; Campaign Information</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <th width="40%">Platform:</th>
                                                <td><span class="badge badge-light-primary">{{ ucfirst($lead->source_platform) }}</span></td>
                                            </tr>
                                            <tr><th>Campaign:</th><td>{{ $lead->campaign_name ?? 'N/A' }}</td></tr>
                                            @if($lead->utm_source)<tr><th>UTM Source:</th><td>{{ $lead->utm_source }}</td></tr>@endif
                                            @if($lead->utm_medium)<tr><th>UTM Medium:</th><td>{{ $lead->utm_medium }}</td></tr>@endif
                                            @if($lead->utm_campaign)<tr><th>UTM Campaign:</th><td>{{ $lead->utm_campaign }}</td></tr>@endif
                                            @if($lead->utm_content)<tr><th>UTM Content:</th><td>{{ $lead->utm_content }}</td></tr>@endif
                                            @if($lead->fbclid)
                                                <tr><th>FBCLID:</th><td><code class="user-select-all">{{ $lead->fbclid }}</code></td></tr>
                                            @endif
                                        </table>
                                    </div>
                                    {{-- Location --}}
                                    <div class="col-md-6 mb-4">
                                        <h6 class="border-bottom pb-2"><i class="fa fa-map-marker"></i> Location &amp; Network Info</h6>
                                        <table class="table table-sm">
                                            @if($lead->location)<tr><th width="40%">Location:</th><td>{{ $lead->location }}</td></tr>@endif
                                            <tr><th width="40%">City:</th><td>{{ $lead->city ?? 'N/A' }}</td></tr>
                                            <tr><th>State:</th><td>{{ $lead->state ?? 'N/A' }}</td></tr>
                                            <tr><th>Country:</th><td>{{ $lead->country ?? 'N/A' }}</td></tr>
                                            @if($lead->ip_address)<tr><th>IP Address:</th><td><code>{{ $lead->ip_address }}</code></td></tr>@endif
                                            @if($lead->device_type)<tr><th>Device / User Agent:</th><td>{{ $lead->device_type }}</td></tr>@endif
                                            @if($lead->language)<tr><th>Language:</th><td>{{ $lead->language }}</td></tr>@endif
                                        </table>
                                    </div>
                                </div>

                                {{-- Additional --}}
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <h6 class="border-bottom pb-2"><i class="fa fa-file-text"></i> Additional Information</h6>
                                        <table class="table table-sm">
                                            @if($lead->interested_product)
                                                <tr><th width="20%">Interested In:</th><td>{{ $lead->interested_product }}</td></tr>
                                            @endif
                                            @if($lead->notes)<tr><th>Notes:</th><td>{{ $lead->notes }}</td></tr>@endif
                                            @if($lead->description)<tr><th>Company Notes:</th><td>{{ $lead->description }}</td></tr>@endif
                                            <tr>
                                                <th>Created:</th>
                                                <td>{{ $lead->created_at->format('d M Y, h:i A') }}
                                                    <span class="text-muted">({{ $lead->created_at->diffForHumans() }})</span>
                                                </td>
                                            </tr>
                                            <tr><th>Last Updated:</th><td>{{ $lead->updated_at->format('d M Y, h:i A') }}</td></tr>
                                        </table>
                                    </div>
                                </div>

                                {{-- Additional Form Responses (Meta/WhatsApp) --}}
                                @if(!empty($lead->additional_data) && is_array($lead->additional_data))
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <h6 class="border-bottom pb-2">
                                            <i class="fa fa-list-alt text-primary me-1"></i> Form Responses & Additional Data
                                        </h6>
                                        <table class="table table-sm table-bordered">
                                            <tbody>
                                                @foreach($lead->additional_data as $key => $value)
                                                    @if($value !== null && $value !== '')
                                                    <tr>
                                                        <th width="35%" class="bg-light">{{ ucwords(str_replace(['_','-'],' ',$key)) }}</th>
                                                        <td>{{ $value }}</td>
                                                    </tr>
                                                    @endif
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @endif

                            </div>{{-- /tab-info --}}


                            {{-- ══════════════════════════════════════════════ --}}
                            {{--  TAB 2 — RE-ENTRIES                           --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            <div class="tab-pane fade" id="tab-reentries" role="tabpanel">

                                @if($reentryAssignments->count() === 0)
                                    <div class="text-center py-5 text-muted">
                                        <i class="fa fa-refresh fa-3x mb-3 d-block" style="opacity:.3;"></i>
                                        <p class="mb-1">No re-entries recorded for this lead.</p>
                                        <small>A re-entry occurs when the same phone number submits the form again.</small>
                                    </div>
                                @else
                                    <div class="d-flex align-items-center justify-content-between mb-3 pt-1">
                                        <h6 class="mb-0">
                                            <i class="fa fa-refresh me-1" style="color:#fd7e14;"></i>
                                            <strong>{{ $reentryAssignments->count() }}</strong>
                                            re-entr{{ $reentryAssignments->count() == 1 ? 'y' : 'ies' }} recorded
                                        </h6>
                                        <small class="text-muted">Same phone submitted the lead form again</small>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover border" id="reentry-history-table">
                                            <thead style="background:#fff3e0;">
                                                <tr>
                                                    <th class="ps-3" style="width:60px;">#</th>
                                                    <th>Date &amp; Time</th>
                                                    <th>Assigned To</th>
                                                    <th>Source Platform</th>
                                                    <th>Location</th>
                                                    <th>UTM Source</th>
                                                    <th>IP Address</th>
                                                    <th class="pe-3">Note</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($reentryAssignments as $idx => $ra)
                                                <tr style="border-left:3px solid #fd7e14;">
                                                    <td class="ps-3">
                                                        <span class="badge" style="background:#fd7e14;font-size:.82em;">#{{ $idx + 1 }}</span>
                                                    </td>
                                                    <td>
                                                        <strong>{{ $ra->created_at->format('d M Y') }}</strong><br>
                                                        <small class="text-muted">{{ $ra->created_at->format('h:i A') }}</small><br>
                                                        <small class="text-muted">{{ $ra->created_at->diffForHumans() }}</small>
                                                    </td>
                                                    <td>
                                                        @if($ra->toUser)
                                                            <span class="badge badge-light-primary" style="font-size:.82em;">
                                                                <i class="fa fa-user me-1"></i>{{ $ra->toUser->name }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-light-secondary" style="font-size:.8em;">
                                                            {{ ucfirst($lead->source_platform ?? '—') }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if($lead->city || $lead->state)
                                                            <small>{{ implode(', ', array_filter([$lead->city, $lead->state])) }}</small>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($lead->utm_source)
                                                            <code style="font-size:.78em;">{{ $lead->utm_source }}</code>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($lead->ip_address)
                                                            <code style="font-size:.78em;">{{ $lead->ip_address }}</code>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td class="pe-3">
                                                        @php
                                                            preg_match('/\(reentry #(\d+)\)/', $ra->reason ?? '', $m);
                                                            $reentryNum = $m[1] ?? ($idx + 1);
                                                        @endphp
                                                        <small class="text-muted">
                                                            Re-entry <strong>#{{ $reentryNum }}</strong> — same sales user retained
                                                            @if($ra->assignedByUser)
                                                                <br><span style="font-size:.85em;">By: {{ $ra->assignedByUser->name }}</span>
                                                            @endif
                                                        </small>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                            </div>{{-- /tab-reentries --}}


                            {{-- ══════════════════════════════════════════════ --}}
                            {{--  TAB 3 — CALL RECORDS                         --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            <div class="tab-pane fade" id="tab-calls" role="tabpanel">

                                @if($lead->call_logs_count === 0)
                                    <div class="text-center py-5 text-muted">
                                        <i class="fa fa-phone fa-3x mb-3 d-block" style="opacity:.3;"></i>
                                        <p>No call records found for this lead.</p>
                                    </div>
                                @else
                                    @php
                                        $sortedCalls    = $lead->callLogs->sortByDesc('called_at');
                                        $completedCount = $sortedCalls->where('status','completed')->count();
                                        $missedCount    = $sortedCalls->where('status','missed')->count();
                                        $outgoingCount  = $sortedCalls->where('call_type','outgoing')->count();
                                        $incomingCount  = $sortedCalls->where('call_type','incoming')->count();
                                    @endphp
                                    <div class="d-flex flex-wrap gap-2 mb-3 pt-1">
                                        <span class="badge badge-light-secondary" style="font-size:.85em;"><i class="fa fa-phone me-1"></i> Total: {{ $lead->call_logs_count }}</span>
                                        <span class="badge badge-light-success"   style="font-size:.85em;"><i class="fa fa-check-circle me-1"></i> Completed: {{ $completedCount }}</span>
                                        <span class="badge badge-light-danger"    style="font-size:.85em;"><i class="fa fa-times-circle me-1"></i> Missed: {{ $missedCount }}</span>
                                        <span class="badge badge-light-primary"   style="font-size:.85em;"><i class="fa fa-arrow-up me-1"></i> Outgoing: {{ $outgoingCount }}</span>
                                        <span class="badge badge-light-info"      style="font-size:.85em;"><i class="fa fa-arrow-down me-1"></i> Incoming: {{ $incomingCount }}</span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover border">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date &amp; Time</th>
                                                    <th>Type</th>
                                                    <th>Duration</th>
                                                    <th>Status</th>
                                                    <th>Recording</th>
                                                    <th>Agent</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($sortedCalls as $ci => $call)
                                                <tr>
                                                    <td><small class="text-muted">{{ $ci + 1 }}</small></td>
                                                    <td>
                                                        <strong>{{ $call->called_at->format('d M Y') }}</strong><br>
                                                        <small class="text-muted">{{ $call->called_at->format('h:i A') }}</small>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-light-{{ $call->call_type == 'outgoing' ? 'primary' : 'info' }}">
                                                            <i class="fa fa-arrow-{{ $call->call_type == 'outgoing' ? 'up' : 'down' }} me-1"></i>
                                                            {{ ucfirst($call->call_type) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if($call->duration)
                                                            <span class="text-{{ $call->duration > 60 ? 'success' : 'muted' }}">
                                                                {{ floor($call->duration / 60) }}m {{ $call->duration % 60 }}s
                                                            </span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-light-{{ $call->status == 'completed' ? 'success' : ($call->status == 'missed' ? 'danger' : 'warning') }}">
                                                            {{ ucfirst($call->status) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if($call->recording_url)
                                                            <audio controls preload="none" style="height:28px;width:140px;">
                                                                <source src="{{ asset('storage/' . $call->recording_url) }}" type="audio/mpeg">
                                                            </audio>
                                                        @else
                                                            <small class="text-muted">No recording</small>
                                                        @endif
                                                    </td>
                                                    <td><small>{{ $call->user->name ?? 'N/A' }}</small></td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                            </div>{{-- /tab-calls --}}


                            {{-- ══════════════════════════════════════════════ --}}
                            {{--  TAB 4 — FULL INTERACTION TIMELINE            --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            <div class="tab-pane fade" id="tab-timeline" role="tabpanel">

                                <style>
                                .vt-wrap{position:relative;padding:10px 0;margin:0;list-style:none;}
                                .vt-wrap::before{content:'';position:absolute;top:0;bottom:0;left:50%;width:2px;background:#e9ecef;margin-left:-1px;}
                                .vt-item{position:relative;margin-bottom:28px;clear:both;}
                                .vt-item::before,.vt-item::after{content:" ";display:table;}
                                .vt-item::after{clear:both;}
                                .vt-icon{position:absolute;top:0;left:50%;width:38px;height:38px;line-height:38px;margin-left:-19px;border-radius:50%;text-align:center;color:#fff;z-index:10;box-shadow:0 0 0 4px #fff,inset 0 2px 0 rgba(0,0,0,.08),0 3px 0 4px rgba(0,0,0,.05);font-size:15px;}
                                .vt-content{position:relative;width:45%;padding:14px 16px;border-radius:6px;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.06);border:1px solid #f1f1f1;}
                                .vt-item.left  .vt-content{float:left;}
                                .vt-item.right .vt-content{float:right;}
                                .vt-item.left  .vt-content::before{content:'';position:absolute;top:14px;right:-10px;border-width:10px 0 10px 10px;border-style:solid;border-color:transparent transparent transparent #f1f1f1;}
                                .vt-item.left  .vt-content::after {content:'';position:absolute;top:15px;right:-9px; border-width:9px  0 9px  9px; border-style:solid;border-color:transparent transparent transparent #fff;}
                                .vt-item.right .vt-content::before{content:'';position:absolute;top:14px;left:-10px; border-width:10px 10px 10px 0;border-style:solid;border-color:transparent #f1f1f1 transparent transparent;}
                                .vt-item.right .vt-content::after {content:'';position:absolute;top:15px;left:-9px;  border-width:9px  9px  9px  0;border-style:solid;border-color:transparent #fff transparent transparent;}
                                .vt-content h6{margin:0 0 4px;font-weight:600;font-size:14px;}
                                .vt-content .vt-date{font-size:.82em;color:#888;margin-bottom:6px;display:flex;align-items:center;gap:4px;}
                                .vt-content p{margin-bottom:4px;font-size:.88em;color:#555;}
                                .vt-content .vt-user{font-size:.78em;padding:2px 7px;background:#f8f9fa;border:1px solid #ddd;border-radius:12px;display:inline-block;color:#666;}
                                @media(max-width:767px){
                                    .vt-wrap::before{left:28px;}.vt-icon{left:28px;}
                                    .vt-content{width:calc(100% - 64px);float:right!important;}
                                    .vt-item.left .vt-content::before,.vt-item.right .vt-content::before{left:-10px;right:auto;border-width:10px 10px 10px 0;border-color:transparent #f1f1f1 transparent transparent;}
                                    .vt-item.left .vt-content::after,.vt-item.right .vt-content::after{left:-9px;right:auto;border-width:9px 9px 9px 0;border-color:transparent #fff transparent transparent;}
                                }
                                </style>

                                @php
                                    $timelineEvents = collect();

                                    $timelineEvents->push((object)[
                                        'type'=>'created','date'=>$lead->created_at,
                                        'title'=>'Lead Created',
                                        'description'=>'Lead captured (Source: '.ucfirst($lead->source_platform ?? 'Unknown').')',
                                        'user'=>null,'icon'=>'fa-star','bgColor'=>'#28a745',
                                    ]);

                                    if($lead->follow_ups_count > 0){
                                        foreach($lead->followUps as $f){
                                            $timelineEvents->push((object)[
                                                'type'=>'follow_up','date'=>$f->created_at,'title'=>'Follow Up',
                                                'description'=>$f->notes,'scheduled_at'=>$f->scheduled_at,
                                                'user'=>$f->user?->name,'icon'=>'fa-comments-o','bgColor'=>'#007bff',
                                            ]);
                                        }
                                    }

                                    if($lead->call_logs_count > 0){
                                        foreach($lead->callLogs as $c){
                                            $dur = $c->duration ? (floor($c->duration/60).'m '.($c->duration%60).'s') : '';
                                            $timelineEvents->push((object)[
                                                'type'=>'call','date'=>$c->called_at ?? $c->created_at,
                                                'title'=>'Call ('.ucfirst($c->call_type ?? 'unknown').') — '.ucfirst($c->status ?? 'unknown'),
                                                'description'=>$dur ? 'Duration: '.$dur : 'No duration recorded',
                                                'user'=>$c->user?->name,'icon'=>'fa-phone',
                                                'bgColor'=>($c->status=='completed' ? '#20c997' : ($c->status=='missed' ? '#dc3545' : '#ffc107')),
                                            ]);
                                        }
                                    }

                                    if($lead->whatsapp_messages_count > 0){
                                        foreach($lead->whatsappMessages as $w){
                                            $timelineEvents->push((object)[
                                                'type'=>'whatsapp','date'=>$w->created_at,
                                                'title'=>'WhatsApp ('.ucfirst($w->type ?? 'outbound').') — '.ucfirst($w->status ?? 'unknown'),
                                                'description'=>\Illuminate\Support\Str::limit($w->message_text ?? '', 150),
                                                'user'=>$w->user?->name,'icon'=>'fa-whatsapp','bgColor'=>'#25d366',
                                            ]);
                                        }
                                    }

                                    if($lead->assignments_count > 0){
                                        foreach($lead->assignments as $a){
                                            $action = $a->fromUser ? 'Reassigned' : 'Assigned';
                                            $desc   = $a->fromUser
                                                ? "From {$a->fromUser->name} to {$a->toUser?->name}"
                                                : "Assigned to {$a->toUser?->name}";
                                            if($a->reason) $desc .= ' (Reason: '.$a->reason.')';
                                            $timelineEvents->push((object)[
                                                'type'=>'assignment','date'=>$a->created_at,'title'=>'Lead '.$action,
                                                'description'=>$desc,'user'=>$a->assignedByUser?->name,
                                                'icon'=>'fa-exchange','bgColor'=>'#fd7e14',
                                            ]);
                                        }
                                    }

                                    foreach($lead->auditLogs as $audit){
                                        if($audit->action === 'updated_lead'){
                                            $changes = $audit->changes;
                                            if(empty($changes)) continue;
                                            $descLines = []; $isStatusUpdate = false;
                                            foreach($changes as $key => $change){
                                                if($key === 'lead_status_id'){
                                                    $oldName = \App\Models\LeadStatus::find($change['old'])?->name ?? 'None';
                                                    $newName = \App\Models\LeadStatus::find($change['new'])?->name ?? 'None';
                                                    $descLines[] = "<strong>Status</strong> changed from <span class='badge badge-light-secondary'>{$oldName}</span> to <span class='badge badge-secondary'>{$newName}</span>";
                                                    $isStatusUpdate = true;
                                                } elseif(in_array($key, ['assigned_to','updated_at','id'])){
                                                    continue;
                                                } else {
                                                    $fieldName = ucwords(str_replace('_',' ',$key));
                                                    $oldVal = \Illuminate\Support\Str::limit((string)(is_array($change['old']) ? json_encode($change['old']) : $change['old']), 30);
                                                    $newVal = \Illuminate\Support\Str::limit((string)(is_array($change['new']) ? json_encode($change['new']) : $change['new']), 30);
                                                    if(empty($oldVal)) $oldVal = 'Empty'; if(empty($newVal)) $newVal = 'Empty';
                                                    $descLines[] = "<strong>{$fieldName}</strong>: {$oldVal} &rarr; {$newVal}";
                                                }
                                            }
                                            if(!empty($descLines)){
                                                $timelineEvents->push((object)[
                                                    'type'=>'audit_update','date'=>$audit->created_at,
                                                    'title'=>$isStatusUpdate ? 'Status Updated' : 'Lead Updated',
                                                    'description'=>implode('<br>',$descLines),
                                                    'user'=>$audit->user?->name,
                                                    'icon'=>$isStatusUpdate ? 'fa-tags' : 'fa-pencil',
                                                    'bgColor'=>$isStatusUpdate ? '#17a2b8' : '#6c757d',
                                                ]);
                                            }
                                        } elseif(!in_array($audit->action, ['reassigned_lead','created_lead'])){
                                            $timelineEvents->push((object)[
                                                'type'=>'audit_other','date'=>$audit->created_at,
                                                'title'=>ucwords(str_replace('_',' ',$audit->action)),
                                                'description'=>$audit->description ?? 'Action performed',
                                                'user'=>$audit->user?->name,'icon'=>'fa-info','bgColor'=>'#6c757d',
                                            ]);
                                        }
                                    }

                                    $sortedEvents = $timelineEvents->sortByDesc('date')->values();
                                @endphp

                                @if($sortedEvents->isEmpty())
                                    <div class="text-center py-5 text-muted">
                                        <i class="fa fa-history fa-3x mb-3 d-block" style="opacity:.3;"></i>
                                        <p>No timeline events yet.</p>
                                    </div>
                                @else
                                    <div class="pt-2" style="max-height:680px;overflow-y:auto;">
                                        <ul class="vt-wrap">
                                            @foreach($sortedEvents as $index => $event)
                                            <li class="vt-item {{ $index % 2 == 0 ? 'left' : 'right' }}">
                                                <div class="vt-icon" style="background-color:{{ $event->bgColor }};">
                                                    <i class="fa {{ $event->icon }}"></i>
                                                </div>
                                                <div class="vt-content">
                                                    <h6 style="color:{{ $event->bgColor }};">{{ $event->title }}</h6>
                                                    <div class="vt-date">
                                                        <i class="fa fa-calendar-o"></i>
                                                        {{ \Carbon\Carbon::parse($event->date)->format('d M Y, h:i A') }}
                                                    </div>
                                                    <p>{!! $event->description !!}</p>
                                                    @if(isset($event->scheduled_at) && $event->scheduled_at)
                                                        <p class="mb-0 text-info mt-1" style="font-size:.83em;">
                                                            <i class="fa fa-clock-o"></i>
                                                            Next: {{ \Carbon\Carbon::parse($event->scheduled_at)->format('d M Y, h:i A') }}
                                                        </p>
                                                    @endif
                                                    @if($event->user)
                                                        <div class="mt-2 text-end">
                                                            <span class="vt-user"><i class="fa fa-user me-1"></i>{{ $event->user }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                            </div>{{-- /tab-timeline --}}

                        </div>{{-- /tab-content --}}
                    </div>{{-- /card-body --}}
                </div>{{-- /card --}}
            </div>
        </div>
    </div>
</div>