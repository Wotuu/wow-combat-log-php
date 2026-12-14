# Dump format

`bin/wow-combat-log dump` writes what the parser makes of every line of a combat log as NDJSON. It is the reference output another implementation of the parser (the Rust port, `Wotuu/wow-combat-log-rs`) must reproduce byte for byte, so everything below is part of the contract. The implementation is `src/Cli/EventDumper.php` and `src/Cli/CombatLogFileReader.php`.

## Input

- Every argument is a file or a directory. Files are read in the order given; a directory contributes every regular file below it (recursively, any extension), sorted by full path in byte order. A path that does not exist ends the run with exit code 2 before anything is written.
- A file is read line by line. The line terminator (`\n`, or `\r\n`) is removed before the line is parsed; nothing else is trimmed. A last line without a terminator is still a line.
- Every line is parsed with `CombatLogEntry::parseEvent([], $version)`, without a whitelist.
- `$version` starts at `CombatLogVersion::getLatestRetail()` at the start of every file. After a line whose event implements `HasCombatLogVersionInterface` (`COMBAT_LOG_VERSION`, `RIO_LOG_VERSION`), `$version` becomes that event's `getVersionLong()` for the lines after it. The version line itself is parsed with the version in effect before it.

## Output

Exactly one line per input line, in input order, each a JSON object followed by `\n`. Nothing else is written to stdout.

If stdout stops taking data (a write fails or makes no progress), the run stops with a message on stderr and exit code 1, so a truncated dump never ends with exit code 0. Partial writes are retried until all bytes are written.

| Parser result | Line |
| --- | --- |
| an event | `{"event":"<class>", ...getters}` (see below) |
| `null` (an ignored line) | `{"event":null}` |
| it threw (any `Throwable`) | `{"error":"<class>"}`, e.g. `{"error":"InvalidArgumentException"}`; the run continues with the next line |

`<class>` is always the short class name, without namespace: `UnitDied`, `CombatLogEvent`, `AdvancedCombatLogEvent`, `CombatantInfoV22`, `Creature`.

After each file, one JSON line goes to stderr: `{"file":"<path>","lines":n,"events":n,"nulls":n,"errors":n}`; after the last file, `{"total":{"files":n,"lines":n,"events":n,"nulls":n,"errors":n}}`. The stderr lines are a summary, not part of the byte-for-byte contract.

## Objects

An event, and every object a getter returns (GUIDs, generic data, advanced data, prefix, suffix), is a JSON object:

1. its class key first: `"event"` for the top-level event, `"class"` for a nested object, holding the short class name;
2. then one key per getter, named after the method exactly as declared (`getSourceGuid`, `isUnconsciousOnDeath`, `hasX`), holding the encoded return value.

A getter is a public, non-static method whose name starts with `get`, `is` or `has` followed by an upper-case letter, a digit or `_`, and that has no required parameters (optional ones keep their defaults). Getters that require arguments are skipped; at the time of writing no event, GUID or data class has one.

Getter order is fixed: walk the class hierarchy from the root ancestor down to the object's own class; within each class take its methods in source declaration order (methods from traits follow the class's own methods); a getter's position is where its name is first declared, so a child that overrides a parent getter keeps the parent's position. Interfaces do not contribute positions.

A getter that throws is encoded as `{"error":"<short exception class>"}` in place of its value.

## Values

| PHP value | JSON |
| --- | --- |
| `null` | `null` |
| `bool` | `true` / `false` |
| `int` | decimal digits, exact over the full signed 64-bit range: read them as `i64`, never through `f64` |
| `float` | see below |
| `string` | JSON string, see below |
| list (`array_is_list()`, including `[]`) | JSON array, in order |
| any other array | JSON object, keys as strings, in the array's insertion order |
| `Carbon` timestamp | `{"raw":"<timestamp>","iso":"<iso>"}`, see below |
| backed enum | its value; other enums: their name as a string |
| any other object | a nested object as above |

### Floats

