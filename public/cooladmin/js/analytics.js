// Draws the admin dashboard charts. The wrapper keeps these variables private.
(function () {
  'use strict';

  // Set by admin/dashboard.blade.php.
  const data = window.analyticsCharts;
  if (!data || !window.Chart) return;

  // Follow the page direction so Arabic charts read right to left.
  const rtl = document.documentElement.dir === 'rtl';
  const font = rtl ? '"Cairo", "Segoe UI", Tahoma, Arial, sans-serif' : '"Inter", system-ui, sans-serif';
  const palette = { blue: '#4272d7', teal: '#11998e', orange: '#f97316', pink: '#ec4899', green: '#10b981', amber: '#f59e0b', red: '#ef4444' };
  const statusColors = {
    pending: palette.amber,
    processing: palette.blue,
    shipped: palette.teal,
    delivered: palette.green,
    cancelled: palette.red,
  };

  Chart.defaults.font.family = font;
  Chart.defaults.color = '#64748b';

  // Formatting helpers for axis labels and tooltips.
  const number = (value) => Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
  const compact = (value) => (Math.abs(value) >= 1000 ? number(Math.round(value / 100) / 10) + 'k' : number(value));
  const shorten = (label, max) => (label.length > max ? label.slice(0, max - 1) + '…' : label);

  // Shared styling that matches the CoolAdmin dashboard charts.
  const tooltip = {
    rtl,
    textDirection: rtl ? 'rtl' : 'ltr',
    backgroundColor: '#0f172a',
    titleColor: '#f1f5f9',
    bodyColor: '#e2e8f0',
    cornerRadius: 6,
    padding: 10,
  };

  const legend = {
    rtl,
    textDirection: rtl ? 'rtl' : 'ltr',
    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16, color: '#475569' },
  };

  const categoryAxis = (overrides = {}) => ({
    grid: { display: false },
    border: { display: false },
    ...overrides,
  });

  const valueAxis = (overrides = {}) => ({
    beginAtZero: true,
    grid: { color: '#eef0f3' },
    border: { display: false },
    ticks: { maxTicksLimit: 6, callback: compact },
    ...overrides,
  });

  // Charts without data render an empty state instead of a canvas, so skip them.
  const draw = (id, config) => {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    new Chart(canvas, {
      ...config,
      options: { responsive: true, maintainAspectRatio: false, ...config.options },
    });
  };

  // A line with one value is invisible unless its point is drawn.
  const singlePoint = data.sales.labels.length === 1;

  draw('analytics-sales', {
    type: 'line',
    data: {
      labels: data.sales.labels,
      datasets: [
        {
          label: data.text.revenue,
          data: data.sales.revenue,
          yAxisID: 'y',
          borderColor: palette.blue,
          backgroundColor: 'rgba(66, 114, 215, 0.12)',
          pointBackgroundColor: palette.blue,
          borderWidth: 2,
          fill: true,
          cubicInterpolationMode: 'monotone',
          pointRadius: singlePoint ? 4 : 0,
          pointHoverRadius: 5,
        },
        {
          label: data.text.orders,
          data: data.sales.orders,
          // Orders use their own axis because they are much smaller than revenue.
          yAxisID: 'y1',
          borderColor: palette.teal,
          backgroundColor: palette.teal,
          borderWidth: 2,
          borderDash: [5, 4],
          cubicInterpolationMode: 'monotone',
          pointRadius: singlePoint ? 4 : 0,
          pointHoverRadius: 5,
        },
      ],
    },
    options: {
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: { ...legend, position: 'top', align: 'end' },
        tooltip: { ...tooltip, callbacks: { label: (item) => `${item.dataset.label}: ${number(item.parsed.y)}` } },
      },
      scales: {
        x: categoryAxis({ reverse: rtl, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }),
        y: valueAxis({ position: rtl ? 'right' : 'left' }),
        y1: valueAxis({
          position: rtl ? 'left' : 'right',
          grid: { drawOnChartArea: false },
          ticks: { maxTicksLimit: 6, precision: 0 },
        }),
      },
    },
  });

  draw('analytics-statuses', {
    type: 'doughnut',
    data: {
      labels: data.statuses.labels,
      datasets: [{
        data: data.statuses.values,
        backgroundColor: data.statuses.keys.map((key) => statusColors[key]),
        borderWidth: 2,
        borderColor: '#fff',
      }],
    },
    options: {
      cutout: '65%',
      plugins: {
        legend: { ...legend, position: 'bottom' },
        tooltip,
      },
    },
  });

  draw('analytics-products', {
    type: 'bar',
    data: {
      labels: data.products.labels,
      datasets: [{
        label: data.text.units,
        data: data.products.values,
        backgroundColor: palette.orange,
        borderRadius: 4,
        maxBarThickness: 28,
      }],
    },
    options: {
      // Horizontal bars leave room for product names.
      indexAxis: 'y',
      plugins: { legend: { display: false }, tooltip },
      scales: {
        x: valueAxis({ reverse: rtl, ticks: { maxTicksLimit: 6, precision: 0 } }),
        y: categoryAxis({
          position: rtl ? 'right' : 'left',
          ticks: { callback(value) { return shorten(this.getLabelForValue(value), 22); } },
        }),
      },
    },
  });

  draw('analytics-categories', {
    type: 'bar',
    data: {
      labels: data.categories.labels,
      datasets: [{
        label: data.text.sales,
        data: data.categories.values,
        backgroundColor: palette.pink,
        borderRadius: 4,
        maxBarThickness: 48,
      }],
    },
    options: {
      plugins: {
        legend: { display: false },
        tooltip: { ...tooltip, callbacks: { label: (item) => `${item.dataset.label}: ${number(item.parsed.y)}` } },
      },
      scales: {
        x: categoryAxis({
          reverse: rtl,
          ticks: { maxRotation: 30, callback(value) { return shorten(this.getLabelForValue(value), 16); } },
        }),
        y: valueAxis({ position: rtl ? 'right' : 'left' }),
      },
    },
  });
})();
