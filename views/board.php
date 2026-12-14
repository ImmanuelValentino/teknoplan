<?php
declare(strict_types=1);
$pageTitle = ($boardMeta['title'] ?? 'Papan Proyek') . ' - Teknoplan';
$bodyPage = 'board';
$extraScripts = ['drag-drop.js', 'card-modal.js', 'board-views.js'];
require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/navbar.php';
?>
<script>
    window.TEKNOPLAN_BOARD_SLUG = <?= json_encode($boardSlug ?? '', JSON_UNESCAPED_UNICODE) ?>;
</script>

<div id="boardSurface" class="tp-board-surface">
    <!-- Header Board -->
    <div class="tp-board-header">
        <div class="tp-board-header-left">
            <input type="text" id="boardTitleInput" class="tp-board-title-input" value="<?= tp_sanitize($boardMeta['title'] ?? '') ?>" aria-label="Judul papan" readonly>
            <button type="button" class="tp-board-pill-btn" id="boardStarBtn" title="Tandai favorit" aria-label="Tandai favorit">
                <?= tp_icon('star', 16) ?>
            </button>
            <select id="boardVisibilitySelect" class="tp-board-select" aria-label="Visibilitas papan">
                <option value="private">Private</option>
                <option value="workspace">Workspace</option>
                <option value="public">Public</option>
            </select>
            <span id="boardRoleBadge" class="tp-role-pill tp-mono"></span>
        </div>

        <div class="tp-board-header-center">
            <div class="tp-view-switcher" role="tablist" aria-label="Pengalih tampilan papan">
                <button type="button" class="tp-view-btn active" data-view="board" role="tab" aria-selected="true">
                    <?= tp_icon('kanban', 15) ?> <span>Board</span>
                </button>
                <button type="button" class="tp-view-btn" data-view="table" role="tab" aria-selected="false">
                    <?= tp_icon('table', 15) ?> <span>Tabel</span>
                </button>
                <button type="button" class="tp-view-btn" data-view="calendar" role="tab" aria-selected="false">
                    <?= tp_icon('calendar', 15) ?> <span>Kalender</span>
                </button>
                <button type="button" class="tp-view-btn" data-view="dashboard" role="tab" aria-selected="false">
                    <?= tp_icon('chart', 15) ?> <span>Dashboard</span>
                </button>
            </div>
        </div>

        <div class="tp-board-header-right">
            <div id="boardMembersAvatars" class="tp-avatar-stack"></div>
            <button type="button" class="tp-board-pill-btn" id="openShareModalBtn">
                <?= tp_icon('users', 15) ?> <span>Bagikan</span>
            </button>
            <button type="button" class="tp-board-pill-btn" id="toggleFilterBarBtn" title="Filter papan (F)">
                <?= tp_icon('filter', 15) ?> <span>Filter</span>
                <span id="filterActiveCount" class="tp-mini-badge" hidden>0</span>
            </button>
            <button type="button" class="tp-board-pill-btn" id="openAutomationModalBtn" title="Aturan Otomasi">
                <?= tp_icon('zap', 15) ?> <span>Otomasi</span>
            </button>
            <button type="button" class="tp-board-pill-btn" id="openBoardDrawerBtn" aria-label="Menu papan">
                <?= tp_icon('menu', 16) ?> <span>Menu</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar (F) -->
    <div id="boardFilterBar" class="tp-filter-bar" hidden>
        <div class="tp-filter-group">
            <input type="search" id="filterKeyword" class="tp-input-sm" placeholder="Saring judul kartu...">
        </div>
        <div class="tp-filter-group">
            <select id="filterMember" class="tp-input-sm">
                <option value="">Semua Anggota</option>
            </select>
        </div>
        <div class="tp-filter-group">
            <select id="filterLabel" class="tp-input-sm">
                <option value="">Semua Label</option>
            </select>
        </div>
        <div class="tp-filter-group">
            <select id="filterDue" class="tp-input-sm">
                <option value="">Semua Tenggat</option>
                <option value="overdue">Terlambat</option>
                <option value="due_soon">Segera Jatuh Tempo (24 jam)</option>
                <option value="completed">Selesai</option>
                <option value="no_due">Tanpa Tenggat</option>
            </select>
        </div>
        <button type="button" class="tp-btn tp-btn-secondary tp-btn-sm" id="filterMyCardsBtn" title="Pintasan Q">Kartu Saya (Q)</button>
        <button type="button" class="tp-btn tp-btn-ghost tp-btn-sm" id="filterResetBtn">Reset Filter</button>
    </div>

    <!-- Banner Observer / Closed -->
    <div id="boardNoticeBanner" class="tp-board-banner" hidden></div>

    <!-- Kontainer Multi-View -->
    <main class="tp-board-viewport">
        <div id="viewBoard" class="tp-kanban-canvas" aria-label="Kanvas Kanban"></div>
        <div id="viewTable" class="tp-alt-view" hidden></div>
        <div id="viewCalendar" class="tp-alt-view" hidden></div>
        <div id="viewDashboard" class="tp-alt-view" hidden></div>
    </main>
