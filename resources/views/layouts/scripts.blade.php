<script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/js/sweet-alert/sweetalert.min.js') }}"></script>
<!-- Bootstrap Notify JS-->
<script src="{{ asset('assets/js/notify/bootstrap-notify.min.js') }}"></script>
<!-- Bootstrap js-->
<script src="{{ asset('assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
<!-- feather icon js-->
<script src="{{ asset('assets/js/icons/feather-icon/feather.min.js') }}"></script>
<script src="{{ asset('assets/js/icons/feather-icon/feather-icon.js') }}"></script>
<!-- scrollbar js-->
<script src="{{ asset('assets/js/scrollbar/simplebar.min.js') }}"></script>
<!-- Sidebar jquery-->
<script src="{{ asset('assets/js/config.js') }}"></script>
<!-- Plugins JS start-->
<script src="{{ asset('assets/js/slick/slick.min.js') }}"></script>
<script src="{{ asset('assets/js/slick/slick.js') }}"></script>
<script src="{{ asset('assets/js/prism/prism.min.js') }}"></script>
<script src="{{ asset('assets/js/clipboard/clipboard.min.js') }}"></script>
<script src="{{ asset('assets/js/custom-card/custom-card.js') }}"></script>
<script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
@yield('scripts')
<!-- Plugins JS Ends-->
<!-- Theme js-->
<script src="{{ asset('assets/js/script.js') }}"></script>
<script src="{{ asset('assets/js/script1.js') }}"></script>

<script src="{{ asset('assets/js/techcompany.js') }}"></script>

<!-- Global handlers for sidebar modal buttons -->
<script>
    $(document).ready(function () {
        // Add New Lead button
        $(document).on('click', '.create-lead-btn', function (e) {
            e.preventDefault();
            // Only redirect if NOT on the leads page
            if (!window.location.href.includes('{{ route("admin.leads.index") }}')) {
                window.location.href = '{{ route("admin.leads.index") }}?openModal=create';
            }
        });

        // Add User button  
        $(document).on('click', '.create-user-btn', function (e) {
            e.preventDefault();
            // Only redirect if NOT on the users page
            if (!window.location.href.includes('{{ route("admin.users.index") }}')) {
                window.location.href = '{{ route("admin.users.index") }}?openModal=create';
            }
        });

        // Add Campaign button
        $(document).on('click', '.create-campaign-btn', function (e) {
            e.preventDefault();
            // Navigate to campaigns page with a flag to open modal
            window.location.href = '{{ route("admin.campaigns.index") }}?openModal=create';
        });

        // Clear Cache button
        $(document).on('click', '.clear-cache-btn', function (e) {
            e.preventDefault();

            Swal.fire({
                title: 'Clear Application Cache?',
                text: "This will clear all views, config, routes, and application cache.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, clear it!',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '{{ route("admin.maintenance.clear-cache") }}',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        }
                    }).catch(error => {
                        Swal.showValidationMessage(
                            `Request failed: ${error.responseJSON ? error.responseJSON.message : error.statusText}`
                        );
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed && result.value && result.value.success) {
                    Swal.fire(
                        'Cleared!',
                        result.value.message,
                        'success'
                    );
                }
            });
        });
    });
</script>