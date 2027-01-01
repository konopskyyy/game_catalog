# Tasks

- [x] 1.1 Dodać akapity dokumentów do propsów stopki i wspólny kontekst otwierania popupów; weryfikacja: `tests/Controller/LegalControllerTest.php`, `tests/Controller/RegistrationControllerTest.php`.
- [x] 1.2 Dodać modal dokumentu prawnego z zamykaniem przyciskiem, tłem i klawiszem Escape oraz podpiąć go w stopce i rejestracji; weryfikacja: `make lint`, obserwacja w przeglądarce.
- [x] 2.1 Dodać `SiteSettingsProvider::analytics()` z walidacją identyfikatorów i przekazać dane do propsów; weryfikacja: `tests/Controller/SettingsControllerTest.php`.
- [x] 2.2 Zastąpić skrypty Twig znacznikiem weryfikacji Google i dodać baner cookies z przełącznikami oraz ładowanie skryptów po zgodzie; weryfikacja: `tests/Controller/SettingsControllerTest.php`, obserwacja w przeglądarce.
- [x] 2.3 Dodać link „Ustawienia cookies” w stopce, style popupu i banera oraz zaktualizować testy; weryfikacja: `make test`.
- [x] 3.1 Zsynchronizować OpenSpec, zaktualizować README i AGENTS.md oraz wygenerować `install.sh`; weryfikacja: walidacja OpenSpec, `make qa`.
