import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function LegalDocument(props) {
    const { document } = props;

    return h(Layout, props,
        h('article', { className: 'article-card legal-document' },
            h('div', { className: 'article-content' },
                h('h1', { className: 'pixel-font' }, document.title),
                document.paragraphs.map((paragraph, index) => h('p', { key: index }, paragraph)),
                h('div', { className: 'game-details-actions' },
                    h('a', { href: props.catalogUrl, className: 'btn-arcade btn-blue btn-small' }, '← Wróć do katalogu'),
                ),
            ),
        ),
    );
}
