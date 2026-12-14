<?php

namespace Wotuu\WowCombatLog\CombatEvents;

use Wotuu\WowCombatLog\CombatEvents\Advanced\AdvancedDataBuilder;
use Wotuu\WowCombatLog\CombatEvents\Advanced\AdvancedDataInterface;
use Wotuu\WowCombatLog\CombatEvents\GenericData\GenericDataBuilder;
use Wotuu\WowCombatLog\CombatEvents\Prefixes\Prefix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Exception;
use LogicException;
use Override;

class AdvancedCombatLogEvent extends CombatLogEvent
{
    private ?AdvancedDataInterface $advancedData = null;

    /**
     * @param  array<int, mixed> $parameters
     * @throws Exception
     */
    #[Override]
    public function setParameters(array $parameters): CombatLogEvent
    {
        $this->genericData = GenericDataBuilder::create($this->getCombatLogVersion());
        $this->genericData->setParameters(array_slice($parameters, 0, $this->genericData->getParameterCount()));

        $this->prefix = Prefix::createFromEventName($this->getCombatLogVersion(), $this->getEventName());
        $this->prefix->setParameters(array_slice($parameters, $this->genericData->getParameterCount(), $this->prefix->getParameterCount()));

        $this->advancedData = AdvancedDataBuilder::create($this->getCombatLogVersion());
        $this->advancedData->setParameters(
            array_slice($parameters, $this->genericData->getParameterCount() + $this->prefix->getParameterCount(), $this->advancedData->getParameterCount()),
        );

        $this->suffix = Suffix::createFromEventName($this->getCombatLogVersion(), $this->getEventName());
        $this->suffix->setParameters(
            array_slice($parameters, $this->genericData->getParameterCount() + $this->prefix->getParameterCount() + $this->advancedData->getParameterCount()),
        );

        return $this;
    }

    public function getAdvancedData(): AdvancedDataInterface
    {
        return $this->advancedData ?? throw new LogicException('Advanced data is only available after setParameters()');
    }
}
