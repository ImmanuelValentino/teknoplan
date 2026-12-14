<?php
declare(strict_types=1);
$navUser = tp_current_user();
?>
<header class="tp-navbar" role="banner">
    <div class="tp-navbar-left">
        <a href="<?= tp_sanitize(tp_url('/dashboard')) ?>" class="tp-brand" aria-label="Beranda Teknoplan">
            <?= tp_icon('logo', 20, 'tp-brand-icon') ?>
            <span class="tp-brand-text">TEKNOPLAN</span>
        </a>

        <?php if ($navUser): ?>
        <div class="tp-nav-dropdown" data-dropdown="workspaces">
            <button type="button" class="tp-nav-btn" data-dropdown-trigger="workspaces" aria-expanded="false">
                <span>Workspace</span>
                <?= tp_icon('chevron-down', 14) ?>
            </button>
            <div class="tp-dropdown-menu" data-dropdown-menu="workspaces" hidden>
                <div class="tp-dropdown-title">Ruang Kerja Anda</div>
                <div id="navWorkspaceList" class="tp-dropdown-list"></div>
                <div class="tp-dropdown-divider"></div>
                <a href="<?= tp_sanitize(tp_url('/dashboard')) ?>" class="tp-dropdown-item">
                    <?= tp_icon('building', 14) ?> Kelola Semua Workspace
                </a>
            </div>
        </div>

        <div class="tp-nav-dropdown" data-dropdown="starred">
            <button type="button" class="tp-nav-btn" data-dropdown-trigger="starred" aria-expanded="false">
                <span>Favorit</span>
                <?= tp_icon('chevron-down', 14) ?>
            </button>
            <div class="tp-dropdown-menu" data-dropdown-menu="starred" hidden>
                <div class="tp-dropdown-title">Papan Berbintang</div>
                <div id="navStarredList" class="tp-dropdown-list"></div>
            </div>
        </div>

        <button type="button" class="tp-btn tp-btn-primary tp-btn-sm" id="navCreateBoardBtn">
            <?= tp_icon('plus', 14) ?>
            <span>Buat</span>
        </button>
        <?php endif; ?>
    </div>

    <div class="tp-navbar-right">
        <?php if ($navUser): ?>
        <div class="tp-global-search-wrap">
            <?= tp_icon('search', 15, 'tp-search-icon') ?>
            <input type="search" id="globalSearchInput" class="tp-global-search" placeholder="Cari papan atau kartu (/)" autocomplete="off" aria-label="Pencarian global">
            <div id="globalSearchResults" class="tp-search-popover" hidden></div>
        </div>

        <div class="tp-nav-dropdown" data-dropdown="notifications">
            <button type="button" class="tp-icon-btn tp-notif-btn" id="notifBellBtn" data-dropdown-trigger="notifications" aria-label="Notifikasi" aria-expanded="false">
                <?= tp_icon('bell', 17) ?>
                <span id="notifBadge" class="tp-notif-badge" hidden>0</span>
            </button>
            <div class="tp-dropdown-menu tp-dropdown-menu-right tp-notif-menu" data-dropdown-menu="notifications" hidden>
                <div class="tp-dropdown-header">
                    <span>Notifikasi</span>
                    <button type="button" class="tp-link-btn" id="markAllNotifBtn">Tandai semua dibaca</button>
                </div>
                <div id="notifList" class="tp-notif-list">
                    <div class="tp-muted tp-pad-sm">Memuat notifikasi...</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <a href="https://teknotama.com/?ref=teknoplan" target="_blank" rel="noopener noreferrer" class="tp-sponsor-link">
            teknotama.com
        </a>

        <button type="button" class="tp-theme-toggle" id="themeToggleBtn" aria-label="Ganti mode terang atau gelap" title="Ganti tema">
            <span class="tp-theme-icon-light"><?= tp_icon('moon', 16) ?></span>
            <span class="tp-theme-icon-dark"><?= tp_icon('sun', 16) ?></span>
        </button>

        <?php if ($navUser): ?>
        <div class="tp-nav-dropdown" data-dropdown="profile">
            <button type="button" class="tp-avatar-btn" data-dropdown-trigger="profile" aria-label="Menu akun" aria-expanded="false">
                <?php if (!empty($navUser['avatar_url'])): ?>
                    <img src="<?= tp_sanitize(tp_url('/' . $navUser['avatar_url'])) ?>" alt="<?= tp_sanitize($navUser['full_name']) ?>" class="tp-avatar-img">
                <?php else: ?>
                    <span class="tp-avatar-initials" style="background:<?= tp_sanitize($navUser['avatar_color']) ?>">
                        <?= tp_sanitize(strtoupper(mb_substr($navUser['full_name'], 0, 2))) ?>
                    </span>
                <?php endif; ?>
            </button>
            <div class="tp-dropdown-menu tp-dropdown-menu-right" data-dropdown-menu="profile" hidden>
                <div class="tp-dropdown-user">
                    <strong><?= tp_sanitize($navUser['full_name']) ?></strong>
                    <span class="tp-mono tp-muted">@<?= tp_sanitize($navUser['username']) ?></span>
                </div>
                <div class="tp-dropdown-divider"></div>
                <a href="<?= tp_sanitize(tp_url('/profile')) ?>" class="tp-dropdown-item">
                    <?= tp_icon('user', 14) ?> Pengaturan Profil
                </a>
                <a href="<?= tp_sanitize(tp_url('/dashboard')) ?>" class="tp-dropdown-item">
                    <?= tp_icon('kanban', 14) ?> Beranda Workspace
                </a>
                <div class="tp-dropdown-divider"></div>
                <button type="button" class="tp-dropdown-item tp-danger-text" id="logoutBtn">
                    <?= tp_icon('log-out', 14) ?> Keluar
                </button>
            </div>
        </div>
        <?php else: ?>
        <a href="<?= tp_sanitize(tp_url('/login')) ?>" class="tp-btn tp-btn-primary tp-btn-sm">Masuk</a>
        <?php endif; ?>
    </div>
</header>
<div id="tpToastContainer" class="tp-toast-container" aria-live="polite"></div>
