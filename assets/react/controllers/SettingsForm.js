import React from 'react';

const h = React.createElement;

const FIELDS = [
    { name: 'ga4Id', label: 'Google Analytics 4 (ID pomiaru)', placeholder: 'G-ABC123XYZ', hint: 'Wklej identyfikator zaczynający się od G-.' },
    { name: 'gtmId', label: 'Google Tag Manager', placeholder: 'GTM-ABC123', hint: 'Kontener ładowany w head po zgodzie na analitykę.' },
    { name: 'metaPixelId', label: 'Meta (Facebook) Pixel', placeholder: '1234567890', hint: 'Sam numer piksela, bez prefiksu.' },
    { name: 'hotjarId', label: 'Hotjar', placeholder: '1234567', hint: 'Numeryczny identyfikator witryny.' },
    { name: 'clarityId', label: 'Microsoft Clarity', placeholder: 'abcdefghij', hint: 'Identyfikator projektu Clarity.' },
    { name: 'googleSiteVerification', label: 'Google Search Console', placeholder: 'kod-weryfikacyjny', hint: 'Wartość znacznika google-site-verification.' },
    { name: 'patroniteUrl', label: 'Link do Patronite', placeholder: 'https://patronite.pl/twojprofil', hint: 'Pokazywany w stopce serwisu.' },
];

export default function SettingsForm({ settings, settingsSaveUrl, settingsCsrfToken }) {
    return h('form', { className: 'game-form settings-form', method: 'post', action: settingsSaveUrl },
        h('input', { type: 'hidden', name: '_csrf_token', 'data-controller': 'csrf-protection', defaultValue: settingsCsrfToken }),
        h('div', { className: 'settings-grid' }, FIELDS.map((field) => h('div', { className: 'field', key: field.name },
            h('label', { htmlFor: `settings-${field.name}` }, field.label),
            h('input', {
                id: `settings-${field.name}`,
                type: field.name === 'patroniteUrl' ? 'url' : 'text',
                name: field.name,
                defaultValue: settings[field.name] ?? '',
                placeholder: field.placeholder,
                maxLength: 255,
            }),
            h('span', { className: 'field-hint' }, field.hint),
        ))),
        h('p', { className: 'form-note' }, 'Puste pole wyłącza daną integrację. Skrypty są ładowane tylko dla poprawnych identyfikatorów i po zgodzie użytkownika.'),
        h('button', { type: 'submit', className: 'btn-arcade btn-green' }, 'Zapisz ustawienia'),
    );
}
