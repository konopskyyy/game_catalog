import React from 'react';
import Layout from './Layout.js';

const h = React.createElement;

export default function BlogPost(props) {
    const { article } = props;

    return h(Layout, props,
        h('article', { className: 'article-card' },
            h('div', { className: 'article-content' },
                h('div', { className: 'entry-meta' },
                    h('span', { className: 'entry-meta-item' }, article.publishedAtDisplay),
                ),
                h('h1', null, article.title),
                article.paragraphs.map((paragraph, index) => h('p', { key: index }, paragraph)),
                h('div', { className: 'game-details-actions' },
                    h('a', { href: props.blogUrl, className: 'btn-arcade btn-blue btn-small' }, '← Wszystkie wpisy'),
                    h('a', { href: props.catalogUrl, className: 'btn-arcade btn-dark btn-small' }, 'Katalog gier'),
                ),
            ),
        ),
    );
}
