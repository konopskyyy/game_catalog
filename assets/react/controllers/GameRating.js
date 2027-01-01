import React, { useState } from 'react';
import csrfFormData from '../csrfFormData.js';

const h = React.createElement;
const VALUES = [1, 2, 3, 4, 5];

export default function GameRating({ rating }) {
    const [current, setCurrent] = useState(rating.userRating ?? 0);
    const [summary, setSummary] = useState({ average: rating.average, count: rating.count });
    const [message, setMessage] = useState(null);
    const [error, setError] = useState(null);
    const [sending, setSending] = useState(false);

    const vote = async (value) => {
        setSending(true);
        setMessage(null);
        setError(null);
        try {
            const data = csrfFormData(rating.csrfToken);
            data.append('value', String(value));
            const response = await fetch(rating.rateUrl, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                setError(result.message ?? 'Nie udało się zapisać oceny.');
            } else {
                const updated = result.rating ?? {};
                setCurrent(updated.userRating ?? value);
                setSummary({
                    average: updated.average ?? summary.average,
                    count: updated.count ?? summary.count,
                });
                setMessage(result.message ?? 'Zapisano ocenę.');
            }
        } catch {
            setError('Nie udało się połączyć z serwerem.');
        }
        setSending(false);
    };

    const countLabel = 1 === summary.count ? '1 głos' : `${summary.count} głosów`;
    const averageLabel = null !== summary.average && summary.count > 0
        ? `Średnia: ${Number(summary.average).toFixed(1)} / 5 (${countLabel})`
        : 'Brak ocen. Bądź pierwszy!';

    return h('section', { className: 'arcade-panel game-rating', 'aria-labelledby': 'game-rating-title' },
        h('div', { className: 'panel-head' },
            h('h2', { id: 'game-rating-title' }, 'Ocena gry'),
        ),
        h('p', { className: 'rating-summary' }, averageLabel),
        rating.canRate
            ? h(React.Fragment, null,
                h('div', { className: 'rating-buttons', role: 'group', 'aria-label': 'Wybierz ocenę od 1 do 5' },
                    VALUES.map((value) => h('button', {
                        key: value,
                        type: 'button',
                        className: value <= current ? 'rating-star is-active' : 'rating-star',
                        'aria-label': `Oceń na ${value} z 5`,
                        'aria-pressed': current === value ? 'true' : 'false',
                        disabled: sending,
                        onClick: () => vote(value),
                    },
                        h('svg', { viewBox: '0 0 48 48', 'aria-hidden': 'true' },
                            h('path', { d: 'M24 2l6.5 13.6 14.9 2-10.9 10.3 2.8 14.8L24 35.500 10.700 42.700l2.800-14.800L2.600 17.600l14.900-2z' }),
                            h('text', { x: 24, y: 26 }, value),
                        ),
                    )),
                ),
                current > 0 && h('p', { className: 'form-note' }, `Twoja ocena: ${current} / 5`),
            )
            : h('p', { className: 'form-note' },
                'Zaloguj się, aby ocenić grę. ',
                rating.loginUrl && h('a', { href: rating.loginUrl }, 'Zaloguj się'),
            ),
        message && h('p', { className: 'flash flash-success', role: 'status' }, message),
        error && h('p', { className: 'flash flash-error', role: 'alert' }, error),
    );
}
