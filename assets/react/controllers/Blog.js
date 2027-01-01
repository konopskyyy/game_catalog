import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function Blog(props) {
    const { articles } = props;

    return h(Layout, props,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Blog'),
            h('h1', { className: 'pixel-font' }, 'Wpisy z Poziomu Jeden'),
            h('p', { className: 'banner-desc' }, 'Kulisy produkcji gier, przemyślenia o gamedevie i wieści od twórców.'),
        ),
        articles.length > 0
            ? h('div', { className: 'blog-list' }, articles.map((article) => h('article', { className: 'arcade-panel blog-card', key: article.slug },
                h('div', { className: 'entry-meta' },
                    h('span', { className: 'entry-meta-item' }, article.publishedAtDisplay),
                ),
                h('h2', null, h('a', { href: article.url }, article.title)),
                article.excerpt && h('p', null, article.excerpt),
                h('a', { href: article.url, className: 'btn-arcade btn-blue btn-small' }, 'Czytaj dalej'),
            )))
            : h('section', { className: 'error-404 arcade-panel' },
                h('p', null, 'Na blogu nie ma jeszcze żadnych wpisów.'),
                h('a', { href: props.catalogUrl, className: 'btn-arcade btn-blue' }, 'Przejdź do katalogu gier'),
            ),
    );
}
