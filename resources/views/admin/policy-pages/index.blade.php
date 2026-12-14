@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Policy Pages</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Settings</li>
                        <li class="breadcrumb-item active">Policy Pages</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>Policy Pages Management</h5>
                            <span class="badge badge-info f-12">For Facebook App Compliance</span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i data-feather="check-circle" style="width: 16px; height: 16px;"></i> {{ session('success') }}
                                <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th width="25%">Title</th>
                                        <th width="20%">Slug</th>
                                        <th width="10%">Status</th>
                                        <th width="20%">Last Updated</th>
                                        <th width="15%">Updated By</th>
                                        <th width="10%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pages as $page)
                                        <tr>
                                            <td class="f-14"><strong>{{ $page->title }}</strong></td>
                                            <td class="f-12"><code class="text-primary">{{ $page->slug }}</code></td>
                                            <td>
                                                @if($page->is_active)
                                                    <span class="badge badge-success">Active</span>
                                                @else
                                                    <span class="badge badge-secondary">Inactive</span>
                                                @endif
                                            </td>
                                            <td class="f-12 text-muted">
                                                <i class="fa fa-clock-o"></i>
                                                {{ $page->updated_at->format('M d, Y') }}<br>
                                                <small>{{ $page->updated_at->format('h:i A') }}</small>
                                            </td>
                                            <td class="f-12">
                                                <i class="fa fa-user"></i>
                                                {{ $page->updatedBy->name ?? 'System' }}
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="{{ route('admin.policy-pages.edit', $page->slug) }}"
                                                        class="tc-action btn btn-warning btn-sm" title="Edit Page" aria-label="Edit Page" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                                    <a href="/{{ $page->slug }}" target="_blank" class="tc-action btn btn-info btn-sm"
                                                        title="View Public Page" aria-label="View Public Page" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Facebook URLs Card -->
                <div class="card mt-3">
                    <div class="card-header pb-0">
                        <h5 class="f-16"><i data-feather="link" style="width: 16px; height: 16px;"></i> Facebook App URLs
                        </h5>
                        <p class="f-12 mt-1 text-muted">Use these URLs in your Facebook App Settings</p>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="text-primary f-14">Privacy Policy URL</strong>
                                        <p class="mb-0 text-muted f-12">{{ url('/privacy-policy') }}</p>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary copy-url f-12"
                                            data-url="{{ url('/privacy-policy') }}">
                                            <i data-feather="copy" style="width: 12px; height: 12px;"></i> Copy
                                        </button>
                                        <a href="{{ url('/privacy-policy') }}" target="_blank"
                                            class="btn btn-sm btn-outline-info f-12">
                                            <i data-feather="external-link" style="width: 12px; height: 12px;"></i> Open
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="text-primary f-14">Terms & Conditions URL</strong>
                                        <p class="mb-0 text-muted f-12">{{ url('/terms-and-conditions') }}</p>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary copy-url f-12"
                                            data-url="{{ url('/terms-and-conditions') }}">
                                            <i data-feather="copy" style="width: 12px; height: 12px;"></i> Copy
                                        </button>
                                        <a href="{{ url('/terms-and-conditions') }}" target="_blank"
                                            class="btn btn-sm btn-outline-info f-12">
                                            <i data-feather="external-link" style="width: 12px; height: 12px;"></i> Open
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="text-primary f-14">Data Deletion URL</strong>
                                        <p class="mb-0 text-muted f-12">{{ url('/data-deletion') }}</p>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary copy-url f-12"
                                            data-url="{{ url('/data-deletion') }}">
                                            <i data-feather="copy" style="width: 12px; height: 12px;"></i> Copy
                                        </button>
                                        <a href="{{ url('/data-deletion') }}" target="_blank"
                                            class="btn btn-sm btn-outline-info f-12">
                                            <i data-feather="external-link" style="width: 12px; height: 12px;"></i> Open
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Copy URL to clipboard
        document.querySelectorAll('.copy-url').forEach(button => {
            button.addEventListener('click', function () {
                const url = this.getAttribute('data-url');
                navigator.clipboard.writeText(url).then(() => {
                    // Show success message
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i data-feather="check" style="width: 12px; height: 12px;"></i> Copied!';
                    feather.replace();

                    setTimeout(() => {
                        this.innerHTML = originalText;
                        feather.replace();
                    }, 2000);
                });
            });
        });
    </script>
@endpush