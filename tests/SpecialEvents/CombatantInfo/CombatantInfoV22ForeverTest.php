<?php

namespace Wotuu\WowCombatLog\Tests\SpecialEvents\CombatantInfo;

use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogStringParser;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\CombatantInfo\Versions\V22Forever\CombatantInfoV22Forever;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Exception;
use Carbon\Carbon;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CombatantInfoV22ForeverTest extends TestCase
{
    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatantInfo')]
    #[DataProvider('parseEvent_GivenCombatantInfoEvent_ShouldValidateBasicStats_DataProvider')]
    public function parseEvent_GivenCombatantInfoEvent_ShouldValidateBasicStats(
        string $combatantInfoEvent,
        string $expectedPlayerGuid,
        int    $expectedFaction,
        int    $expectedStrength,
        int    $expectedAgility,
        int    $expectedStamina,
        int    $expectedIntellect,
        int    $expectedSpirit,
        int    $expectedDodge,
        int    $expectedParry,
        int    $expectedBlock,
        int    $expectedCritMelee,
        int    $expectedCritRanged,
        int    $expectedCritSpell,
        int    $expectedSpeed,
        int    $expectedLifesteal,
        int    $expectedHasteMelee,
        int    $expectedHasteRanged,
        int    $expectedHasteSpell,
        int    $expectedAvoidance,
        int    $expectedMastery,
        int    $expectedVersatilityDamageDone,
        int    $expectedVersatilityHealingDone,
        int    $expectedVersatilityDamageTaken,
        int    $expectedArmor,
        int    $expectedCurrentSpecId,
        int    $expectedHonorLevel,
        int    $expectedSeason,
        int    $expectedRating,
        int    $expectedTier,
    ): void {
        // Arrange
        $combatLogEntry = new CombatLogEntry($combatantInfoEvent);

        // Act
        /** @var CombatantInfoV22Forever $parseEventResult */
        $parseEventResult = $combatLogEntry->parseEvent([], CombatLogVersion::FOREVER_1_60_1);

        // Assert
        Assert::assertInstanceOf(CombatantInfoV22Forever::class, $combatLogEntry->getParsedEvent());
        Assert::assertEquals($expectedPlayerGuid, $parseEventResult->getPlayerGuid());
        Assert::assertEquals($expectedFaction, $parseEventResult->getFaction());
        Assert::assertEquals($expectedStrength, $parseEventResult->getStrength());
        Assert::assertEquals($expectedAgility, $parseEventResult->getAgility());
        Assert::assertEquals($expectedStamina, $parseEventResult->getStamina());
        Assert::assertEquals($expectedIntellect, $parseEventResult->getIntellect());
        Assert::assertEquals($expectedSpirit, $parseEventResult->getSpirit());
        Assert::assertEquals($expectedDodge, $parseEventResult->getDodge());
        Assert::assertEquals($expectedParry, $parseEventResult->getParry());
        Assert::assertEquals($expectedBlock, $parseEventResult->getBlock());
        Assert::assertEquals($expectedCritMelee, $parseEventResult->getCritMelee());
        Assert::assertEquals($expectedCritRanged, $parseEventResult->getCritRanged());
        Assert::assertEquals($expectedCritSpell, $parseEventResult->getCritSpell());
        Assert::assertEquals($expectedSpeed, $parseEventResult->getSpeed());
        Assert::assertEquals($expectedLifesteal, $parseEventResult->getLifesteal());
        Assert::assertEquals($expectedHasteMelee, $parseEventResult->getHasteMelee());
        Assert::assertEquals($expectedHasteRanged, $parseEventResult->getHasteRanged());
        Assert::assertEquals($expectedHasteSpell, $parseEventResult->getHasteSpell());
        Assert::assertEquals($expectedAvoidance, $parseEventResult->getAvoidance());
        Assert::assertEquals($expectedMastery, $parseEventResult->getMastery());
        Assert::assertEquals($expectedVersatilityDamageDone, $parseEventResult->getVersatilityDamageDone());
        Assert::assertEquals($expectedVersatilityHealingDone, $parseEventResult->getVersatilityHealingDone());
        Assert::assertEquals($expectedVersatilityDamageTaken, $parseEventResult->getVersatilityDamageTaken());
        Assert::assertEquals($expectedArmor, $parseEventResult->getArmor());
        Assert::assertEquals($expectedCurrentSpecId, $parseEventResult->getCurrentSpecId());
        Assert::assertEquals($expectedHonorLevel, $parseEventResult->getHonorLevel());
        Assert::assertEquals($expectedSeason, $parseEventResult->getSeason());
        Assert::assertEquals($expectedRating, $parseEventResult->getRating());
        Assert::assertEquals($expectedTier, $parseEventResult->getTier());
        Assert::assertSame(0, $parseEventResult->getUnknown1());
        Assert::assertSame([[104753, 129422, 1]], $parseEventResult->getTalents());
        Assert::assertSame([[53, 1, [], [], []], [14150, 18, [41, 0, 0], [], []]], $parseEventResult->getEquippedItems());
        Assert::assertSame(['Player-1234-0ABCDEF0', 1223755, 1], $parseEventResult->getInterestingAuras());
    }

    /**
     * @return array<string, list<int|string>>
     */
    public static function parseEvent_GivenCombatantInfoEvent_ShouldValidateBasicStats_DataProvider(): array
    {
        return [
            'the stats this client fills in' => [
                '1/2/2026 12:00:01.000-5  COMBATANT_INFO,Player-1234-0ABCDEF0,1,44,31,73,37,45,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,329,1489,[(104753,129422,1)],(0,0,0,0),[(53,1,(),(),()),(14150,18,(41,0,0),(),())],[Player-1234-0ABCDEF0,1223755,1],1,0,0,0',
                'Player-1234-0ABCDEF0',
                1,
                44,
                31,
                73,
                37,
                45,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                0,
                329,
                1489,
                1,
                0,
                0,
                0,
            ],
            // Reading one field from a neighbour's position cannot pass
            'a distinct value per field' => [
                '1/2/2026 12:00:01.000-5  COMBATANT_INFO,Player-1234-0ABCDEF0,1,102,103,104,105,106,107,108,109,110,111,112,113,114,115,116,117,118,119,120,121,122,123,1489,[(104753,129422,1)],(0,0,0,0),[(53,1,(),(),()),(14150,18,(41,0,0),(),())],[Player-1234-0ABCDEF0,1223755,1],129,130,131,132',
                'Player-1234-0ABCDEF0',
                1,
                102,
                103,
                104,
                105,
                106,
                107,
                108,
                109,
                110,
                111,
                112,
                113,
                114,
                115,
                116,
                117,
                118,
                119,
                120,
                121,
                122,
                123,
                1489,
                129,
                130,
                131,
                132,
            ],
        ];
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatantInfo')]
    public function setParameters_givenACombatantThatIsNotAPlayer_throwsException(): void
    {
        // Arrange
        $parameters = CombatLogStringParser::parseCombatLogLine('Creature-0-1234-43-567-1001-00000ABCDE,1,102,103,104,105,106,107,108,109,110,111,112,113,114,115,116,117,118,119,120,121,122,123,1489,[(104753,129422,1)],(0,0,0,0),[(53,1,(),(),()),(14150,18,(41,0,0),(),())],[Player-1234-0ABCDEF0,1223755,1],129,130,131,132');

        // Assert
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('PlayerGuid is not a Player');

        // Act
        new CombatantInfoV22Forever(
            CombatLogVersion::FOREVER_1_60_1,
            Carbon::parse('2026-01-02 12:00:01'),
            SpecialEvent::SPECIAL_EVENT_COMBATANT_INFO,
            $parameters,
            '',
        );
    }
}
