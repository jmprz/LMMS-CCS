(function (root) {
    'use strict';

    function configurations(data) {
        const keys = ['at_risk', 'not_at_risk', 'insufficient_data', 'not_evaluated', 'coverage'];
        if (!data || !Array.isArray(data.labels) || !data.labels.every(x => typeof x === 'string') ||
            !keys.every(key => Array.isArray(data[key]) && data[key].length === data.labels.length &&
                data[key].every(x => typeof x === 'number' && Number.isFinite(x) && x >= 0))) {
            throw new Error('Invalid monitoring chart data');
        }
        return [
            {type: 'bar', data: {labels: data.labels, datasets: [
                {label: 'At-Risk', data: data.at_risk, backgroundColor: '#ef4444'},
                {label: 'Not At-Risk', data: data.not_at_risk, backgroundColor: '#10b981'},
                {label: 'Insufficient Data', data: data.insufficient_data, backgroundColor: '#fbbf24'},
                {label: 'Not Yet Evaluated', data: data.not_evaluated, backgroundColor: '#d1d5db'}
            ]}, options: {responsive: true, maintainAspectRatio: false, indexAxis: 'y',
                scales: {x: {stacked: true, beginAtZero: true, ticks: {precision: 0}, title: {display: true, text: 'Enrolled students'}}, y: {stacked: true}},
                plugins: {legend: {position: 'bottom'}}}},
            {type: 'bar', data: {labels: data.labels, datasets: [
                {label: 'Evaluated (% of enrolled)', data: data.coverage, backgroundColor: '#6b7280'}
            ]}, options: {responsive: true, maintainAspectRatio: false, indexAxis: 'y',
                scales: {x: {beginAtZero: true, max: 100, title: {display: true, text: 'Coverage (%)'}}},
                plugins: {legend: {position: 'bottom'}}}}
        ];
    }

    function mount(document, Chart) {
        const source = document.getElementById('risk-dashboard-data');
        if (!source || typeof Chart !== 'function') return [];
        const instances = [];
        try {
            const configs = configurations(JSON.parse(source.textContent));
            ['risk-status-chart', 'risk-coverage-chart'].forEach((id, index) => {
                const canvas = document.getElementById(id);
                if (canvas) instances.push(new Chart(canvas, configs[index]));
            });
        } catch (_) {
            instances.forEach(chart => chart.destroy());
            return []; // Counts and coverage remain accessible in server-rendered class cards.
        }
        return instances;
    }

    root.LMMSRiskMonitoringCharts = {configurations, mount};
    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => mount(document, root.Chart));
        } else {
            mount(document, root.Chart);
        }
    }
})(globalThis);
