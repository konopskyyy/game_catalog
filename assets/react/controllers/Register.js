import React, { useState } from 'react';
import Layout from './Layout.js';
import LegalDocumentLink from './LegalDocumentLink.js';

const h = React.createElement;

export default function Register(props) {
    const { registerUrl, csrfToken, regulationsUrl, loginUrl } = props;
    const [result, setResult] = useState(null);
    const [sending, setSending] = useState(false);
    const regulationsDocument = (props.footer?.documents ?? []).find((document) => document.url === regulationsUrl || document.slug === 'regulamin');

    const submit = async (event) => {
        event.preventDefault();
        setSending(true);
        setResult(null);
        try {
            const response = await fetch(registerUrl, {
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

    return h(Layout, props,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Strefa twórcy'),
            h('h1', { className: 'pixel-font' }, 'Utwórz konto'),
            h('p', { className: 'banner-desc' }, 'Konto pozwala dodawać i zarządzać własnymi grami w katalogu Poziom Jeden.'),
        ),
        h('section', { className: 'arcade-panel login-panel' },
            result && h('p', { className: result.ok ? 'flash flash-success' : 'flash flash-error', role: 'status' }, result.message),
            h('form', { className: 'game-form', onSubmit: submit, noValidate: true },
                h('input', { type: 'hidden', name: '_csrf_token', 'data-controller': 'csrf-protection', defaultValue: csrfToken }),
                h('div', { className: 'field' },
                    h('label', { htmlFor: 'register-email' }, 'E-mail'),
                    h('input', {
                        id: 'register-email',
                        type: 'email',
                        name: 'email',
                        autoComplete: 'email',
                        maxLength: 180,
                        required: true,
                    }),
                ),
                h('div', { className: 'field' },
                    h('label', { htmlFor: 'register-password' }, 'Hasło (co najmniej 8 znaków)'),
                    h('input', {
                        id: 'register-password',
                        type: 'password',
                        name: 'password',
                        autoComplete: 'new-password',
                        minLength: 8,
                        required: true,
                    }),
                ),
                h('label', { className: 'checkbox-label terms-accept' },
                    h('input', { type: 'checkbox', name: 'termsAccepted', value: '1', required: true }),
                    h('span', null,
                        'Akceptuję ',
                        regulationsDocument
                            ? h(LegalDocumentLink, { document: regulationsDocument }, 'regulamin')
                            : h('a', { href: regulationsUrl }, 'regulamin'),
                        ' serwisu Poziom Jeden.',
                    ),
                ),
                h('button', { type: 'submit', className: 'btn-arcade btn-green', disabled: sending }, sending ? 'Tworzenie konta…' : 'Zarejestruj się'),
            ),
            loginUrl && h('p', { className: 'form-note' },
                'Masz już konto? ',
                h('a', { href: loginUrl }, 'Zaloguj się'),
            ),
        ),
    );
}
