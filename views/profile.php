<?php
declare(strict_types=1);
$pageTitle = 'Pengaturan Profil - Teknoplan';
$bodyPage = 'profile';
require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/navbar.php';
$u = tp_current_user();
?>
<main class="tp-container tp-profile-page">
    <div class="tp-page-head">
        <div>
            <h1>Pengaturan Profil Akun</h1>
            <p class="tp-muted">Kelola identitas tampilan, foto avatar, dan keamanan kata sandi akun Teknoplan Anda.</p>
        </div>
        <a href="<?= tp_sanitize(tp_url('/dashboard')) ?>" class="tp-btn tp-btn-secondary">Kembali ke Beranda</a>
    </div>

    <div class="tp-profile-grid">
        <section class="tp-card-panel">
            <h2>Foto Avatar</h2>
            <div class="tp-avatar-preview-row">
                <div id="profileAvatarPreview" class="tp-avatar-lg">
                    <?php if (!empty($u['avatar_url'])): ?>
                        <img src="<?= tp_sanitize(tp_url('/' . $u['avatar_url'])) ?>" alt="<?= tp_sanitize($u['full_name']) ?>">
                    <?php else: ?>
                        <span style="background:<?= tp_sanitize($u['avatar_color']) ?>"><?= tp_sanitize(strtoupper(mb_substr($u['full_name'], 0, 2))) ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="tp-muted">Format JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</p>
                    <form id="avatarUploadForm" class="tp-inline-form">
                        <input type="file" id="avatarFileInput" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <button type="submit" class="tp-btn tp-btn-secondary tp-btn-sm">Unggah Avatar</button>
                    </form>
                </div>
            </div>
        </section>

        <section class="tp-card-panel">
            <h2>Informasi Akun &amp; Kata Sandi</h2>
            <div id="profileAlert" class="tp-alert" hidden></div>
            <form id="profileUpdateForm" class="tp-form">
                <div class="tp-field">
                    <label>Username</label>
                    <input type="text" value="@<?= tp_sanitize($u['username']) ?>" disabled class="tp-mono">
                </div>
                <div class="tp-field">
                    <label>Email</label>
                    <input type="email" value="<?= tp_sanitize($u['email']) ?>" disabled>
                </div>
                <div class="tp-field">
                    <label for="profFullName">Nama Lengkap</label>
                    <input type="text" id="profFullName" name="full_name" required minlength="2" maxlength="120" value="<?= tp_sanitize($u['full_name']) ?>">
                </div>
                <div class="tp-field">
                    <label for="profAvatarColor">Warna Inisial Avatar</label>
                    <input type="color" id="profAvatarColor" name="avatar_color" value="<?= tp_sanitize($u['avatar_color']) ?>">
                </div>
                <hr class="tp-divider">
                <h3>Ubah Kata Sandi (Opsional)</h3>
                <div class="tp-field">
                    <label for="profCurPass">Kata Sandi Saat Ini</label>
                    <input type="password" id="profCurPass" name="current_password" autocomplete="current-password">
                </div>
                <div class="tp-field">
                    <label for="profNewPass">Kata Sandi Baru (min. 8 karakter)</label>
                    <input type="password" id="profNewPass" name="new_password" minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="tp-btn tp-btn-primary">Simpan Perubahan</button>
            </form>
        </section>
    </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
