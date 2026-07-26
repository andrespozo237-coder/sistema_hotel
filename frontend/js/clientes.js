(function () {
    const API = '/sistema_hotel/backend/includes/api_clientes.php';
    const tabla = document.getElementById('tablaClientes');
    const inputBuscar = document.getElementById('buscarCliente');
    const alerta = document.getElementById('alertaClientes');
    const modal = document.getElementById('modalCliente');
    const form = document.getElementById('formCliente');
    const tituloModal = document.getElementById('tituloModalCliente');
    let timer = null;

    function esc(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; }
    function mostrarAlerta(msg, tipo) {
        alerta.textContent = msg;
        alerta.className = 'alerta ' + (tipo === 'error' ? 'alerta-error' : 'alerta-exito');
        alerta.style.display = 'block';
        setTimeout(() => { alerta.style.display = 'none'; }, 4000);
    }

    async function cargarClientes(q = '') {
        tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Cargando...</td></tr>';
        try {
            const r = await fetch(API + '?accion=listar&q=' + encodeURIComponent(q));
            const j = await r.json();
            if (!j.exito) { tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Error al cargar.</td></tr>'; return; }
            if (!j.datos.length) { tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">No se encontraron huéspedes.</td></tr>'; return; }
            tabla.innerHTML = j.datos.map(c => `
                <tr>
                    <td style="font-weight:600;">${c.id_cliente}</td>
                    <td style="font-weight:600; color:var(--gold);">${esc(c.cedula)}</td>
                    <td style="font-weight:500; color:var(--text-dark);">${esc(c.nombres)} ${esc(c.apellidos)}</td>
                    <td>${esc(c.correo)}</td>
                    <td>${esc(c.telefono || '—')}</td>
                    <td style="text-align:right;">
                        <button class="btn-secundario" style="padding:5px 10px; font-size:12px; margin-right:4px;" onclick="editarCliente(${c.id_cliente})">Editar</button>
                        <button class="btn-peligro" style="padding:5px 10px; font-size:12px;" onclick="eliminarCliente(${c.id_cliente})">Eliminar</button>
                    </td>
                </tr>
            `).join('');
        } catch (e) {
            tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Error de conexión.</td></tr>';
        }
    }

    document.getElementById('btnNuevoCliente').addEventListener('click', () => {
        form.reset(); document.getElementById('id_cliente').value = '';
        tituloModal.textContent = 'Nuevo Huésped';
        modal.classList.add('activo');
    });
    document.getElementById('btnCancelarCliente').addEventListener('click', () => modal.classList.remove('activo'));
    modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('activo'); });

    inputBuscar.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => cargarClientes(inputBuscar.value.trim()), 300);
    });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const id = document.getElementById('id_cliente').value;
        const d = new FormData(form);
        d.set('accion', id ? 'actualizar' : 'crear');
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); return; }
            mostrarAlerta(j.mensaje, 'exito');
            modal.classList.remove('activo');
            cargarClientes(inputBuscar.value.trim());
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    });

    window.editarCliente = async function (id) {
        try {
            const r = await fetch(API + '?accion=obtener&id_cliente=' + id);
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); return; }
            const c = j.datos;
            document.getElementById('id_cliente').value = c.id_cliente;
            document.getElementById('cedula').value = c.cedula;
            document.getElementById('nombres').value = c.nombres;
            document.getElementById('apellidos').value = c.apellidos;
            document.getElementById('correo').value = c.correo;
            document.getElementById('telefono').value = c.telefono || '';
            tituloModal.textContent = 'Editar Huésped';
            modal.classList.add('activo');
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    };

    window.eliminarCliente = async function (id) {
        if (!await confirmarFlotante('¿Eliminar este huésped?', '👑 Registro de Huéspedes')) return;
        try {
            const d = new FormData(); d.set('accion', 'eliminar'); d.set('id_cliente', id);
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) cargarClientes(inputBuscar.value.trim());
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    };

    cargarClientes();
})();
