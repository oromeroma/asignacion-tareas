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
                    if (window.Swal) {
                        window.Swal.fire({
                            icon: 'warning',
                            title: 'Atención',
                            text: 'Por favor ingrese correo y contraseña.',
                            confirmButtonColor: '#0d6efd'
                        });
                    } else {
                        alert('Por favor ingrese correo y contraseña.');
                    }
                }
            });
        }

        // 2. Formularios de Gestión de Tareas (Crear y Editar)
        const formulariosTarea = [
            document.getElementById('formCrearTarea'),
            document.getElementById('formEditarTarea'),
        ].filter(Boolean);

        formulariosTarea.forEach(function (formularioTarea) {
            const esEdicion = formularioTarea.id === 'formEditarTarea';
            const campoFecha = formularioTarea.fecha_entrega;
            const campoHora = formularioTarea.hora_entrega;
            const fechaOriginal = campoFecha ? (campoFecha.dataset.fechaOriginal || '') : '';
            const horaOriginal = campoHora ? (campoHora.dataset.horaOriginal || '') : '';

            const ahoraInicial = obtenerFechaHoraAplicacion();
            if (campoFecha) {
                if (esEdicion && fechaOriginal && fechaOriginal < ahoraInicial.fecha) {
                    campoFecha.min = fechaOriginal;
                } else {
                    campoFecha.min = ahoraInicial.fecha;
                }
            }

            const actualizarMinimoHora = function (ahora) {
                if (!campoHora) {
                    return;
                }
                ahora = ahora || obtenerFechaHoraAplicacion();
                if (campoFecha && campoFecha.value === ahora.fecha) {
                    if (esEdicion && campoFecha.value === fechaOriginal && horaOriginal && horaOriginal < ahora.hora.slice(0, 5)) {
                        campoHora.min = horaOriginal;
                    } else {
                        campoHora.min = ahora.hora.slice(0, 5);
                    }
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

            // 3. Validación y Envío Asíncrono de Formulario (AJAX / Fetch)
            formularioTarea.addEventListener('submit', async function (e) {
                e.preventDefault();

                console.log('[ICG Tareas] Interceptando envío de formulario:', formularioTarea.id || 'formularioTarea');

                const alertaUI = formularioTarea.querySelector('[data-alert-container]') || document.getElementById('alerta-formulario');
                const mostrarAlerta = function (mensaje, tipo) {
                    tipo = tipo || 'danger';
                    if (alertaUI) {
                        alertaUI.className = 'alert alert-' + tipo + ' mb-3';
                        alertaUI.textContent = mensaje;
                        alertaUI.classList.remove('d-none');
                        alertaUI.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    if (window.Swal) {
                        window.Swal.fire({
                            icon: tipo === 'success' ? 'success' : 'error',
                            title: tipo === 'success' ? '¡Éxito!' : 'Atención',
                            text: mensaje,
                            confirmButtonColor: '#0d6efd',
                            timer: tipo === 'success' ? 2000 : undefined
                        });
                    } else if (!alertaUI) {
                        alert(mensaje);
                    }
                };
                const ocultarAlerta = function () {
                    if (alertaUI) {
                        alertaUI.textContent = '';
                        alertaUI.classList.add('d-none');
                    }
                };

                ocultarAlerta();

                // Validación de campos
                const tituloVal = (formularioTarea.titulo ? formularioTarea.titulo.value : '').trim();
                const descVal = (formularioTarea.descripcion ? formularioTarea.descripcion.value : '').trim();
                const fechaIngresada = campoFecha ? campoFecha.value : '';
                const horaIngresada = campoHora ? campoHora.value : '';
                const horaNormalizada = horaIngresada && horaIngresada.length === 5 ? `${horaIngresada}:00` : horaIngresada;
                const fechaHoraIngresada = fechaIngresada && horaNormalizada ? `${fechaIngresada}T${horaNormalizada}` : null;
                const ahora = obtenerFechaHoraAplicacion();
                const areaVal = (campoArea ? campoArea.value : '').trim();
                const usuarioVal = (campoUsuario ? campoUsuario.value : '').trim();

                if (campoFecha) {
                    if (esEdicion && fechaOriginal && fechaOriginal < ahora.fecha) {
                        campoFecha.min = fechaOriginal;
                    } else {
                        campoFecha.min = ahora.fecha;
                    }
                }
                actualizarMinimoHora(ahora);

                if (!tituloVal) {
                    mostrarAlerta('Por favor ingrese el título de la tarea.');
                    if (formularioTarea.titulo) formularioTarea.titulo.focus();
                    return;
                }

                if (tituloVal.length > 150) {
                    mostrarAlerta('El título de la tarea no puede superar los 150 caracteres.');
                    if (formularioTarea.titulo) formularioTarea.titulo.focus();
                    return;
                }

                if (!descVal) {
                    mostrarAlerta('Por favor ingrese la descripción de la tarea.');
                    if (formularioTarea.descripcion) formularioTarea.descripcion.focus();
                    return;
                }

                if (!fechaIngresada || !horaIngresada) {
                    mostrarAlerta('Por favor defina la fecha y hora de entrega.');
                    if (campoFecha) campoFecha.focus();
                    return;
                }

                const fechaHoraModificada = !esEdicion || (fechaIngresada !== fechaOriginal || (horaOriginal && horaIngresada !== horaOriginal));
                if (fechaHoraModificada && fechaHoraIngresada && fechaHoraIngresada < ahora.fechaHora) {
                    mostrarAlerta('La fecha y hora de entrega no pueden ser anteriores al momento actual.');
                    if (campoFecha) campoFecha.focus();
                    return;
                }

                if (!areaVal || areaVal === '0') {
                    mostrarAlerta('Por favor seleccione un área.');
                    if (campoArea) campoArea.focus();
                    return;
                }

                if (!usuarioVal || usuarioVal === '0') {
                    mostrarAlerta('Por favor seleccione un empleado asignado.');
                    if (campoUsuario && !campoUsuario.disabled) campoUsuario.focus();
                    return;
                }

                // Preparación de datos y botón de envío
                const botonSubmit = formularioTarea.querySelector('button[type="submit"]');
                const textoOriginalBoton = botonSubmit ? botonSubmit.innerHTML : 'Guardar';

                if (botonSubmit) {
                    botonSubmit.disabled = true;
                    botonSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Guardando…';
                }

                const formData = new FormData(formularioTarea);
                formData.append('ajax', '1');

                const resumenEnvio = {
                    action: formularioTarea.action,
                    titulo: tituloVal,
                    area_id: areaVal,
                    usuario_id: usuarioVal,
                    fecha_entrega: fechaIngresada,
                    hora_entrega: horaIngresada,
                    requisitos: formularioTarea.requisitos_archivos ? formularioTarea.requisitos_archivos.value : '',
                    archivos: (formData.getAll('archivos[]') || []).map(function (f) {
                        return f instanceof File ? f.name : String(f);
                    })
                };
                console.log('[ICG Tareas] Enviando solicitud al servidor:', resumenEnvio);

                try {
                    const respuesta = await fetch(formularioTarea.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    console.log('[ICG Tareas] Estado de respuesta HTTP:', respuesta.status, respuesta.statusText);

                    const textoRespuesta = await respuesta.text();
                    let datos = null;
                    try {
                        datos = JSON.parse(textoRespuesta);
                    } catch (e) {
                        console.warn('[ICG Tareas] La respuesta no fue un JSON válido:', textoRespuesta);
                    }

                    console.log('[ICG Tareas] Datos procesados del servidor:', datos);

                    if (datos && (datos.status === 'success' || datos.ok === true)) {
                        mostrarAlerta(datos.message || 'Tarea procesada exitosamente.', 'success');
                        setTimeout(function () {
                            window.location.href = datos.redirect || 'index.php?controlador=Tarea&accion=panelGerente&success=' + encodeURIComponent(datos.message || 'Tarea guardada');
                        }, 700);
                        return;
                    }

                    const mensajeError = (datos && (datos.message || datos.error))
                        ? (datos.message || datos.error)
                        : (textoRespuesta && textoRespuesta.length < 200 ? textoRespuesta : 'No se pudo guardar la tarea. Verifique los datos ingresados.');

                    console.error('[ICG Tareas] Error reportado por el servidor:', mensajeError);
                    mostrarAlerta(mensajeError, 'danger');

                } catch (errorRed) {
                    console.error('[ICG Tareas] Error en la petición de red (fetch):', errorRed);
                    mostrarAlerta('Error de comunicación con el servidor. Verifique que Apache y MySQL estén en ejecución en XAMPP.', 'danger');
                } finally {
                    if (botonSubmit) {
                        botonSubmit.disabled = false;
                        botonSubmit.innerHTML = textoOriginalBoton;
                    }
                }
            });
        });

        // 4. Eliminación asíncrona de archivos individuales en Vista Editar Tarea
        document.addEventListener('click', async function (e) {
            const btnEliminar = e.target.closest('.btn-eliminar-archivo-tarea');
            if (!btnEliminar) return;

            e.preventDefault();
            const id = btnEliminar.dataset.id;
            const nombre = btnEliminar.dataset.nombre || 'este archivo';
            const csrf = btnEliminar.dataset.csrf || (document.querySelector('input[name="csrf_token"]') ? document.querySelector('input[name="csrf_token"]').value : '');

            const ejecutarEliminacion = async function () {
                btnEliminar.disabled = true;
                const itemDom = document.getElementById('archivo-item-' + id);
                if (itemDom) {
                    itemDom.style.opacity = '0.5';
                }

                try {
                    const formData = new FormData();
                    formData.append('id', id);
                    formData.append('csrf_token', csrf);
                    formData.append('ajax', '1');

                    const respuesta = await fetch('index.php?controlador=Archivo&accion=eliminarArchivo', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const texto = await respuesta.text();
                    let datos = null;
                    try {
                        datos = JSON.parse(texto);
                    } catch (err) {}

                    if (datos && (datos.status === 'success' || datos.ok === true)) {
                        if (itemDom) {
                            itemDom.remove();
                        }
                        const lista = document.getElementById('lista-archivos-asociados');
                        if (lista && lista.children.length === 0) {
                            const seccion = document.getElementById('seccion-archivos-asociados');
                            if (seccion) seccion.remove();
                        }
                        if (window.Swal) {
                            window.Swal.fire({
                                icon: 'success',
                                title: 'Archivo eliminado',
                                text: datos.message || 'El archivo ha sido eliminado y desvinculado permanentemente.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            alert(datos.message || 'Archivo eliminado correctamente.');
                        }
                    } else {
                        if (itemDom) itemDom.style.opacity = '1';
                        btnEliminar.disabled = false;
                        const errorMsg = (datos && (datos.message || datos.error)) || 'No se pudo eliminar el archivo.';
                        if (window.Swal) {
                            window.Swal.fire({ icon: 'error', title: 'Error', text: errorMsg });
                        } else {
                            alert(errorMsg);
                        }
                    }
                } catch (err) {
                    if (itemDom) itemDom.style.opacity = '1';
                    btnEliminar.disabled = false;
                    console.error('Error al eliminar archivo:', err);
                    if (window.Swal) {
                        window.Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo conectar con el servidor para eliminar el archivo.' });
                    } else {
                        alert('Error de conexión con el servidor.');
                    }
                }
            };

            if (window.Swal) {
                const res = await window.Swal.fire({
                    title: '¿Eliminar archivo?',
                    text: `¿Estás seguro de que deseas eliminar permanentemente "${nombre}"? Se eliminará físicamente del servidor.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                });
                if (res.isConfirmed) {
                    await ejecutarEliminacion();
                }
            } else {
                if (confirm(`¿Estás seguro de que deseas eliminar permanentemente "${nombre}"?`)) {
                    await ejecutarEliminacion();
                }
            }
        });

        // 5. Confirmación con SweetAlert2 para eliminación de tareas en Dashboard
        document.addEventListener('submit', function (e) {
            const formEliminar = e.target.closest('.form-eliminar-tarea');
            if (!formEliminar) return;

            if (formEliminar.dataset.confirmado === 'true') {
                return; // Ya confirmado por SweetAlert
            }

            if (!window.Swal) {
                return; // Dejar que el confirm() nativo se ejecute
            }

            e.preventDefault();
            const titulo = formEliminar.dataset.tareaTitulo || 'esta tarea';

            window.Swal.fire({
                title: '¿Eliminar tarea?',
                text: `¿Estás seguro de que deseas eliminar permanentemente "${titulo}"? Se eliminarán la tarea y todos sus archivos físicos asociados del servidor.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar permanentemente',
                cancelButtonText: 'Cancelar'
            }).then(function (result) {
                if (result.isConfirmed) {
                    formEliminar.dataset.confirmado = 'true';
                    formEliminar.submit();
                }
            });
        });

        // 6. Confirmación con SweetAlert2 para eliminación de archivos en lista compartida
        document.addEventListener('submit', function (e) {
            const formEliminar = e.target.closest('.form-eliminar-archivo');
            if (!formEliminar) return;

            if (formEliminar.dataset.confirmado === 'true') {
                return; // Ya confirmado
            }

            if (!window.Swal) {
                return; // Dejar que el confirm() nativo se ejecute
            }

            e.preventDefault();
            const nombre = formEliminar.dataset.nombre || 'este archivo';

            window.Swal.fire({
                title: '¿Eliminar archivo?',
                text: `¿Estás seguro de que deseas eliminar "${nombre}"? El archivo se desvinculará y se eliminará físicamente del servidor.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function (result) {
                if (result.isConfirmed) {
                    formEliminar.dataset.confirmado = 'true';
                    formEliminar.submit();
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
