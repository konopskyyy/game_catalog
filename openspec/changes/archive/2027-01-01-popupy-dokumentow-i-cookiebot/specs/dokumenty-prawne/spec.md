## MODIFIED Requirements

### Requirement: Odnośniki do dokumentów w stopce i przy rejestracji

Props wspólne stron SHALL zawierać `footer.documents` z opublikowanymi dokumentami w kolejności `sortOrder`, obejmujące `slug`, `title`, `url` i `paragraphs`. Stopka i formularz rejestracji SHALL otwierać dokumenty w popupie, a odnośnik `<a href="/dokumenty/{slug}">` zostaje jako działający fallback. Formularz rejestracji SHALL nadal zawierać odnośnik `regulationsUrl` do `/dokumenty/regulamin`.

#### Scenario: Stopka pokazuje dokumenty z bazy

- **WHEN** klient pobiera `/rejestracja` lub `/gry`
- **THEN** props `footer.documents` zawierają Regulamin, Politykę prywatności i Politykę cookies z adresami `/dokumenty/...` oraz listą akapitów każdego dokumentu.

#### Scenario: Rejestracja linkuje regulamin

- **WHEN** klient otwiera `/rejestracja`
- **THEN** props `regulationsUrl` wskazują `/dokumenty/regulamin`, a komponent `Register` zawiera odnośnik z tym adresem i atrybutem `href`.

### Requirement: Popup dokumentu prawnego

Kliknięcie dokumentu w stopce, przy rejestracji lub w banerze cookies SHALL otwierać popup z tytułem i akapitami dokumentu bez przeładowania strony. Popup MUST zamykać się przyciskiem „Zamknij”, kliknięciem tła i klawiszem Escape, mieć atrybuty `role="dialog"`, `aria-modal="true"` oraz `aria-labelledby`. Trasa `/dokumenty/{slug}` MUST nadal renderować pełną stronę dokumentu.

#### Scenario: Otwarcie i zamknięcie popupu

- **WHEN** użytkownik kliknie „Regulamin” w stopce, a następnie naciśnie Escape lub kliknie tło popupu
- **THEN** popup pokazuje tytuł i akapity dokumentu, a po zamknięciu znika bez zmiany adresu strony.

#### Scenario: Dokument jako bezpośrednia strona

- **WHEN** klient otworzy bezpośrednio `/dokumenty/regulamin`
- **THEN** otrzymuje kod `200`, komponent `LegalDocument` i pełną treść dokumentu.
