## ADDED Requirements

### Requirement: Popupy i baner zgód w stylu Poziom Jeden

Modal dokumentu prawnego i baner zgód cookies SHALL być komponentami React z `React.createElement` w `assets/react/controllers/`, ostylowanymi w `assets/styles/app.css` grubymi czarnymi ramkami, twardym cieniem i kolorami motywu. Modal MUST wyświetlać się nad treścią z przyciemnionym tłem, a baner MUST zajmować dolny obszar ekranu i dostosowywać się do telefonu.

#### Scenario: Modal nad treścią

- **WHEN** użytkownik otworzy dokument prawny w popupie
- **THEN** modal ma `position: fixed`, tło przykrywa stronę, a treść przewija się w obrębie okna.

#### Scenario: Responsywny baner cookies

- **WHEN** strona jest wyświetlana na ekranie o szerokości do 680 px
- **THEN** przyciski i przełączniki banera układają się pionowo i pozostają w całości widoczne.
