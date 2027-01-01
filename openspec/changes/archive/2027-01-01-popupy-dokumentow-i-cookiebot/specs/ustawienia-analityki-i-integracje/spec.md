## MODIFIED Requirements

### Requirement: Skrypty analityczne i link Patronite na stronach

Props wspólne SHALL zawierać `analytics` z identyfikatorami GA4, GTM, Meta Pixel, Hotjar i Clarity przefiltrowanymi przez wzorce po stronie serwera. Skrypty tych integracji MUST być ładowane przez React tylko po zgodzie użytkownika. Funkcja Twig `google_site_verification_meta()` SHALL wstawiać wyłącznie bezpieczny znacznik weryfikacji Google. Stopka SHALL pokazywać link Patronite z poprawnego adresu HTTP lub HTTPS.

#### Scenario: Brak skryptów śledzących przed decyzją

- **WHEN** klient pobiera HTML strony `/gry` z zapisanymi identyfikatorami integracji
- **THEN** HTML nie zawiera skryptów GA4, GTM, Meta Pixel, Hotjar ani Clarity, a props `analytics` zawierają poprawne identyfikatory.

#### Scenario: Link Patronite w stopce

- **WHEN** ustawienie `support.patronite_url` ma poprawny adres
- **THEN** props `footer.patroniteUrl` zawierają ten adres, a stopka renderuje odnośnik „Patronite”.

#### Scenario: Niepoprawne dane nie trafiają do HTML ani propsów

- **WHEN** w bazie znajduje się wartość niezgodna ze wzorcem identyfikatora
- **THEN** props `analytics` mają pustą wartość dla tego pola, a stopka pomija link do Patronite.

## ADDED Requirements

### Requirement: Baner zgód cookies z przełącznikami kategorii

Serwis SHALL pokazywać przy pierwszej wizycie baner zgód cookies z przełącznikami: niezbędne (zawsze włączone i wyłączone z edycji), analityczne (GA4, GTM, Hotjar, Clarity) oraz marketingowe (Meta Pixel). Baner MUST mieć przyciski „Akceptuj wszystkie”, „Odrzuć wszystkie” i „Zapisz wybór”. Wybór SHALL być zapisany w `localStorage`, a link „Ustawienia cookies” w stopce MUST pozwalać go ponownie otworzyć i zmienić.

#### Scenario: Pierwsza wizyta pokazuje baner

- **WHEN** użytkownik bez zapisanego wyboru otwiera stronę serwisu
- **THEN** widzi baner z trzema kategoriami, z których tylko „Niezbędne” jest włączone i zablokowane do zmiany.

#### Scenario: Zmiana zgód z stopki

- **WHEN** użytkownik zapisze wybór, a następnie kliknie „Ustawienia cookies” w stopce
- **THEN** baner otwiera się ponownie z zapisanymi wartościami przełączników, a zapis nowego wyboru nadpisuje `localStorage`.

#### Scenario: Skrypty po zgodzie

- **WHEN** użytkownik włączy i zapisze kategorię analityczną lub marketingową
- **THEN** strona ładuje skrypty należące do włączonych kategorii, a przy wyłączeniu wcześniej udzielonej zgody przeładowuje się bez tych skryptów.
