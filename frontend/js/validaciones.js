// validaciones.js — Sistema Global de Validaciones en Vivo...

// 1. ALGORITMO OFICIAL DE VALIDACIÓN DE CÉDULA / RUC ECUATORIANO (MÓDULO 10)
window.validarCedulaRucEcuador = function(id) {
    if (!id) return false;
    id = id.trim();
    // Debe tener exactamente 10 dígitos (Cédula) o 13 dígitos (RUC)
    if (!/^\d{10}$/.test(id) && !/^\d{13}$/.test(id)) {
        return false;
    }
    // Si es RUC, generalmente termina en 001 (o al menos los 3 últimos dígitos no son 000)
    if (id.length === 13 && id.substring(10, 13) === '000') {
        return false;
    }
    // Tomamos los primeros 10 dígitos para validar la cédula base o provincia
    const cedula = id.substring(0, 10);
    const provincia = parseInt(cedula.substring(0, 2), 10);
    if (provincia < 1 || (provincia > 24 && provincia !== 30)) {
        return false; // Provincias de 01 a 24, o 30 para extranjeros
    }
    const tercerDigito = parseInt(cedula.charAt(2), 10);
    // Para personas naturales y RUC persona natural, el tercer dígito es menor a 6
    if (tercerDigito >= 6) {
        // Para sociedades públicas (6) o privadas (9) con RUC de 13 dígitos, la estructura es válida por longitud y provincia
        return id.length === 13;
    }

    // Algoritmo Módulo 10 para Cédula y RUC persona natural
    let suma = 0;
    for (let i = 0; i < 9; i++) {
        let val = parseInt(cedula.charAt(i), 10);
        if (i % 2 === 0) { // Posiciones impares (0, 2, 4, 6, 8)
            val *= 2;
            if (val >= 10) val -= 9;
        }
        suma += val;
    }
    const digitoVerificador = parseInt(cedula.charAt(9), 10);
    const residuo = suma % 10;
    const verificadorCalculado = residuo === 0 ? 0 : 10 - residuo;

    return digitoVerificador === verificadorCalculado;
};

// 2. VALIDACIÓN DE CORREO ELECTRÓNICO EN VIVO
window.validarEmail = function(email) {
    if (!email) return false;
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email.trim());
};

// 3. INICIALIZADOR DE VALIDACIONES EN VIVO DEL DOM
window.inicializarValidacionesEnVivo = function() {
    // Escucha en vivo para Cédula / RUC
    document.querySelectorAll('.valida-cedula').forEach(input => {
        if (input.dataset.validaInit) return;
        input.dataset.validaInit = 'true';

        // Contenedor de mensaje de feedback
        let msg = input.parentElement.querySelector('.valida-msg');
        if (!msg) {
            msg = document.createElement('small');
            msg.className = 'valida-msg';
            msg.style.cssText = 'display:block; font-size:11.5px; font-weight:600; margin-top:4px; transition:all 0.2s;';
            input.parentElement.appendChild(msg);
        }

        input.addEventListener('input', (e) => {
            const val = e.target.value.trim();
            // Limitar solo a números y guiones en vivo
            e.target.value = val.replace(/[^0-9]/g, '').slice(0, 13);
            const limpio = e.target.value;

            if (limpio.length === 0) {
                input.style.borderColor = '';
                msg.textContent = '';
                msg.style.color = '';
            } else if (limpio.length < 10) {
                input.style.borderColor = '#F59E0B'; // Ámbar
                msg.textContent = `• Escribiendo... (${limpio.length}/10 dígitos)`;
                msg.style.color = '#B45309';
            } else if (validarCedulaRucEcuador(limpio)) {
                input.style.borderColor = '#10B981'; // Verde
                msg.textContent = limpio.length === 13 ? '✓ RUC Ecuatoriano Válido' : '✓ Cédula Ecuatoriana Válida';
                msg.style.color = '#047857';
            } else {
                input.style.borderColor = '#EF4444'; // Rojo
                msg.textContent = '✗ Cédula/RUC Ecuatoriano Inválido (Módulo 10)';
                msg.style.color = '#B91C1C';
            }
        });
    });

    // Escucha en vivo para Correo Electrónico
    document.querySelectorAll('.valida-correo').forEach(input => {
        if (input.dataset.validaInit) return;
        input.dataset.validaInit = 'true';

        let msg = input.parentElement.querySelector('.valida-msg-correo');
        if (!msg) {
            msg = document.createElement('small');
            msg.className = 'valida-msg-correo';
            msg.style.cssText = 'display:block; font-size:11.5px; font-weight:600; margin-top:4px; transition:all 0.2s;';
            input.parentElement.appendChild(msg);
        }

        input.addEventListener('input', (e) => {
            const val = e.target.value.trim();
            if (val.length === 0) {
                input.style.borderColor = '';
                msg.textContent = '';
            } else if (validarEmail(val)) {
                input.style.borderColor = '#10B981';
                msg.textContent = '✓ Correo válido';
                msg.style.color = '#047857';
            } else {
                input.style.borderColor = '#EF4444';
                msg.textContent = '✗ Formato de correo incorrecto';
                msg.style.color = '#B91C1C';
            }
        });
    });

    // BLOQUEO GLOBAL DE MONTOS / CANTIDADES NEGATIVAS EN INPUTS NUMÉRICOS
    document.querySelectorAll('input[type="number"]').forEach(input => {
        if (input.dataset.numInit) return;
        input.dataset.numInit = 'true';

        // Prevenir pulsar la tecla menos (-) y la tecla "e" (exponencial)
        input.addEventListener('keydown', (e) => {
            if (e.key === '-' || e.key === '+' || e.key === 'e' || e.key === 'E') {
                e.preventDefault();
            }
        });

        // Validar al cambiar o perder foco que nunca quede menor a 0 o al min
        input.addEventListener('input', (e) => {
            let val = parseFloat(e.target.value);
            const minVal = parseFloat(input.getAttribute('min') || 0);
            if (!isNaN(val) && val < minVal) {
                e.target.value = minVal;
            }
        });

        input.addEventListener('blur', (e) => {
            let val = parseFloat(e.target.value);
            const minVal = parseFloat(input.getAttribute('min') || 0);
            if (isNaN(val) || val < minVal) {
                if (input.required || e.target.value !== '') {
                    e.target.value = minVal > 0 ? minVal : 0;
                }
            }
        });
    });
};

// Autoejecutar al cargar y usar un MutationObserver por si se abren modales dinámicos
document.addEventListener('DOMContentLoaded', () => {
    inicializarValidacionesEnVivo();

    const observer = new MutationObserver(() => {
        inicializarValidacionesEnVivo();
    });
    observer.observe(document.body, { childList: true, subtree: true });
});
