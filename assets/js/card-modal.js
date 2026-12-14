/* ==========================================================================
   TEKNOPLAN — Card Detail Modal Controller (2 Columns, max-width 768px)
   Markdown, Multi-Checklist, Labels, Dates, Cover, Upload, Custom Fields, @mention
   ========================================================================== */
(function () {
    'use strict';

    let currentDetail = null;
    let openPopoverKey = null;

    async function open(cardId) {
        const TP = window.TP;
        TP.state.activeCardId = cardId;
        openPopoverKey = null;
        TP.openModal('cardDetailModal');
        const bodyEl = document.getElementById('cardDetailBody');
        bodyEl.innerHTML = '<div class="tp-muted tp-pad-sm">Memuat detail kartu...</div>';
        try {
            currentDetail = await TP.api('/api/cards.php?action=get_detail&card_id=' + cardId);
            renderModal();
        } catch (err) {
            bodyEl.innerHTML = `<div class="tp-alert tp-alert-danger">${TP.esc(err.message)}</div>`;
        }
    }

    async function refresh(reloadParent = true) {
        if (!currentDetail) return;
        const cid = currentDetail.card.id;
        currentDetail = await window.TP.api('/api/cards.php?action=get_detail&card_id=' + cid);
        renderModal();
        if (reloadParent) await window.TP.reloadBoard();
    }

    function renderModal() {
        const TP = window.TP;
        const bd = TP.state.boardData;
        if (!currentDetail || !bd) return;

        const c = currentDetail.card;
        const canEdit = TP.canEditBoard();
        const role = bd.board.my_role;
        const canComment = role === 'admin' || role === 'member' || role === 'observer';
        const myId = TP.boot.user ? Number(TP.boot.user.id) : 0;
        const isWatching = myId && (c.watcher_ids || []).includes(myId);

        const listObj = bd.lists.find((l) => l.id === c.list_id);
        const labelsById = Object.fromEntries(bd.labels.map((l) => [l.id, l]));
        const membersById = Object.fromEntries(bd.members.map((m) => [m.id, m]));
        const due = TP.dueStatus(c);

        // Cover banner
        const coverEl = document.getElementById('cmCoverBanner');
        if (c.cover_type === 'color' && c.cover_value) {
            coverEl.style.background = c.cover_value;
            coverEl.hidden = false;
        } else if (c.cover_type === 'image' && c.cover_value) {
            const imgUrl = c.cover_value.startsWith('http') ? c.cover_value : TP.url('/' + c.cover_value);
            coverEl.style.background = `url("${TP.esc(imgUrl)}") center/cover no-repeat`;
            coverEl.hidden = false;
        } else {
            coverEl.hidden = true;
        }

        // Checklists HTML
        const checklistsHtml = currentDetail.checklists.map((cl) => {
            const total = cl.items.length;
            const done = cl.items.filter((i) => i.is_checked).length;
            const pct = total ? Math.round((done / total) * 100) : 0;
            return `
                <div class="tp-cm-section" data-checklist-id="${cl.id}">
                    <div class="tp-cm-section-head">
                        <h3>${TP.esc(cl.title)} <span class="tp-mono tp-muted" style="font-size:12px;">(${done}/${total} - ${pct}%)</span></h3>
                        ${canEdit ? `<button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-del-cl="${cl.id}">Hapus</button>` : ''}
                    </div>
                    <div class="tp-progress-bar"><div class="tp-progress-fill ${pct === 100 && total > 0 ? 'done' : ''}" style="width:${pct}%"></div></div>
                    <div class="tp-stack-sm">
                        ${cl.items.map((it) => `
                            <div class="tp-check-item ${it.is_checked ? 'checked' : ''}">
                                <label class="tp-checkbox-row" style="flex:1;">
                                    <input type="checkbox" data-toggle-ci="${it.id}" ${it.is_checked ? 'checked' : ''} ${canEdit ? '' : 'disabled'}>
                                    <span class="tp-check-text">${TP.esc(it.content)}</span>
                                    ${it.due_date ? `<span class="tp-badge tp-mono">${TP.esc(TP.formatDateShort(it.due_date))}</span>` : ''}
                                </label>
                                ${canEdit ? `
                                <div class="tp-inline-form">
                                    <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs" data-convert-ci="${it.id}" title="Jadikan kartu mandiri">Ke Kartu</button>
                                    <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-del-ci="${it.id}">Hapus</button>
                                </div>` : ''}
                            </div>
                        `).join('')}
                    </div>
                    ${canEdit ? `
                    <form class="tp-inline-form" style="margin-top:8px;" data-add-ci-form="${cl.id}">
                        <input type="text" placeholder="Tambah item checklist..." required maxlength="255">
                        <input type="date" title="Tenggat item (opsional)" style="width:auto;">
                        <button type="submit" class="tp-btn tp-btn-secondary tp-btn-xs">Tambah Item</button>
                    </form>` : ''}
                </div>
            `;
        }).join('');

        // Attachments HTML
        const attachmentsHtml = currentDetail.attachments.length ? `
            <div class="tp-cm-section">
                <div class="tp-cm-section-head"><h3>Lampiran (${currentDetail.attachments.length})</h3></div>
                <div class="tp-stack-sm">
                    ${currentDetail.attachments.map((att) => {
                        const isImg = att.mime_type && att.mime_type.startsWith('image/');
                        const href = att.type === 'file' ? TP.url('/' + att.file_path_or_url) : att.file_path_or_url;
                        return `
                            <div class="tp-attach-item">
                                <div class="tp-attach-thumb">
                                    ${isImg ? `<img src="${TP.esc(href)}" alt="${TP.esc(att.file_name)}" class="tp-attach-thumb">` : `<span class="tp-mono" style="font-size:11px;">${att.type === 'link' ? 'URL' : 'FILE'}</span>`}
                                </div>
                                <div style="flex:1;min-width:0;">
                                    <a href="${TP.esc(href)}" target="_blank" rel="noopener noreferrer" style="font-weight:600;word-break:break-all;">${TP.esc(att.file_name)}</a>
                                    <div class="tp-mono tp-muted" style="font-size:11px;">${TP.esc(att.created_at)}</div>
                                </div>
                                <div class="tp-inline-form">
                                    ${canEdit && isImg ? `<button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-set-img-cover="${TP.esc(att.file_path_or_url)}">Jadikan Sampul</button>` : ''}
                                    ${canEdit ? `<button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-del-att="${att.id}">Hapus</button>` : ''}
                                </div>
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        ` : '';

        // Custom Fields HTML
        const cfHtml = bd.custom_fields.length ? `
            <div class="tp-cm-section">
                <div class="tp-cm-section-head"><h3>Custom Fields</h3></div>
                <div class="tp-grid-2">
                    ${bd.custom_fields.map((cf) => {
                        const val = (c.custom_fields && c.custom_fields[cf.id] !== undefined) ? String(c.custom_fields[cf.id] ?? '') : '';
                        const dis = canEdit ? '' : 'disabled';
                        let ctrl = `<input type="text" data-cf-input="${cf.id}" value="${TP.esc(val)}" ${dis}>`;
                        if (cf.field_type === 'number') ctrl = `<input type="number" data-cf-input="${cf.id}" value="${TP.esc(val)}" ${dis}>`;
                        else if (cf.field_type === 'date') ctrl = `<input type="date" data-cf-input="${cf.id}" value="${TP.esc(val)}" ${dis}>`;
                        else if (cf.field_type === 'checkbox') ctrl = `<label class="tp-checkbox-row"><input type="checkbox" data-cf-check="${cf.id}" ${val === '1' ? 'checked' : ''} ${dis}><span>Ya</span></label>`;
                        else if (cf.field_type === 'dropdown') {
                            ctrl = `<select data-cf-input="${cf.id}" ${dis}><option value="">-- Pilih --</option>`
                                + (cf.options || []).map((o) => `<option value="${TP.esc(o)}" ${val === o ? 'selected' : ''}>${TP.esc(o)}</option>`).join('')
                                + '</select>';
                        }
                        return `<div class="tp-field"><label>${TP.esc(cf.name)}</label>${ctrl}</div>`;
                    }).join('')}
                </div>
            </div>
        ` : '';

        // Comments & Activities HTML
        const entriesHtml = currentDetail.entries.map((en) => {
            if (en.entry_type === 'comment') {
                const isMine = myId && Number(en.user_id) === myId;
                return `
                    <div class="tp-comment-item">
                        <div class="tp-inline-form" style="justify-content:space-between;margin-bottom:4px;">
                            <div class="tp-inline-form">
                                ${TP.avatarHtml(en, 'tp-avatar-sm')}
                                <strong>${TP.esc(en.full_name)}</strong>
                                <span class="tp-mono tp-muted" style="font-size:11px;">@${TP.esc(en.username)} - ${TP.esc(en.created_at)}</span>
                            </div>
                            ${(isMine || TP.isBoardAdmin()) ? `<button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" data-del-comment="${en.id}">Hapus</button>` : ''}
                        </div>
                        <div style="white-space:pre-wrap;">${TP.esc(en.content)}</div>
                    </div>
                `;
            }
            return `<div class="tp-activity-item"><strong>${TP.esc(en.full_name)}</strong> ${TP.esc(en.content)} <span class="tp-mono" style="font-size:11px;">(${TP.esc(en.created_at)})</span></div>`;
        }).join('');

        const bodyEl = document.getElementById('cardDetailBody');
        bodyEl.innerHTML = `
            <div class="tp-cm-grid">
                <div class="tp-cm-main">
                    <div class="tp-inline-form" style="justify-content:space-between;padding-right:34px;">
                        <span class="tp-mono tp-muted" style="font-size:12px;">#TP-${c.id} di kolom <strong>${TP.esc(listObj ? listObj.title : '-')}</strong></span>
                        ${canComment ? `<button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" id="cmWatchBtn">${isWatching ? 'Sedang Diikuti (Watch)' : 'Ikuti Kartu (Watch)'}</button>` : ''}
                    </div>
                    <input type="text" id="cmTitleInput" class="tp-cm-title-input" value="${TP.esc(c.title)}" ${canEdit ? '' : 'readonly'}>

                    <div class="tp-inline-form" style="margin-top:8px;gap:12px;">
                        ${c.member_ids.length ? `<div><small class="tp-muted">Anggota</small><div class="tp-avatar-stack" style="margin-top:3px;">${c.member_ids.map((id) => TP.avatarHtml(membersById[id], 'tp-avatar-sm')).join('')}</div></div>` : ''}
                        ${c.label_ids.length ? `<div><small class="tp-muted">Label</small><div class="tp-card-labels" style="margin-top:3px;">${c.label_ids.map((id) => { const l = labelsById[id]; return l ? `<span class="tp-label-chip" style="background:${TP.esc(l.color_hex)}" data-pattern="${TP.esc(l.pattern_type || 'solid')}">${TP.esc(l.name)}</span>` : ''; }).join('')}</div></div>` : ''}
                        ${due ? `<div><small class="tp-muted">Tenggat</small><div style="margin-top:3px;"><label class="tp-checkbox-row"><input type="checkbox" id="cmDueDoneCheck" ${c.is_completed ? 'checked' : ''} ${canEdit ? '' : 'disabled'}><span class="tp-badge tp-mono tp-badge-due-${due.key}">${TP.esc(c.due_date)} (${due.label})</span></label></div></div>` : ''}
                    </div>

                    <div class="tp-cm-section">
                        <div class="tp-cm-section-head">
                            <h3>Deskripsi</h3>
                            ${canEdit ? `<button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" id="cmEditDescBtn">Edit</button>` : ''}
                        </div>
                        <div id="cmDescPreview" class="tp-markdown-body">${TP.renderSafeMarkdown(c.description)}</div>
                        <form id="cmDescForm" class="tp-form" hidden>
                            <textarea id="cmDescTextarea" class="tp-desc-textarea" placeholder="Tulis deskripsi menggunakan Markdown (**tebal**, *miring*, - daftar)...">${TP.esc(c.description || '')}</textarea>
                            <div class="tp-inline-form">
                                <button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Simpan Deskripsi</button>
                                <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs" id="cmCancelDescBtn">Batal</button>
                            </div>
                        </form>
                    </div>

                    ${cfHtml}
                    ${checklistsHtml}
                    ${attachmentsHtml}

                    <div class="tp-cm-section">
                        <div class="tp-cm-section-head"><h3>Komentar &amp; Aktivitas</h3></div>
                        ${canComment ? `
                        <form id="cmCommentForm" class="tp-form tp-mb-md">
                            <textarea id="cmCommentInput" rows="2" placeholder="Tulis komentar... gunakan @username untuk menyebut anggota" required></textarea>
                            <div><button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Kirim Komentar</button></div>
                        </form>` : ''}
                        <div class="tp-stack-sm">${entriesHtml || '<div class="tp-muted">Belum ada aktivitas.</div>'}</div>
                    </div>
                </div>

                <aside class="tp-cm-sidebar">
                    ${canEdit ? `
                    <div class="tp-cm-sidebar-title">Tambahkan ke Kartu</div>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="members">Anggota (M)</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="labels">Label (L)</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="checklist">Checklist</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="dates">Tanggal (D)</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="attach">Lampiran</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="cover">Sampul Kartu</button>

                    <div id="cmPopoverArea" class="tp-cm-popover" hidden></div>

                    <div class="tp-cm-sidebar-title">Aksi Kartu</div>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" data-cm-pop="move">Pindahkan</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" id="cmCopyCardBtn">Salin Kartu</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" id="cmToggleTplBtn">${c.is_template ? 'Lepas Card Template' : 'Jadikan Card Template'}</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm tp-btn-full" id="cmArchiveCardBtn">${c.is_archived ? 'Pulihkan Kartu' : 'Arsipkan Kartu'}</button>
                    <button type="button" class="tp-btn tp-btn-danger tp-btn-sm tp-btn-full" id="cmDeleteCardBtn">Hapus Permanen</button>
                    ` : '<div class="tp-muted" style="font-size:12px;">Mode baca / komentar (Observer).</div>'}
                </aside>
            </div>
        `;

        bindModalEvents();
        if (openPopoverKey && canEdit) renderPopover(openPopoverKey);
    }

    function bindModalEvents() {
        const TP = window.TP;
        const c = currentDetail.card;

        document.getElementById('cmTitleInput')?.addEventListener('change', async (e) => {
            const title = e.target.value.trim();
            if (!title) return;
            await TP.api('/api/cards.php?action=update', { method: 'POST', body: { card_id: c.id, title } });
            await refresh(true);
        });

        document.getElementById('cmWatchBtn')?.addEventListener('click', async () => {
            await TP.api('/api/card_details.php?action=toggle_watch', { method: 'POST', body: { card_id: c.id } });
            await refresh(true);
        });

        document.getElementById('cmDueDoneCheck')?.addEventListener('change', async (e) => {
            await TP.api('/api/card_details.php?action=set_dates', {
                method: 'POST',
                body: { card_id: c.id, start_date: c.start_date, due_date: c.due_date, is_completed: e.target.checked },
            });
            await refresh(true);
        });

        // Description edit
        const descPrev = document.getElementById('cmDescPreview');
        const descForm = document.getElementById('cmDescForm');
        document.getElementById('cmEditDescBtn')?.addEventListener('click', () => {
            descPrev.hidden = true;
            descForm.hidden = false;
            document.getElementById('cmDescTextarea').focus();
        });
        document.getElementById('cmCancelDescBtn')?.addEventListener('click', () => {
            descForm.hidden = true;
            descPrev.hidden = false;
        });
        descForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            await TP.api('/api/cards.php?action=update', {
                method: 'POST',
                body: { card_id: c.id, description: document.getElementById('cmDescTextarea').value },
            });
            await refresh(true);
        });

        // Custom fields inputs
        document.querySelectorAll('[data-cf-input]').forEach((inp) => {
            inp.addEventListener('change', async () => {
                await TP.api('/api/card_details.php?action=set_custom_field', {
                    method: 'POST',
                    body: { card_id: c.id, field_id: Number(inp.dataset.cfInput), value_text: inp.value },
                });
                await refresh(true);
            });
        });
        document.querySelectorAll('[data-cf-check]').forEach((chk) => {
            chk.addEventListener('change', async () => {
                await TP.api('/api/card_details.php?action=set_custom_field', {
                    method: 'POST',
                    body: { card_id: c.id, field_id: Number(chk.dataset.cfCheck), value_text: chk.checked ? '1' : '0' },
                });
                await refresh(true);
            });
        });

        // Checklist events
        document.querySelectorAll('[data-del-cl]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/card_details.php?action=delete_checklist', { method: 'POST', body: { checklist_id: Number(btn.dataset.delCl) } });
                await refresh(true);
            });
        });
        document.querySelectorAll('[data-add-ci-form]').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const content = form.querySelector('input[type="text"]').value.trim();
                const due = form.querySelector('input[type="date"]').value;
                if (!content) return;
                await TP.api('/api/card_details.php?action=add_check_item', {
                    method: 'POST',
                    body: { checklist_id: Number(form.dataset.addCiForm), content, due_date: due || null },
                });
                await refresh(true);
            });
        });
        document.querySelectorAll('[data-toggle-ci]').forEach((chk) => {
            chk.addEventListener('change', async () => {
                const res = await TP.api('/api/card_details.php?action=toggle_check_item', {
                    method: 'POST',
                    body: { item_id: Number(chk.dataset.toggleCi), is_checked: chk.checked },
                });
                if (res.automations_triggered && res.automations_triggered.length) {
                    TP.toast('Otomasi dijalankan: ' + res.automations_triggered.join(', '), 'success');
                }
                await refresh(true);
            });
        });
        document.querySelectorAll('[data-convert-ci]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/card_details.php?action=convert_item_to_card', { method: 'POST', body: { item_id: Number(btn.dataset.convertCi) } });
                TP.toast('Item checklist dikonversi menjadi kartu mandiri.', 'success');
                await refresh(true);
            });
        });
        document.querySelectorAll('[data-del-ci]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/card_details.php?action=delete_check_item', { method: 'POST', body: { item_id: Number(btn.dataset.delCi) } });
                await refresh(true);
            });
        });

        // Attachments actions
        document.querySelectorAll('[data-set-img-cover]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/card_details.php?action=set_cover', {
                    method: 'POST',
                    body: { card_id: c.id, cover_type: 'image', cover_value: btn.dataset.setImgCover, cover_size: 'header' },
                });
                await refresh(true);
            });
        });
        document.querySelectorAll('[data-del-att]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/attachments.php?action=delete', { method: 'POST', body: { attachment_id: Number(btn.dataset.delAtt) } });
                await refresh(true);
            });
        });

        // Comments
        document.getElementById('cmCommentForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const txt = document.getElementById('cmCommentInput').value.trim();
            if (!txt) return;
            await TP.api('/api/card_details.php?action=add_comment', { method: 'POST', body: { card_id: c.id, content: txt } });
            await refresh(true);
        });
        document.querySelectorAll('[data-del-comment]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await TP.api('/api/card_details.php?action=delete_comment', { method: 'POST', body: { comment_id: Number(btn.dataset.delComment) } });
                await refresh(true);
            });
        });

        // Sidebar Popovers
        document.querySelectorAll('[data-cm-pop]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.cmPop;
                if (openPopoverKey === key) {
                    openPopoverKey = null;
                    document.getElementById('cmPopoverArea').hidden = true;
                } else {
                    renderPopover(key);
                }
            });
        });

        // Copy / Template / Archive / Delete
        document.getElementById('cmCopyCardBtn')?.addEventListener('click', async () => {
            await TP.api('/api/cards.php?action=copy', { method: 'POST', body: { card_id: c.id } });
            TP.toast('Kartu berhasil disalin.', 'success');
            await TP.reloadBoard();
        });
        document.getElementById('cmToggleTplBtn')?.addEventListener('click', async () => {
            await TP.api('/api/cards.php?action=toggle_template', { method: 'POST', body: { card_id: c.id } });
            await refresh(true);
        });
        document.getElementById('cmArchiveCardBtn')?.addEventListener('click', async () => {
            await TP.api('/api/cards.php?action=' + (c.is_archived ? 'restore' : 'archive'), { method: 'POST', body: { card_id: c.id } });
            TP.toast(c.is_archived ? 'Kartu dipulihkan.' : 'Kartu diarsipkan.', 'success');
            await refresh(true);
        });
        document.getElementById('cmDeleteCardBtn')?.addEventListener('click', async () => {
            if (!confirm('Hapus kartu ini secara permanen?')) return;
            await TP.api('/api/cards.php?action=delete', { method: 'POST', body: { card_id: c.id } });
            TP.closeModal('cardDetailModal');
            await TP.reloadBoard();
        });
    }

    function renderPopover(key) {
        const TP = window.TP;
        const bd = TP.state.boardData;
        const c = currentDetail.card;
        const area = document.getElementById('cmPopoverArea');
        if (!area) return;
        openPopoverKey = key;
        area.hidden = false;

        if (key === 'members') {
            area.innerHTML = '<strong>Pilih Anggota</strong><div class="tp-stack-sm" style="margin-top:6px;">' + bd.members.map((m) => {
                const has = c.member_ids.includes(m.id);
                return `<button type="button" class="tp-btn ${has ? 'tp-btn-primary' : 'tp-btn-secondary'} tp-btn-xs tp-btn-full" data-pop-mem="${m.id}">${TP.esc(m.full_name)} ${has ? '(Aktif)' : ''}</button>`;
            }).join('') + '</div>';
            area.querySelectorAll('[data-pop-mem]').forEach((b) => {
                b.addEventListener('click', async () => {
                    await TP.api('/api/card_details.php?action=toggle_member', { method: 'POST', body: { card_id: c.id, user_id: Number(b.dataset.popMem) } });
                    await refresh(true);
                });
            });
        } else if (key === 'labels') {
            area.innerHTML = '<strong>Pilih Label Warna</strong><div class="tp-stack-sm" style="margin-top:6px;">' + bd.labels.map((l) => {
                const has = c.label_ids.includes(l.id);
                return `<button type="button" class="tp-label-chip" style="background:${TP.esc(l.color_hex)};width:100%;justify-content:space-between;border:0;cursor:pointer;padding:6px 8px;" data-pattern="${TP.esc(l.pattern_type || 'solid')}" data-pop-lbl="${l.id}"><span>${TP.esc(l.name || l.color_hex)}</span><span>${has ? 'Aktif' : ''}</span></button>`;
            }).join('') + '</div>';
            area.querySelectorAll('[data-pop-lbl]').forEach((b) => {
                b.addEventListener('click', async () => {
                    await TP.api('/api/card_details.php?action=toggle_label', { method: 'POST', body: { card_id: c.id, label_id: Number(b.dataset.popLbl) } });
                    await refresh(true);
                });
            });
        } else if (key === 'checklist') {
            area.innerHTML = `<form id="popClForm" class="tp-form"><strong>Tambah Checklist</strong><input type="text" id="popClTitle" value="Daftar Periksa" required maxlength="120"><button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Buat Checklist</button></form>`;
            document.getElementById('popClForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                await TP.api('/api/card_details.php?action=add_checklist', { method: 'POST', body: { card_id: c.id, title: document.getElementById('popClTitle').value.trim() } });
                openPopoverKey = null;
                await refresh(true);
            });
        } else if (key === 'dates') {
            const sVal = c.start_date ? c.start_date.slice(0, 10) : '';
            const dVal = c.due_date ? c.due_date.replace(' ', 'T').slice(0, 16) : '';
            area.innerHTML = `
                <form id="popDateForm" class="tp-form">
                    <strong>Tanggal Mulai &amp; Tenggat</strong>
                    <div class="tp-field"><label>Tanggal Mulai</label><input type="date" id="popStartDate" value="${TP.esc(sVal)}"></div>
                    <div class="tp-field"><label>Tenggat Waktu</label><input type="datetime-local" id="popDueDate" value="${TP.esc(dVal)}"></div>
                    <button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Simpan Tanggal</button>
                </form>`;
            document.getElementById('popDateForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const sd = document.getElementById('popStartDate').value || null;
                const ddRaw = document.getElementById('popDueDate').value;
                const dd = ddRaw ? ddRaw.replace('T', ' ') + ':00' : null;
                await TP.api('/api/card_details.php?action=set_dates', { method: 'POST', body: { card_id: c.id, start_date: sd, due_date: dd, is_completed: c.is_completed } });
                openPopoverKey = null;
                await refresh(true);
            });
        } else if (key === 'attach') {
            area.innerHTML = `
                <form id="popUploadForm" class="tp-form tp-mb-md">
                    <strong>Unggah Berkas (maks 10 MB)</strong>
                    <input type="file" id="popFileInput" required>
                    <button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Unggah</button>
                </form>
                <form id="popLinkForm" class="tp-form">
                    <strong>Tautan URL</strong>
                    <input type="url" id="popLinkUrl" placeholder="https://..." required>
                    <input type="text" id="popLinkTitle" placeholder="Judul tautan (opsional)">
                    <button type="submit" class="tp-btn tp-btn-secondary tp-btn-xs">Tambah Tautan</button>
                </form>`;
            document.getElementById('popUploadForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const fi = document.getElementById('popFileInput');
                if (!fi.files.length) return;
                const fd = new FormData();
                fd.append('card_id', String(c.id));
                fd.append('file', fi.files[0]);
                try {
                    await TP.api('/api/attachments.php?action=upload_file', { method: 'POST', body: fd });
                    TP.toast('Lampiran berhasil diunggah.', 'success');
                    openPopoverKey = null;
                    await refresh(true);
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
            document.getElementById('popLinkForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    await TP.api('/api/attachments.php?action=add_link', {
                        method: 'POST',
                        body: { card_id: c.id, url: document.getElementById('popLinkUrl').value.trim(), title: document.getElementById('popLinkTitle').value.trim() },
                    });
                    openPopoverKey = null;
                    await refresh(true);
                } catch (err) {
                    TP.toast(err.message, 'error');
                }
            });
        } else if (key === 'cover') {
            const colors = ['#ce7c8a', '#2f9e66', '#2b7de9', '#7c5dfa', '#d96b27', '#d9141d', '#179bb0', '#393b43'];
            area.innerHTML = `
                <strong>Sampul Kartu</strong>
                <div class="tp-bg-picker" style="margin:6px 0;">
                    ${colors.map((hex) => `<button type="button" class="tp-bg-swatch" style="background:${hex};width:30px;height:22px;" data-cov-col="${hex}"></button>`).join('')}
                </div>
                <div class="tp-inline-form" style="margin-bottom:6px;">
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-cov-size="header">Mode Pita Atas</button>
                    <button type="button" class="tp-btn tp-btn-secondary tp-btn-xs" data-cov-size="full">Mode Penuh</button>
                </div>
                <button type="button" class="tp-btn tp-btn-ghost tp-btn-xs tp-danger-text" id="popClearCover">Hapus Sampul</button>`;
            area.querySelectorAll('[data-cov-col]').forEach((b) => {
                b.addEventListener('click', async () => {
                    await TP.api('/api/card_details.php?action=set_cover', { method: 'POST', body: { card_id: c.id, cover_type: 'color', cover_value: b.dataset.covCol, cover_size: c.cover_size || 'header' } });
                    await refresh(true);
                });
            });
            area.querySelectorAll('[data-cov-size]').forEach((b) => {
                b.addEventListener('click', async () => {
                    await TP.api('/api/card_details.php?action=set_cover', { method: 'POST', body: { card_id: c.id, cover_type: c.cover_type || 'color', cover_value: c.cover_value || '#ce7c8a', cover_size: b.dataset.covSize } });
                    await refresh(true);
                });
            });
            document.getElementById('popClearCover').addEventListener('click', async () => {
                await TP.api('/api/card_details.php?action=set_cover', { method: 'POST', body: { card_id: c.id, cover_type: null, cover_value: null } });
                await refresh(true);
            });
        } else if (key === 'move') {
            const activeLists = bd.lists.filter((l) => !l.is_archived);
            area.innerHTML = `
                <form id="popMoveForm" class="tp-form">
                    <strong>Pindahkan Kartu Cepat</strong>
                    <select id="popMoveList">
                        ${activeLists.map((l) => `<option value="${l.id}" ${l.id === c.list_id ? 'selected' : ''}>${TP.esc(l.title)}</option>`).join('')}
                    </select>
                    <button type="submit" class="tp-btn tp-btn-primary tp-btn-xs">Pindahkan ke Kolom</button>
                </form>`;
            document.getElementById('popMoveForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const targetListId = Number(document.getElementById('popMoveList').value);
                const targetCards = bd.cards.filter((x) => x.list_id === targetListId && !x.is_archived);
                const maxPos = targetCards.length ? Math.max(...targetCards.map((x) => x.position)) : null;
                const res = await TP.api('/api/cards.php?action=move', { method: 'POST', body: { card_id: c.id, target_list_id: targetListId, prev_pos: maxPos, next_pos: null } });
                if (res.automations_triggered && res.automations_triggered.length) {
                    TP.toast('Otomasi dijalankan: ' + res.automations_triggered.join(', '), 'success');
                }
                openPopoverKey = null;
                await refresh(true);
            });
        }
    }

    async function toggleSelfAssign() {
        const TP = window.TP;
        if (!currentDetail || !TP.boot.user || !TP.canEditBoard()) return;
        await TP.api('/api/card_details.php?action=toggle_member', {
            method: 'POST',
            body: { card_id: currentDetail.card.id, user_id: Number(TP.boot.user.id) },
        });
        await refresh(true);
    }

    window.TPCardModal = { open, openPopover: renderPopover, toggleSelfAssign };
})();
