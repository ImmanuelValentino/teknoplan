<?php
declare(strict_types=1);
$pageTitle = 'Beranda Workspace - Teknoplan';
$bodyPage = 'dashboard';
require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/navbar.php';
?>
<div class="tp-dashboard-layout">
    <aside class="tp-sidebar" aria-label="Navigasi Workspace">
        <nav class="tp-sidebar-nav">
            <button type="button" class="tp-sidebar-link active" data-dash-tab="boards">
                <?= tp_icon('kanban', 16) ?> <span>Papan Proyek</span>
            </button>
            <button type="button" class="tp-sidebar-link" data-dash-tab="templates">
                <?= tp_icon('template', 16) ?> <span>Galeri Templat</span>
            </button>
        </nav>

        <div class="tp-sidebar-section-head">
            <span>WORKSPACE</span>
            <button type="button" class="tp-icon-btn" id="openCreateWsBtn" title="Buat Workspace baru" aria-label="Buat Workspace baru">
                <?= tp_icon('plus', 15) ?>
            </button>
        </div>
        <div id="sidebarWorkspaceList" class="tp-sidebar-ws-list">
            <div class="tp-muted tp-pad-sm">Memuat Workspace...</div>
        </div>
    </aside>

    <main class="tp-dashboard-main" id="dashboardMain">
        <div id="dashTabBoards" class="tp-dash-tab">
            <section class="tp-dash-section" id="starredSection" hidden>
                <h2 class="tp-section-title"><?= tp_icon('star', 17) ?> Papan Berbintang</h2>
                <div id="starredBoardsGrid" class="tp-board-grid"></div>
            </section>

            <section class="tp-dash-section" id="recentSection" hidden>
                <h2 class="tp-section-title"><?= tp_icon('clock', 17) ?> Baru Dilihat</h2>
                <div id="recentBoardsGrid" class="tp-board-grid"></div>
            </section>

            <section class="tp-dash-section">
                <div class="tp-section-head-row">
                    <h2 class="tp-section-title"><?= tp_icon('building', 17) ?> Workspace Anda</h2>
                    <button type="button" class="tp-btn tp-btn-primary tp-btn-sm" id="dashCreateBoardBtn">
                        <?= tp_icon('plus', 14) ?> Buat Board Baru
                    </button>
                </div>
                <div id="workspacesBoardsContainer" class="tp-ws-groups">
                    <div class="tp-muted">Memuat daftar papan...</div>
                </div>
            </section>

            <section class="tp-dash-section" id="closedBoardsSection" hidden>
                <h2 class="tp-section-title"><?= tp_icon('archive', 17) ?> Papan Tertutup (Arsip)</h2>
                <div id="closedBoardsGrid" class="tp-board-grid"></div>
            </section>
        </div>

        <div id="dashTabTemplates" class="tp-dash-tab" hidden>
            <section class="tp-dash-section">
                <h2 class="tp-section-title"><?= tp_icon('template', 17) ?> Galeri Templat Papan Bawaan</h2>
                <p class="tp-muted">Pilih salah satu templat siap pakai di bawah ini untuk langsung membuat papan proyek baru.</p>
                <div id="builtinTemplatesGrid" class="tp-template-grid"></div>
            </section>
            <section class="tp-dash-section" id="userTemplatesSection" hidden>
                <h2 class="tp-section-title"><?= tp_icon('copy', 17) ?> Templat Papan Kustom Anda</h2>
                <div id="userTemplatesGrid" class="tp-template-grid"></div>
            </section>
        </div>

        <div id="dashTabWsMembers" class="tp-dash-tab" hidden>
            <div class="tp-section-head-row">
                <div>
                    <h2 id="wsMembersTitle" class="tp-section-title"><?= tp_icon('users', 18) ?> Anggota Workspace</h2>
                    <p id="wsMembersDesc" class="tp-muted"></p>
                </div>
                <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm" data-dash-tab="boards">Kembali ke Papan</button>
            </div>

            <div class="tp-card-panel tp-mb-md" id="wsInviteCard">
                <h3>Undang Anggota Baru</h3>
                <form id="wsInviteForm" class="tp-inline-form">
                    <input type="hidden" id="wsInviteId" name="workspace_id">
                    <input type="text" id="wsInviteIdentity" name="identity" required placeholder="Username atau email pengguna terdaftar">
                    <select id="wsInviteRole" name="role">
                        <option value="member">Member</option>
                        <option value="admin">Admin</option>
                    </select>
                    <button type="submit" class="tp-btn tp-btn-primary tp-btn-sm">Undang</button>
                </form>
            </div>

            <div class="tp-card-panel">
                <div id="wsMembersTableWrap"></div>
            </div>
        </div>
    </main>
