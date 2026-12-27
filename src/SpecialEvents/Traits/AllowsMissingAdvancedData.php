<?php

namespace Wotuu\WowCombatLog\SpecialEvents\Traits;

use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Override;

/**
 * For an event whose line has the whole advanced data block or, with advanced logging off in the game's settings,
 * none of it. Every count in between is rejected.
 *
 * @mixin SpecialEvent
 */
trait AllowsMissingAdvancedData
{
    abstract protected function getParameterCountWithoutAdvancedData(): int;

    /**
     * @param array<int, mixed> $parameters
     */
    #[Override]
    public function validateParameters(array $parameters): void
    {
        if (count($parameters) !== $this->getParameterCountWithoutAdvancedData()) {
            parent::validateParameters($parameters);
        }
    }
}
