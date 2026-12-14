<?php

namespace Wotuu\WowCombatLog\SpecialEvents;

use Wotuu\WowCombatLog\CombatEvents\GenericData\GenericDataBuilder;
use Wotuu\WowCombatLog\CombatEvents\GenericData\GenericDataInterface;
use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasGenericData;
use Override;

abstract class GenericSpecialEvent extends SpecialEvent implements HasGenericData
{
    private GenericDataInterface $genericData;

    public function getGenericData(): GenericDataInterface
    {
        return $this->genericData;
    }

    #[Override]
    public function setParameters(array $parameters): self
    {
        parent::setParameters($parameters);

        $this->genericData = GenericDataBuilder::create($this->getCombatLogVersion());
        $this->genericData->setParameters(array_slice($parameters, 0, $this->genericData->getParameterCount()));

        return $this;
    }
}
