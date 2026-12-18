document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.ys-sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');

    // Masaüstünde kullanıcının son sidebar daraltma tercihini hatırla
    const isCollapsed = localStorage.getItem('ys-sidebar-collapsed') === 'true';
    if (isCollapsed && window.innerWidth >= 992) {
        document.body.classList.add('sidebar-collapsed');
    }

    sidebarToggle?.addEventListener('click', () => {
        if (window.innerWidth < 992) {
            sidebar?.classList.toggle('open');
        } else {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('ys-sidebar-collapsed', document.body.classList.contains('sidebar-collapsed'));
        }
    });
});

window.initDashboardCharts = () => {
    const t = document.getElementById('ticketChart');
    if (t) new Chart(t, {
        type: 'line',
        data: {
            labels: ['Şub','Mar','Nis','May','Haz','Tem','Ağu'],
            datasets: [{
                label: 'Talepler',
                data: [38, 46, 41, 58, 54, 68, 62],
                fill: true,
                tension: 0.4,
                borderColor: '#0d5bd7',
                backgroundColor: 'rgba(35,169,242,.12)'
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(120,140,160,.12)' } },
                x: { grid: { display: false } }
            }
        }
    });

    const s = document.getElementById('slaChart');
    if (s) new Chart(s, {
        type: 'doughnut',
        data: {
            labels: ['SLA İçinde', 'İhlal'],
            datasets: [{
                data: [97, 3],
                backgroundColor: ['#17b26a', '#e7edf5'],
                borderWidth: 0
            }]
        },
        options: {
            cutout: '74%',
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
};
