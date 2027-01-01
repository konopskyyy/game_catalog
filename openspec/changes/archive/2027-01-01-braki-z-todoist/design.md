## Decyzje

- Nazwa typu jest w słowniku, bo admin dodaje typy bez zmian w repozytorium. Pliki `translations/` tego nie pozwalają.
- Magazynem jest SeaweedFS. MinIO nie udostępnia już obrazów Docker do pobrania.
- Pliki są publiczne do odczytu i podawane przez nginx pod `/media/`. nginx obsługuje zakresy bajtów, których wideo potrzebuje.
- Walidator wskazuje klasę komunikatu, a middleware działa po `validation` i przed transakcją.
