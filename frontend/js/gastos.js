(function () {
    const API = '/sistema_hotel/backend/includes/api_gastos.php';
    const tabla = document.getElementById('tablaGastos');
    const inputBuscar = document.getElementById('buscarGasto');
    const filtroMes = document.getElementById('filtroMes');
    const filtroAnio = document.getElementById('filtroAnio');
    const alerta = document.getElementById('alertaGasto');
    const statTotalMes = document.getElementById('statTotalMes');
    const statTotalAnio = document.getElementById('statTotalAnio');
    const statConteoMes = document.getElementById('statConteoMes');
    const modal = document.getElementById('modalGasto');
    const form = document.getElementById('formGasto');
    let timer = null;

    function esc(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; }
    function mostrarAlerta(msg, tipo) {
        alerta.textContent = msg;
        alerta.className = 'alerta ' + (tipo === 'error' ? 'alerta-error' : 'alerta-exito');
        alerta.style.display = 'block';
        setTimeout(() => { alerta.style.display = 'none'; }, 4000);
    }
    function fmt(n) { return '$' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    async function cargarHabitacionesSelect() {
        const sel = document.getElementById('inputHabitacion');
        if (!sel) return;
        try {
            const r = await fetch('/sistema_hotel/backend/includes/api_habitaciones.php?accion=listar_habitaciones');
            const j = await r.json();
            if (j.exito && j.datos) {
                let html = '<option value="">🏢 General / Instalaciones comunes (Sala, Jardín, etc.)</option>';
                j.datos.forEach(h => {
                    html += `<option value="${h.id_habitacion}">🛏️ Habitación ${esc(h.numero)} (${esc(h.tipo_nombre)})</option>`;
                });
                sel.innerHTML = html;
            }
        } catch(e) { console.error(e); }
    }

    async function cargar() {
        tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Cargando...</td></tr>';
        const q = inputBuscar.value.trim();
        const mes = filtroMes.value;
        const anio = filtroAnio.value;
        let url = `${API}?accion=listar_todos&q=${encodeURIComponent(q)}`;
        if (mes) url += `&mes=${mes}`;
        if (anio) url += `&anio=${anio}`;
        try {
            const r = await fetch(url);
            const j = await r.json();
            if (!j.exito) { tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Error al cargar.</td></tr>'; return; }
            const list = j.datos || [];
            if (!list.length) { tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">No hay gastos registrados en este periodo.</td></tr>'; return; }
            tabla.innerHTML = list.map(g => {
                const areaTag = g.habitacion_numero ? `<span class="badge" style="background:rgba(212,175,55,0.15); color:var(--gold); border:1px solid var(--gold);">🛏️ Hab. ${esc(g.habitacion_numero)}</span>` : `<span class="badge" style="background:rgba(107,114,128,0.15); color:#6B7280;">🏢 General</span>`;
                return `
                <tr>
                    <td style="font-weight:600; color:var(--text-dark);">${g.id_gasto}</td>
                    <td style="font-weight:500; color:var(--text-dark);">${esc(g.descripcion)}</td>
                    <td>${areaTag}</td>
                    <td>${esc(g.fecha)}</td>
                    <td style="font-weight:600; color:var(--danger);">${fmt(g.monto)}</td>
                    <td style="text-align:right;">
                        <button class="btn-peligro" style="padding:5px 10px; font-size:12px;" onclick="eliminarGasto(${g.id_gasto})">Eliminar</button>
                    </td>
                </tr>`;
            }).join('');
        } catch (e) { tabla.innerHTML = '<tr><td colspan="6" class="tabla-vacia">Error de conexión.</td></tr>'; }
    }

    async function cargarStats() {
        try {
            const mes = filtroMes.value || new Date().getMonth() + 1;
            const anio = filtroAnio.value || new Date().getFullYear();
            const r = await fetch(`${API}?accion=estadisticas&mes=${mes}&anio=${anio}`);
            const j = await r.json();
            if (j.exito) {
                statTotalMes.textContent = fmt(j.datos.total_mes || 0);
                statTotalAnio.textContent = fmt(j.datos.total_anio || 0);
                statConteoMes.textContent = j.datos.conteo_mes || 0;
            }
        } catch (e) { console.error(e); }
    }

    document.getElementById('btnNuevoGasto').addEventListener('click', () => { 
        form.reset(); 
        const sel = document.getElementById('inputHabitacion');
        if (sel) sel.value = '';
        modal.classList.add('activo'); 
    });
    document.getElementById('btnCerrarModal').addEventListener('click', () => modal.classList.remove('activo'));
    modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('activo'); });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const d = new FormData(form); d.set('accion', 'crear');
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); return; }
            mostrarAlerta(j.mensaje, 'exito');
            modal.classList.remove('activo');
            cargar(); cargarStats();
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    });

    window.eliminarGasto = async function (id) {
        if (!await confirmarFlotante('¿Eliminar este registro de gasto?', '👑 Control de Gastos')) return;
        const d = new FormData(); d.set('accion', 'eliminar'); d.set('id_gasto', id);
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) { cargar(); cargarStats(); }
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    };

    inputBuscar.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(cargar, 300); });
    filtroMes.addEventListener('change', () => { cargar(); cargarStats(); });
    filtroAnio.addEventListener('change', () => { cargar(); cargarStats(); });

    // Set defaults
    filtroMes.value = new Date().getMonth() + 1;
    filtroAnio.value = new Date().getFullYear();
    cargar(); cargarStats(); cargarHabitacionesSelect();
})();
