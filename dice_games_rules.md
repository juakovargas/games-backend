# Dice Games Rules

Project: Dice Table / Godot dice games application  
Purpose: Store playable rules for current and future dice games.

## Important project rule for agents

This file contains the rules that should be followed when implementing each game.

Before implementing a game:

1. Read `dice_games_catalog.md`.
2. Read the full rule section for the selected game in this file.
3. Keep existing implemented rules intact.
4. Do not merge different games just because their names are similar.
5. If a rule must be changed for mobile usability, document the variant clearly in this file and in `work_done.txt`.
6. Any text visible to players must be prepared for localization.
7. If help text exists for a game, update it when the rules change.

---

# 1. Dice Poker / Póker de Dados - Hand Ranking Poker Dice

## Status

Implemented.

## Critical clarification

This is the real local Dice Poker game. It is hand-ranking based, not category-scoring based.

Dice Score / Marcador de Dados is the separate category-scoring variant.

## Components

- 5 poker-style dice.
- Each die has 6 faces:
  - As
  - Rey
  - Reina
  - Jota
  - 10
  - 9

## Objective

Win the round with the best poker dice hand.

## Round flow

1. Player 1 rolls all 5 dice.
2. Player 1 may hold/fix dice and reroll only the unlocked dice.
3. Player 1 may stand after 1, 2 or 3 rolls.
4. The number of rolls Player 1 used becomes the round roll limit.
5. Each other player gets up to that same roll limit.
6. Other players may also hold/fix dice and stand early.
7. When every player has stood, compare final hands.
8. The strongest hand wins the round.

## Hand ranks

Strongest to weakest:

1. Five of a kind
2. Four of a kind
3. Full house
4. Straight
5. Three of a kind
6. Two pair
7. One pair
8. High card

## Face strength

Ace is highest, then King, Queen, Jack, 10 and 9.

## Straights

Because poker dice have six ordered faces, the valid 5-dice straights are:

- 9, 10, J, Q, K
- 10, J, Q, K, A

## Tie-breaking

Compare hand rank first. If the rank is the same, compare the relevant group face values, then remaining kickers from high to low.

Examples:

- J J J A A = Full house, Jacks over Aces.
- K K K K 9 = Four of a kind, Kings.
- A A A A A = Five of a kind, Aces.
- 10 J Q K A = Straight, Ace high.
- 9 10 J Q K = Straight, King high.

## Implementation notes

Do not add category closure, wildcard scoring or full-result continuation to this mode.

---

# 2. Dice Score / Marcador de Dados - Category Scoring With Poker Dice

## Status

Implemented.

## Critical clarification

This is the earlier implemented category-scoring game, now renamed to Dice Score / Marcador de Dados.

This is not classic Poker Dice hand ranking.

This game uses poker-style dice, but the scoring is category-based. The player completes the categories As, Rey, Reina, Jota, 10 and 9.

The real hand-ranking Dice Poker game now exists separately as `dice_poker`.

## Components

- 5 poker-style dice.
- Each die has 6 faces:
  - As
  - Rey
  - Reina
  - Jota
  - 10
  - 9

## Face values

| Face | Value |
|---|---:|
| As | 6 |
| Rey | 5 |
| Reina | 4 |
| Jota | 3 |
| 10 | 2 |
| 9 | 1 |

## Objective

Complete all six categories and finish with the highest total score.

## Categories

Each player must complete each category once:

1. As
2. Rey
3. Reina
4. Jota
5. 10
6. 9

## Turn flow

1. The current player rolls 5 dice.
2. The player may hold/fix any dice they want to keep.
3. The player may re-roll the free dice up to the configured roll limit.
4. The player selects one unused category.
5. The game calculates the score for that category.
6. The category is marked as used for that player.
7. Turn passes to the next player.
8. The game ends when all players complete all categories.

## Scoring rule

For the selected category, count how many dice match that face.

Use the selected face value and the number of matches to calculate the score.

| Number of matching dice | Score |
|---:|---:|
| 5 matches | +2 × face value |
| 4 matches | +1 × face value |
| 3 matches | 0 |
| 2 matches | -1 × face value |
| 1 match | -2 × face value |
| 0 matches | -3 × face value |

## Examples

### Example 1

Selected category: Rey  
Rey value: 5  
Final dice contain 4 Reyes.

Score:

`+1 × 5 = +5`

### Example 2

Selected category: 10  
10 value: 2  
Final dice contain 1 ten.

Score:

`-2 × 2 = -4`

### Example 3

