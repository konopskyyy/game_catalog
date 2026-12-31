import React, { useState } from 'react';
import Layout from './Layout.js';

const h = React.createElement;

const TEXT_FIELDS = [
    { name: 'title', label: 'Tytuł', maxLength: 180 },
    { name: 'slug', label: 'Adres URL (slug)', maxLength: 200 },
    { name: 'tagline', label: 'Zajawka', maxLength: 255 },
    { name: 'developer', label: 'Twórca', maxLength: 150 },
];

export default function GameForm({ game, types, csrfToken, submitUrl, heading, backUrl, ...ui }) {
    const [values, setValues] = useState({
        title: game?.title ?? '',
        slug: game?.slug ?? '',
        tagline: game?.tagline ?? '',
        developer: game?.developer ?? '',
        description: game?.description ?? '',
        tags: game?.tags.join(', ') ?? '',
        releaseDate: game?.releaseDate ?? '',
        storeUrl: game?.storeUrl ?? '',
    });
    const [selected, setSelected] = useState(game?.types ?? []);
    const [featured, setFeatured] = useState(game?.featured ?? false);
    const [cover, setCover] = useState(null);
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
        Object.entries(values).forEach(([name, value]) => {
            if (name !== 'tags') {
                data.append(name, value);
            }
        });
        values.tags.split(',').map((tag) => tag.trim()).filter(Boolean).forEach((tag) => data.append('tags[]', tag));
        selected.forEach((type) => data.append('types[]', type));
        data.append('featured', featured ? '1' : '0');
        if (cover) {
            data.append('coverImage', cover);
        }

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
    const bind = (name) => ({
        value: values[name],
        onChange: (event) => setValues({ ...values, [name]: event.target.value }),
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
                TEXT_FIELDS.map(({ name, label, maxLength }) => field(name, label, (props) => h('input', { ...props, ...bind(name), type: 'text', maxLength }))),
                field('description', 'Opis (akapity oddziel pustą linią)', (props) => h('textarea', { ...props, ...bind('description'), rows: 8 })),
                h('fieldset', { className: 'field', 'aria-invalid': errors.types ? 'true' : undefined },
                    h('legend', null, 'Typy'),
                    h('div', { className: 'type-options' }, types.map((type) => h('label', { key: type.value },
                        h('input', { type: 'checkbox', name: 'types[]', value: type.value, checked: selected.includes(type.value), onChange: () => toggle(type.value) }),
                        ` ${type.label}`,
                    ))),
                    errors.types && h('p', { className: 'form-error' }, errors.types.join(' ')),
                ),
                field('tags', 'Tagi (po przecinku)', (props) => h('input', { ...props, ...bind('tags'), type: 'text' })),
                field('releaseDate', 'Data premiery', (props) => h('input', { ...props, ...bind('releaseDate'), type: 'date' })),
                field('storeUrl', 'Adres sklepu (opcjonalnie)', (props) => h('input', { ...props, ...bind('storeUrl'), type: 'url', maxLength: 255 })),
                field('coverImage', 'Okładka (PNG, JPEG, WebP lub SVG, do 2 MB)', (props) => h('input', {
                    ...props,
                    type: 'file',
                    accept: 'image/png,image/jpeg,image/webp,image/svg+xml',
                    onChange: (event) => setCover(event.target.files[0] ?? null),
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
