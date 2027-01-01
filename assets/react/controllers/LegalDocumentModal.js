import React from 'react';

const h = React.createElement;

export default function LegalDocumentModal({ document: doc, onClose }) {
    const closeRef = React.useRef(null);

    React.useEffect(() => {
        const onKeyDown = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        const previousFocus = document.activeElement;
        document.addEventListener('keydown', onKeyDown);
        closeRef.current?.focus();

        return () => {
            document.removeEventListener('keydown', onKeyDown);
            if (previousFocus && typeof previousFocus.focus === 'function') {
                previousFocus.focus();
            }
        };
    }, [onClose]);

    if (!doc) {
        return null;
    }

    const titleId = `legal-modal-title-${doc.slug}`;

    return h('div', {
        className: 'modal-backdrop',
        onClick: (event) => {
            if (event.target === event.currentTarget) {
                onClose();
            }
        },
    },
        h('div', {
            className: 'legal-modal',
            role: 'dialog',
            'aria-modal': 'true',
            'aria-labelledby': titleId,
        },
            h('div', { className: 'legal-modal-header' },
                h('h2', { id: titleId, className: 'pixel-font' }, doc.title),
                h('button', {
                    ref: closeRef,
                    type: 'button',
                    className: 'modal-close',
                    'aria-label': 'Zamknij popup',
                    onClick: onClose,
                }, '×'),
            ),
            h('div', { className: 'legal-modal-body' },
                doc.paragraphs.map((paragraph, index) => h('p', { key: index }, paragraph)),
                h('div', { className: 'legal-modal-actions' },
                    h('a', { href: doc.url, className: 'btn-arcade btn-blue btn-small' }, 'Otwórz jako stronę'),
                ),
            ),
        ),
    );
}
