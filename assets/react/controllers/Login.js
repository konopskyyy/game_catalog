import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function Login(props) {
    const { loginUrl, csrfToken, lastUsername, error } = props;

    return h(Layout, props,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Strefa twórcy'),
            h('h1', { className: 'pixel-font' }, 'Zaloguj się'),
            h('p', { className: 'banner-desc' }, 'Zarządzaj swoimi grami w katalogu Poziom Jeden.'),
        ),
        h('section', { className: 'arcade-panel login-panel' },
            error && h('p', { className: 'flash flash-error', role: 'alert' }, error),
            h('form', { className: 'game-form', method: 'post', action: loginUrl },
                h('input', { type: 'hidden', name: '_csrf_token', 'data-controller': 'csrf-protection', defaultValue: csrfToken }),
                h('div', { className: 'field' },
                    h('label', { htmlFor: 'login-email' }, 'E-mail'),
                    h('input', {
                        id: 'login-email',
                        type: 'email',
                        name: 'email',
                        autoComplete: 'email',
                        defaultValue: lastUsername ?? '',
                        required: true,
                    }),
                ),
                h('div', { className: 'field' },
                    h('label', { htmlFor: 'login-password' }, 'Hasło'),
                    h('input', {
                        id: 'login-password',
                        type: 'password',
                        name: 'password',
                        autoComplete: 'current-password',
                        required: true,
                    }),
                ),
                h('button', { type: 'submit', className: 'btn-arcade btn-green' }, 'Zaloguj'),
            ),
            props.registerUrl && h('p', { className: 'form-note' },
                'Nie masz konta? ',
                h('a', { href: props.registerUrl }, 'Zarejestruj się'),
            ),
        ),
    );
}
