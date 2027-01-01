import React, { useState } from 'react';
import Layout from './Layout.js';
import TagPicker from '../TagPicker.js';

const h = React.createElement;

const TEXT_FIELDS = [
    { name: 'title', label: 'Tytuł', maxLength: 180 },
    { name: 'slug', label: 'Końcówka adresu gry w katalogu (slug)', maxLength: 200 },
    { name: 'tagline', label: 'Zajawka', maxLength: 255 },
    { name: 'developer', label: 'Twórca', maxLength: 150 },
];

// "Wiedźmin 3" becomes "wiedzmin-3".
const slugify = (text) => text.toLocaleLowerCase('pl').replaceAll('ł', 'l').normalize('NFD').replace(/\p{M}/gu, '')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

export default function GameForm({ game, types, knownTags, csrfToken, submitUrl, heading, backUrl, ...ui }) {
    const [values, setValues] = useState({
        title: game?.title ?? '',
        slug: game?.slug ?? '',
        tagline: game?.tagline ?? '',
        developer: game?.developer ?? '',
        description: game?.description ?? '',
        releaseDate: game?.releaseDate ?? '',
        storeUrl: game?.storeUrl ?? '',
    });
    const [selected, setSelected] = useState(game?.types ?? []);
    const [tags, setTags] = useState(game?.tags ?? []);
    const [featured, setFeatured] = useState(game?.featured ?? false);
    const [cover, setCover] = useState(null);
    const [media, setMedia] = useState([]);
    const [removed, setRemoved] = useState([]);
    const [errors, setErrors] = useState({});
    const [message, setMessage] = useState(null);
    const [sending, setSending] = useState(false);

    const submit = async (event) => {
        event.preventDefault();
        setSending(true);
        setErrors({});
        setMessage(null);

        const data = new FormData();
        data.append('_csrf_token', csrfToken);
        Object.entries(values).forEach(([name, value]) => data.append(name, value));
        tags.forEach((tag) => data.append('tags[]', tag));
        selected.forEach((type) => data.append('types[]', type));
        data.append('featured', featured ? '1' : '0');
        if (cover) {
            data.append('coverImage', cover);
        }
        media.forEach((file) => data.append('media[]', file));
        removed.forEach((id) => data.append('removeMedia[]', id));

        try {
            const response = await fetch(submitUrl, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (response.ok) {
                window.location.assign(result.redirect);
                return;
            }
            setErrors(result.errors ?? {});
            setMessage(result.message ?? 'Nie udało się zapisać gry.');
        } catch {
            setMessage('Nie udało się połączyć z serwerem.');
        }
        setSending(false);
    };

    const field = (name, label, control) => h('div', { className: 'field', key: name },
        h('label', { htmlFor: `game-${name}` }, label),
        control({
            id: `game-${name}`,
            name,
            'aria-invalid': errors[name] ? 'true' : undefined,
            'aria-describedby': errors[name] ? `game-${name}-error` : undefined,
        }),
        errors[name] && h('p', { className: 'form-error', id: `game-${name}-error` }, errors[name].join(' ')),
    );
    const change = (name, value) => setValues((current) => {
        const next = { ...current, [name]: value };
        // The slug of a new game follows the title until the user edits it.
        if (!game && name === 'title' && current.slug === slugify(current.title)) {
            next.slug = slugify(value);
        }

        return next;
    });
    const tidy = (name) => {
        if (name === 'slug') {
            change(name, slugify(values.slug));
        } else if (name === 'storeUrl' && /^[^/:\s]+\.[^\s]+$/.test(values.storeUrl.trim())) {
            change(name, `https://${values.storeUrl.trim()}`);
        }
    };
    const bind = (name) => ({
        value: values[name],
        onChange: (event) => change(name, event.target.value),
        onBlur: () => tidy(name),
    });
    const toggle = (value) => setSelected(selected.includes(value) ? selected.filter((type) => type !== value) : [...selected, value]);

    return h(Layout, ui,
        h('section', { className: 'page-banner' },
            h('span', { className: 'page-banner-label pixel-font' }, 'Strefa twórcy'),
            h('h1', { className: 'pixel-font' }, heading),
            h('p', { className: 'banner-desc' }, 'Uzupełnij dane gry i dodaj ją do katalogu Poziom Jeden.'),
        ),
        h('section', { className: 'arcade-panel form-panel' },
            backUrl && h('a', { href: backUrl, className: 'btn-arcade btn-dark btn-small back-link' }, '← Wróć do panelu'),
            h('form', { className: 'game-form', onSubmit: submit, noValidate: true },
                message && h('p', { className: 'flash flash-error', role: 'alert' }, message),
                TEXT_FIELDS.map(({ name, label, maxLength }) => field(name, label, (props) => h(React.Fragment, null,
                    h('input', { ...props, ...bind(name), type: 'text', maxLength }),
                    name === 'slug' && h('p', { className: 'form-note' }, `Strona gry: /gry/${values.slug || '…'}. Adres sklepu lub strony www wpisz w polu „Adres sklepu”.`),
                ))),
                field('description', 'Opis (akapity oddziel pustą linią)', (props) => h('textarea', { ...props, ...bind('description'), rows: 8 })),
                h('fieldset', { className: 'field', 'aria-invalid': errors.types ? 'true' : undefined },
                    h('legend', null, 'Typy'),
                    h('div', { className: 'type-options' }, types.map((type) => h('label', { key: type.value },
                        h('input', { type: 'checkbox', name: 'types[]', value: type.value, checked: selected.includes(type.value), onChange: () => toggle(type.value) }),
                        ` ${type.label}`,
                    ))),
                    errors.types && h('p', { className: 'form-error' }, errors.types.join(' ')),
                ),
                field('tags', 'Tagi', (inputProps) => h(TagPicker, { tags, knownTags, onChange: setTags, inputProps })),
                field('releaseDate', 'Data premiery', (props) => h('input', { ...props, ...bind('releaseDate'), type: 'date' })),
                field('storeUrl', 'Adres sklepu (opcjonalnie)', (props) => h('input', { ...props, ...bind('storeUrl'), type: 'url', maxLength: 255 })),
                field('coverImage', 'Okładka (PNG, JPEG, WebP lub SVG, do 2 MB)', (props) => h('input', {
                    ...props,
                    type: 'file',
                    accept: 'image/png,image/jpeg,image/webp,image/svg+xml',
                    onChange: (event) => setCover(event.target.files[0] ?? null),
                })),
                game?.media.length > 0 && h('fieldset', { className: 'field' },
                    h('legend', null, 'Zapisane screeny i wideo'),
                    h('div', { className: 'media-grid' }, game.media.map((item) => h('label', { key: item.id, className: 'media-item' },
                        item.type === 'video'
                            ? h('video', { src: item.url, preload: 'metadata', muted: true })
                            : h('img', { src: item.url, alt: '' }),
                        h('span', { className: 'checkbox-label' },
                            h('input', {
                                type: 'checkbox',
                                checked: removed.includes(item.id),
                                onChange: () => setRemoved(removed.includes(item.id) ? removed.filter((id) => id !== item.id) : [...removed, item.id]),
                            }),
                            ' Usuń',
                        ),
                    ))),
                ),
                field('media', 'Screeny i wideo (PNG, JPEG, WebP, MP4 lub WebM, do 15 MB, najwyżej 8)', (props) => h('input', {
                    ...props,
                    type: 'file',
                    multiple: true,
                    accept: 'image/png,image/jpeg,image/webp,video/mp4,video/webm',
                    onChange: (event) => setMedia([...event.target.files]),
                })),
                h('label', { className: 'checkbox-label' },
                    h('input', { type: 'checkbox', name: 'featured', checked: featured, onChange: (event) => setFeatured(event.target.checked) }),
                    ' Polecana przez redakcję',
                ),
                h('button', { type: 'submit', className: 'btn-arcade btn-green', disabled: sending }, sending ? 'Zapisywanie…' : 'Zapisz grę'),
            ),
        ),
    );
}
