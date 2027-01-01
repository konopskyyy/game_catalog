# oceny-komentarze-i-zgloszenia Specification

## Purpose

Zdolność opisuje oceny i komentarze zalogowanych użytkowników oraz zgłoszenia gier do supportu i ich obsługę w panelu administratora.

## Requirements

### Requirement: Model ocen, komentarzy i zgłoszeń gier

System SHALL przechowywać oceny w tabeli `game_ratings`, komentarze w `game_comments`, a zgłoszenia w `game_reports`. Encje MUST mieć identyfikatory UUID v7, relację do gry z kaskadowym usunięciem oraz pola wymagane przez funkcje. Ocena SHALL być unikalna dla pary gra i użytkownik.

#### Scenario: Migracja tworzy tabele społeczności

- **WHEN** wykonane zostaną migracje od zera
- **THEN** w bazie istnieją tabele `game_ratings`, `game_comments` i `game_reports` z kluczami obcymi do `games` i `users`.

#### Scenario: Fixtures zawierają dane społeczności

- **WHEN** załadowane zostaną fixtures
- **THEN** istnieją przykładowe oceny, komentarze, zgłoszenia oraz potwierdzony i niepotwierdzony subskrybent newslettera.

### Requirement: Oceny gier przez zalogowanych użytkowników

Zalogowany użytkownik SHALL móc dodać lub zmienić ocenę gry w skali 1-5 przez `POST /gry/{slug}/ocena`. Endpoint MUST wymagać `ROLE_USER`, CSRF `game_rating` i limitu żądań. Propsy szczegółów gry SHALL zawierać średnią, liczbę głosów i ocenę użytkownika, a gość MUST widzieć odnośnik do logowania.

#### Scenario: Gość nie może ocenić gry

- **WHEN** gość wyśle żądanie oceny z nagłówkiem `Accept: application/json`
- **THEN** serwer odpowiada kodem `401`, a liczba ocen się nie zmienia.

#### Scenario: Zalogowany użytkownik zmienia ocenę

- **WHEN** zalogowany użytkownik zapisze ocenę 5 z poprawnym tokenem CSRF
- **THEN** serwer zapisuje wartość, a `GET /gry/{slug}` pokazuje zaktualizowaną średnią, liczbę głosów i ocenę użytkownika.

#### Scenario: Walidacja, CSRF i limit ocen

- **WHEN** ocena jest poza zakresem, token CSRF jest błędny lub limit zostanie przekroczony
- **THEN** serwer odpowiada odpowiednio kodem `422`, `403` lub `429`.

### Requirement: Komentarze do gier dla zalogowanych użytkowników

Zalogowany użytkownik SHALL móc dodać komentarz przez `POST /gry/{slug}/komentarze` i usunąć własny przez `POST /gry/{slug}/komentarze/{id}/usun`; administrator MUST móc usunąć każdy komentarz. Endpointy MUST wymagać `ROLE_USER`, CSRF `game_comment`, a dodawanie także limitu żądań. Treść MUST być walidowana i renderowana jako tekst.

#### Scenario: Dodanie komentarza i widoczność

- **WHEN** zalogowany użytkownik wyśle poprawny komentarz z tokenem CSRF
- **THEN** komentarz trafia do bazy, a `GET /gry/{slug}` zawiera go na liście z autorem i datą.

#### Scenario: Gość widzi zachętę do logowania

- **WHEN** gość otworzy stronę gry
- **THEN** propsy komentarzy mają pusty token CSRF i adres logowania, a gość nie może wysłać komentarza.

#### Scenario: Ochrona własności i walidacji

- **WHEN** użytkownik usunie cudzy komentarz, wyśle pustą treść lub zbyt długi komentarz
- **THEN** serwer odpowiada odpowiednio kodem `403` lub `422` i nie zmienia nieuprawnionego komentarza.

### Requirement: Zgłaszanie gier do supportu

Gość i zalogowany użytkownik SHALL móc wysłać zgłoszenie gry przez `POST /gry/{slug}/zgloszenia` z powodem, opisem i e-mailem kontaktowym. Endpoint MUST wymagać CSRF `game_report`, limitu żądań i pola honeypot. Zgłoszenie SHALL trafić do bazy oraz wiadomości e-mail do supportu.

#### Scenario: Zgłoszenie gościa trafia do bazy i maila

- **WHEN** gość wyśle poprawne zgłoszenie z tokenem CSRF
- **THEN** powstaje rekord `GameReport` bez reportera, a poczta zawiera wiadomość na adres supportu.

#### Scenario: Honeypot i błędne dane

- **WHEN** żądanie wypełni pole `website`, ma błędny e-mail lub błędny token CSRF
- **THEN** honeypot kończy się sukcesem bez zapisu, a błędne dane zwracają odpowiednio `422` lub `403`.

### Requirement: Obsługa zgłoszeń w panelu administratora

Panel `/admin` SHALL wyświetlać listę zgłoszeń z grą, powodem, opisem, e-mailem i statusem. Administrator MUST móc oznaczyć zgłoszenie jako obsłużone przez `POST /admin/zgloszenia/{id}/obsluz` z CSRF `game_report`; zwykły użytkownik MUST otrzymać `403`.

#### Scenario: Administrator oznacza zgłoszenie jako obsłużone

- **WHEN** administrator wyśle formularz obsługi zgłoszenia z poprawnym tokenem CSRF
- **THEN** zgłoszenie ma status `resolved`, a `/admin` pokazuje komunikat sukcesu.

#### Scenario: Ochrona panelu zgłoszeń

- **WHEN** zwykły użytkownik lub żądanie z błędnym tokenem próbuje obsłużyć zgłoszenie
- **THEN** serwer odpowiada kodem `403` i status zgłoszenia się nie zmienia.

### Requirement: Popup zgłoszenia gry

Strona gry SHALL pokazywać czerwony przycisk „Zgłoś problem z grą”. Kliknięcie MUST otworzyć popup z formularzem zgłoszenia. Popup SHALL zamykać się przyciskiem, kliknięciem w tło i klawiszem Escape.

#### Scenario: Otwarcie i zamknięcie popupu

- **WHEN** użytkownik kliknie czerwony przycisk, a potem naciśnie Escape
- **THEN** popup z formularzem otwiera się, a potem zamyka bez zmiany adresu strony.

### Requirement: Formularze społeczności po zalogowaniu

Zalogowany użytkownik SHALL móc ocenić grę, dodać komentarz i wysłać zgłoszenie po zalogowaniu formularzem. Żądania MUST przechodzić ochronę CSRF. Każda z pięciu gwiazdek SHALL pokazywać swoją cyfrę.

#### Scenario: Ocena po zalogowaniu

- **WHEN** zalogowany użytkownik kliknie gwiazdkę z cyfrą 4
- **THEN** serwer zapisuje ocenę 4.
