@extends('layouts.master')

@section('main_content')
    @include('admin.leads.partials.full-details')

    <!-- Edit Lead Modal -->
    <div class="modal fade" id="leadModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" id="lead-modal-content">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/lead-management.js') }}"></script>
        <script src="{{ asset('assets/js/lead-block-report.js') }}"></script>
        <script>
            (function () {
                'use strict';

                // Load users for reassignment dropdown
                if (typeof loadUsers === 'function') {
                    loadUsers();
                }

            })();
        </script>
    @endpush
@endsection