Selected category: As  
As value: 6  
Final dice contain 5 Ases.

Score:

`+2 × 6 = +12`

## Wildcard rule

If wildcard mode is active:

- As counts as a wildcard for categories that are not As.
- In the As category, As only counts as As.
- The wildcard must never make the As category count non-As dice as As.

## End of game

The game ends when every player has completed all six categories.

Winner:

- Highest total score wins.
- If there is a tie, keep the tie unless a future explicit tie-break rule is added.

## Implementation notes

Do not replace these rules with classic Poker Dice.

Do not add poker hand rankings to this mode.

Do not add full house, straight, four-of-a-kind or five-of-a-kind categories to this mode unless the task explicitly asks for a new variant.

The help/localization currently describes this game and should remain aligned with these rules.

---

# 2. Farkle / 10.000

## Status

Implemented as Dice Poker / Póker de Dados.

## Components

- 6 standard six-sided dice.
- Scoreboard.
- Target score, normally 10,000.

## Objective

Be the first player to reach or exceed the target score.

## Turn flow

1. Player rolls all available dice.
2. Player must select at least one scoring die or scoring combination.
3. The selected score is added to temporary turn points.
4. Player chooses:
   - Bank points and end turn.
   - Continue rolling the remaining dice.
5. If all 6 dice have been scored, the player gets hot dice and may roll all 6 dice again.
6. If a roll has no scoring dice or combinations, the player Farkles:
   - Temporary turn points are lost.
   - Turn ends.
7. Banked points are added to the player's total.

## Standard scoring proposal

Use this as the app's default scoring unless explicitly changed.

| Combination | Points |
|---|---:|
| Single 1 | 100 |
| Single 5 | 50 |
| Three 1s | 1000 |
| Three 2s | 200 |
| Three 3s | 300 |
| Three 4s | 400 |
| Three 5s | 500 |
| Three 6s | 600 |
| Four of a kind | 2 × three-of-a-kind score |
| Five of a kind | 3 × three-of-a-kind score |
| Six of a kind | 4 × three-of-a-kind score |
| Straight 1-2-3-4-5-6 | 1500 |
| Three pairs | 1500 |
| Two triplets | 2500 |

## Minimum bank rule

Recommended default:

- A player may bank points from the first turn without a minimum opening score.

Optional variant:

- Require 500 points before entering the scoreboard.

## Bot notes

A simple bot can:

- Bank if turn points >= 500.
- Continue if turn points < 500 and at least 3 dice remain.
- Be more conservative when near victory.

## Mobile UI notes

Need:

- Roll button.
- Bank button.
- Dice selection.
- Temporary turn score.
- Total score.
- Clear Farkle message.
- Hot dice message.

---

# 3. Mentiroso / Dudo / Perudo / Liar's Dice

## Status

Candidate.

## Components

- 5 dice per player.
- Hidden dice area per player.
- Public bid display.
- Challenge action.

## Objective

Be the last player remaining with at least one die.

## Setup

1. Each player starts with 5 dice.
2. All players roll secretly.
3. Each player can only see their own dice.

## Bid structure

A bid has:

- Quantity.
- Face value.

Example:

- "There are at least four 3s among all dice."

## Turn flow

1. First player makes an opening bid.
2. Next player must either:
   - Raise the bid.
   - Challenge the previous bid.
3. If raising, the new bid must be higher.
4. If challenging, all dice are revealed.
5. Count the dice matching the previous bid.
6. Resolve:
   - If the bid was true, challenger loses one die.
   - If the bid was false, bidder loses one die.
7. Players with zero dice are eliminated.
8. Remaining players roll again.
9. Continue until one player remains.

## Bid raising rule

Recommended simple default:

A bid is higher if:

- Quantity is higher, regardless of face.
- Or quantity is the same and face value is higher.

## Wild ones rule

Recommended as configurable:

- If enabled, 1s count as wildcards for non-1 bids.
- If disabled, 1s only count as 1s.

## Special variants

Do not implement in first version unless explicitly requested:

- Palifico.
- Exact bid.
- Calza.
- Reverse direction.
- Multiple challenge types.

## Bot notes

Bot needs probability-based decisions.

Simple first bot:

- Calculate visible own dice.
- Estimate hidden dice count.
- Challenge very unlikely bids.
- Raise plausible bids.

## Mobile UI notes

Need:

- Own dice visible.
- Opponent dice hidden.
- Current bid display.
- Raise controls.
- Challenge button.
- Reveal animation.

---

# 4. Pig / Greedy Pig

## Status

Candidate.

## Components

