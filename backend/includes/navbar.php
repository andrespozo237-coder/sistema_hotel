<?php
// navbar.php — Barra superior de navegación
$nombrePagina = $nombrePagina ?? 'Panel de Control';
$usuarioActual = htmlspecialchars($_SESSION['usuario'] ?? 'Admin');
$inicialUsuario = strtoupper(substr($usuarioActual, 0, 2));
?>
<nav class="navbar">
    <div class="navbar-izquierda">
        <button id="btnMenuHamburguesa" class="btn-hamburguesa" title="Abrir menú de navegación">☰</button>
        <div style="display:flex; flex-direction:column; justify-content:center;">
            <span class="navbar-titulo"><?= htmlspecialchars($nombrePagina) ?></span>
            <span class="navbar-sub">Hotel Bellavista — Panel Administrativo</span>
        </div>
    </div>
    <div class="navbar-derecha">
        <div class="navbar-usuario">
            <div class="navbar-usuario-avatar"><?= $inicialUsuario ?></div>
            <div class="navbar-usuario-info">
                <span class="user-name"><?= $usuarioActual ?></span>
                <span class="user-role">Administrador</span>
            </div>
        </div>
        <a href="/sistema_hotel/backend/includes/logout.php" class="navbar-logout" title="Cerrar sesión">
            Salir
        </a>
    </div>
</nav>

<!-- Ventana Flotante Global (Modal Elegante para reemplazar alerts y confirms del navegador) -->
<div id="modalFlotanteGlobal" class="modal-flotante-overlay" style="display:none;">
    <div class="modal-flotante-caja">
        <div class="modal-flotante-encabezado">
            <span id="modalFlotanteTitulo">✨ Confirmación</span>
            <button type="button" class="modal-flotante-cerrar" onclick="cerrarModalFlotante(false)">×</button>
        </div>
        <div id="modalFlotanteCuerpo" class="modal-flotante-cuerpo"></div>
        <div id="modalFlotantePie" class="modal-flotante-pie">
            <button type="button" id="btnModalFlotanteCancelar" class="btn-secundario" style="padding:8px 16px; font-size:13px;" onclick="cerrarModalFlotante(false)">Cancelar</button>
            <button type="button" id="btnModalFlotanteAceptar" class="btn-oro" style="padding:8px 18px; font-size:13px; font-weight:700;" onclick="cerrarModalFlotante(true)">Aceptar</button>
        </div>
    </div>
</div>

<style>
.modal-flotante-overlay {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0, 0, 0, 0.78); backdrop-filter: blur(5px);
    z-index: 999999; display: flex; align-items: center; justify-content: center;
    animation: fadeInModal 0.2s ease-out;
}
.modal-flotante-caja {
    background: #18181c; border: 1px solid #d4af37; border-radius: 12px;
    width: 90%; max-width: 480px; box-shadow: 0 25px 60px rgba(0,0,0,0.9), 0 0 25px rgba(212,175,55,0.25);
    overflow: hidden; display: flex; flex-direction: column;
    animation: scaleInModal 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.modal-flotante-encabezado {
    background: #111114; padding: 16px 20px; border-bottom: 1px solid #2a2a30;
    display: flex; justify-content: space-between; align-items: center;
}
.modal-flotante-encabezado span { font-weight: 700; color: #d4af37; font-size: 15.5px; display: flex; align-items: center; gap: 8px; letter-spacing: 0.5px; }
.modal-flotante-cerrar { background: none; border: none; color: #888; font-size: 24px; cursor: pointer; transition: color 0.2s; line-height: 1; padding: 0; }
.modal-flotante-cerrar:hover { color: #fff; }
.modal-flotante-cuerpo { padding: 22px 20px; color: #e0e0e0; font-size: 14.5px; line-height: 1.6; white-space: pre-wrap; max-height: 60vh; overflow-y: auto; font-family: 'Inter', sans-serif; }
.modal-flotante-pie { padding: 14px 20px; background: #111114; border-top: 1px solid #2a2a30; display: flex; justify-content: flex-end; gap: 12px; }
@keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }
@keyframes scaleInModal { from { transform: scale(0.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }
</style>

<script>
let resolveModalFlotante = null;
function abrirConfirmacionFlotante(mensaje, titulo = '⚠️ Confirmación Requerida', mostrarCancelar = true) {
    return new Promise((resolve) => {
        resolveModalFlotante = resolve;
        document.getElementById('modalFlotanteTitulo').innerHTML = titulo;
        document.getElementById('modalFlotanteCuerpo').innerHTML = mensaje.replace(/\n/g, '<br>');
        document.getElementById('btnModalFlotanteCancelar').style.display = mostrarCancelar ? 'inline-flex' : 'none';
        document.getElementById('btnModalFlotanteAceptar').textContent = mostrarCancelar ? 'Aceptar' : 'Entendido';
        document.getElementById('modalFlotanteGlobal').style.display = 'flex';
    });
}
function cerrarModalFlotante(resultado) {
    document.getElementById('modalFlotanteGlobal').style.display = 'none';
    if (resolveModalFlotante) {
        resolveModalFlotante(resultado);
        resolveModalFlotante = null;
    }
}
window.confirmarFlotante = async function(mensaje, titulo = '⚠️ Confirmación del Sistema') {
    return await abrirConfirmacionFlotante(mensaje, titulo, true);
};
window.alertaFlotante = async function(mensaje, titulo = 'ℹ️ Aviso del Sistema') {
    return await abrirConfirmacionFlotante(mensaje, titulo, false);
};
// Sobreescribir window.alert global y alert nativo
window.alert = function(msg) {
    alertaFlotante(msg);
};
</script>
