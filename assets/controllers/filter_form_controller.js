import { Controller } from '@hotwired/stimulus';

const DEBOUNCE_MS = 350;
const FOCUS_KEY = 'indieshelf.filterFocus';

/**
 * Automatycznie wysyła formularz filtrów do Turbo Frame:
 * - przy wpisywaniu w wyszukiwarkę (debounce, z zachowaniem fokusu kursora),
 * - przy zmianie listy gatunku lub sortowania.
 */
export default class extends Controller {
    static targets = ['query'];

    connect() {
        if (sessionStorage.getItem(FOCUS_KEY) === '1' && this.hasQueryTarget) {
            sessionStorage.removeItem(FOCUS_KEY);
            const input = this.queryTarget;
            input.focus();
            const len = input.value.length;
            try {
                input.setSelectionRange(len, len);
            } catch {
                // input[type=search] w niektórych przeglądarkach może ignorować selectionRange
            }
        }
    }

    disconnect() {
        clearTimeout(this.timeout);
    }

    onQueryInput() {
        clearTimeout(this.timeout);
        this.timeout = setTimeout(() => this.submitForm(), DEBOUNCE_MS);
    }

    submitForm() {
        if (document.activeElement === this.element.querySelector('input[type="search"]')) {
            sessionStorage.setItem(FOCUS_KEY, '1');
        }

        this.element.requestSubmit();
    }
}
