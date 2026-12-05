/**
 * BestQPaginator — Lightweight, zero-dependency client-side pagination engine
 * designed to work seamlessly alongside live search, status filters (.hidden),
 * and dual Grid/List views without class collisions (uses .bq-page-hidden).
 */
(function () {
    const instances = new Map();

    function resolveElements(selector) {
        if (!selector) return [];
        if (typeof selector === 'function') {
            return Array.from(selector() || []);
        }
        return Array.from(document.querySelectorAll(selector));
    }

    function buildPageNumbers(current, total) {
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }

        const pages = [1];
        if (current > 3) {
            pages.push('...');
        }

        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);
        for (let p = start; p <= end; p++) {
            pages.push(p);
        }

        if (current < total - 2) {
            pages.push('...');
        }
        pages.push(total);

        return pages;
    }

    function renderBar(inst, totalMatched, startIdx, endIdx, totalPages) {
        const bar = document.getElementById(inst.barId);
        if (!bar) return;

        if (totalMatched === 0) {
            bar.classList.add('hidden');
            bar.innerHTML = '';
            return;
        }

        bar.classList.remove('hidden');

        const perPageSelectHtml = inst.perPageOptions && inst.perPageOptions.length > 1
            ? `
                <select aria-label="Jumlah data per halaman"
                        onchange="window.BestQPaginator.setPerPage('${inst.id}', this.value)"
                        class="px-2 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium focus:outline-none focus:border-blue-500 cursor-pointer">
                    ${inst.perPageOptions.map(opt => `<option value="${opt}" ${opt === inst.perPage ? 'selected' : ''}>${opt} / hal</option>`).join('')}
                </select>
            `
            : '';

        const pages = buildPageNumbers(inst.currentPage, totalPages);
        const pageButtonsHtml = pages.map(p => {
            if (p === '...') {
                return '<span class="px-2 py-1 text-xs text-slate-400 select-none">...</span>';
            }
            const isActive = p === inst.currentPage;
            return `
                <button type="button"
                        onclick="window.BestQPaginator.goTo('${inst.id}', ${p})"
                        class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-semibold transition cursor-pointer ${
                            isActive
                                ? 'bg-blue-600 text-white shadow-2xs'
                                : 'bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80'
                        }">
                    ${p}
                </button>
            `;
        }).join('');

        const prevDisabled = inst.currentPage <= 1;
        const nextDisabled = inst.currentPage >= totalPages;

        bar.innerHTML = `
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 w-full">
                <div class="flex items-center gap-2.5 flex-wrap text-xs text-slate-500">
                    <span>
                        Menampilkan <strong class="text-slate-800">${startIdx + 1}&ndash;${endIdx}</strong> dari <strong class="text-slate-800">${totalMatched}</strong> ${inst.itemLabel}
                    </span>
                    ${perPageSelectHtml}
                </div>
                <div class="flex items-center gap-1 flex-wrap">
                    <button type="button"
                            ${prevDisabled ? 'disabled' : `onclick="window.BestQPaginator.goTo('${inst.id}', ${inst.currentPage - 1})"`}
                            class="h-7 px-2.5 rounded-lg text-xs font-semibold border transition ${
                                prevDisabled
                                    ? 'bg-slate-50 text-slate-300 border-slate-200/70 cursor-not-allowed'
                                    : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200/80 cursor-pointer'
                            }">
                        Sebelumnya
                    </button>
                    ${pageButtonsHtml}
                    <button type="button"
                            ${nextDisabled ? 'disabled' : `onclick="window.BestQPaginator.goTo('${inst.id}', ${inst.currentPage + 1})"`}
                            class="h-7 px-2.5 rounded-lg text-xs font-semibold border transition ${
                                nextDisabled
                                    ? 'bg-slate-50 text-slate-300 border-slate-200/70 cursor-not-allowed'
                                    : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200/80 cursor-pointer'
                            }">
                        Berikutnya
                    </button>
                </div>
            </div>
        `;
    }

    function applyPagination(inst, resetPage = false) {
        if (resetPage) {
            inst.currentPage = 1;
        }

        const primaryItems = resolveElements(inst.itemSelector);
        const secondaryItems = resolveElements(inst.secondaryItemSelector);

        // Only paginate items that pass active search/filter (i.e. not .hidden)
        const matchedPrimary = [];
        primaryItems.forEach((el, idx) => {
            if (!el.classList.contains('hidden')) {
                matchedPrimary.push({ el, idx });
            } else {
                el.classList.remove('bq-page-hidden');
            }
        });

        const totalMatched = matchedPrimary.length;
        const totalPages = Math.max(1, Math.ceil(totalMatched / inst.perPage));
        if (inst.currentPage > totalPages) {
            inst.currentPage = totalPages;
        }
        if (inst.currentPage < 1) {
            inst.currentPage = 1;
        }

        const startIdx = (inst.currentPage - 1) * inst.perPage;
        const endIdx = Math.min(startIdx + inst.perPage, totalMatched);

        const visibleIndices = new Set();
        matchedPrimary.forEach((entry, matchPos) => {
            const inPage = matchPos >= startIdx && matchPos < endIdx;
            entry.el.classList.toggle('bq-page-hidden', !inPage);
            if (inPage) {
                visibleIndices.add(entry.idx);
            }
        });

        // Synchronize paired view (e.g., Grid + List views)
        if (secondaryItems.length > 0) {
            const matchedSecondary = [];
            secondaryItems.forEach((el, idx) => {
                if (!el.classList.contains('hidden')) {
                    matchedSecondary.push({ el, idx });
                } else {
                    el.classList.remove('bq-page-hidden');
                }
            });

            matchedSecondary.forEach((entry, matchPos) => {
                const inPage = matchPos >= startIdx && matchPos < endIdx;
                entry.el.classList.toggle('bq-page-hidden', !inPage);
            });
        }

        renderBar(inst, totalMatched, startIdx, endIdx, totalPages);

        if (typeof inst.onPageChange === 'function') {
            inst.onPageChange(inst.currentPage, totalPages, totalMatched);
        }
    }

    window.BestQPaginator = {
        register(config) {
            if (!config || !config.id) return null;
            const inst = {
                id: String(config.id),
                itemSelector: config.itemSelector,
                secondaryItemSelector: config.secondaryItemSelector || null,
                barId: config.barId,
                perPage: Number(config.perPage) || 10,
                perPageOptions: Array.isArray(config.perPageOptions) ? config.perPageOptions : [10, 25, 50],
                itemLabel: config.itemLabel || 'data',
                currentPage: 1,
                onPageChange: config.onPageChange || null,
            };
            instances.set(inst.id, inst);
            applyPagination(inst, false);
            return inst;
        },

        refresh(id, resetPage = false) {
            const inst = instances.get(String(id));
            if (inst) {
                applyPagination(inst, resetPage);
            }
        },

        goTo(id, page) {
            const inst = instances.get(String(id));
            if (!inst) return;
            inst.currentPage = Number(page) || 1;
            applyPagination(inst, false);
        },

        setPerPage(id, perPage) {
            const inst = instances.get(String(id));
            if (!inst) return;
            inst.perPage = Math.max(1, Number(perPage) || 10);
            inst.currentPage = 1;
            applyPagination(inst, false);
        },
    };
})();
