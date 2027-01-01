import React, { useCallback, useEffect, useState } from 'react';
import NewsletterBox from './NewsletterBox.js';
import LegalDocumentModal from './LegalDocumentModal.js';
import CookieConsent from './CookieConsent.js';
import { OPEN_LEGAL_DOCUMENT_EVENT } from './LegalDocumentLink.js';

const h = React.createElement;
const EMPTY_DOCUMENTS = [];

const CLOUDS = [
    { width: '8rem', height: '2.5rem', top: '5rem', opacity: 0.8, animationDuration: '35s' },
    { width: '12rem', height: '3.5rem', top: '15rem', opacity: 0.6, animationDuration: '55s' },
    { width: '10rem', height: '3rem', bottom: '10rem', opacity: 0.7, animationDuration: '45s' },
];

function Logo() {
    return h('svg', { width: 40, height: 40, viewBox: '0 0 40 40', fill: 'none', 'aria-hidden': 'true', focusable: 'false' },
        h('rect', { x: 18, y: 6, width: 8, height: 28, fill: 'var(--m-blue)', stroke: 'black', strokeWidth: 2 }),
        h('rect', { x: 12, y: 6, width: 8, height: 8, fill: 'var(--m-red)', stroke: 'black', strokeWidth: 2 }),
        h('rect', { x: 14, y: 28, width: 16, height: 6, fill: 'var(--m-green)', stroke: 'black', strokeWidth: 2 }),
        h('rect', { x: 22, y: 10, width: 2, height: 4, fill: 'white', fillOpacity: 0.5 }),
    );
}