- 1 standard die.
- Total score per player.
- Temporary turn score.

## Objective

Be the first player to reach 100 points.

## Turn flow

1. Current player rolls one die.
2. If result is 2, 3, 4, 5 or 6:
   - Add result to temporary turn score.
   - Player may roll again or hold.
3. If result is 1:
   - Temporary turn score becomes 0.
   - Turn ends immediately.
4. If player holds:
   - Add temporary turn score to total score.
   - Turn ends.
5. First player to reach or exceed 100 wins.

## Recommended app settings

- Target score: 50, 100 or 150.
- Players: 1 to 4.
- Bot difficulty: cautious, normal, risky.

## Bot notes

Simple bot:

- Hold when temporary score >= 20.
- Hold if banking points would win the game.
- Take more risk if far behind.

## Two-dice variant

Can be added later.

Suggested rules:

- Roll 2 dice.
- If neither die is 1, add both dice.
- If one die is 1, lose turn points and end turn.
- If both dice are 1, lose turn points and optionally lose additional total points.

---

# 5. Shut the Box / Cierra la Caja

## Status

Candidate.

## Components

- 2 standard dice.
- Number tiles 1 to 9 by default.
- Optional board 1 to 12.

## Objective

Close as many tiles as possible. Best score is the lowest sum of remaining open tiles. Perfect result is closing every tile.

## Setup

All number tiles start open.

## Turn flow

1. Player rolls 2 dice.
2. Sum the dice.
3. Player must close one or more open tiles whose total equals the dice sum.
4. Closed tiles cannot be used again.
5. Player rolls again.
6. If no valid tile combination exists for the rolled sum, the turn ends.
7. Score is the sum of all remaining open tiles.

## Example

Open tiles:

1, 2, 3, 4, 5, 6, 7, 8, 9

Roll:

3 + 4 = 7

Valid choices include:

- Close 7.
- Close 1 + 6.
- Close 2 + 5.
- Close 3 + 4.
- Close 1 + 2 + 4.

## Winning

Single player:

- Try to score as low as possible.
- Score 0 means Shut the Box.

Multiplayer:

- Each player takes one full turn.
- Lowest remaining tile sum wins.

## Optional one-die rule

Later variant:

- If the remaining open tiles are only 1 to 6, allow rolling one die.

## Mobile UI notes

Need:

- Tile buttons.
- Highlight valid combinations.
- Roll button.
- Confirm selection button.
- Current open-tile total.

---

# 6. Generala

## Status

Candidate.

## Components

- 5 standard dice.
- Score sheet.
- Up to 3 rolls per turn.

## Objective

Complete the score sheet and finish with the highest total score.

## Turn flow

1. Roll 5 dice.
2. Hold any dice.
3. Re-roll free dice up to two more times.
4. Choose one unused category.
5. Score the category.
6. Category becomes unavailable for the rest of the game.
7. Continue until all categories are filled.

## Recommended categories

| Category | Scoring |
|---|---:|
| Ones | Sum of 1s |
| Twos | Sum of 2s |
| Threes | Sum of 3s |
| Fours | Sum of 4s |
| Fives | Sum of 5s |
| Sixes | Sum of 6s |
| Escalera | Fixed score |
| Full | Fixed score |
| Poker | Fixed score |
| Generala | Fixed score |

## Suggested fixed scores

Use these unless the project chooses a different local variant:

| Category | Normal | Served / first roll |
|---|---:|---:|
| Escalera | 20 | 25 |
| Full | 30 | 35 |
| Poker | 40 | 45 |
| Generala | 50 | Automatic win optional |

## Combination definitions

### Escalera

Valid straights:

- 1-2-3-4-5
- 2-3-4-5-6
- Optional circular variant: 3-4-5-6-1

### Full

Three dice of one value and two dice of another value.

### Poker

Four dice of the same value.

### Generala

Five dice of the same value.

## Optional variants

Do not add until requested:

- Double Generala.
- Automatic win with served Generala.
- Forced category selection.
- Multiple scoring variants by country.

---

# 7. Yacht / Yatzy-style dice sheet

## Status

Candidate.

## Important naming note

Avoid trademarked game names in the app title.

Recommended app names:

- Yacht Dice
- Five Dice Classic
- Dice Sheet
- Dados Clásicos

## Components

- 5 standard dice.
- 13-category score sheet.
- Up to 3 rolls per turn.

## Objective

Complete the score sheet and finish with the highest total score.

## Turn flow

