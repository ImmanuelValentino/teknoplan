/* ==========================================================================
   TEKNOPLAN — Pointer Events Drag-and-Drop Engine (Desktop & Touch)
   Optimistic UI + Fractional Indexing + Error Rollback
   ========================================================================== */
(function () {
    'use strict';

    let dragState = null;

    function computeFractionalNeighbors(container, movingEl, selector) {
        const items = Array.from(container.querySelectorAll(selector)).filter((el) => el !== movingEl);
        const idx = items.indexOf(dragState.placeholder);
        // Cari posisi placeholder di antara elemen nyata
        const children = Array.from(container.children).filter((el) => el !== movingEl);
        const phIdx = children.indexOf(dragState.placeholder);

        let prevPos = null;
        let nextPos = null;
        for (let i = phIdx - 1; i >= 0; i--) {
            if (children[i].matches(selector)) {
                prevPos = parseFloat(children[i].dataset.position);
                break;
            }
        }
        for (let i = phIdx + 1; i < children.length; i++) {
            if (children[i].matches(selector)) {
                nextPos = parseFloat(children[i].dataset.position);
                break;
            }
        }
        return { prevPos, nextPos };
    }

    function startCardDrag(cardEl, startEvent) {
        const rect = cardEl.getBoundingClientRect();
        const ghost = cardEl.cloneNode(true);
        ghost.className = cardEl.className + ' tp-card-ghost';
        ghost.style.left = rect.left + 'px';
        ghost.style.top = rect.top + 'px';
        ghost.style.width = rect.width + 'px';
        document.body.appendChild(ghost);

        const placeholder = document.createElement('div');
        placeholder.className = 'tp-drop-placeholder';
        placeholder.style.height = Math.max(40, rect.height) + 'px';

        dragState = {
            type: 'card',
            el: cardEl,
            cardId: Number(cardEl.dataset.cardId),
            origParent: cardEl.parentElement,
            origNext: cardEl.nextElementSibling,
            ghost,
            placeholder,
            offsetX: startEvent.clientX - rect.left,
            offsetY: startEvent.clientY - rect.top,
        };

        cardEl.classList.add('is-dragging');
        cardEl.parentElement.insertBefore(placeholder, cardEl);
        cardEl.style.display = 'none';
    }

    function onPointerMove(e) {
        if (!dragState) return;
        e.preventDefault();
        const { ghost, placeholder } = dragState;
        ghost.style.left = (e.clientX - dragState.offsetX) + 'px';
        ghost.style.top = (e.clientY - dragState.offsetY) + 'px';

        // Cari target list container di bawah pointer
        const elemBelow = document.elementFromPoint(e.clientX, e.clientY);
        if (!elemBelow) return;

        const listCol = elemBelow.closest('.tp-list-col');
        if (!listCol) return;
        const cardsBox = listCol.querySelector('.tp-list-cards');
        if (!cardsBox) return;

        document.querySelectorAll('.tp-list-cards.drop-target').forEach((x) => x.classList.remove('drop-target'));
        cardsBox.classList.add('drop-target');

        const cards = Array.from(cardsBox.querySelectorAll('.tp-card')).filter((c) => c !== dragState.el);
        let inserted = false;
        for (const c of cards) {
            const r = c.getBoundingClientRect();
            if (e.clientY < r.top + r.height / 2) {
                cardsBox.insertBefore(placeholder, c);
                inserted = true;
                break;
            }
        }
        if (!inserted) {
            cardsBox.appendChild(placeholder);
        }
    }

    async function onPointerUp() {
        if (!dragState) return;
        const st = dragState;
        dragState = null;

        document.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerup', onPointerUp);
        document.removeEventListener('pointercancel', onPointerUp);
        document.querySelectorAll('.tp-list-cards.drop-target').forEach((x) => x.classList.remove('drop-target'));

        st.ghost.remove();
        const targetContainer = st.placeholder.parentElement;
        const targetListId = Number(targetContainer.dataset.cardsContainer);

        // Hitung posisi Fractional Indexing
        const children = Array.from(targetContainer.children).filter((el) => el !== st.el);
        const phIdx = children.indexOf(st.placeholder);
        let prevPos = null;
        let nextPos = null;
        for (let i = phIdx - 1; i >= 0; i--) {
            if (children[i].matches('.tp-card')) {
                prevPos = parseFloat(children[i].dataset.position);
                break;
            }
        }
        for (let i = phIdx + 1; i < children.length; i++) {
            if (children[i].matches('.tp-card')) {
                nextPos = parseFloat(children[i].dataset.position);
                break;
            }
        }

        // Optimistic UI placement
        targetContainer.insertBefore(st.el, st.placeholder);
        st.placeholder.remove();
        st.el.style.display = '';
        st.el.classList.remove('is-dragging');
        st.el.dataset.justDragged = '1';
        setTimeout(() => { delete st.el.dataset.justDragged; }, 120);

        let optimisticPos = 1000.0;
        if (prevPos !== null && nextPos !== null) optimisticPos = (prevPos + nextPos) / 2.0;
        else if (prevPos !== null) optimisticPos = prevPos + 1000.0;
        else if (nextPos !== null) optimisticPos = nextPos / 2.0;

        st.el.dataset.listId = String(targetListId);
        st.el.dataset.position = String(optimisticPos);

        // Update state lokal secara optimistik
        const bd = window.TP.state.boardData;
        const cardObj = bd?.cards.find((c) => c.id === st.cardId);
        const prevState = cardObj ? { list_id: cardObj.list_id, position: cardObj.position } : null;
        if (cardObj) {
            cardObj.list_id = targetListId;
            cardObj.position = optimisticPos;
        }

        try {
            const res = await window.TP.api('/api/cards.php?action=move', {
                method: 'POST',
                body: {
                    card_id: st.cardId,
                    target_list_id: targetListId,
                    prev_pos: prevPos,
                    next_pos: nextPos,
                },
            });
            if (cardObj) {
                cardObj.position = res.position;
                st.el.dataset.position = String(res.position);
            }
            if (res.rebalanced || (res.automations_triggered && res.automations_triggered.length)) {
                if (res.automations_triggered && res.automations_triggered.length) {
                    window.TP.toast('Otomasi dijalankan: ' + res.automations_triggered.join(', '), 'success');
                }
                await window.TP.reloadBoard();
            }
        } catch (err) {
            // Rollback otomatis bila server gagal
            if (cardObj && prevState) {
                cardObj.list_id = prevState.list_id;
                cardObj.position = prevState.position;
            }
            if (st.origNext && st.origNext.parentElement === st.origParent) {
                st.origParent.insertBefore(st.el, st.origNext);
            } else {
                st.origParent.appendChild(st.el);
            }
            window.TP.toast('Gagal memindahkan kartu, dikembalikan ke posisi semula: ' + err.message, 'error');
        }
    }

    function attachListHorizontalDrag() {
        const canvas = document.getElementById('viewBoard');
        if (!canvas) return;
        let draggingList = null;

        canvas.querySelectorAll('.tp-list-col').forEach((col) => {
            const handle = col.querySelector('[data-list-drag-handle]');
            if (!handle) return;
            col.draggable = true;
            col.addEventListener('dragstart', (e) => {
                if (e.target.closest('input, button, .tp-card')) {
                    e.preventDefault();
                    return;
                }
                draggingList = col;
                col.classList.add('dragging-list');
                e.dataTransfer.effectAllowed = 'move';
            });
            col.addEventListener('dragover', (e) => {
                if (!draggingList || draggingList === col) return;
                e.preventDefault();
                const rect = col.getBoundingClientRect();
                if (e.clientX < rect.left + rect.width / 2) {
                    canvas.insertBefore(draggingList, col);
                } else {
                    canvas.insertBefore(draggingList, col.nextElementSibling);
                }
            });
            col.addEventListener('dragend', async () => {
                if (!draggingList) return;
                const moved = draggingList;
                draggingList = null;
                moved.classList.remove('dragging-list');

                const cols = Array.from(canvas.querySelectorAll('.tp-list-col'));
                const idx = cols.indexOf(moved);
                const prevPos = idx > 0 ? parseFloat(cols[idx - 1].dataset.position) : null;
                const nextPos = idx < cols.length - 1 ? parseFloat(cols[idx + 1].dataset.position) : null;
                try {
                    const res = await window.TP.api('/api/lists.php?action=move', {
                        method: 'POST',
                        body: { list_id: Number(moved.dataset.listId), prev_pos: prevPos, next_pos: nextPos },
                    });
                    moved.dataset.position = String(res.position);
                    const lObj = window.TP.state.boardData?.lists.find((x) => x.id === Number(moved.dataset.listId));
                    if (lObj) lObj.position = res.position;
                    if (res.rebalanced) await window.TP.reloadBoard();
                } catch (err) {
                    window.TP.toast(err.message, 'error');
                    await window.TP.reloadBoard();
                }
            });
        });
    }

    window.TPDragDrop = {
        attach() {
            const canvas = document.getElementById('viewBoard');
            if (!canvas) return;

            canvas.querySelectorAll('.tp-card').forEach((cardEl) => {
                cardEl.addEventListener('pointerdown', (e) => {
                    if (e.button !== 0 && e.pointerType === 'mouse') return;
                    if (e.target.closest('button, a, input, select')) return;

                    const startX = e.clientX;
                    const startY = e.clientY;
                    let moved = false;

                    const onInitMove = (mv) => {
                        if (Math.hypot(mv.clientX - startX, mv.clientY - startY) > 6) {
                            moved = true;
                            cleanupInit();
                            startCardDrag(cardEl, mv);
                            document.addEventListener('pointermove', onPointerMove, { passive: false });
                            document.addEventListener('pointerup', onPointerUp);
                            document.addEventListener('pointercancel', onPointerUp);
                        }
                    };
                    const cleanupInit = () => {
                        document.removeEventListener('pointermove', onInitMove);
                        document.removeEventListener('pointerup', cleanupInit);
                        document.removeEventListener('pointercancel', cleanupInit);
                    };

                    document.addEventListener('pointermove', onInitMove);
                    document.addEventListener('pointerup', cleanupInit);
                    document.addEventListener('pointercancel', cleanupInit);
                });
            });

            attachListHorizontalDrag();
        },
    };
})();
