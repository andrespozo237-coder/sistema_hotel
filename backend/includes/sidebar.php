<?php
// sidebar.php — Menú lateral de navegación
$paginaActual = basename($_SERVER['PHP_SELF']);

function claseActiva(string $pagina, string $actual): string
{
    return $pagina === $actual ? 'activo' : '';
}
?>
<div id="sidebarBackdrop" class="sidebar-backdrop"></div>
<aside id="menuSidebar" class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo-box">
            <span class="sidebar-icono">H</span>
        </div>
        <div class="sidebar-title">
            <h1>BELLAVISTA</h1>
            <span>Hotel & Resort</span>
        </div>
        <button id="btnCerrarSidebar" class="btn-cerrar-sidebar" title="Cerrar menú">✕</button>
    </div>

    <div class="sidebar-section-title">Principal</div>
    <nav class="sidebar-nav">
        <a href="/sistema_hotel/dashboard.php" class="<?= claseActiva('dashboard.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Dashboard</span>
        </a>
        <a href="/sistema_hotel/reservas.php" class="<?= claseActiva('reservas.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Reservas</span>
        </a>
        <a href="/sistema_hotel/catalogo.php" class="<?= claseActiva('catalogo.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Habitaciones</span>
        </a>
        <a href="/sistema_hotel/clientes.php" class="<?= claseActiva('clientes.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Huéspedes</span>
        </a>
    </nav>

    <div class="sidebar-section-title">Operaciones</div>
    <nav class="sidebar-nav">
        <a href="/sistema_hotel/servicios.php" class="<?= claseActiva('servicios.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Servicios</span>
        </a>
        <a href="/sistema_hotel/gastos.php" class="<?= claseActiva('gastos.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Gastos</span>
        </a>
        <a href="/sistema_hotel/historial.php" class="<?= claseActiva('historial.php', $paginaActual) ?>">
            <span class="nav-icon">◈</span>
            <span class="nav-text">Historial</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="status-indicator">
            <span class="pulse-dot"></span>
            <span>Sistema en línea</span>
        </div>
    </div>
</aside>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnHamburguesa = document.getElementById('btnMenuHamburguesa');
    const btnCerrar = document.getElementById('btnCerrarSidebar');
    const sidebar = document.getElementById('menuSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    const abrirMenu = () => {
        if (sidebar) sidebar.classList.add('abierto');
        if (backdrop) backdrop.classList.add('abierto');
    };

    const cerrarMenu = () => {
        if (sidebar) sidebar.classList.remove('abierto');
        if (backdrop) backdrop.classList.remove('abierto');
    };

    if (btnHamburguesa) btnHamburguesa.addEventListener('click', abrirMenu);
    if (btnCerrar) btnCerrar.addEventListener('click', cerrarMenu);
    if (backdrop) backdrop.addEventListener('click', cerrarMenu);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('abierto')) {
            cerrarMenu();
        }
    });
});
</script>
