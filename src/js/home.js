document.addEventListener('DOMContentLoaded', function() {
    initScrollReveal();

    const formContainer = document.getElementById('blood-request-form-container');
    if (!formContainer) return;

    const fileInput = document.getElementById('hospitalRequestForm');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const fileNameDiv = document.getElementById('file-selected-name');
            const dropzone = document.getElementById('upload-dropzone');
            
            if (this.files && this.files[0]) {
                const file = this.files[0];
                fileNameDiv.textContent = '';
                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-file-circle-check me-1.5';
                fileNameDiv.appendChild(icon);
                fileNameDiv.appendChild(document.createTextNode(' Selected: '));
                const strong = document.createElement('strong');
                strong.textContent = file.name;
                fileNameDiv.appendChild(strong);
                fileNameDiv.appendChild(document.createTextNode(` (${(file.size / 1024 / 1024).toFixed(2)} MB)`));
                fileNameDiv.classList.remove('d-none');
                dropzone.style.borderColor = '#198754';
                dropzone.style.backgroundColor = 'rgba(25, 135, 84, 0.02)';
            } else {
                fileNameDiv.classList.add('d-none');
                dropzone.style.borderColor = '#dee2e6';
                dropzone.style.backgroundColor = 'transparent';
            }
        });
    }

    function escapeHTML(str) {
        return str.replace(/[&<>'"]/g, 
            tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            }[tag] || tag)
        );
    }

    function updateSummaryData() {
        const reqNameVal = document.getElementById('requesterName')?.value || '-';
        const reqAgeVal = document.getElementById('requesterAge')?.value;
        const reqSummary = document.getElementById('review-requester-name');
        if (reqSummary) {
            reqSummary.innerText = reqAgeVal ? `${reqNameVal} (${reqAgeVal} yrs)` : reqNameVal;
        }

        const patNameVal = document.getElementById('patientName')?.value || '-';
        const patAgeVal = document.getElementById('patientAge')?.value;
        const patSummary = document.getElementById('review-patient-name');
        if (patSummary) {
            patSummary.innerText = patAgeVal ? `${patNameVal} (${patAgeVal} yrs)` : patNameVal;
        }

        const bType = document.getElementById('bloodType')?.value || '';
        const rhGrp = document.getElementById('rhGroup')?.value === 'Negative' ? '-' : '+';
        const comp = document.getElementById('bloodComponent')?.value || '';
        const units = document.getElementById('unitsNeeded')?.value || '0';
        
        const detailsSummary = document.getElementById('review-blood-details');
        if (detailsSummary) {
            detailsSummary.innerText = `${units} unit(s) of ${bType}${rhGrp} (${comp})`;
        }

        const status = document.getElementById('patientStatus')?.value || '-';
        const statusEl = document.getElementById('review-patient-status');
        if (statusEl) {
            statusEl.innerText = status;
            statusEl.className = 'text-dark small';
            if (status === 'Critical') {
                statusEl.className = 'text-danger fw-bold small';
            } else if (status === 'Urgent') {
                statusEl.className = 'text-warning fw-bold small';
            } else if (status === 'Stable') {
                statusEl.className = 'text-success fw-bold small';
            }
        }

        const releaseMethod = document.getElementById('releaseMethod')?.value === 'delivery'
            ? 'For delivery'
            : 'Ready for pickup';
        const releaseSummary = document.getElementById('review-release-method');
        if (releaseSummary) {
            releaseSummary.innerText = releaseMethod;
        }
    }

    const syncInputs = [
        'requesterName', 'patientName', 'bloodType', 'rhGroup', 'bloodComponent', 'unitsNeeded', 'patientStatus', 'releaseMethod'
    ];
    syncInputs.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updateSummaryData);
            el.addEventListener('change', updateSummaryData);
        }
    });

    // Listen to custom stepChanged event to update summary when tabs change
    formContainer.addEventListener('stepChanged', updateSummaryData);
    
    // Initial summary rendering
    updateSummaryData();
});

function initScrollReveal() {
    const reveals = document.querySelectorAll('.scroll-reveal');

    if (reveals.length === 0) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });

    reveals.forEach(element => {
        observer.observe(element);
    });
}
