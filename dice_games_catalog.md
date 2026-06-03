# Dice Games Catalog

Project: Dice Table / Godot dice games application  
Purpose: Maintain a clear list of dice games that can be implemented in the app, ordered by priority, with implementation status and notes for future agents.

## Important project rule for agents

This file is the source of truth for the dice game roadmap.

When implementing a new dice game:

1. Read this file first.
2. Read `dice_games_rules.md` before coding.
3. Do not rename existing game modes unless explicitly requested.
4. Do not replace an implemented game with a different rule set just because the name is similar.
5. Update this file when a game changes status.
6. Update `dice_games_rules.md` when rules change.
7. Update `work_done.txt` with a short entry describing what was implemented, changed, fixed or documented.
8. Keep games separated when they have different rules, even if their names are similar in some countries.
9. If a visible UI page is touched, update its contextual help and visible translations.

## Status legend

| Status | Meaning |
|---|---|
| Implemented | Already exists in the project or has been implemented as a playable mode. |
| Candidate | Good candidate for implementation. |
| Later | Interesting, but not a priority. |
| Avoid for now | Do not implement unless the project direction changes. |

## Priority order

| Priority | Game | Status | Main reason |
|---:|---|---|---|
| 1 | Dice Poker / Póker de Dados - Hand Ranking Poker Dice | Implemented | Real local poker dice mode: stand after 1-3 rolls, first player sets round roll limit, best hand wins. |
| 2 | Dice Score / Marcador de Dados - Category Scoring With Poker Dice | Implemented | Former Dice Poker prototype. Category-scoring variant must remain separate. |
| 3 | Farkle / 10.000 | Candidate | Very popular, addictive, strong mobile risk/reward loop. |
| 4 | Mentiroso / Dudo / Perudo / Liar's Dice | Candidate | Strong personality, bluffing, good AI/multiplayer potential. |
| 5 | Pig / Greedy Pig | Candidate | Very simple, fast to implement, excellent quick-play mode. |
| 6 | Shut the Box / Cierra la Caja | Candidate | Visual and different from score-sheet dice games. |
| 7 | Generala | Candidate | Popular in Spanish-speaking countries, good category game. |
| 8 | Yacht / Yatzy-style dice sheet | Candidate | Classic full score-sheet mode; avoid trademarked naming. |
| 9 | Ship, Captain and Crew | Candidate | Simple five-dice minigame, quick and easy to explain. |
| 10 | Mia / Mexican Dice / México | Candidate | Bluffing with only two dice; simpler cousin of Liar's Dice. |
| 11 | Cee-lo / 4-5-6 | Later | Fast three-dice game, but less strategic. |
| 12 | Bunco | Later | Social dice game; best with bots/groups. |
| 13 | Left Center Right / LCR | Later | Very simple party game; limited agency. |
| 14 | Craps / Seven-eleven | Avoid for now | Very casino/betting-oriented. Only use points, never real money. |
| 15 | Sic Bo | Avoid for now | Casino/betting-oriented. Low fit for current casual app. |
| 16 | Zombie Dice-style push-your-luck | Avoid for now | Commercial themed game; mechanics can inspire a future original mode. |

---

# 1. Dice Poker / Póker de Dados - Hand Ranking Poker Dice

## Status

Implemented.

## Priority

1 - First real poker dice mode.

## Important clarification

This is the real local Dice Poker game mode. It is separate from Dice Score, the older category-scoring prototype.

## Current rule summary

- 1 to 4 local pass-and-play players.
- 5 poker dice with faces As, Rey, Reina, Jota, 10 and 9.
- Player 1 may roll up to 3 times and may stand after roll 1, 2 or 3.
- The number of rolls Player 1 uses becomes the round roll limit for every other player.
- Other players roll, lock/unlock dice and stand within that limit.
- The best poker hand wins the round.

## Hand ranks

From strongest to weakest:

1. Five of a kind.
2. Four of a kind.
3. Full house.
4. Straight.
5. Three of a kind.
6. Two pair.
7. One pair.
8. High card.

## Implementation notes

Recommended internal id:

- `dice_poker`

