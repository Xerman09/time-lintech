/**
 * WorkSync Secure Anti-Spoofing Face Registration Engine
 *
 * Aligned to WorkSync Vanilla JS + PHP/MySQL stack:
 *  - Runs 100% client-side with @vladmandic/face-api (WebGL/WASM) — ZERO raw images sent to server.
 *  - Enforces server-issued one-time nonces + 3 randomized active liveness challenges.
 *  - Performs passive anti-spoofing (micro-movement, glare/moiré, frame uniqueness) & quality/obstruction checks.
 *  - Captures multi-frame self-consistent 128-D L2-normalized embedding, immediately purges video/canvas memory,
 *    and submits only the numerical vector + liveness telemetry for server-side 1:N dedup & AES-256-GCM storage.
 */
(function (window) {
    'use strict';

    const API_URL   = '../api/face_registration.php';
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model/';

    const VIRTUAL_CAM_PATTERNS = [
        'obs virtual', 'obs-camera', 'obs studio', 'manycam', 'snap camera',
        'splitcam', 'youcam', 'camtwist', 'droidcam', 'iriun', 'epoccam',
        'virtual camera', 'virtual webcam', 'fake video', 'screen capture',
        'xsplit vcam', 'ndi video'
    ];

    let modelsLoaded = false;
    let modelsLoadingPromise = null;

    // Live capture state
    let currentTargetUserId = '';
    let mediaStream = null;
    let rafId = null;
    let running = false;
    let offscreenCanvas = null;
    let offscreenCtx = null;

    // Session state
    let sessionNonce = '';
    let sessionChallenges = [];
    let sessionStartMs = 0;
    let sessionDeadlineMs = 0;
    let currentChallengeIdx = 0;
    let completedChallenges = [];

    // Per-challenge & passive telemetry state
    let baselineEAR = null;
    let baselineMouthRatio = null;
    let blinkState = 'open'; // 'open' | 'closed'
    let blinkCount = 0;
    let holdCounter = 0;

    let frameCount = 0;
    let uniqueFrameCount = 0;
    let lastFrameSig = '';
    let landmarkJitterSamples = [];
    let lastNosePos = null;
    let glareScores = [];
    let qualityScores = [];
    let yawSamples = [];
    let capturedDescriptors = [];
    let capturingNeutral = false;
    let submitting = false;

    // DOM getters (lazy lookup so script works regardless of script order)
    const el = (id) => document.getElementById(id);

    function escapeHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));
    }

    function dist(a, b) {
        return Math.hypot(a.x - b.x, a.y - b.y);
    }

    function computeEAR(eyePts) {
        // 6 points around one eye
        const v1 = dist(eyePts[1], eyePts[5]);
        const v2 = dist(eyePts[2], eyePts[4]);
        const h  = dist(eyePts[0], eyePts[3]);
        return h > 0 ? (v1 + v2) / (2.0 * h) : 0.3;
    }

    function cosineSimilarity(a, b) {
        let dot = 0, na = 0, nb = 0;
        for (let i = 0; i < a.length; i++) {
            dot += a[i] * b[i];
            na  += a[i] * a[i];
            nb  += b[i] * b[i];
        }
        const d = Math.sqrt(na) * Math.sqrt(nb);
        return d > 1e-12 ? dot / d : 0;
    }

    function averageAndNormalize(vectors) {
        const dim = vectors[0].length;
        const avg = new Array(dim).fill(0);
        for (const v of vectors) {
            for (let i = 0; i < dim; i++) avg[i] += v[i];
        }
        let normSq = 0;
        for (let i = 0; i < dim; i++) {
            avg[i] /= vectors.length;
            normSq += avg[i] * avg[i];
        }
        const norm = Math.sqrt(normSq) || 1;
        return avg.map(x => Number((x / norm).toFixed(7)));
    }

    function isVirtualCamera(label) {
        const l = String(label || '').toLowerCase().trim();
        return l !== '' && VIRTUAL_CAM_PATTERNS.some(p => l.includes(p));
    }

    function setStartButtonState(isLoading, label = 'Start Face Registration', iconClass = 'fa-solid fa-camera') {
        const startBtn     = el('startFaceRegBtn');
        const startBtnIcon = el('startFaceRegBtnIcon');
        const startBtnText = el('startFaceRegBtnLabel');
        if (startBtn) startBtn.disabled = !!isLoading;
        if (startBtnIcon) {
            startBtnIcon.className = isLoading ? 'fa-solid fa-spinner fa-spin' : iconClass;
        }
        if (startBtnText) {
            startBtnText.textContent = label;
        }
    }

    function setModelProgress(loadedCount, totalCount) {
        const wrap = el('faceModelProgressWrap');
        const bar  = el('faceModelProgressBar');
        if (!wrap || !bar) return;
        if (loadedCount === null) {
            wrap.classList.add('hidden');
            bar.style.width = '0%';
            return;
        }
        wrap.classList.remove('hidden');
        const pct = Math.max(10, Math.min(100, Math.round((loadedCount / Math.max(1, totalCount)) * 100)));
        bar.style.width = `${pct}%`;
    }

    async function ensureModelsLoaded() {
        if (modelsLoaded) return;
        if (modelsLoadingPromise) return modelsLoadingPromise;

        if (typeof window.faceapi === 'undefined') {
            throw new Error('Face recognition library failed to load. Check your internet connection.');
        }

        const totalNets = 4;
        let doneNets = 0;
        setStartButtonState(true, `Loading AI Models (0/${totalNets})...`);
        setFeedback(`Loading anti-spoofing AI models (0/${totalNets}, first time only)...`, 'loading');
        setModelProgress(0, totalNets);

        const loadNet = async (net, label) => {
            await net.loadFromUri(MODEL_URL);
            doneNets++;
            setStartButtonState(true, `Loading AI Models (${doneNets}/${totalNets})...`);
            setFeedback(`Loading anti-spoofing AI models (${doneNets}/${totalNets}: ${label})...`, 'loading');
            setModelProgress(doneNets, totalNets);
        };

        modelsLoadingPromise = (async () => {
            await Promise.all([
                loadNet(window.faceapi.nets.tinyFaceDetector, 'Face Detector'),
                loadNet(window.faceapi.nets.faceLandmark68TinyNet, '68-Point Landmarks'),
                loadNet(window.faceapi.nets.faceExpressionNet, 'Expression Liveness'),
                loadNet(window.faceapi.nets.faceRecognitionNet, '128-D Descriptor'),
            ]);
            modelsLoaded = true;
        })();

        try {
            await modelsLoadingPromise;
        } catch (err) {
            modelsLoadingPromise = null;
            throw new Error('Failed to load face AI models: ' + (err.message || err));
        } finally {
            setModelProgress(null, totalNets);
        }
    }

    function setFeedback(message, level = 'info') {
        const box = el('faceFeedbackBox');
        const txt = el('faceFeedbackText');
        const ico = el('faceFeedbackIcon');
        if (!box || !txt) return;

        box.classList.remove(
            'bg-slate-100', 'text-slate-700', 'border-slate-200',
            'bg-indigo-50', 'text-indigo-700', 'border-indigo-200',
            'bg-emerald-50', 'text-emerald-700', 'border-emerald-200',
            'bg-amber-50', 'text-amber-700', 'border-amber-200',
            'bg-rose-50', 'text-rose-700', 'border-rose-200'
        );

        if (level === 'success') {
            box.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
            if (ico) ico.className = 'fa-solid fa-circle-check shrink-0';
        } else if (level === 'warn') {
            box.classList.add('bg-amber-50', 'text-amber-700', 'border-amber-200');
            if (ico) ico.className = 'fa-solid fa-triangle-exclamation shrink-0';
        } else if (level === 'error') {
            box.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-200');
            if (ico) ico.className = 'fa-solid fa-shield-halved shrink-0';
        } else if (level === 'loading') {
            box.classList.add('bg-indigo-50', 'text-indigo-700', 'border-indigo-200');
            if (ico) ico.className = 'fa-solid fa-spinner fa-spin shrink-0';
        } else if (level === 'active') {
            box.classList.add('bg-indigo-50', 'text-indigo-700', 'border-indigo-200');
            if (ico) ico.className = 'fa-solid fa-wand-magic-sparkles shrink-0';
        } else {
            box.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-200');
            if (ico) ico.className = 'fa-solid fa-circle-info shrink-0';
        }
        txt.textContent = message;
    }

    function setOverlayPrompt(text, subtext = '', ok = false) {
        const p = el('faceOverlayPrompt');
        const s = el('faceOverlaySub');
        const ring = el('faceOvalRing');
        if (p) p.textContent = text;
        if (s) s.textContent = subtext;
        if (ring) {
            ring.classList.toggle('border-emerald-400', ok);
            ring.classList.toggle('border-indigo-400', !ok);
        }
    }

    function updateMetricPill(id, ok, label) {
        const node = el(id);
        if (!node) return;
        node.className = ok
            ? 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200'
            : 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200';
        node.innerHTML = `<i class="fa-solid ${ok ? 'fa-check' : 'fa-circle-exclamation'} text-[9px]"></i> ${escapeHtml(label)}`;
    }

    function renderChallengeSteps() {
        const wrap = el('faceChallengeSteps');
        if (!wrap) return;
        if (!sessionChallenges.length) {
            wrap.innerHTML = '';
            return;
        }
        wrap.innerHTML = sessionChallenges.map((ch, idx) => {
            const done = idx < currentChallengeIdx;
            const active = idx === currentChallengeIdx && !capturingNeutral;
            let cls = 'border-slate-200 bg-slate-50 text-slate-400';
            let badge = `<span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 text-[10px] font-bold flex items-center justify-center shrink-0">${idx + 1}</span>`;
            if (done) {
                cls = 'border-emerald-200 bg-emerald-50 text-emerald-700';
                badge = `<span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-[10px] flex items-center justify-center shrink-0"><i class="fa-solid fa-check"></i></span>`;
            } else if (active) {
                cls = 'border-indigo-400 bg-indigo-50 text-indigo-700 ring-2 ring-indigo-200/70';
                badge = `<span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-bold flex items-center justify-center shrink-0">${idx + 1}</span>`;
            }
            return `
                <div class="flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-semibold transition-all ${cls}">
                    ${badge}
                    <i class="fa-solid ${escapeHtml(ch.icon || 'fa-shield-halved')} text-[11px] shrink-0"></i>
                    <span class="truncate">${escapeHtml(ch.label)}</span>
                </div>`;
        }).join('');
    }

    /**
     * Purge all raw frame pixel memory & stop hardware camera immediately.
     */
    function stopCameraAndPurge() {
        running = false;
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(t => {
                try { t.stop(); } catch (_) {}
            });
            mediaStream = null;
        }
        const video = el('faceVideo');
        if (video) {
            try { video.pause(); } catch (_) {}
            video.srcObject = null;
        }
        if (offscreenCtx && offscreenCanvas) {
            offscreenCtx.clearRect(0, 0, offscreenCanvas.width, offscreenCanvas.height);
        }
        capturedDescriptors = [];
        setModelProgress(null, 4);
        const stage = el('faceCaptureStage');
        if (stage) stage.classList.add('hidden');
        setStartButtonState(false, 'Start Face Registration', 'fa-solid fa-camera');
    }

    /**
     * Analyze frame pixels inside the face bounding box for:
     *  - lighting / shadow balance
     *  - Laplacian sharpness (blur rejection)
     *  - sunglasses / eye occlusion
     *  - screen glare / specular reflection
     *  - frame uniqueness signature (replay / frozen-frame rejection)
     * Immediately clears canvas pixels after reading.
     */
    function analyzeFrameQualityAndPassive(video, box, landmarks) {
        const vw = video.videoWidth || 640;
        const vh = video.videoHeight || 480;
        if (!offscreenCanvas) {
            offscreenCanvas = document.createElement('canvas');
            offscreenCtx = offscreenCanvas.getContext('2d', { willReadFrequently: true });
        }
        const scale = Math.min(1, 320 / vw);
        const cw = Math.max(160, Math.round(vw * scale));
        const ch = Math.max(120, Math.round(vh * scale));
        if (offscreenCanvas.width !== cw || offscreenCanvas.height !== ch) {
            offscreenCanvas.width = cw;
            offscreenCanvas.height = ch;
        }

        offscreenCtx.drawImage(video, 0, 0, cw, ch);
        const imgData = offscreenCtx.getImageData(0, 0, cw, ch);
        const d = imgData.data;

        // Frame signature (sampled 16 points) for injection/frozen-frame detection
        let sig = '';
        const step = Math.floor(d.length / 64);
        for (let i = 0; i < d.length; i += Math.max(4, step)) {
            sig += String.fromCharCode(65 + (d[i] >> 4));
        }
        if (sig !== lastFrameSig) {
            uniqueFrameCount++;
            lastFrameSig = sig;
        }

        // Crop face box in scaled coords
        const fx = Math.max(0, Math.floor(box.x * scale));
        const fy = Math.max(0, Math.floor(box.y * scale));
        const fw = Math.max(16, Math.min(cw - fx, Math.floor(box.width * scale)));
        const fh = Math.max(16, Math.min(ch - fy, Math.floor(box.height * scale)));

        let sumLuma = 0, leftLuma = 0, rightLuma = 0, leftN = 0, rightN = 0;
        let glarePixels = 0, totalPixels = 0;
        let sharpSum = 0, sharpN = 0;
        let eyeLuma = 0, eyeN = 0, cheekLuma = 0, cheekN = 0;

        const midX = fx + (fw >> 1);
        const eyeTopY = fy + Math.floor(fh * 0.22);
        const eyeBotY = fy + Math.floor(fh * 0.45);
        const cheekBotY = fy + Math.floor(fh * 0.72);

        const lumaAt = (x, y) => {
            const idx = (y * cw + x) * 4;
            return 0.299 * d[idx] + 0.587 * d[idx + 1] + 0.114 * d[idx + 2];
        };

        for (let y = fy + 1; y < fy + fh - 1; y += 2) {
            for (let x = fx + 1; x < fx + fw - 1; x += 2) {
                const l = lumaAt(x, y);
                sumLuma += l;
                totalPixels++;
                if (l >= 248) glarePixels++;

                if (x < midX) { leftLuma += l; leftN++; }
                else          { rightLuma += l; rightN++; }

                if (y >= eyeTopY && y <= eyeBotY) {
                    eyeLuma += l; eyeN++;
                } else if (y > eyeBotY && y <= cheekBotY) {
                    cheekLuma += l; cheekN++;
                }

                // 4-neighbor Laplacian approximation for blur detection
                const lap = Math.abs(4 * l - lumaAt(x - 1, y) - lumaAt(x + 1, y) - lumaAt(x, y - 1) - lumaAt(x, y + 1));
                sharpSum += lap;
                sharpN++;
            }
        }

        // Immediately purge raw pixel canvas after extracting scalar metrics
        offscreenCtx.clearRect(0, 0, cw, ch);

        const meanLuma   = totalPixels ? sumLuma / totalPixels : 0;
        const shadowDiff = (leftN && rightN) ? Math.abs((leftLuma / leftN) - (rightLuma / rightN)) : 0;
        const glareRatio = totalPixels ? glarePixels / totalPixels : 0;
        const sharpness  = sharpN ? sharpSum / sharpN : 0;
        const eyeMean    = eyeN ? eyeLuma / eyeN : meanLuma;
        const cheekMean  = cheekN ? cheekLuma / cheekN : meanLuma;

        const lightingOk   = meanLuma >= 50 && meanLuma <= 228 && shadowDiff <= 72;
        const sharpnessOk  = sharpness >= 7.5;
        const glareOk      = glareRatio <= 0.14;
        const sunglassesSuspected = (eyeMean < 38 && cheekMean > 75 && (eyeMean / Math.max(1, cheekMean)) < 0.44);

        // Compute normalized quality score 0..1
        const lumaScore = 1 - Math.min(1, Math.abs(meanLuma - 135) / 110);
        const shadowScore = 1 - Math.min(1, shadowDiff / 90);
        const sharpScore = Math.min(1, sharpness / 24);
        const qScore = Math.max(0, Math.min(1, (lumaScore * 0.4) + (shadowScore * 0.3) + (sharpScore * 0.3)));

        // Passive anti-glare score 0..1
        const pGlareScore = Math.max(0, Math.min(1, 1 - (glareRatio / 0.18)));

        return {
            meanLuma,
            shadowDiff,
            glareRatio,
            sharpness,
            lightingOk,
            sharpnessOk,
            glareOk,
            sunglassesSuspected,
            qualityScore: qScore,
            glareScore: pGlareScore,
        };
    }

    function computeCompositePassiveScore() {
        const avgGlare = glareScores.length
            ? glareScores.reduce((a, b) => a + b, 0) / glareScores.length
            : 0.7;

        // Micro-movement score: living faces have genuine non-zero landmark motion
        let microScore = 0.5;
        if (landmarkJitterSamples.length >= 5) {
            const mean = landmarkJitterSamples.reduce((a, b) => a + b, 0) / landmarkJitterSamples.length;
            if (mean < 0.15) {
                microScore = 0.25; // suspiciously frozen
            } else if (mean > 40) {
                microScore = 0.55; // excessive motion
            } else {
                microScore = Math.min(1.0, 0.65 + Math.min(0.35, mean / 10));
            }
        }

        // Depth/yaw variation score
        let yawVarScore = 0.65;
        if (yawSamples.length >= 5) {
            const minY = Math.min(...yawSamples);
            const maxY = Math.max(...yawSamples);
            const spread = maxY - minY;
            yawVarScore = Math.min(1.0, 0.55 + Math.min(0.45, spread * 1.4));
        }

        const uniqRatio = frameCount > 0 ? Math.min(1, uniqueFrameCount / frameCount) : 0;
        return Math.max(0, Math.min(1, (avgGlare * 0.30) + (microScore * 0.30) + (yawVarScore * 0.20) + (uniqRatio * 0.20)));
    }

    async function submitEmbeddingToServer(video) {
        if (submitting) return;
        submitting = true;

        try {
            // Check pairwise internal consistency across captured neutral embeddings
            let minSim = 1.0;
            for (let i = 0; i < capturedDescriptors.length; i++) {
                for (let j = i + 1; j < capturedDescriptors.length; j++) {
                    const s = cosineSimilarity(capturedDescriptors[i], capturedDescriptors[j]);
                    if (s < minSim) minSim = s;
                }
            }

            const finalEmbedding = averageAndNormalize(capturedDescriptors);
            const track = mediaStream ? mediaStream.getVideoTracks()[0] : null;
            const settings = track && track.getSettings ? track.getSettings() : {};
            const streamMeta = {
                label: track ? (track.label || '') : '',
                width: video.videoWidth || settings.width || 0,
                height: video.videoHeight || settings.height || 0,
                frame_rate: Number(settings.frameRate || 30),
            };

            const avgQuality = qualityScores.length
                ? qualityScores.reduce((a, b) => a + b, 0) / qualityScores.length
                : 0.7;
            const passiveScore = computeCompositePassiveScore();
            const uniqueRatio  = frameCount > 0 ? (uniqueFrameCount / frameCount) : 0;
            const durationMs   = Math.round(performance.now() - sessionStartMs);

            // Purge raw frames & stop webcam BEFORE transmitting vector
            stopCameraAndPurge();
            setStartButtonState(true, 'Encrypting & Saving...');
            setFeedback('Verifying anti-spoofing telemetry, running 1:N deduplication & AES-256-GCM encryption...', 'loading');

            const res = await fetch(`${API_URL}?action=register&_t=${Date.now()}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: currentTargetUserId,
                    nonce: sessionNonce,
                    embedding: finalEmbedding,
                    stream_meta: streamMeta,
                    liveness: {
                        completed_challenges: completedChallenges,
                        duration_ms: durationMs,
                        frame_count: frameCount,
                        unique_frame_ratio: Number(uniqueRatio.toFixed(4)),
                        passive_score: Number(passiveScore.toFixed(4)),
                        quality_score: Number(avgQuality.toFixed(4)),
                        embedding_consistency: Number(minSim.toFixed(4)),
                    },
                }),
            });

            const json = await res.json();
            if (!json.success) {
                throw new Error(json.error || 'Face registration rejected by server.');
            }

            setFeedback('Face ID securely registered! Biometric vector encrypted with AES-256-GCM (zero raw images stored).', 'success');
            await loadStatus(currentTargetUserId);
            if (typeof window.loadUsers === 'function') {
                window.loadUsers();
            }
        } catch (err) {
            stopCameraAndPurge();
            setFeedback(err.message || 'Face registration failed.', 'error');
        } finally {
            submitting = false;
        }
    }

    async function detectionLoop() {
        if (!running) return;

        const video = el('faceVideo');
        if (!video || video.readyState < 2) {
            rafId = requestAnimationFrame(detectionLoop);
            return;
        }

        // Check 120s nonce timeout
        const remainingSec = Math.max(0, Math.ceil((sessionDeadlineMs - performance.now()) / 1000));
        const timerEl = el('faceTimerBadge');
        if (timerEl) timerEl.textContent = `${remainingSec}s`;
        if (remainingSec <= 0) {
            stopCameraAndPurge();
            setFeedback('Capture session timed out (120s). Please click Start Face Registration to try again.', 'warn');
            return;
        }

        try {
            const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
            const detections = await window.faceapi
                .detectAllFaces(video, opts)
                .withFaceLandmarks(true)
                .withFaceExpressions();

            frameCount++;

            if (!detections || detections.length === 0) {
                updateMetricPill('faceMetricCount', false, 'No Face');
                setOverlayPrompt('Center your face in the oval', 'Ensure your full face is visible', false);
                rafId = requestAnimationFrame(detectionLoop);
                return;
            }

            if (detections.length > 1) {
                updateMetricPill('faceMetricCount', false, `${detections.length} Faces`);
                setOverlayPrompt('Multiple faces detected', 'Only the employee being registered may be in frame', false);
                rafId = requestAnimationFrame(detectionLoop);
                return;
            }

            updateMetricPill('faceMetricCount', true, '1 Face');

            const det = detections[0];
            const box = det.detection.box;
            const pts = det.landmarks.positions;
            const vw  = video.videoWidth || 640;

            // Face size check
            const sizeOk = box.width >= 110 && (box.width / vw) >= 0.17;
            if (!sizeOk) {
                updateMetricPill('faceMetricLight', false, 'Move Closer');
                setOverlayPrompt('Move closer to the camera', 'Fill the oval guide with your face', false);
                rafId = requestAnimationFrame(detectionLoop);
                return;
            }

            // Quality & passive frame analysis (immediately clears offscreen canvas)
            const qm = analyzeFrameQualityAndPassive(video, box, det.landmarks);
            glareScores.push(qm.glareScore);
            qualityScores.push(qm.qualityScore);

            updateMetricPill('faceMetricLight', qm.lightingOk && qm.glareOk, qm.lightingOk ? (qm.glareOk ? 'Good Light' : 'Glare') : 'Poor Light');
            updateMetricPill('faceMetricSharp', qm.sharpnessOk && !qm.sunglassesSuspected, qm.sunglassesSuspected ? 'Remove Glasses' : (qm.sharpnessOk ? 'Clear' : 'Blurry'));

            if (qm.sunglassesSuspected) {
                setOverlayPrompt('Remove sunglasses / eye cover', 'Both eyes must be clearly visible', false);
                rafId = requestAnimationFrame(detectionLoop);
                return;
            }
            if (!qm.lightingOk) {
                setOverlayPrompt('Adjust lighting', 'Avoid harsh shadows or backlight', false);
                rafId = requestAnimationFrame(detectionLoop);
                return;
            }
            if (!qm.sharpnessOk) {
                setOverlayPrompt('Hold still briefly', 'Camera image is too blurry', false);
                rafId = requestAnimationFrame(detectionLoop);
                return;
            }

            // Passive micro-movement tracking (nose tip = landmark 30)
            const nose = pts[30];
            if (lastNosePos) {
                landmarkJitterSamples.push(dist(nose, lastNosePos));
            }
            lastNosePos = { x: nose.x, y: nose.y };

            // Geometric measurements
            const leftEyePts  = pts.slice(36, 42);
            const rightEyePts = pts.slice(42, 48);
            const ear = (computeEAR(leftEyePts) + computeEAR(rightEyePts)) / 2.0;

            const leftOuter  = pts[36];
            const rightOuter = pts[45];
            const eyeMidX = (leftOuter.x + rightOuter.x) / 2.0;
            const eyeDist = Math.max(1, dist(leftOuter, rightOuter));
            // Positive yaw = nose shifted toward raw image right (user's own left in mirrored preview)
            const yaw = (nose.x - eyeMidX) / eyeDist;
            yawSamples.push(yaw);

            const mouthWidth = dist(pts[48], pts[54]);
            const jawWidth   = Math.max(1, dist(pts[2], pts[14]));
            const mouthRatio = mouthWidth / jawWidth;

            if (baselineEAR === null && Math.abs(yaw) < 0.14) {
                baselineEAR = ear;
                baselineMouthRatio = mouthRatio;
            } else if (baselineEAR !== null && ear > baselineEAR * 0.92 && Math.abs(yaw) < 0.12) {
                baselineEAR = baselineEAR * 0.9 + ear * 0.1;
            }

            // Phase A: Active Liveness Challenges
            if (!capturingNeutral && currentChallengeIdx < sessionChallenges.length) {
                const ch = sessionChallenges[currentChallengeIdx];
                let passed = false;

                if (ch.code === 'blink_twice') {
                    const closeThresh = Math.min(0.245, (baselineEAR || 0.29) * 0.80);
                    const openThresh  = Math.min(0.275, (baselineEAR || 0.29) * 0.88);
                    if (blinkState === 'open' && ear < closeThresh) {
                        blinkState = 'closed';
                    } else if (blinkState === 'closed' && ear > openThresh) {
                        blinkState = 'open';
                        blinkCount++;
                    }
                    setOverlayPrompt(ch.label, `Blinks detected: ${blinkCount} / 2`, blinkCount > 0);
                    if (blinkCount >= 2) passed = true;
                } else if (ch.code === 'turn_left') {
                    // User turns head to their left -> raw webcam nose moves right (+yaw)
                    setOverlayPrompt(ch.label, 'Turn slightly to your left and hold briefly', yaw >= 0.17);
                    if (yaw >= 0.17) {
                        holdCounter++;
                        if (holdCounter >= 3) passed = true;
                    } else {
                        holdCounter = 0;
                    }
                } else if (ch.code === 'turn_right') {
                    // User turns head to their right -> raw webcam nose moves left (-yaw)
                    setOverlayPrompt(ch.label, 'Turn slightly to your right and hold briefly', yaw <= -0.17);
                    if (yaw <= -0.17) {
                        holdCounter++;
                        if (holdCounter >= 3) passed = true;
                    } else {
                        holdCounter = 0;
                    }
                } else if (ch.code === 'smile') {
                    const happy = det.expressions ? (det.expressions.happy || 0) : 0;
                    const smiling = happy >= 0.55 || (baselineMouthRatio && mouthRatio >= baselineMouthRatio * 1.13);
                    setOverlayPrompt(ch.label, smiling ? 'Great smile! Hold...' : 'Give a natural smile', smiling);
                    if (smiling) {
                        holdCounter++;
                        if (holdCounter >= 3) passed = true;
                    } else {
                        holdCounter = 0;
                    }
                }

                if (passed) {
                    completedChallenges.push({
                        code: ch.code,
                        completed_at_ms: Math.round(performance.now() - sessionStartMs),
                    });
                    currentChallengeIdx++;
                    blinkCount = 0;
                    blinkState = 'open';
                    holdCounter = 0;
                    renderChallengeSteps();

                    if (currentChallengeIdx >= sessionChallenges.length) {
                        capturingNeutral = true;
                        setFeedback('All active liveness challenges passed! Look straight ahead to extract biometric vector...', 'active');
                    }
                }
            }
            // Phase B: Multi-Frame Neutral Biometric Descriptor Extraction
            else if (capturingNeutral) {
                const centeredPose = Math.abs(yaw) <= 0.18;
                if (!centeredPose) {
                    setOverlayPrompt('Look straight at the camera', 'Center your face for biometric vector capture', false);
                } else {
                    setOverlayPrompt('Hold still — capturing face vector...', `Sample ${capturedDescriptors.length + 1} / 4`, true);
                    const fullDet = await window.faceapi
                        .detectSingleFace(video, opts)
                        .withFaceLandmarks(true)
                        .withFaceDescriptor();

                    if (fullDet && fullDet.descriptor && fullDet.descriptor.length === 128) {
                        capturedDescriptors.push(Array.from(fullDet.descriptor));
                        if (capturedDescriptors.length >= 4) {
                            await submitEmbeddingToServer(video);
                            return;
                        }
                    }
                }
            }
        } catch (loopErr) {
            // Keep loop alive on transient frame hiccups
            console.warn('Face detection frame warning:', loopErr);
        }

        if (running) {
            rafId = requestAnimationFrame(detectionLoop);
        }
    }

    async function startCapture() {
        if (!currentTargetUserId || currentTargetUserId === '0') {
            setFeedback('Please save the new user account first, then open Edit User -> Face Registration.', 'warn');
            return;
        }

        setStartButtonState(true, 'Starting Camera...');
        setFeedback('Initializing anti-spoofing face enrollment...', 'loading');

        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Camera access (getUserMedia) is unavailable. Open WorkSync over HTTPS or localhost.');
            }

            // 1. Load AI models
            await ensureModelsLoaded();

            // 2. Request server-issued one-time challenge nonce + randomized active prompts
            setStartButtonState(true, 'Requesting Token...');
            setFeedback('Requesting encrypted anti-replay session token from server...', 'loading');
            const chRes = await fetch(`${API_URL}?action=challenge&_t=${Date.now()}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: currentTargetUserId }),
            });
            const chJson = await chRes.json();
            if (!chJson.success) {
                throw new Error(chJson.error || 'Could not initialize liveness session.');
            }

            sessionNonce       = chJson.data.nonce;
            sessionChallenges  = chJson.data.challenges || [];
            currentChallengeIdx = 0;
            completedChallenges = [];
            baselineEAR        = null;
            baselineMouthRatio = null;
            blinkState         = 'open';
            blinkCount         = 0;
            holdCounter        = 0;
            frameCount         = 0;
            uniqueFrameCount   = 0;
            lastFrameSig       = '';
            landmarkJitterSamples = [];
            lastNosePos        = null;
            glareScores        = [];
            qualityScores      = [];
            yawSamples         = [];
            capturedDescriptors = [];
            capturingNeutral   = false;
            submitting         = false;

            // 3. Acquire real hardware camera stream
            setStartButtonState(true, 'Opening Camera...');
            setFeedback('Requesting hardware webcam access...', 'loading');
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 640, min: 320 },
                    height: { ideal: 480, min: 240 },
                    frameRate: { ideal: 30, min: 15 },
                },
                audio: false,
            });

            const track = mediaStream.getVideoTracks()[0];
            if (track && isVirtualCamera(track.label)) {
                stopCameraAndPurge();
                throw new Error(`Virtual camera blocked ("${track.label}"). Please switch to a real hardware camera.`);
            }

            const video = el('faceVideo');
            video.srcObject = mediaStream;
            await video.play();

            const stage = el('faceCaptureStage');
            if (stage) stage.classList.remove('hidden');

            sessionStartMs    = performance.now();
            sessionDeadlineMs = sessionStartMs + ((chJson.data.ttl_sec || 120) * 1000);
            running = true;

            setStartButtonState(true, 'Scanning Live...', 'fa-solid fa-camera');
            renderChallengeSteps();
            setFeedback('Follow the 3 randomized liveness prompts on screen. Raw frames are never saved.', 'active');
            rafId = requestAnimationFrame(detectionLoop);
        } catch (err) {
            stopCameraAndPurge();
            setFeedback(err.message || 'Could not start camera capture.', 'error');
        }
    }

    async function loadStatus(userId) {
        currentTargetUserId = userId ? String(userId) : '';
        stopCameraAndPurge();

        const noUserNotice = el('faceUnsavedNotice');
        const mainPanel    = el('faceMainPanel');
        const statusBadge  = el('faceStatusBadge');
        const metaBox      = el('faceRegisteredMeta');
        const startBtn     = el('startFaceRegBtn');
        const revokeBtn    = el('revokeFaceRegBtn');
        const startBtnText = el('startFaceRegBtnLabel');

        if (!currentTargetUserId || currentTargetUserId === '0') {
            if (noUserNotice) noUserNotice.classList.remove('hidden');
            if (mainPanel) mainPanel.classList.add('hidden');
            return;
        }

        if (noUserNotice) noUserNotice.classList.add('hidden');
        if (mainPanel) mainPanel.classList.remove('hidden');

        if (statusBadge) {
            statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200';
            statusBadge.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking...';
        }
        setStartButtonState(true, 'Checking Status...');
        setFeedback('Checking Face ID registration status...', 'loading');

        try {
            const res = await fetch(`${API_URL}?action=status&user_id=${encodeURIComponent(currentTargetUserId)}&_t=${Date.now()}`, {
                credentials: 'same-origin',
                cache: 'no-store',
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to check Face ID status.');

            const isReg = !!(json.data && json.data.registered);
            const rec   = json.data ? json.data.record : null;

            if (isReg && rec) {
                if (statusBadge) {
                    statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                    statusBadge.innerHTML = '<i class="fa-solid fa-lock"></i> Unique Face ID Registered';
                }
                if (metaBox) {
                    metaBox.classList.remove('hidden');
                    const livPct = Math.round((rec.liveness_score || 0) * 100);
                    const qPct   = Math.round((rec.quality_score || 0) * 100);
                    metaBox.innerHTML = `
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Registered</div>
                                <div class="font-semibold text-slate-700 mt-0.5 truncate" title="${escapeHtml(rec.registered_at)}">${escapeHtml(rec.registered_at)}</div>
                            </div>
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Liveness Score</div>
                                <div class="font-bold text-emerald-600 mt-0.5">${livPct}%</div>
                            </div>
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Quality Score</div>
                                <div class="font-bold text-indigo-600 mt-0.5">${qPct}%</div>
                            </div>
                            <div class="p-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Registry Lock</div>
                                <div class="font-semibold text-emerald-600 mt-0.5">Unique (${rec.embedding_dim}-D)</div>
                            </div>
                        </div>`;
                }
                if (startBtn) startBtn.classList.add('hidden');
                if (revokeBtn) revokeBtn.classList.remove('hidden');
                setFeedback('This employee already has a unique registered Face ID. The same face cannot be registered again.', 'success');
            } else {
                if (statusBadge) {
                    statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200';
                    statusBadge.innerHTML = '<i class="fa-solid fa-user-shield"></i> Not Registered';
                }
                if (metaBox) {
                    metaBox.classList.add('hidden');
                    metaBox.innerHTML = '';
                }
                if (startBtn) {
                    startBtn.classList.remove('hidden');
                }
                if (revokeBtn) revokeBtn.classList.add('hidden');
                setStartButtonState(false, 'Start Face Registration', 'fa-solid fa-camera');
                setFeedback('Ready. Each face can only be registered once globally across all accounts (1:N uniqueness enforced).', 'info');
            }
        } catch (err) {
            setStartButtonState(false, 'Start Face Registration', 'fa-solid fa-camera');
            setFeedback(err.message || 'Could not check Face ID status.', 'error');
        }
    }

    async function revokeFace() {
        if (!currentTargetUserId) return;
        if (!confirm('Permanently delete this employee\'s encrypted Face ID biometric vector?')) return;
        const revokeBtn  = el('revokeFaceRegBtn');
        const revokeIcon = el('revokeFaceRegBtnIcon');
        const revokeTxt  = el('revokeFaceRegBtnLabel');
        if (revokeBtn) revokeBtn.disabled = true;
        if (revokeIcon) revokeIcon.className = 'fa-solid fa-spinner fa-spin';
        if (revokeTxt) revokeTxt.textContent = 'Removing...';
        setFeedback('Removing encrypted Face ID biometric data...', 'loading');
        try {
            const res = await fetch(`${API_URL}?action=revoke&_t=${Date.now()}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: currentTargetUserId }),
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to revoke Face ID.');
            await loadStatus(currentTargetUserId);
            setFeedback('Encrypted Face ID biometric data permanently deleted.', 'info');
            if (typeof window.loadUsers === 'function') {
                window.loadUsers();
            }
        } catch (err) {
            setFeedback(err.message || 'Could not remove Face ID.', 'error');
        } finally {
            if (revokeBtn) revokeBtn.disabled = false;
            if (revokeIcon) revokeIcon.className = 'fa-solid fa-trash-can';
            if (revokeTxt) revokeTxt.textContent = 'Remove Face Data';
        }
    }

    function bindEvents() {
        const startBtn  = el('startFaceRegBtn');
        const cancelBtn = el('cancelFaceRegBtn');
        const revokeBtn = el('revokeFaceRegBtn');
        if (startBtn)  startBtn.addEventListener('click', startCapture);
        if (cancelBtn) cancelBtn.addEventListener('click', () => {
            stopCameraAndPurge();
            setFeedback('Face capture cancelled and webcam released.', 'info');
        });
        if (revokeBtn) revokeBtn.addEventListener('click', revokeFace);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindEvents);
    } else {
        bindEvents();
    }

    window.WorkSyncFaceReg = {
        loadStatus,
        stopCameraAndPurge,
    };
})(window);
