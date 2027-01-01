import React, { useState } from 'react';

const h = React.createElement;
const LIMIT = 8;

export default function TagPicker({ tags, knownTags, onChange, inputProps }) {
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const normalize = (tag) => tag.trim().toLocaleLowerCase('pl');
    const chosen = tags.map(normalize);
    const suggestions = knownTags
        .filter((tag) => !chosen.includes(normalize(tag)) && normalize(tag).includes(normalize(query)))
        .slice(0, LIMIT);
    const isNew = '' !== normalize(query) && ![...tags, ...knownTags].map(normalize).includes(normalize(query));

    const add = (text) => {
        const tag = knownTags.find((known) => normalize(known) === normalize(text)) ?? text.trim();
        if (tag && !chosen.includes(normalize(tag))) {
            onChange([...tags, tag]);
        }
        setQuery('');
    };

    const onKeyDown = (event) => {
        if ('Enter' === event.key || ',' === event.key) {
            event.preventDefault();
            add(query);
        } else if ('Escape' === event.key) {
            setOpen(false);
        }
    };

    // Typed text is not lost when the user goes straight to the save button.
    const onBlur = (event) => {
        if (!event.currentTarget.contains(event.relatedTarget)) {
            add(query);
            setOpen(false);
        }
    };

    return h('div', { className: 'tag-picker', onBlur },
        tags.length > 0 && h('ul', { className: 'tag-chosen' }, tags.map((tag) => h('li', { key: tag },
            h('button', {
                type: 'button',
                className: 'tag',
                'aria-label': `Usuń tag ${tag}`,
                onClick: () => onChange(tags.filter((other) => other !== tag)),
            }, `${tag} ×`),
        ))),
        h('input', {
            ...inputProps,
            type: 'search',
            autoComplete: 'off',
            placeholder: 'Szukaj tagu lub wpisz nowy',
            maxLength: 60,
            value: query,
            onFocus: () => setOpen(true),
            onChange: (event) => {
                setQuery(event.target.value);
                setOpen(true);
            },
            onKeyDown,
        }),
        open && (suggestions.length > 0 || isNew) && h('div', { className: 'tag-suggestions', role: 'group', 'aria-label': 'Podpowiedzi tagów' },
            suggestions.map((tag) => h('button', { key: tag, type: 'button', className: 'tag', onClick: () => add(tag) }, tag)),
            isNew && h('button', { type: 'button', className: 'tag tag-new', onClick: () => add(query) }, `+ Dodaj „${query.trim()}”`),
        ),
    );
}
