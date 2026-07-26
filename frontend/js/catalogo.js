(function () {
    const API = '/sistema_hotel/backend/includes/api_habitaciones.php';
    const tablaTipos = document.getElementById('tablaTipos');
    const tablaHabitaciones = document.getElementById('tablaHabitaciones');
    const alertaTipos = document.getElementById('alertaTipos');
    const alertaHabitaciones = document.getElementById('alertaHabitaciones');
    const modalTipo = document.getElementById('modalTipo');
    const formTipo = document.getElementById('formTipo');
    const modalHabitacion = document.getElementById('modalHabitacion');
    const formHabitacion = document.getElementById('formHabitacion');
    const selectTipoHabitacion = document.getElementById('tipoHabitacion');
    let tiposCache = [];

    function esc(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; }
    function alerta(el, msg, tipo) {
        el.textContent = msg;
        el.className = 'alerta ' + (tipo === 'error' ? 'alerta-error' : 'alerta-exito');
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 4000);
    }

    async function cargarTipos() {
        tablaTipos.innerHTML = '<tr><td colspan="4" class="tabla-vacia">Cargando...</td></tr>';
        const r = await fetch(API + '?accion=listar_tipos');
        const j = await r.json();
        if (!j.exito) { tablaTipos.innerHTML = '<tr><td colspan="4" class="tabla-vacia">Error al cargar.</td></tr>'; return; }
        tiposCache = j.datos;
        llenarSelectTipos();
        if (!tiposCache.length) { tablaTipos.innerHTML = '<tr><td colspan="4" class="tabla-vacia">No hay categorías registradas.</td></tr>'; return; }
        tablaTipos.innerHTML = tiposCache.map(t => `
            <tr>
                <td style="font-weight:600; color:var(--text-dark);">${t.id_tipo}</td>
                <td style="font-weight:500; color:var(--text-dark);">${esc(t.nombre)}</td>
                <td style="font-weight:600; color:var(--gold);">$${parseFloat(t.precio).toFixed(2)}</td>
                <td style="text-align:right;">
                    <button class="btn-secundario" style="padding:5px 10px; font-size:12px; margin-right:4px;" onclick="editarTipo(${t.id_tipo})">Editar</button>
                    <button class="btn-peligro" style="padding:5px 10px; font-size:12px;" onclick="eliminarTipo(${t.id_tipo})">Eliminar</button>
                </td>
            </tr>
        `).join('');
    }

    function llenarSelectTipos() {
        selectTipoHabitacion.innerHTML = tiposCache.map(t => `<option value="${t.id_tipo}">${esc(t.nombre)} — $${parseFloat(t.precio).toFixed(2)}</option>`).join('');
    }

    document.getElementById('btnNuevoTipo').addEventListener('click', () => {
        formTipo.reset(); document.getElementById('id_tipo').value = '';
        document.getElementById('tituloModalTipo').textContent = 'Nueva Categoría';
        modalTipo.classList.add('activo');
    });
    document.getElementById('btnCancelarTipo').addEventListener('click', () => modalTipo.classList.remove('activo'));
    modalTipo.addEventListener('click', e => { if (e.target === modalTipo) modalTipo.classList.remove('activo'); });

    formTipo.addEventListener('submit', async e => {
        e.preventDefault();
        const id = document.getElementById('id_tipo').value;
        const d = new FormData(formTipo);
        d.set('accion', id ? 'actualizar_tipo' : 'crear_tipo');
        const r = await fetch(API, { method: 'POST', body: d });
        const j = await r.json();
        if (!j.exito) { alerta(alertaTipos, j.mensaje, 'error'); return; }
        alerta(alertaTipos, j.mensaje, 'exito');
        modalTipo.classList.remove('activo');
        cargarTipos();
    });

    window.editarTipo = function (id) {
        const t = tiposCache.find(x => x.id_tipo == id);
        if (!t) return;
        document.getElementById('id_tipo').value = t.id_tipo;
        document.getElementById('nombreTipo').value = t.nombre;
        document.getElementById('precioTipo').value = t.precio;
        document.getElementById('tituloModalTipo').textContent = 'Editar Categoría';
        modalTipo.classList.add('activo');
    };

    window.eliminarTipo = async function (id) {
        if (!await confirmarFlotante('¿Eliminar esta categoría?', '👑 Catálogo del Hotel')) return;
        const d = new FormData(); d.set('accion', 'eliminar_tipo'); d.set('id_tipo', id);
        const r = await fetch(API, { method: 'POST', body: d });
        const j = await r.json();
        alerta(alertaTipos, j.mensaje, j.exito ? 'exito' : 'error');
        if (j.exito) cargarTipos();
    };

    async function cargarHabitaciones() {
        tablaHabitaciones.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Cargando...</td></tr>';
        const r = await fetch(API + '?accion=listar_habitaciones');
        const j = await r.json();
        if (!j.exito) { tablaHabitaciones.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Error al cargar.</td></tr>'; return; }
        if (!j.datos.length) { tablaHabitaciones.innerHTML = '<tr><td colspan="6" class="tabla-vacia">No hay habitaciones.</td></tr>'; return; }
        tablaHabitaciones.innerHTML = j.datos.map(h => {
            const bc = h.estado === 'Disponible' ? 'disponible' : (h.estado === 'Ocupada' ? 'ocupada' : 'mantenimiento');
            return `
            <tr>
                <td style="font-weight:600;">${h.id_habitacion}</td>
                <td style="font-weight:600; color:var(--text-dark);">${esc(h.numero)}</td>
                <td>${esc(h.tipo_nombre)}</td>
                <td style="color:var(--gold); font-weight:600;">$${parseFloat(h.tipo_precio).toFixed(2)}</td>
                <td><span class="badge badge-${bc}">${esc(h.estado)}</span></td>
                <td style="text-align:right;">
                    <button class="btn-secundario" style="padding:5px 10px; font-size:12px; margin-right:4px;" onclick='editarHabitacion(${JSON.stringify(h)})'>Editar</button>
                    <button class="btn-peligro" style="padding:5px 10px; font-size:12px;" onclick="eliminarHabitacion(${h.id_habitacion})">Eliminar</button>
                </td>
            </tr>`;
        }).join('');
    }

    document.getElementById('btnNuevaHabitacion').addEventListener('click', () => {
        if (!tiposCache.length) { alertaFlotante('Cree al menos una categoría primero.'); return; }
        formHabitacion.reset(); document.getElementById('id_habitacion').value = '';
        const selEstado = document.getElementById('estadoHabitacion');
        if (selEstado) {
            selEstado.querySelector('option[value="Mantenimiento"]').disabled = false;
            selEstado.title = '';
        }
        document.getElementById('tituloModalHabitacion').textContent = 'Nueva Habitación';
        modalHabitacion.classList.add('activo');
    });
    document.getElementById('btnCancelarHabitacion').addEventListener('click', () => modalHabitacion.classList.remove('activo'));
    modalHabitacion.addEventListener('click', e => { if (e.target === modalHabitacion) modalHabitacion.classList.remove('activo'); });

    formHabitacion.addEventListener('submit', async e => {
        e.preventDefault();
        const id = document.getElementById('id_habitacion').value;
        const d = new FormData(formHabitacion);
        d.set('accion', id ? 'actualizar_habitacion' : 'crear_habitacion');
        const r = await fetch(API, { method: 'POST', body: d });
        const j = await r.json();
        if (!j.exito) { alerta(alertaHabitaciones, j.mensaje, 'error'); return; }
        alerta(alertaHabitaciones, j.mensaje, 'exito');
        modalHabitacion.classList.remove('activo');
        cargarHabitaciones();
    });

    window.editarHabitacion = function (h) {
        document.getElementById('id_habitacion').value = h.id_habitacion;
        document.getElementById('numeroHabitacion').value = h.numero;
        document.getElementById('tipoHabitacion').value = h.id_tipo;
        
        const selEstado = document.getElementById('estadoHabitacion');
        if (h.estado === 'Ocupada') {
            selEstado.value = 'Disponible';
            selEstado.querySelector('option[value="Mantenimiento"]').disabled = true;
            selEstado.title = 'No se puede poner en mantenimiento una habitación ocupada. Solo las libres pueden cambiar a mantenimiento.';
        } else {
            selEstado.querySelector('option[value="Mantenimiento"]').disabled = false;
            selEstado.title = '';
            selEstado.value = h.estado;
        }

        document.getElementById('tituloModalHabitacion').textContent = 'Editar Habitación';
        modalHabitacion.classList.add('activo');
    };

    window.eliminarHabitacion = async function (id) {
        if (!await confirmarFlotante('¿Eliminar esta habitación?', '👑 Catálogo del Hotel')) return;
        const d = new FormData(); d.set('accion', 'eliminar_habitacion'); d.set('id_habitacion', id);
        const r = await fetch(API, { method: 'POST', body: d });
        const j = await r.json();
        alerta(alertaHabitaciones, j.mensaje, j.exito ? 'exito' : 'error');
        if (j.exito) cargarHabitaciones();
    };

    (async () => { await cargarTipos(); await cargarHabitaciones(); })();
})();
