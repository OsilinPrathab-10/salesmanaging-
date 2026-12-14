@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Edit Policy Page</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Settings</li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.policy-pages.index') }}">Policy Pages</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <form action="{{ route('admin.policy-pages.update', $page->slug) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row">
                <!-- Main Content -->
                <div class="col-xl-9">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5 class="f-16"><i data-feather="edit" style="width: 16px; height: 16px;"></i>
                                {{ $page->title }}</h5>
                            <p class="f-12 mt-1 text-muted">Edit page content and settings</p>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="title" class="form-label f-14">Page Title <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm @error('title') is-invalid @enderror"
                                    id="title" name="title" value="{{ old('title', $page->title) }}" required>
                                @error('title')
                                    <div class="invalid-feedback f-12">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="slug" class="form-label f-14">URL Slug</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i data-feather="link"
                                            style="width: 14px; height: 14px;"></i></span>
                                    <input type="text" class="form-control" id="slug" value="{{ $page->slug }}" readonly>
                                </div>
                                <small class="text-muted f-11">Public URL: <code
                                        class="text-primary f-11">{{ url('/' . $page->slug) }}</code></small>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label f-14">Page Content <span
                                        class="text-danger">*</span></label>
                                <textarea id="content" name="content"
                                    class="form-control @error('content') is-invalid @enderror">{{ old('content', $page->content) }}</textarea>
                                @error('content')
                                    <div class="invalid-feedback f-12">{{ $message }}</div>
                                @enderror
                                <small class="text-muted f-11">Use the editor toolbar to format your content</small>
                            </div>

                            <div class="mb-3">
                                <label for="meta_description" class="form-label f-14">Meta Description (SEO)</label>
                                <textarea
                                    class="form-control form-control-sm @error('meta_description') is-invalid @enderror"
                                    id="meta_description" name="meta_description" rows="2"
                                    maxlength="500">{{ old('meta_description', $page->meta_description) }}</textarea>
                                <small class="text-muted f-11">
                                    <i data-feather="info" style="width: 12px; height: 12px;"></i> Recommended: 150-160
                                    characters for optimal SEO
                                </small>
                                @error('meta_description')
                                    <div class="invalid-feedback f-12">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                                    name="is_active" value="1" {{ old('is_active', $page->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label f-14" for="is_active">
                                    <strong>Active</strong> <small class="text-muted">(Visible to public)</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-xl-3">
                    <!-- Actions Card -->
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5 class="f-16"><i data-feather="settings" style="width: 16px; height: 16px;"></i> Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-sm f-12">
                                    <i data-feather="save" style="width: 14px; height: 14px;"></i> Save Changes
                                </button>
                                <a href="/{{ $page->slug }}" target="_blank" class="btn btn-info btn-sm f-12">
                                    <i data-feather="eye" style="width: 14px; height: 14px;"></i> Preview Page
                                </a>
                                <a href="{{ route('admin.policy-pages.index') }}"
                                    class="btn btn-secondary btn-sm f-12 ajax-link"
                                    data-url="{{ route('admin.policy-pages.index') }}">
                                    <i data-feather="x" style="width: 14px; height: 14px;"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Page Info Card -->
                    <div class="card mt-3">
                        <div class="card-header pb-0">
                            <h5 class="f-16"><i data-feather="info" style="width: 16px; height: 16px;"></i> Page Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item px-0">
                                    <small class="text-muted f-11">Last Updated</small>
                                    <p class="mb-0 f-13"><strong>{{ $page->updated_at->format('M d, Y') }}</strong></p>
                                    <small class="text-muted f-11">{{ $page->updated_at->format('h:i A') }}</small>
                                </li>
                                <li class="list-group-item px-0">
                                    <small class="text-muted f-11">Updated By</small>
                                    <p class="mb-0 f-13"><i data-feather="user" style="width: 12px; height: 12px;"></i>
                                        <strong>{{ $page->updatedBy->name ?? 'System' }}</strong>
                                    </p>
                                </li>
                                <li class="list-group-item px-0">
                                    <small class="text-muted f-11">Created</small>
                                    <p class="mb-0 f-13"><strong>{{ $page->created_at->format('M d, Y') }}</strong></p>
                                </li>
                                <li class="list-group-item px-0">
                                    <small class="text-muted f-11">Status</small>
                                    <p class="mb-0">
                                        @if($page->is_active)
                                            <span class="badge badge-light-success f-11">Active</span>
                                        @else
                                            <span class="badge badge-light-secondary f-11">Inactive</span>
                                        @endif
                                    </p>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Help Card -->
                    <div class="card mt-3">
                        <div class="card-header pb-0">
                            <h5 class="f-16"><i data-feather="help-circle" style="width: 16px; height: 16px;"></i> Tips</h5>
                        </div>
                        <div class="card-body">
                            <ul class="f-11 mb-0">
                                <li class="mb-2">Use headings to organize content</li>
                                <li class="mb-2">Keep paragraphs short and readable</li>
                                <li class="mb-2">Add contact information</li>
                                <li>Update last modified date</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <!-- Summernote CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
    <!-- Summernote JS -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#content').summernote({
                height: 500,
                minHeight: 300,
                maxHeight: 800,
                placeholder: 'Enter your policy content here...',
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['fontsize', ['fontsize']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['height', ['height']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ],
                fontNames: ['Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Helvetica', 'Impact', 'Tahoma', 'Times New Roman', 'Verdana'],
                fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '20', '24', '36'],
                callbacks: {
                    onInit: function () {
                        console.log('Summernote editor initialized successfully');
                    }
                }
            });
        });
    </script>
@endpush