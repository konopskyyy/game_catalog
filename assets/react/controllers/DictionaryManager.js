import React from 'react';

const h = React.createElement;

export default function DictionaryManager({ entries, dictionaryAddUrl, dictionaryCsrfToken }) {
    return h('div', { className: 'dictionary-manager' },
        h('ul', { className: 'dictionary-list' }, entries.map((entry) =>
            h('li', { key: entry.id },
                h('span', null, `${entry.label} (${entry.value})`),
                h('form', { method: 'post', action: entry.deleteUrl },
                    h('input', { type: 'hidden', name: '_csrf_token', value: dictionaryCsrfToken }),
                    h('button', { type: 'submit', className: 'btn-arcade btn-red btn-small' }, 'Usuń'),
                ),
            ),
        )),
        h('form', { className: 'dictionary-form', method: 'post', action: dictionaryAddUrl },
            h('input', { type: 'hidden', name: '_csrf_token', value: dictionaryCsrfToken }),
            h('label', { htmlFor: 'dictionary-value' }, 'Nowy typ (wartość)'),
            h('input', { id: 'dictionary-value', type: 'text', name: 'value', required: true }),
            h('label', { htmlFor: 'dictionary-label' }, 'Nazwa po polsku (opcjonalnie)'),
            h('input', { id: 'dictionary-label', type: 'text', name: 'label', maxLength: 60 }),
            h('button', { type: 'submit', className: 'btn-arcade btn-green btn-small' }, 'Dodaj typ'),
        ),
    );
}
