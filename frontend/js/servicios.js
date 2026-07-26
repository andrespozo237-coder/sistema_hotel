(function () {
    const API = '/sistema_hotel/backend/includes/api_servicios.php';
    const API_RES = '/sistema_hotel/backend/includes/api_reservas.php';
    const contenedor = document.getElementById('contenedorServicios');
    const inputBuscar = document.getElementById('buscarServicio');
    const alerta = document.getElementById('alertaServicio');
    const modal = document.getElementById('modalServicio');
    const form = document.getElementById('formServicio');
    const tituloModal = document.getElementById('tituloModalServicio');

    // Elementos del Modal Cargar a Habitación
    const modalCargar = document.getElementById('modalCargarServicio');
    const formCargar = document.getElementById('formCargarServicio');
    const selectReserva = document.getElementById('selectReservaActiva');
    const selectServicio = document.getElementById('selectServicioCargar');

    let cacheServicios = [];
    let timer = null;

    function esc(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; }
    function mostrarAlerta(msg, tipo) {
        alerta.textContent = msg;
        alerta.className = 'alerta ' + (tipo === 'error' ? 'alerta-error' : 'alerta-exito');
        alerta.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        setTimeout(() => { alerta.style.display = 'none'; }, 4500);
    }

    async function cargar(q = '') {
        contenedor.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px; color:var(--text-muted);">Cargando servicios...</div>';
        try {
            const r = await fetch(API + '?accion=listar_todos&q=' + encodeURIComponent(q));
            const j = await r.json();
            if (!j.exito) { contenedor.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px; color:var(--danger);">Error al cargar.</div>'; return; }
            cacheServicios = j.datos || [];
            if (!cacheServicios.length) { contenedor.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px; color:var(--text-muted);">No hay servicios registrados en el catálogo.</div>'; return; }
            contenedor.innerHTML = cacheServicios.map(s => `
                <div class="card-luxury">
                    <div>
                        <div class="card-luxury-header">
                            <span class="card-luxury-title">${esc(s.nombre)}</span>
                            <span class="card-luxury-price">$${parseFloat(s.precio).toFixed(2)}</span>
                        </div>
                        <p class="card-luxury-desc">${esc(s.descripcion || 'Sin descripción detallada.')}</p>
                    </div>
                    <div style="margin-top:18px; padding-top:14px; border-top:1px solid var(--border); display:flex; justify-content:flex-end; gap:8px;">
                        <button class="btn-secundario" style="padding:6px 10px; font-size:12px; border:1px solid var(--gold); color:var(--gold); font-weight:600;" onclick="abrirModalCargar(${s.id_servicio})">🛎️ Cargar</button>
                        <button class="btn-secundario" style="padding:6px 12px; font-size:12px;" onclick="editarServicio(${s.id_servicio})">Editar</button>
                        <button class="btn-peligro" style="padding:6px 12px; font-size:12px;" onclick="eliminarServicio(${s.id_servicio})">Eliminar</button>
                    </div>
                </div>
            `).join('');
        } catch (e) { contenedor.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:40px; color:var(--danger);">Error de conexión.</div>'; }
    }

    document.getElementById('btnNuevoServicio').addEventListener('click', () => {
        form.reset(); document.getElementById('inputIdServicio').value = '';
        tituloModal.textContent = 'Añadir Servicio';
        modal.classList.add('activo');
    });
    document.getElementById('btnCerrarModalServicio').addEventListener('click', () => modal.classList.remove('activo'));
    modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('activo'); });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const id = document.getElementById('inputIdServicio').value;
        const d = new FormData(form); d.set('accion', id ? 'actualizar' : 'crear');
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); return; }
            mostrarAlerta(j.mensaje, 'exito');
            modal.classList.remove('activo');
            cargar(inputBuscar.value.trim());
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    });

    window.editarServicio = function (id) {
        const s = cacheServicios.find(x => x.id_servicio == id);
        if (!s) return;
        document.getElementById('inputIdServicio').value = s.id_servicio;
        document.getElementById('inputNombreServicio').value = s.nombre;
        document.getElementById('inputDescServicio').value = s.descripcion || '';
        document.getElementById('inputPrecioServicio').value = s.precio;
        tituloModal.textContent = 'Editar Servicio';
        modal.classList.add('activo');
    };

    window.eliminarServicio = async function (id) {
        if (!await confirmarFlotante('¿Eliminar este servicio del catálogo?')) return;
        const d = new FormData(); d.set('accion', 'eliminar'); d.set('id_servicio', id);
        try {
            const r = await fetch(API, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) cargar(inputBuscar.value.trim());
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    };

    // Lógica para Cargar a Habitación
    async function cargarHabitacionesActivas() {
        try {
            selectReserva.innerHTML = '<option value="">Cargando habitaciones...</option>';
            const r = await fetch(`${API_RES}?accion=listar&estado=Confirmada`);
            const j = await r.json();
            if (j.exito && j.datos.length > 0) {
                selectReserva.innerHTML = '<option value="">Seleccione habitación en estancia...</option>' +
                    j.datos.map(res => `<option value="${res.id_reserva}">Hab. N.° ${esc(res.habitacion_numero)} — ${esc(res.nombres + ' ' + res.apellidos)}</option>`).join('');
            } else {
                selectReserva.innerHTML = '<option value="">No hay huéspedes hospedados actualmente (Confirmada)</option>';
            }
        } catch (e) { selectReserva.innerHTML = '<option value="">Error al cargar habitaciones</option>'; }
    }

    function popularSelectServicios(idPreseleccionado = null) {
        selectServicio.innerHTML = '<option value="">Seleccione servicio del catálogo...</option>' +
            cacheServicios.map(s => `<option value="${s.id_servicio}" ${s.id_servicio == idPreseleccionado ? 'selected' : ''}>${esc(s.nombre)} ($${Number(s.precio).toFixed(2)})</option>`).join('');
    }

    window.abrirModalCargar = async function(idServicio = null) {
        formCargar.reset();
        await cargarHabitacionesActivas();
        popularSelectServicios(idServicio);
        modalCargar.classList.add('activo');
    };

    document.getElementById('btnCargarHabitacion')?.addEventListener('click', () => {
        abrirModalCargar(null);
    });

    document.getElementById('btnCerrarModalCargar')?.addEventListener('click', () => {
        modalCargar.classList.remove('activo');
    });

    modalCargar.addEventListener('click', e => {
        if (e.target === modalCargar) modalCargar.classList.remove('activo');
    });

    formCargar.addEventListener('submit', async e => {
        e.preventDefault();
        if (!selectReserva.value) { alertaFlotante('Por favor seleccione una habitación hospedada activa.'); return; }
        if (!selectServicio.value) { alertaFlotante('Por favor seleccione un servicio.'); return; }

        const d = new FormData(formCargar);
        d.set('accion', 'cargar_consumo');
        try {
            const r = await fetch(API_RES, { method: 'POST', body: d });
            const j = await r.json();
            if (!j.exito) {
                mostrarAlerta(j.mensaje, 'error');
            } else {
                mostrarAlerta(j.mensaje, 'exito');
                modalCargar.classList.remove('activo');
            }
        } catch (e) {
            mostrarAlerta('Error de conexión al registrar consumo.', 'error');
        }
    });

    inputBuscar.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => cargar(inputBuscar.value.trim()), 300); });
    cargar();
})();
