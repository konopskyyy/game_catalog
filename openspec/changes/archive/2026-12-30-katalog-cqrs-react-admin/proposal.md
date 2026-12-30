# Propozycja: Katalog w architekturze CQRS z Reactowym panelem zarządzania

## Why

Obecny katalog ma kontroler z bezpośrednim dostępem do repozytorium Doctrine, jeden obiekt gatunku `genre`, brak użytkowników i brak interfejsu zarządzania grami. Przebudowa wprowadza architekturę warstwową i CQRS jako jedno źródło logiki dla strony publicznej, panelu, formularzy React i komend CLI, oraz przygotowuje model pod serwis Poziom Jeden.

## What Changes

- Przeniesienie kodu do czterech warstw w `src/`: `Domain`, `Application`, `Infrastructure` i `Presentation`, z zależnościami skierowanymi do wewnątrz.
- Wprowadzenie CQRS na Symfony Messenger: szyna `command.bus` z middleware `validation` i `doctrine_transaction` oraz szyna `query.bus` dla odczytów.
- Dodanie encji `User` (wyłącznie `id`, `email`, hash hasła, `roles`) z logowaniem i wylogowaniem oraz rolami `ROLE_USER` i `ROLE_ADMIN`; relacja jeden użytkownik — wiele gier (`Game.owner`).
- Zastąpienie pola `genre` kolekcją `types` (klucze wartości ze słownika `DictionaryEntry` dla `key = 'type'`); filtr katalogu `genre` zostaje zastąpiony filtrem `type`.
- Dodanie słownika klucz–wartość `DictionaryEntry` z walidacją dozwolonych typów gry i zarządzaniem słownikiem w `/admin`.
- Przebudowa katalogu, strony szczegółów i formularzy na nowy model typów; zachowanie Turbo Frame `games` i Stimulus `filter-form`.
- Dodanie panelu twórcy `/panel` oraz panelu administratora `/admin` z formularzami dodawania, edycji i usuwania gier w całości w React (`assets/react/controllers/*.js`, `React.createElement`, bez JSX, z `Turbo.visit` po sukcesie).
- Dodanie endpointów JSON dla formularzy React (CSRF, błędy walidacji pól w kodzie `422`, kontrola uprawnień właściciel/admin przez votera i w handlerach) oraz uploadu okładek do `public/uploads/covers/`.
- Dodanie komend CLI dla gier i słownika korzystających z tych samych szyn CQRS.
- Aktualizacja fixtures (użytkownicy, słownik typów, 12 gier z `types` i `owner`) oraz synchronizacja instalatora `install.sh` i `README.md` z nową architekturą.

## Capabilities

### New Capabilities
- `architektura-cqrs`: warstwy kodu i kierunek zależności, szyny `command.bus` i `query.bus`, obsługa poleceń i zapytań przez wspólne handlery oraz komendy CLI działające na szynach.
- `uwierzytelnianie-i-uzytkownicy`: encja `User` z minimalnym zestawem pól, logowanie i wylogowanie z CSRF, role `ROLE_USER`/`ROLE_ADMIN`, dostęp do `/panel` i `/admin`, relacja właściciela gry.
- `slownik-i-typy-gier`: encja `DictionaryEntry` (`id`, `key`, `value`), kolekcja `Game.types` dla klucza `type`, walidacja wartości ze słownika, zarządzanie wartościami `type` w `/admin` i etykiety typów w interfejsie.
- `panel-admina-i-formularze-react`: panel twórcy i administratora, komponenty React dla listy, formularzy gier i usuwania, endpointy JSON wołające szyny CQRS, walidacja błędów pól w JSON, CSRF, uprawnienia i upload okładek.

### Modified Capabilities
- `katalog-gier`: karta gry prezentuje typy `.type-pill` zamiast gatunku, nagłówek i stopka mają markę Poziom Jeden oraz linki uwierzytelniania i paneli, pusty stan reaguje na `type`.
- `filtrowanie-i-sortowanie`: filtr `genre` zostaje zastąpiony filtrem `type` (parametr `type`, select `name="type"`, pasek `.type-chips`), etykiety typów pochodzą ze słownika, liczniki liczą gry posiadające dany typ w `types`.
- `szczegoly-gry`: metadane i okruszki pokazują typy gry z linkami `type=...` oraz etykietami słownika, a gry podobne wybierane są po wspólnym typie zamiast po polu `genre`.
- `model-i-dane-gier`: encja `App\Domain\Entity\Game` ma `types` (json) i `owner` zamiast `genre`, walidacja `types` i slugów, migracje tworzą tabele `users` i `dictionary_entries`, fixtures w `App\Infrastructure\DataFixtures` tworzą użytkowników, słownik i 12 gier z właścicielami, a zestaw testów obejmuje nowe ścieżki i model.
- `turbo-stimulus-i-assety`: importmapa obejmuje lokalne paczki React i `@symfony/ux-react`, a `app.js` rejestruje komponenty React przed uruchomieniem Stimulus.
- `srodowisko-docker-i-instalator`: `install.sh` buduje także tabele użytkowników i słownika, słownik typów, użytkowników fixtures i gry z `types` oraz `owner_id`, i uruchamia pełny zestaw testów bez sztywnego limitu liczby testów.

## Impact

- Kod PHP przenoszony jest z `src/Entity`, `src/Repository`, `src/Controller`, `src/DataFixtures` do warstw `src/Domain`, `src/Application`, `src/Infrastructure`, `src/Presentation`; stare katalogi znikają.
- Konfiguracja zmienia się w `config/packages/doctrine.yaml`, `messenger.yaml`, `security.yaml`, `react.yaml` oraz `config/services.yaml`.
- Bazy `game_catalog` i `game_catalog_test` wymagają przebudowy schematu przez migracje (kolumna `genre` jest usuwana na rzecz `types`); usunięcie bazy deweloperskiej nie powoduje utraty danych spoza fixtures.
- Kolumna `community` (bool, domyślnie `false`) jest dodawana do modelu `Game` i migracji już w tej zmianie, natomiast filtr `community=1` oraz pasmo grupy na `/gry` zostają wdrożone w kolejnej zmianie strony grupy.
- Frontend pozostaje bez Node.js i bez `package.json`; komponenty React są czystymi modułami ES z `React.createElement`.
