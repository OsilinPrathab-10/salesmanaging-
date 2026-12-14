@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>WhatsApp Settings</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.whatsapp.index') }}">WhatsApp</a></li>
                        <li class="breadcrumb-item active">Settings</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">

                {{-- Gallabox Config Card --}}
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fa fa-cog me-2 text-primary"></i>Gallabox API Configuration
                            </h5>
                            <a href="{{ route('admin.whatsapp.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-arrow-left me-1"></i> Back
                            </a>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="alert alert-info">
                            <i class="fa fa-info-circle me-2"></i>
                            These settings are configured via the <code>.env</code> file on the server.
                            Contact your system administrator to update them.
                        </div>

                        <table class="table table-bordered table-sm">
                            <tbody>
                                <tr>
                                    <th width="200" class="bg-light">Service Enabled</th>
                                    <td>
                                        @if($gallaboxConfig['enabled'] ?? false)
                                            <span class="badge badge-success"><i class="fa fa-check me-1"></i>Enabled</span>
                                        @else
                                            <span class="badge badge-danger"><i class="fa fa-times me-1"></i>Disabled</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">Account ID</th>
                                    <td>
                                        @if($gallaboxConfig['account_id'] ?? null)
                                            <code>{{ $gallaboxConfig['account_id'] }}</code>
                                        @else
                                            <span class="text-danger"><i class="fa fa-exclamation-triangle me-1"></i>Not
                                                configured</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">Channel ID</th>
                                    <td>
                                        @if($gallaboxConfig['channel_id'] ?? null)
                                            <code>{{ $gallaboxConfig['channel_id'] }}</code>
                                        @else
                                            <span class="text-danger"><i class="fa fa-exclamation-triangle me-1"></i>Not
                                                configured</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">API Key</th>
                                    <td>
                                        @if($gallaboxConfig['api_key'] ?? null)
                                            <code>{{ substr($gallaboxConfig['api_key'], 0, 8) }}••••••••</code>
                                            <small class="text-muted ms-2">(masked)</small>
                                        @else
                                            <span class="text-danger"><i class="fa fa-exclamation-triangle me-1"></i>Not
                                                configured</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">API Secret</th>
                                    <td>
                                        @if($gallaboxConfig['api_secret'] ?? null)
                                            <code>{{ substr($gallaboxConfig['api_secret'], 0, 8) }}••••••••</code>
                                            <small class="text-muted ms-2">(masked)</small>
                                        @else
                                            <span class="text-danger"><i class="fa fa-exclamation-triangle me-1"></i>Not
                                                configured</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light">Base URL</th>
                                    <td>
                                        <code>{{ $gallaboxConfig['base_url'] ?? '—' }}</code>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="mt-3">
                            <h6 class="text-muted">.env Keys Reference</h6>
                            <pre class="bg-light p-3 rounded small"><code>GALLABOX_ENABLED=true
    GALLABOX_ACCOUNT_ID=your_account_id
    GALLABOX_CHANNEL_ID=your_channel_id
    GALLABOX_API_KEY=your_api_key
    GALLABOX_API_SECRET=your_api_secret
    GALLABOX_BASE_URL=https://api.gallabox.com/devapi</code></pre>
                        </div>

                    </div>
                </div>

                {{-- Quick Links --}}
                <div class="card">
                    <div class="card-header pb-0">
                        <h5 class="mb-0"><i class="fa fa-link me-2 text-info"></i>Quick Links</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.whatsapp.index') }}" class="btn btn-outline-primary btn-sm">
                                <i class="fa fa-robot me-1"></i> Automations
                            </a>
                            <a href="{{ route('admin.whatsapp.messages') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-history me-1"></i> Message History
                            </a>
                            <a href="{{ route('admin.whatsapp.analytics') }}" class="btn btn-outline-info btn-sm">
                                <i class="fa fa-line-chart me-1"></i> Analytics
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection