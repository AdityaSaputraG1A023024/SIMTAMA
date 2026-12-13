import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const enhanceResponsiveTables = () => {
    document.querySelectorAll('[data-responsive-tables] table:not([data-no-responsive])').forEach((table) => {
        const headerRow = table.tHead?.rows[table.tHead.rows.length - 1];
        if (!headerRow) return;

        const labels = Array.from(headerRow.cells, (cell) => cell.textContent.trim());
        if (!labels.some(Boolean)) return;

        table.classList.add('responsive-data-table');
        const actionIndex = labels.findIndex((label) => /^(aksi|action|actions)$/i.test(label));
        const primaryIndex = labels.findIndex((label, index) => index !== actionIndex
            && /nama|npm|mahasiswa|judul|topik|berkas|^id\b/i.test(label));
        const firstDataIndex = labels.findIndex((_, index) => index !== actionIndex);
        table.dataset.mobileActions = actionIndex >= 0 ? 'true' : 'false';
        table.parentElement?.classList.add('responsive-data-table-scroll');

        Array.from(table.tBodies).forEach((body) => {
            Array.from(body.rows).forEach((row) => {
                Array.from(row.cells).forEach((cell, index) => {
                    if (cell.colSpan > 1) {
                        cell.dataset.responsiveSpan = 'true';
                        return;
                    }

                    if (index === (primaryIndex >= 0 ? primaryIndex : firstDataIndex)) {
                        cell.dataset.cardPosition = 'primary';
                    } else if (index === actionIndex) {
                        cell.dataset.cardPosition = 'actions';
                    } else {
                        cell.dataset.cardPosition = 'field';
                    }

                    if (!cell.dataset.label && labels[index]) {
                        cell.dataset.label = labels[index];
                    }
                });
            });
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', enhanceResponsiveTables, { once: true });
} else {
    enhanceResponsiveTables();
}
