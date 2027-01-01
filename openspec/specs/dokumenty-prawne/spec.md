## Purpose

Zdolność opisuje dokumenty prawne przechowywane w bazie danych, ich publiczne strony pod `/dokumenty/{slug}`, popup otwierany z interfejsu oraz odnośniki do dokumentów w stopce, przy rejestracji i w banerze cookies.

## Requirements

### Requirement: Dokumenty prawne w bazie i ich strony

Encja `LegalDocument` SHALL mapować tabelę `legal_documents` z polami `id` (UUID v7), `slug`, `title`, `content`, `sortOrder` i `published`. Fixtures SHALL zawierać regulamin z co najmniej 12 akapitami oraz krótkie politykę prywatności i politykę cookies. Trasa `GET /dokumenty/{slug}` SHALL renderować komponent `LegalDocument`, a nieznany lub nieopublikowany dokument MUST zwracać `404`.

#### Scenario: Długi regulamin na stronie

- **WHEN** klient otwiera `/dokumenty/regulamin`
- **THEN** otrzymuje kod `200`, komponent `LegalDocument` i co najmniej 12 akapitów treści regulaminu.

#### Scenario: Dokument z bazy na stronie

- **WHEN** klient otwiera `/dokumenty/polityka-cookies`
- **THEN** otrzymuje kod `200`, komponent `LegalDocument` i akapity z bazy.

#### Scenario: Nieznany dokument

- **WHEN** klient otwiera `/dokumenty/nie-istnieje`
- **THEN** serwer odpowiada kodem `404`.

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

### Requirement: Przewijanie treści popupu

W popupie dokumentu SHALL przewijać się tylko treść, a nagłówek z przyciskiem zamknięcia pozostaje widoczny. Suwak MUST mieścić się wewnątrz ramki popupu i używać kolorów Poziom Jeden.

#### Scenario: Długi regulamin

- **WHEN** użytkownik przewinie regulamin w popupie
- **THEN** tytuł i przycisk zamknięcia pozostają na miejscu.
