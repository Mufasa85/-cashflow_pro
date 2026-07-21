// ==========================
// Chart Manager - Version compatible Chart.js v4+
// ==========================
document.addEventListener('DOMContentLoaded', () => {

    // Vérifier si Chart.js est bien chargé
    if (typeof Chart === "undefined") {
        console.error("Chart.js n'est pas chargé !");
        return;
    }

    // Vérifier les données globales
    if (typeof window.chartData === "undefined") {
        console.error("window.chartData n'est pas défini !");
        return;
    }

    console.log("✅ Initialisation des graphiques avec Chart.js v4");

    // ==========================
    // 🎨 Palette de couleurs
    // ==========================
    const colors = {
        primary: '#00FFD5FF',
        success: '#64D47EFF',
        danger: '#dc3545',
        warning: '#ffc107',
        info: '#17a2b8',
        secondary: '#6c757d'
    };

    // ==========================
    // 🧩 Fonction générique de création de graphique
    // ==========================
    function createChart(id, config) {
        const canvas = document.getElementById(id);
        if (!canvas) {
            console.warn(`⚠️ Élément #${id} non trouvé`);
            return;
        }

        if (canvas.offsetWidth === 0 || canvas.offsetHeight === 0) {
            console.warn(`⚠️ Canvas #${id} sans dimensions valides, graphique ignoré`);
            return;
        }

        try {
            new Chart(canvas, config);
            console.log(`📊 Graphique "${id}" créé`);
        } catch (err) {
            console.error(`❌ Erreur lors de la création du graphique "${id}":`, err);
        }
    }

    // ==========================
    // 1️⃣ Transactions du jour
    // ==========================
    if (Array.isArray(window.chartData.transactionsJour) && window.chartData.transactionsJour.length > 0) {
        const data = window.chartData.transactionsJour;
        const labels = data.map(i => i.personne_name);
        const depots = data.map(i => parseFloat(i.depot));
        const retraits = data.map(i => parseFloat(i.retrait));

        createChart('transactionsJourChart', {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Dépôts', data: depots, backgroundColor: colors.success, borderColor: colors.success, borderWidth: 1 },
                    { label: 'Retraits', data: retraits, backgroundColor: colors.danger, borderColor: colors.danger, borderWidth: 1 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    title: { display: true, text: 'Transactions du jour' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: v => v.toLocaleString() + ' fc' }
                    }
                }
            }
        });
    }

    // ==========================
    // 2️⃣ Top 5 personnes du mois
    // ==========================
    if (Array.isArray(window.chartData.topPersonnesMois) && window.chartData.topPersonnesMois.length > 0) {
        const data = window.chartData.topPersonnesMois;
        const labels = data.map(i => i.name);
        const values = data.map(i => parseInt(i.nb_transactions));

        createChart('topPersonnesChart', {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Nombre de transactions',
                    data: values,
                    backgroundColor: colors.primary,
                    borderColor: colors.primary,
                    borderWidth: 1
                }]
            },
            options: {
                indexAxis: 'y', 
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Top 10 personnes (ce mois)' }
                },
                scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    // ==========================
    // 3️⃣ Évolution des 7 derniers jours
    // ==========================
    if (Array.isArray(window.chartData.evolution7Jours) && window.chartData.evolution7Jours.length > 0) {
        const data = window.chartData.evolution7Jours;
        const labels = data.map(i => new Date(i.jour).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric' }));
        const entrees = data.map(i => parseFloat(i.total_entrees));
        const sorties = data.map(i => parseFloat(i.total_sorties));

        // Barres
        createChart('evolution7JoursChart', {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Entrées', data: entrees, backgroundColor: colors.success },
                    { label: 'Sorties', data: sorties, backgroundColor: colors.danger }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' }, title: { display: true, text: 'Évolution des 7 derniers jours' } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() + ' fc' } } }
            }
        });

        // Lignes
        createChart('evolution7JoursChartRapports', {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Entrées', data: entrees, borderColor: colors.success, backgroundColor: 'rgba(40,167,69,0.1)', tension: 0.4, fill: true },
                    { label: 'Sorties', data: sorties, borderColor: colors.danger, backgroundColor: 'rgba(220,53,69,0.1)', tension: 0.4, fill: true }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' }, title: { display: true, text: 'Évolution des 7 derniers jours' } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() + ' fc' } } }
            }
        });
    }

    // ==========================
    // 4️⃣ Répartition par type de transaction
    // ==========================
    if (Array.isArray(window.chartData.repartitionType) && window.chartData.repartitionType.length > 0) {
        const data = window.chartData.repartitionType;
        const labels = data.map(i => i.type);
        const values = data.map(i => parseInt(i.nb_transactions));

        ['repartitionTypeChart', 'repartitionTypeChartRapports'].forEach((id, i) => {
            createChart(id, {
                type: i === 0 ? 'doughnut' : 'pie',
                data: {
                    labels,
                    datasets: [{ data: values, backgroundColor: [colors.success, colors.danger], borderWidth: 1 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Répartition par type' } }
                }
            });
        });
    }

    // ==========================
    // 5️⃣ Transactions mensuelles
    // ==========================
    if (Array.isArray(window.chartData.monthlyData) && window.chartData.monthlyData.length > 0) {
        const data = window.chartData.monthlyData;
        const labels = data.map(i => i.month);
        const entrees = data.map(i => parseFloat(i.entrees));
        const sorties = data.map(i => parseFloat(i.sorties));

        // Barres
        createChart('monthlyChart', {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Entrées', data: entrees, backgroundColor: colors.success },
                    { label: 'Sorties', data: sorties, backgroundColor: colors.danger }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' }, title: { display: true, text: 'Transactions mensuelles' } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() + ' fc' } } }
            }
        });

        // Lignes
        createChart('monthlyChartRapports', {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Entrées', data: entrees, borderColor: colors.success, backgroundColor: 'rgba(40,167,69,0.1)', tension: 0.4, fill: true },
                    { label: 'Sorties', data: sorties, borderColor: colors.danger, backgroundColor: 'rgba(220,53,69,0.1)', tension: 0.4, fill: true }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' }, title: { display: true, text: 'Performance mensuelle' } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() + ' fc' } } }
            }
        });
    }

    console.log("🎯 Tous les graphiques ont été initialisés avec succès.");
});
