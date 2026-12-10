document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('graficaVentasSemana');
    const tabla = document.querySelector('.grafica-ventas-tabla');
    const panel = document.querySelector('.dashboard-grafica');

    if (!canvas || !tabla || !panel || typeof Chart === 'undefined') {
        return;
    }

    const contenedor = canvas.closest('.grafica-ventas-contenedor');

    if (contenedor && contenedor.hidden) {
        return;
    }

    const fechas = JSON.parse(canvas.dataset.fechas || '[]');
    const totales = JSON.parse(canvas.dataset.totales || '[]');

    if (fechas.length !== 7 || totales.length !== 7) {
        return;
    }

    const formatoPesos = new Intl.NumberFormat('es-CO', {
        maximumFractionDigits: 0
    });

    const estilos = getComputedStyle(document.documentElement);
    const colorVentas = estilos.getPropertyValue('--color-chart-sales').trim();
    const colorVentasHover = estilos.getPropertyValue('--color-chart-sales-hover').trim();
    const colorCuadricula = estilos.getPropertyValue('--color-chart-grid').trim();
    const colorTexto = estilos.getPropertyValue('--color-chart-text').trim();

    try {
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: fechas,
                datasets: [{
                    label: 'Ventas',
                    data: totales,
                    backgroundColor: colorVentas,
                    hoverBackgroundColor: colorVentasHover,
                    borderRadius: 6,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) =>
                                `Ventas: $${formatoPesos.format(context.parsed.y)}`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: colorCuadricula
                        },
                        ticks: {
                            color: colorTexto,
                            callback: (valor) => `$${formatoPesos.format(valor)}`
                        }
                    }
                }
            }
        });

        panel.classList.add('dashboard-grafica--chart-ready');
    } catch (error) {
        console.error('No fue posible cargar la gráfica de ventas:', error);
    }
});
