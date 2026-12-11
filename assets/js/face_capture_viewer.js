// assets/js/face_capture_viewer.js
// Reusable modal & lightbox for viewing captured face attendance photos from Attendance Reports

(function () {
    const API_URL = '../api/face_captures.php';

    const PUNCH_LABELS = {
        time_in:   'Time In',
        break_in:  'Break Start',
        break_out: 'Break End',
        time_out:  'Time Out',
        auto:      'Auto Scan',
        unknown:   'Face Scan'
    };

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtDateNice(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '';
        const [y, m, d] = ymd.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        return dt.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    }

    function fmtTimeFromMysql(dtStr) {
        if (!dtStr) return '';
        const m = String(dtStr).match(/(\d{2}):(\d{2})(?::(\d{2}))?/);
        if (!m) return dtStr;
        let h = Number(m[1]);
        const min = m[2];
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return `${h}:${min} ${ampm}`;
    }

    function ensureModal() {
        let modal = document.getElementById('faceCaptureViewerModal');
        if (modal) return modal;

        modal = document.createElement('div');
        modal.id = 'faceCaptureViewerModal';
        modal.className = 'fixed inset-0 z-[80] hidden items-center justify-center bg-slate-900/65 backdrop-blur-sm p-4';
        modal.innerHTML = `
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-950/60 border border-violet-200/70 dark:border-violet-800 text-violet-600 dark:text-violet-300 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-camera"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="fcvTitle" class="text-base font-bold text-slate-800 dark:text-slate-100 truncate">Captured Face Photos</h3>
                            <p id="fcvSubtitle" class="text-xs text-slate-500 dark:text-slate-400 truncate"></p>
                        </div>
                    </div>
                    <button type="button" id="fcvCloseBtn"
                        class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center justify-center transition shrink-0">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div id="fcvBody" class="p-5 overflow-y-auto flex-1"></div>
            </div>
        `;
        document.body.appendChild(modal);

        // Lightbox for full-size photo zoom
        const lightbox = document.createElement('div');
        lightbox.id = 'fcvLightbox';
        lightbox.className = 'fixed inset-0 z-[90] hidden items-center justify-center bg-black/85 p-4 cursor-zoom-out';
        lightbox.innerHTML = `
            <div class="relative max-w-4xl max-h-[90vh] flex flex-col items-center gap-2">
                <img id="fcvLightboxImg" src="" alt="Captured face full view" class="max-w-full max-h-[82vh] rounded-xl shadow-2xl border border-white/15 object-contain" />
                <div id="fcvLightboxCaption" class="text-xs font-semibold text-white/90 bg-black/50 px-3 py-1.5 rounded-full"></div>
            </div>
        `;
        document.body.appendChild(lightbox);

        function closeViewer() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        function closeLightbox() {
            lightbox.classList.add('hidden');
            lightbox.classList.remove('flex');
        }

        modal.querySelector('#fcvCloseBtn').addEventListener('click', closeViewer);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeViewer();
        });
        lightbox.addEventListener('click', closeLightbox);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!lightbox.classList.contains('hidden')) {
                    closeLightbox();
                } else if (!modal.classList.contains('hidden')) {
                    closeViewer();
                }
            }
        });

        modal.addEventListener('click', (e) => {
            const imgBtn = e.target.closest('[data-fcv-zoom]');
            if (!imgBtn) return;
            const src = imgBtn.getAttribute('data-fcv-zoom');
            const cap = imgBtn.getAttribute('data-fcv-caption') || '';
            lightbox.querySelector('#fcvLightboxImg').src = src;
            lightbox.querySelector('#fcvLightboxCaption').textContent = cap;
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
        });

        return modal;
    }

    window.openFaceCaptureModal = async function ({ userId, date, employeeName }) {
        const modal = ensureModal();
        const titleEl = modal.querySelector('#fcvTitle');
        const subEl   = modal.querySelector('#fcvSubtitle');
        const bodyEl  = modal.querySelector('#fcvBody');

        titleEl.textContent = employeeName ? `Captured Photos · ${employeeName}` : 'Captured Face Photos';
        subEl.textContent   = fmtDateNice(date);
        bodyEl.innerHTML = `
            <div class="py-12 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 block text-violet-500"></i>
                <span class="text-sm font-medium">Loading captured photos...</span>
            </div>
        `;

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        try {
            const params = new URLSearchParams({ action: 'list', user_id: String(userId || ''), date: String(date || '') });
            const res = await fetch(`${API_URL}?${params.toString()}`, { credentials: 'same-origin' });
            const json = await res.json();
            if (!json.success) {
                throw new Error(json.error || 'Failed to load captured photos.');
            }

            const data = json.data || {};
            const captures = data.captures || [];
            if (data.employee_name) {
                titleEl.textContent = `Captured Photos · ${data.employee_name}`;
            }

            if (captures.length === 0) {
                bodyEl.innerHTML = `
                    <div class="py-12 text-center text-slate-400">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 mx-auto mb-3 flex items-center justify-center text-xl">
                            <i class="fa-regular fa-image"></i>
                        </div>
                        <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">No captured face photos found</p>
                        <p class="text-xs text-slate-400 mt-1">Photos are saved automatically for face kiosk scans taken after snapshot capture was enabled.</p>
                    </div>
                `;
                return;
            }

            bodyEl.innerHTML = `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    ${captures.map(c => {
                        const punchLabel = PUNCH_LABELS[c.punch_type] || c.punch_type || 'Face Scan';
                        const isAccepted = c.status === 'accepted';
                        const statusPill = isAccepted
                            ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-check text-[9px]"></i> Accepted</span>'
                            : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-xmark text-[9px]"></i> Rejected</span>';
                        const simPct = Math.round((c.similarity_score || 0) * 100);
                        const livePct = Math.round((c.liveness_score || 0) * 100);
                        const timeLabel = fmtTimeFromMysql(c.created_at);
                        const caption = `${punchLabel} · ${timeLabel} · ${isAccepted ? 'Accepted' : 'Rejected'}`;

                        const mediaHtml = c.has_image && c.image_url
                            ? `<button type="button" data-fcv-zoom="${esc(c.image_url)}" data-fcv-caption="${esc(caption)}"
                                    class="group relative block w-full aspect-[4/3] bg-slate-900 overflow-hidden cursor-zoom-in">
                                    <img src="${esc(c.image_url)}" alt="${esc(caption)}" loading="lazy"
                                        class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-200" />
                                    <span class="absolute bottom-2 right-2 px-2 py-1 rounded-lg bg-black/60 text-white text-[10px] font-semibold opacity-0 group-hover:opacity-100 transition">
                                        <i class="fa-solid fa-magnifying-glass-plus mr-1"></i>Zoom
                                    </span>
                               </button>`
                            : `<div class="w-full aspect-[4/3] bg-slate-100 dark:bg-slate-800 flex flex-col items-center justify-center text-slate-400 text-xs gap-1.5">
                                    <i class="fa-regular fa-image text-xl opacity-50"></i>
                                    <span>Photo file unavailable</span>
                               </div>`;

                        return `
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50/50 dark:bg-slate-800/40 flex flex-col">
                                ${mediaHtml}
                                <div class="p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">
                                            <i class="fa-solid fa-clock text-violet-500 mr-1"></i>${esc(punchLabel)}
                                        </span>
                                        ${statusPill}
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                        <span>${esc(timeLabel)}</span>
                                        <span class="font-mono">Match ${simPct}% &middot; Live ${livePct}%</span>
                                    </div>
                                    ${!isAccepted && c.reason ? `<div class="text-[11px] text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 px-2 py-1 rounded-lg">${esc(c.reason)}</div>` : ''}
                                </div>
                            </div>
                        `;
                    }).join('')}
                </div>
            `;
        } catch (err) {
            bodyEl.innerHTML = `
                <div class="py-10 text-center text-rose-500 font-semibold text-sm">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>${esc(err.message)}
                </div>
            `;
        }
    };

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-face-capture-user]');
        if (!trigger) return;
        e.preventDefault();
        window.openFaceCaptureModal({
            userId: trigger.getAttribute('data-face-capture-user') || '',
            date: trigger.getAttribute('data-face-capture-date') || '',
            employeeName: trigger.getAttribute('data-face-capture-name') || ''
        });
    });
})();
