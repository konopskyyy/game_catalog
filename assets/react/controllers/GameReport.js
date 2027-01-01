import React, { useEffect, useRef, useState } from 'react';
import csrfFormData from '../csrfFormData.js';

const h = React.createElement;

export default function GameReport({ report, open, onClose }) {
    const closeRef = useRef(null);
    const reasons = report.reasons ?? [];
    const [reason, setReason] = useState(reasons[0]?.value ?? '');
    const [description, setDescription] = useState('');
    const [contactEmail, setContactEmail] = useState(report.contactEmail ?? '');
    const [website, setWebsite] = useState('');
    const [message, setMessage] = useState(null);
    const [error, setError] = useState(null);
    const [sending, setSending] = useState(false);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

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
            previousFocus?.focus();
        };
    }, [open]);

    const submit = async (event) => {
        event.preventDefault();
        setSending(true);
        setMessage(null);
        setError(null);
        try {
            const data = csrfFormData(report.csrfToken);
            data.append('reason', reason);
            data.append('description', description);
            data.append('contactEmail', contactEmail);
            data.append('website', website);
            const response = await fetch(report.url, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat().join(' ');
                setError(errors || result.message || 'Nie udało się wysłać zgłoszenia.');
            } else {
                setMessage(result.message ?? 'Dziękujemy. Zgłoszenie zostało wysłane do supportu.');
                setDescription('');
            }
        } catch {
            setError('Nie udało się połączyć z serwerem.');
        }
        setSending(false);
    };

    if (!open) {
        return null;
    }

    return h('div', {
        className: 'modal-backdrop',
        onClick: (event) => {
            if (event.target === event.currentTarget) {
                onClose();
            }
        },
    },
        h('div', { className: 'legal-modal', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'game-report-title' },
            h('div', { className: 'legal-modal-header' },
                h('h2', { id: 'game-report-title', className: 'pixel-font' }, 'Zgłoś problem z grą'),
                h('button', {
                    ref: closeRef,
                    type: 'button',
                    className: 'modal-close',
                    'aria-label': 'Zamknij popup',
                    onClick: onClose,
                }, '×'),
            ),
            h('div', { className: 'legal-modal-body' },
                h('p', { className: 'form-note' }, 'Zauważyłeś błąd w danych gry lub nie działa odnośnik? Napisz do supportu.'),
                h('form', { className: 'game-form report-form', onSubmit: submit, noValidate: true },
                    message && h('p', { className: 'flash flash-success', role: 'status' }, message),
                    error && h('p', { className: 'flash flash-error', role: 'alert' }, error),
                    h('div', { className: 'field' },
                        h('label', { htmlFor: 'report-reason' }, 'Powód'),
                        h('select', {
                            id: 'report-reason',
                            name: 'reason',
                            value: reason,
                            onChange: (event) => setReason(event.target.value),
                        }, reasons.map((item) => h('option', { key: item.value, value: item.value }, item.label))),
                    ),
                    h('div', { className: 'field' },
                        h('label', { htmlFor: 'report-description' }, 'Opis problemu'),
                        h('textarea', {
                            id: 'report-description',
                            name: 'description',
                            rows: 4,
                            maxLength: 4000,
                            required: true,
                            value: description,
                            onChange: (event) => setDescription(event.target.value),
                        }),
                    ),
                    h('div', { className: 'field' },
                        h('label', { htmlFor: 'report-email' }, 'E-mail kontaktowy'),
                        h('input', {
                            id: 'report-email',
                            name: 'contactEmail',
                            type: 'email',
                            maxLength: 180,
                            required: true,
                            value: contactEmail,
                            onChange: (event) => setContactEmail(event.target.value),
                        }),
                    ),
                    h('div', { className: 'honeypot', 'aria-hidden': 'true' },
                        h('label', { htmlFor: 'report-website' }, 'Strona WWW'),
                        h('input', {
                            id: 'report-website',
                            name: 'website',
                            type: 'text',
                            tabIndex: -1,
                            autoComplete: 'off',
                            value: website,
                            onChange: (event) => setWebsite(event.target.value),
                        }),
                    ),
                    h('button', { type: 'submit', className: 'btn-arcade btn-blue btn-small', disabled: sending }, sending ? 'Wysyłanie…' : 'Wyślij zgłoszenie'),
                ),
            ),
        ),
    );
}