Do not add category closure, wildcard scoring or full-result continuation to this mode. Those belong to Dice Score.

---

# 2. Dice Score / Marcador de Dados - Category Scoring With Poker Dice

## Status

Implemented.

## Priority

2 - Existing category-scoring mode. Preserve and improve.

## Important clarification

This is the earlier implemented category-scoring game mode, now renamed to Dice Score / Marcador de Dados.

It is not the classic Poker Dice hand-ranking game.

The current implemented game uses five poker-style dice and a category scoring system. The player completes six categories: As, Rey, Reina, Jota, 10 and 9.

Do not replace this game with classic Poker Dice rules.

The real hand-ranking Dice Poker mode now exists separately as `dice_poker`.

## Current known help/localization definition

The existing help text describes the implemented game as follows:

- Five poker-style dice.
- Faces: As, Rey, Reina, Jota, 10 and 9.
- Complete the six categories.
- The highest total score wins.
- On each turn, roll 5 dice.
- Hold/fix dice that should be kept.
- Re-roll free dice up to the configured roll limit.
- Select an unused category.
- Save the score.
- Move to the next player.
- Optional wildcard rule:
  - If wildcard is active, As counts as wildcard for categories that are not As.
  - In the As category, As only counts as As.

## Dice

5 poker-style dice.

Faces:

| Face | Base value |
|---|---:|
| As | 6 |
| Rey | 5 |
| Reina | 4 |
| Jota | 3 |
| 10 | 2 |
| 9 | 1 |

## Categories

- As
- Rey
- Reina
- Jota
- 10
- 9

## Implementation notes

This game should remain available as its own mode.

Recommended internal name examples:

- `dice_score`
- `poker_dice_categories`
- `category_poker_dice`

Avoid internal names that imply classic poker hand ranking.

## UI notes

The visible help/title must use Dice Score / Marcador de Dados so players do not confuse this mode with real Dice Poker.

---

# 2. Farkle / 10.000

## Status

Candidate.

## Priority

2 - First recommended new game after the current implemented mode.

## Also known as

- Farkle
- 10.000
- Ten Thousand
- Diez Mil
- Dix Mille
- Zilch
- Greed

## Players

1 to 6.

## Dice

6 standard six-sided dice.

## Why it fits the app

Farkle has a strong mobile loop:

- Roll.
- Keep scoring dice.
- Decide whether to bank points or risk another roll.
- Lose turn points if no scoring dice appear.
- Repeat until someone reaches the target score.

It is easy to play, addictive and works well against bots.

## Implementation complexity

Medium.

The main challenge is the scoring engine and valid scoring-dice selection.

## Recommended implementation mode

Start with:

- Single player vs target score, or
- Player vs 1 bot.

Then expand to:

- 2 to 6 players.
- Bot difficulty.
- Custom target score.

---

# 3. Mentiroso / Dudo / Perudo / Liar's Dice

## Status

Candidate.

## Priority

3.

## Also known as

- Mentiroso
- Dudo
- Perudo
- Liar's Dice
- Cacho in some regions

## Players

2 to 6.

## Dice

Usually 5 standard dice per player.

## Why it fits the app

This gives the app a very different experience from score-sheet games:

- Hidden information.
- Bluffing.
- Risk.
- Bot personalities.
- Good future online potential.

## Implementation complexity

High.

The game requires:

- Hidden dice per player.
- Bid validation.
- Challenge flow.
- Dice loss.
- Bot decision logic.
- Special variant handling.

## Recommended implementation mode

Implement first as:

- Human vs 1 bot.
- No complex variants.
- Ones can be configurable as wildcards.

Then expand to:

- 3 to 6 players.
- Palifico or similar special round.
- Bot personalities.

---

# 4. Pig / Greedy Pig

## Status

Candidate.

## Priority

4.

## Also known as

- Pig
- Greedy Pig
- Pass the Pigs is a different commercial game and should not be confused with this.

## Players

1 to 4.

## Dice

Usually 1 standard die. Some variants use 2 dice.

## Why it fits the app

This is the fastest game to implement and is excellent for quick mobile sessions.