1. Roll 5 dice.
2. Hold any dice.
3. Re-roll free dice up to two more times.
4. Choose one unused category.
5. Score it.
6. Continue until all categories are filled.

## Suggested categories

### Upper section

| Category | Scoring |
|---|---|
| Ones | Sum of 1s |
| Twos | Sum of 2s |
| Threes | Sum of 3s |
| Fours | Sum of 4s |
| Fives | Sum of 5s |
| Sixes | Sum of 6s |

Upper bonus:

- If upper section total reaches 63 or more, add 35 bonus points.

### Lower section

| Category | Scoring |
|---|---:|
| Three of a kind | Sum of all dice if valid |
| Four of a kind | Sum of all dice if valid |
| Full house | 25 |
| Small straight | 30 |
| Large straight | 40 |
| Five of a kind | 50 |
| Chance | Sum of all dice |

## Definitions

### Small straight

Any sequence of four:

- 1-2-3-4
- 2-3-4-5
- 3-4-5-6

### Large straight

Any sequence of five:

- 1-2-3-4-5
- 2-3-4-5-6

### Full house

Three of one value and two of another.

## Mobile UI notes

The score sheet is large. Use:

- Scrollable sheet.
- Clear used/unused categories.
- Preview score before selecting.
- Confirmation before locking a category.

---

# 8. Classic Poker Dice

## Status

Candidate.

## Critical clarification

Classic Poker Dice is now the implemented Dice Poker / Póker de Dados mode.

This game evaluates poker-style hands.

The old category-scoring game evaluates one selected face category at a time and is now Dice Score / Marcador de Dados.

Keep both game modes separate.

## Components

- 5 poker dice.
- Each die usually has:
  - As
  - Rey
  - Reina
  - Jota
  - 10
  - 9

## Objective

Make the strongest poker-style hand.

## Turn flow

1. Roll 5 dice.
2. Hold any dice.
3. Re-roll free dice up to two more times.
4. Final hand is evaluated.
5. Highest hand wins.

## Hand ranking

From strongest to weakest:

1. Five of a kind
2. Four of a kind
3. Full house
4. Straight
5. Three of a kind
6. Two pairs
7. One pair
8. High card / no pair

## Face ranking

Suggested ranking from high to low:

1. As
2. Rey
3. Reina
4. Jota
5. 10
6. 9

## Straight

With poker dice faces, the only full straight is:

- 9, 10, Jota, Reina, Rey, As cannot fit into five dice as six ordered faces.
- Therefore define the game variant clearly.

Recommended app variant:

Valid five-face straights:

- 9-10-Jota-Reina-Rey
- 10-Jota-Reina-Rey-As

## Tie-breaking

Recommended:

1. Compare hand rank.
2. Compare value of grouped dice.
3. Compare remaining high dice.
4. If still equal, tie.

## Mobile UI notes

This can reuse some current poker-dice visuals, but the scoring and help must be separate from the implemented category-scoring Póker de Dados.

---

# 9. Ship, Captain and Crew

## Status

Candidate.

## Components

- 5 standard dice.
- Up to 3 rolls per turn.

## Objective

Secure:

1. Ship = 6
2. Captain = 5
3. Crew = 4

Then score cargo using the remaining two dice.

## Turn flow

1. Roll 5 dice.
2. If a 6 appears, keep it as the ship.
3. After ship is secured, if a 5 appears, keep it as the captain.
4. After captain is secured, if a 4 appears, keep it as the crew.
5. Remaining dice are cargo.
6. Player may roll up to 3 times total.
7. If ship, captain and crew are not all secured, score is 0.
8. If all are secured, score is the sum of the two cargo dice.

## Important order rule

The app should enforce order:

- 6 must be secured before 5.
- 5 must be secured before 4.

Optional casual variant:

- Allow 6, 5 and 4 to be identified from the final roll regardless of order.

For first implementation, use the stricter ordered version.

## Winning

Highest cargo score wins.

---

# 10. Mia / Mexican Dice / México

## Status

Candidate.

## Components

- 2 standard dice.
- Hidden roll per player.
- Bid/challenge system.

## Objective

Avoid being caught bluffing and avoid incorrectly challenging.

## Roll value format

The higher die is read as the tens digit and the lower die as the units digit.

Examples:

- 6 and 4 = 64
- 3 and 1 = 31

## Ranking proposal

From strongest to weakest:

1. 21, called Mia or México.
2. Doubles, from 66 down to 11.
3. Normal numbers, from 65 down to 31, excluding reversed duplicates because high die is always first.

## Turn flow

