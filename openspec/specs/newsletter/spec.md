# newsletter Specification

## Purpose

Zdolność określa zapis na newsletter z potwierdzeniem mailowym i wypis z niego: formularz na każdej stronie, wiadomości z odnośnikami oraz ochronę przed nadużyciami.

## Requirements

### Requirement: Formularz newslettera na każdej stronie

System SHALL wyświetlać nad stopką każdej strony formularz z polem e-mail, przyciskiem zapisu i możliwością przełączenia na wypis. Wynik SHALL pojawiać się w formularzu bez przeładowania strony.

#### Scenario: Gość widzi formularz

- **WHEN** gość otwiera `/gry`
- **THEN** nad stopką widzi formularz „Newsletter” z przyciskami „Zapisz mnie” i „Chcę się wypisać”.

#### Scenario: Niepoprawny adres

- **WHEN** klient wyśle `POST /newsletter` z adresem `abc`
- **THEN** serwer odpowiada `422` z komunikatem błędu pola `email` i nie wysyła wiadomości.

### Requirement: Zapis z potwierdzeniem mailowym

`POST /newsletter` SHALL zapisać adres (małymi literami) jako niepotwierdzony i wysłać wiadomość z odnośnikiem potwierdzenia. Odpowiedź SHALL być taka sama dla adresu nowego, niepotwierdzonego i potwierdzonego.

#### Scenario: Nowy adres

- **WHEN** klient wyśle nowy adres z ważnym tokenem CSRF
- **THEN** powstaje niepotwierdzony zapis i wychodzi jedna wiadomość z odnośnikiem `/newsletter/potwierdz/{token}`.

#### Scenario: Adres już potwierdzony

- **WHEN** klient wyśle adres, który jest potwierdzony
- **THEN** odpowiedź jest taka sama, drugi zapis nie powstaje, a wiadomość zawiera odnośnik wypisu.

### Requirement: Potwierdzenie zapisu

Otwarcie odnośnika potwierdzenia SHALL pokazać przycisk i niczego nie zmieniać. Dopiero `POST` SHALL potwierdzić zapis i wysłać wiadomość powitalną z odnośnikiem wypisu.

#### Scenario: Potwierdzenie przyciskiem

- **WHEN** odbiorca otworzy odnośnik i naciśnie „Potwierdzam zapis”
- **THEN** zapis jest potwierdzony i wychodzi wiadomość powitalna.

#### Scenario: Nieznany token

- **WHEN** klient otwiera odnośnik z nieznanym tokenem
- **THEN** serwer odpowiada `404`.

### Requirement: Wypis z newslettera

System SHALL wysyłać odnośnik wypisu na żądanie z formularza tylko adresom z listy, z identyczną odpowiedzią dla pozostałych. `POST` na `/newsletter/wypisz/{token}` SHALL usunąć adres z bazy.

#### Scenario: Prośba o wypis

- **WHEN** klient wyśle `POST /newsletter/wypisz` z adresem z listy
- **THEN** wychodzi wiadomość z odnośnikiem `/newsletter/wypisz/{token}`.

#### Scenario: Prośba dla nieznanego adresu

- **WHEN** klient wyśle adres spoza listy
- **THEN** odpowiedź jest taka sama i nie wychodzi żadna wiadomość.

#### Scenario: Wypis przyciskiem

- **WHEN** odbiorca otworzy odnośnik wypisu i naciśnie „Wypisz mnie”
- **THEN** rekord zostaje usunięty, a sam adres można zapisać ponownie.

### Requirement: Ochrona przed nadużyciami

Formularze newslettera SHALL wymagać tokenu CSRF, a `POST /newsletter` i `POST /newsletter/wypisz` SHALL przyjmować najwyżej 5 żądań na 15 minut z jednego adresu IP. Odnośniki w wiadomościach MUST pochodzić z `DEFAULT_URI`.

#### Scenario: Przekroczony limit

- **WHEN** klient wyśle szóste żądanie zapisu w ciągu 15 minut
- **THEN** serwer odpowiada `429` i nie wysyła wiadomości.

#### Scenario: Zły token CSRF

- **WHEN** żądanie ma nieprawidłowy `_csrf_token`
- **THEN** serwer odpowiada `403`.

#### Scenario: Podrobiony nagłówek Host

- **WHEN** żądanie zapisu ma nagłówek `Host: evil.example`
- **THEN** odnośnik w wiadomości nadal zaczyna się od `DEFAULT_URI`.
