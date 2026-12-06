@extends('layouts.admin')

@section('title','Scan Attendance QR')
@section('subtitle','Scan a session QR code and submit your GPS location for attendance verification.')

@section('content')
    <style>
        .scan-page {
            max-width:800px;
            margin:auto;
        }
        .scan-card {
            background:#ffffff;
            border:1px solid #e5e7eb;
            border-radius:28px;
            box-shadow:0 24px 52px rgba(15,23,42,0.08);
            padding:32px;
        }
        .scan-card h3 {
            margin-top:0;
            color:#0f172a;
        }
        .scan-hint {
            margin:16px 0 24px;
            color:#475569;
            line-height:1.7;
        }
        .scan-status {
            padding:18px 20px;
            border-radius:18px;
            background:#f8fafc;
            border:1px solid #e2e8f0;
            font-size:0.96rem;
        }
        .scan-status.success {
            border-color:#d1fae5;
            background:#ecfdf4;
            color:#164e2f;
        }
        .scan-status.error {
            border-color:#fecaca;
            background:#fef2f2;
            color:#991b1b;
        }
        .scan-actions {
            margin-top:22px;
            display:flex;
            gap:12px;
            flex-wrap:wrap;
        }
        .scan-actions button {
            border:none;
            border-radius:14px;
            padding:14px 20px;
            font-weight:700;
            background:#0fbf91;
            color:#ffffff;
            cursor:pointer;
        }
        .scan-data {
            margin-top:22px;
            color:#475569;
            font-size:0.95rem;
            display:grid;
            gap:10px;
        }
     .scan-actions button:disabled{opacity:.45;cursor:not-allowed}.scan-actions button:focus-visible{outline:3px solid #a7f3d0;outline-offset:3px}.scan-actions button{background:#047857}.scan-card{padding:26px;border-radius:20px}.scan-data{padding:16px;background:#f8fafc;border-radius:14px}.scan-hint{font-size:.9rem}@media(max-width:600px){.scan-card{padding:18px}.scan-actions button{flex:1;min-width:130px}.scan-card h3{font-size:1.1rem}} </style>

    <div class="scan-page">
        <div class="scan-card">
            <x-back-button href="{{ route('participant.scanner') }}">Scan another code</x-back-button>
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px">
                <x-organization-avatar :organization="$session->project->creator" :size="48" />
                <div><small style="color:#047857;font-weight:700">QR CODE DETECTED</small><h3 style="margin:5px 0">{{ $session->project->title }}</h3><span style="color:#52665d">{{ $session->project->creator?->organization_name ?: $session->project->creator?->name }}</span></div>
            </div>
            <p class="scan-hint">Confirm your attendance below. Allow location access so we can verify that you are at the activity venue.</p>
            @if($attendanceRecord && in_array($attendanceRecord->attendance_source, \App\Models\AttendanceRecord::CSV_SOURCES, true))
                <div class="scan-status">The organizer has already recorded your attendance for this session. Use My Attendance to view the record.</div>
            @elseif($attendanceRecord && $canCheckOut)
                <div class="scan-status success">Your check-in is recorded. Scan again to check out.</div>
            @elseif($attendanceRecord && ! $canCheckIn)
                <div class="scan-status">Your attendance for this session is already complete.</div>
            @endif

            <div class="scan-status" id="scan-message" role="status" aria-live="polite">QR code validated. Preparing your attendance action.</div>
            <div class="scan-status" id="attendance-state" style="margin-top:12px">{{ $attendanceUnavailableReason ?? ($canCheckOut ? 'Checked in — check-out available' : ($canCheckIn ? 'Not checked in' : 'Attendance already recorded')) }}</div>
            <div class="scan-data">
                <div><strong>Checking in as:</strong> {{ auth()->user()->name }} ({{ auth()->user()->email }})</div>
                <div><strong>Session:</strong> {{ $session->project->title }}</div>
                <div><strong>Status:</strong> {{ ucfirst($session->status) }}</div>
                <div><strong>Open until:</strong> {{ $session->closes_at?->format('M d, Y g:i A') ?? 'Not specified' }}</div>
                <div><strong>Allowed radius:</strong> {{ $session->radius_meters }} meters</div>
            </div>

            <div class="scan-actions">
                <button id="start-check-in" type="button" @disabled(!$canCheckIn)>Check in</button>
                <button id="start-check-out" type="button" @disabled(!$canCheckOut)>Check out</button>
                <button id="refresh-geolocation" type="button" style="background:#3b82f6">Refresh coordinates</button>
            </div>

            <div class="scan-data" id="scan-data" style="margin-top:12px"></div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const scanMessage = document.getElementById('scan-message');
            const scanData = document.getElementById('scan-data');
            const checkInButton = document.getElementById('start-check-in');
            const checkOutButton = document.getElementById('start-check-out');
            const refreshGeo = document.getElementById('refresh-geolocation');
            let currentCoords = null;
            let scanChallenge = @json($scanChallenge);
            let canCheckIn = @json($canCheckIn);
            let canCheckOut = @json($canCheckOut);
            let submitting = false;

            const updateMessage = (text, status = 'info') => {
                scanMessage.textContent = text;
                scanMessage.className = 'scan-status ' + (status === 'success' ? 'success' : status === 'error' ? 'error' : '');
            };

            const updateData = (coords) => {
                if (!coords) {
                    scanData.innerHTML = '<div>Current coordinates not available.</div>';
                    return;
                }
                scanData.innerHTML = `<div><strong>Latitude:</strong> ${coords.latitude}</div><div><strong>Longitude:</strong> ${coords.longitude}</div><div><strong>Accuracy:</strong> ${coords.accuracy} meters</div>`;
            };

            const getLocation = (onReady = null, onFailure = null) => {
                if (!navigator.geolocation) {
                    updateMessage('Geolocation is not supported by your browser.', 'error');
                    if (onFailure) onFailure();
                    return;
                }

                updateMessage('Getting current location...');
                navigator.geolocation.getCurrentPosition((position) => {
                    currentCoords = position.coords;
                    updateData(currentCoords);
                    if (onReady) onReady();
                    else updateMessage(currentCoords.accuracy > {{ (int) $session->radius_meters }} ? 'Location accuracy is low. Move to an open area and refresh your location.' : 'Location ready. Choose Check in or Check out below.', currentCoords.accuracy > {{ (int) $session->radius_meters }} ? 'error' : 'success');
                }, (error) => {
                    currentCoords = null;
                    updateMessage('Unable to fetch your location. Make sure location access is allowed and refresh the page.', 'error');
                    if (onFailure) onFailure();
                }, {
                    enableHighAccuracy: true,
                    maximumAge: 0,
                    timeout: 20000,
                });
            };

            const sendScan = async (action) => {
                if (submitting) return;
                submitting = true;
                const checkingIn = action === 'check_in';
                if (!await window.ProjectLinkConfirm.ask({
                    title: checkingIn ? 'Confirm attendance check-in?' : 'Confirm attendance check-out?',
                    body: checkingIn ? 'Are you sure you want to check in to {name} using your current location?' : 'Are you sure you want to check out of {name} using your current location?',
                    name: @json($session->project->title),
                    ok: checkingIn ? 'Check in' : 'Check out',
                })) {
                    submitting = false;
                    return;
                }
                checkInButton.disabled = true;
                checkOutButton.disabled = true;
                getLocation(() => {
                updateMessage(currentCoords.accuracy > {{ (int) $session->radius_meters }} ? 'Location accuracy is low; submitting your fresh location...' : 'Submitting attendance...');
                fetch(`{{ route('attendance.scan.submit', ['token' => $session->qr_token]) }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action,
                        scan_challenge: scanChallenge,
                        latitude: currentCoords.latitude,
                        longitude: currentCoords.longitude,
                    }),
                })
                .then(async (response) => {
                    const data = await response.json().catch(() => null);
                    if (!response.ok || !data) {
                        throw new Error(data?.message || 'Invalid server response');
                    }
                    return data;
                })
                .then((data) => {
                    submitting = false;
                    scanChallenge = data.scan_challenge;
                    canCheckIn = data.can_check_in;
                    canCheckOut = data.can_check_out;
                    checkInButton.disabled = !canCheckIn;
                    checkOutButton.disabled = !canCheckOut;
                    if (data.status === 'valid' || data.status === 'completed') {
                        updateMessage(data.message, 'success');
                        document.getElementById('attendance-state').textContent = data.status === 'completed' ? 'Checked out — attendance complete' : 'Checked in — check-out available';
                    } else {
                        updateMessage(data.message, 'error');
                    }
                    if (data.distance_meters !== undefined) {
                        scanData.innerHTML = `<div><strong>Distance:</strong> ${data.distance_meters} meters</div>`;
                    }
                })
                .catch((error) => {
                    submitting = false;
                    checkInButton.disabled = !canCheckIn;
                    checkOutButton.disabled = !canCheckOut;
                    updateMessage(error.message || 'Could not submit the scan. Reload this page to get a fresh scan challenge.', 'error');
                });
                }, () => {
                    submitting = false;
                    checkInButton.disabled = !canCheckIn;
                    checkOutButton.disabled = !canCheckOut;
                });
            };

            checkInButton.addEventListener('click', () => sendScan('check_in'));
            checkOutButton.addEventListener('click', () => sendScan('check_out'));
            refreshGeo.addEventListener('click', () => getLocation());
            getLocation();
        });
    </script>
@endsection
