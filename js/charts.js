// Chart initialization functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize weekly chart if element exists
    const weeklyChartCanvas = document.getElementById('weeklyChart');
    if (weeklyChartCanvas) {
        const weeklyCtx = weeklyChartCanvas.getContext('2d');
        new Chart(weeklyCtx, {
            type: 'line',
            data: {
                labels: weeklyLabels || [],
                datasets: [{
                    label: 'Entrées',
                    data: weeklyEntries || [],
                    borderColor: 'hsl(142, 76%, 36%)',
                    backgroundColor: 'hsl(142, 76%, 36%, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Sorties',
                    data: weeklyExits || [],
                    borderColor: 'hsl(0, 84%, 60%)',
                    backgroundColor: 'hsl(0, 84%, 60%, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    // Initialize monthly chart if element exists
    const monthlyChartCanvas = document.getElementById('monthlyChart');
    if (monthlyChartCanvas) {
        const monthlyCtx = monthlyChartCanvas.getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyLabels || [],
                datasets: [{
                    label: 'Entrées',
                    data: monthlyEntries || [],
                    backgroundColor: 'hsl(142, 76%, 36%)',
                    borderRadius: 8
                }, {
                    label: 'Sorties',
                    data: monthlyExits || [],
                    backgroundColor: 'hsl(0, 84%, 60%)',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }
});
