document.addEventListener('DOMContentLoaded', function() {
    const multistepForms = document.querySelectorAll('.multisteps-form-wrapper');

    multistepForms.forEach(formWrapper => {
        let currentStep = parseInt(formWrapper.getAttribute('data-initial-step')) || 1;
        const panels = formWrapper.querySelectorAll('.step-pane');
        const indicators = formWrapper.querySelectorAll('.multisteps-form__progress-btn');
        const totalSteps = panels.length;

        function isSkippedStep(stepNum) {
            const pane = formWrapper.querySelector(`#step-pane-${stepNum}`) || panels[stepNum - 1];
            const indicator = indicators[stepNum - 1];

            return pane?.dataset.skipStep === 'true' || indicator?.dataset.skipStep === 'true';
        }

        function nextStepFrom(stepNum) {
            let nextStep = stepNum + 1;

            while (nextStep <= totalSteps && isSkippedStep(nextStep)) {
                nextStep++;
            }

            return nextStep;
        }

        function previousStepFrom(stepNum) {
            let previousStep = stepNum - 1;

            while (previousStep >= 1 && isSkippedStep(previousStep)) {
                previousStep--;
            }

            return previousStep;
        }

        function showStep(stepNum) {
            panels.forEach(pane => pane.classList.add('d-none'));
            
            const targetPane = formWrapper.querySelector(`#step-pane-${stepNum}`) || panels[stepNum - 1];
            if (targetPane) {
                targetPane.classList.remove('d-none');
            }

            indicators.forEach((indicator, index) => {
                indicator.classList.remove('js-active');
                if (index + 1 <= stepNum) {
                    indicator.classList.add('js-active');
                }
            });
            window.scrollTo({ top: 0, behavior: 'smooth' });
            
            // Dispatch custom event so other scripts can hook into step changes
            formWrapper.dispatchEvent(new CustomEvent('stepChanged', { detail: { step: stepNum } }));
        }

        function validateStep(stepNum) {
            if (isSkippedStep(stepNum)) return true;

            const pane = formWrapper.querySelector(`#step-pane-${stepNum}`) || panels[stepNum - 1];
            if (!pane) return true;
            
            const inputs = pane.querySelectorAll('input, select, textarea');
            let isPaneValid = true;

            inputs.forEach(input => {
                if (!input.checkValidity()) {
                    input.classList.add('is-invalid');
                    isPaneValid = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            });

            pane.classList.add('was-validated');
            return isPaneValid;
        }

        // Attach event listeners to next buttons
        const nextBtns = formWrapper.querySelectorAll('.js-btn-next');
        nextBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const nextStep = nextStepFrom(currentStep);

                if (validateStep(currentStep) && nextStep <= totalSteps) {
                    currentStep = nextStep;
                    showStep(currentStep);
                }
            });
        });

        // Attach event listeners to prev buttons
        const prevBtns = formWrapper.querySelectorAll('.js-btn-prev');
        prevBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const previousStep = previousStepFrom(currentStep);

                if (previousStep >= 1) {
                    currentStep = previousStep;
                    showStep(currentStep);
                }
            });
        });

        // Attach event listeners to indicators
        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                const stepNum = index + 1;
                if (isSkippedStep(stepNum)) return;

                if (stepNum < currentStep) {
                    currentStep = stepNum;
                    showStep(currentStep);
                } else if (stepNum > currentStep) {
                    let canAdvance = true;
                    for (let i = currentStep; i < stepNum; i++) {
                        if (!validateStep(i)) {
                            canAdvance = false;
                            break;
                        }
                    }
                    if (canAdvance) {
                        currentStep = stepNum;
                        showStep(currentStep);
                    }
                }
            });
        });

        // Initialize state
        showStep(currentStep);
    });
});
