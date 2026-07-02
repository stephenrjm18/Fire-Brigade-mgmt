// Fire Brigade Management System — main.js


document.addEventListener('DOMContentLoaded', function () {

    // Auto-close alerts after 4 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    // Highlight today's date fields with today's date as default
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(function (input) {
        if (!input.value && !input.hasAttribute('data-no-default')) {
            const today = new Date().toISOString().split('T')[0];
            input.value = today;
        }
    });

    // Active nav link highlight by URL
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(function (link) {
        if (link.href === window.location.href) {
            link.classList.add('active');
        }
    });

    // Table row click to expand (show full text in tooltip)
    const cells = document.querySelectorAll('.data-table td');
    cells.forEach(function (cell) {
        if (cell.textContent.endsWith('...')) {
            cell.style.cursor = 'pointer';
            cell.title = 'Click to see full text';
            cell.addEventListener('click', function () {
                if (cell.dataset.full) {
                    cell.textContent = cell.dataset.full;
                    cell.dataset.full = '';
                }
            });
        }
    });

    // Print button support
    const printBtns = document.querySelectorAll('.btn-print');
    printBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // Sidebar toggle for mobile
    const toggleBtn = document.getElementById('sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('sidebar-open');
        });
    }
});

// Global confirm delete helper
function confirmDelete(url, msg) {
    if (confirm(msg || 'Are you sure you want to delete this record? This action cannot be undone.')) {
        window.location.href = url;
    }
}

// Filter helper: build query string from form fields and redirect
function applyFilters(page, fields) {
    let url = page + '?';
    fields.forEach(function (f) {
        const el = document.getElementById(f.id);
        if (el && el.value) url += f.key + '=' + encodeURIComponent(el.value) + '&';
    });
    window.location.href = url.replace(/&$/, '');
}
