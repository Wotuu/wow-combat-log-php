# Experiments

Read the area you are about to work in before you propose or run an experiment: an entry says what was
tried, how it came out, and what has to change before it is worth trying again.

Every experiment gets an entry when it ends, whatever the outcome, in the same PR or a docs PR. One that
is still running is `open`, and is updated when it ends. Keep it short: numbers, PR numbers and paths;
the detail stays in the source that the entry names. This file is as public as its repository, so
nothing private goes in.

Verdicts: `shipped` (in use), `dropped` (measured, not worth it), `parked` (not in use, code or branch
kept), `fact` (how something behaves, nothing to decide), `open` (running or undecided).

An entry, under the heading of its area:

```markdown
- **<The question, or what was tried>** (#<issue or PR>, <date>, <version of what was tested>): `<verdict>`. <The answer in one sentence.>
  - Run: <what was run, how often, compared with what>.
  - Result: <the numbers, and how far they can be trusted>.
  - Try again when: <what has to change first>.
```

## Speed

- **Does PHP lose its time in the same few places as the Rust port, or in its design?** (#13, 2026-12-27, `1b8543f4` on PHP 8.5.11): `shipped`. In two of the same places: splitting fields and reading the timestamp were 58% of a parse, and two small changes there make it 1.6 times as fast, or 1.3 times with opcache and the JIT on.
  - Run: `bin/wow-combat-log bench` on three real logs (676,064 lines, 211 MB), one pinned performance core of an i7-12700H, one process per version per round, versions interleaved, 9 rounds. Phases: the steps of `parseEvent()` added one at a time in a script outside the repository, 5 rounds.
  - Result, median seconds for the three logs (fastest to slowest round):

    | | No opcache | Opcache | Opcache and JIT |
    | --- | --- | --- | --- |
    | Before | 5.95 (5.58 to 6.53) | 5.26 (5.17 to 5.32) | 3.94 (3.89 to 4.28) |
    | Plain lines split by `explode()`, alone | 4.47 (4.20 to 4.95) | 4.28 (4.25 to 4.30) | 3.55 (3.53 to 3.96) |
    | Date parsed once per second of the log, alone | 5.20 (5.14 to 5.79) | 4.59 (4.56 to 4.67) | 3.39 (3.33 to 3.72) |
    | Both | 3.76 (3.58 to 4.39) | 3.58 (3.55 to 3.93) | 3.01 (2.97 to 3.41) |

    Phases before, without opcache: fields 40%, building the event 30%, timestamp 18%, the rest of `parseEvent()` 7%, the line's regular expression 3%, reading the file 3%. After: 25%, 44%, 11%, 12%, 4% and 4%. With the JIT on, the fields and the timestamp are 33% and 22% before, and 30% and 11% after.
  - Tried and dropped, each measured on top of both changes in 15 paired rounds without opcache: returning early from `validateParameters()` when the count is the maximum (1.6%), adding up the parameter counts in a local variable (1.3%), a strict `in_array()` for the special events (nothing), and all three together (1.7%). `str_getcsv()` was slower than the old splitter; `preg_match_all()` and `explode('"')` were faster than it, but slower than `explode(',')`.
  - Nothing to gain: PHP already converts numbers in C when they are assigned to a typed property (an `(int)` cast is about 8 ns per number faster but turns `nil` into 0 instead of an error), the prefix and suffix classes are already remembered per event name, and GUIDs are only parsed when asked for.
  - What another design could add: everything after the split, so all event objects and their number conversion, is 55% of what is left (50% with the JIT on). Handing out plain arrays instead could therefore make a parse at most 2.2 times as fast again (2.0 with the JIT on), and less in practice, because a consumer still converts the numbers it reads.
  - How far to trust it: the rounds without opcache spread 13 to 22%, because other work ran on the machine (load 1 to 3); the opcache rounds spread 1 to 10% and the JIT rounds 10 to 15%. Both changes gain in every configuration. The output of `dump` is byte for byte the same on 213 real logs.
  - Try again when: the event classes change shape, or a PHP release makes `Carbon::createFromFormat()` or property writes much cheaper.
