<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic Live Queue Display</title>
    <!-- Google Fonts: Inter & JetBrains Mono for clean, tech-forward typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg-dark: #090d16;
            --panel-bg: rgba(30, 41, 59, 0.7);
            --card-bg: rgba(15, 23, 42, 0.6);
            --accent-blue: #3b82f6;
            --accent-cyan: #38bdf8;
            --accent-amber: #f59e0b;
            --accent-green: #10b981;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        body {
            background-color: var(--bg-dark);
            background-image: 
                radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.12) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.08) 0px, transparent 50%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Modern Glass Header */
        header {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
        }

        .clinic-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .clinic-logo-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #2563eb, #38bdf8);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 0 15px rgba(56, 189, 248, 0.4);
        }

        .clinic-title {
            font-size: 26px;
            font-weight: 900;
            background: linear-gradient(135deg, #ffffff 30%, #93c5fd 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 0.5px;
        }

        .header-controls {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        /* Control Buttons */
        .dashboard-btn, .audio-btn {
            font-weight: 700;
            font-size: 14px;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }

        .dashboard-btn {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
        }

        .dashboard-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.5);
        }

        .audio-btn {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border-color: rgba(16, 185, 129, 0.3);
        }

        .audio-btn:hover {
            background: rgba(16, 185, 129, 0.25);
            transform: translateY(-2px);
        }

        .audio-btn.enabled {
            background: rgba(51, 65, 85, 0.6);
            color: var(--text-muted);
            border-color: rgba(255, 255, 255, 0.05);
            cursor: default;
            transform: none;
        }

        .live-clock {
            font-family: 'JetBrains Mono', monospace;
            font-size: 22px;
            font-weight: 800;
            color: #38bdf8;
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(56, 189, 248, 0.2);
            padding: 8px 18px;
            border-radius: 10px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        /* Layout Grid */
        .display-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
            padding: 36px 40px;
            flex-grow: 1;
        }

        /* Panels */
        .now-calling-panel, .waiting-panel {
            background: var(--panel-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 28px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            display: flex;
            flex-direction: column;
        }

        .now-calling-panel {
            border-top: 4px solid var(--accent-blue);
        }

        .waiting-panel {
            border-top: 4px solid var(--accent-amber);
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 18px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 24px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .now-calling-panel .panel-header { color: var(--accent-cyan); }
        .waiting-panel .panel-header { color: var(--accent-amber); }

        .live-badge {
            font-size: 11px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .live-badge.calling {
            background: rgba(56, 189, 248, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.3);
        }

        .live-badge.waiting {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: currentColor;
            animation: blink 1.4s infinite;
        }

        /* Active Calling Cards */
        .calling-cards {
            display: flex;
            flex-direction: column;
            gap: 20px;
            flex-grow: 1;
        }

        .calling-card {
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.8) 0%, rgba(30, 27, 75, 0.8) 100%);
            border-radius: 16px;
            padding: 32px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 2px solid rgba(96, 165, 250, 0.5);
            box-shadow: 0 0 25px rgba(37, 99, 235, 0.25);
            position: relative;
            overflow: hidden;
            animation: cardGlow 2.5s infinite alternate;
        }

        .calling-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            background: #38bdf8;
        }

        .ticket-label {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            color: #93c5fd;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .ticket-number {
            font-family: 'JetBrains Mono', monospace;
            font-size: 88px;
            font-weight: 800;
            line-height: 1;
            color: #ffffff;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
        }

        .doctor-info {
            text-align: right;
        }

        .doctor-name {
            font-size: 28px;
            font-weight: 800;
            color: #f8fafc;
            margin-bottom: 6px;
        }

        .patient-name {
            font-size: 18px;
            font-weight: 600;
            color: #cbd5e1;
            background: rgba(15, 23, 42, 0.5);
            padding: 6px 14px;
            border-radius: 8px;
            display: inline-block;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Waiting List Items */
        .waiting-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .waiting-item {
            background: rgba(15, 23, 42, 0.6);
            padding: 18px 24px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-left: 5px solid var(--accent-amber);
            transition: transform 0.2s ease;
        }

        .waiting-item:hover {
            transform: translateX(4px);
            background: rgba(30, 41, 59, 0.8);
        }

        .waiting-ticket {
            font-family: 'JetBrains Mono', monospace;
            font-size: 26px;
            font-weight: 800;
            color: #fbbf24;
        }

        .waiting-doctor {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-muted);
        }

        .empty-state {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-muted);
            text-align: center;
            margin: auto 0;
            padding: 40px 0;
            font-style: italic;
        }

        /* Footer Ticker */
        footer {
            background: rgba(2, 132, 199, 0.2);
            backdrop-filter: blur(8px);
            border-top: 1px solid rgba(56, 189, 248, 0.2);
            color: #e0f2fe;
            padding: 14px 40px;
            font-size: 15px;
            font-weight: 700;
            text-align: center;
            letter-spacing: 0.5px;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        @keyframes cardGlow {
            0% { box-shadow: 0 0 15px rgba(37, 99, 235, 0.2); }
            100% { box-shadow: 0 0 30px rgba(56, 189, 248, 0.4); }
        }
    </style>
</head>
<body>

    <header>
        <div class="clinic-brand">
            <div class="clinic-logo-icon">🏥</div>
            <div class="clinic-title">HEALTHCONNECT CLINIC</div>
        </div>
        
        <div class="header-controls">
            @auth
                @if(Auth::user()->role === 'doctor')
                    <a href="{{ route('doctor.dashboard') }}" class="dashboard-btn">
                        ⬅️ Back to Dashboard
                    </a>
                @elseif(Auth::user()->role === 'patient')
                    <a href="{{ route('patient.dashboard') }}" class="dashboard-btn">
                        ⬅️ Back to Dashboard
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="dashboard-btn">
                        ⬅️ Back to Dashboard
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="dashboard-btn" style="background: #334155;">
                    🔑 Login
                </a>
            @endauth

            <button id="enableAudioBtn" class="audio-btn" onclick="enableAudio()">
                🔔 Enable Announcements
            </button>
            <div class="live-clock" id="clock">--:--:--</div>
        </div>
    </header>

    <div class="display-grid">
        <!-- Now Calling Panel -->
        <div class="now-calling-panel">
            <div class="panel-header">
                <span>📢 Now Calling</span>
                <span class="live-badge calling"><span class="pulse-dot"></span> LIVE</span>
            </div>
            <div class="calling-cards" id="nowCallingContainer">
                <!-- Dynamically populated -->
            </div>
        </div>

        <!-- Up Next Panel -->
        <div class="waiting-panel">
            <div class="panel-header">
                <span>⏳ Up Next In Line</span>
                <span class="live-badge waiting"><span class="pulse-dot"></span> QUEUE</span>
            </div>
            <div class="waiting-list" id="waitingListContainer">
                <!-- Dynamically populated -->
            </div>
        </div>
    </div>

    <footer>
        🔔 PLEASE HAVE YOUR TICKET NUMBER READY AND PROCEED TO YOUR DESIGNATED CONSULTATION ROOM WHEN CALLED.
    </footer>

    <script>
        let audioEnabled = false;
        let announcedTicketIds = new Set();
        let isFirstLoad = true;

        // Digital Clock
        function updateClock() {
            const now = new Date();
            document.getElementById('clock').innerText = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Audio Activation & Immediate Audio Re-trigger
        function enableAudio() {
            audioEnabled = true;
            const btn = document.getElementById('enableAudioBtn');
            btn.innerText = '🔊 Announcements Active';
            btn.classList.add('enabled');
            playChime();

            // Clear previously tracked IDs so active tickets re-announce upon enabling
            announcedTicketIds.clear();
            fetchQueueData(true);
        }

        // Synthesized Audio Chime
        function playChime() {
            if (!audioEnabled) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                
                const osc1 = ctx.createOscillator();
                const gain1 = ctx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(659.25, ctx.currentTime);
                gain1.gain.setValueAtTime(0.3, ctx.currentTime);
                gain1.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.8);
                osc1.connect(gain1);
                gain1.connect(ctx.destination);
                osc1.start(ctx.currentTime);
                osc1.stop(ctx.currentTime + 0.8);

                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.type = 'sine';
                osc2.frequency.setValueAtTime(523.25, ctx.currentTime + 0.3);
                gain2.gain.setValueAtTime(0.3, ctx.currentTime + 0.3);
                gain2.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 1.2);
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.start(ctx.currentTime + 0.3);
                osc2.stop(ctx.currentTime + 1.2);
            } catch (e) {
                console.error("Audio error:", e);
            }
        }

        // Text-to-Speech
        function speakTicket(ticketNumber, doctorName) {
            if (!audioEnabled || !('speechSynthesis' in window)) return;

            window.speechSynthesis.cancel();
            const formattedTicket = ticketNumber.replace('-', ' ');
            const text = `Attention. Ticket ${formattedTicket}, please proceed to ${doctorName}.`;

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.rate = 0.85;
            utterance.pitch = 1.0;

            setTimeout(() => {
                window.speechSynthesis.speak(utterance);
            }, 900);
        }

        // Live Poll Data
        async function fetchQueueData(forceAnnounce = false) {
            try {
                const response = await fetch("{{ route('queue.display.data') }}");
                const data = await response.json();

                // 1. Render Active Calls
                const callingContainer = document.getElementById('nowCallingContainer');
                if (data.nowCalling.length === 0) {
                    callingContainer.innerHTML = `<div class="empty-state">No patient is currently being called.</div>`;
                } else {
                    callingContainer.innerHTML = data.nowCalling.map(item => `
                        <div class="calling-card">
                            <div>
                                <div class="ticket-label">Ticket Number</div>
                                <div class="ticket-number">${item.ticket_number}</div>
                            </div>
                            <div class="doctor-info">
                                <div class="doctor-name">👨‍⚕️ ${item.doctor.name}</div>
                                <div class="patient-name">Patient: ${item.patient.name}</div>
                            </div>
                        </div>
                    `).join('');

                    data.nowCalling.forEach(item => {
                        // Composite key containing ticket ID and called_at/updated_at timestamp.
                        // When a doctor triggers "Re-Call", updated_at/called_at changes, generating a new key and re-triggering audio.
                        const announceKey = `${item.id}_${item.called_at || item.updated_at || ''}`;

                        if (!announcedTicketIds.has(announceKey) || forceAnnounce) {
                            announcedTicketIds.add(announceKey);
                            if (!isFirstLoad || forceAnnounce) {
                                playChime();
                                speakTicket(item.ticket_number, item.doctor.name);
                            }
                        }
                    });
                }

                // 2. Render Waiting List
                const waitingContainer = document.getElementById('waitingListContainer');
                if (data.waitingList.length === 0) {
                    waitingContainer.innerHTML = `<div class="empty-state">No upcoming patients in queue.</div>`;
                } else {
                    waitingContainer.innerHTML = data.waitingList.map(item => `
                        <div class="waiting-item">
                            <div class="waiting-ticket">${item.ticket_number}</div>
                            <div class="waiting-doctor">${item.doctor.name}</div>
                        </div>
                    `).join('');
                }

                isFirstLoad = false;
            } catch (error) {
                console.error("Queue fetch error:", error);
            }
        }

        setInterval(fetchQueueData, 3000);
        fetchQueueData();
    </script>
</body>
</html>