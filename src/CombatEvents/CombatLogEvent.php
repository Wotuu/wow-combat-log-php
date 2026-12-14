<?php

namespace Wotuu\WowCombatLog\CombatEvents;

use Wotuu\WowCombatLog\BaseEvent;
use Wotuu\WowCombatLog\CombatEvents\GenericData\GenericDataBuilder;
use Wotuu\WowCombatLog\CombatEvents\GenericData\GenericDataInterface;
use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasGenericData;
use Wotuu\WowCombatLog\CombatEvents\Prefixes\Prefix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Exception;

class CombatLogEvent extends BaseEvent implements HasGenericData
{
    protected GenericDataInterface $genericData;

    protected Prefix $prefix;

    protected Suffix $suffix;

    /**
     * @param  array<int, mixed> $parameters
     * @throws Exception
     */
    public function setParameters(array $parameters): CombatLogEvent
    {
        $this->genericData = GenericDataBuilder::create($this->getCombatLogVersion());
        $this->genericData->setParameters(array_slice($parameters, 0, $this->genericData->getParameterCount()));

        $this->prefix = Prefix::createFromEventName($this->getCombatLogVersion(), $this->getEventName());
        $this->prefix->setParameters(array_slice($parameters, $this->genericData->getParameterCount(), $this->prefix->getParameterCount()));

        $this->suffix = Suffix::createFromEventName($this->getCombatLogVersion(), $this->getEventName());
        $this->suffix->setParameters(
            array_slice($parameters, $this->genericData->getParameterCount() + $this->prefix->getParameterCount()),
        );

        return $this;
    }

    public function getGenericData(): GenericDataInterface
    {
        return $this->genericData;
    }

    public function getPrefix(): Prefix
    {
        return $this->prefix;
    }

    public function getSuffix(): Suffix
    {
        return $this->suffix;
    }

    //
    //
    //    /**
    //     * @param string $eventName
    //     * @return bool
    //     */
    //    public static function canParseEventName(string $eventName): bool
    //    {
    //        $result = false;
    //
    //        foreach (Prefix::PREFIX_ALL as $prefix) {
    //            foreach (Suffix::SUFFIX_ALL as $suffix) {
    //                if ($eventName === sprintf('%s_%s', $prefix, $suffix)) {
    //                    $result = true;
    //                    break 2;
    //                }
    //            }
    //        }
    //
    //        return $result;
    //    }
}
