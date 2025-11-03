document.addEventListener('DOMContentLoaded', () => {
    const searchBox = document.getElementById('searchBox');
    const perPageSelect = document.getElementById('perPage');
    const table = document.getElementById('userTable');
    const pagination = document.getElementById('pagination');
    let currentPage = 1;

    if (!table) return;

    searchBox.addEventListener('input', () => { currentPage = 1; renderTable(); });
    perPageSelect.addEventListener('change', () => { currentPage = 1; renderTable(); });

    function renderTable() {
        const filter = searchBox.value.toLowerCase().trim();
        const perPage = parseInt(perPageSelect.value);
        const rows = Array.from(table.tBodies[0].rows);

        const filtered = rows.filter(row => {
            const name = row.querySelector('[data-label="Name"]')?.innerText.toLowerCase() || '';
            const phone = row.querySelector('[data-label="Phone"]')?.innerText.toLowerCase() || '';
            const dept = row.querySelector('[data-label="Department"]')?.innerText.toLowerCase() || '';
            return name.includes(filter) || phone.includes(filter) || dept.includes(filter);
        });

        rows.forEach(row => row.style.display = 'none');
        filtered.forEach((row, i) => {
            if (i >= (currentPage - 1) * perPage && i < currentPage * perPage) row.style.display = '';
        });

        renderPagination(Math.ceil(filtered.length / perPage));
    }

    function renderPagination(totalPages) {
        pagination.innerHTML = '';
        if (totalPages <= 1) return;

        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement('button');
            btn.textContent = i;
            btn.className = (i === currentPage) ? 'primary' : 'secondary';
            btn.addEventListener('click', () => { currentPage = i; renderTable(); });
            pagination.appendChild(btn);
        }
    }

    // QR code rendering
    const qrCells = document.querySelectorAll('.qr-cell');
    qrCells.forEach(cell => {
        const qrText = cell.dataset.qr;
        if (qrText)
            new QRCode(cell, {
                text: qrText,
                width: 120,
                height: 120,
                colorDark: "#000",
                colorLight: "#fff"
            });
    });

    renderTable();
});

/* ================
   📲 QR Download
   ================ */
function downloadQR(qrText) {
    const tempDiv = document.createElement('div');
    new QRCode(tempDiv, { text: qrText, width: 400, height: 400, colorDark: "#000", colorLight: "#fff" });
    setTimeout(() => {
        const canvas = tempDiv.querySelector('canvas');
        if (!canvas) return;
        const link = document.createElement('a');
        link.href = canvas.toDataURL('image/png');
        link.download = 'QR_' + Date.now() + '.png';
        link.click();
    }, 100);
}

/* ================
   📱 Responsive Fix
   ================ */
function handleResponsiveTable() {
    const table = document.getElementById("userTable");
    if (!table) return;

    if (window.innerWidth <= 1024) {
        table.classList.add("mobile-table");
    } else {
        table.classList.remove("mobile-table");
    }
}

window.addEventListener("load", handleResponsiveTable);
window.addEventListener("resize", handleResponsiveTable);
window.addEventListener("orientationchange", () => {
    setTimeout(handleResponsiveTable, 300);
});

/* Enable smooth scrolling on iOS */
document.addEventListener("touchstart", () => {}, { passive: true });