## Implementation complexity

Low.

## Recommended implementation mode

Start with one die:

- Roll and accumulate turn points.
- If 1 appears, lose turn points.
- Hold/bank to save turn points.
- First to 100 wins.

Add 2-dice variant later.

---

# 5. Shut the Box / Cierra la Caja

## Status

Candidate.

## Priority

5.

## Also known as

- Shut the Box
- Cierra la Caja
- Tric-Trac
- Canoga

## Players

1 to 4.

## Dice

2 standard dice.

## Board

Usually numbers 1 to 9 or 1 to 12.

## Why it fits the app

Very visual and mobile-friendly. It can have a satisfying board interaction where number tiles close/flip.

## Implementation complexity

Medium.

The core rules are simple, but it requires a dedicated board UI.

## Recommended implementation mode

Start with:

- Single player.
- Board 1 to 9.
- Standard 2 dice.
- Score is sum of open tiles when no move is possible.

Then add:

- Multiplayer.
- 1 to 12 board.
- Optional rule: use 1 die when remaining open numbers are low.

---

# 6. Generala

## Status

Candidate.

## Priority

6.

## Also known as

- Generala
- General
- Latin American five-dice category game

## Players

1 to 4.

## Dice

5 standard dice.

## Why it fits the app

Very recognizable in several Spanish-speaking countries. It is close to Yacht-style games but has its own scoring culture and variants.

## Implementation complexity

Medium.

The app already has category-based logic from the current Póker de Dados mode, but Generala uses different categories and standard dice.

## Recommended implementation mode

Implement separately from the current Póker de Dados mode.

Categories usually include:

- 1
- 2
- 3
- 4
- 5
- 6
- Escalera
- Full
- Poker
- Generala
- Optional double Generala or bonus variants

---

# 7. Yacht / Yatzy-style dice sheet

## Status

Candidate.

## Priority

7.

## Also known as

- Yacht
- Yatzy
- Five Dice Classic
- Dice Sheet
- Yahtzee-like game

## Important naming note

Avoid using a trademarked name as the app mode title unless legally reviewed.

Recommended safe names:

- Yacht Dice
- Five Dice Classic
- Classic Dice Sheet
- Dados Clásicos
- Hoja de Dados

## Players

1 to 4.

## Dice

5 standard dice.

## Why it fits the app

This is one of the most familiar five-dice category formats and gives the app a longer strategic mode.

## Implementation complexity

Medium to high.

The scoring sheet is larger than Generala and needs a polished UI.

---

# 8. Classic Poker Dice

## Status

Implemented as Dice Poker / Póker de Dados.

## Priority

8.

## Important clarification

This rule set is now implemented as Dice Poker / Póker de Dados.

The older category-scoring mode has been renamed Dice Score / Marcador de Dados.

Classic Poker Dice is based on poker-style hand rankings.

Keep Dice Poker and Dice Score as separate modes.

## Dice

5 poker dice.

Typical faces:

- As
- Rey
- Reina
- Jota
- 10
- 9

## Objective

Make the best poker-style hand after the allowed rolls.

## Typical hand ranking

From strongest to weakest:

1. Five of a kind
2. Four of a kind
3. Full house
4. Straight
5. Three of a kind
6. Two pairs
7. One pair
8. High card / no pair

There are no suits, so there are no flushes.

## Why it fits the app

It reuses poker-style dice assets and can be a quick alternative mode.

## Implementation complexity

Low to medium.

The main work is evaluating final hand rank and comparing ties.

---

# 9. Ship, Captain and Crew

## Status

Candidate.

## Priority

9.

## Also known as

- Ship Captain Crew
- Ship, Captain, and Crew
- 6-5-4

## Players

1 to 4.

## Dice

5 standard dice.

## Why it fits the app

Very simple and quick. Good as a small casual mode.

## Implementation complexity

Low.

## Core idea

A player needs:

- 6 as the ship.
- 5 as the captain.
- 4 as the crew.

Only after those are secured do the remaining two dice count as cargo score.

---

# 10. Mia / Mexican Dice / México

## Status

Candidate.

## Priority

10.

## Also known as

