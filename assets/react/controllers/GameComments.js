import React, { useState } from 'react';
import csrfFormData from '../csrfFormData.js';

const h = React.createElement;

export default function GameComments({ comments }) {
    const [content, setContent] = useState('');
    const [message, setMessage] = useState(null);
    const [error, setError] = useState(null);
    const [sending, setSending] = useState(false);
    const items = comments.items ?? [];

    const add = async (event) => {
        event.preventDefault();
        setSending(true);
        setMessage(null);
        setError(null);
        try {
            const data = csrfFormData(comments.csrfToken);
            data.append('content', content);
            const response = await fetch(comments.addUrl, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                setError(result.message ?? 'Nie udało się dodać komentarza.');
                setSending(false);
                return;
            }
            window.location.reload();
        } catch {
            setError('Nie udało się połączyć z serwerem.');
            setSending(false);
        }
    };

    const remove = async (item) => {
        setSending(true);
        setMessage(null);
        setError(null);
        try {
            const data = csrfFormData(comments.csrfToken);
            const response = await fetch(item.deleteUrl, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                setError(result.message ?? 'Nie udało się usunąć komentarza.');
                setSending(false);
                return;
            }
            window.location.reload();
        } catch {
            setError('Nie udało się połączyć z serwerem.');
            setSending(false);
        }
    };

    return h('section', { className: 'arcade-panel game-comments', 'aria-labelledby': 'game-comments-title' },
        h('div', { className: 'panel-head' },
            h('h2', { id: 'game-comments-title' }, 'Komentarze'),
            h('span', { className: 'comment-count' }, `${items.length}`),
        ),
        items.length > 0
            ? h('ul', { className: 'comment-list' }, items.map((item) => h('li', { className: 'comment-item', key: item.id },
                h('div', { className: 'comment-meta' },
                    h('strong', null, item.authorEmail),
                    h('time', { dateTime: item.createdAt }, item.createdAtDisplay),
                ),
                h('p', { className: 'comment-content' }, item.content),
                item.canDelete && h('button', {
                    type: 'button',
                    className: 'btn-arcade btn-red btn-small',
                    disabled: sending,
                    onClick: () => remove(item),
                }, 'Usuń komentarz'),
            )))
            : h('p', { className: 'form-note' }, 'Brak komentarzy. Dodaj pierwszy.'),
        comments.canComment
            ? h('form', { className: 'game-form comment-form', onSubmit: add },
                message && h('p', { className: 'flash flash-success', role: 'status' }, message),
                error && h('p', { className: 'flash flash-error', role: 'alert' }, error),
                h('div', { className: 'field' },
                    h('label', { htmlFor: 'comment-content' }, 'Twój komentarz'),
                    h('textarea', {
                        id: 'comment-content',
                        name: 'content',
                        rows: 4,
                        maxLength: 1000,
                        required: true,
                        value: content,
                        onChange: (event) => setContent(event.target.value),
                    }),
                ),
                h('button', { type: 'submit', className: 'btn-arcade btn-green btn-small', disabled: sending }, sending ? 'Dodawanie…' : 'Dodaj komentarz'),
            )
            : h('p', { className: 'form-note' },
                'Zaloguj się, aby dodać komentarz. ',
                comments.loginUrl && h('a', { href: comments.loginUrl }, 'Zaloguj się'),
            ),
    );
}
