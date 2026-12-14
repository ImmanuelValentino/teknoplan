/* ==========================================================================
   TEKNOPLAN — Core App Store, API Client, Theme Sync, Auth, Dashboard & Board
   Zero Build-Step Vanilla ES6+, Zero Emoji
   ========================================================================== */
(function () {
    'use strict';

    const BOOT = window.TEKNOPLAN_BOOT || { basePath: '', csrfToken: '', user: null, boardBgs: { gradients: {}, colors: [] } };
    const BASE = BOOT.basePath || '';

    const TP = {
        boot: BOOT,
        state: {
            boardData: null,
            activeView: 'board',
            filters: { keyword: '', memberId: '', labelId: '', due: '', myCards: false },
            dashboardData: null,
            activeCardId: null,
        },

        url(path) {
            const clean = '/' + String(path || '').replace(/^\/+/, '');
            return BASE + clean;
        },

        esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        async api(endpoint, options = {}) {
            const method = (options.method || 'GET').toUpperCase();
            const headers = Object.assign({}, options.headers || {});
            const isForm = options.body instanceof FormData;
            if (!isForm && method !== 'GET') {
                headers['Content-Type'] = 'application/json';
            }
            if (method !== 'GET') {
                headers['X-CSRF-Token'] = BOOT.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
            }
            const res = await fetch(TP.url(endpoint), {
                method,
                headers,
                credentials: 'same-origin',
                body: isForm ? options.body : (options.body !== undefined ? JSON.stringify(options.body) : undefined),
            });
            let json;
            try {
                json = await res.json();
            } catch (e) {
                throw new Error('Respons server tidak valid (' + res.status + ').');
            }
            if (!res.ok || !json.ok) {
                throw new Error(json.error || 'Permintaan gagal (' + res.status + ').');
            }
            return json.data;
        },

        toast(message, type = 'info') {
            const box = document.getElementById('tpToastContainer');
            if (!box) return;
            const el = document.createElement('div');
            el.className = 'tp-toast ' + type;
            el.textContent = message;
            box.appendChild(el);
            setTimeout(() => {
                el.style.opacity = '0';
                el.style.transition = 'opacity 0.25s';
                setTimeout(() => el.remove(), 260);
            }, 3400);
        },

        bgCss(bgType, bgValue) {
            if (bgType === 'color') return bgValue || '#8f525d';
            if (bgType === 'image' && bgValue) return `url("${TP.esc(bgValue)}")`;
            const grads = (BOOT.boardBgs && BOOT.boardBgs.gradients) || {};
            if (grads[bgValue]) return grads[bgValue].css;
            return 'linear-gradient(135deg, #ce7c8a 0%, #5c4d57 100%)';
        },

        avatarHtml(user, sizeClass = '') {
            if (!user) return '';
            const cls = ('tp-avatar-initials ' + sizeClass).trim();
            if (user.avatar_url) {
                return `<img src="${TP.esc(TP.url('/' + user.avatar_url))}" alt="${TP.esc(user.full_name)}" title="${TP.esc(user.full_name)}" class="tp-avatar-img ${sizeClass}">`;
            }
            const initials = String(user.full_name || user.username || '?').trim().slice(0, 2).toUpperCase();
            return `<span class="${cls}" style="background:${TP.esc(user.avatar_color || '#ce7c8a')}" title="${TP.esc(user.full_name)}">${TP.esc(initials)}</span>`;
        },

        dueStatus(card) {
            if (!card.due_date) return null;
            if (card.is_completed) return { key: 'completed', label: 'Selesai' };
            const due = new Date(card.due_date.replace(' ', 'T'));
            const now = new Date();
            if (isNaN(due.getTime())) return { key: 'upcoming', label: card.due_date };
            const diffMs = due.getTime() - now.getTime();
            if (diffMs < 0) return { key: 'overdue', label: 'Terlambat' };
            if (diffMs <= 24 * 3600 * 1000) return { key: 'due_soon', label: 'Segera' };
            return { key: 'upcoming', label: 'Mendatang' };
        },

        formatDateShort(dt) {
            if (!dt) return '';
            const d = new Date(String(dt).replace(' ', 'T'));
            if (isNaN(d.getTime())) return String(dt).slice(0, 10);
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
        },

        renderSafeMarkdown(raw) {
            const text = String(raw || '').trim();
            if (!text) return '<p class="tp-muted">Belum ada deskripsi. Klik Edit untuk menambahkan catatan berformat Markdown.</p>';
            let html = TP.esc(text);
            html = html.replace(/^### (.+)$/gm, '<h4>$1</h4>');
            html = html.replace(/^## (.+)$/gm, '<h3>$1</h3>');
            html = html.replace(/^# (.+)$/gm, '<h2>$1</h2>');
            html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
            html = html.replace(/\*(.+?)\*/g, '<em>$1</em>');
            html = html.replace(/`([^`]+)`/g, '<code class="tp-mono">$1</code>');
            html = html.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
            html = html.replace(/^- (.+)$/gm, '<li>$1</li>');
            html = html.replace(/(<li>.*<\/li>\n?)+/g, '<ul>$&</ul>');
            html = html.replace(/\n/g, '<br>');
            return html;
        },

        openModal(id) {
            const el = document.getElementById(id);
            if (el) el.hidden = false;
        },

        closeModal(id) {
            const el = document.getElementById(id);
            if (el) el.hidden = true;
            if (id === 'cardDetailModal') {
                TP.state.activeCardId = null;
            }
        },

        canEditBoard() {
            const role = TP.state.boardData?.board?.my_role;
            return (role === 'admin' || role === 'member') && !TP.state.boardData?.board?.is_closed;
        },

        isBoardAdmin() {
            return TP.state.boardData?.board?.my_role === 'admin';
        },

        getFilteredCards() {
            const bd = TP.state.boardData;
            if (!bd) return [];
            const f = TP.state.filters;
            const myId = BOOT.user ? Number(BOOT.user.id) : 0;
            return bd.cards.filter((c) => {
                if (c.is_archived) return false;
                if (f.keyword) {
                    const kw = f.keyword.toLowerCase();
                    if (!c.title.toLowerCase().includes(kw) && !(c.description || '').toLowerCase().includes(kw)) return false;
                }
                if (f.myCards && myId && !(c.member_ids || []).includes(myId)) return false;
                if (f.memberId && !(c.member_ids || []).includes(Number(f.memberId))) return false;
                if (f.labelId && !(c.label_ids || []).includes(Number(f.labelId))) return false;
                if (f.due) {
                    const st = TP.dueStatus(c);
                    if (f.due === 'no_due' && c.due_date) return false;
                    if (f.due !== 'no_due' && (!st || st.key !== f.due)) return false;
                }
                return true;
            });
        },
    };

    window.TP = TP;

    /* ---------------- Theme Sync (teknoplan-theme) ---------------- */
    function initTheme() {
        const apply = (theme) => {
            document.documentElement.dataset.theme = theme === 'dark' ? 'dark' : 'light';
        };
        const btn = document.getElementById('themeToggleBtn');
        if (btn) {
            btn.addEventListener('click', () => {
                const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
                apply(next);
                try { localStorage.setItem('teknoplan-theme', next); } catch (e) {}
            });
        }
        window.addEventListener('storage', (ev) => {
            if (ev.key === 'teknoplan-theme' && ev.newValue) apply(ev.newValue);
        });
    }

    /* ---------------- Global Navbar, Dropdowns, Search & Notifications ---------------- */
    function initNavbar() {
        document.querySelectorAll('[data-dropdown-trigger]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const key = btn.dataset.dropdownTrigger;
                const menu = document.querySelector(`[data-dropdown-menu="${key}"]`);
                const wasHidden = menu.hidden;
                document.querySelectorAll('[data-dropdown-menu]').forEach((m) => (m.hidden = true));
                menu.hidden = !wasHidden;
                btn.setAttribute('aria-expanded', String(!menu.hidden));
                if (key === 'notifications' && !menu.hidden) loadNotifications();
                if ((key === 'workspaces' || key === 'starred') && !menu.hidden) loadNavQuickData();
            });
        });

        document.addEventListener('click', () => {
            document.querySelectorAll('[data-dropdown-menu]').forEach((m) => (m.hidden = true));
            const sp = document.getElementById('globalSearchResults');
            if (sp) sp.hidden = true;
        });

        document.querySelectorAll('[data-dropdown-menu]').forEach((m) => {
            m.addEventListener('click', (e) => e.stopPropagation());
        });

        // Close modals on backdrop or close button
        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', () => TP.closeModal(btn.dataset.closeModal));
        });
        document.querySelectorAll('.tp-modal-backdrop').forEach((bd) => {
            bd.addEventListener('click', (e) => {
                if (e.target === bd) TP.closeModal(bd.id);
            });
        });

        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                try {
                    const res = await TP.api('/api/auth.php?action=logout', { method: 'POST', body: {} });
                    window.location.href = res.redirect || TP.url('/login');
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        }

        const navCreateBtn = document.getElementById('navCreateBoardBtn');
        if (navCreateBtn) {
            navCreateBtn.addEventListener('click', () => {
                if (document.body.dataset.page === 'dashboard') {
                    TP.openModal('createBoardModal');
                } else {
                    window.location.href = TP.url('/dashboard?create=1');
                }
            });
        }

        // Global Search (/)
        const searchInput = document.getElementById('globalSearchInput');
        const searchPop = document.getElementById('globalSearchResults');
        if (searchInput && searchPop) {
            let timer = null;
            searchInput.addEventListener('click', (e) => e.stopPropagation());
            searchPop.addEventListener('click', (e) => e.stopPropagation());
            searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                const q = searchInput.value.trim();
                if (q.length < 2) {
                    searchPop.hidden = true;
                    return;
                }
                timer = setTimeout(async () => {
                    try {
                        const data = await TP.api('/api/search_notif.php?action=global_search&q=' + encodeURIComponent(q));
                        let html = '';
                        if (data.boards.length) {
                            html += '<div class="tp-dropdown-title">Papan</div>';
                            data.boards.forEach((b) => {
                                html += `<a class="tp-dropdown-item" href="${TP.esc(TP.url('/board/' + b.slug))}"><strong>${TP.esc(b.title)}</strong> <span class="tp-muted">(${TP.esc(b.workspace_name)})</span></a>`;
                            });
                        }
                        if (data.cards.length) {
                            html += '<div class="tp-dropdown-title">Kartu Tugas</div>';
                            data.cards.forEach((c) => {
                                html += `<a class="tp-dropdown-item" href="${TP.esc(TP.url('/board/' + c.board_slug))}#card-${c.id}"><span>${TP.esc(c.title)} <small class="tp-muted">di ${TP.esc(c.board_title)} / ${TP.esc(c.list_title)}</small></span></a>`;
                            });
                        }
                        if (!html) html = '<div class="tp-muted tp-pad-sm">Tidak ditemukan hasil untuk "' + TP.esc(q) + '".</div>';
                        searchPop.innerHTML = html;
                        searchPop.hidden = false;
                    } catch (err) {
                        searchPop.innerHTML = '<div class="tp-danger-text tp-pad-sm">' + TP.esc(err.message) + '</div>';
                        searchPop.hidden = false;
                    }
                }, 220);
            });
        }

        const markAllBtn = document.getElementById('markAllNotifBtn');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', async () => {
                try {
                    await TP.api('/api/search_notif.php?action=mark_all_read', { method: 'POST', body: {} });
                    loadNotifications();
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        }

        if (BOOT.user) {
            loadNotifications();
        }
    }

    async function loadNavQuickData() {
        try {
            const data = TP.state.dashboardData || await TP.api('/api/boards.php?action=list_dashboard');
            const wsList = document.getElementById('navWorkspaceList');
            const stList = document.getElementById('navStarredList');
            if (wsList) {
                wsList.innerHTML = data.workspaces.map((w) =>
                    `<a class="tp-dropdown-item" href="${TP.esc(TP.url('/dashboard'))}">${TP.esc(w.name)}</a>`
                ).join('') || '<div class="tp-muted tp-pad-sm">Belum ada Workspace.</div>';
            }
            if (stList) {
                stList.innerHTML = data.starred.map((b) =>
                    `<a class="tp-dropdown-item" href="${TP.esc(TP.url('/board/' + b.slug))}">${TP.esc(b.title)}</a>`
                ).join('') || '<div class="tp-muted tp-pad-sm">Belum ada papan berbintang.</div>';
            }
        } catch (e) {}
    }

    async function loadNotifications() {
        try {
            const data = await TP.api('/api/search_notif.php?action=list_notifications');
            const badge = document.getElementById('notifBadge');
            const list = document.getElementById('notifList');
            if (badge) {
                badge.textContent = String(data.unread_count || 0);
                badge.hidden = !data.unread_count;
            }
            if (list) {
                if (!data.notifications.length) {
                    list.innerHTML = '<div class="tp-muted tp-pad-sm">Belum ada notifikasi.</div>';
                } else {
                    list.innerHTML = data.notifications.map((n) => `
                        <div class="tp-notif-item ${n.is_read ? '' : 'unread'}" data-notif-id="${n.id}" data-board-slug="${TP.esc(n.board_slug || '')}" data-card-id="${n.card_id || ''}">
                            <div>${TP.esc(n.message)}</div>
                            <small class="tp-mono tp-muted">${TP.esc(n.created_at)}</small>
                        </div>
                    `).join('');
                    list.querySelectorAll('.tp-notif-item').forEach((item) => {
                        item.addEventListener('click', async () => {
                            await TP.api('/api/search_notif.php?action=mark_read', { method: 'POST', body: { notification_id: Number(item.dataset.notifId) } });
                            if (item.dataset.boardSlug) {
                                const hash = item.dataset.cardId ? '#card-' + item.dataset.cardId : '';
                                window.location.href = TP.url('/board/' + item.dataset.boardSlug) + hash;
                            } else {
                                loadNotifications();
                            }
                        });
                    });
                }
            }
        } catch (e) {}
    }

    /* ---------------- Auth Page ---------------- */
    function initAuthPage() {
        const errBox = document.getElementById('authErrorBox');
        const showErr = (msg) => {
            if (!errBox) return;
            errBox.textContent = msg;
            errBox.hidden = false;
        };

        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                errBox.hidden = true;
                try {
                    const res = await TP.api('/api/auth.php?action=login', {
                        method: 'POST',
                        body: {
                            identity: document.getElementById('loginIdentity').value,
                            password: document.getElementById('loginPassword').value,
                        },
                    });
                    window.location.href = res.redirect || TP.url('/dashboard');
                } catch (err) {
                    showErr(err.message);
                }
            });
        }

        const regForm = document.getElementById('registerForm');
        if (regForm) {
            regForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                errBox.hidden = true;
                try {
                    const res = await TP.api('/api/auth.php?action=register', {
                        method: 'POST',
                        body: {
                            full_name: document.getElementById('regFullName').value,
                            username: document.getElementById('regUsername').value,
                            email: document.getElementById('regEmail').value,
                            password: document.getElementById('regPassword').value,
                        },
                    });
                    window.location.href = res.redirect || TP.url('/dashboard');
                } catch (err) {
                    showErr(err.message);
                }
            });
        }
    }

    /* ---------------- Profile Page ---------------- */
    function initProfilePage() {
        const alertEl = document.getElementById('profileAlert');
        const profForm = document.getElementById('profileUpdateForm');
        if (profForm) {
            profForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                alertEl.hidden = true;
                try {
                    await TP.api('/api/auth.php?action=update_profile', {
                        method: 'POST',
                        body: {
                            full_name: document.getElementById('profFullName').value,
                            avatar_color: document.getElementById('profAvatarColor').value,
                            current_password: document.getElementById('profCurPass').value,
                            new_password: document.getElementById('profNewPass').value,
                        },
                    });
                    alertEl.className = 'tp-alert tp-alert-success';
                    alertEl.textContent = 'Profil berhasil diperbarui.';
                    alertEl.hidden = false;
                    document.getElementById('profCurPass').value = '';
                    document.getElementById('profNewPass').value = '';
                } catch (err) {
                    alertEl.className = 'tp-alert tp-alert-danger';
                    alertEl.textContent = err.message;
                    alertEl.hidden = false;
                }
            });
        }

        const avForm = document.getElementById('avatarUploadForm');
        if (avForm) {
            avForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fileInput = document.getElementById('avatarFileInput');
                if (!fileInput.files.length) return;
                const fd = new FormData();
                fd.append('avatar', fileInput.files[0]);
                try {
                    const res = await TP.api('/api/auth.php?action=upload_avatar', { method: 'POST', body: fd });
                    document.getElementById('profileAvatarPreview').innerHTML = `<img src="${TP.esc(TP.url('/' + res.avatar_url))}" alt="Avatar">`;
                    TP.toast('Foto avatar berhasil diperbarui.', 'success');
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        }
    }

    /* ---------------- Dashboard Page ---------------- */
    function initDashboardPage() {
        const bgPicker = document.getElementById('cbBgPicker');
        if (bgPicker) renderBgSwatches(bgPicker, 'gradient', 'rose-slate', (t, v) => {
            document.getElementById('cbBgType').value = t;
            document.getElementById('cbBgValue').value = v;
        });

        document.querySelectorAll('[data-dash-tab]').forEach((btn) => {
            btn.addEventListener('click', () => switchDashTab(btn.dataset.dashTab));
        });

        document.getElementById('dashCreateBoardBtn')?.addEventListener('click', () => TP.openModal('createBoardModal'));
        document.getElementById('openCreateWsBtn')?.addEventListener('click', () => TP.openModal('createWsModal'));

        document.getElementById('createWsForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                await TP.api('/api/workspaces.php?action=create', {
                    method: 'POST',
                    body: {
                        name: document.getElementById('cwsName').value,
                        description: document.getElementById('cwsDesc').value,
                    },
                });
                TP.closeModal('createWsModal');
                e.target.reset();
                TP.toast('Workspace baru berhasil dibuat.', 'success');
                loadDashboard();
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        document.getElementById('createBoardForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await TP.api('/api/boards.php?action=create', {
                    method: 'POST',
                    body: {
                        workspace_id: Number(document.getElementById('cbWorkspace').value),
                        title: document.getElementById('cbTitle').value,
                        visibility: document.getElementById('cbVisibility').value,
                        template_id: document.getElementById('cbTemplate').value,
                        bg_type: document.getElementById('cbBgType').value,
                        bg_value: document.getElementById('cbBgValue').value,
                    },
                });
                window.location.href = res.board.url;
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        document.getElementById('wsInviteForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const wsId = Number(document.getElementById('wsInviteId').value);
            try {
                await TP.api('/api/workspaces.php?action=invite_member', {
                    method: 'POST',
                    body: {
                        workspace_id: wsId,
                        identity: document.getElementById('wsInviteIdentity').value,
                        role: document.getElementById('wsInviteRole').value,
                    },
                });
                document.getElementById('wsInviteIdentity').value = '';
                TP.toast('Anggota berhasil ditambahkan ke Workspace.', 'success');
                openWsMembers(wsId);
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        loadDashboard().then(() => {
            if (new URLSearchParams(window.location.search).get('create') === '1') {
                TP.openModal('createBoardModal');
            }
        });
    }

    function switchDashTab(tab) {
        document.getElementById('dashTabBoards').hidden = tab !== 'boards';
        document.getElementById('dashTabTemplates').hidden = tab !== 'templates';
        document.getElementById('dashTabWsMembers').hidden = tab !== 'ws-members';
        document.querySelectorAll('.tp-sidebar-link').forEach((el) => {
            el.classList.toggle('active', el.dataset.dashTab === tab);
        });
    }

    function renderBgSwatches(container, curType, curValue, onSelect) {
        const grads = BOOT.boardBgs?.gradients || {};
        const colors = BOOT.boardBgs?.colors || [];
        let html = '';
        Object.keys(grads).forEach((key) => {
            const sel = curType === 'gradient' && curValue === key ? 'selected' : '';
            html += `<button type="button" class="tp-bg-swatch ${sel}" data-bg-type="gradient" data-bg-value="${TP.esc(key)}" style="background:${grads[key].css}" title="${TP.esc(grads[key].label)}"></button>`;
        });
        colors.forEach((hex) => {
            const sel = curType === 'color' && curValue === hex ? 'selected' : '';
            html += `<button type="button" class="tp-bg-swatch ${sel}" data-bg-type="color" data-bg-value="${TP.esc(hex)}" style="background:${TP.esc(hex)}" title="${TP.esc(hex)}"></button>`;
        });
        container.innerHTML = html;
        container.querySelectorAll('.tp-bg-swatch').forEach((sw) => {
            sw.addEventListener('click', () => {
                container.querySelectorAll('.tp-bg-swatch').forEach((x) => x.classList.remove('selected'));
                sw.classList.add('selected');
                onSelect(sw.dataset.bgType, sw.dataset.bgValue);
            });
        });
    }

    function boardTileHtml(b) {
        const bg = TP.bgCss(b.bg_type, b.bg_value);
        const closedBadge = b.is_closed ? '<span class="tp-mono">TERTUTUP</span>' : `<span class="tp-mono">${TP.esc(b.visibility)}</span>`;
        const actionBtn = b.is_closed
            ? `<button type="button" class="tp-btn tp-btn-xs tp-btn-secondary" data-reopen-board="${b.id}">Buka Kembali</button>`
            : `<button type="button" class="tp-board-tile-star ${b.is_starred ? 'starred' : ''}" data-star-board="${b.id}" title="Favorit">${b.is_starred ? 'Favorit' : 'Bintang'}</button>`;
        return `
            <div class="tp-board-tile" style="background:${bg};background-size:cover;" data-open-board="${TP.esc(b.slug)}">
                <div class="tp-board-tile-title">${TP.esc(b.title)}</div>
                <div class="tp-board-tile-meta">
                    ${closedBadge}
                    ${actionBtn}
                </div>
            </div>
        `;
    }

    async function loadDashboard() {
        try {
            const data = await TP.api('/api/boards.php?action=list_dashboard');
            TP.state.dashboardData = data;

            // Sidebar workspaces
            const sbWs = document.getElementById('sidebarWorkspaceList');
            sbWs.innerHTML = data.workspaces.map((w) => `
                <div class="tp-ws-nav-item">
                    <div class="tp-ws-nav-name">${TP.esc(w.name)}</div>
                    <div class="tp-ws-nav-actions">
                        <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs" data-ws-members="${w.id}">Anggota</button>
                        <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs" data-ws-create-board="${w.id}">+ Board</button>
                    </div>
                </div>
            `).join('');

            // Populate selects in Create Board Modal
            const cbWs = document.getElementById('cbWorkspace');
            cbWs.innerHTML = data.workspaces.map((w) => `<option value="${w.id}">${TP.esc(w.name)}</option>`).join('');
            const cbTpl = document.getElementById('cbTemplate');
            cbTpl.innerHTML = '<option value="">Papan Kosong (3 Kolom Dasar)</option>'
                + data.builtin_templates.map((t) => `<option value="${TP.esc(t.id)}">Templat: ${TP.esc(t.title)}</option>`).join('')
                + data.user_templates.map((t) => `<option value="${t.id}">Templat Kustom: ${TP.esc(t.title)}</option>`).join('');

            // Starred & Recent
            const starredSec = document.getElementById('starredSection');
            starredSec.hidden = !data.starred.length;
            document.getElementById('starredBoardsGrid').innerHTML = data.starred.map(boardTileHtml).join('');

            const recentSec = document.getElementById('recentSection');
            recentSec.hidden = !data.recent.length;
            document.getElementById('recentBoardsGrid').innerHTML = data.recent.map(boardTileHtml).join('');

            // Boards per Workspace
            const activeBoards = data.boards.filter((b) => !b.is_closed);
            const closedBoards = data.boards.filter((b) => b.is_closed);
            const wsContainer = document.getElementById('workspacesBoardsContainer');
            wsContainer.innerHTML = data.workspaces.map((w) => {
                const wBoards = activeBoards.filter((b) => b.workspace_id === w.id);
                return `
                    <div class="tp-ws-group">
                        <div class="tp-ws-group-head">
                            <div class="tp-ws-group-title">${TP.esc(w.name)} <span class="tp-mono tp-muted">(${TP.esc(w.my_role)})</span></div>
                            <div class="tp-inline-form">
                                <button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-ws-members="${w.id}">Kelola Anggota</button>
                                <button type="button" class="tp-btn tp-btn-primary tp-btn-xs" data-ws-create-board="${w.id}">+ Buat Board</button>
                            </div>
                        </div>
                        <div class="tp-board-grid">
                            ${wBoards.length ? wBoards.map(boardTileHtml).join('') : '<div class="tp-muted">Belum ada papan aktif di Workspace ini.</div>'}
                        </div>
                    </div>
                `;
            }).join('');

            // Closed boards
            const closedSec = document.getElementById('closedBoardsSection');
            closedSec.hidden = !closedBoards.length;
            document.getElementById('closedBoardsGrid').innerHTML = closedBoards.map(boardTileHtml).join('');

            // Templates Gallery
            document.getElementById('builtinTemplatesGrid').innerHTML = data.builtin_templates.map((t) => `
                <div class="tp-template-card">
                    <div class="tp-template-banner" style="background:${TP.bgCss(t.bg_type, t.bg_value)}">${TP.esc(t.title)}</div>
                    <div class="tp-template-body">
                        <p class="tp-muted" style="margin:0;font-size:12.5px;">${TP.esc(t.description)}</p>
                        <button type="button" class="tp-btn tp-btn-primary tp-btn-sm" data-use-template="${TP.esc(t.id)}" data-tpl-title="${TP.esc(t.title)}">Gunakan Templat</button>
                    </div>
                </div>
            `).join('');

            const uTplSec = document.getElementById('userTemplatesSection');
            uTplSec.hidden = !data.user_templates.length;
            document.getElementById('userTemplatesGrid').innerHTML = data.user_templates.map((t) => `
                <div class="tp-template-card">
                    <div class="tp-template-banner" style="background:${TP.bgCss(t.bg_type, t.bg_value)}">${TP.esc(t.title)}</div>
                    <div class="tp-template-body">
                        <p class="tp-muted" style="margin:0;font-size:12.5px;">Templat papan kustom tersimpan.</p>
                        <button type="button" class="tp-btn tp-btn-primary tp-btn-sm" data-use-template="${t.id}" data-tpl-title="${TP.esc(t.title)}">Gunakan Templat</button>
                    </div>
                </div>
            `).join('');

            bindDashboardEvents();
        } catch (err) {
            TP.toast(err.message, 'error');
        }
    }

    function bindDashboardEvents() {
        document.querySelectorAll('[data-open-board]').forEach((tile) => {
            tile.addEventListener('click', (e) => {
                if (e.target.closest('button')) return;
                window.location.href = TP.url('/board/' + tile.dataset.openBoard);
            });
        });

        document.querySelectorAll('[data-star-board]').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                await TP.api('/api/boards.php?action=toggle_star', { method: 'POST', body: { board_id: Number(btn.dataset.starBoard) } });
                loadDashboard();
            });
        });

        document.querySelectorAll('[data-reopen-board]').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                await TP.api('/api/boards.php?action=close_reopen', { method: 'POST', body: { board_id: Number(btn.dataset.reopenBoard), is_closed: false } });
                TP.toast('Papan dibuka kembali.', 'success');
                loadDashboard();
            });
        });

        document.querySelectorAll('[data-ws-create-board]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('cbWorkspace').value = btn.dataset.wsCreateBoard;
                document.getElementById('cbTemplate').value = '';
                TP.openModal('createBoardModal');
            });
        });

        document.querySelectorAll('[data-use-template]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('cbTemplate').value = btn.dataset.useTemplate;
                document.getElementById('cbTitle').value = btn.dataset.tplTitle;
                TP.openModal('createBoardModal');
            });
        });

        document.querySelectorAll('[data-ws-members]').forEach((btn) => {
            btn.addEventListener('click', () => openWsMembers(Number(btn.dataset.wsMembers)));
        });
    }

    async function openWsMembers(wsId) {
        try {
            const data = await TP.api('/api/workspaces.php?action=list');
            const ws = data.workspaces.find((w) => w.id === wsId);
            if (!ws) return;
            switchDashTab('ws-members');
            document.getElementById('wsMembersTitle').textContent = 'Anggota Workspace: ' + ws.name;
            document.getElementById('wsMembersDesc').textContent = ws.description || 'Kelola anggota dan peran pada Workspace ini.';
            document.getElementById('wsInviteId').value = ws.id;
            document.getElementById('wsInviteCard').hidden = ws.my_role !== 'admin';

            const wrap = document.getElementById('wsMembersTableWrap');
            wrap.innerHTML = `<table class="tp-data-table"><thead><tr><th>Anggota</th><th>Username</th><th>Peran</th><th>Aksi</th></tr></thead><tbody>`
                + ws.members.map((m) => `
                    <tr>
                        <td><div class="tp-inline-form">${TP.avatarHtml(m, 'tp-avatar-sm')} <strong>${TP.esc(m.full_name)}</strong></div></td>
                        <td class="tp-mono">@${TP.esc(m.username)}</td>
                        <td>
                            ${ws.my_role === 'admin' ? `
                                <select class="tp-input-sm" data-ws-role-sel="${m.id}">
                                    <option value="admin" ${m.role === 'admin' ? 'selected' : ''}>admin</option>
                                    <option value="member" ${m.role === 'member' ? 'selected' : ''}>member</option>
                                </select>
                            ` : `<span class="tp-mono">${TP.esc(m.role)}</span>`}
                        </td>
                        <td>
                            ${ws.my_role === 'admin' && m.id !== ws.owner_id ? `<button type="button" class="tp-btn tp-btn-danger tp-btn-xs" data-ws-remove="${m.id}">Keluarkan</button>` : '<span class="tp-muted">-</span>'}
                        </td>
                    </tr>
                `).join('')
                + '</tbody></table>';

            wrap.querySelectorAll('[data-ws-role-sel]').forEach((sel) => {
                sel.addEventListener('change', async () => {
                    try {
                        await TP.api('/api/workspaces.php?action=update_member_role', {
                            method: 'POST',
                            body: { workspace_id: ws.id, user_id: Number(sel.dataset.wsRoleSel), role: sel.value },
                        });
                        TP.toast('Peran anggota diperbarui.', 'success');
                    } catch (err) {
                        TP.toast(err.message, 'error');
                        openWsMembers(ws.id);
                    }
                });
            });

            wrap.querySelectorAll('[data-ws-remove]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    try {
                        await TP.api('/api/workspaces.php?action=remove_member', {
                            method: 'POST',
                            body: { workspace_id: ws.id, user_id: Number(btn.dataset.wsRemove) },
                        });
                        TP.toast('Anggota dikeluarkan.', 'success');
                        openWsMembers(ws.id);
                    } catch (err) {
                        TP.toast(err.message, 'error');
                    }
                });
            });
        } catch (err) {
            TP.toast(err.message, 'error');
        }
    }

    /* ---------------- Board Page Controller ---------------- */
    async function initBoardPage() {
        await TP.reloadBoard();
        bindBoardStaticControls();
        initBoardShortcuts();

        // Buka kartu jika ada hash #card-{id}
        const m = window.location.hash.match(/^#card-(\d+)$/);
        if (m && window.TPCardModal) {
            window.TPCardModal.open(Number(m[1]));
        }
    }

    TP.reloadBoard = async function reloadBoard() {
        try {
            const data = await TP.api('/api/boards.php?action=get_full&slug=' + encodeURIComponent(window.TEKNOPLAN_BOARD_SLUG));
            TP.state.boardData = data;
            renderBoardHeader();
            populateFilterSelects();
            TP.renderCurrentView();
            renderBoardDrawer();
        } catch (err) {
            TP.toast(err.message, 'error');
        }
    };

    function renderBoardHeader() {
        const bd = TP.state.boardData;
        if (!bd) return;
        const b = bd.board;
        const surface = document.getElementById('boardSurface');
        if (surface) {
            surface.style.background = TP.bgCss(b.bg_type, b.bg_value);
            surface.style.backgroundSize = 'cover';
            surface.style.backgroundPosition = 'center';
        }

        const titleInput = document.getElementById('boardTitleInput');
        titleInput.value = b.title;
        titleInput.readOnly = !TP.isBoardAdmin();

        const starBtn = document.getElementById('boardStarBtn');
        starBtn.classList.toggle('starred', b.is_starred);
        starBtn.hidden = !BOOT.user;

        const visSel = document.getElementById('boardVisibilitySelect');
        visSel.value = b.visibility;
        visSel.disabled = !TP.isBoardAdmin();

        const roleBadge = document.getElementById('boardRoleBadge');
        roleBadge.textContent = b.my_role;

        const avStack = document.getElementById('boardMembersAvatars');
        avStack.innerHTML = bd.members.slice(0, 5).map((m) => TP.avatarHtml(m, 'tp-avatar-sm')).join('');

        document.getElementById('openShareModalBtn').hidden = !BOOT.user;
        document.getElementById('openAutomationModalBtn').hidden = !TP.isBoardAdmin();

        const banner = document.getElementById('boardNoticeBanner');
        if (b.is_closed) {
            banner.innerHTML = `<span>Papan ini sedang ditutup (arsip).</span>` + (TP.isBoardAdmin() ? `<button type="button" class="tp-btn tp-btn-primary tp-btn-xs" id="reopenBannerBtn">Buka Kembali Papan</button>` : '');
            banner.hidden = false;
            document.getElementById('reopenBannerBtn')?.addEventListener('click', async () => {
                await TP.api('/api/boards.php?action=close_reopen', { method: 'POST', body: { board_id: b.id, is_closed: false } });
                TP.reloadBoard();
            });
        } else if (b.my_role === 'observer' || b.my_role === 'public_viewer') {
            banner.textContent = b.my_role === 'observer'
                ? 'Mode Observer: Anda dapat melihat seluruh tampilan dan mengirim komentar pada kartu, tetapi tidak dapat mengubah atau menggeser kartu.'
                : 'Mode Publik (Hanya Baca): Masuk ke akun Teknoplan untuk berkolaborasi.';
            banner.hidden = false;
        } else {
            banner.hidden = true;
        }
    }

    function populateFilterSelects() {
        const bd = TP.state.boardData;
        if (!bd) return;
        const mSel = document.getElementById('filterMember');
        const lSel = document.getElementById('filterLabel');
        if (mSel) {
            const cur = mSel.value;
            mSel.innerHTML = '<option value="">Semua Anggota</option>' + bd.members.map((m) => `<option value="${m.id}">${TP.esc(m.full_name)}</option>`).join('');
            mSel.value = cur;
        }
        if (lSel) {
            const cur = lSel.value;
            lSel.innerHTML = '<option value="">Semua Label</option>' + bd.labels.map((l) => `<option value="${l.id}">${TP.esc(l.name || l.color_hex)}</option>`).join('');
            lSel.value = cur;
        }
    }

    TP.renderCurrentView = function renderCurrentView() {
        const view = TP.state.activeView;
        document.getElementById('viewBoard').hidden = view !== 'board';
        document.getElementById('viewTable').hidden = view !== 'table';
        document.getElementById('viewCalendar').hidden = view !== 'calendar';
        document.getElementById('viewDashboard').hidden = view !== 'dashboard';

        document.querySelectorAll('.tp-view-btn').forEach((btn) => {
            const act = btn.dataset.view === view;
            btn.classList.toggle('active', act);
            btn.setAttribute('aria-selected', String(act));
        });

        if (view === 'board') {
            TP.renderKanbanBoard();
        } else if (window.TPBoardViews) {
            window.TPBoardViews.render(view);
        }
    };

    TP.renderKanbanBoard = function renderKanbanBoard() {
        const bd = TP.state.boardData;
        const canvas = document.getElementById('viewBoard');
        if (!bd || !canvas) return;

        const canEdit = TP.canEditBoard();
        const activeLists = bd.lists.filter((l) => !l.is_archived).sort((a, b) => a.position - b.position);
        const filteredCards = TP.getFilteredCards();
        const cardTemplates = bd.cards.filter((c) => c.is_template && !c.is_archived);
        const labelsById = Object.fromEntries(bd.labels.map((l) => [l.id, l]));
        const membersById = Object.fromEntries(bd.members.map((m) => [m.id, m]));
        const myId = BOOT.user ? Number(BOOT.user.id) : 0;

        let html = activeLists.map((list) => {
            const listCards = filteredCards.filter((c) => c.list_id === list.id).sort((a, b) => a.position - b.position);
            return `
                <section class="tp-list-col" data-list-id="${list.id}" data-position="${list.position}">
                    <div class="tp-list-head" ${canEdit ? 'data-list-drag-handle="1"' : ''}>
                        <input type="text" class="tp-list-title-input" value="${TP.esc(list.title)}" data-rename-list="${list.id}" ${canEdit ? '' : 'readonly'} aria-label="Judul kolom">
                        <span class="tp-list-count tp-mono">${listCards.length}</span>
                        ${canEdit ? `
                        <div class="tp-list-menu-wrap">
                            <button type="button" class="tp-icon-btn tp-list-menu-btn" data-list-menu="${list.id}" aria-label="Aksi list">...</button>
                            <div class="tp-dropdown-menu tp-dropdown-menu-right" data-list-menu-pop="${list.id}" hidden>
                                <div class="tp-dropdown-title">Aksi Kolom</div>
                                <button type="button" class="tp-dropdown-item" data-list-act="add-top" data-list-id="${list.id}">Tambah Kartu di Atas</button>
                                <button type="button" class="tp-dropdown-item" data-list-act="copy" data-list-id="${list.id}">Salin List</button>
                                <button type="button" class="tp-dropdown-item" data-list-act="sort-due" data-list-id="${list.id}">Urutkan: Tenggat Waktu</button>
                                <button type="button" class="tp-dropdown-item" data-list-act="sort-title" data-list-id="${list.id}">Urutkan: Judul A-Z</button>
                                <button type="button" class="tp-dropdown-item" data-list-act="move-all" data-list-id="${list.id}">Pindahkan Semua Kartu</button>
                                <div class="tp-dropdown-divider"></div>
                                <button type="button" class="tp-dropdown-item tp-danger-text" data-list-act="archive" data-list-id="${list.id}">Arsipkan List</button>
                            </div>
                        </div>` : ''}
                    </div>
                    <div class="tp-list-cards" data-cards-container="${list.id}">
                        ${listCards.map((c) => renderCardFrontHtml(c, labelsById, membersById, myId, canEdit)).join('')}
                    </div>
                    ${canEdit ? `
                    <div class="tp-list-footer">
                        <button type="button" class="tp-btn tp-btn-ghost tp-btn-sm tp-btn-full" data-open-add-card="${list.id}">+ Tambah kartu</button>
                        <form class="tp-form tp-add-card-form" data-add-card-form="${list.id}" hidden>
                            <textarea rows="2" placeholder="Masukkan judul kartu..." required maxlength="255"></textarea>
                            ${cardTemplates.length ? `
                            <select class="tp-input-sm" name="template_card_id">
                                <option value="">Tanpa Card Template</option>
                                ${cardTemplates.map((tc) => `<option value="${tc.id}">Template: ${TP.esc(tc.title)}</option>`).join('')}
                            </select>` : ''}
                            <div class="tp-inline-form">
                                <button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Tambah</button>
                                <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs" data-cancel-add-card="${list.id}">Batal</button>
                            </div>
                        </form>
                    </div>` : ''}
                </section>
            `;
        }).join('');

        if (canEdit) {
            html += `
                <div class="tp-add-list-col">
                    <button type="button" class="tp-btn tp-btn-ghost tp-btn-full" id="openAddListBtn" style="color:#fff;">+ Tambah list lain</button>
                    <form id="addListForm" class="tp-form tp-add-list-form" hidden>
                        <input type="text" id="newListTitleInput" placeholder="Judul kolom list..." required maxlength="140">
                        <div class="tp-inline-form">
                            <button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Tambah List</button>
                            <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs" id="cancelAddListBtn">Batal</button>
                        </div>
                    </form>
                </div>
            `;
        }

        canvas.innerHTML = html;
        bindKanbanEvents();
        if (window.TPDragDrop && canEdit) {
            window.TPDragDrop.attach();
        }
    };

    function renderCardFrontHtml(c, labelsById, membersById, myId, canEdit) {
        const isFull = c.cover_type && c.cover_value && c.cover_size === 'full';
        let fullStyle = '';
        let topCover = '';
        if (c.cover_type === 'color' && c.cover_value) {
            if (isFull) fullStyle = `style="background:${TP.esc(c.cover_value)}"`;
            else topCover = `<div class="tp-card-cover-header" style="background:${TP.esc(c.cover_value)}"></div>`;
        } else if (c.cover_type === 'image' && c.cover_value) {
            const imgUrl = c.cover_value.startsWith('http') ? c.cover_value : TP.url('/' + c.cover_value);
            if (isFull) fullStyle = `style="background-image:linear-gradient(180deg,rgba(0,0,0,0.2),rgba(0,0,0,0.65)),url('${TP.esc(imgUrl)}')"`;
            else topCover = `<div class="tp-card-cover-image" style="background-image:url('${TP.esc(imgUrl)}')"></div>`;
        }

        const labelsHtml = (c.label_ids || []).map((lid) => {
            const l = labelsById[lid];
            if (!l) return '';
            return `<span class="tp-label-chip" style="background:${TP.esc(l.color_hex)}" data-pattern="${TP.esc(l.pattern_type || 'solid')}">${TP.esc(l.name)}</span>`;
        }).join('');

        const due = TP.dueStatus(c);
        const badges = [];
        badges.push(`<span class="tp-badge tp-mono">#TP-${c.id}</span>`);
        if (c.is_template) badges.push('<span class="tp-badge tp-badge-template">Template</span>');
        if (myId && (c.watcher_ids || []).includes(myId)) badges.push('<span class="tp-badge" title="Diikuti">Watch</span>');
        if (due) {
            badges.push(`<span class="tp-badge tp-mono tp-badge-due-${due.key}">${TP.esc(TP.formatDateShort(c.due_date))}</span>`);
        }
        if (c.description && c.description.trim() !== '') badges.push('<span class="tp-badge" title="Memiliki deskripsi">Desc</span>');
        if (c.comment_count > 0) badges.push(`<span class="tp-badge tp-mono">K:${c.comment_count}</span>`);
        if (c.attachment_count > 0) badges.push(`<span class="tp-badge tp-mono">F:${c.attachment_count}</span>`);
        if (c.checklist_summary && c.checklist_summary.total > 0) {
            const doneCls = c.checklist_summary.done === c.checklist_summary.total ? 'tp-badge-due-completed' : '';
            badges.push(`<span class="tp-badge tp-mono ${doneCls}">${c.checklist_summary.done}/${c.checklist_summary.total}</span>`);
        }

        const membersHtml = (c.member_ids || []).map((uid) => TP.avatarHtml(membersById[uid], 'tp-avatar-sm')).join('');

        return `
            <article class="tp-card ${isFull ? 'cover-full' : ''}" ${fullStyle} data-card-id="${c.id}" data-list-id="${c.list_id}" data-position="${c.position}" tabindex="0">
                ${topCover}
                ${labelsHtml ? `<div class="tp-card-labels">${labelsHtml}</div>` : ''}
                <div class="tp-card-title">${TP.esc(c.title)}</div>
                <div class="tp-card-footer">
                    <div class="tp-card-badges">${badges.join('')}</div>
                    <div class="tp-avatar-stack">${membersHtml}</div>
                </div>
            </article>
        `;
    }

    function bindKanbanEvents() {
        const bd = TP.state.boardData;
        if (!bd) return;

        // Open card modal
        document.querySelectorAll('.tp-card').forEach((el) => {
            el.addEventListener('click', () => {
                if (el.dataset.justDragged === '1') return;
                if (window.TPCardModal) window.TPCardModal.open(Number(el.dataset.cardId));
            });
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && window.TPCardModal) window.TPCardModal.open(Number(el.dataset.cardId));
            });
        });

        // Inline rename list
        document.querySelectorAll('[data-rename-list]').forEach((inp) => {
            inp.addEventListener('change', async () => {
                const title = inp.value.trim();
                if (!title) return;
                try {
                    await TP.api('/api/lists.php?action=rename', { method: 'POST', body: { list_id: Number(inp.dataset.renameList), title } });
                    const l = bd.lists.find((x) => x.id === Number(inp.dataset.renameList));
                    if (l) l.title = title;
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        });

        // List menus
        document.querySelectorAll('[data-list-menu]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const pop = document.querySelector(`[data-list-menu-pop="${btn.dataset.listMenu}"]`);
                const wasHidden = pop.hidden;
                document.querySelectorAll('[data-list-menu-pop]').forEach((p) => (p.hidden = true));
                pop.hidden = !wasHidden;
            });
        });

        document.querySelectorAll('[data-list-act]').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const listId = Number(btn.dataset.listId);
                const act = btn.dataset.listAct;
                document.querySelectorAll('[data-list-menu-pop]').forEach((p) => (p.hidden = true));
                try {
                    if (act === 'add-top') {
                        const title = prompt('Judul kartu baru (ditambahkan di atas):');
                        if (!title || !title.trim()) return;
                        await TP.api('/api/cards.php?action=create', { method: 'POST', body: { board_id: bd.board.id, list_id: listId, title: title.trim(), insert_at: 'top' } });
                        await TP.reloadBoard();
                    } else if (act === 'copy') {
                        await TP.api('/api/lists.php?action=copy', { method: 'POST', body: { list_id: listId } });
                        TP.toast('List berhasil disalin.', 'success');
                        await TP.reloadBoard();
                    } else if (act === 'sort-due' || act === 'sort-title') {
                        await TP.api('/api/lists.php?action=sort_cards', { method: 'POST', body: { list_id: listId, sort_by: act === 'sort-due' ? 'due_date' : 'title_asc' } });
                        await TP.reloadBoard();
                    } else if (act === 'move-all') {
                        const others = bd.lists.filter((l) => !l.is_archived && l.id !== listId);
                        if (!others.length) return TP.toast('Tidak ada List tujuan lain.', 'error');
                        const choice = prompt('Masukkan ID List tujuan:\n' + others.map((l) => `${l.id}: ${l.title}`).join('\n'), String(others[0].id));
                        if (!choice) return;
                        await TP.api('/api/lists.php?action=move_all_cards', { method: 'POST', body: { list_id: listId, target_list_id: Number(choice) } });
                        await TP.reloadBoard();
                    } else if (act === 'archive') {
                        await TP.api('/api/lists.php?action=archive', { method: 'POST', body: { list_id: listId } });
                        TP.toast('List diarsipkan.', 'success');
                        await TP.reloadBoard();
                    }
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        });

        // Add card inline form
        document.querySelectorAll('[data-open-add-card]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const lid = btn.dataset.openAddCard;
                btn.hidden = true;
                const form = document.querySelector(`[data-add-card-form="${lid}"]`);
                form.hidden = false;
                form.querySelector('textarea').focus();
            });
        });
        document.querySelectorAll('[data-cancel-add-card]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const lid = btn.dataset.cancelAddCard;
                document.querySelector(`[data-add-card-form="${lid}"]`).hidden = true;
                document.querySelector(`[data-open-add-card="${lid}"]`).hidden = false;
            });
        });
        document.querySelectorAll('[data-add-card-form]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const lid = Number(form.dataset.addCardForm);
                const title = form.querySelector('textarea').value.trim();
                const tplSel = form.querySelector('select[name="template_card_id"]');
                if (!title) return;
                try {
                    await TP.api('/api/cards.php?action=create', {
                        method: 'POST',
                        body: {
                            board_id: bd.board.id,
                            list_id: lid,
                            title,
                            template_card_id: tplSel ? Number(tplSel.value || 0) : 0,
                        },
                    });
                    await TP.reloadBoard();
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        });

        // Add list inline form
        const openAddList = document.getElementById('openAddListBtn');
        const addListForm = document.getElementById('addListForm');
        if (openAddList && addListForm) {
            openAddList.addEventListener('click', () => {
                openAddList.hidden = true;
                addListForm.hidden = false;
                document.getElementById('newListTitleInput').focus();
            });
            document.getElementById('cancelAddListBtn').addEventListener('click', () => {
                addListForm.hidden = true;
                openAddList.hidden = false;
            });
            addListForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const title = document.getElementById('newListTitleInput').value.trim();
                if (!title) return;
                try {
                    await TP.api('/api/lists.php?action=create', { method: 'POST', body: { board_id: bd.board.id, title } });
                    await TP.reloadBoard();
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        }
    }

    function bindBoardStaticControls() {
        // Title inline edit
        document.getElementById('boardTitleInput')?.addEventListener('change', async (e) => {
            const b = TP.state.boardData?.board;
            if (!b || !TP.isBoardAdmin()) return;
            try {
                await TP.api('/api/boards.php?action=update', { method: 'POST', body: { board_id: b.id, title: e.target.value.trim() } });
                b.title = e.target.value.trim();
                document.title = b.title + ' - Teknoplan';
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Starred toggle
        document.getElementById('boardStarBtn')?.addEventListener('click', async () => {
            const b = TP.state.boardData?.board;
            if (!b) return;
            try {
                const res = await TP.api('/api/boards.php?action=toggle_star', { method: 'POST', body: { board_id: b.id } });
                b.is_starred = res.is_starred;
                renderBoardHeader();
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Visibility change
        document.getElementById('boardVisibilitySelect')?.addEventListener('change', async (e) => {
            const b = TP.state.boardData?.board;
            if (!b || !TP.isBoardAdmin()) return;
            try {
                await TP.api('/api/boards.php?action=update', { method: 'POST', body: { board_id: b.id, visibility: e.target.value } });
                b.visibility = e.target.value;
                TP.toast('Visibilitas papan diperbarui.', 'success');
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Multi-View Switcher
        document.querySelectorAll('.tp-view-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                TP.state.activeView = btn.dataset.view;
                TP.renderCurrentView();
            });
        });

        // Filter Bar toggle & bindings
        document.getElementById('toggleFilterBarBtn')?.addEventListener('click', () => {
            const fb = document.getElementById('boardFilterBar');
            fb.hidden = !fb.hidden;
            if (!fb.hidden) document.getElementById('filterKeyword').focus();
        });
        const syncFilters = () => {
            TP.state.filters.keyword = document.getElementById('filterKeyword').value.trim();
            TP.state.filters.memberId = document.getElementById('filterMember').value;
            TP.state.filters.labelId = document.getElementById('filterLabel').value;
            TP.state.filters.due = document.getElementById('filterDue').value;
            const cnt = [TP.state.filters.keyword, TP.state.filters.memberId, TP.state.filters.labelId, TP.state.filters.due, TP.state.filters.myCards ? '1' : ''].filter(Boolean).length;
            const badge = document.getElementById('filterActiveCount');
            badge.textContent = String(cnt);
            badge.hidden = cnt === 0;
            TP.renderCurrentView();
        };
        document.getElementById('filterKeyword')?.addEventListener('input', syncFilters);
        document.getElementById('filterMember')?.addEventListener('change', syncFilters);
        document.getElementById('filterLabel')?.addEventListener('change', syncFilters);
        document.getElementById('filterDue')?.addEventListener('change', syncFilters);
        document.getElementById('filterMyCardsBtn')?.addEventListener('click', (e) => {
            TP.state.filters.myCards = !TP.state.filters.myCards;
            e.target.classList.toggle('tp-btn-primary', TP.state.filters.myCards);
            syncFilters();
        });
        document.getElementById('filterResetBtn')?.addEventListener('click', () => {
            document.getElementById('filterKeyword').value = '';
            document.getElementById('filterMember').value = '';
            document.getElementById('filterLabel').value = '';
            document.getElementById('filterDue').value = '';
            TP.state.filters.myCards = false;
            document.getElementById('filterMyCardsBtn')?.classList.remove('tp-btn-primary');
            syncFilters();
        });

        // Drawer open/close & tabs
        document.getElementById('openBoardDrawerBtn')?.addEventListener('click', () => {
            document.getElementById('boardMenuDrawer').hidden = false;
            renderBoardDrawer();
        });
        document.getElementById('closeBoardDrawerBtn')?.addEventListener('click', () => {
            document.getElementById('boardMenuDrawer').hidden = true;
        });
        document.querySelectorAll('[data-drawer-tab]').forEach((tab) => {
            tab.addEventListener('click', () => {
                const t = tab.dataset.drawerTab;
                document.querySelectorAll('[data-drawer-tab]').forEach((x) => x.classList.toggle('active', x === tab));
                ['settings', 'labels', 'fields', 'archive', 'activity'].forEach((k) => {
                    const pane = document.getElementById('drawerTab' + k.charAt(0).toUpperCase() + k.slice(1));
                    if (pane) pane.hidden = k !== t;
                });
            });
        });

        // Colorblind pattern toggle
        const cbToggle = document.getElementById('colorblindModeToggle');
        if (cbToggle) {
            cbToggle.checked = document.documentElement.classList.contains('tp-colorblind');
            cbToggle.addEventListener('change', () => {
                document.documentElement.classList.toggle('tp-colorblind', cbToggle.checked);
                try { localStorage.setItem('teknoplan-cb-mode', cbToggle.checked ? '1' : '0'); } catch (e) {}
            });
        }

        // Background image URL
        document.getElementById('drawerBgImageForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const b = TP.state.boardData?.board;
            const url = document.getElementById('drawerBgImageUrl').value.trim();
            if (!b || !url) return;
            try {
                await TP.api('/api/boards.php?action=update', { method: 'POST', body: { board_id: b.id, bg_type: 'image', bg_value: url } });
                b.bg_type = 'image';
                b.bg_value = url;
                renderBoardHeader();
                TP.toast('Gambar latar papan diterapkan.', 'success');
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Save as template & Close board
        document.getElementById('saveBoardAsTemplateBtn')?.addEventListener('click', async () => {
            const b = TP.state.boardData?.board;
            if (!b) return;
            const res = await TP.api('/api/boards.php?action=save_as_template', { method: 'POST', body: { board_id: b.id, is_template: !b.is_template } });
            b.is_template = res.is_template;
            TP.toast(b.is_template ? 'Papan disimpan sebagai Templat.' : 'Status Templat dilepas.', 'success');
        });
        document.getElementById('closeBoardBtn')?.addEventListener('click', async () => {
            const b = TP.state.boardData?.board;
            if (!b || !confirm('Tutup papan ini? Anda dapat membukanya kembali dari Beranda.')) return;
            await TP.api('/api/boards.php?action=close_reopen', { method: 'POST', body: { board_id: b.id, is_closed: true } });
            TP.reloadBoard();
        });

        // New label form
        document.getElementById('newLabelForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const b = TP.state.boardData?.board;
            if (!b) return;
            try {
                await TP.api('/api/boards.php?action=save_label', {
                    method: 'POST',
                    body: {
                        board_id: b.id,
                        name: document.getElementById('newLabelName').value.trim(),
                        color_hex: document.getElementById('newLabelColor').value,
                        pattern_type: document.getElementById('newLabelPattern').value,
                    },
                });
                document.getElementById('newLabelName').value = '';
                await TP.reloadBoard();
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Custom field form
        document.getElementById('cfType')?.addEventListener('change', (e) => {
            document.getElementById('cfOptionsWrap').hidden = e.target.value !== 'dropdown';
        });
        document.getElementById('newCustomFieldForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const b = TP.state.boardData?.board;
            if (!b) return;
            const opts = document.getElementById('cfOptions').value.split(',').map((s) => s.trim()).filter(Boolean);
            try {
                await TP.api('/api/boards.php?action=save_custom_field', {
                    method: 'POST',
                    body: {
                        board_id: b.id,
                        name: document.getElementById('cfName').value.trim(),
                        field_type: document.getElementById('cfType').value,
                        options: opts,
                    },
                });
                e.target.reset();
                document.getElementById('cfOptionsWrap').hidden = true;
                TP.toast('Custom Field ditambahkan.', 'success');
                await TP.reloadBoard();
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Share modal
        document.getElementById('openShareModalBtn')?.addEventListener('click', () => {
            renderShareModal();
            TP.openModal('shareBoardModal');
        });
        document.getElementById('boardInviteForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const b = TP.state.boardData?.board;
            if (!b) return;
            try {
                await TP.api('/api/boards.php?action=manage_member', {
                    method: 'POST',
                    body: {
                        board_id: b.id,
                        identity: document.getElementById('boardInviteIdentity').value.trim(),
                        role: document.getElementById('boardInviteRole').value,
                    },
                });
                document.getElementById('boardInviteIdentity').value = '';
                TP.toast('Anggota papan berhasil ditambahkan.', 'success');
                await TP.reloadBoard();
                renderShareModal();
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });

        // Automation modal
        document.getElementById('openAutomationModalBtn')?.addEventListener('click', () => {
            renderAutomationModal();
            TP.openModal('automationModal');
        });
        document.getElementById('autoTrigger')?.addEventListener('change', syncAutomationFormOptions);
        document.getElementById('autoAction')?.addEventListener('change', syncAutomationFormOptions);
        document.getElementById('automationRuleForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const b = TP.state.boardData?.board;
            if (!b) return;
            const triggerType = document.getElementById('autoTrigger').value;
            const actionType = document.getElementById('autoAction').value;
            const tListId = Number(document.getElementById('autoTriggerList').value || 0);
            const aTarget = Number(document.getElementById('autoActionTarget').value || 0);
            const triggerConfig = triggerType === 'checklist_completed' ? {} : { list_id: tListId };
            let actionConfig = { is_completed: true };
            if (actionType === 'add_label') actionConfig = { label_id: aTarget };
            else if (actionType === 'assign_member') actionConfig = { user_id: aTarget };
            else if (actionType === 'move_to_list') actionConfig = { list_id: aTarget };

            try {
                await TP.api('/api/automation.php?action=save_rule', {
                    method: 'POST',
                    body: {
                        board_id: b.id,
                        name: document.getElementById('autoName').value.trim(),
                        trigger_type: triggerType,
                        trigger_config: triggerConfig,
                        action_type: actionType,
                        action_config: actionConfig,
                        is_active: true,
                    },
                });
                e.target.reset();
                TP.toast('Aturan otomasi disimpan.', 'success');
                await TP.reloadBoard();
                renderAutomationModal();
            } catch (err) {
                TP.toast(err.message, 'error');
            }
        });
    }

    function renderBoardDrawer() {
        const bd = TP.state.boardData;
        if (!bd) return;
        const b = bd.board;
        const bgWrap = document.getElementById('drawerBgPicker');
        if (bgWrap && TP.isBoardAdmin()) {
            renderBgSwatches(bgWrap, b.bg_type, b.bg_value, async (type, val) => {
                await TP.api('/api/boards.php?action=update', { method: 'POST', body: { board_id: b.id, bg_type: type, bg_value: val } });
                b.bg_type = type;
                b.bg_value = val;
                renderBoardHeader();
            });
        }
        document.getElementById('drawerAdminActions').hidden = !TP.isBoardAdmin();
        document.getElementById('newCustomFieldForm').hidden = !TP.isBoardAdmin();
        document.getElementById('newLabelForm').hidden = !TP.canEditBoard();

        // Labels list
        const lblWrap = document.getElementById('drawerLabelsList');
        lblWrap.innerHTML = bd.labels.map((l) => `
            <div class="tp-inline-form" style="justify-content:space-between;">
                <span class="tp-label-chip" style="background:${TP.esc(l.color_hex)};flex:1;" data-pattern="${TP.esc(l.pattern_type || 'solid')}">${TP.esc(l.name || '(Tanpa nama)')}</span>
                ${TP.canEditBoard() ? `<button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-del-label="${l.id}">Hapus</button>` : ''}
            </div>
        `).join('');
        lblWrap.querySelectorAll('[data-del-label]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/boards.php?action=delete_label', { method: 'POST', body: { board_id: b.id, label_id: Number(btn.dataset.delLabel) } });
                TP.reloadBoard();
            });
        });

        // Custom Fields list
        const cfWrap = document.getElementById('drawerCustomFieldsList');
        cfWrap.innerHTML = bd.custom_fields.length ? bd.custom_fields.map((cf) => `
            <div class="tp-inline-form" style="justify-content:space-between;">
                <span><strong>${TP.esc(cf.name)}</strong> <small class="tp-mono tp-muted">(${TP.esc(cf.field_type)})</small></span>
                ${TP.isBoardAdmin() ? `<button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-del-cf="${cf.id}">Hapus</button>` : ''}
            </div>
        `).join('') : '<div class="tp-muted">Belum ada Custom Field pada papan ini.</div>';
        cfWrap.querySelectorAll('[data-del-cf]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/boards.php?action=delete_custom_field', { method: 'POST', body: { board_id: b.id, field_id: Number(btn.dataset.delCf) } });
                TP.reloadBoard();
            });
        });

        // Archive list
        const archCards = bd.cards.filter((c) => c.is_archived);
        const archLists = bd.lists.filter((l) => l.is_archived);
        const acWrap = document.getElementById('archivedCardsList');
        acWrap.innerHTML = archCards.length ? archCards.map((c) => `
            <div class="tp-inline-form" style="justify-content:space-between;">
                <span>${TP.esc(c.title)}</span>
                ${TP.canEditBoard() ? `<button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-restore-card="${c.id}">Pulihkan</button>` : ''}
            </div>
        `).join('') : '<div class="tp-muted">Tidak ada kartu terarsip.</div>';
        acWrap.querySelectorAll('[data-restore-card]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/cards.php?action=restore', { method: 'POST', body: { card_id: Number(btn.dataset.restoreCard) } });
                TP.reloadBoard();
            });
        });

        const alWrap = document.getElementById('archivedListsList');
        alWrap.innerHTML = archLists.length ? archLists.map((l) => `
            <div class="tp-inline-form" style="justify-content:space-between;">
                <span>${TP.esc(l.title)}</span>
                ${TP.canEditBoard() ? `<button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-restore-list="${l.id}">Pulihkan</button>` : ''}
            </div>
        `).join('') : '<div class="tp-muted">Tidak ada kolom List terarsip.</div>';
        alWrap.querySelectorAll('[data-restore-list]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/lists.php?action=restore', { method: 'POST', body: { list_id: Number(btn.dataset.restoreList) } });
                TP.reloadBoard();
            });
        });

        // Activity feed
        document.getElementById('boardActivityFeed').innerHTML = bd.activities.map((a) => `
            <div class="tp-activity-item">
                <strong>${TP.esc(a.full_name)}</strong> ${TP.esc(a.content)}
                <div class="tp-mono" style="font-size:11px;">${TP.esc(a.created_at)}</div>
            </div>
        `).join('') || '<div class="tp-muted">Belum ada aktivitas.</div>';
    }

    function renderShareModal() {
        const bd = TP.state.boardData;
        if (!bd) return;
        const isAdmin = TP.isBoardAdmin();
        document.getElementById('boardInviteForm').hidden = !isAdmin;
        const wrap = document.getElementById('shareMembersList');
        wrap.innerHTML = bd.members.map((m) => `
            <div class="tp-inline-form" style="justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--tp-border);">
                <div class="tp-inline-form">
                    ${TP.avatarHtml(m, 'tp-avatar-sm')}
                    <div>
                        <div><strong>${TP.esc(m.full_name)}</strong></div>
                        <small class="tp-mono tp-muted">@${TP.esc(m.username)}</small>
                    </div>
                </div>
                <div class="tp-inline-form">
                    ${isAdmin ? `
                        <select class="tp-input-sm" data-bm-role="${m.id}">
                            <option value="admin" ${m.role === 'admin' ? 'selected' : ''}>admin</option>
                            <option value="member" ${m.role === 'member' ? 'selected' : ''}>member</option>
                            <option value="observer" ${m.role === 'observer' ? 'selected' : ''}>observer</option>
                        </select>
                        <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-bm-remove="${m.id}">Hapus</button>
                    ` : `<span class="tp-mono">${TP.esc(m.role)}</span>`}
                </div>
            </div>
        `).join('');

        wrap.querySelectorAll('[data-bm-role]').forEach((sel) => {
            sel.addEventListener('change', async () => {
                try {
                    await TP.api('/api/boards.php?action=manage_member', {
                        method: 'POST',
                        body: { board_id: bd.board.id, user_id: Number(sel.dataset.bmRole), role: sel.value },
                    });
                    TP.toast('Peran anggota diperbarui.', 'success');
                    await TP.reloadBoard();
                } catch (err) {
                    TP.toast(err.message, 'error');
                    renderShareModal();
                }
            });
        });

        wrap.querySelectorAll('[data-bm-remove]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    await TP.api('/api/boards.php?action=manage_member', {
                        method: 'POST',
                        body: { board_id: bd.board.id, user_id: Number(btn.dataset.bmRemove), role: 'remove' },
                    });
                    await TP.reloadBoard();
                    renderShareModal();
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        });
    }

    function syncAutomationFormOptions() {
        const bd = TP.state.boardData;
        if (!bd) return;
        const trig = document.getElementById('autoTrigger').value;
        const act = document.getElementById('autoAction').value;
        const activeLists = bd.lists.filter((l) => !l.is_archived);

        const tWrap = document.getElementById('autoTriggerListWrap');
        tWrap.hidden = trig === 'checklist_completed';
        document.getElementById('autoTriggerList').innerHTML = activeLists.map((l) => `<option value="${l.id}">${TP.esc(l.title)}</option>`).join('');

        const aWrap = document.getElementById('autoActionTargetWrap');
        const aSel = document.getElementById('autoActionTarget');
        if (act === 'mark_due_complete') {
            aWrap.hidden = true;
        } else if (act === 'add_label') {
            aWrap.hidden = false;
            aSel.innerHTML = bd.labels.map((l) => `<option value="${l.id}">${TP.esc(l.name || l.color_hex)}</option>`).join('');
        } else if (act === 'assign_member') {
            aWrap.hidden = false;
            aSel.innerHTML = bd.members.map((m) => `<option value="${m.id}">${TP.esc(m.full_name)}</option>`).join('');
        } else if (act === 'move_to_list') {
            aWrap.hidden = false;
            aSel.innerHTML = activeLists.map((l) => `<option value="${l.id}">${TP.esc(l.title)}</option>`).join('');
        }
    }

    function renderAutomationModal() {
        const bd = TP.state.boardData;
        if (!bd) return;
        syncAutomationFormOptions();
        const wrap = document.getElementById('automationRulesList');
        wrap.innerHTML = bd.automation_rules.length ? bd.automation_rules.map((r) => `
            <div class="tp-card-panel" style="padding:10px 12px;">
                <div class="tp-inline-form" style="justify-content:space-between;">
                    <div>
                        <strong>${TP.esc(r.name)}</strong>
                        <div class="tp-mono tp-muted" style="font-size:11.5px;">${TP.esc(r.trigger_type)} -&gt; ${TP.esc(r.action_type)}</div>
                    </div>
                    <div class="tp-inline-form">
                        <button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-auto-toggle="${r.id}">${r.is_active ? 'Aktif' : 'Nonaktif'}</button>
                        <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-auto-del="${r.id}">Hapus</button>
                    </div>
                </div>
            </div>
        `).join('') : '<div class="tp-muted">Belum ada aturan otomasi pada papan ini.</div>';

        wrap.querySelectorAll('[data-auto-toggle]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/automation.php?action=toggle_rule', { method: 'POST', body: { rule_id: Number(btn.dataset.autoToggle) } });
                await TP.reloadBoard();
                renderAutomationModal();
            });
        });
        wrap.querySelectorAll('[data-auto-del]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/automation.php?action=delete_rule', { method: 'POST', body: { rule_id: Number(btn.dataset.autoDel) } });
                await TP.reloadBoard();
                renderAutomationModal();
            });
        });
    }

    /* ---------------- Keyboard Shortcuts (N, F, Q, L, M, D, Space, /, Esc) ---------------- */
    function initBoardShortcuts() {
        document.addEventListener('keydown', (e) => {
            const tag = (e.target.tagName || '').toLowerCase();
            const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;

            if (e.key === 'Escape') {
                document.querySelectorAll('.tp-modal-backdrop').forEach((m) => (m.hidden = true));
                const drawer = document.getElementById('boardMenuDrawer');
                if (drawer) drawer.hidden = true;
                TP.state.activeCardId = null;
                return;
            }
            if (isTyping) return;

            if (e.key === '/') {
                e.preventDefault();
                document.getElementById('globalSearchInput')?.focus();
            } else if (e.key.toLowerCase() === 'f') {
                e.preventDefault();
                document.getElementById('toggleFilterBarBtn')?.click();
            } else if (e.key.toLowerCase() === 'q') {
                e.preventDefault();
                document.getElementById('filterMyCardsBtn')?.click();
            } else if (e.key.toLowerCase() === 'n' && TP.canEditBoard() && !TP.state.activeCardId) {
                e.preventDefault();
                const firstBtn = document.querySelector('[data-open-add-card]');
                if (firstBtn) firstBtn.click();
            } else if (TP.state.activeCardId && window.TPCardModal) {
                const k = e.key.toLowerCase();
                if (k === 'l') { e.preventDefault(); window.TPCardModal.openPopover('labels'); }
                else if (k === 'm') { e.preventDefault(); window.TPCardModal.openPopover('members'); }
                else if (k === 'd') { e.preventDefault(); window.TPCardModal.openPopover('dates'); }
                else if (e.key === ' ') { e.preventDefault(); window.TPCardModal.toggleSelfAssign(); }
            }
        });
    }

    /* ---------------- Boot ---------------- */
    document.addEventListener('DOMContentLoaded', () => {
        initTheme();
        initNavbar();
        const page = document.body.dataset.page;
        if (page === 'auth') initAuthPage();
        else if (page === 'profile') initProfilePage();
        else if (page === 'dashboard') initDashboardPage();
        else if (page === 'board') initBoardPage();
    });
})();
