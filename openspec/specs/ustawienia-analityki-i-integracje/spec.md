## Purpose

Zdolność opisuje ustawienia analityki, tagów i integracji zarządzane z panelu administratora, baner zgód cookies oraz bezpieczne ładowanie skryptów i linku do Patronite na stronach serwisu.

## Requirements

### Requirement: Ustawienia integracji w panelu administratora

Encja `App\Settings\Domain\Entity\Setting` SHALL mapować tabelę `settings` z unikalnym kluczem i wartością. System SHALL udostępniać w `/admin` formularz `SettingsForm` z polami GA4, GTM, Meta Pixel, Hotjar, Clarity, Google Search Console i Patronite oraz `POST /admin/ustawienia` z CSRF `settings`, dostępny tylko dla `ROLE_ADMIN`. Komenda SHALL walidować format identyfikatorów i usuwać wpisy dla pustych wartości.

#### Scenario: Administrator zapisuje ustawienia

- **WHEN** administrator wyśle poprawne identyfikatory i adres Patronite z ważnym tokenem CSRF
- **THEN** wartości trafiają do tabeli `settings`, a po przekierowaniu `/admin` pokazuje komunikat sukcesu.

#### Scenario: Błędne identyfikatory są odrzucane

- **WHEN** administrator wyśle niepoprawny identyfikator GA4, Meta Pixel lub adres Patronite
- **THEN** serwer nie zapisuje błędnych wartości i pokazuje komunikaty walidacji po polsku.

#### Scenario: Puste pole usuwa ustawienie

- **WHEN** administrator zapisze pustą wartość dla istniejącego klucza
- **THEN** wpis znika z tabeli, a skrypt lub odnośnik nie pojawia się na stronach.

#### Scenario: Ochrona CSRF i ról

- **WHEN** żądanie `POST /admin/ustawienia` pochodzi od gościa, użytkownika bez `ROLE_ADMIN` lub ma błędny token CSRF
- **THEN** serwer odmawia dostępu odpowiednio przekierowaniem do logowania lub kodem `403` i nie zmienia ustawień.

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

### Requirement: Ikonka ustawień cookies

Gdy baner zgód jest zamknięty, strona SHALL pokazywać z boku przycisk z ikonką ciasteczka, który otwiera baner z zapisanym wyborem.

#### Scenario: Zmiana zgód ikonką

- **WHEN** użytkownik z zapisanym wyborem kliknie ikonkę
- **THEN** baner otwiera się z zapisanymi przełącznikami.
