<?php
$navConfig = [
    'pembeli' => [
        'label' => 'Akun Pembeli',
        'items' => [
            'dashboard' => ['Ringkasan', 'grid'],
            'riwayat' => ['Booking saya', 'calendar'],
            'profil' => ['Profil saya', 'user'],
        ],
    ],
    'pemilik_toko' => [
        'label' => 'Pemilik Usaha',
        'items' => [
            'dashboard' => ['Ringkasan', 'grid'],
            'booking' => ['Booking masuk', 'inbox'],
            'layanan' => ['Layanan', 'briefcase'],
            'jadwal' => ['Jadwal', 'calendar'],
            'riwayat' => ['Riwayat', 'history'],
            'ulasan' => ['Ulasan', 'star'],
            'profil_toko' => ['Profil usaha', 'store'],
        ],
    ],
    'admin' => [
        'label' => 'Panel Admin',
        'items' => [
            'dashboard' => ['Ringkasan', 'grid'],
            'toko' => ['Toko', 'store'],
            'booking' => ['Booking', 'inbox'],
            'layanan' => ['Layanan', 'briefcase'],
            'pengguna' => ['Pengguna', 'users'],
            'kategori' => ['Kategori', 'tag'],
            'ulasan' => ['Ulasan', 'star'],
            'laporan' => ['Laporan', 'chart'],
        ],
    ],
];
$account = $navConfig[$role] ?? $navConfig['pembeli'];
$account['name'] = $ownerStore['nama_toko'] ?? $viewer['nama'];
$account['initials'] = lb_initials($account['name']);
$activeKey = $current ?? 'dashboard';
$activeLabel = $account['items'][$activeKey][0] ?? 'Ringkasan';
?>
<aside class="account-sidebar" aria-label="Navigasi akun <?= htmlspecialchars($account['label']) ?>">
    <div class="sidebar-account">
        <span class="avatar avatar-sidebar"><?= htmlspecialchars($account['initials']) ?></span>
        <div class="sidebar-account-meta">
            <strong><?= htmlspecialchars($account['name']) ?></strong>
            <small><?= htmlspecialchars($account['label']) ?></small>
        </div>
        <button class="sidebar-mobile-toggle" type="button" data-sidebar-toggle aria-expanded="false" aria-controls="sidebar-nav-list">
            <span><?= htmlspecialchars($activeLabel) ?></span>
            <svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg>
        </button>
    </div>
    <nav id="sidebar-nav-list" class="sidebar-nav" aria-label="Menu <?= htmlspecialchars(strtolower($account['label'])) ?>" data-sidebar-nav>
        <?php foreach ($account['items'] as $file => [$label, $icon]): ?>
            <?php $isCurrent = $activeKey === $file; ?>
            <a class="<?= $isCurrent ? 'active' : '' ?>" href="<?= htmlspecialchars($base) ?>/<?= htmlspecialchars($role) ?>/<?= htmlspecialchars($file) ?>.php" <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                <svg class="icon" aria-hidden="true"><use href="#i-<?= htmlspecialchars($icon) ?>"/></svg>
                <span><?= htmlspecialchars($label) ?></span>
            </a>
        <?php endforeach; ?>
        <form action="<?= htmlspecialchars($base) ?>/auth/logout.php" method="post" class="sidebar-logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <button class="logout-link" type="submit">
                <svg class="icon" aria-hidden="true"><use href="#i-logout"/></svg>
                <span>Keluar</span>
            </button>
        </form>
    </nav>
</aside>