</div>

<!-- Right Drawer: Menu Board -->
<aside id="boardMenuDrawer" class="tp-drawer" hidden aria-label="Menu Board">
    <div class="tp-drawer-head">
        <h2>Menu Papan</h2>
        <button type="button" class="tp-icon-btn" id="closeBoardDrawerBtn" aria-label="Tutup menu"><?= tp_icon('x', 18) ?></button>
    </div>
    <div class="tp-drawer-tabs">
        <button type="button" class="tp-drawer-tab active" data-drawer-tab="settings">Pengaturan</button>
        <button type="button" class="tp-drawer-tab" data-drawer-tab="labels">Label</button>
        <button type="button" class="tp-drawer-tab" data-drawer-tab="fields">Custom Fields</button>
        <button type="button" class="tp-drawer-tab" data-drawer-tab="archive">Arsip</button>
        <button type="button" class="tp-drawer-tab" data-drawer-tab="activity">Aktivitas</button>
    </div>
    <div class="tp-drawer-body">
        <div id="drawerTabSettings" class="tp-drawer-pane">
            <h3>Latar Belakang Papan</h3>
            <div id="drawerBgPicker" class="tp-bg-picker tp-mb-md"></div>
            <form id="drawerBgImageForm" class="tp-inline-form tp-mb-md">
                <input type="url" id="drawerBgImageUrl" placeholder="URL gambar latar (https://...)">
                <button type="submit" class="tp-btn tp-btn-secondary tp-btn-sm">Terapkan</button>
            </form>
            <hr class="tp-divider">
            <h3>Aksesibilitas Label</h3>
            <label class="tp-checkbox-row tp-mb-md">
                <input type="checkbox" id="colorblindModeToggle">
                <span>Aktifkan pola tekstur ramah buta warna</span>
            </label>
            <hr class="tp-divider">
            <div id="drawerAdminActions" class="tp-stack-sm">
                <button type="button" class="tp-btn tp-btn-secondary tp-btn-full" id="saveBoardAsTemplateBtn">
                    <?= tp_icon('template', 15) ?> Simpan sebagai Templat Papan
                </button>
                <button type="button" class="tp-btn tp-btn-danger tp-btn-full" id="closeBoardBtn">
                    <?= tp_icon('archive', 15) ?> Tutup Papan
                </button>
            </div>
            <hr class="tp-divider">
            <h3>Pintasan Keyboard</h3>
            <ul class="tp-shortcuts-list tp-mono">
                <li><kbd>N</kbd> Tambah kartu baru</li>
                <li><kbd>F</kbd> Buka/tutup filter papan</li>
                <li><kbd>Q</kbd> Filter kartu saya</li>
                <li><kbd>/</kbd> Fokus pencarian global</li>
                <li><kbd>L</kbd> <kbd>M</kbd> <kbd>D</kbd> Label/Anggota/Tanggal (di modal)</li>
                <li><kbd>Space</kbd> Tugaskan diri sendiri (di modal)</li>
                <li><kbd>Esc</kbd> Tutup modal atau drawer</li>
            </ul>
        </div>

        <div id="drawerTabLabels" class="tp-drawer-pane" hidden>
            <div id="drawerLabelsList" class="tp-stack-sm tp-mb-md"></div>
            <form id="newLabelForm" class="tp-form">
                <h3>Tambah Label Baru</h3>
                <div class="tp-field">
                    <input type="text" id="newLabelName" placeholder="Nama label (misal: QA)" maxlength="60">
                </div>
                <div class="tp-inline-form">
                    <input type="color" id="newLabelColor" value="#ce7c8a">
                    <select id="newLabelPattern">
                        <option value="solid">Polos</option>
                        <option value="stripe">Garis</option>
                        <option value="dots">Titik</option>
                        <option value="diag">Diagonal</option>
                        <option value="grid">Kotak</option>
                        <option value="cross">Silang</option>
                    </select>
                    <button type="submit" class="tp-btn tp-btn-primary tp-btn-sm">Tambah</button>
                </div>
            </form>
        </div>

        <div id="drawerTabFields" class="tp-drawer-pane" hidden>
            <div id="drawerCustomFieldsList" class="tp-stack-sm tp-mb-md"></div>
            <form id="newCustomFieldForm" class="tp-form">
                <h3>Tambah Custom Field (Admin)</h3>
                <div class="tp-field">
                    <label for="cfName">Nama Kolom</label>
                    <input type="text" id="cfName" required maxlength="80" placeholder="Contoh: Prioritas, Estimasi Jam">
                </div>
                <div class="tp-field">
                    <label for="cfType">Tipe Data</label>
                    <select id="cfType">
                        <option value="text">Teks</option>
                        <option value="number">Angka</option>
                        <option value="date">Tanggal</option>
                        <option value="checkbox">Centang</option>
                        <option value="dropdown">Pilihan Dropdown</option>
                    </select>
                </div>
                <div class="tp-field" id="cfOptionsWrap" hidden>
                    <label for="cfOptions">Opsi Dropdown (pisahkan koma)</label>
                    <input type="text" id="cfOptions" placeholder="Rendah, Sedang, Tinggi, Kritis">
                </div>
                <button type="submit" class="tp-btn tp-btn-primary tp-btn-sm">Simpan Kolom Kustom</button>
            </form>
        </div>

        <div id="drawerTabArchive" class="tp-drawer-pane" hidden>
            <h3>Kartu Terarsip</h3>
            <div id="archivedCardsList" class="tp-stack-sm tp-mb-md"></div>
            <h3>Kolom List Terarsip</h3>
            <div id="archivedListsList" class="tp-stack-sm"></div>
        </div>

        <div id="drawerTabActivity" class="tp-drawer-pane" hidden>
            <div id="boardActivityFeed" class="tp-activity-feed"></div>
        </div>
    </div>
