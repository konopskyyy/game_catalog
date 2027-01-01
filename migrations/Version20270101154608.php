<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101154608 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Długi regulamin serwisu z sekcjami wymagającymi przewijania';
    }

    public function up(Schema $schema): void
    {
        $paragraphs = [
            'Regulamin serwisu Poziom Jeden określa zasady korzystania z katalogu gier, bloga, newslettera oraz kont użytkowników. Korzystanie z serwisu oznacza akceptację niniejszego regulaminu w wersji opublikowanej w dniu wejścia na stronę.',
            'Serwis Poziom Jeden jest prowadzony przez grupę twórców gier niezależnych. Katalog prezentuje informacje o grach, w tym tytuł, okładkę, opis, twórcę, datę premiery, typy, tagi oraz opcjonalny odnośnik do sklepu. Dane w katalogu mogą pochodzić od twórców gier oraz z publicznie dostępnych źródeł.',
            'Korzystanie z katalogu, bloga i publicznych stron serwisu nie wymaga zakładania konta. Założenie konta jest dobrowolne i służy zarządzaniu własnymi grami w panelu twórcy, dodawaniu komentarzy oraz ocenianiu gier. Konto może prowadzić wyłącznie osoba, która ukończyła 16 lat lub posiada zgodę opiekuna prawnego.',
            'Rejestracja konta wymaga podania adresu e-mail i ustawienia hasła oraz aktywacji konta odnośnikiem przesłanym w wiadomości e-mail. Użytkownik zobowiązuje się podać prawdziwy adres e-mail i chronić hasło. O wszelkich podejrzeniach nieuprawnionego dostępu do konta należy poinformować zespół przez adres supportu.',
            'Twórca gry może dodawać i aktualizować wyłącznie gry, do których posiada prawa lub odpowiednie upoważnienie. Dodając okładkę, opis, tagi i odnośnik do sklepu, twórca zapewnia, że treści te nie naruszają praw osób trzecich, nie zawierają wirusów ani niedozwolonych skryptów i są zgodne z prawem.',
            'Zabronione jest publikowanie treści obraźliwych, dyskryminujących, nawołujących do przemocy, pornograficznych, oszukańczych oraz naruszających prawo. Zabronione jest również podszywanie się pod inne osoby, twórców lub wydawców gier, a także manipulowanie ocenami, komentarzami i statystykami serwisu.',
            'Zalogowany użytkownik może oceniać gry w skali od 1 do 5 gwiazdek. Jedna ocena użytkownika na grę jest zapisywana i może być zmieniona w każdej chwili. Średnia ocena jest wyliczana z aktualnych ocen wszystkich użytkowników i ma charakter informacyjny, a redakcja nie gwarantuje jej bezstronności.',
            'Zalogowany użytkownik może dodawać komentarze do gier oraz usuwać własne komentarze. Administrator może usunąć każdy komentarz naruszający regulamin lub prawo. Komentarze nie mogą zawierać danych osobowych osób trzecich, linków do szkodliwych stron ani treści reklamowych niezwiązanych z grą.',
            'Każdy użytkownik, zarówno gość, jak i osoba zalogowana, może wysłać zgłoszenie dotyczące gry, wybierając powód, opisując problem i podając adres e-mail do kontaktu. Zgłoszenie trafia do bazy serwisu i wiadomości e-mail do supportu. Zespół może poprosić o dodatkowe informacje, jeżeli opis jest niepełny.',
            'Treści przesyłane przez użytkowników, w tym opisy gier, komentarze, zgłoszenia i wiadomości, są przechowywane w sposób zgodny z polityką prywatności. Użytkownik udziela serwisowi niewyłącznej, nieodpłatnej licencji na wyświetlanie przesłanych treści w serwisie w zakresie potrzebnym do świadczenia usługi.',
            'Serwis może zawierać odnośniki do zewnętrznych sklepów i stron twórców. Poziom Jeden nie odpowiada za dostępność, ceny, regulaminy ani treść zewnętrznych stron. Zakup gry odbywa się bezpośrednio u jej wydawcy lub w sklepie wskazanym przez twórcę, na zasadach określonych przez ten sklep.',
            'Administrator może czasowo ograniczyć dostęp do serwisu, usunąć treść lub zablokować konto w przypadku naruszenia regulaminu, zagrożenia bezpieczeństwa, obowiązku prawnego albo prac technicznych. W miarę możliwości użytkownik otrzymuje informację o podjętej decyzji drogą e-mailową.',
            'Użytkownik może w każdej chwili zażądać usunięcia konta lub sprostowania swoich danych, kontaktując się przez adres supportu. Usunięcie konta nie wpływa na wcześniej opublikowane treści anonimowe ani na zgłoszenia przekazane do supportu, które mogą być przechowywane przez okres niezbędny do obsługi sprawy.',
            'Regulamin może być zmieniany w przypadku zmiany funkcji serwisu, przepisów prawa lub zasad bezpieczeństwa. Nowa wersja jest publikowana w serwisie z datą wejścia w życie. Dalsze korzystanie z serwisu po opublikowaniu zmiany oznacza akceptację nowego brzmienia regulaminu. W sprawach nieuregulowanych zastosowanie mają przepisy prawa polskiego.',
        ];

        $this->addSql(
            "UPDATE legal_documents SET content = ? WHERE slug = 'regulamin' AND content LIKE 'Regulamin — Lorem ipsum%'",
            [implode("\n\n", $paragraphs)],
        );
    }

    public function down(Schema $schema): void
    {
        $content = 'Regulamin — Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.'
            ."\n\nUt enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur."
            ."\n\nExcepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.";

        $this->addSql("UPDATE legal_documents SET content = ? WHERE slug = 'regulamin'", [$content]);
    }
}
