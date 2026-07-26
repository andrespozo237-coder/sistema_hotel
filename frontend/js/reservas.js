(function () {
    const API_HAB = '/sistema_hotel/backend/includes/api_habitaciones.php';
    const API_CLI = '/sistema_hotel/backend/includes/api_clientes.php';
    const API_RES = '/sistema_hotel/backend/includes/api_reservas.php';
    const alerta = document.getElementById('alertaReservas');
    const listaDisponibles = document.getElementById('listaDisponibles');
    const listaClientes = document.getElementById('listaClientesReserva');
    const resumen = document.getElementById('resumenReserva');
    let habSel = null, cliSel = null, timerCli = null, timerRec = null;

    // Caché para recepción
    let cacheRecepcion = [];
    let reservaActualCheckout = null;

    function esc(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; }
    function mostrarAlerta(msg, tipo) {
        alerta.textContent = msg;
        alerta.className = 'alerta ' + (tipo === 'error' ? 'alerta-error' : 'alerta-exito');
        alerta.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        setTimeout(() => { alerta.style.display = 'none'; }, 5000);
    }
    function pad(n, s) { let v = n + ''; while (v.length < s) v = '0' + v; return v; }

    // --- 1. GESTIÓN DE PESTAÑAS (Recepción vs Nueva Reserva) ---
    const btnTabRec = document.getElementById('btnTabRecepcion');
    const btnTabNue = document.getElementById('btnTabNuevaReserva');
    const secRec = document.getElementById('seccionRecepcion');
    const secNue = document.getElementById('seccionNuevaReserva');

    btnTabRec?.addEventListener('click', () => {
        btnTabRec.className = 'tab-btn activa';
        btnTabNue.className = 'tab-btn inactiva';
        secRec.style.display = 'block';
        secNue.style.display = 'none';
        cargarRecepcion();
    });

    btnTabNue?.addEventListener('click', () => {
        btnTabNue.className = 'tab-btn activa';
        btnTabRec.className = 'tab-btn inactiva';
        secNue.style.display = 'grid';
        secRec.style.display = 'none';
    });

    // --- 2. RECEPCIÓN ACTIVA (Check-in / Check-out) ---
    const tablaRec = document.getElementById('tablaRecepcion');
    const inputBuscarRec = document.getElementById('buscarRecepcion');
    const filtroEstadoRec = document.getElementById('filtroEstadoRecepcion');

    async function cargarRecepcion() {
        if (!tablaRec) return;
        tablaRec.innerHTML = '<tr><td colspan="7" class="tabla-vacia">Cargando datos de recepción...</td></tr>';
        const q = inputBuscarRec ? inputBuscarRec.value.trim() : '';
        const est = filtroEstadoRec ? filtroEstadoRec.value : '';
        let url = `${API_RES}?accion=listar&q=${encodeURIComponent(q)}`;
        if (est) url += `&estado=${encodeURIComponent(est)}`;
        
        try {
            const r = await fetch(url);
            const j = await r.json();
            if (!j.exito) { tablaRec.innerHTML = '<tr><td colspan="7" class="tabla-vacia">Error al cargar datos.</td></tr>'; return; }
            
            // Filtramos en recepción principalmente reservas activas (Confirmada y Pendiente) si no hay filtro de estado explícito
            let datos = j.datos || [];
            if (!est && !q) {
                datos = datos.filter(x => x.estado === 'Confirmada' || x.estado === 'Pendiente');
            }
            cacheRecepcion = datos;

            if (!datos.length) {
                tablaRec.innerHTML = '<tr><td colspan="7" class="tabla-vacia">No hay estancias activas o pendientes que mostrar en Recepción.</td></tr>';
                return;
            }

            tablaRec.innerHTML = datos.map(r => {
                let acciones = '';
                if (r.estado === 'Confirmada') {
                    acciones += `<button class="btn-oro" style="padding:6px 12px; font-size:12px; margin-right:6px; font-weight:700; background:#111; color:var(--gold); border:1px solid var(--gold);" onclick="abrirModalCheckout(${r.id_reserva})">🛎️ Check-out</button>`;
                } else if (r.estado === 'Pendiente') {
                    acciones += `<button class="btn-secundario" style="padding:6px 12px; font-size:12px; margin-right:6px; font-weight:600; border:1px solid #10B981; color:#10B981;" onclick="cambiarEstadoRecepcion(${r.id_reserva}, 'Confirmada')">🔑 Check-in</button>`;
                    acciones += `<button class="btn-peligro" style="padding:6px 10px; font-size:12px; margin-right:6px;" onclick="cambiarEstadoRecepcion(${r.id_reserva}, 'Cancelada')">Cancelar</button>`;
                }

                let infoFechas = `${esc(r.fecha_ingreso)} → ${esc(r.fecha_salida)}`;
                return `
                <tr>
                    <td style="font-weight:700; color:var(--text-dark);">#${pad(r.id_reserva, 4)}</td>
                    <td><strong style="color:var(--gold);">N.° ${esc(r.habitacion_numero)}</strong><br><small style="color:var(--text-muted);">${esc(r.tipo_nombre)}</small></td>
                    <td><span style="font-weight:600; color:var(--text-dark);">${esc(r.nombres + ' ' + r.apellidos)}</span><br><small style="color:var(--text-muted);">C.I: ${esc(r.cedula)}</small></td>
                    <td>${infoFechas}</td>
                    <td style="font-weight:700; color:var(--text-dark);">$${Number(r.total).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})}</td>
                    <td><span class="badge badge-${r.estado.toLowerCase()}">${esc(r.estado)}</span></td>
                    <td style="text-align:right;">${acciones}</td>
                </tr>`;
            }).join('');
        } catch (e) { tablaRec.innerHTML = '<tr><td colspan="7" class="tabla-vacia">Error de conexión con el servidor.</td></tr>'; }
    }

    inputBuscarRec?.addEventListener('input', () => { clearTimeout(timerRec); timerRec = setTimeout(cargarRecepcion, 300); });
    filtroEstadoRec?.addEventListener('change', cargarRecepcion);

    window.cambiarEstadoRecepcion = async function(id, estado) {
        let msg = `¿Cancelar la reserva #${id}?`;
        if (estado === 'Confirmada') {
            const res = cacheRecepcion.find(r => parseInt(r.id_reserva) === parseInt(id));
            const hoyStr = new Date().toISOString().slice(0, 10);
            if (res && res.fecha_ingreso > hoyStr) {
                msg = `⚠️ LLEGADA ANTICIPADA (Early Check-in):\nEl huésped tiene fecha programada para el ${res.fecha_ingreso} y está llegando antes.\n\n¿Desea realizar el Check-in anticipado ahora?\n- Se verificará si la habitación N.° ${res.habitacion_numero} está disponible hoy.\n- Se ajustará la fecha de ingreso en el sistema.\n- Se añadirán las noches adicionales + un recargo del 5% por llegada temprana al total de la estancia.`;
            } else {
                msg = `¿Confirmar Check-in de llegada para la reserva #${id}? El huésped iniciará su estancia en la habitación.`;
            }
        }
        if (!await confirmarFlotante(msg, '👑 Control de Recepción')) return;
        const d = new FormData(); d.set('accion', 'cambiar_estado'); d.set('id_reserva', id); d.set('estado', estado);
        try {
            const r = await fetch(API_RES, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) cargarRecepcion();
        } catch (e) { mostrarAlerta('Error al cambiar estado.', 'error'); }
    };

    // --- 3. MODAL DE CHECK-OUT EN RECEPCIÓN ---
    window.abrirModalCheckout = function(id) {
        reservaActualCheckout = cacheRecepcion.find(r => parseInt(r.id_reserva) === parseInt(id));
        if (!reservaActualCheckout) return;

        const elId = document.getElementById('checkoutIdReserva');
        if (elId) elId.value = reservaActualCheckout.id_reserva;

        const elHuesped = document.getElementById('checkoutHuesped');
        if (elHuesped) elHuesped.textContent = reservaActualCheckout.nombres + ' ' + reservaActualCheckout.apellidos;

        const elHab = document.getElementById('checkoutHabitacion');
        if (elHab) elHab.textContent = `N.° ${reservaActualCheckout.habitacion_numero} (${reservaActualCheckout.tipo_nombre})`;

        const elIng = document.getElementById('checkoutIngreso');
        if (elIng) elIng.textContent = reservaActualCheckout.fecha_ingreso;

        const elSal = document.getElementById('checkoutSalida');
        if (elSal) elSal.textContent = reservaActualCheckout.fecha_salida;

        // Calcular noches
        const d1 = new Date(reservaActualCheckout.fecha_ingreso + 'T00:00:00');
        const d2 = new Date(reservaActualCheckout.fecha_salida + 'T00:00:00');
        const noches = Math.max(1, Math.round((d2 - d1) / (1000 * 60 * 60 * 24)));
        const elNoches = document.getElementById('checkoutNoches');
        if (elNoches) elNoches.textContent = noches;
        
        let montoServiciosPrevios = parseFloat(reservaActualCheckout.monto_servicios || 0);
        let subtotalHab = parseFloat(reservaActualCheckout.total) - montoServiciosPrevios;
        const elMontoHab = document.getElementById('checkoutMontoHabitacion') || document.getElementById('checkoutSubtotalHab');
        if (elMontoHab) elMontoHab.textContent = `$${subtotalHab.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})}`;

        let consumos = [];
        if (reservaActualCheckout.servicios_adicionales) {
            try {
                let parsed = JSON.parse(reservaActualCheckout.servicios_adicionales);
                if (Array.isArray(parsed)) consumos = parsed;
            } catch (ex) { }
        }

        const tbody = document.getElementById('tablaCheckoutServicios') || document.getElementById('tablaConsumosCheckout');
        if (tbody) {
            if (!consumos.length) {
                tbody.innerHTML = '<tr><td colspan="4" class="tabla-vacia">Sin servicios adicionales consumidos en esta estancia.</td></tr>';
            } else {
                tbody.innerHTML = consumos.map(c => `
                    <tr>
                        <td style="font-weight:600; color:var(--text-dark);">${esc(c.nombre)}</td>
                        <td style="text-align:center;">${c.cantidad}</td>
                        <td style="text-align:right;">$${Number(c.precio).toFixed(2)}</td>
                        <td style="text-align:right; font-weight:700; color:var(--gold);">$${Number(c.subtotal).toFixed(2)}</td>
                    </tr>
                `).join('');
            }
        }

        const elTotal = document.getElementById('checkoutTotalGeneral');
        if (elTotal) elTotal.textContent = `$${Number(reservaActualCheckout.total).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
        
        const hoyStr = new Date().toISOString().slice(0, 10);
        let advertenciaSalida = document.getElementById('checkoutAlertaSalida');
        if (!advertenciaSalida) {
            advertenciaSalida = document.createElement('div');
            advertenciaSalida.id = 'checkoutAlertaSalida';
            advertenciaSalida.style.cssText = 'background:#FEF2F2; border:1px solid #FCA5A5; color:#DC2626; padding:12px; border-radius:8px; font-weight:600; font-size:13px; margin-bottom:16px; display:none;';
            const modalContent = document.querySelector('#modalCheckout .modal');
            if (modalContent && modalContent.children.length > 1) {
                modalContent.insertBefore(advertenciaSalida, modalContent.children[1]);
            } else if (modalContent) {
                modalContent.appendChild(advertenciaSalida);
            }
        }
        if (reservaActualCheckout.fecha_salida > hoyStr) {
            advertenciaSalida.style.display = 'block';
            advertenciaSalida.innerHTML = `⚠️ AVISO DE SALIDA ANTICIPADA: El huésped tenía salida programada para el <b>${reservaActualCheckout.fecha_salida}</b>.<br><small style="color:#B91C1C;">Conforme a tu política de negocio, se cobrará el 100% de la estancia reservada sin devoluciones por noches no usadas y la habitación quedará libre inmediatamente tras confirmar.</small>`;
        } else {
            if (advertenciaSalida) advertenciaSalida.style.display = 'none';
        }

        document.getElementById('modalCheckout').classList.add('activo');
    };

    document.getElementById('btnCancelarCheckout')?.addEventListener('click', () => {
        document.getElementById('modalCheckout').classList.remove('activo');
    });

    document.getElementById('btnConfirmarCheckout')?.addEventListener('click', async () => {
        if (!reservaActualCheckout) return;
        const hoyStr = new Date().toISOString().slice(0, 10);
        let msgConfirm = `¿Confirmar cobro final de $${Number(reservaActualCheckout.total).toFixed(2)} y registrar salida del huésped?`;
        if (reservaActualCheckout.fecha_salida > hoyStr) {
            msgConfirm = `⚠️ CONFIRMAR SALIDA ANTICIPADA:\n¿Procesar cobro íntegro por $${Number(reservaActualCheckout.total).toFixed(2)} sin devolución por las noches restantes y liberar la habitación?`;
        }
        if (!await confirmarFlotante(msgConfirm, '🛎️ Check-out & Facturación')) return;

        const d = new FormData();
        d.set('accion', 'cambiar_estado');
        d.set('id_reserva', reservaActualCheckout.id_reserva);
        d.set('estado', 'Finalizada');
        // Enviamos los servicios que ya estaban cargados y su monto
        d.set('servicios_adicionales', reservaActualCheckout.servicios_adicionales || '[]');
        d.set('monto_servicios', parseFloat(reservaActualCheckout.monto_servicios || 0).toFixed(2));

        try {
            const r = await fetch(API_RES, { method: 'POST', body: d });
            const j = await r.json();
            mostrarAlerta(j.mensaje, j.exito ? 'exito' : 'error');
            if (j.exito) {
                document.getElementById('modalCheckout').classList.remove('activo');
                cargarRecepcion();
                window.open(`/sistema_hotel/backend/includes/generar_factura.php?id_reserva=${reservaActualCheckout.id_reserva}&auto=1`, '_blank');
            }
        } catch (e) { mostrarAlerta('Error al procesar check-out.', 'error'); }
    });

    // --- 4. CREAR NUEVA RESERVA (Asistente Original) ---
    document.getElementById('btnBuscarDisponibilidad')?.addEventListener('click', async () => {
        const ing = document.getElementById('fechaIngreso').value;
        const sal = document.getElementById('fechaSalida').value;
        if (!ing || !sal) { mostrarAlerta('Seleccione ambas fechas.', 'error'); return; }
        if (sal <= ing) { mostrarAlerta('La fecha de salida debe ser posterior al ingreso.', 'error'); return; }
        listaDisponibles.innerHTML = '<p class="tabla-vacia" style="grid-column:1/-1;">Buscando...</p>';
        habSel = null; resumen.style.display = 'none';
        try {
            const r = await fetch(`${API_HAB}?accion=disponibles&fecha_ingreso=${ing}&fecha_salida=${sal}`);
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); listaDisponibles.innerHTML = '<p class="tabla-vacia" style="grid-column:1/-1;">Error.</p>'; return; }
            if (!j.datos.length) { listaDisponibles.innerHTML = '<p class="tabla-vacia" style="grid-column:1/-1;">No hay habitaciones disponibles.</p>'; return; }
            listaDisponibles.innerHTML = j.datos.map(h => `
                <div class="tarjeta-habitacion" data-id="${h.id_habitacion}" data-numero="${esc(h.numero)}" data-tipo="${esc(h.tipo_nombre)}" data-precio="${h.tipo_precio}">
                    <div class="numero">N.° ${esc(h.numero)}</div>
                    <div class="tipo">${esc(h.tipo_nombre)}</div>
                    <div class="precio">$${parseFloat(h.tipo_precio).toFixed(2)}/noche</div>
                </div>
            `).join('');
            document.querySelectorAll('.tarjeta-habitacion').forEach(el => {
                el.addEventListener('click', () => {
                    document.querySelectorAll('.tarjeta-habitacion').forEach(x => x.classList.remove('seleccionada'));
                    el.classList.add('seleccionada');
                    habSel = { id: el.dataset.id, numero: el.dataset.numero, tipo: el.dataset.tipo, precio: parseFloat(el.dataset.precio) };
                    actualizarResumen();
                });
            });
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    });

    document.getElementById('buscarClienteReserva')?.addEventListener('input', e => {
        clearTimeout(timerCli);
        const q = e.target.value.trim();
        timerCli = setTimeout(() => buscarClientes(q), 300);
    });

    async function buscarClientes(q) {
        if (q.length < 2) { listaClientes.innerHTML = ''; return; }
        try {
            const r = await fetch(API_CLI + '?accion=listar&q=' + encodeURIComponent(q));
            const j = await r.json();
            if (!j.exito || !j.datos.length) { listaClientes.innerHTML = '<p class="tabla-vacia">Sin resultados.</p>'; return; }
            listaClientes.innerHTML = j.datos.slice(0, 6).map(c => `
                <div class="item-cliente" data-id="${c.id_cliente}" data-nombre="${esc(c.nombres + ' ' + c.apellidos)}">
                    <div><strong style="color:var(--text-dark);">${esc(c.nombres + ' ' + c.apellidos)}</strong>
                    <small>Cédula: ${esc(c.cedula)}</small></div>
                </div>
            `).join('');
            document.querySelectorAll('.item-cliente').forEach(el => {
                el.addEventListener('click', () => {
                    document.querySelectorAll('.item-cliente').forEach(x => x.classList.remove('seleccionado'));
                    el.classList.add('seleccionado');
                    cliSel = { id: el.dataset.id, nombre: el.dataset.nombre };
                    actualizarResumen();
                });
            });
        } catch (e) { listaClientes.innerHTML = '<p class="tabla-vacia">Error al buscar.</p>'; }
    }

    function actualizarResumen() {
        if (!habSel || !cliSel) return;
        const ing = document.getElementById('fechaIngreso').value;
        const sal = document.getElementById('fechaSalida').value;
        const noches = Math.max(1, Math.round((new Date(sal) - new Date(ing)) / 86400000));
        const total = noches * habSel.precio;
        document.getElementById('resCliente').textContent = cliSel.nombre;
        document.getElementById('resHabitacion').textContent = `N.° ${habSel.numero} (${habSel.tipo})`;
        document.getElementById('resFechas').textContent = `${ing} → ${sal}`;
        document.getElementById('resNoches').textContent = `${noches} noche(s)`;
        document.getElementById('resTotal').textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        
        const hoyStr = new Date().toISOString().split('T')[0];
        const selEstado = document.getElementById('estadoReserva');
        if (selEstado) {
            const optConfirmada = selEstado.querySelector('option[value="Confirmada"]');
            let aviso = document.getElementById('avisoEstadoFuturo');
            if (!aviso) {
                aviso = document.createElement('div');
                aviso.id = 'avisoEstadoFuturo';
                aviso.style.cssText = 'margin-top:8px; font-size:12px; color:#D97706; background:#FEF3C7; padding:8px 10px; border-radius:6px; border:1px solid #FCD34D; line-height:1.4;';
                selEstado.parentNode.appendChild(aviso);
            }
            if (ing > hoyStr) {
                if (optConfirmada) optConfirmada.style.display = 'none';
                selEstado.value = 'Pendiente';
                aviso.innerHTML = '🕒 <b>Reserva Anticipada para Fecha Futura:</b> Como la fecha de ingreso (' + ing + ') es posterior a hoy, la opción <i>"Huésped en casa"</i> no está disponible y la estancia iniciará como <b>Pendiente</b>.<br>Cuando el cliente llegue al hotel (o si ingresa antes del día programado), al confirmar su entrada desde Recepción se aplicará la penalización del 5% y el cobro de las noches adicionales.';
                aviso.style.display = 'block';
            } else {
                if (optConfirmada) optConfirmada.style.display = '';
                aviso.style.display = 'none';
            }
        }

        resumen.style.display = 'block';
    }

    document.getElementById('btnConfirmarReserva')?.addEventListener('click', async () => {
        if (!habSel || !cliSel) { mostrarAlerta('Seleccione habitación y huésped.', 'error'); return; }
        const d = new FormData();
        d.set('accion', 'crear');
        d.set('id_cliente', cliSel.id);
        d.set('id_habitacion', habSel.id);
        const ingVal = document.getElementById('fechaIngreso').value;
        const hoyStr = new Date().toISOString().split('T')[0];
        const estVal = (ingVal > hoyStr) ? 'Pendiente' : document.getElementById('estadoReserva').value;
        d.set('fecha_ingreso', ingVal);
        d.set('fecha_salida', document.getElementById('fechaSalida').value);
        d.set('estado', estVal);
        try {
            const r = await fetch(API_RES, { method: 'POST', body: d });
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); return; }
            mostrarAlerta(`Reserva #${j.id_reserva} registrada exitosamente. Total: $${Number(j.total).toFixed(2)}`, 'exito');
            habSel = null; cliSel = null; resumen.style.display = 'none';
            listaDisponibles.innerHTML = '<p class="tabla-vacia" style="grid-column:1/-1;">Seleccione fechas y busque disponibilidad.</p>';
            listaClientes.innerHTML = '';
            document.getElementById('buscarClienteReserva').value = '';
            cargarRecepcion();
        } catch (e) { mostrarAlerta('Error de conexión.', 'error'); }
    });

    const modalCli = document.getElementById('modalClienteReserva');
    const formCli = document.getElementById('formClienteReserva');
    document.getElementById('btnNuevoClienteReserva')?.addEventListener('click', () => { formCli.reset(); modalCli.classList.add('activo'); });
    document.getElementById('btnCancelarClienteReserva')?.addEventListener('click', () => modalCli.classList.remove('activo'));
    modalCli?.addEventListener('click', e => { if (e.target === modalCli) modalCli.classList.remove('activo'); });

    formCli?.addEventListener('submit', async e => {
        e.preventDefault();
        const d = new FormData(formCli); d.set('accion', 'crear');
        try {
            const r = await fetch(API_CLI, { method: 'POST', body: d });
            const j = await r.json();
            if (!j.exito) { mostrarAlerta(j.mensaje, 'error'); return; }
            mostrarAlerta(j.mensaje, 'exito');
            modalCli.classList.remove('activo');
            cliSel = { id: j.id, nombre: formCli.nombres.value + ' ' + formCli.apellidos.value };
            listaClientes.innerHTML = `<div class="item-cliente seleccionado"><div><strong style="color:var(--text-dark);">${esc(cliSel.nombre)}</strong><small>Cédula: ${esc(formCli.cedula.value)}</small></div></div>`;
            actualizarResumen();
        } catch (err) { mostrarAlerta('Error de conexión.', 'error'); }
    });

    // Iniciar cargando la pestaña de Recepción
    cargarRecepcion();
})();
