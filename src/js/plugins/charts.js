import Chart from 'chart.js/auto';

// Expose Chart to the window for manual creations if needed
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', function() {
    // ----------------------------------------------------
    // DECLARATIVE JSON-DRIVEN CHART ENGINE
    // ----------------------------------------------------
    document.querySelectorAll('canvas[data-chart]').forEach(canvas => {
        try {
            const config = JSON.parse(canvas.getAttribute('data-chart'));
            const ctx = canvas.getContext('2d');

            // Smart gradient generator helper
            if (config.data && config.data.datasets) {
                config.data.datasets.forEach(dataset => {
                    if (typeof dataset.backgroundColor === 'string' && dataset.backgroundColor.startsWith('gradient:')) {
                        const [, colorName] = dataset.backgroundColor.split(':');
                        
                        // Create a smooth vertical linear gradient
                        const height = canvas.height || 210;
                        const gradient = ctx.createLinearGradient(0, 0, 0, height);
                        
                        if (colorName === 'danger') {
                            gradient.addColorStop(0, 'rgba(220, 53, 69, 0.2)');
                            gradient.addColorStop(1, 'rgba(220, 53, 69, 0)');
                        } else if (colorName === 'primary') {
                            gradient.addColorStop(0, 'rgba(179, 0, 30, 0.2)');
                            gradient.addColorStop(1, 'rgba(179, 0, 30, 0)');
                        }
                        
                        dataset.backgroundColor = gradient;
                    }
                });
            }

            new Chart(canvas, config);
        } catch (e) {
            console.error("Failed to parse or initialize declarative chart:", e, canvas);
        }
    });
});
