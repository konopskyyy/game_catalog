<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Auth\Application\GetUserIdByEmail\GetUserIdByEmailQuery;
use App\Catalog\Dictionary\Application\CreateDictionaryEntry\CreateDictionaryEntryCommand;
use App\Catalog\Dictionary\Application\DeleteDictionaryEntry\DeleteDictionaryEntryCommand;
use App\Catalog\Dictionary\Application\ListDictionaryEntries\ListDictionaryEntriesQuery;
use App\Catalog\Dictionary\Domain\Exception\DictionaryValueInUse;
use App\Catalog\Game\Application\CreateGame\CreateGameCommand;
use App\Catalog\Game\Application\DeleteGame\DeleteGameCommand;
use App\Catalog\Game\Application\GetGameById\GetGameByIdQuery;
use App\Catalog\Game\Application\GetGameDetails\GetGameDetailsQuery;
use App\Catalog\Game\Application\ListPanelGames\ListPanelGamesQuery;
use App\Catalog\Game\Application\SearchCatalog\SearchCatalogQuery;
use App\Catalog\Game\Domain\Exception\AccessDenied;
use App\Shared\Application\Port\CommandBusInterface;
use App\Shared\Application\Port\QueryBusInterface;
use App\Tests\Support\DatabaseTransaction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class BusTest extends KernelTestCase
{
    use DatabaseTransaction;

    private CommandBusInterface $commands;
    private QueryBusInterface $queries;

    #[\Override]
    protected function setUp(): void
    {
        $this->commands = static::getContainer()->get(CommandBusInterface::class);
        $this->queries = static::getContainer()->get(QueryBusInterface::class);
        $this->beginTransaction();
    }

    public function testQueries(): void
    {
        $catalog = $this->queries->ask(new SearchCatalogQuery(type: 'roguelike'));
        $counts = array_column($catalog['types'], 'count', 'label');

        self::assertSame(3, $catalog['total']);
        self::assertSame(5, $counts['Akcja']);
        self::assertSame(3, $counts['Roguelike']);
        self::assertSame(['Akcja', 'Metroidvania', 'Platformówka'], \array_slice(array_keys($counts), 0, 3));
        self::assertCount(3, $this->queries->ask(new GetGameDetailsQuery('hollow-knight'))['related']);
        self::assertCount(4, $this->queries->ask(new ListPanelGamesQuery($this->userId('dev'))));
        self::assertCount(12, $this->queries->ask(new ListPanelGamesQuery()));
    }

    public function testCreateAndOwnership(): void
    {
        $id = $this->commands->dispatch($this->newGame('new-game'));
        self::assertSame(['action'], $this->queries->ask(new GetGameByIdQuery($id))->types);

        try {
            $this->commands->dispatch(new DeleteGameCommand($id, $this->userId('dev2'), false));
            self::fail('Another user deleted the game.');
        } catch (AccessDenied) {
        }

        $this->commands->dispatch(new DeleteGameCommand($id, $this->userId('dev'), false));
        self::assertNull($this->queries->ask(new GetGameByIdQuery($id)));
    }

    public function testDuplicateSlug(): void
    {
        $this->expectException(ValidationFailedException::class);
        $this->commands->dispatch($this->newGame('hollow-knight'));
    }

    public function testInvalidCommand(): void
    {
        $this->expectException(ValidationFailedException::class);
        $this->commands->dispatch($this->newGame('new-game', ['unknown']));
    }

    public function testDictionary(): void
    {
        $this->commands->dispatch(new CreateDictionaryEntryCommand('type', 'survival'));
        $ids = [];
        foreach ($this->queries->ask(new ListDictionaryEntriesQuery()) as $entry) {
            $ids[$entry->value] = $entry->id;
        }
        $this->commands->dispatch(new DeleteDictionaryEntryCommand($ids['survival']));
        self::assertCount(7, $this->queries->ask(new ListDictionaryEntriesQuery()));

        $this->expectException(DictionaryValueInUse::class);
        $this->commands->dispatch(new DeleteDictionaryEntryCommand($ids['roguelike']));
    }

    public function testTheTypeNameComesFromTheDictionary(): void
    {
        $this->commands->dispatch(new CreateDictionaryEntryCommand('type', 'survival', 'Przetrwanie'));
        $this->commands->dispatch(new CreateDictionaryEntryCommand('type', 'puzzle'));

        $labels = array_column($this->queries->ask(new SearchCatalogQuery())['types'], 'label', 'value');
        self::assertSame('Przetrwanie', $labels['survival']);
        self::assertSame('Puzzle', $labels['puzzle']);
    }

    public function testDuplicateDictionaryValueIsRejectedByTheValidator(): void
    {
        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage('Ta wartość już istnieje w słowniku.');
        $this->commands->dispatch(new CreateDictionaryEntryCommand('type', 'rpg'));
    }

    private function userId(string $name): Uuid
    {
        return $this->queries->ask(new GetUserIdByEmailQuery($name.'@poziomjeden.pl'));
    }

    private function newGame(string $slug, array $types = ['action']): CreateGameCommand
    {
        return new CreateGameCommand($this->userId('dev'), title: 'New game', slug: $slug, tagline: 'Tagline', description: 'Description', developer: 'Developer', types: $types, tags: [], releaseDate: '2026-01-02');
    }
}
