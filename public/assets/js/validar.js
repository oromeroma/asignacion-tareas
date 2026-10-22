/**
 * ICG Tareas - Script de Validaciones y Dinámica de Formularios
 * Flujo centralizado y determinista (sin dependencias AJAX redundantes en el filtrado)
 */
(function () {
    'use strict';

    const iniciarValidaciones = function () {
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

        // 1. Validación de Formulario de Login
        const formLogin = document.getElementById('formLogin');
        if (formLogin) {
            formLogin.addEventListener('submit', function (e) {
                const email = formLogin.email ? formLogin.email.value.trim() : '';
                const password = formLogin.password ? formLogin.password.value.trim() : '';
                if (!email || !password) {
                    e.preventDefault();
                    alert('Por favor ingrese correo y contraseña.');
                }
            });
        }

        // 2. Formularios de Gestión de Tareas (Crear y Editar)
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

            // Elementos del selector reactivo de Área y Empleado
            const campoArea = formularioTarea.querySelector('#area_id, #area, select[name="area_id"]');
            const campoUsuario = formularioTarea.querySelector('#usuario_id, select[name="usuario_id"]');
            const ayudaUsuario = formularioTarea.querySelector('#usuario_id_ayuda');

            if (campoArea && campoUsuario) {
                // A. Extracción inmutable del catálogo de empleados
                let catalogoEmpleados = [];
                const scriptCatalogo = formularioTarea.querySelector('#catalogo-empleados') || document.getElementById('catalogo-empleados');
                if (scriptCatalogo && scriptCatalogo.textContent.trim()) {
                    try {
                        catalogoEmpleados = JSON.parse(scriptCatalogo.textContent.trim());
                    } catch (e) {
                        console.warn('Aviso: no se pudo parsear el catálogo JSON de empleados:', e);
                    }
                }

                // Fallback de respaldo: leer del DOM antes de cualquier manipulación
                if (!Array.isArray(catalogoEmpleados) || catalogoEmpleados.length === 0) {
                    catalogoEmpleados = Array.from(campoUsuario.querySelectorAll('option'))
                        .filter(function (opt) {
                            return opt.value && (opt.dataset.areaId !== undefined || opt.getAttribute('data-area-id'));
                        })
                        .map(function (opt) {
                            return {
                                id: parseInt(opt.value, 10),
                                nombre: opt.textContent.replace(/\s*\([^)]*\)\s*$/, '').trim(),
                                rol: 'Empleado',
                                area_id: parseInt(opt.dataset.areaId || opt.getAttribute('data-area-id'), 10),
                                area_nombre: opt.dataset.areaNombre || ''
                            };
                        });
                }

                // B. Función única, determinista y síncrona de filtrado y desbloqueo
                const actualizarEmpleadosPorArea = function (mantenerSeleccion) {
                    const valorArea = (campoArea.value || '').trim();
                    const optionArea = campoArea.options && campoArea.selectedIndex >= 0
                        ? campoArea.options[campoArea.selectedIndex]
                        : null;
                    const textoArea = optionArea ? optionArea.textContent.trim() : '';

                    // Caso 1: No hay área seleccionada o se volvió a "Seleccione un área"
                    const esOpcionInvalida = !valorArea || valorArea === '0' || textoArea.toLowerCase().includes('seleccione');
                    if (esOpcionInvalida) {
                        campoUsuario.replaceChildren();
                        const optPrompt = document.createElement('option');
                        optPrompt.value = '';
                        optPrompt.textContent = 'Seleccione primero un área';
                        campoUsuario.appendChild(optPrompt);
                        campoUsuario.disabled = true;
                        if (ayudaUsuario) {
                            ayudaUsuario.textContent = 'Seleccione un área para ver los empleados disponibles.';
                        }
                        return;
                    }

                    // Caso 2: Área válida seleccionada (ej. TI)
                    const idAreaNum = parseInt(valorArea, 10);
                    const nombreAreaLower = (optionArea && optionArea.dataset.nombre ? optionArea.dataset.nombre : textoArea).toLowerCase().trim();

                    const empleadosFiltrados = catalogoEmpleados.filter(function (emp) {
                        const empAreaId = parseInt(emp.area_id, 10);
                        const coincideId = !isNaN(idAreaNum) && !isNaN(empAreaId) && empAreaId === idAreaNum;
                        const empAreaNombre = String(emp.area_nombre || emp.area || '').toLowerCase().trim();
                        const coincideNombre = nombreAreaLower !== '' && empAreaNombre !== '' && (empAreaNombre === nombreAreaLower || nombreAreaLower.includes(empAreaNombre));
                        return coincideId || coincideNombre;
                    });

                    campoUsuario.replaceChildren();

                    // Caso 2A: Área sin empleados asignados
                    if (empleadosFiltrados.length === 0) {
                        const optVacia = document.createElement('option');
                        optVacia.value = '';
                        optVacia.textContent = 'No hay empleados disponibles en esta área';
                        optVacia.disabled = true;
                        optVacia.selected = true;
                        campoUsuario.appendChild(optVacia);
                        campoUsuario.disabled = true;
                        if (ayudaUsuario) {
                            ayudaUsuario.textContent = 'No hay empleados disponibles en esta área.';
                        }
                        return;
                    }

                    // Caso 2B: Hay empleados disponibles -> Desbloqueo garantizado
                    campoUsuario.disabled = false;
                    campoUsuario.removeAttribute('disabled');

                    const optPrompt = document.createElement('option');
                    optPrompt.value = '';
                    optPrompt.textContent = 'Seleccione un empleado';
                    campoUsuario.appendChild(optPrompt);

                    const idASeleccionar = mantenerSeleccion
                        ? String(campoUsuario.dataset.selectedId || campoUsuario.value || '')
                        : '';

                    let seleccionado = false;
                    empleadosFiltrados.forEach(function (emp) {
                        const opt = document.createElement('option');
                        opt.value = String(emp.id);
                        const rolTexto = emp.rol ? ` (${emp.rol})` : ' (Empleado)';
                        opt.textContent = emp.nombre.includes('(') ? emp.nombre : `${emp.nombre}${rolTexto}`;
                        opt.dataset.areaId = String(emp.area_id || '');

                        if (idASeleccionar && String(emp.id) === idASeleccionar) {
                            opt.selected = true;
                            seleccionado = true;
                        }
                        campoUsuario.appendChild(opt);
                    });

                    // Si hay un solo empleado en el área (como Mashua en TI) y no había preselección, se autoselecciona
                    if (empleadosFiltrados.length === 1 && !seleccionado) {
                        campoUsuario.selectedIndex = 1;
                    }

                    if (ayudaUsuario) {
                        ayudaUsuario.textContent = empleadosFiltrados.length === 1
                            ? '1 empleado disponible en esta área.'
                            : `${empleadosFiltrados.length} empleados disponibles en esta área.`;
                    }
                };

                // C. Un único event listener centralizado sobre el evento 'change'
                campoArea.addEventListener('change', function () {
                    actualizarEmpleadosPorArea(false);
                });

                // D. Inicialización inmediata al cargar el DOM
                const valorAreaInicial = (campoArea.value || '').trim();
                const optionInicial = campoArea.options && campoArea.selectedIndex >= 0
                    ? campoArea.options[campoArea.selectedIndex]
                    : null;
                const textoInicial = optionInicial ? optionInicial.textContent.trim().toLowerCase() : '';

                if (valorAreaInicial && valorAreaInicial !== '0' && !textoInicial.includes('seleccione')) {
                    actualizarEmpleadosPorArea(true);
                } else {
                    campoUsuario.replaceChildren();
                    const optPrompt = document.createElement('option');
                    optPrompt.value = '';
                    optPrompt.textContent = 'Seleccione primero un área';
                    campoUsuario.appendChild(optPrompt);
                    campoUsuario.disabled = true;
                }
            }

            // 3. Validación de Envío de Formulario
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

                const areaVal = (campoArea ? campoArea.value : '').trim();
                const usuarioVal = (campoUsuario ? campoUsuario.value : '').trim();

                if (
                    !formularioTarea.titulo.value.trim() ||
                    !formularioTarea.descripcion.value.trim() ||
                    !fechaIngresada ||
                    !horaIngresada ||
                    !areaVal ||
                    areaVal === '0' ||
                    !usuarioVal ||
                    usuarioVal === '0' ||
                    (fechaHoraIngresada && fechaHoraIngresada < ahora.fechaHora)
                ) {
                    e.preventDefault();
                    if (fechaHoraIngresada && fechaHoraIngresada < ahora.fechaHora) {
                        alert('La fecha y hora de entrega no pueden ser anteriores al momento actual.');
                        return;
                    }
                    if (!areaVal || areaVal === '0') {
                        alert('Por favor seleccione un área.');
                        if (campoArea) {
                            campoArea.focus();
                        }
                        return;
                    }
                    if (!usuarioVal || usuarioVal === '0') {
                        alert('Por favor seleccione un empleado válido para el área asignada.');
                        if (campoUsuario && !campoUsuario.disabled) {
                            campoUsuario.focus();
                        }
                        return;
                    }
                    alert('Por favor complete todos los campos de la tarea.');
                }
            });
        });
    };

    // Ejecución segura y compatible con cualquier estado de carga del documento
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarValidaciones);
    } else {
        iniciarValidaciones();
    }
})();
