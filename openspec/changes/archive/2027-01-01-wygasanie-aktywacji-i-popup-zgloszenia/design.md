## Decyzje

- Termin ważności jest kolumną w `users`, obok tokenu. Osobna encja tokenu nie daje tu nic więcej.
- Ponowna rejestracja zachowuje ważny token i przedłuża termin. Po terminie powstaje nowy token.
- Wysłane wcześniej odnośniki dostają 24 godziny od migracji.
- Strona 500 to samodzielny szablon `error500.html.twig` bez bazy danych i Reacta, bo to one mogą być przyczyną błędu. Symfony używa go tylko przy wyłączonym debug.
- Popup zgłoszenia używa stylów popupu dokumentów prawnych.
