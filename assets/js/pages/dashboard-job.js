

document.addEventListener("DOMContentLoaded", function () {

  if (typeof ApexCharts === 'undefined') {
    return;
  }

  const renderChart = (selector, options) => {
    const el = document.querySelector(selector);
    if (el) {
      new ApexCharts(el, options).render();
    }
  };

  const getCSSVar = (name, fallback) => {
    const val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return val ? val : fallback;
  };

  // Dynamic Theme Colors
  const primaryColor = getCSSVar('--bs-primary', '#0d6efd');
  const successColor = getCSSVar('--bs-success', '#198754');
  const warningColor = getCSSVar('--bs-warning', '#ffc107');
  const purpleColor = getCSSVar('--bs-indigo', '#6610f2'); // Fallback to indigo if purple not found
  const borderColor = getCSSVar('--bs-border-color', '#f1f1f1');
  const secondaryColor = getCSSVar('--bs-secondary', '#6c757d');
  const lightColor = getCSSVar('--bs-border-color-translucent', '#e9ecef'); // good background for donut

  // Common Sparkline Options
  var sparklineOptions = {
    chart: {
      type: 'area',
      width: 80,
      height: 40,
      sparkline: { enabled: true }
    },
    stroke: { curve: 'smooth', width: 2 },
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.4,
        opacityTo: 0,
        stops: [0, 100]
      }
    },
    tooltip: {
      fixed: { enabled: false },
      x: { show: false },
      y: { title: { formatter: function (seriesName) { return '' } } },
      marker: { show: false }
    }
  };

  // Total Jobs Sparkline
  var optJobs = { ...sparklineOptions, series: [{ data: [12, 14, 2, 47, 42, 15, 47] }], colors: [primaryColor] };
  renderChart("#sparkline-jobs", optJobs);

  // Applications Sparkline
  var optApps = { ...sparklineOptions, series: [{ data: [47, 45, 74, 14, 56, 37, 48] }], colors: [successColor] };
  renderChart("#sparkline-applications", optApps);

  // Interviews Sparkline
  var optInt = { ...sparklineOptions, series: [{ data: [15, 75, 47, 65, 14, 2, 41] }], colors: [warningColor] };
  renderChart("#sparkline-interviews", optInt);

  // Hired Sparkline
  var optHired = { ...sparklineOptions, series: [{ data: [47, 15, 2, 65, 47, 75, 15] }], colors: [purpleColor] };
  renderChart("#sparkline-hired", optHired);

  // Total Certificates Sparkline
  var optTotalCerts = { ...sparklineOptions, series: [{ data: [20, 32, 28, 45, 40, 52, 60] }], colors: ['#2e8599'] };
  renderChart("#sparkline-total-certificates", optTotalCerts);

  // Today Expire Sparkline
  var optTodayExpire = { ...sparklineOptions, series: [{ data: [5, 12, 8, 20, 10, 15, 6] }], colors: [getCSSVar('--bs-danger', '#dc3545')] };
  renderChart("#sparkline-today-expire", optTodayExpire);

  // Applying Sparkline
  var optApplying = { ...sparklineOptions, series: [{ data: [10, 25, 18, 30, 22, 35, 28] }], colors: [getCSSVar('--bs-info', '#0d9bd1')] };
  renderChart("#sparkline-applying", optApplying);


  // Main Job Statistics Area Chart
  var optionsMain = {
    series: [{
      name: 'Applied Jobs',
      data: [31, 40, 28, 51, 42, 109, 100]
    }, {
      name: 'Interviewed',
      data: [11, 32, 45, 32, 34, 52, 41]
    }],
    chart: {
      height: 350,
      type: 'area',
      toolbar: { show: false },
      fontFamily: 'inherit'
    },
    colors: [primaryColor, warningColor],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    xaxis: {
      categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul"],
      axisBorder: { show: false },
      axisTicks: { show: false }
    },
    yaxis: {
      labels: {
        style: { colors: secondaryColor }
      }
    },
    grid: {
      borderColor: borderColor,
      strokeDashArray: 3,
      xaxis: { lines: { show: true } },
      yaxis: { lines: { show: true } },
    },
    legend: {
      position: 'top',
      horizontalAlign: 'right'
    },
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.3,
        opacityTo: 0.1,
        stops: [0, 90, 100]
      }
    }
  };
  renderChart("#job-statistics-chart", optionsMain);

  // Profile Views Donut Chart
  var optionsDonut = {
    series: [76, 24],
    chart: { type: 'donut', height: 200 },
    labels: ['Viewed', 'Unseen'],
    colors: [successColor, lightColor],
    dataLabels: { enabled: false },
    plotOptions: {
      pie: {
        donut: { size: '75%' },
        expandOnClick: false
      }
    },
    stroke: { width: 0 },
    legend: { show: false },
    tooltip: { enabled: false }
  };
  renderChart("#profile-views-chart", optionsDonut);

  // Application Status Bar Chart
  var optionsBar = {
    series: [{
      name: 'Applications',
      data: [400, 300, 200, 100]
    }],
    chart: {
      type: 'bar',
      height: 200,
      toolbar: { show: false },
      fontFamily: 'inherit'
    },
    plotOptions: {
      bar: {
        borderRadius: 4,
        horizontal: true,
        barHeight: '30%'
      }
    },
    colors: [primaryColor],
    dataLabels: { enabled: false },
    xaxis: {
      categories: ['Submitted', 'Reviewed', 'Interview', 'Hired'],
      labels: { show: false },
      axisBorder: { show: false },
      axisTicks: { show: false }
    },
    yaxis: {
      labels: {
        style: { colors: secondaryColor, fontWeight: 500 }
      }
    },
    grid: {
      show: false
    }
  };
  renderChart("#application-status-chart", optionsBar);

  // Profile Strength Radial Chart
  var optionsProfile = {
    series: [85],
    chart: {
      type: 'radialBar',
      height: 180,
      fontFamily: 'inherit',
      sparkline: { enabled: true }
    },
    plotOptions: {
      radialBar: {
        hollow: { size: '70%' },
        dataLabels: {
          name: { show: false },
          value: {
            show: true,
            fontSize: '22px',
            fontWeight: 700,
            offsetY: 8,
            formatter: function (val) { return val + "%" }
          }
        },
        track: { background: lightColor }
      }
    },
    colors: [primaryColor],
    stroke: { lineCap: 'round' }
  };
  renderChart("#profile-strength-chart", optionsProfile);

});
