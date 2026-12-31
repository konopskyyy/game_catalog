import React from 'react';
import Layout from './Layout.js';
import GamesManager from './GamesManager.js';

const h = React.createElement;

export default function Panel(props) {
    return h(Layout, props,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Strefa twórcy'),
            h('h1', { className: 'pixel-font' }, 'Panel twórcy'),
            h('p', { className: 'banner-desc' }, 'Dodawaj, edytuj i usuwaj swoje gry w katalogu Poziom Jeden.'),
        ),
        h('section', { className: 'arcade-panel' },
            h('div', { className: 'panel-head' },
                h('h2', null, 'Moje gry'),
                h('a', { href: props.newUrl, className: 'btn-arcade btn-blue btn-small' }, 'Dodaj nową grę'),
            ),
            h(GamesManager, props),
        ),
    );
}
