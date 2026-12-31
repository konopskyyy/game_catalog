import React, { useState } from 'react';

const h = React.createElement;

export default function NewsletterBox({ subscribeUrl, unsubscribeUrl, csrfToken }) {
    const [leaving, setLeaving] = useState(false);
    const [sending, setSending] = useState(false);
    const [result, setResult] = useState(null);

    const submit = async (event) => {
        event.preventDefault();
        setSending(true);
        setResult(null);
        try {
            const response = await fetch(leaving ? unsubscribeUrl : subscribeUrl, {
                method: 'POST',
                body: new FormData(event.target),
                headers: { Accept: 'application/json' },
            });
            if (response.status === 429) {
                setResult({ ok: false, message: 'Za dużo prób. Spróbuj za kilkanaście minut.' });
            } else {
                const { message } = await response.json();
                setResult({ ok: response.ok, message });
            }
        } catch {
            setResult({ ok: false, message: 'Nie udało się wysłać formularza. Spróbuj ponownie.' });
        }
        setSending(false);
    };

    return h('section', { className: 'arcade-panel newsletter', 'aria-labelledby': 'newsletter-title' },
        h('h2', { id: 'newsletter-title', className: 'pixel-font' }, 'Newsletter'),
        h('p', null, leaving
            ? 'Podaj adres, a wyślemy na niego odnośnik do wypisu.'
            : 'Nowe gry i wieści od Poziom Jeden na Twój e-mail. Zapis potwierdzasz z maila i możesz się wypisać w każdej chwili.'),
        h('form', { className: 'newsletter-form', onSubmit: submit, noValidate: true },
            h('input', { type: 'hidden', name: '_csrf_token', 'data-controller': 'csrf-protection', defaultValue: csrfToken }),
            h('label', { className: 'visually-hidden', htmlFor: 'newsletter-email' }, 'Adres e-mail'),
            h('input', { id: 'newsletter-email', type: 'email', name: 'email', autoComplete: 'email', placeholder: 'twoj@email.pl', maxLength: 180 }),
            h('button', { type: 'submit', className: leaving ? 'btn-arcade btn-red' : 'btn-arcade btn-green', disabled: sending },
                leaving ? 'Wypisz mnie' : 'Zapisz mnie'),
        ),
        result && h('p', { className: result.ok ? 'flash flash-success' : 'flash flash-error', role: 'status' }, result.message),
        h('button', {
            type: 'button',
            className: 'link-button',
            onClick: () => {
                setLeaving(!leaving);
                setResult(null);
            },
        }, leaving ? 'Wróć do zapisu' : 'Chcę się wypisać'),
    );
}
