# Tasks

- [x] 1.1 Dodać pola aktywacji i rejestrację konta z mailem; weryfikacja: `tests/Controller/RegistrationControllerTest.php`.
- [x] 1.2 Dodać `UserChecker`, migrację i blokadę logowania nieaktywnego konta; weryfikacja: `make test`.
- [x] 2.1 Dodać moduł `Legal` z encją, migracją, fixtures i stroną `/dokumenty/{slug}`; weryfikacja: `tests/Controller/LegalControllerTest.php`.
- [x] 2.2 Dodać odnośniki do dokumentów w stopce i przy rejestracji; weryfikacja: `tests/Controller/RegistrationControllerTest.php`.
- [x] 3.1 Dodać moduł `Blog` czytający `content/blog/*.md` i trasy `/blog`, `/blog/{slug}`; weryfikacja: `tests/Controller/BlogControllerTest.php` i `tests/Infrastructure/FileBlogRepositoryTest.php`.
- [x] 3.2 Dodać przykładowe artykuły i dyskretny odnośnik w stopce; weryfikacja: `make test`.
- [x] 4.1 Dodać moduł `Settings` z tabelą, komendami i walidacją; weryfikacja: `tests/Controller/SettingsControllerTest.php`.
- [x] 4.2 Dodać formularz ustawień w `/admin`, skrypty analityczne i link Patronite; weryfikacja: `tests/Controller/SettingsControllerTest.php`.
- [x] 5.1 Zaktualizować testy architektury, README, AGENTS.md i OpenSpec; weryfikacja: `make test`, `make lint`.
- [x] 5.2 Wygenerować `install.sh`; weryfikacja: `bin/build-installer.sh`, `make qa`.