A finite float is rendered as the shortest decimal that round-trips to the same `f64`, in plain notation: never an exponent, no trailing `.0` for whole numbers. This is what Rust's `Display` (`format!("{}", x)`) prints for `f64`. Examples: `1`, `-3077.86`, `0.30000000000000004`, `10000000000000000000000000` (1e25), `0.00000015` (1.5e-7). Negative zero is `-0`. NaN and the infinities are not valid JSON numbers and are written as the strings `"NaN"`, `"inf"` and `"-inf"`.

### Strings

UTF-8, with only `"`, `\` and the control characters U+0000 to U+001F escaped: `\"`, `\\`, `\b`, `\f`, `\n`, `\r`, `\t`, and `\u00XX` with lower-case hex digits for the other control characters. `/`, non-ASCII characters and U+2028/U+2029 are written as-is. Bytes that are not valid UTF-8 are replaced with U+FFFD.

### Timestamps

`BaseEvent::getTimestamp()` is written as an object with two keys:

- `raw`: the timestamp exactly as it appears at the start of the line, the part `CombatLogEntry` matches with `(\d*\/\d*(?:\/\d*)? \d*:\d*:\d*.\d*(?:-\d*)?)` before the two spaces, e.g. `"5/15/2024 21:20:13.0450"` or `"7/19/2026 19:31:59.774-6"`;
- `iso`: the parsed timestamp as `YYYY-MM-DDTHH:MM:SS.mmm`, wall-clock time without a zone or offset, e.g. `"2024-05-15T21:20:13.045"`. The milliseconds are the first three digits after the seconds; the parser reads the digits after those as a zone suffix and ignores them. For a timestamp without a year (`5/15 21:20:13.045`, older logs) the parser fills in the current year, so `iso` is `null` there.

The tool sets the process time zone to UTC, so no DST shift applies.

### Key order and hashing

All ordering comes from the rules above: the class hierarchy and source order for getters, insertion order for arrays. Nothing depends on hash ordering, locale (the tool sets `LC_ALL=C`) or the host time zone.

## Example

The line

```
5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,"Wrathbone Laborer",0xa48,0x0,0
```

after a `COMBAT_LOG_VERSION,20,...,BUILD_VERSION,10.1.0` line dumps as (one line, wrapped here):

```json
{"event":"UnitDied","getCombatLogVersion":20010001000,
 "getTimestamp":{"raw":"5/15/2024 21:20:13.0450","iso":"2024-05-15T21:20:13.045"},
 "getEventName":"UNIT_DIED","getRawEvent":"5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,\"Wrathbone Laborer\",0xa48,0x0,0",
 "getOptionalParameterCount":0,
 "getGenericData":{"class":"GenericDataAll","getSourceGuidRaw":"0000000000000000","getSourceGuid":null,"getSourceName":"nil","getSourceFlags":"0x80000000","getSourceRaidFlags":"0x80000000","getDestGuidRaw":"Creature-0-4242-1754-18905-36830-000045142C",
  "getDestGuid":{"class":"Creature","getGuid":"Creature-0-4242-1754-18905-36830-000045142C","getUnitType":"Creature","getUnknown1":0,"getServerId":4242,"getInstanceId":1754,"getZoneUID":18905,"getId":36830,"getSpawnUID":"000045142C"},
  "getDestName":"Wrathbone Laborer","getDestFlags":"0xa48","getDestRaidFlags":"0x0","getParameterCount":8,"getOptionalParameterCount":0},
 "isUnconsciousOnDeath":false,"getParameterCount":9}
```

## Bench output

`bin/wow-combat-log bench [--runs=N]` is not part of the contract. It prints one JSON object: `timed_region` (what each run times: opening and reading every file and parsing every line, no output), `files`, `lines`, `events`, `nulls`, `errors`, `runs` (`wall_seconds` and `lines_per_second` per run), `median_wall_seconds`, `median_lines_per_second`, `spread` (`min_lines_per_second`, `max_lines_per_second`, `max_minus_min_over_median`), `peak_memory_bytes`, `php_version` and `opcache` (`loaded`, `enable_cli`, `jit`, `jit_buffer_size`, `jit_enabled`, `jit_on`).
