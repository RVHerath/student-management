
document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // GET ANALYTICS DATA
    // ========================================

    const analyticsElement = document.getElementById('studentHubAnalytics');
    const analytics = analyticsElement
        ? JSON.parse(analyticsElement.textContent)
        : null;

    // Stop if data or Chart.js is unavailable
    if (!analytics || typeof Chart === 'undefined') {
        console.error('StudentHub Analytics: Data or Chart.js not found.');
        return;
    }


    // ========================================
    // STORE CHART INSTANCES
    // ========================================

    const charts = [];


    // ========================================
    // GET THEME COLORS
    // ========================================

    function getThemeColors() {

        const styles = getComputedStyle(document.body);

        return {
            text: styles.getPropertyValue('--text-muted').trim() || '#8aa6a2',
            grid: styles.getPropertyValue('--border-color').trim() || '#234440',
            tooltip: styles.getPropertyValue('--panel-bg').trim() || '#11211f'
        };

    }


    // ========================================
    // COMMON CHART OPTIONS
    // ========================================

    function getCommonOptions() {

        const colors = getThemeColors();

        return {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {

                legend: {
                    position: 'bottom',

                    labels: {
                        color: colors.text,
                        padding: 18,
                        usePointStyle: true
                    }
                },

                tooltip: {
                    backgroundColor: colors.tooltip,
                    titleColor: colors.text,
                    bodyColor: colors.text,
                    borderColor: colors.grid,
                    borderWidth: 1,
                    padding: 12
                }

            }
        };

    }


    // ========================================
    // MONTHLY REGISTRATION LINE CHART
    // ========================================

    const monthlyCanvas = document.getElementById(
        'monthlyRegistrationChart'
    );

    if (monthlyCanvas) {

        const monthlyChart = new Chart(monthlyCanvas, {

            type: 'line',

            data: {

                labels: analytics.registrationMonths || [],

                datasets: [{

                    label: 'New Students',

                    data: analytics.registrationTotals || [],

                    borderColor: '#0d9488',
                    backgroundColor: 'rgba(13, 148, 136, 0.15)',

                    borderWidth: 3,

                    fill: true,

                    tension: 0.4,

                    pointRadius: 5,
                    pointHoverRadius: 7,

                    pointBackgroundColor: '#0d9488',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2

                }]

            },

            options: {

                ...getCommonOptions(),

                scales: {

                    x: {
                        ticks: {
                            color: getThemeColors().text
                        },

                        grid: {
                            color: getThemeColors().grid
                        }
                    },

                    y: {
                        beginAtZero: true,

                        ticks: {
                            color: getThemeColors().text,
                            precision: 0
                        },

                        grid: {
                            color: getThemeColors().grid
                        }
                    }

                }

            }

        });

        charts.push(monthlyChart);

    }


    // ========================================
    // GENDER DISTRIBUTION DOUGHNUT CHART
    // ========================================

    const genderCanvas = document.getElementById('genderChart');

    if (genderCanvas) {

        const genderChart = new Chart(genderCanvas, {

            type: 'doughnut',

            data: {

                labels: ['Male', 'Female'],

                datasets: [{

                    data: [
                        analytics.maleStudents || 0,
                        analytics.femaleStudents || 0
                    ],

                    backgroundColor: [
                        '#3b82f6',
                        '#ec4899'
                    ],

                    borderWidth: 0,
                    hoverOffset: 8

                }]

            },

            options: {

                ...getCommonOptions(),

                cutout: '65%'

            }

        });

        charts.push(genderChart);

    }


    // ========================================
    // STUDENT ACADEMIC STATUS CHART
    // ========================================

    const studentStatusCanvas = document.getElementById(
        'studentStatusChart'
    );

    if (studentStatusCanvas) {

        const studentStatusChart = new Chart(studentStatusCanvas, {

            type: 'doughnut',

            data: {

                labels: analytics.studentStatusLabels || [],

                datasets: [{

                    label: 'Students',

                    data: analytics.studentStatusTotals || [],

                    backgroundColor: [
                        '#10b981',
                        '#3b82f6',
                        '#f59e0b',
                        '#ef4444',
                        '#8b5cf6'
                    ],

                    borderWidth: 0,
                    hoverOffset: 8

                }]

            },

            options: {

                ...getCommonOptions(),

                cutout: '65%'

            }

        });

        charts.push(studentStatusChart);

    }


    // ========================================
    // USER ACCOUNT STATUS CHART
    // ========================================

    const accountStatusCanvas = document.getElementById(
        'accountStatusChart'
    );

    if (accountStatusCanvas) {

        const accountStatusChart = new Chart(accountStatusCanvas, {

            type: 'doughnut',

            data: {

                labels: analytics.accountStatusLabels || [],

                datasets: [{

                    label: 'User Accounts',

                    data: analytics.accountStatusTotals || [],

                    backgroundColor: [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#3b82f6'
                    ],

                    borderWidth: 0,
                    hoverOffset: 8

                }]

            },

            options: {

                ...getCommonOptions(),

                cutout: '65%'

            }

        });

        charts.push(accountStatusChart);

    }


    // ========================================
    // UPDATE CHART COLORS WHEN THEME CHANGES
    // ========================================

    function updateChartThemes() {

        const colors = getThemeColors();

        charts.forEach(function (chart) {

            // Update legend colors
            chart.options.plugins.legend.labels.color = colors.text;

            // Update tooltip colors
            chart.options.plugins.tooltip.backgroundColor = colors.tooltip;
            chart.options.plugins.tooltip.titleColor = colors.text;
            chart.options.plugins.tooltip.bodyColor = colors.text;
            chart.options.plugins.tooltip.borderColor = colors.grid;

            // Update axis colors
            if (chart.options.scales) {

                Object.values(chart.options.scales).forEach(function (scale) {

                    scale.ticks.color = colors.text;
                    scale.grid.color = colors.grid;

                });

            }

            chart.update();

        });

    }


    // ========================================
    // LISTEN FOR THEME CHANGE EVENT
    // ========================================

    document.addEventListener(
        'studenthub:theme-changed',
        function () {

            updateChartThemes();

        }
    );

});
