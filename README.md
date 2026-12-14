# wow-combat-log-php

Parses World of Warcraft combat log lines (`WoWCombatLog.txt`) into typed PHP event objects. Extracted from [Keystone.guru](https://keystone.guru), where it parses Mythic+ combat logs in production.

- One raw line in, one event object out: no database, no framework.
- Knows the format differences between client builds: Retail from 10.1.0 onwards, Classic and Season of Discovery.
- Covers the prefix/suffix combat events (`SPELL_DAMAGE`, `SWING_MISSED`, `SPELL_AURA_APPLIED`, ...) and the special events (`CHALLENGE_MODE_START`, `ENCOUNTER_START`, `COMBATANT_INFO`, `UNIT_DIED`, `ZONE_CHANGE`, ...).

## Requirements

PHP 8.4 or newer and [`nesbot/carbon`](https://carbon.nesbot.com) 3.

## Installation

The package is not on Packagist yet; add the repository to your `composer.json` first:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/Wotuu/wow-combat-log-php" }
    ]
}
```

```bash
composer require wotuu/wow-combat-log-php
```

## Usage

```php
use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\UnitDied;

$line = '5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,"Wrathbone Laborer",0xa48,0x0,0';

$entry = new CombatLogEntry($line);
$event = $entry->parseEvent([], CombatLogVersion::RETAIL_10_1_0);

$event->getTimestamp();  // Carbon\Carbon
$event->getEventName();  // UNIT_DIED

if ($event instanceof UnitDied) {
    $event->getGenericData()->getDestName(); // Wrathbone Laborer
}
```

`parseEvent()` takes two optional arguments:

- An event whitelist: lines whose event name does not start with one of the given names return `null` without being parsed, which is much faster when you only need a few event types.
- The combat log version, as the integer the `COMBAT_LOG_VERSION` line of the log resolves to (see `CombatLogVersion`). It defaults to the latest registered Retail build. A log's format depends on its build, so read the version from the log's first line and pass it for every following line.

A line that cannot be parsed throws; lines known to carry no event return `null`.

## Development

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan, level 8
```

Commits up to the first release were imported from the Keystone.guru repository; the `RaiderIO/keystone.guru#<n>` references in their subjects point at the issues and pull requests there.

## License

MIT, see [LICENSE](LICENSE).
