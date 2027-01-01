import React from 'react';
import LegalDocumentLink from './LegalDocumentLink.js';

const h = React.createElement;
const STORAGE_KEY = 'poziomjeden.cookieConsent';

function readConsent() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw);
        if (typeof parsed !== 'object' || parsed === null || typeof parsed.analytics !== 'boolean' || typeof parsed.marketing !== 'boolean') {
            return null;
        }

        return { analytics: parsed.analytics, marketing: parsed.marketing };
    } catch {
        return null;
    }
}

function saveConsent(consent) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(consent));
    } catch {
        // The choice still applies for the current page when storage is unavailable.
    }
}

function appendExternalScript(id, src) {
    if (document.getElementById(id)) {
        return;
    }
    const script = document.createElement('script');
    script.id = id;
    script.async = true;
    script.src = src;
    document.head.appendChild(script);
}

function appendInlineScript(id, code) {
    if (document.getElementById(id)) {
        return;
    }
    const script = document.createElement('script');
    script.id = id;
    script.text = code;
    document.head.appendChild(script);
}

function loadAnalyticsScripts(config) {
    if (!config) {
        return;
    }

    if (config.ga4Id) {
        const id = encodeURIComponent(config.ga4Id);
        appendExternalScript('consent-ga4-loader', `https://www.googletagmanager.com/gtag/js?id=${id}`);
        appendInlineScript('consent-ga4-init', `window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '${config.ga4Id}');`);
    }

    if (config.gtmId) {
        appendInlineScript('consent-gtm', `(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','${config.gtmId}');`);
    }

    if (config.hotjarId) {
        appendInlineScript('consent-hotjar', `(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:${config.hotjarId},hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r);})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');`);
    }

    if (config.clarityId) {
        appendInlineScript('consent-clarity', `(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})(window,document,"clarity","script","${config.clarityId}");`);
    }
}

function loadMarketingScripts(config) {
    if (!config?.metaPixelId) {
        return;
    }

    appendInlineScript('consent-meta-pixel', `!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init', '${config.metaPixelId}');fbq('track', 'PageView');`);
}

function CookieIcon() {
    return h('svg', { width: 30, height: 30, viewBox: '0 0 32 32', 'aria-hidden': 'true', focusable: 'false' },
        h('path', {
            d: 'M16 2a14 14 0 1 0 14 14 5 5 0 0 1-5-5 5 5 0 0 1-5-5 4 4 0 0 1-4-4Z',
            fill: '#e0a458',
            stroke: '#000',
            strokeWidth: 2.5,
            strokeLinejoin: 'round',
        }),
        [[11, 11], [10, 20], [18, 17], [20, 24]].map(([x, y]) => h('circle', { key: `${x}-${y}`, cx: x, cy: y, r: 2.2, fill: '#5a3418' })),
    );
}

function ToggleRow({ id, label, description, checked, disabled, onChange }) {
    return h('div', { className: 'cookie-toggle' },
        h('label', { htmlFor: id, className: 'cookie-toggle-label' },
            h('span', { className: 'cookie-toggle-text' },
                h('strong', null, label),
                h('span', { className: 'cookie-toggle-hint' }, description),
            ),
            h('input', {
                id,
                type: 'checkbox',
                role: 'switch',
                className: 'cookie-switch',
                checked,
                disabled,
                onChange,
            }),
        ),
    );
}

export default function CookieConsent({ analytics, documents, settingsRequest }) {
    const [initial] = React.useState(() => readConsent());
    const [saved, setSaved] = React.useState(initial);
    const [visible, setVisible] = React.useState(initial === null);
    const [draft, setDraft] = React.useState(initial ?? { analytics: false, marketing: false });

    React.useEffect(() => {
        if (!saved) {
            return;
        }
        if (saved.analytics) {
            loadAnalyticsScripts(analytics);
        }
        if (saved.marketing) {
            loadMarketingScripts(analytics);
        }
    }, [saved, analytics]);

    React.useEffect(() => {
        if (settingsRequest > 0) {
            setDraft(saved ?? { analytics: false, marketing: false });
            setVisible(true);
        }
    }, [settingsRequest]);

    const apply = (next) => {
        const previous = saved;
        saveConsent(next);
        setSaved(next);
        setDraft(next);
        setVisible(false);

        if (previous && ((previous.analytics && !next.analytics) || (previous.marketing && !next.marketing))) {
            window.location.reload();
        }
    };

    if (!visible) {
        return h('button', {
            type: 'button',
            className: 'cookie-fab',
            'aria-label': 'Ustawienia cookies',
            title: 'Ustawienia cookies',
            onClick: () => {
                setDraft(saved ?? { analytics: false, marketing: false });
                setVisible(true);
            },
        }, h(CookieIcon));
    }

    const cookiesDocument = (documents ?? []).find((doc) => doc.slug === 'polityka-cookies');
    const privacyDocument = (documents ?? []).find((doc) => doc.slug === 'polityka-prywatnosci');

    return h('aside', { className: 'cookie-banner', role: 'region', 'aria-label': 'Zgody na pliki cookies' },
        h('div', { className: 'cookie-banner-head' },
            h('h2', { className: 'pixel-font' }, 'Pliki cookies'),
            saved && h('button', {
                type: 'button',
                className: 'modal-close',
                'aria-label': 'Zamknij baner zgód',
                onClick: () => setVisible(false),
            }, '×'),
        ),
        h('p', { className: 'cookie-banner-text' },
            'Używamy plików cookies i skryptów analitycznych oraz marketingowych. Możesz wybrać, na co się zgadzasz. Kategoria „Niezbędne” jest zawsze włączona.',
        ),
        (cookiesDocument || privacyDocument) && h('p', { className: 'cookie-banner-links' },
            cookiesDocument && h(LegalDocumentLink, { document: cookiesDocument }, 'Polityka cookies'),
            cookiesDocument && privacyDocument && ' • ',
            privacyDocument && h(LegalDocumentLink, { document: privacyDocument }, 'Polityka prywatności'),
        ),
        h('div', { className: 'cookie-toggles' },
            h(ToggleRow, {
                id: 'cookie-necessary',
                label: 'Niezbędne',
                description: 'Logowanie, formularze i ochrona CSRF. Zawsze włączone.',
                checked: true,
                disabled: true,
            }),
            h(ToggleRow, {
                id: 'cookie-analytics',
                label: 'Analityczne',
                description: 'Google Analytics 4, Google Tag Manager, Hotjar i Microsoft Clarity.',
                checked: draft.analytics,
                disabled: false,
                onChange: () => setDraft({ ...draft, analytics: !draft.analytics }),
            }),
            h(ToggleRow, {
                id: 'cookie-marketing',
                label: 'Marketingowe',
                description: 'Meta (Facebook) Pixel.',
                checked: draft.marketing,
                disabled: false,
                onChange: () => setDraft({ ...draft, marketing: !draft.marketing }),
            }),
        ),
        h('div', { className: 'cookie-banner-actions' },
            h('button', {
                type: 'button',
                className: 'btn-arcade btn-green btn-small',
                onClick: () => apply({ analytics: true, marketing: true }),
            }, 'Akceptuj wszystkie'),
            h('button', {
                type: 'button',
                className: 'btn-arcade btn-red btn-small',
                onClick: () => apply({ analytics: false, marketing: false }),
            }, 'Odrzuć wszystkie'),
            h('button', {
                type: 'button',
                className: 'btn-arcade btn-blue btn-small',
                onClick: () => apply(draft),
            }, 'Zapisz wybór'),
        ),
    );
}
