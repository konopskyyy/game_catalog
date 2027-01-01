import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function ActivationPage(props) {
    const { heading, message, buttonLabel, actionUrl, csrfToken, loginUrl } = props;

    return h(Layout, props,
        h('section', { className: 'error-404 arcade-panel' },
            h('h1', { className: 'pixel-font' }, heading),
            h('p', null, message),
            actionUrl
                ? h('form', { method: 'post', action: actionUrl },
                    h('input', { type: 'hidden', name: '_csrf_token', 'data-controller': 'csrf-protection', defaultValue: csrfToken }),
                    h('button', { type: 'submit', className: 'btn-arcade btn-green' }, buttonLabel),
                )
                : h('div', { className: 'activation-actions' },
                    loginUrl && h('a', { href: loginUrl, className: 'btn-arcade btn-green' }, 'Przejdź do logowania'),
                    h('a', { href: props.catalogUrl, className: 'btn-arcade btn-blue' }, 'Przejdź do katalogu gier'),
                ),
        ),
    );
}
