import React from 'react';

const h = React.createElement;

export default function ReportsManager({ reports, reportsCsrfToken }) {
    if (!reports || reports.length === 0) {
        return h('p', { className: 'form-note' }, 'Brak zgłoszeń gier.');
    }

    return h('ul', { className: 'reports-list' }, reports.map((report) => h('li', {
        key: report.id,
        className: report.resolved ? 'report-item is-resolved' : 'report-item',
    },
        h('div', { className: 'report-head' },
            h('a', { href: report.gameUrl }, report.gameTitle),
            h('span', { className: report.resolved ? 'report-status is-resolved' : 'report-status' },
                report.resolved ? 'Obsłużone' : 'Oczekuje',
            ),
        ),
        h('p', { className: 'report-meta' }, `${report.reasonLabel} • ${report.createdAtDisplay}`),
        h('p', { className: 'report-description' }, report.description),
        h('p', { className: 'report-meta' }, `Kontakt: ${report.contactEmail}${report.reporterEmail ? ` (konto: ${report.reporterEmail})` : ' (gość)'}`),
        !report.resolved && h('form', { method: 'post', action: report.resolveUrl },
            h('input', { type: 'hidden', name: '_csrf_token', value: reportsCsrfToken }),
            h('button', { type: 'submit', className: 'btn-arcade btn-green btn-small' }, 'Oznacz jako obsłużone'),
        ),
    )));
}
