(function () {
    const API = '/sistema_hotel/backend/includes/api_reservas.php';
    const tabla = document.getElementById('tablaHistorial');
    const inputBuscar = document.getElementById('buscarHistorial');
    const filtroEstado = document.getElementById('filtroEstado');
    const alerta = document.getElementById('alertaHistorial');
    let timer = null;

    function esc(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; }
    function mostrarAlerta(msg, tipo) {
        alerta.textContent = msg;
        alerta.className = 'alerta ' + (tipo === 'error' ? 'alerta-error' : 'alerta-exito');
        alerta.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        setTimeout(() => { alerta.style.display = 'none'; }, 4500);
    }
    function pad(n, s) { let v = n + ''; while (v.length < s) v = '0' + v; return v; }

    async function cargar() {
        if (!tabla) return;
        tabla.innerHTML = '<tr><td colspan="7" class="tabla-vacia">Cargando historial...</td></tr>';
        const q = inputBuscar ? inputBuscar.value.trim() : '';
        const estado = filtroEstado ? filtroEstado.value : '';
        let url = `${API}?accion=listar&q=${encodeURIComponent(q)}`;
        if (estado) url += `&estado=${encodeURIComponent(estado)}`;
        try {
            const r = await fetch(url);
            const j = await r.json();
            if (!j.exito) { tabla.innerHTML = '<tr><td colspan="7" class="tabla-vacia">Error al cargar.</td></tr>'; return; }
            if (!j.datos || !j.datos.length) { tabla.innerHTML = '<tr><td colspan="7" class="tabla-vacia">No se encontraron reservas registradas en el historial.</td></tr>'; return; }
            
            tabla.innerHTML = j.datos.map(r => {
                let acciones = '';
                if (r.estado === 'Confirmada' || r.estado === 'Pendiente') {
                    acciones += `<button class="btn-peligro" style="padding:4px 10px;font-size:12px;margin-right:6px;" onclick="cambiarEstadoHistorial(${r.id_reserva},'Cancelada')">Cancelar</button>`;
                } else if (r.estado !== 'Desactivada') {
                    acciones += `<button class="btn-secundario" style="padding:4px 10px;font-size:12px;margin-right:6px; color:#6B7280; border-color:#D1D5DB;" onclick="desactivarReservaHistorial(${r.id_reserva})">🚫 Desactivar</button>`;
                }
                if (r.estado === 'Finalizada') {
                    acciones += `<a href="/sistema_hotel/backend/includes/generar_factura.php?id_reserva=${r.id_reserva}" target="_blank" class="btn-secundario" style="padding:4px 10px;font-size:12px;text-decoration:none;">Factura</a>`;
                }
                
                return `
                <tr>
                    <td style="font-weight:600; color:var(--text-dark);">#${pad(r.id_reserva, 4)}</td>
                    <td><span style="font-weight:500; color:var(--text-dark);">${esc(r.nombres + ' ' + r.apellidos)}</span><br><small style="color:var(--text-muted);">C.I: ${esc(r.cedula)}</small></td>
                    <td>${esc(r.habitacion_numero)} · ${esc(r.tipo_nombre)}</td>
                    <td>${esc(r.fecha_ingreso)} → ${esc(r.fecha_salida)}</td>
                    <td style="font-weight:600;">$${Number(r.total).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}</td>
                    <td><span class="badge badge-${r.estado.toLowerCase()}">${esc(r.estado)}</span></td>
                    <td style="text-align:right;">${acciones}</td>
                </tr>`;
            }).join('');
        } catch (e) { tabla.innerHTML = '<tr><td colspan="7" class="tabla-vacia">Error de conexión.</td></tr>'; }
    }

    window.cambiarEstadoHistorial = async function (id, estado) {
        let msg = `¿Cancelar la reserva #${id}?`;
        if (estado === 'Cancelada') msg += '\nNota: Se aplicará una retención del 30% conforme a la política de cancelación.';
        if (!await confirmarFlotante(msg, '👑 Gestión de Historial')) return;
        const d = new FormData(); d.set('accion', 'cambiar_estado'); d.set('id_reserva', id); d.set('estado', estado);
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) cargar();
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    };

    window.desactivarReservaHistorial = window.eliminarReservaHistorial = async function (id) {
        if (!await confirmarFlotante(`¿Pasar la factura/reserva #${id} a estado "Desactivada"? El registro se conservará como histórico inactivo en lugar de borrarse del sistema.`, '👑 Gestión de Historial')) return;
        const d = new FormData(); d.set('accion', 'desactivar'); d.set('id_reserva', id);
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) cargar();
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    };

    inputBuscar?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(cargar, 300); });
    filtroEstado?.addEventListener('change', cargar);
    cargar();
})();
