/**
 * YONE Time Tracker - Charts Configuration
 * Configuración global para Chart.js
 */

// Configuración por defecto para todos los gráficos
Chart.defaults.color = '#f0f0f0';
Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.1)';

// Función para crear un gradiente
function createGradient(ctx, color1, color2) {
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, color1);
    gradient.addColorStop(1, color2);
    return gradient;
}

// Exportar configuración para usar en otras páginas
const YONECharts = {
    // Colores del tema YONE
    colors: {
        red: '#ff3333',
        redLight: 'rgba(255, 51, 51, 0.8)',
        redDark: '#cc0000',
        green: '#33ff33',
        greenLight: 'rgba(51, 255, 51, 0.8)',
        greenDark: '#00cc00',
        orange: '#ff6600',
        orangeLight: 'rgba(255, 102, 0, 0.8)',
        blue: '#3333ff',
        blueLight: 'rgba(51, 51, 255, 0.8)',
        background: '#1a1a1a',
        text: '#f0f0f0'
    },

    // Configuración común para gráficos de barras
    barChartOptions: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    padding: 20,
                    font: {
                        size: 12
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(26, 26, 26, 0.9)',
                titleColor: '#ff3333',
                bodyColor: '#f0f0f0',
                borderColor: '#ff3333',
                borderWidth: 1,
                padding: 10,
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + context.parsed.y + 'h';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(255, 255, 255, 0.05)'
                },
                ticks: {
                    callback: function(value) {
                        return value + 'h';
                    }
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        }
    },

    // Configuración para gráfico de líneas
    lineChartOptions: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'top'
            },
            tooltip: {
                backgroundColor: 'rgba(26, 26, 26, 0.9)',
                titleColor: '#ff3333',
                bodyColor: '#f0f0f0',
                borderColor: '#ff3333',
                borderWidth: 1
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(255, 255, 255, 0.05)'
                },
                ticks: {
                    callback: function(value) {
                        return value + 'h';
                    }
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        },
        elements: {
            line: {
                tension: 0.4
            },
            point: {
                radius: 4,
                hoverRadius: 6
            }
        }
    },

    // Configuración para gráfico circular/dona
    doughnutChartOptions: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    padding: 15,
                    font: {
                        size: 11
                    }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(26, 26, 26, 0.9)',
                titleColor: '#ff3333',
                bodyColor: '#f0f0f0',
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed + 'h';
                    }
                }
            }
        }
    }
};

// Función helper para crear gráfico de barras comparativo
function createComparisonBarChart(canvasId, labels, actualData, expectedData) {
    const ctx = document.getElementById(canvasId).getContext('2d');
    
    return new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Horas Reales',
                    data: actualData,
                    backgroundColor: YONECharts.colors.redLight,
                    borderColor: YONECharts.colors.red,
                    borderWidth: 2
                },
                {
                    label: 'Horas Esperadas',
                    data: expectedData,
                    backgroundColor: YONECharts.colors.greenLight,
                    borderColor: YONECharts.colors.green,
                    borderWidth: 2
                }
            ]
        },
        options: YONECharts.barChartOptions
    });
}

// Función helper para crear gráfico de líneas de tendencias
function createTimeLineChart(canvasId, labels, data, label) {
    const ctx = document.getElementById(canvasId).getContext('2d');
    
    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: label || 'Horas',
                data: data,
                backgroundColor: YONECharts.colors.redLight,
                borderColor: YONECharts.colors.red,
                borderWidth: 2,
                fill: true
            }]
        },
        options: YONECharts.lineChartOptions
    });
}

// Función helper para crear gráfico circular
function createDoughnutChart(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId).getContext('2d');
    
    return new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: [
                    YONECharts.colors.red,
                    YONECharts.colors.green,
                    YONECharts.colors.orange,
                    YONECharts.colors.blue,
                    '#ff6666',
                    '#66ff66',
                    '#6666ff'
                ],
                borderColor: YONECharts.colors.background,
                borderWidth: 2
            }]
        },
        options: YONECharts.doughnutChartOptions
    });
}