1. Player rolls two dice secretly.
2. Player announces a value.
3. Next player may:
   - Accept and roll, then announce a higher value.
   - Challenge.
4. If challenged:
   - Dice are revealed.
   - If announcement was true or understated, challenger loses.
   - If announcement was false and higher than actual roll, announcer loses.
5. Losing player receives a penalty point or loses a life.
6. Continue until one player wins.

## Recommended app scoring

Use lives instead of drinking/betting rules:

- Each player starts with 3 lives.
- Lose a challenge = lose 1 life.
- Zero lives = eliminated.

---

# 11. Cee-lo / 4-5-6

## Status

Later.

## Components

- 3 standard dice.

## Objective

Roll a winning combination or establish a point that beats the opponent.

## Common ranking

Strong results:

1. 4-5-6 = automatic win.
2. Triples, 6-6-6 down to 1-1-1.
3. Pair + point:
   - If two dice are equal, the third die is the point.
   - Higher point wins.
4. No valid result = roll again or lose depending on variant.
5. 1-2-3 = automatic loss.

## Recommended app variant

Avoid betting.

Use round points:

- Win round = +1.
- First to 5 rounds wins.

---

# 12. Bunco

## Status

Later.

## Components

- 3 standard dice.
- Six rounds.

## Objective

Score points by rolling the target number of the current round.

## Rounds

Round target numbers:

1. Ones
2. Twos
3. Threes
4. Fours
5. Fives
6. Sixes

## Turn flow

1. Current round defines the target number.
2. Player rolls 3 dice.
3. Each die matching the target number scores 1 point.
4. If all 3 dice match the target number, player scores Bunco bonus.
5. Player continues while scoring.
6. If no target number appears, turn passes.

## Suggested scoring

| Result | Points |
|---|---:|
| One target die | 1 |
| Two target dice | 2 |
| Three target dice / Bunco | 21 |
| Three of a kind but not target | 5 |

## Winning

After six rounds, highest score wins.

---

# 13. Left Center Right / LCR

## Status

Later.

## Components

- 3 special dice or simulated custom dice.
- Tokens per player.

## Objective

Be the last player with tokens.

## Dice faces

Typical custom die faces:

- L = pass one token left.
- C = put one token in center.
- R = pass one token right.
- Dot = keep token.

## Turn flow

1. Player rolls up to 3 dice depending on how many tokens they have.
2. Resolve each die:
   - L: pass token to left.
   - C: move token to center.
   - R: pass token to right.
   - Dot: keep token.
3. Turn passes to next player.
4. Players with no tokens skip rolling but may receive tokens later.
5. Game ends when only one player has tokens.

## Mobile note

This may feel too automatic. Add only if party-game variety is needed.

---

# 14. Craps / Seven-eleven

## Status

Avoid for now.

## Components

- 2 standard dice.

## Warning

Do not implement real betting.

Only implement if redesigned as a points-only dice game.

## Basic pass-line style flow for a safe points variant

1. Come-out roll:
   - 7 or 11 wins the round.
   - 2, 3 or 12 loses the round.
   - Any other number becomes the point.
2. Point phase:
   - Roll until the point appears again or 7 appears.
   - Point appears first: win.
   - 7 appears first: lose.

## App-safe scoring

- Win = +1 round point.
- Lose = 0.
- First to 5 round points wins.

---

# 15. Sic Bo

## Status

Avoid for now.

## Components

- 3 standard dice.

## Warning

This is a casino betting game.

Do not implement real betting.

## Possible safe adaptation

If ever added, convert it to prediction points:

1. Player predicts one of:
   - Small total.
   - Big total.
   - Exact total.
   - Triple.
   - Specific pair.
2. Roll 3 dice.
3. Award points based on prediction difficulty.

## Recommendation

Do not implement unless the app intentionally adds a casino-inspired but no-money section.

---

# 16. Zombie Dice-style push-your-luck

## Status

Avoid for now.

## Warning

Do not clone the commercial game name, theme, art or identity.

## Generic mechanic

A future original game could use:

- Custom dice.
- Reward symbols.
- Danger symbols.
- Re-roll decision.
- Bust threshold.

## Possible original theme

Treasure Dice:

- Treasure = points.
- Trap = danger.
- Map = reroll/continue symbol.

## Generic turn flow

1. Draw or select a set of custom dice.
2. Roll them.
3. Bank reward symbols.
4. Accumulate danger symbols.
5. Decide whether to continue or stop.
6. If danger reaches the limit, lose turn rewards.
7. First to target score wins.

## Recommendation

Not part of the first implementation roadmap.
