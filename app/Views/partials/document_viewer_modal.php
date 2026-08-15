<?php

declare(strict_types=1) ?>
<!-- Document View Modal -->
<div class="modal fade" id="viewDocumentModal" tabindex="-1" aria-labelledby="viewDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-light bg-light bg-opacity-50 px-4 py-3">
                <h5 class="modal-title fw-bold text-dark text-truncate max-w-80" id="viewDocumentModalLabel">Document Preview</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-25 d-flex justify-content-center align-items-center position-relative min-h-400">
                <div id="modalLoadingSpinner" class="spinner-border text-danger" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <iframe id="modalPdfViewer" class="w-100 border-0 rounded-3 d-none animate__animated animate__fadeIn" style="height: 60vh;" sandbox="allow-same-origin" src=""></iframe>
                <img id="modalImageViewer" class="img-fluid rounded-3 shadow-sm d-none animate__animated animate__fadeIn" src="" alt="Document Preview" style="max-height: 60vh; object-fit: contain;">
                <div id="modalErrorState" class="text-center p-4 d-none">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-1 mb-3"></i>
                    <h6 class="fw-bold text-dark">Unable to load preview</h6>
                    <p class="text-secondary small mb-0">This document format is not supported for inline viewing.</p>
                </div>
            </div>
            <div class="modal-footer border-light px-4 py-3">
                <button type="button" class="btn btn-light border-light-subtle fw-semibold px-4" data-bs-dismiss="modal">Close</button>
                <a id="modalDownloadButton" href="" class="btn btn-danger fw-bold shadow-sm px-4">
                    <i class="fa-solid fa-download me-1"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>
