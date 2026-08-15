import QRCode from 'qrcode';

/**
 * Donor profile page interactions.
 */
document.addEventListener('DOMContentLoaded', function() {
    const qrCanvas = document.getElementById('donorQrCanvas');
    const downloadButton = document.getElementById('downloadDonorQr');

    if (qrCanvas) {
        const token = qrCanvas.getAttribute('data-qr-token') || '';

        if (token) {
            QRCode.toCanvas(qrCanvas, token, {
                width: 180,
                margin: 1,
                color: {
                    dark: '#dc3545',
                    light: '#ffffff',
                },
            });
        }
    }

    downloadButton?.addEventListener('click', () => {
        if (!qrCanvas) {
            return;
        }

        const downloadName = qrCanvas.getAttribute('data-download-name') || 'donor-qr.png';
        const link = document.createElement('a');
        link.href = qrCanvas.toDataURL('image/png');
        link.download = downloadName;
        link.click();
    });

    document.querySelectorAll('[data-document-file-input]').forEach(input => {
        input.addEventListener('change', () => {
            const card = input.closest('[data-document-upload-card]');
            const fileLabel = card?.querySelector('[data-document-file-label]');
            const buttonLabel = card?.querySelector('[data-document-button-label]');
            const file = input.files?.[0];

            if (!card || !fileLabel || !buttonLabel) {
                return;
            }

            if (!file) {
                card.classList.remove('border-success', 'bg-success-subtle');
                buttonLabel.textContent = 'Choose file';
                return;
            }

            card.classList.add('border-success', 'bg-success-subtle');
            fileLabel.textContent = `${file.name} (${formatFileSize(file.size)})`;
            fileLabel.classList.remove('text-muted');
            fileLabel.classList.add('text-success', 'fw-semibold');
            buttonLabel.textContent = 'Change file';
        });
    });

    // Modal document preview
    const viewModalEl = document.getElementById('viewDocumentModal');
    if (viewModalEl) {
        const modal = typeof bootstrap !== 'undefined' ? bootstrap.Modal.getOrCreateInstance(viewModalEl) : null;
        const modalTitle = document.getElementById('viewDocumentModalLabel');
        const spinner = document.getElementById('modalLoadingSpinner');
        const pdfViewer = document.getElementById('modalPdfViewer');
        const imageViewer = document.getElementById('modalImageViewer');
        const errorState = document.getElementById('modalErrorState');
        const downloadBtn = document.getElementById('modalDownloadButton');

        document.querySelectorAll('.document-view-trigger').forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                
                const url = trigger.getAttribute('data-document-url');
                const name = trigger.getAttribute('data-document-name') || 'Document Preview';
                const mime = trigger.getAttribute('data-document-mime') || '';

                let safeUrl = null;
                try {
                    const parsed = new URL(url, window.location.origin);
                    if (parsed.origin === window.location.origin
                        && (parsed.protocol === 'http:' || parsed.protocol === 'https:')
                        && !parsed.href.toLowerCase().startsWith('javascript:')) {
                        safeUrl = parsed.href;
                    }
                } catch {
                    // invalid URL
                }

                if (!safeUrl) {
                    return;
                }

                // Set title securely using textContent to prevent XSS
                if (modalTitle) {
                    modalTitle.textContent = name;
                }

                // Reset views
                spinner.classList.remove('d-none');
                pdfViewer.classList.add('d-none');
                pdfViewer.src = '';
                imageViewer.classList.add('d-none');
                imageViewer.src = '';
                errorState.classList.add('d-none');

                if (downloadBtn) {
                    downloadBtn.href = safeUrl;
                }

                // Determine format and display appropriate preview
                const lowerMime = mime.toLowerCase();
                const isPdf = lowerMime === 'application/pdf' || name.toLowerCase().endsWith('.pdf');
                const isImage = lowerMime.startsWith('image/') || name.toLowerCase().endsWith('.png') || name.toLowerCase().endsWith('.jpg') || name.toLowerCase().endsWith('.jpeg');

                if (isPdf) {
                    pdfViewer.src = safeUrl;
                    pdfViewer.onload = () => {
                        spinner.classList.add('d-none');
                        pdfViewer.classList.remove('d-none');
                    };
                    setTimeout(() => {
                        if (pdfViewer.src === safeUrl && pdfViewer.classList.contains('d-none') && errorState.classList.contains('d-none')) {
                            spinner.classList.add('d-none');
                            pdfViewer.classList.remove('d-none');
                        }
                    }, 1500);
                } else if (isImage) {
                    imageViewer.src = safeUrl;
                    imageViewer.onload = () => {
                        spinner.classList.add('d-none');
                        imageViewer.classList.remove('d-none');
                    };
                } else {
                    spinner.classList.add('d-none');
                    errorState.classList.remove('d-none');
                    }

                if (modal) {
                    modal.show();
                }
            });
        });

        // Clean up sources on hide to free memory and stop processing
        viewModalEl.addEventListener('hidden.bs.modal', () => {
            if (pdfViewer) pdfViewer.src = '';
            if (imageViewer) imageViewer.src = '';
        });
    }
});

function formatFileSize(bytes) {
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}
