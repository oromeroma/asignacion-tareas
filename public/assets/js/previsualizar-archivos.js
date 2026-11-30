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
                frame.className = 'w-100 border-0 flex-grow-1';
                frame.style.height = '68vh';
                frame.style.minHeight = '480px';
                frame.style.borderRadius = '8px';
                frame.title = 'Vista previa de ' + file.name;
                frame.src = url;
                preview.appendChild(frame);
                confirmButton.disabled = false;
                return;
            }

            if (extension === 'docx') {
                const loadingDiv = document.createElement('div');
                loadingDiv.className = 'd-flex flex-column align-items-center justify-content-center p-5 text-muted';
                loadingDiv.innerHTML = '<div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"><span class="visually-hidden">Cargando...</span></div>' +
                    '<div class="fs-5 fw-semibold text-dark">Generando vista previa de alta fidelidad...</div>' +
                    '<div class="small text-secondary mt-2 text-center" style="max-width: 440px;">Procesando documento a PDF temporal en el servidor para garantizar fidelidad al 100% (logos en encabezados, formas flotantes y tablas completas).</div>';
                preview.replaceChildren(loadingDiv);

                // Flujo definitivo de fidelidad 100%: Conversión en servidor a PDF temporal
                try {
                    const formData = new FormData();
                    formData.append('archivo_docx', file);

                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 35000);

                    const resp = await fetch('index.php?controlador=Archivo&accion=previsualizarTemporalDocx', {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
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
                        objectUrls.set('docx_pdf_' + file.name + '_' + file.size, pdfUrl);

                        const frame = document.createElement('iframe');
                        frame.className = 'w-100 border-0 flex-grow-1';
                        frame.style.height = '68vh';
                        frame.style.minHeight = '480px';
                        frame.style.borderRadius = '8px';
                        frame.title = 'Vista previa fiel de ' + file.name;
                        frame.src = pdfUrl;

                        preview.replaceChildren(frame);
                        confirmButton.disabled = false;
                        return;
                    }
                } catch (backendError) {
                    console.warn('Conversión en servidor no completada:', backendError.message);
                }

                if (selectedFiles[activeFileIndex] !== item) {
                    return;
                }

                // Fallback amigable si el archivo no se pudo convertir
                preview.replaceChildren();
                const alertBox = document.createElement('div');
                alertBox.className = 'alert alert-info m-3 p-4 text-center';
                alertBox.role = 'alert';
                alertBox.innerHTML = '<div class="mb-2"><svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="currentColor" class="bi bi-file-earmark-word text-primary" viewBox="0 0 16 16"><path d="M5.485 6.879a.5.5 0 1 0-.97.242l1.5 6a.5.5 0 0 0 .967.01L8 9.402l1.018 3.73a.5.5 0 0 0 .967-.01l1.5-6a.5.5 0 0 0-.97-.242l-1.036 4.144-.997-3.655a.5.5 0 0 0-.964 0l-.997 3.655L5.485 6.88z"/><path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/></svg></div>' +
                    '<h6 class="alert-heading fw-bold mb-1">Documento Word (.docx)</h6>' +
                    '<p class="mb-0 text-muted">Este archivo se conservará y subirá intacto en su formato original al servidor. Puedes confirmar la subida para registrarlo en la tarea.</p>';
                preview.appendChild(alertBox);
                confirmButton.disabled = false;
                return;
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
            if (form.id === 'formCrearTarea' || form.id === 'formEditarTarea') {
                return;
            }
            const files = allSelectedFiles();
            if (!files.length) {
                return;
            }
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
            if (form.id === 'formCrearTarea' || form.id === 'formEditarTarea') {
                setStatus(selectedFiles.length + ' archivo(s) listo(s) para adjuntar al guardar la tarea.');
                return;
            }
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
