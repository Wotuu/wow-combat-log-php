<?php

namespace Wotuu\WowCombatLog\SpecialEvents\DamageSplit\Versions\V9SoD;

use Wotuu\WowCombatLog\SpecialEvents\DamageSplit\DamageSplitInterface;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\Traits\AllowsMissingAdvancedData;
use Override;

/**
 * 6/17 16:05:05.811  SPELL_ABSORBED_SUPPORT,Creature-0-2085-2290-24099-164920-000170B2DE,"Drust Soulcleaver",0xa48,0x0,Player-4184-00867C26,"Vitaminp-TheseGoToEleven",0x512,0x2,322557,"Soul Split",0x20,Player-4184-00867C26,"Vitaminp-TheseGoToEleven",0x512,0x2,413984,"Shifting Sands",0x40,44199,86278,nil,Player-4184-008708AF
 *
 * Functionally the same as SPELL_DAMAGE
 *
 * @author Wouter
 *
 * @since 17/03/2025
 */
class DamageSplitV9SoD extends SpecialEvent implements DamageSplitInterface
{
    use AllowsMissingAdvancedData;

    #[Override]
    public function setParameters(array $parameters): self
    {
        parent::setParameters($parameters);

        return $this;
    }

    public function getParameterCount(): int
    {
        return 40;
    }

    protected function getParameterCountWithoutAdvancedData(): int
    {
        return 22;
    }
}