- Mia
- Mexican Dice
- México
- Mäxchen in German-speaking regions

## Players

2 to 6.

## Dice

2 standard dice.

## Why it fits the app

A small bluffing game. Much simpler than Liar's Dice.

## Implementation complexity

Medium.

Requires hidden rolls, bids and challenge logic.

---

# 11. Cee-lo / 4-5-6

## Status

Later.

## Priority

11.

## Also known as

- Cee-lo
- 4-5-6
- See-Low

## Players

2 or more.

## Dice

3 standard dice.

## Why it may fit later

Very fast, but less strategic than the higher-priority games.

## Implementation complexity

Low.

---

# 12. Bunco

## Status

Later.

## Priority

12.

## Players

Usually many players, often in teams or rotating tables.

## Dice

3 standard dice.

## Why it is later

It is mainly a social group game. It can work with bots, but it is not as strong for a first set of mobile modes.

## Implementation complexity

Medium because of rounds, table flow and bot players.

---

# 13. Left Center Right / LCR

## Status

Later.

## Priority

13.

## Dice

Usually 3 special dice, but can be simulated with standard dice or custom faces.

## Why it is later

Very simple and mostly automatic. It may feel less interactive than the main candidates.

## Implementation complexity

Low.

---

# 14. Craps / Seven-eleven

## Status

Avoid for now.

## Priority

14.

## Dice

2 standard dice.

## Reason

Craps is strongly associated with casino betting. It should not be a priority for the current casual dice app unless it is clearly redesigned as a no-money points game.

## Implementation warning

Do not implement real betting, gambling, crypto rewards or anything that resembles real-money wagering.

---

# 15. Sic Bo

## Status

Avoid for now.

## Priority

15.

## Dice

3 standard dice.

## Reason

Sic Bo is a casino betting game. It is not aligned with the current direction unless redesigned as a pure points/probability minigame.

## Implementation warning

Do not implement real betting, gambling, crypto rewards or anything that resembles real-money wagering.

---

# 16. Zombie Dice-style push-your-luck

## Status

Avoid for now.

## Priority

16.

## Important note

Zombie Dice is a commercial game. Do not clone its name, art, theme or exact product identity.

The generic mechanic of rolling custom dice, banking rewards and avoiding danger can inspire a future original mode with a different theme.

## Possible original alternatives

- Treasure Dice
- Explorer Dice
- Dungeon Loot Dice
- Space Salvage Dice

## Reason

Interesting mechanic, but not needed for the first game catalog implementation phase.

---

# Recommended development roadmap

## Phase 1 - Strong first expansion

1. Pig / Greedy Pig
2. Farkle / 10.000
3. Shut the Box

Reason:

- Pig is very quick.
- Farkle gives depth and replayability.
- Shut the Box gives a visually different experience.

## Phase 2 - Bluffing games

1. Mentiroso / Dudo / Perudo / Liar's Dice
2. Mia / Mexican Dice / México

Reason:

These modes require better AI and hidden information. They are worth doing, but should not block easier modes.

## Phase 3 - Score-sheet classics

1. Generala
2. Yacht / Yatzy-style dice sheet
3. Classic Poker Dice

Reason:

These share some UI and scoring patterns, but need careful separation from the implemented Póker de Dados mode.

## Phase 4 - Secondary/party/casino-safe experiments

1. Ship, Captain and Crew
2. Cee-lo / 4-5-6
3. Bunco
4. LCR

## Not recommended unless direction changes

- Craps
- Sic Bo
- Direct Zombie Dice clone

---

# Agent checklist before implementing a game

- [ ] Read `dice_games_catalog.md`.
- [ ] Read `dice_games_rules.md`.
- [ ] Confirm selected game status is not already `Implemented`.
- [ ] Do not alter existing Póker de Dados rules unless the task explicitly says so.
- [ ] Create or update game selection UI if needed.
- [ ] Add/extend localization keys in English source text.
- [ ] Add Spanish/French translations if the project currently supports them.
- [ ] Add or update contextual help for the touched game page.
- [ ] Update `work_done.txt`.
- [ ] Add manual testing notes.