</div>

<!-- Modal Buat Board -->
<div class="tp-modal-backdrop" id="createBoardModal" hidden>
    <div class="tp-modal tp-modal-sm" role="dialog" aria-modal="true" aria-labelledby="createBoardTitle">
        <div class="tp-modal-head">
            <h2 id="createBoardTitle">Buat Papan Baru</h2>
            <button type="button" class="tp-icon-btn" data-close-modal="createBoardModal" aria-label="Tutup"><?= tp_icon('x', 18) ?></button>
        </div>
        <form id="createBoardForm" class="tp-form tp-modal-body">
            <div class="tp-field">
                <label for="cbWorkspace">Workspace</label>
                <select id="cbWorkspace" name="workspace_id" required></select>
            </div>
            <div class="tp-field">
                <label for="cbTitle">Judul Papan</label>
                <input type="text" id="cbTitle" name="title" required minlength="2" maxlength="160" placeholder="Contoh: Rilis Produk Q4">
            </div>
            <div class="tp-field">
                <label for="cbVisibility">Visibilitas</label>
                <select id="cbVisibility" name="visibility">
                    <option value="workspace">Workspace (Semua anggota Workspace)</option>
                    <option value="private">Private (Hanya anggota diundang)</option>
                    <option value="public">Public (Dapat dilihat publik)</option>
                </select>
            </div>
            <div class="tp-field">
                <label for="cbTemplate">Gunakan Templat (Opsional)</label>
                <select id="cbTemplate" name="template_id">
                    <option value="">Papan Kosong (3 Kolom Dasar)</option>
                </select>
            </div>
            <div class="tp-field">
                <label>Latar Belakang Papan</label>
                <div id="cbBgPicker" class="tp-bg-picker"></div>
                <input type="hidden" id="cbBgType" name="bg_type" value="gradient">
                <input type="hidden" id="cbBgValue" name="bg_value" value="rose-slate">
            </div>
            <div class="tp-modal-actions">
                <button type="button" class="tp-btn tp-btn-secondary" data-close-modal="createBoardModal">Batal</button>
                <button type="submit" class="tp-btn tp-btn-primary">Buat Papan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Buat Workspace -->
<div class="tp-modal-backdrop" id="createWsModal" hidden>
    <div class="tp-modal tp-modal-sm" role="dialog" aria-modal="true" aria-labelledby="createWsTitle">
        <div class="tp-modal-head">
            <h2 id="createWsTitle">Buat Workspace Baru</h2>
            <button type="button" class="tp-icon-btn" data-close-modal="createWsModal" aria-label="Tutup"><?= tp_icon('x', 18) ?></button>
        </div>
        <form id="createWsForm" class="tp-form tp-modal-body">
            <div class="tp-field">
                <label for="cwsName">Nama Workspace</label>
                <input type="text" id="cwsName" name="name" required minlength="2" maxlength="120" placeholder="Contoh: Divisi Pengembangan Web">
            </div>
            <div class="tp-field">
                <label for="cwsDesc">Deskripsi Singkat</label>
                <textarea id="cwsDesc" name="description" rows="3" placeholder="Tujuan ruang kerja ini..."></textarea>
            </div>
            <div class="tp-modal-actions">
                <button type="button" class="tp-btn tp-btn-secondary" data-close-modal="createWsModal">Batal</button>
                <button type="submit" class="tp-btn tp-btn-primary">Simpan Workspace</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
