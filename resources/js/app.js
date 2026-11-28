import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;
Alpine.start();

// Raccourci Ctrl+K : focus sur la recherche globale
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        const input = document.getElementById('global-search');
        if (input) {
            e.preventDefault();
            input.focus();
        }
    }
});
