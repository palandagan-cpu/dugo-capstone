// Custom Admin scripts go here
document.addEventListener('DOMContentLoaded', function() {
    // General admin functionality (non-chart related)
    const hash = window.location.hash;
    if (hash) {
        const tabTrigger = document.querySelector(`[data-bs-toggle="pill"][data-bs-target="${hash}"], [data-bs-toggle="tab"][data-bs-target="${hash}"]`);
        if (tabTrigger && window.bootstrap) {
            window.bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
        }
    }

    document.querySelectorAll('[data-bs-toggle="pill"], [data-bs-toggle="tab"]').forEach(function (trigger) {
        trigger.addEventListener('shown.bs.tab', function (event) {
            const target = event.target.getAttribute('data-bs-target');
            if (target) {
                history.replaceState(null, '', target);
            }
        });
    });

    // Donations Page Specific Functionality
    const recordForms = document.querySelectorAll('[data-donor-mode-form]');
    if (recordForms.length > 0) {
        recordForms.forEach((form) => {
            const syncDonorPanels = () => {
                const selectedMode = form.querySelector('input[name="donor_mode"]:checked')?.value || 'existing';

                form.querySelectorAll('[data-donor-mode-panel]').forEach((panel) => {
                    const isActive = panel.dataset.donorModePanel === selectedMode;
                    panel.classList.toggle('d-none', !isActive);
                    panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');

                    panel.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !isActive;
                        field.required = isActive && field.dataset.requiredWhenActive === 'true';
                    });
                });
            };

            const syncSourceTypes = () => {
                const sourceType = form.querySelector('input[name="source_type"]:checked')?.value || 'walk_in';
                const isManual = sourceType === 'manual';

                form.querySelectorAll('[data-source-type-panel="manual"]').forEach((panel) => {
                    panel.classList.toggle('d-none', !isManual);
                    panel.setAttribute('aria-hidden', isManual ? 'false' : 'true');

                    panel.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !isManual;
                        if (field.name === 'donation_date') {
                            field.required = isManual;
                        }
                    });
                });

                const remarksLabel = form.querySelector('.remarks-label');
                const remarksInput = form.querySelector('input[name="remarks"]');
                const submitBtn = form.querySelector('.submit-btn');

                if (remarksLabel && remarksInput) {
                    if (isManual) {
                        remarksLabel.replaceChildren(
                            document.createTextNode('Remarks '),
                            Object.assign(document.createElement('span'), { className: 'text-danger', textContent: '*' }),
                        );
                        remarksInput.required = true;
                        remarksInput.placeholder = 'Source document, reason, or batch note (required)';
                    } else {
                        remarksLabel.textContent = 'Remarks';
                        remarksInput.required = false;
                        remarksInput.placeholder = 'Optional note';
                    }
                }

                if (submitBtn) {
                    submitBtn.textContent = isManual ? 'Record Manual Donation' : 'Record Walk-in Donation';
                }
            };

            form.querySelectorAll('input[name="donor_mode"]').forEach((radio) => {
                radio.addEventListener('change', syncDonorPanels);
            });

            form.querySelectorAll('input[name="source_type"]').forEach((radio) => {
                radio.addEventListener('change', syncSourceTypes);
            });

            syncDonorPanels();
            syncSourceTypes();
        });
    }

});
