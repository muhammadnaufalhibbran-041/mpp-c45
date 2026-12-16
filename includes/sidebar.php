<?php

declare(strict_types=1);

/**
 * Role-aware left sidebar navigation.
 * Expected: $activeMenu, $currentUser from header/page.
 */

$role = (string) ($currentUser['role'] ?? '');
$activeMenu = (string) ($activeMenu ?? '');

if (!function_exists('renderNavItem')) {
    /**
     * Render a sidebar nav link with active state.
     */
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
<aside class="app-sidebar bg-dark text-white" id="sidebar">
    <div class="sidebar-brand px-3 py-3 border-bottom border-secondary">
        <a href="<?= e(url('modules/dashboard/index.php')) ?>" class="text-white text-decoration-none fw-semibold">
            <i class="bi bi-box-seam me-1"></i> MPP C4.5
        </a>
        <div class="small text-white-50 mt-1">Inventory &amp; Klasifikasi</div>
    </div>
    <nav class="px-2 py-3">
        <ul class="nav nav-pills flex-column gap-1">
            <?php
            renderNavItem('dashboard', url('modules/dashboard/index.php'), 'bi-speedometer2', 'Dashboard', $activeMenu);

            if ($role === 'admin') {
                renderNavItem('barang', url('modules/barang/index.php'), 'bi-boxes', 'Data Barang', $activeMenu);
                renderNavItem('kriteria', url('modules/kriteria/index.php'), 'bi-list-check', 'Kriteria', $activeMenu);
                renderNavItem('bobot', url('modules/bobot/index.php'), 'bi-sliders', 'Pembobotan', $activeMenu);
                renderNavItem('analisa', url('modules/analisa/pilih_barang.php'), 'bi-diagram-3', 'Analisa C4.5', $activeMenu);
            }

            renderNavItem('permintaan', url('modules/permintaan/index.php'), 'bi-cart-check', 'Permintaan', $activeMenu);
            renderNavItem('laporan', url('modules/laporan/index.php'), 'bi-printer', 'Laporan', $activeMenu);
            ?>
        </ul>
    </nav>
</aside>
