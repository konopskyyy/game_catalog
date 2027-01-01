<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\DataFixtures;

use App\Auth\Domain\Entity\User;
use App\Auth\Infrastructure\DataFixtures\UserFixtures;
use App\Catalog\Dictionary\Infrastructure\DataFixtures\DictionaryFixtures;
use App\Catalog\Game\Domain\Entity\Game;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture implements DependentFixtureInterface
{
    #[\Override]
    public function getDependencies(): array
    {
        return [UserFixtures::class, DictionaryFixtures::class];
    }

    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $games = [
            [
                'title' => 'Hollow Knight',
                'slug' => 'hollow-knight',
                'tagline' => 'Mroczna, rysowana wersja klasyki metroidvanii w zapadłym królestwie owadów.',
                'description' => "Hollow Knight przenosi gracza do podziemnego Hallownest — królestwa pełnego zapomnianych tuneli, starożytnych tajemnic i nietypowych mieszkańców.\n\nEksploracja jest tu nierozerwalnie związana z precyzyjną walką i zdobywaniem nowych zdolności, które otwierają wcześniej niedostępne zakątki mapy. Gra słynie z ręcznie rysowanej oprawy, muzyki Christophera Larkina i klimatu samotnej wyprawy.",
                'developer' => 'Team Cherry',
                'types' => ['metroidvania', 'action'],
                'owner' => 'admin@poziomjeden.pl',
                'tags' => ['Metroidvania', 'Soulslike', 'Atmosferyczna', 'Eksploracja'],
                'releaseDate' => '2017-02-24',
                'storeUrl' => 'https://store.steampowered.com/app/367520/Hollow_Knight/',
                'featured' => true,
            ],
            [
                'title' => 'Celeste',
                'slug' => 'celeste',
                'tagline' => 'Precyzyjna platformówka o zdobywaniu góry i pracy nad sobą.',
                'description' => "Pomóż Madeline wdrapać się na szczyt góry Celeste w jednej z najlepiej zaprojektowanych platformówek ostatnich lat.\n\nKontrolki reagują z chirurgiczną dokładnością, ekrany są zbudowane jak małe, intelektualne układy, a historia o niepokoju i samoakceptacji potrafi poruszyć nie mniej niż wyzwania zręcznościowe. Dzięki opcjonalnym trybom pomocniczym grę może przeżyć każdy.",
                'developer' => 'Extremely OK Games',
                'types' => ['platformer'],
                'owner' => 'dev@poziomjeden.pl',
                'tags' => ['Platformówka', 'Trudna', 'Pixel art', 'Wciągająca'],
                'releaseDate' => '2018-01-25',
                'storeUrl' => 'https://store.steampowered.com/app/504230/Celeste/',
                'featured' => true,
            ],
            [
                'title' => 'Hades',
                'slug' => 'hades',
                'tagline' => 'Roguelike akcji z piekła rodem — w dosłownym tego słowa znaczeniu.',
                'description' => "Zagreus, syn Hadesa, usiłuje wyrwać się z podziemnego królestwa greckich zaświatów. Każda próba ucieczki to dynamiczna mieszanka ulepszeń broni, błogosławieństw olimpijskich bogów i losowych zestawień przeciwników.\n\nHades zdobył m.in. pierwszą w historii nagrodę Hugo dla gry wideo, a fabuła toczy się także między kolejnymi podejściami — śmierć naprawdę prowadzi do czegoś ciekawego.",
                'developer' => 'Supergiant Games',
                'types' => ['roguelike', 'action'],
                'owner' => 'dev2@poziomjeden.pl',
                'tags' => ['Roguelike', 'Hack and slash', 'Mitologia', 'Szybka akcja'],
                'releaseDate' => '2020-09-17',
                'storeUrl' => 'https://store.steampowered.com/app/1145360/Hades/',
                'featured' => true,
            ],
            [
                'title' => 'Stardew Valley',
                'slug' => 'stardew-valley',
                'tagline' => 'Spokojna farma, mieszkańcy doliny Pelikan i ulubiona gra dla relaksu.',
                'description' => "Dziedziczysz zaniedbane pole po dziadku i zaczynasz życie na wsi. Sadzisz uprawy, hodujesz zwierzęta, spędzasz czas w kopalniach, łowisz ryby i poznajesz ponad trzydzieści postaci z dolinnych miasteczek.\n\nStardew Valley przez lata rozrastało się o darmowe aktualizacje autora (Eric Barone, ConcernedApe) o nowe regiony, umiejętności i systemy produkcyjne.",
                'developer' => 'ConcernedApe',
                'types' => ['simulation'],
                'owner' => 'dev@poziomjeden.pl',
                'tags' => ['Farma', 'Relaks', 'Pixel art', 'Kooperacja'],
                'releaseDate' => '2016-02-26',
                'storeUrl' => 'https://store.steampowered.com/app/413150/Stardew_Valley/',
                'featured' => true,
            ],
            [
                'title' => 'Dead Cells',
                'slug' => 'dead-cells',
                'tagline' => 'Nieustanna pętla śmierci i powrotów na wyspie pełnych zmutowanych potworów.',
                'description' => "Rogue-lite z płynną, widowiskową walką, w której każdą broń można zestawiać w szalone kombinacje, a każdy bieg przez proceduralnie łączone komnaty wygląda inaczej.\n\nSzybkie tempo, ogromny arsenał i seria świetnych dodatków sprawiają, że Dead Cells potrafi wciągnąć na dziesiątki godzin.",
                'developer' => 'Motion Twin / Evil Empire',
                'types' => ['roguelike', 'action'],
                'owner' => 'dev@poziomjeden.pl',
                'tags' => ['Roguelike', 'Metroidvania', 'Akcja', 'Pixel art'],
                'releaseDate' => '2018-08-07',
                'storeUrl' => 'https://store.steampowered.com/app/588650/Dead_Cells/',
                'featured' => false,
            ],
            [
                'title' => 'Undertale',
                'slug' => 'undertale',
                'tagline' => 'Gra RPG, w której wcale nie musisz zabijać nikogo — nawet gdy jest to strasznie trudne.',
                'description' => "Małe dziecko wpada do podziemnego świata pełnych potworów. Klasyczna turowa walka miesza się tu z minigrami zręcznościowymi w duchu bullet hell i systemem Sparing/Mercy, który pozwala rozmawiać z przeciwnikami zamiast walczyć.\n\nPamiętaj tylko, że gra naprawdę pamięta, co zrobiłeś.",
                'developer' => 'Toby Fox',
                'types' => ['rpg'],
                'owner' => 'dev2@poziomjeden.pl',
                'tags' => ['RPG', 'Retro', 'Historia', 'Zaskakująca'],
                'releaseDate' => '2015-09-15',
                'storeUrl' => 'https://store.steampowered.com/app/391540/Undertale/',
                'featured' => false,
            ],
            [
                'title' => 'Cuphead',
                'slug' => 'cuphead',
                'tagline' => 'Rysowana ręcznie opowieść o chciwości, diabolicznych paktach i niezwykłych bossach.',
                'description' => "Każda klatka animacji w Cuphead powstawała tradycyjną kreską na papierze i celuloidzie — efekt przypomina krótkie filmy z lat 30. XX wieku.\n\nPod spodem kryje się twarda walka z bossami wymagająca refleksu, nauki wzorców ruchu i perfekcyjnego parowania. Grać można w pojedynkę albo we dwóch na jednej kanapie.",
                'developer' => 'Studio MDHR',
                'types' => ['action'],
                'owner' => 'dev@poziomjeden.pl',
                'tags' => ['Shoot em up', 'Trudna', 'Kreskówka', 'Współpraca'],
                'releaseDate' => '2017-09-29',
                'storeUrl' => 'https://store.steampowered.com/app/268910/Cuphead/',
                'featured' => false,
            ],
            [
                'title' => 'Slay the Spire',
                'slug' => 'slay-the-spire',
                'tagline' => 'Kultowa fuzja karcianki i roguelike’a — wspinaczka po wieży pełnej kombinacji.',
                'description' => "Budujesz własną talię karta po karcie podczas wspinaczki po kolejnych piętrach Wieży. Odkryjesz wrogów, relikwie zmieniające zasady gry i synergie, dzięki którym pozornie złe połączenie kart potrafi zniszczyć ostatniego bossa w jednej turze.\n\nGra, od której zaczął się boom na deckbuildery roguelike.",
                'developer' => 'Mega Crit',
                'types' => ['strategy', 'roguelike'],
                'owner' => 'dev2@poziomjeden.pl',
                'tags' => ['Karciana', 'Roguelike', 'Taktyka', 'Deckbuilding'],
                'releaseDate' => '2019-01-23',
                'storeUrl' => 'https://store.steampowered.com/app/646570/Slay_the_Spire/',
                'featured' => true,
            ],
            [
                'title' => 'Terraria',
                'slug' => 'terraria',
                'tagline' => 'Dwuwymiarowy piaskownicowy świat: kuj, kopi, buduj i walcz z gigantycznymi oczami.',
                'description' => "Terraria wydaje się na pierwszy rzut oka „2D Minecraftem”, ale szybko pokazuje własny charakter: setki przedmiotów, warsztaty, paskudne i komiczne bossy, eventy oraz niekończąca się eksploracja bioma ziemskiego i podziemnego.\n\nPełna gra dla jednej osoby, wspólnej paczki przyjaciół lub budowania miast NPC.",
                'developer' => 'Re-Logic',
                'types' => ['action', 'simulation'],
                'owner' => 'dev2@poziomjeden.pl',
                'tags' => ['Sandbox', 'Survival', 'Pixel art', 'Crafting'],
                'releaseDate' => '2011-05-16',
                'storeUrl' => 'https://store.steampowered.com/app/105600/Terraria/',
                'featured' => false,
            ],
            [
                'title' => 'Ori and the Blind Forest',
                'slug' => 'ori-and-the-blind-forest',
                'tagline' => 'Malownicza metroidvania o lesie, magii i odwadze małego strażnika duchów.',
                'description' => "Ori and the Blind Forest łączy piękną, neonowo-malowaną oprawę graficzną z emocjonalną muzyką i płynnym platformowaniem, które wymaga jednocześnie refleksu i kreatywności.\n\nTo historia o nadziei i poświęceniu, opowiedziana niemal bez słów — z wyjątkowo wzruszającym prologiem.",
                'developer' => 'Moon Studios',
                'types' => ['metroidvania'],
                'owner' => 'admin@poziomjeden.pl',
                'tags' => ['Metroidvania', 'Platformówka', 'Oprawa graficzna', 'Historia'],
                'releaseDate' => '2015-03-11',
                'storeUrl' => 'https://store.steampowered.com/app/261570/Ori_and_the_Blind_Forest/',
                'featured' => false,
            ],
            [
                'title' => 'Disco Elysium — The Final Cut',
                'slug' => 'disco-elysium',
                'tagline' => 'Detektywistyczne RPG bez walki, w którym największe potwory mieszkają w Twojej głowie.',
                'description' => "Jesteś zdemoralizowanym, dotkniętym amnezją detektywem w dzielnicy Martinaase, gdzie ciało powieszonego człowieka staje się pretekstem do odkrycia politycznych i prywatnych tajemnic całego miasta.\n\nZamiast paska życia rzucasz kośćmi przeciwko 24 osobowościom wewnątrz własnego umysłu — od Logiki i Empatii po Fizyczny Instrument i Odmienność.",
                'developer' => 'ZA/UM',
                'types' => ['rpg'],
                'owner' => 'admin@poziomjeden.pl',
                'tags' => ['Detektywistyczna', 'Czytana', 'Historia', 'Tekstowa'],
                'releaseDate' => '2019-10-15',
                'storeUrl' => 'https://store.steampowered.com/app/632470/Disco_Elysium/',
                'featured' => false,
            ],
            [
                'title' => 'Dave the Diver',
                'slug' => 'dave-the-diver',
                'tagline' => 'W dzień nurkujesz w Niebieskiej Dziurze, w nocy prowadzisz bar z sushi.',
                'description' => "Dave the Diver to zaskakująco udane połączenie przygodowego nurkowania i symulacji restauracji. Każdego ranka ocean zmienia układ, flotę i zasoby — musisz przynieść świeże składniki, nie przeładowując skafandra.\n\nWieczorem obsługujesz gości w Bancho Sushi, wynajmujesz ekipę, udoskonalasz przepisy i bierzesz udział w coraz bardziej surrealistycznych wydarzeniach.",
                'developer' => 'MINTROCKET',
                'types' => ['simulation'],
                'owner' => 'admin@poziomjeden.pl',
                'tags' => ['Przygodowa', 'Symulacja', 'Pixel art', 'Relaks'],
                'releaseDate' => '2023-06-28',
                'storeUrl' => 'https://store.steampowered.com/app/1868140/Dave_the_Diver/',
                'featured' => false,
            ],
        ];

        foreach ($games as $data) {
            $game = (new Game())
                ->setTitle($data['title'])
                ->setSlug($data['slug'])
                ->setTagline($data['tagline'])
                ->setDescription($data['description'])
                ->setDeveloper($data['developer'])
                ->setTypes($data['types'])
                ->setOwner($this->getReference($data['owner'], User::class))
                ->setTags($data['tags'])
                ->setReleaseDate(new \DateTimeImmutable($data['releaseDate']))
                ->setCoverImage('images/covers/'.$data['slug'].'.svg')
                ->setStoreUrl($data['storeUrl'])
                ->setFeatured($data['featured']);

            $manager->persist($game);
            $this->addReference('game-'.$data['slug'], $game);
        }

        $manager->flush();
    }
}
