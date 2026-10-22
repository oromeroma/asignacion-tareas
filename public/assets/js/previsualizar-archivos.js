(function () {
    if (window.icgFileUploadPreviewInitialized) {
        return;
    }
    window.icgFileUploadPreviewInitialized = true;

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('[data-file-upload-form]');
        const modalElement = document.querySelector('[data-file-upload-modal]');
        if (!form || !modalElement) {
            return;
        }

        const inputs = Array.from(form.querySelectorAll('[data-file-upload-input]'));
        if (typeof window.bootstrap === 'undefined') {
            const statusMessage = form.querySelector('[data-file-upload-status]');
            const uploadError = form.querySelector('[data-file-upload-error]');
            uploadError.textContent = 'No se pudo iniciar la ventana de previsualización. Recarga la página e inténtalo de nuevo.';
            uploadError.classList.remove('d-none');
            statusMessage.textContent = 'La subida está deshabilitada hasta que se cargue el visor.';
            inputs.forEach(function (input) {
                input.disabled = true;
            });
            return;
        }

        const fileList = modalElement.querySelector('[data-file-upload-list]');
        const fileName = modalElement.querySelector('[data-file-upload-name]');
        const fileType = modalElement.querySelector('[data-file-upload-type]');
        const fileSize = modalElement.querySelector('[data-file-upload-size]');
        const preview = modalElement.querySelector('[data-file-upload-preview]');
        const confirmButton = modalElement.querySelector('[data-file-upload-confirm]');
        const errorMessage = form.querySelector('[data-file-upload-error]');
        const status = form.querySelector('[data-file-upload-status]');
        const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
        const objectUrls = new Map();
        const mimeTypes = {
            pdf: ['application/pdf'],
            doc: ['application/msword'],
            docx: [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip-compressed',
                'application/x-zip',
            ],
            jpg: ['image/jpeg'],
            jpeg: ['image/jpeg'],
            png: ['image/png'],
            gif: ['image/gif'],
            webp: ['image/webp'],
        };
        const maxFileSize = 10 * 1024 * 1024;
        let selectedFiles = [];
        let activeFileIndex = 0;
        let confirmedSubmission = false;

        const getExtension = function (file) {
            const parts = file.name.toLowerCase().split('.');
            return parts.length > 1 ? parts.pop() : '';
        };

        const getDetectedType = function (file) {
            if (file.type) {
                return file.type;
            }

            const extension = getExtension(file);
            const defaults = {
                pdf: 'application/pdf',
                doc: 'application/msword',
                docx: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                jpg: 'image/jpeg',
                jpeg: 'image/jpeg',
                png: 'image/png',
                gif: 'image/gif',
                webp: 'image/webp',
            };
            return defaults[extension] || 'Tipo desconocido';
        };

        const formatSize = function (bytes) {
            return bytes >= 1024 * 1024
                ? (bytes / (1024 * 1024)).toFixed(2) + ' MB'
                : (bytes / 1024).toFixed(2) + ' KB';
        };

        const showError = function (message) {
            if (!errorMessage) {
                return;
            }
            errorMessage.textContent = message;
            errorMessage.classList.remove('d-none');
        };

        const clearError = function () {
            if (!errorMessage) {
                return;
            }
            errorMessage.textContent = '';
            errorMessage.classList.add('d-none');
        };

        const setStatus = function (message) {
            if (status) {
                status.textContent = message;
            }
        };

        const allSelectedFiles = function () {
            const files = [];
            inputs.forEach(function (input) {
                Array.from(input.files || []).forEach(function (file) {
                    files.push({ file: file, input: input });
                });
            });
            return files;
        };

        const validateFiles = function (files) {
            for (const item of files) {
                const extension = getExtension(item.file);
                const acceptedMimes = mimeTypes[extension];
                if (!acceptedMimes) {
                    return 'El archivo "' + item.file.name + '" tiene una extensión no permitida.';
                }
                if (item.file.size === 0 || item.file.size > maxFileSize) {
                    return 'El archivo "' + item.file.name + '" debe pesar más de 0 bytes y no superar 10 MB.';
                }
                if (item.file.type && item.file.type !== 'application/octet-stream'
                    && !acceptedMimes.includes(item.file.type)) {
                    return 'El tipo de archivo detectado no coincide con la extensión de "' + item.file.name + '".';
                }
            }
            return '';
        };

        const getObjectUrl = function (file) {
            if (!objectUrls.has(file)) {
                objectUrls.set(file, URL.createObjectURL(file));
            }
            return objectUrls.get(file);
        };

        const releaseObjectUrls = function () {
            objectUrls.forEach(function (url) {
                URL.revokeObjectURL(url);
            });
            objectUrls.clear();
        };

        const setPreviewMessage = function (message) {
            preview.replaceChildren();
            const text = document.createElement('p');
            text.className = 'text-muted mb-0 p-3';
            text.textContent = message;
            preview.appendChild(text);
        };

        const ensureDocxViewerLoaded = async function () {
            if (window.JSZip && window.docx && typeof window.docx.renderAsync === 'function') {
                return true;
            }

            const loadScript = function (src) {
                return new Promise(function (resolve, reject) {
                    const existing = document.querySelector('script[src="' + src + '"]');
                    if (existing) {
                        if (existing.dataset.loaded === 'true') {
                            resolve();
                            return;
                        }
                        existing.addEventListener('load', function () {
                            existing.dataset.loaded = 'true';
                            resolve();
                        });
                        existing.addEventListener('error', reject);
                        return;
                    }
                    const script = document.createElement('script');
                    script.src = src;
                    script.async = false;
                    script.onload = function () {
                        script.dataset.loaded = 'true';
                        resolve();
                    };
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            };

            try {
                if (!window.JSZip) {
                    await loadScript('assets/js/vendor/jszip.min.js').catch(function () {
                        return loadScript('https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js');
                    });
                }
                if (!window.docx || typeof window.docx.renderAsync !== 'function') {
                    await loadScript('assets/js/vendor/docx-preview.min.js').catch(function () {
                        return loadScript('https://cdn.jsdelivr.net/npm/docx-preview@0.4.1/dist/docx-preview.min.js');
                    });
                }
                return Boolean(window.JSZip && window.docx && typeof window.docx.renderAsync === 'function');
            } catch (err) {
                console.error('Error cargando dependencias de docx-preview:', err);
                return false;
            }
        };

        const renderPreview = async function (item, index) {
            const file = item.file;
            const extension = getExtension(file);
            const url = getObjectUrl(file);
            confirmButton.disabled = true;
            activeFileIndex = index;
            fileName.textContent = file.name;
            fileType.textContent = getDetectedType(file);
            fileSize.textContent = formatSize(file.size);
            preview.replaceChildren();

            if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(extension)) {
                const image = document.createElement('img');
                image.className = 'img-fluid d-block mx-auto';
                image.style.maxHeight = '65vh';
                image.alt = 'Vista previa de ' + file.name;
                image.src = url;
                image.addEventListener('error', function () {
                    if (selectedFiles[activeFileIndex] === item) {
                        setPreviewMessage('El contenido de este archivo no se pudo mostrar como imagen. Puedes cancelar la selección o confirmar la subida para que el servidor la valide.');
                    }
                }, { once: true });
                preview.appendChild(image);
                confirmButton.disabled = false;
                return;
            }

            if (extension === 'pdf') {
                const frame = document.createElement('iframe');
                frame.className = 'w-100 border-0';
                frame.style.height = '65vh';
                frame.title = 'Vista previa de ' + file.name;
                frame.src = url;
                preview.appendChild(frame);
                confirmButton.disabled = false;
                return;
            }

            if (extension === 'docx') {
                const loadingDiv = document.createElement('div');
                loadingDiv.className = 'd-flex flex-column align-items-center justify-content-center p-5 text-muted';
                loadingDiv.innerHTML = '<div class="spinner-border text-primary mb-3" role="status"><span class="visually-hidden">Cargando...</span></div><div class="fw-semibold">Cargando vista previa fiel del documento Word...</div><div class="small text-secondary mt-1">Preservando logotipos, formas, cuadros de texto y formato original</div>';
                preview.replaceChildren(loadingDiv);

                // 1. Estrategia Principal: Previsualización de alta fidelidad vía conversión temporal a PDF en backend
                let pdfGenerado = false;
                try {
                    const formData = new FormData();
                    formData.append('archivo_docx', file);

                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 7000);

                    const resp = await fetch('index.php?controlador=Archivo&accion=previsualizarTemporalDocx', {
                        method: 'POST',
                        body: formData,
                        signal: controller.signal
                    });
                    clearTimeout(timeoutId);

                    const contentType = resp.headers.get('content-type') || '';
                    if (resp.ok && contentType.includes('application/pdf')) {
                        const pdfBlob = await resp.blob();

                        if (selectedFiles[activeFileIndex] !== item) {
                            return;
                        }

                        const pdfUrl = URL.createObjectURL(pdfBlob);
                        activeBlobUrls.push(pdfUrl);

                        const frame = document.createElement('iframe');
                        frame.className = 'w-100 border-0 flex-grow-1';
                        frame.style.height = '68vh';
                        frame.style.minHeight = '480px';
                        frame.style.borderRadius = '8px';
                        frame.title = 'Vista previa fiel de ' + file.name;
                        frame.src = pdfUrl;

                        preview.replaceChildren(frame);
                        confirmButton.disabled = false;
                        pdfGenerado = true;
                        return;
                    }
                } catch (backendError) {
                    // Si el backend no tiene convertidor o hay timeout, se procede inmediatamente al visor cliente
                    console.info('Conversión en backend no disponible o tardía, procediendo con visor en cliente:', backendError.message);
                }

                if (selectedFiles[activeFileIndex] !== item) {
                    return;
                }

                // 2. Estrategia Alternativa / Respaldo: Visor en cliente con docx-preview aislado en iframe
                try {
                    const viewerReady = await ensureDocxViewerLoaded();
                    if (!viewerReady || !window.docx || typeof window.docx.renderAsync !== 'function') {
                        throw new Error('No se pudo inicializar el visor de Word.');
                    }

                    const arrayBuffer = await file.arrayBuffer();

                    if (selectedFiles[activeFileIndex] !== item) {
                        return;
                    }

                    // Aislamiento completo de estilos mediante iframe para evitar interferencias de Bootstrap y reglas CSS globales
                    const iframe = document.createElement('iframe');
                    iframe.className = 'w-100 border-0';
                    iframe.style.height = '68vh';
                    iframe.style.minHeight = '480px';
                    iframe.style.borderRadius = '8px';
                    iframe.title = 'Vista previa de ' + file.name;

                    preview.replaceChildren(iframe);

                    const doc = iframe.contentDocument || iframe.contentWindow.document;
                    doc.open();
                    doc.write('<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Vista previa</title><style>' +
                        'html, body { margin: 0; padding: 0; width: 100%; min-height: 100%; background-color: #525659; overflow-x: auto; overflow-y: auto; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }' +
                        'body { display: flex; flex-direction: column; align-items: center; padding: 24px 16px; box-sizing: border-box; }' +
                        '#docx-render-target { display: flex; flex-direction: column; align-items: center; width: 100%; }' +
                        '.docx-wrapper { background: transparent !important; padding: 0 !important; display: flex; flex-direction: column; align-items: center; gap: 20px; width: 100%; }' +
                        '.docx-wrapper > section.docx { background: #ffffff !important; box-shadow: 0 4px 18px rgba(0,0,0,0.35) !important; margin-bottom: 0 !important; box-sizing: border-box; }' +
                        '</style></head><body><div id="docx-render-target"></div></body></html>');
                    doc.close();

                    const renderTarget = doc.getElementById('docx-render-target');
                    const styleTarget = doc.head;

                    await window.docx.renderAsync(arrayBuffer, renderTarget, styleTarget, {
                        className: 'docx',
                        inWrapper: true,
                        ignoreWidth: false,
                        ignoreHeight: false,
                        ignoreFonts: false,
                        breakPages: true,
                        ignoreLastRenderedPageBreak: false,
                        experimental: true, // Soporte de drawings, VML y formas avanzadas
                        renderDrawings: true, // Elementos de dibujado y formas
                        trimXmlDeclaration: true,
                        renderHeaders: true, // Renderizado fiel de logotipos y encabezados
                        renderFooters: true, // Renderizado fiel de pie de página
                        renderFootnotes: true,
                        renderEndnotes: true,
                        useBase64URL: true, // Base64 URLs para imágenes y dibujos incrustados
                        renderChanges: false,
                        renderComments: false,
                        renderAltChunks: true,
                        debug: false
                    });

                    if (selectedFiles[activeFileIndex] !== item) {
                        return;
                    }

                    confirmButton.disabled = false;
                    return;
                } catch (error) {
                    console.error('Error en vista previa docx:', error);
                    if (selectedFiles[activeFileIndex] === item) {
                        preview.replaceChildren();
                        const alertBox = document.createElement('div');
                        alertBox.className = 'alert alert-warning m-3';
                        alertBox.role = 'alert';
                        alertBox.innerHTML = '<h6 class="alert-heading fw-bold mb-1">Aviso de previsualización</h6><p class="mb-0">No fue posible generar la vista previa fiel de este documento Word (puede estar protegido o dañado). Puedes confirmar la subida para que el archivo se guarde intacto en su formato original en el servidor.</p>';
                        preview.appendChild(alertBox);
                        confirmButton.disabled = false;
                    }
                    return;
                }
            }

            if (extension === 'doc') {
                preview.replaceChildren();
                const infoBox = document.createElement('div');
                infoBox.className = 'p-4 text-center text-muted';
                infoBox.innerHTML = '<div class="mb-2"><svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="bi bi-file-earmark-word text-primary" viewBox="0 0 16 16"><path d="M5.485 6.879a.5.5 0 1 0-.97.242l1.5 6a.5.5 0 0 0 .967.01L8 9.402l1.018 3.73a.5.5 0 0 0 .967-.01l1.5-6a.5.5 0 0 0-.97-.242l-1.036 4.144-.997-3.655a.5.5 0 0 0-.964 0l-.997 3.655L5.485 6.88z"/><path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/></svg></div><p class="mb-1 fw-semibold">Documento Word (.doc)</p><p class="small mb-0">La previsualización interactiva con fidelidad visual está disponible para documentos modernos (.docx). Este archivo se conservará y subirá intacto en su formato original.</p>';
                preview.appendChild(infoBox);
                confirmButton.disabled = false;
                return;
            }

            setPreviewMessage('El formato seleccionado no tiene una vista previa directa en este navegador. El archivo se conservará original y se validará en el servidor antes de guardarlo.');
            confirmButton.disabled = false;
        };

        const renderFileList = function () {
            fileList.replaceChildren();
            selectedFiles.forEach(function (item, index) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action text-break' + (index === activeFileIndex ? ' active' : '');
                button.dataset.fileIndex = String(index);
                button.textContent = item.file.name + ' (' + formatSize(item.file.size) + ')';
                fileList.appendChild(button);
            });
        };

        const openPreview = function () {
            selectedFiles = allSelectedFiles();
            if (!selectedFiles.length) {
                setStatus('Selecciona uno o más archivos para revisarlos antes de subirlos.');
                return;
            }

            const validationError = validateFiles(selectedFiles);
            if (validationError) {
                inputs.forEach(function (input) {
                    input.value = '';
                });
                releaseObjectUrls();
                selectedFiles = [];
                showError(validationError);
                setStatus('La selección se descartó. Corrige el archivo e inténtalo de nuevo.');
                return;
            }

            clearError();
            activeFileIndex = 0;
            renderFileList();
            setStatus(selectedFiles.length + ' archivo(s) seleccionado(s). Confirma la subida desde la ventana de previsualización.');
            modal.show();
            renderPreview(selectedFiles[0], 0);
        };

        inputs.forEach(function (input) {
            input.addEventListener('change', function () {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                openPreview();
            });
        });

        fileList.addEventListener('click', function (event) {
            const button = event.target.closest('[data-file-index]');
            if (!button || !fileList.contains(button)) {
                return;
            }
            const index = Number(button.dataset.fileIndex);
            if (!Number.isInteger(index) || !selectedFiles[index]) {
                return;
            }
            renderFileList();
            renderPreview(selectedFiles[index], index);
        });

        form.addEventListener('submit', function (event) {
            if (!confirmedSubmission) {
                event.preventDefault();
                openPreview();
                return;
            }
            confirmedSubmission = false;
            confirmButton.disabled = true;
            confirmButton.textContent = 'Subiendo…';
        });

        const submitConfirmedForm = function () {
            confirmedSubmission = true;
            modal.hide();
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
                return;
            }
            form.submit();
        };

        confirmButton.addEventListener('click', function () {
            const files = allSelectedFiles();
            const validationError = validateFiles(files);
            if (!files.length || validationError) {
                showError(validationError || 'Selecciona al menos un archivo antes de confirmar.');
                modal.hide();
                return;
            }
            submitConfirmedForm();
        });

        modalElement.addEventListener('hidden.bs.modal', function () {
            if (confirmedSubmission) {
                return;
            }
            inputs.forEach(function (input) {
                input.value = '';
            });
            selectedFiles = [];
            fileList.replaceChildren();
            preview.replaceChildren();
            fileName.textContent = '';
            fileType.textContent = '';
            fileSize.textContent = '';
            setStatus('Selección cancelada. No se envió ningún archivo al servidor.');
        });
    });
}());
