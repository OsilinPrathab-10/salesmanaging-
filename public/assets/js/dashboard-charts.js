// Dashboard Charts JavaScript
// Manages: Lead Inflow (line), Lead Source (doughnut), Status Bar, Status Donut

let leadInflowChart, leadSourceChart, statusBarChart, statusDonutChart;

/* ══════════════════════════════════════════
   LEAD INFLOW TREND  (Line Chart)
══════════════════════════════════════════ */
function loadLeadInflowTrend() {
    $.ajax({
        url: '/admin/dashboard/lead-inflow-trend',
        method: 'GET',
        data: { days: 30 },
        success: function (response) {
            if (response.success) renderLeadInflowChart(response.data);
        },
        error: function (xhr, status, error) {
            console.error('Error loading lead inflow trend:', error);
        }
    });
}

function renderLeadInflowChart(data) {
    const ctx = document.getElementById('leadInflowChart');
    if (leadInflowChart) leadInflowChart.destroy();

    leadInflowChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Leads',
                data: data.values,
                borderColor: '#176446',
                backgroundColor: 'rgba(23,100,70,0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#176446',
                pointRadius: 3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });
}

/* ══════════════════════════════════════════
   LEAD SOURCE DISTRIBUTION  (Doughnut)
══════════════════════════════════════════ */
function loadLeadSourceDistribution() {
    $.ajax({
        url: '/admin/dashboard/lead-source-distribution',
        method: 'GET',
        success: function (response) {
            if (response.success) renderLeadSourceChart(response.data);
        },
        error: function (xhr, status, error) {
            console.error('Error loading lead source distribution:', error);
        }
    });
}

function renderLeadSourceChart(data) {
    const ctx = document.getElementById('leadSourceChart');
    if (leadSourceChart) leadSourceChart.destroy();

    const palette = ['#176446', '#c5912d', '#428f91', '#70864b', '#8d70a5', '#bf694c', '#4e769f', '#b44150'];

    leadSourceChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.labels.map(l => l ? l.charAt(0).toUpperCase() + l.slice(1) : 'Unknown'),
            datasets: [{
                data: data.values,
                backgroundColor: palette,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            const pct   = ((ctx.parsed / total) * 100).toFixed(1);
                            return `${ctx.label}: ${ctx.parsed} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });
}

/* ══════════════════════════════════════════
   STATUS BAR CHART  (Horizontal Bar)
══════════════════════════════════════════ */
function renderStatusBarChart(labels, counts, bgColors, borderColors) {
    const ctx = document.getElementById('statusBarChartCanvas');
    if (!ctx) return;

    if (statusBarChart) statusBarChart.destroy();

    // Hide loading spinner
    $('#statusBarChartLoading').hide();

    statusBarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Leads',
                data: counts,
                backgroundColor: bgColors,
                borderColor: borderColors,
                borderWidth: 1.5,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            indexAxis: 'y',            // Horizontal bars
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            return ` ${ctx.parsed.x} Lead${ctx.parsed.x !== 1 ? 's' : ''}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { precision: 0, font: { size: 11 } },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                },
                y: {
                    ticks: { font: { size: 11 } },
                    grid: { display: false }
                }
            }
        }
    });
}

/* ══════════════════════════════════════════
   STATUS DONUT CHART
══════════════════════════════════════════ */
function renderStatusDonutChart(labels, counts, bgColors) {
    const ctx = document.getElementById('statusDonutChart');
    if (!ctx) return;

    if (statusDonutChart) statusDonutChart.destroy();

    // Hide loading spinner
    $('#statusDonutLoading').hide();

    statusDonutChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: counts,
                backgroundColor: bgColors,
                borderWidth: 2,
                borderColor: '#fff',
                hoverOffset: 8,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutout: '62%',
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        font: { size: 11 },
                        boxWidth: 12,
                        padding: 10,
                        usePointStyle: true,
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            const pct   = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                            return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });
}
