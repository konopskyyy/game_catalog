<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Persistence\Doctrine\Query;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * CAST_TEXT(field): PostgreSQL has no LIKE operator for json columns.
 */
final class CastAsText extends FunctionNode
{
    private Node|string $expression;

    #[\Override]
    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->expression = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    #[\Override]
    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'CAST('.$sqlWalker->walkStringPrimary($this->expression).' AS TEXT)';
    }
}
