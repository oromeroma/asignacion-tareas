document.addEventListener('DOMContentLoaded', function () {
    const obtenerFechaHoraAplicacion = function () {
        const partes = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'America/Lima',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(new Date());
        const valores = {};

        partes.forEach(function (parte) {
            if (parte.type !== 'literal') {
                valores[parte.type] = parte.value;
            }
        });

        const fecha = `${valores.year}-${valores.month}-${valores.day}`;
        const hora = `${valores.hour}:${valores.minute}:${valores.second}`;
        return { fecha: fecha, hora: hora, fechaHora: `${fecha}T${hora}` };
    };

    // Ejemplo: validación para login
    const formLogin = document.getElementById('formLogin');
    if (formLogin) {
        formLogin.addEventListener('submit', function (e) {
            const email = formLogin.email.value.trim();
            const password = formLogin.password.value.trim();
            if (!email || !password) {
                e.preventDefault();
                alert('Por favor ingrese correo y contraseña.');
            }
        });
    }

    const formulariosTarea = [
        document.getElementById('formCrearTarea'),
        document.getElementById('formEditarTarea'),
    ].filter(Boolean);

    formulariosTarea.forEach(function (formularioTarea) {
        const campoFecha = formularioTarea.fecha_entrega;
        const campoHora = formularioTarea.hora_entrega;

        if (campoFecha) {
            campoFecha.min = obtenerFechaHoraAplicacion().fecha;
        }

        const actualizarMinimoHora = function (ahora) {
            if (!campoHora) {
                return;
            }

            ahora = ahora || obtenerFechaHoraAplicacion();
            if (campoFecha && campoFecha.value === ahora.fecha) {
                campoHora.min = ahora.hora.slice(0, 5);
            } else {
                campoHora.min = '00:00';
            }
        };

        if (campoFecha) {
            campoFecha.addEventListener('change', function () {
                actualizarMinimoHora();
            });
        }
        actualizarMinimoHora();

        formularioTarea.addEventListener('submit', function (e) {
            const fechaIngresada = campoFecha ? campoFecha.value : '';
            const horaIngresada = campoHora ? campoHora.value : '';
            const horaNormalizada = horaIngresada && horaIngresada.length === 5 ? `${horaIngresada}:00` : horaIngresada;
            const fechaHoraIngresada = fechaIngresada && horaNormalizada ? `${fechaIngresada}T${horaNormalizada}` : null;
            const ahora = obtenerFechaHoraAplicacion();

            if (campoFecha) {
                campoFecha.min = ahora.fecha;
            }
            actualizarMinimoHora(ahora);

            if (
                !formularioTarea.titulo.value.trim() ||
                !formularioTarea.descripcion.value.trim() ||
                !fechaIngresada ||
                !horaIngresada ||
                !formularioTarea.area_id.value ||
                !formularioTarea.usuario_id.value ||
                    (fechaHoraIngresada && fechaHoraIngresada < ahora.fechaHora)
            ) {
                e.preventDefault();
                if (fechaHoraIngresada && fechaHoraIngresada < ahora.fechaHora) {
                    alert('La fecha y hora de entrega no pueden ser anteriores al momento actual.');
                    return;
                }
                alert('Por favor complete todos los campos de la tarea.');
            }
        });
    });
});
