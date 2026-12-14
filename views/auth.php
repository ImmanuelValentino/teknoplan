<?php
declare(strict_types=1);
$isReg = ($authMode ?? 'login') === 'register';
$pageTitle = ($isReg ? 'Daftar Akun' : 'Masuk') . ' - Teknoplan';
$bodyPage = 'auth';
require __DIR__ . '/partials/header.php';
?>
<div class="tp-auth-topbar">
    <a href="<?= tp_sanitize(tp_url('/login')) ?>" class="tp-brand">
        <?= tp_icon('logo', 22, 'tp-brand-icon') ?>
        <span class="tp-brand-text">TEKNOPLAN</span>
    </a>
    <div class="tp-auth-topbar-right">
        <a href="https://teknotama.com/?ref=teknoplan" target="_blank" rel="noopener noreferrer" class="tp-sponsor-link">teknotama.com</a>
        <button type="button" class="tp-theme-toggle" id="themeToggleBtn" aria-label="Ganti mode terang atau gelap" title="Ganti tema">
            <span class="tp-theme-icon-light"><?= tp_icon('moon', 16) ?></span>
            <span class="tp-theme-icon-dark"><?= tp_icon('sun', 16) ?></span>
        </button>
    </div>
</div>

<main class="tp-auth-shell">
    <section class="tp-auth-card" aria-labelledby="authHeading">
        <div class="tp-auth-header">
            <h1 id="authHeading"><?= $isReg ? 'Buat Akun Teknoplan' : 'Masuk ke Teknoplan' ?></h1>
            <p class="tp-muted">
                <?= $isReg
                    ? 'Mulai kelola proyek kolaboratif dengan papan Kanban, multi-view, dan otomasi.'
                    : 'Kelola Workspace dan papan proyek tim Anda dalam satu ekosistem Teknotama.' ?>
            </p>
        </div>

        <div id="authErrorBox" class="tp-alert tp-alert-danger" hidden role="alert"></div>

        <?php if ($isReg): ?>
        <form id="registerForm" class="tp-form" novalidate>
            <div class="tp-field">
                <label for="regFullName">Nama Lengkap</label>
                <input type="text" id="regFullName" name="full_name" required minlength="2" maxlength="120" placeholder="Contoh: Raka Pratama" autocomplete="name">
            </div>
            <div class="tp-field">
                <label for="regUsername">Username <span class="tp-mono tp-muted">(untuk @mention)</span></label>
                <input type="text" id="regUsername" name="username" required minlength="3" maxlength="40" pattern="[a-z0-9_.\-]+" placeholder="raka.pratama" autocomplete="username">
            </div>
            <div class="tp-field">
                <label for="regEmail">Alamat Email</label>
                <input type="email" id="regEmail" name="email" required placeholder="raka@teknotama.com" autocomplete="email">
            </div>
            <div class="tp-field">
                <label for="regPassword">Kata Sandi <span class="tp-muted">(minimal 8 karakter)</span></label>
                <input type="password" id="regPassword" name="password" required minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password">
            </div>
            <button type="submit" class="tp-btn tp-btn-primary tp-btn-full" id="authSubmitBtn">Daftar dan Masuk</button>
        </form>
        <p class="tp-auth-switch">
            Sudah memiliki akun? <a href="<?= tp_sanitize(tp_url('/login')) ?>">Masuk sekarang</a>
        </p>
        <?php else: ?>
        <form id="loginForm" class="tp-form" novalidate>
            <div class="tp-field">
                <label for="loginIdentity">Email atau Username</label>
                <input type="text" id="loginIdentity" name="identity" required placeholder="nama@teknotama.com atau username" autocomplete="username">
            </div>
            <div class="tp-field">
                <label for="loginPassword">Kata Sandi</label>
                <input type="password" id="loginPassword" name="password" required placeholder="Masukkan kata sandi" autocomplete="current-password">
            </div>
            <button type="submit" class="tp-btn tp-btn-primary tp-btn-full" id="authSubmitBtn">Masuk</button>
        </form>
        <p class="tp-auth-switch">
            Belum memiliki akun? <a href="<?= tp_sanitize(tp_url('/register')) ?>">Daftar akun baru</a>
        </p>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
