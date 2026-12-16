<?php

declare(strict_types=1);

/**
 * Role-aware left sidebar navigation with grouped menus.
 */

$role = (string) ($currentUser['role'] ?? '');
$activeMenu = (string) ($activeMenu ?? '');

if (!function_exists('renderNavItem')) {
    function renderNavItem(string $menuKey, string $href, string $icon, string $label, string $activeMenu): void
    {
        $isActive = $activeMenu === $menuKey;
        $classes = 'nav-link d-flex align-items-center gap-2' . ($isActive ? ' active' : '');
        echo '<li class="nav-item">'
            . '<a class="' . e($classes) . '" href="' . e($href) . '">'
            . '<i class="bi ' . e($icon) . '"></i><span>' . e($label) . '</span>'
            . '</a></li>';
    }
}
?>
<aside class="app-sidebar text-white" id="sidebar" aria-label="Menu utama">
    <div class="sidebar-brand">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <a href="<?= e(url('modules/dashboard/index.php')) ?>" class="sidebar-brand-link text-decoration-none">
                <img
                    src="<?= e(url('assets/img/logo-mpp.png')) ?>"
                    alt="Logo Grha Tiyasa MPP Kota Bogor"
                    class="sidebar-logo"
                    width="108"
                    height="34"
                >
            </a>
            <button type="button" class="btn btn-sm btn-outline-light d-lg-none border-0 flex-shrink-0" id="sidebarClose" aria-label="Tutup menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="sidebar-brand-sub">Inventory &amp; Klasifikasi C4.5</div>
    </div>

    <nav class="px-2 pb-4">
        <div class="sidebar-section-label">Utama</div>
        <ul class="nav nav-pills flex-column gap-1 mb-1">
            <?php renderNavItem('dashboard', url('modules/dashboard/index.php'), 'bi-speedometer2', 'Dashboard', $activeMenu); ?>
        </ul>

        <?php if ($role === 'admin'): ?>
            <div class="sidebar-section-label">Master Data</div>
            <ul class="nav nav-pills flex-column gap-1 mb-1">
                <?php
                renderNavItem('barang', url('modules/barang/index.php'), 'bi-boxes', 'Data Barang', $activeMenu);
                renderNavItem('kriteria', url('modules/kriteria/index.php'), 'bi-list-check', 'Kriteria', $activeMenu);
                renderNavItem('bobot', url('modules/bobot/index.php'), 'bi-sliders', 'Pembobotan', $activeMenu);
                ?>
            </ul>

            <div class="sidebar-section-label">Analisa</div>
            <ul class="nav nav-pills flex-column gap-1 mb-1">
                <?php renderNavItem('analisa', url('modules/analisa/pilih_barang.php'), 'bi-diagram-3', 'Analisa C4.5', $activeMenu); ?>
            </ul>
        <?php endif; ?>

        <div class="sidebar-section-label">Operasional</div>
        <ul class="nav nav-pills flex-column gap-1">
            <?php
            renderNavItem('permintaan', url('modules/permintaan/index.php'), 'bi-cart-check', 'Permintaan', $activeMenu);
            renderNavItem('laporan', url('modules/laporan/index.php'), 'bi-printer', 'Laporan', $activeMenu);
            ?>
        </ul>
    </nav>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
