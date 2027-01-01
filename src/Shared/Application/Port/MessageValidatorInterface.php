<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * A rule that needs more than the attributes of a message, such as a database lookup.
 */
#[AutoconfigureTag]
interface MessageValidatorInterface
{
    /**
     * @return class-string the message that this validator checks
     */
    public static function messageClass(): string;

    public function validate(object $message): ConstraintViolationListInterface;
}
