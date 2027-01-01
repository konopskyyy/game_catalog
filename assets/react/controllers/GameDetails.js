import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function GameDetails(props) {
    const { game, breadcrumbs, relatedHeading, related } = props;

    return h(Layout, props,
        h('nav', { className: 'breadcrumbs', 'aria-label': 'Ścieżka nawigacji' },
            breadcrumbs.map((item, index) => h(React.Fragment, { key: index },
                index > 0 && h('span', { className: 'breadcrumb-sep', 'aria-hidden': 'true' }, ' / '),
                item.url
                    ? h('a', { href: item.url }, item.label)
                    : h('span', { 'aria-current': 'page' }, item.label),
            )),
        ),
        h('article', { className: 'article-card game-details' },
            h('div', { className: 'game-details-cover' },
                h('img', { src: game.coverUrl, alt: `Okładka gry ${game.title}`, width: 400, height: 560 }),
            ),
            h('div', { className: 'article-content' },
                game.featured && h('span', { className: 'badge-featured' }, '★ Polecane przez redakcję'),
                h('h1', null, game.title),
                h('p', { className: 'game-details-tagline' }, game.tagline),
                h('div', { className: 'entry-meta' },
                    h('span', { className: 'entry-meta-item' }, game.developer),
                    h('span', { className: 'entry-meta-item' }, `Premiera: ${game.releaseDateDisplay}`),
                    game.typeLinks.map((type) => h('span', { className: 'entry-meta-item', key: type.value },
                        h('a', { href: type.url }, type.label),
                    )),
                ),
                game.descriptionParagraphs.map((paragraph, index) => h('p', { key: index }, paragraph)),
                game.tags.length > 0 && h('div', { className: 'tags-list', 'aria-label': 'Tagi' },
                    game.tags.map((tag) => h('span', { className: 'tag', key: tag }, tag)),
                ),
                h('div', { className: 'game-details-actions' },
                    h('a', { href: props.catalogUrl, className: 'btn-arcade btn-blue btn-small' }, '← Wróć do katalogu'),
                    game.storeUrl && h('a', {
                        href: game.storeUrl,
                        className: 'btn-arcade btn-green btn-small',
                        target: '_blank',
                        rel: 'noopener noreferrer nofollow',
                    }, 'Otwórz stronę gry ↗'),
                ),
            ),
        ),
        related.length > 0 && h('section', { className: 'related-section' },
            h('h2', { className: 'pixel-font' }, relatedHeading),
            h('div', { className: 'games-grid related-grid' },
                related.map((item) => h('article', { className: 'game-card', key: item.slug },
                    h('a', { href: item.detailUrl, className: 'post-card-thumb' },
                        h('img', { src: item.coverUrl, alt: `Okładka gry ${item.title}`, width: 400, height: 560, loading: 'lazy' }),
                    ),
                    h('div', { className: 'post-card-body' },
                        h('div', { className: 'post-card-meta' }, item.releaseYear),
                        h('h3', { className: 'post-card-title' },
                            h('a', { href: item.detailUrl }, item.title),
                        ),
                        h('p', { className: 'post-card-author' }, item.developer),
                        h('a', { href: item.detailUrl, className: 'btn-arcade btn-blue btn-small' }, 'Zobacz szczegóły'),
                    ),
                )),
            ),
        ),
    );
}