</aside>

<!-- Modal Bagikan & Anggota Board -->
<div class="tp-modal-backdrop" id="shareBoardModal" hidden>
    <div class="tp-modal tp-modal-md" role="dialog" aria-modal="true" aria-labelledby="shareModalTitle">
        <div class="tp-modal-head">
            <h2 id="shareModalTitle">Anggota &amp; Hak Akses Papan</h2>
            <button type="button" class="tp-icon-btn" data-close-modal="shareBoardModal" aria-label="Tutup"><?= tp_icon('x', 18) ?></button>
        </div>
        <div class="tp-modal-body">
            <form id="boardInviteForm" class="tp-inline-form tp-mb-md">
                <input type="text" id="boardInviteIdentity" required placeholder="Username atau email pengguna">
                <select id="boardInviteRole">
                    <option value="member">Member (Edit penuh)</option>
                    <option value="observer">Observer (Baca &amp; Komentar)</option>
                    <option value="admin">Admin (Kelola papan)</option>
                </select>
                <button type="submit" class="tp-btn tp-btn-primary tp-btn-sm">Tambahkan</button>
            </form>
            <div id="shareMembersList" class="tp-stack-sm"></div>
        </div>
    </div>
</div>

<!-- Modal Automation Rule Engine -->
<div class="tp-modal-backdrop" id="automationModal" hidden>
    <div class="tp-modal tp-modal-md" role="dialog" aria-modal="true" aria-labelledby="autoModalTitle">
        <div class="tp-modal-head">
            <h2 id="autoModalTitle">Automation Rule Engine (Trigger -&gt; Action)</h2>
            <button type="button" class="tp-icon-btn" data-close-modal="automationModal" aria-label="Tutup"><?= tp_icon('x', 18) ?></button>
        </div>
        <div class="tp-modal-body">
            <div id="automationRulesList" class="tp-stack-sm tp-mb-md"></div>
            <hr class="tp-divider">
            <form id="automationRuleForm" class="tp-form">
                <h3>Buat Aturan Otomasi Baru</h3>
                <div class="tp-field">
                    <label for="autoName">Nama Aturan</label>
                    <input type="text" id="autoName" required maxlength="120" placeholder="Contoh: Tandai selesai saat pindah ke Done">
                </div>
                <div class="tp-grid-2">
                    <div class="tp-field">
                        <label for="autoTrigger">Ketika (Trigger)</label>
                        <select id="autoTrigger">
                            <option value="card_moved_to_list">Kartu dipindah ke List</option>
                            <option value="card_created">Kartu baru dibuat di List</option>
                            <option value="checklist_completed">Seluruh Checklist selesai</option>
                        </select>
                    </div>
                    <div class="tp-field" id="autoTriggerListWrap">
                        <label for="autoTriggerList">Pilih List Pemicu</label>
                        <select id="autoTriggerList"></select>
                    </div>
                </div>
                <div class="tp-grid-2">
                    <div class="tp-field">
                        <label for="autoAction">Lakukan (Action)</label>
                        <select id="autoAction">
                            <option value="mark_due_complete">Tandai Due Date Selesai</option>
                            <option value="add_label">Tambahkan Label Warna</option>
                            <option value="assign_member">Tugaskan Anggota</option>
                            <option value="move_to_list">Pindahkan ke List Lain</option>
                        </select>
                    </div>
                    <div class="tp-field" id="autoActionTargetWrap">
                        <label for="autoActionTarget">Target Aksi</label>
                        <select id="autoActionTarget"></select>
                    </div>
                </div>
                <button type="submit" class="tp-btn tp-btn-primary tp-btn-sm">Simpan Aturan</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Kartu 2 Kolom (Card Back Modal — max-width 768px) -->
<div class="tp-modal-backdrop" id="cardDetailModal" hidden>
    <div class="tp-modal tp-modal-card" role="dialog" aria-modal="true" aria-labelledby="cmTitleInput">
        <div id="cmCoverBanner" class="tp-cm-cover" hidden></div>
        <button type="button" class="tp-cm-close" data-close-modal="cardDetailModal" aria-label="Tutup detail kartu"><?= tp_icon('x', 18) ?></button>
        <div id="cardDetailBody" class="tp-cm-body"></div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
