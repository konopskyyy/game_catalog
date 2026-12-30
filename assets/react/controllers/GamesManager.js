import React, { useState } from 'react';
import * as Turbo from '@hotwired/turbo';

const h = React.createElement;

export default function GamesManager({ games, isAdmin, csrfToken }) {
    const [error, setError] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const remove = async (game) => {
        if (!window.confirm(`Usunąć grę „${game.title}”?`)) {
            return;
        }
        setDeleting(game.id);
        setError(null);

        const data = new FormData();
        data.append('_csrf_token', csrfToken);
        try {
            const response = await fetch(game.deleteUrl, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            if (response.ok) {
                // reload the current page: /admin must stay on /admin
                Turbo.visit(window.location.pathname, { action: 'replace' });
                return;
            }
            const result = await response.json();
            setError(result.message ?? 'Nie udało się usunąć gry.');
        } catch {
            setError('Nie udało się połączyć z serwerem.');
        }
        setDeleting(null);
    };

    if (games.length === 0) {
        return h('p', null, 'Nie masz jeszcze żadnej gry.');
    }

    return h(React.Fragment, null,
        error && h('p', { className: 'form-error', role: 'alert' }, error),
        h('ul', { className: 'manager-list' }, games.map((game) => h('li', { key: game.id },
            h('img', { src: game.coverUrl, alt: '', width: 48, height: 67 }),
            h('div', { className: 'manager-info' },
                h('a', { href: game.viewUrl }, h('strong', null, game.title)),
                h('span', null, [game.typeLabels.join(', '), isAdmin ? game.ownerEmail : null].filter(Boolean).join(' · ')),
            ),
            h('a', { href: game.editUrl, className: 'btn btn-ghost' }, 'Edytuj'),
            h('button', { type: 'button', className: 'btn btn-ghost', disabled: deleting === game.id, onClick: () => remove(game) }, 'Usuń'),
        ))),
    );
}
