/**
 * Main Application JavaScript
 * Sistem PGB Berkarya
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initFileUpload();
    initFormValidation();
    initTooltips();
    initConfirmDelete();
});

/**
 * File Upload with Preview
 */
function initFileUpload() {
    const fileWrappers = document.querySelectorAll('.file-upload-wrapper');

    fileWrappers.forEach(wrapper => {
        const input = wrapper.querySelector('input[type="file"]');
        const preview = wrapper.querySelector('.file-preview');
        const text = wrapper.querySelector('.file-upload-text');

        if (!input) return;

        // Drag and drop events
        ['dragenter', 'dragover'].forEach(eventName => {
            wrapper.addEventListener(eventName, (e) => {
                e.preventDefault();
                wrapper.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            wrapper.addEventListener(eventName, (e) => {
                e.preventDefault();
                wrapper.classList.remove('dragover');
            });
        });

        wrapper.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length) {
                input.files = files;
                updateFilePreview(input, preview, text);
            }
        });

        // Change event
        input.addEventListener('change', () => {
            updateFilePreview(input, preview, text);
        });
    });
}

function updateFilePreview(input, preview, text) {
    if (!input.files || !input.files[0]) {
        if (preview) preview.style.display = 'none';
        if (text) text.textContent = 'Klik atau seret fail ke sini';
        return;
    }

    const file = input.files[0];
    const fileName = file.name;
    const fileSize = formatFileSize(file.size);

    if (text) {
        text.innerHTML = `<i class="bi bi-file-earmark-check text-success me-2"></i>${fileName} <small class="text-muted">(${fileSize})</small>`;
    }

    if (preview) {
        preview.style.display = 'block';
        preview.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="bi bi-file-earmark-pdf text-danger me-2 fs-4"></i>
                <div>
                    <div class="fw-medium">${fileName}</div>
                    <small class="text-muted">${fileSize}</small>
                </div>
            </div>
        `;
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Form Validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');

    forms.forEach(form => {
        form.addEventListener('submit', event => {
            // Skip validation if button has formnovalidate attribute
            const submitter = event.submitter;
            if (submitter && submitter.hasAttribute('formnovalidate')) {
                return; // Allow form to submit without validation
            }

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

/**
 * Bootstrap Tooltips
 */
function initTooltips() {
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
}

/**
 * Confirm Delete
 */
function initConfirmDelete() {
    document.querySelectorAll('[data-confirm]').forEach(element => {
        element.addEventListener('click', function(e) {
            const message = this.dataset.confirm || 'Adakah anda pasti?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * AJAX Form Submit
 */
function submitForm(formId, callback) {
    const form = document.getElementById(formId);
    if (!form) return;

    const formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (callback) callback(data);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Ralat berlaku. Sila cuba lagi.');
    });
}

/**
 * Show loading spinner
 */
function showLoading(button) {
    if (!button) return;
    button.disabled = true;
    button.dataset.originalText = button.innerHTML;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
}

/**
 * Hide loading spinner
 */
function hideLoading(button) {
    if (!button) return;
    button.disabled = false;
    button.innerHTML = button.dataset.originalText || 'Hantar';
}

/**
 * Show alert message
 */
function showAlert(type, message, container = '.alert-container') {
    const alertContainer = document.querySelector(container);
    if (!alertContainer) return;

    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    alertContainer.prepend(alert);

    // Auto dismiss after 5 seconds
    setTimeout(() => {
        alert.remove();
    }, 5000);
}
