import '@fortawesome/fontawesome-free/css/all.min.css';
import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.Alpine = Alpine;
window.Swal = Swal;
window.withModalButtonLoading = async (label, action) => {
    const button = Swal.getConfirmButton();

    if (!button) {
        return action();
    }

    Swal.getPopup()?.querySelector('.swal2-loader')?.remove();

    const spinner = document.createElement('i');
    spinner.className = 'fa-solid fa-spinner animate-spin';
    spinner.setAttribute('aria-hidden', 'true');

    const status = document.createElement('span');
    status.textContent = label;

    button.replaceChildren(spinner, status);
    button.style.display = 'inline-flex';
    button.style.alignItems = 'center';
    button.style.justifyContent = 'center';
    button.style.gap = '0.5rem';
    button.setAttribute('aria-busy', 'true');

    try {
        return await action();
    } finally {
        button.removeAttribute('aria-busy');
    }
};

Alpine.start();

const examActivityCanvas = document.querySelector('[data-exam-activity-chart]');

if (examActivityCanvas) {
    const initializeExamActivityChart = async () => {
        const { default: Chart } = await import('chart.js/auto');
        const chartConfig = examActivityCanvas.chartConfig;

        if (!chartConfig) {
            throw new Error('Dashboard exam activity chart configuration is missing.');
        }

        new Chart(examActivityCanvas, chartConfig);
    };

    initializeExamActivityChart();
}
