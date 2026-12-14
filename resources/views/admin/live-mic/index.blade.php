@extends('layouts.master')

@section('title', 'Realtime Service')

@push('styles')
<style>
    .live-mic-card { border: none; border-radius: 16px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); box-shadow: 0 8px 32px rgba(31, 38, 135, 0.1); overflow: hidden; transition: all 0.3s ease; }
    .card-header-gradient { background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); color: white; padding: 20px; border: none; }
    .live-badge { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid #ef4444; padding: 4px 12px; border-radius: 20px; font-weight: 600; font-size: 0.8rem; display: none; align-items: center; gap: 6px; animation: pulse 2s infinite; }
    @keyframes pulse { 0% { opacity: 1; transform: scale(1); } 50% { opacity: 0.7; transform: scale(1.05); } 100% { opacity: 1; transform: scale(1); } }
    .live-badge.active { display: inline-flex; }
    .visualizer-container { height: 120px; background: #0f171e; border-radius: 12px; margin: 20px 0; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .bar-visualizer { display: flex; align-items: center; gap: 3px; height: 80%; width: 100%; padding: 0 20px; justify-content: center; }
    .audio-bar { width: 4px; background: linear-gradient(to top, #6366f1, #a855f7); border-radius: 2px; height: 5%; transition: height 0.1s ease; }
    .status-capsule { padding: 2px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
    .status-active { background: #dcfce7; color: #15803d; }
    .status-stopped { background: #f1f5f9; color: #64748b; }
    .control-btn { padding: 10px 24px; border-radius: 8px; font-weight: 600; border: none; }
    .btn-start { background: #10b981; color: white; }
    .btn-stop { background: #ef4444; color: white; }
</style>
@endpush

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6"><h3>Realtime Service</h3></div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <!-- Monitor Panel -->
        <div class="col-xl-7 col-md-12">
            <div class="card live-mic-card">
                <input type="hidden" id="currentId" value="">
                <div class="card-header card-header-gradient d-flex justify-content-between align-items-center">
                    <h4 class="m-0">Monitor Panel</h4>
                    <span id="liveBadge" class="live-badge"><i class="fa fa-circle"></i> LIVE</span>
                </div>
                <div class="card-body">
                    <div id="noStreamView" class="text-center py-5">
                        <i class="fa fa-microphone-slash fa-4x text-muted opacity-25"></i>
                        <h5 class="text-muted mt-3">No Active Monitoring</h5>
                        <p class="text-muted small">Select a user to initiate realtime service.</p>
                    </div>

                    <div id="activeStreamView" style="display: none;">
                        <div class="d-flex justify-content-between mb-3">
                            <h5 id="targetUserName" class="mb-0">User Name</h5>
                            <span class="text-muted small">Chunks: <span id="chunkCounter">0</span></span>
                        </div>
                        <div class="visualizer-container">
                            <div class="bar-visualizer" id="visualizer"></div>
                        </div>
                        <div class="d-flex justify-content-center">
                            <button id="stopBtn" class="control-btn btn-stop"><i class="fa fa-stop me-2"></i> Stop Service</button>
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-light rounded">
                        <h6>Select Executive</h6>
                        <div class="input-group">
                            <select id="userSelect" class="form-select select2">
                                <option value="">Choose User...</option>
                                @foreach($salesUsers as $user) <option value="{{ $user->id }}">{{ $user->name }}</option> @endforeach
                            </select>
                            <button id="startBtn" class="control-btn btn-start"><i class="fa fa-play me-2"></i> Trigger Service</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5 col-md-12">
            <div class="card live-mic-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h4 class="card-title m-0">History</h4>
                    <button id="refreshHistory" class="btn btn-sm btn-link"><i class="fa fa-refresh"></i></button>
                </div>
                <div class="card-body p-0" id="historyList" style="max-height: 400px; overflow-y: auto;">
                    <!-- History rows -->
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.3.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>

<script>
    $(document).ready(function() {
        const SAMPLE_RATE = 16000;
        let audioCtx = null;
        let nextStartTime = 0;
        let currentId = null;

        function initAudio() {
            if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)({ sampleRate: SAMPLE_RATE });
            if (audioCtx.state === 'suspended') audioCtx.resume();
        }

        function playPCM(base64Data) {
            initAudio();
            const binary = atob(base64Data);
            const buffer = new Int16Array(binary.length / 2);
            for (let i = 0; i < binary.length; i += 2) {
                buffer[i / 2] = (binary.charCodeAt(i + 1) << 8) | binary.charCodeAt(i);
            }
            const floatBuffer = new Float32Array(buffer.length);
            for (let i = 0; i < buffer.length; i++) floatBuffer[i] = buffer[i] / 32768;
            const audioBuffer = audioCtx.createBuffer(1, floatBuffer.length, SAMPLE_RATE);
            audioBuffer.getChannelData(0).set(floatBuffer);
            const source = audioCtx.createBufferSource();
            source.buffer = audioBuffer;
            source.connect(audioCtx.destination);
            const now = audioCtx.currentTime;
            if (nextStartTime < now) nextStartTime = now;
            source.start(nextStartTime);
            nextStartTime += audioBuffer.duration;
            document.querySelectorAll('.audio-bar').forEach(bar => { bar.style.height = (Math.random() * 80 + 5) + '%'; });
        }

        const visualizer = document.getElementById('visualizer');
        for (let i = 0; i < 40; i++) {
            const bar = document.createElement('div');
            bar.className = 'audio-bar';
            visualizer.appendChild(bar);
        }

        window.Pusher = Pusher;
        const echo = new Echo({
            broadcaster: 'pusher',
            key: '{{ env('PUSHER_APP_KEY', env('REVERB_APP_KEY')) }}',
            cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
            forceTLS: true,
            authEndpoint: '/broadcasting/auth',
            auth: {
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            }
        });

        function subscribeToSession(sessionId) {
            currentId = sessionId;
            $('#currentId').val(sessionId);
            
            console.log('--- Attempting Subscription ---');
            console.log('Channel:', `private-live.${sessionId}`);

            const channel = echo.private(`live.${sessionId}`);
            
            channel.on('pusher:subscription_succeeded', () => {
                console.log('✅ Browser Subscribed Successfully!');
            });

            channel.on('pusher:subscription_error', (status) => {
                console.error('❌ Browser Subscription Error! Status:', status);
                if (status === 403) console.warn('Possible Auth Failure. Ensure you are logged in and the CSRF token is correct.');
            });

            channel.listenForWhisper('audio-chunk', (data) => {
                console.log('📥 Chunk received via Whisper');
                const audioData = data.audio || data.bytes;
                
                if (!audioData) {
                    console.error('❌ Data received, but no "audio" or "bytes" key found!', data);
                    return;
                }
                
                const count = parseInt($('#chunkCounter').text()) + 1;
                $('#chunkCounter').text(count);
                playPCM(audioData);
            });
        }

        echo.channel('live-sessions').listen('.session.status', (e) => {
            if (e.status === 'stopped' && e.session_id === currentId) stopUI();
            refreshHistory();
        });

        $('#startBtn').on('click', function() {
            const userId = $('#userSelect').val();
            if (!userId) return;
            $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Triggering...');
            $.post('{{ route("admin.live-mic.start") }}', { user_id: userId, _token: '{{ csrf_token() }}' })
            .done(function(res) {
                if (res.success) {
                    $('#noStreamView').hide(); $('#activeStreamView').show(); $('#liveBadge').addClass('active');
                    $('#targetUserName').text(res.user.name);
                    $('#chunkCounter').text('0');
                    subscribeToSession(res.session_id);
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            })
            .fail(function(xhr) {
                const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error starting session.';
                Swal.fire('Error', msg, 'error');
            })
            .always(() => { $('#startBtn').prop('disabled', false).html('<i class="fa fa-play me-2"></i> Trigger Service'); });
        });

        $('#stopBtn').on('click', function() {
            const sessId = $('#currentId').val();
            if (!sessId) return;
            $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Stopping...');
            $.post('{{ route("admin.live-mic.stop") }}', { session_id: sessId, _token: '{{ csrf_token() }}' })
            .done(function(res) { if (res.success) stopUI(); })
            .always(() => { $('#stopBtn').prop('disabled', false).html('<i class="fa fa-stop me-2"></i> Stop Service'); });
        });

        function stopUI() {
            $('#activeStreamView').hide(); $('#noStreamView').show(); $('#liveBadge').removeClass('active');
            $('#currentId').val(''); currentId = null;
            if (audioCtx) { audioCtx.close(); audioCtx = null; }
            refreshHistory();
        }

        function refreshHistory() {
            $.get('{{ route("admin.live-mic.sessions") }}', function(res) {
                let html = '';
                res.data.forEach(s => {
                    html += `<div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div><strong>${s.user_name}</strong><br><small class="text-muted">${s.started_at}</small></div>
                        <span class="status-capsule ${s.status === 'active' ? 'status-active' : 'status-stopped'}">${s.status}</span>
                    </div>`;
                });
                $('#historyList').html(html || '<div class="p-5 text-center text-muted">No history</div>');
            });
        }
        refreshHistory();
    });
</script>
@endpush
