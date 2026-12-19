// assets/js/searchable_select.js
// Lightweight, dark-mode-ready searchable dropdown enhancer for <select> elements

(function () {
    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    window.enhanceSearchableSelect = function (selectEl, opts = {}) {
        if (!selectEl || selectEl.dataset.searchableEnhanced === '1') return null;
        selectEl.dataset.searchableEnhanced = '1';

        const placeholder = opts.placeholder || '— Select an option —';
        const searchPlaceholder = opts.searchPlaceholder || 'Search...';
        const emptyText = opts.emptyText || 'No matching options found.';

        // Hide native select while keeping it in the DOM for form submission & existing JS
        selectEl.classList.add('sr-only');
        selectEl.tabIndex = -1;

        const wrap = document.createElement('div');
        wrap.className = 'relative w-full';
        selectEl.parentNode.insertBefore(wrap, selectEl);
        wrap.appendChild(selectEl);

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'input text-sm font-medium flex items-center justify-between gap-2 text-left cursor-pointer';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML = `
            <span data-ss-label class="truncate text-slate-400">${esc(placeholder)}</span>
            <span class="flex items-center gap-1.5 shrink-0">
                <span data-ss-clear class="hidden w-5 h-5 rounded-md hover:bg-slate-200/70 dark:hover:bg-slate-700 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 inline-flex items-center justify-center text-xs" title="Clear selection">
                    <i class="fa-solid fa-xmark"></i>
                </span>
                <i data-ss-caret class="fa-solid fa-chevron-down text-[11px] text-slate-400 transition-transform duration-150"></i>
            </span>
        `;
        wrap.appendChild(trigger);

        const panel = document.createElement('div');
        panel.className = 'hidden absolute left-0 right-0 mt-1.5 z-50 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl overflow-hidden';
        panel.innerHTML = `
            <div class="p-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input type="text" data-ss-search autocomplete="off"
                        class="w-full pl-8 pr-3 py-1.5 text-xs sm:text-sm rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        placeholder="${esc(searchPlaceholder)}" />
                </div>
            </div>
            <div data-ss-list role="listbox" class="max-h-64 overflow-y-auto py-1 divide-y divide-slate-50 dark:divide-slate-800/60"></div>
        `;
        wrap.appendChild(panel);

        const labelEl = trigger.querySelector('[data-ss-label]');
        const clearEl = trigger.querySelector('[data-ss-clear]');
        const caretEl = trigger.querySelector('[data-ss-caret]');
        const searchEl = panel.querySelector('[data-ss-search]');
        const listEl = panel.querySelector('[data-ss-list]');

        let isOpen = false;
        let activeIdx = -1;
        let filteredOptions = [];

        function getAllOptions() {
            return Array.from(selectEl.options).map(opt => ({
                value: opt.value,
                text: (opt.textContent || '').trim(),
                disabled: opt.disabled
            }));
        }

        function syncLabel() {
            const selectedOpt = selectEl.options[selectEl.selectedIndex];
            const val = selectEl.value;
            if (selectedOpt && val !== '') {
                labelEl.textContent = (selectedOpt.textContent || '').trim();
                labelEl.classList.remove('text-slate-400');
                labelEl.classList.add('text-slate-800', 'dark:text-slate-100');
                clearEl.classList.remove('hidden');
            } else {
                labelEl.textContent = (selectedOpt && selectedOpt.textContent.trim()) ? selectedOpt.textContent.trim() : placeholder;
                labelEl.classList.add('text-slate-400');
                labelEl.classList.remove('text-slate-800', 'dark:text-slate-100');
                clearEl.classList.add('hidden');
            }
        }

        function renderList() {
            const q = searchEl.value.trim().toLowerCase();
            const all = getAllOptions();
            filteredOptions = all.filter(o => {
                if (!q) return true;
                if (o.value === '') return false;
                return o.text.toLowerCase().includes(q) || o.value.toLowerCase().includes(q);
            });

            if (filteredOptions.length === 0) {
                listEl.innerHTML = `<div class="px-3.5 py-6 text-center text-xs text-slate-400">${esc(emptyText)}</div>`;
                activeIdx = -1;
                return;
            }

            const curVal = selectEl.value;
            listEl.innerHTML = filteredOptions.map((o, idx) => {
                const isSelected = o.value === curVal && o.value !== '';
                const isActive = idx === activeIdx;
                const baseCls = isSelected
                    ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-semibold'
                    : (isActive
                        ? 'bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-white'
                        : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/70');
                const mutedCls = o.value === '' ? 'text-slate-400 italic' : '';
                return `
                    <button type="button" role="option" data-ss-idx="${idx}" data-ss-val="${esc(o.value)}"
                        class="w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between gap-2 transition-colors ${baseCls} ${mutedCls}">
                        <span class="truncate">${esc(o.text)}</span>
                        ${isSelected ? '<i class="fa-solid fa-check text-[11px] text-indigo-600 dark:text-indigo-400 shrink-0"></i>' : ''}
                    </button>`;
            }).join('');
        }

        function open() {
            if (isOpen) return;
            isOpen = true;
            panel.classList.remove('hidden');
            caretEl.classList.add('rotate-180');
            trigger.setAttribute('aria-expanded', 'true');
            searchEl.value = '';
            activeIdx = -1;
            renderList();
            setTimeout(() => searchEl.focus(), 10);
        }

        function close() {
            if (!isOpen) return;
            isOpen = false;
            panel.classList.add('hidden');
            caretEl.classList.remove('rotate-180');
            trigger.setAttribute('aria-expanded', 'false');
        }

        function chooseValue(val) {
            selectEl.value = val;
            syncLabel();
            close();
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        }

        trigger.addEventListener('click', (e) => {
            if (e.target.closest('[data-ss-clear]')) {
                e.stopPropagation();
                chooseValue('');
                return;
            }
            e.stopPropagation();
            isOpen ? close() : open();
        });

        searchEl.addEventListener('input', () => {
            activeIdx = 0;
            renderList();
        });

        searchEl.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                close();
                trigger.focus();
                return;
            }
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (filteredOptions.length > 0) {
                    activeIdx = (activeIdx + 1) % filteredOptions.length;
                    renderList();
                    const activeEl = listEl.querySelector(`[data-ss-idx="${activeIdx}"]`);
                    if (activeEl) activeEl.scrollIntoView({ block: 'nearest' });
                }
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (filteredOptions.length > 0) {
                    activeIdx = (activeIdx - 1 + filteredOptions.length) % filteredOptions.length;
                    renderList();
                    const activeEl = listEl.querySelector(`[data-ss-idx="${activeIdx}"]`);
                    if (activeEl) activeEl.scrollIntoView({ block: 'nearest' });
                }
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                if (filteredOptions.length > 0) {
                    const pick = filteredOptions[activeIdx >= 0 ? activeIdx : 0];
                    if (pick) chooseValue(pick.value);
                }
            }
        });

        listEl.addEventListener('click', (e) => {
            const item = e.target.closest('button[data-ss-val]');
            if (!item) return;
            chooseValue(item.getAttribute('data-ss-val') || '');
        });

        document.addEventListener('click', (e) => {
            if (isOpen && !wrap.contains(e.target)) {
                close();
            }
        });

        // Keep synced when options or value are updated programmatically
        selectEl.addEventListener('change', syncLabel);
        const mo = new MutationObserver(() => {
            syncLabel();
            if (isOpen) renderList();
        });
        mo.observe(selectEl, { childList: true, subtree: true });

        // Proxy focus() onto trigger button
        selectEl.focus = function () {
            trigger.focus();
        };

        syncLabel();
        return { open, close, sync: syncLabel };
    };
})();
