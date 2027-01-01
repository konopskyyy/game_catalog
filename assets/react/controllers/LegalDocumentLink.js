import React from 'react';

const h = React.createElement;
export const OPEN_LEGAL_DOCUMENT_EVENT = 'poziomjeden:open-legal-document';

export default function LegalDocumentLink({ document, className, children, ...rest }) {
    return h('a', {
        ...rest,
        className,
        href: document.url,
        onClick: (event) => {
            event.preventDefault();
            window.dispatchEvent(new CustomEvent(OPEN_LEGAL_DOCUMENT_EVENT, { detail: { slug: document.slug } }));
        },
    }, children ?? document.title);
}
