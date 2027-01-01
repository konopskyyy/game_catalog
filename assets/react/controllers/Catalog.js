import React, { useEffect, useRef, useState } from 'react';
import Layout from './Layout.js';

const h = React.createElement;

const FOCUS_KEY = 'poziomjeden.filterFocus';

function gameWord(count) {
    if (count === 1) {
        return 'grę';
    }
    const last = count % 10;
    const lastTwo = count % 100;
    if (last >= 2 && last <= 4 && (lastTwo < 12 || lastTwo > 14)) {
        return 'gry';
    }
    return 'gier';
}

function submit(form) {
    if (!form) {
        return;
    }
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
}

export default function Catalog(props) {
    const {
        games, total, page, pageCount, types, chipAllUrl, pages, prevUrl, nextUrl,
        filters, sorts, clearUrl,
    } = props;
    const [values, setValues] = useState({
        q: filters.q,
        type: filters.type,
        sort: filters.sort,
    });
    const formRef = useRef(null);
    const timerRef = useRef(null);
    const queryRef = useRef(null);

    useEffect(() => {
        // The automatic submit reloads the document, so give the focus back to the search field.
        if (sessionStorage.getItem(FOCUS_KEY) === '1') {
            sessionStorage.removeItem(FOCUS_KEY);
            const input = queryRef.current;
            input.focus();
            input.setSelectionRange(input.value.length, input.value.length);
        }

        return () => clearTimeout(timerRef.current);
    }, []);

    const sendLater = () => {
        if (timerRef.current !== null) {
            clearTimeout(timerRef.current);
        }
        timerRef.current = setTimeout(() => {
            timerRef.current = null;
            if (document.activeElement === queryRef.current) {
                sessionStorage.setItem(FOCUS_KEY, '1');
            }
            submit(formRef.current);
        }, 350);
    };

    const sendNow = (event) => {
        if (timerRef.current !== null) {
            clearTimeout(timerRef.current);
            timerRef.current = null;
        }
        submit(event.target.form);
    };

    const activeType = types.find((item) => item.value === filters.type);
    const bannerTitle = activeType ? `Katalog: ${activeType.label}` : 'Katalog gier indie';

    return h(Layout, props,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Poziom Jeden'),
            h('h1', { className: 'pixel-font' }, bannerTitle),
            h('p', { className: 'banner-desc' }, 'Odkryj gry polskich twórców niezależnych. Filtruj po typach, sortuj i wybierz kolejną przygodę.'),
        ),
        h('form', {
            ref: formRef,
            className: 'filter-form',
            method: 'get',
            action: props.catalogUrl,
            role: 'search',
            'aria-label': 'Filtry katalogu',
        },
            h('div', { className: 'filter-field filter-search' },
                h('label', { htmlFor: 'filter-q' }, 'Szukaj gry'),
                h('input', {
                    id: 'filter-q',
                    ref: queryRef,
                    type: 'search',
                    name: 'q',
                    value: values.q,
                    placeholder: 'Tytuł, twórca lub zajawka…',
                    onChange: (event) => {
                        setValues({ ...values, q: event.target.value });
                        sendLater();
                    },
                }),
            ),
            h('div', { className: 'filter-field' },
                h('label', { htmlFor: 'filter-type' }, 'Typ gry'),
                h('select', {
                    id: 'filter-type',
                    name: 'type',
                    value: values.type,
                    onChange: (event) => {
                        setValues({ ...values, type: event.target.value });
                        sendNow(event);
                    },
                },
                    h('option', { value: '' }, 'Wszystkie typy'),
                    types.map((type) => h('option', { key: type.value, value: type.value }, `${type.label} (${type.count})`)),
                ),
            ),
            h('div', { className: 'filter-field' },
                h('label', { htmlFor: 'filter-sort' }, 'Sortowanie'),
                h('select', {
                    id: 'filter-sort',
                    name: 'sort',
                    value: values.sort,
                    onChange: (event) => {
                        setValues({ ...values, sort: event.target.value });
                        sendNow(event);
                    },
                },
                    Object.entries(sorts).map(([key, label]) => h('option', { key, value: key }, label)),
                ),
            ),
            h('div', { className: 'filter-actions' },
                h('button', { type: 'submit', className: 'btn-arcade btn-red' }, 'Filtruj'),
                clearUrl && h('a', { href: clearUrl, className: 'btn-arcade btn-yellow' }, 'Wyczyść'),
            ),
        ),
        h('div', { className: 'type-chips', 'aria-label': 'Typy gier' },
            h('a', {
                href: chipAllUrl,
                className: filters.type === '' ? 'chip chip-active' : 'chip',
                'aria-current': filters.type === '' ? 'true' : undefined,
            }, 'Wszystkie'),
            types.map((type) => h('a', {
                key: type.value,
                href: type.url,
                className: filters.type === type.value ? 'chip chip-active' : 'chip',
                'aria-current': filters.type === type.value ? 'true' : undefined,
            }, `${type.label} (${type.count})`)),
        ),
        h('div', { className: 'results-bar' },
            h('p', { className: 'results-count' }, total === 0 ? 'Brak gier spełniających kryteria' : `Znaleziono ${total} ${gameWord(total)}`),
            activeType && h('span', { className: 'active-filter' }, `Typ: ${activeType.label}`),
            h('span', { className: 'active-filter' }, `Sortowanie: ${sorts[filters.sort]}`),
            h('span', { className: 'active-filter' }, `Strona ${page} z ${pageCount}`),
        ),
        total === 0
            ? h('section', { className: 'empty-state' },
                h('h2', { className: 'pixel-font' }, 'Nie znaleźliśmy takiej gry'),
                h('p', null, 'Spróbuj innej frazy lub wyczyść filtry, aby zobaczyć wszystkie gry katalogu.'),
                h('a', { href: props.catalogUrl, className: 'btn-arcade btn-blue' }, 'Pokaż wszystkie gry'),
            )
            : h('section', { className: 'games-grid', 'aria-label': 'Gry' },
                games.map((game) => h('article', { className: 'game-card', key: game.slug },
                    game.featured && h('span', { className: 'badge-featured' }, '★ Polecane'),
                    h('a', { href: game.detailUrl, className: 'post-card-thumb' },
                        h('img', { src: game.coverUrl, alt: `Okładka gry ${game.title}`, width: 400, height: 560, loading: 'lazy' }),
                    ),
                    h('div', { className: 'post-card-body' },
                        h('div', { className: 'post-card-meta' },
                            h('span', null, game.releaseYear),
                            game.typeLabels.map((label) => h('span', { className: 'type-pill', key: label }, label)),
                        ),
                        h('h2', { className: 'post-card-title' },
                            h('a', { href: game.detailUrl }, game.title),
                        ),
                        h('p', { className: 'post-card-author' }, game.developer),
                        h('p', { className: 'post-card-excerpt' }, game.tagline),
                        h('a', { href: game.detailUrl, className: 'btn-arcade btn-blue btn-small' }, 'Zobacz szczegóły'),
                    ),
                )),
            ),
        pageCount > 1 && h('nav', { className: 'pagination', 'aria-label': 'Stronicowanie' },
            prevUrl
                ? h('a', { href: prevUrl, className: 'page-numbers', rel: 'prev' }, '← Poprzednia')
                : h('span', { className: 'page-numbers is-disabled', 'aria-disabled': 'true' }, '← Poprzednia'),
            pages.map((item) => h('a', {
                key: item.page,
                href: item.url,
                className: item.current ? 'page-numbers current' : 'page-numbers',
                'aria-current': item.current ? 'page' : undefined,
            }, String(item.page))),
            nextUrl
                ? h('a', { href: nextUrl, className: 'page-numbers', rel: 'next' }, 'Następna →')
                : h('span', { className: 'page-numbers is-disabled', 'aria-disabled': 'true' }, 'Następna →'),
        ),
    );
}
