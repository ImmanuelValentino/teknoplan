/* ==========================================================================
   TEKNOPLAN — Multi-View Renderer (Table, Calendar, Dashboard SVG Charts)
   Zero External Chart Library, Zero Emoji
   ========================================================================== */
(function () {
    'use strict';

    let tableSort = { key: 'list', dir: 1 };
    let calCursor = new Date();

    function render(view) {
        if (view === 'table') renderTableView();
        else if (view === 'calendar') renderCalendarView();
        else if (view === 'dashboard') renderDashboardView();
    }

    /* ---------------- 1. Table View ---------------- */
    function renderTableView() {
        const TP = window.TP;
        const bd = TP.state.boardData;
        const el = document.getElementById('viewTable');
        if (!bd || !el) return;

        const listsById = Object.fromEntries(bd.lists.map((l) => [l.id, l]));
        const labelsById = Object.fromEntries(bd.labels.map((l) => [l.id, l]));
        const membersById = Object.fromEntries(bd.members.map((m) => [m.id, m]));
        const cards = TP.getFilteredCards().slice();

        cards.sort((a, b) => {
            let va = '', vb = '';
            if (tableSort.key === 'id') return (a.id - b.id) * tableSort.dir;
            if (tableSort.key === 'title') { va = a.title.toLowerCase(); vb = b.title.toLowerCase(); }
            else if (tableSort.key === 'list') { va = (listsById[a.list_id]?.title || '').toLowerCase(); vb = (listsById[b.list_id]?.title || '').toLowerCase(); }
            else if (tableSort.key === 'due') { va = a.due_date || '9999-12-31'; vb = b.due_date || '9999-12-31'; }
            return va.localeCompare(vb) * tableSort.dir;
        });

        el.innerHTML = `
            <div class="tp-table-wrap">
                <table class="tp-data-table">
                    <thead>
                        <tr>
                            <th data-sort="id">ID</th>
                            <th data-sort="title">Judul Kartu</th>
                            <th data-sort="list">Kolom List</th>
                            <th>Label</th>
                            <th>Anggota</th>
                            <th>Checklist</th>
                            <th data-sort="due">Tenggat Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${cards.length ? cards.map((c) => {
                            const due = TP.dueStatus(c);
                            const cl = c.checklist_summary || { done: 0, total: 0 };
                            return `
                                <tr data-open-card="${c.id}">
                                    <td class="tp-mono">#TP-${c.id}</td>
                                    <td><strong>${TP.esc(c.title)}</strong></td>
                                    <td>${TP.esc(listsById[c.list_id]?.title || '-')}</td>
                                    <td><div class="tp-card-labels" style="margin:0;">${(c.label_ids || []).map((id) => { const l = labelsById[id]; return l ? `<span class="tp-label-chip" style="background:${TP.esc(l.color_hex)}" data-pattern="${TP.esc(l.pattern_type || 'solid')}">${TP.esc(l.name)}</span>` : ''; }).join('')}</div></td>
                                    <td><div class="tp-avatar-stack">${(c.member_ids || []).map((id) => TP.avatarHtml(membersById[id], 'tp-avatar-sm')).join('')}</div></td>
                                    <td class="tp-mono">${cl.total > 0 ? `${cl.done}/${cl.total}` : '-'}</td>
                                    <td>${due ? `<span class="tp-badge tp-mono tp-badge-due-${due.key}">${TP.esc(TP.formatDateShort(c.due_date))} (${due.label})</span>` : '<span class="tp-muted">-</span>'}</td>
                                </tr>
                            `;
                        }).join('') : '<tr><td colspan="7" class="tp-muted">Tidak ada kartu yang cocok dengan filter saat ini.</td></tr>'}
                    </tbody>
                </table>
            </div>
        `;

        el.querySelectorAll('th[data-sort]').forEach((th) => {
            th.addEventListener('click', () => {
                const k = th.dataset.sort;
                if (tableSort.key === k) tableSort.dir *= -1;
                else tableSort = { key: k, dir: 1 };
                renderTableView();
            });
        });
        el.querySelectorAll('tr[data-open-card]').forEach((tr) => {
            tr.addEventListener('click', () => window.TPCardModal?.open(Number(tr.dataset.openCard)));
        });
    }

    /* ---------------- 2. Calendar View ---------------- */
    function renderCalendarView() {
        const TP = window.TP;
        const bd = TP.state.boardData;
        const el = document.getElementById('viewCalendar');
        if (!bd || !el) return;

        const year = calCursor.getFullYear();
        const month = calCursor.getMonth();
        const firstDay = new Date(year, month, 1);
        const startDow = firstDay.getDay();
        const startDate = new Date(year, month, 1 - startDow);
        const todayStr = new Date().toISOString().slice(0, 10);

        const cardsByDate = {};
        TP.getFilteredCards().forEach((c) => {
            if (!c.due_date) return;
            const dKey = String(c.due_date).slice(0, 10);
            (cardsByDate[dKey] = cardsByDate[dKey] || []).push(c);
        });

        const monthLabel = firstDay.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        const dows = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        let cells = '';
        for (let i = 0; i < 42; i++) {
            const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            const iso = `${y}-${m}-${day}`;
            const isOther = d.getMonth() !== month;
            const isToday = iso === todayStr;
            const dayCards = cardsByDate[iso] || [];
            cells += `
                <div class="tp-cal-cell ${isOther ? 'other-month' : ''} ${isToday ? 'today' : ''}">
                    <div class="tp-cal-day tp-mono">${d.getDate()}</div>
                    ${dayCards.map((c) => {
                        const due = TP.dueStatus(c);
                        const borderCol = due?.key === 'completed' ? 'var(--tp-success)' : (due?.key === 'overdue' ? 'var(--tp-danger)' : 'var(--tp-accent)');
                        return `<div class="tp-cal-event" style="border-left-color:${borderCol}" data-cal-card="${c.id}" title="${TP.esc(c.title)}">${TP.esc(c.title)}</div>`;
                    }).join('')}
                </div>
            `;
        }

        el.innerHTML = `
            <div class="tp-cal-head">
                <h2 style="margin:0;text-transform:capitalize;">${TP.esc(monthLabel)}</h2>
                <div class="tp-inline-form">
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm" id="calPrevBtn">Bulan Lalu</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm" id="calTodayBtn">Hari Ini</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm" id="calNextBtn">Bulan Depan</button>
                </div>
            </div>
            <div class="tp-cal-grid">
                ${dows.map((x) => `<div class="tp-cal-dow">${x}</div>`).join('')}
                ${cells}
            </div>
        `;

        document.getElementById('calPrevBtn').addEventListener('click', () => { calCursor = new Date(year, month - 1, 1); renderCalendarView(); });
        document.getElementById('calNextBtn').addEventListener('click', () => { calCursor = new Date(year, month + 1, 1); renderCalendarView(); });
        document.getElementById('calTodayBtn').addEventListener('click', () => { calCursor = new Date(); renderCalendarView(); });
        el.querySelectorAll('[data-cal-card]').forEach((ev) => {
            ev.addEventListener('click', () => window.TPCardModal?.open(Number(ev.dataset.calCard)));
        });
    }

    /* ---------------- 3. Dashboard View (Pure Inline SVG Charts) ---------------- */
    function renderBarChartSvg(items, accentColor) {
        const TP = window.TP;
        if (!items.length) return '<div class="tp-muted">Belum ada data.</div>';
        const maxVal = Math.max(1, ...items.map((i) => i.value));
        const rowH = 30;
        const h = items.length * rowH + 14;
        const bars = items.map((it, idx) => {
            const y = idx * rowH + 6;
            const wPct = Math.round((it.value / maxVal) * 180);
            return `
                <text x="0" y="${y + 15}" fill="currentColor" font-size="12">${TP.esc(it.label.slice(0, 18))}</text>
                <rect x="132" y="${y + 3}" width="${Math.max(4, wPct)}" height="16" rx="3" fill="${TP.esc(it.color || accentColor)}"/>
                <text x="${138 + Math.max(4, wPct)}" y="${y + 15}" fill="currentColor" font-size="12" font-family="monospace">${it.value}</text>
            `;
        }).join('');
        return `<svg viewBox="0 0 360 ${h}" width="100%" height="${h}" role="img" aria-label="Grafik distribusi kartu">${bars}</svg>`;
    }

    function renderDashboardView() {
        const TP = window.TP;
        const bd = TP.state.boardData;
        const el = document.getElementById('viewDashboard');
        if (!bd || !el) return;

        const cards = TP.getFilteredCards();
        const activeLists = bd.lists.filter((l) => !l.is_archived);
        let completed = 0, overdue = 0, dueSoon = 0, upcoming = 0, noDue = 0;
        let clDone = 0, clTotal = 0;

        cards.forEach((c) => {
            const st = TP.dueStatus(c);
            if (!st) noDue++;
            else if (st.key === 'completed') completed++;
            else if (st.key === 'overdue') overdue++;
            else if (st.key === 'due_soon') dueSoon++;
            else upcoming++;
            clDone += c.checklist_summary?.done || 0;
            clTotal += c.checklist_summary?.total || 0;
        });

        const byList = activeLists.map((l) => ({
            label: l.title,
            value: cards.filter((c) => c.list_id === l.id).length,
            color: '#ce7c8a',
        }));

        const byLabel = bd.labels.map((l) => ({
            label: l.name || l.color_hex,
            value: cards.filter((c) => (c.label_ids || []).includes(l.id)).length,
            color: l.color_hex,
        })).filter((x) => x.value > 0);

        const byDue = [
            { label: 'Selesai', value: completed, color: '#2f9e66' },
            { label: 'Terlambat', value: overdue, color: '#d9141d' },
            { label: 'Segera (24 jam)', value: dueSoon, color: '#e6a817' },
            { label: 'Mendatang', value: upcoming, color: '#2b7de9' },
            { label: 'Tanpa Tenggat', value: noDue, color: '#68595c' },
        ];

        const clPct = clTotal ? Math.round((clDone / clTotal) * 100) : 0;

        el.innerHTML = `
            <div class="tp-dash-kpi-grid">
                <div class="tp-kpi-card"><div class="tp-muted">Total Kartu Aktif</div><div class="tp-kpi-value">${cards.length}</div></div>
                <div class="tp-kpi-card"><div class="tp-muted">Tenggat Selesai</div><div class="tp-kpi-value" style="color:var(--tp-success);">${completed}</div></div>
                <div class="tp-kpi-card"><div class="tp-muted">Terlambat</div><div class="tp-kpi-value" style="color:var(--tp-danger);">${overdue}</div></div>
                <div class="tp-kpi-card"><div class="tp-muted">Progres Checklist</div><div class="tp-kpi-value">${clPct}%</div><small class="tp-mono tp-muted">${clDone}/${clTotal} item</small></div>
            </div>
            <div class="tp-charts-grid">
                <div class="tp-chart-card">
                    <h3>Kartu per Kolom List</h3>
                    ${renderBarChartSvg(byList, '#ce7c8a')}
                </div>
                <div class="tp-chart-card">
                    <h3>Kartu per Status Tenggat</h3>
                    ${renderBarChartSvg(byDue, '#ce7c8a')}
                </div>
                <div class="tp-chart-card">
                    <h3>Distribusi Label Warna</h3>
                    ${byLabel.length ? renderBarChartSvg(byLabel, '#ce7c8a') : '<div class="tp-muted">Belum ada label yang disematkan pada kartu.</div>'}
                </div>
            </div>
        `;
    }

    window.TPBoardViews = { render };
})();