export default function Layout({ children, ...ui }) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [activeDocument, setActiveDocument] = useState(null);
    const [cookieSettingsRequest, setCookieSettingsRequest] = useState(0);

    const links = [
        { label: 'Katalog gier', url: ui.catalogUrl },
        { label: 'Premiery', url: ui.newestUrl },
        { label: 'Panel twórcy', url: ui.panelUrl },
        { label: 'Admin', url: ui.adminUrl },
        { label: 'Zaloguj', url: ui.loginUrl },
        { label: 'Zarejestruj', url: ui.registerUrl },
    ].filter((link) => link.url);
    const documents = ui.footer?.documents ?? EMPTY_DOCUMENTS;
    const patroniteUrl = ui.footer?.patroniteUrl;
    const openDocument = useCallback((slug) => {
        const document = documents.find((item) => item.slug === slug);
        if (!document) {
            return false;
        }
        setActiveDocument(document);

        return true;
    }, [documents]);
    const closeDocument = useCallback(() => setActiveDocument(null), []);
    const openCookieSettings = useCallback(() => setCookieSettingsRequest((value) => value + 1), []);

    useEffect(() => {
        const listener = (event) => {
            if (event.detail?.slug) {
                openDocument(event.detail.slug);
            }
        };
        window.addEventListener(OPEN_LEGAL_DOCUMENT_EVENT, listener);

        return () => window.removeEventListener(OPEN_LEGAL_DOCUMENT_EVENT, listener);
    }, [openDocument]);

    return h(React.Fragment, null,
            h('a', { className: 'skip-link', href: '#primary' }, 'Przejdź do treści'),
            h('div', { className: 'sky-clouds', 'aria-hidden': 'true' },
                CLOUDS.map((cloud, index) => h('div', { className: 'cloud', key: index, style: cloud })),
            ),
            h('header', { className: 'site-header' },
                h('div', { className: 'pjb-container site-header-inner' },
                    h('div', { className: 'header-inner' },
                        h('div', { className: 'brand' },
                            h('a', { href: ui.homeUrl, className: 'logo-frame floating', 'aria-label': 'Poziom Jeden — strona główna' },
                                h(Logo),
                            ),
                            h('div', null,
                                h('a', { href: ui.homeUrl, className: 'brand-name pixel-font' }, 'Poziom Jeden'),
                                h('span', { className: 'brand-tag' }, 'Katalog gier'),
                            ),
                        ),
                        h('button', {
                            type: 'button',
                            className: 'nav-toggle',
                            'aria-expanded': menuOpen ? 'true' : 'false',
                            'aria-controls': 'pjb-nav',
                            'aria-label': menuOpen ? 'Zamknij menu' : 'Otwórz menu',
                            onClick: () => setMenuOpen(!menuOpen),
                        },
                        h('span'), h('span'), h('span'),
                        ),
                        h('nav', { id: 'pjb-nav', className: menuOpen ? 'main-nav open' : 'main-nav', 'aria-label': 'Menu główne' },
                            h('ul', null,
                                links.map((link) => h('li', { key: link.label },
                                    h('a', { href: link.url, onClick: () => setMenuOpen(false) }, link.label),
                                )),
                                ui.username && h('li', { className: 'nav-user' },
                                    h('span', null, ui.username),
                                ),
                                ui.logoutUrl && h('li', null,
                                    h('form', { method: 'post', action: ui.logoutUrl, className: 'logout-form' },
                                        h('input', { type: 'hidden', name: '_csrf_token', 'data-controller': 'csrf-protection', defaultValue: ui.logoutToken }),
                                        h('button', { type: 'submit', className: 'nav-logout' }, 'Wyloguj'),
                                    ),
                                ),
                            ),
                        ),
                    ),
                ),
            ),
            h('main', { id: 'primary', className: 'site-main' },
                h('div', { className: 'pjb-container' }, children, h(NewsletterBox, ui.newsletter)),
            ),
            h('footer', { className: 'site-footer' },
                h('div', { className: 'pjb-container' },
                    h('div', { className: 'footer-top' },
                        h('div', null,
                            h('div', { className: 'brand', style: { gap: '0.75rem' } },
                                h('div', { className: 'logo-frame footer-logo' }, h(Logo)),
                                h('p', { className: 'footer-brand pixel-font' }, 'Poziom Jeden'),
                            ),
                            h('p', { className: 'footer-desc' }, 'Polska grupa twórców gier niezależnych i katalog ich produkcji.'),
                            h('a', { href: ui.homeUrl, className: 'btn-arcade btn-dark btn-small' }, 'Wróć na stronę główną'),
                        ),
                        h('div', { className: 'footer-widgets' },
                            h('div', { className: 'footer-widget' },
                                h('h3', { className: 'widget-title pixel-font' }, 'Menu'),
                                h('nav', { className: 'footer-nav', 'aria-label': 'Menu stopki' },
                                    h('ul', null,
                                        links.map((link) => h('li', { key: link.label },
                                            h('a', { href: link.url }, link.label),
                                        )),
                                    ),
                                ),
                            ),
                            documents.length > 0 && h('div', { className: 'footer-widget' },
                                h('h3', { className: 'widget-title pixel-font' }, 'Dokumenty'),
                                h('nav', { className: 'footer-nav', 'aria-label': 'Dokumenty prawne' },
                                    h('ul', null,
                                        documents.map((document) => h('li', { key: document.url },
                                            h('a', {
                                                href: document.url,
                                                onClick: (event) => {
                                                    if (openDocument(document.slug)) {
                                                        event.preventDefault();
                                                    }
                                                },
                                            }, document.title),
                                        )),
                                    ),
                                ),
                            ),
                            patroniteUrl && h('div', { className: 'footer-widget' },
                                h('h3', { className: 'widget-title pixel-font' }, 'Wsparcie'),
                                h('nav', { className: 'footer-nav', 'aria-label': 'Wsparcie' },
                                    h('ul', null,
                                        h('li', null,
                                            h('a', { href: patroniteUrl, target: '_blank', rel: 'noopener noreferrer' }, 'Patronite'),
                                        ),
                                    ),
                                ),
                            ),
                        ),
                    ),
                    h('div', { className: 'footer-bottom' },
                        h('p', { style: { margin: 0 } }, `© ${new Date().getFullYear()} Poziom Jeden • Polska Grupa Twórców Gier • Symfony + React`),
                        h('div', { className: 'footer-bottom-links' },
                            ui.blogUrl && h('a', { href: ui.blogUrl, className: 'footer-secret-link' }, 'Blog'),
                            h('button', { type: 'button', className: 'footer-cookie-link', onClick: openCookieSettings }, 'Ustawienia cookies'),
                        ),
                    ),
                ),
            ),
            h(CookieConsent, { analytics: ui.analytics, documents, settingsRequest: cookieSettingsRequest }),
            activeDocument && h(LegalDocumentModal, { document: activeDocument, onClose: closeDocument }),
    );
}
