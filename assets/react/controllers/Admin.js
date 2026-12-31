import React from 'react';
import Layout from './Layout.js';
import GamesManager from './GamesManager.js';
import DictionaryManager from './DictionaryManager.js';

const h = React.createElement;

export default function Admin(props) {
    const flashes = Object.entries(props.flashes ?? {}).flatMap(([type, messages]) =>
        messages.map((message, index) => h('p', { key: `${type}-${index}`, className: `flash flash-${type}`, role: 'status' }, message)),
    );

    return h(Layout, props,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Administracja'),
            h('h1', { className: 'pixel-font' }, 'Panel administratora'),
            h('p', { className: 'banner-desc' }, 'Wszystkie gry katalogu oraz słownik typów gier.'),
        ),
        flashes.length > 0 && h('div', { className: 'flash-list' }, flashes),
        h('section', { className: 'arcade-panel' },
            h('div', { className: 'panel-head' },
                h('h2', null, 'Wszystkie gry'),
                h('a', { href: props.newUrl, className: 'btn-arcade btn-blue btn-small' }, 'Dodaj nową grę'),
            ),
            h(GamesManager, props),
        ),
        h('section', { className: 'arcade-panel' },
            h('div', { className: 'panel-head' },
                h('h2', null, 'Słownik typów'),
            ),
            h(DictionaryManager, props),
        ),
    );
}
