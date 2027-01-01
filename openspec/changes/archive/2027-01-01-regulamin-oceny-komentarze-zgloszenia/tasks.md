# Tasks

- [x] 1.1 Rozbudować fixtures regulaminu do co najmniej 12 akapitów i dodać migrację aktualizującą treść; weryfikacja: `tests/Controller/LegalControllerTest.php`.
- [x] 1.2 Dodać fixtures newslettera oraz encje i fixtures ocen, komentarzy i zgłoszeń; weryfikacja: `tests/Domain/ModelTest.php`, `make fixtures`.
- [x] 2.1 Dodać migrację, repozytoria, komendy i zapytania CQRS dla ocen, komentarzy i zgłoszeń; weryfikacja: `tests/Application/BusTest.php`.
- [x] 2.2 Dodać endpointy JSON z CSRF, rolą i limitami żądań oraz listę zgłoszeń w panelu admina; weryfikacja: `tests/Controller/GameCommunityTest.php`.
- [x] 3.1 Dodać komponenty React `GameRating`, `GameComments`, `GameReport`, `ReportsManager` i style Poziom Jeden; weryfikacja: `tests/Controller/GameControllerTest.php`, `tests/Controller/GameCommunityTest.php`.
- [x] 3.2 Zsynchronizować OpenSpec, zaktualizować README, AGENTS.md i `openspec/config.yaml` oraz wygenerować `install.sh`; weryfikacja: walidacja OpenSpec, `make test`, `make qa`.
