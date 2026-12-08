<?php
$navLinks = [
    'home' => ['Beranda', '/home/index.php'],
    'layanan' => ['Cari jasa', '/layanan/index.php'],
    'toko' => ['Temukan usaha', '/toko/index.php'],
];
$accountUrl = $viewer ? $base . '/' . $role . '/dashboard.php' : $base . '/auth/login.php';
?>
<header class="site-header platform-header" data-site-header>
    <div class="scroll-progress" data-scroll-progress aria-hidden="true"></div>
    <div class="container header-inner">
        <a class="brand" href="<?= htmlspecialchars($base) ?>/home/index.php" aria-label="LapakBae, beranda">
            <span class="canopy-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="brand-word">lapakbae.</span>
        </a>
        <nav class="desktop-nav" aria-label="Navigasi utama">
            <?php foreach ($navLinks as $key => [$label, $target]): ?>
                <a href="<?= htmlspecialchars($base . $target) ?>" <?= $active === $key ? 'class="active" aria-current="page"' : '' ?>><?= htmlspecialchars($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <a class="btn account-entry" href="<?= htmlspecialchars($accountUrl) ?>"><?= $viewer ? 'Akun saya' : 'Masuk' ?></a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav" aria-label="Buka menu navigasi">
                <svg class="icon" aria-hidden="true"><use href="#i-menu"/></svg>
            </button>
        </div>
    </div>
    <nav id="mobile-nav" class="mobile-nav" aria-label="Navigasi seluler" data-lenis-prevent hidden>
        <div class="container mobile-nav-inner">
            <?php foreach ($navLinks as $key => [$label, $target]): ?>
                <a href="<?= htmlspecialchars($base . $target) ?>" <?= $active === $key ? 'class="active" aria-current="page"' : '' ?>><?= htmlspecialchars($label) ?></a>
            <?php endforeach; ?>
            <a href="<?= htmlspecialchars($base) ?>/home/index.php#cara-kerja">Cara kerja</a>
        </div>
    </nav>
</header>
