import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function Error404(props) {
    return h(Layout, props,
        h('section', { className: 'error-404 arcade-panel' },
            h('p', { className: 'code pixel-font' }, '404'),
            h('h1', { className: 'pixel-font' }, 'Poziom nie istnieje!'),
            h('p', null, 'Ta strona zaginęła w labiryncie. Wróć do katalogu i znajdź kolejną grę.'),
            h('a', { href: props.searchUrl, className: 'btn-arcade btn-red' }, 'Przejdź do katalogu gier'),
        ),
    );
}
