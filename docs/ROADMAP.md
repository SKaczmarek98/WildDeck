# WildDeck Roadmap

This is a living document for WildDeck gameplay direction, planned mechanics, and ideas.

It is intentionally not a detailed technical specification. Architecture should evolve from real gameplay requirements rather than from speculative future abstractions.

Legend:

- `[x]` implemented
- `[ ]` planned / not implemented
- **NEXT** — strong candidate for near-term work
- **LATER** — intentionally deferred
- **IDEA** — interesting, but not yet committed

## Current direction

WildDeck is a PvE turn-based roguelike deckbuilder.

Current combat model:

```text
1 Player
vs
1..N Enemies
```

The Player uses Cards.

Enemies currently resolve their own automatic turns through `Enemy::takeTurn()`. Goblin deals direct damage; Spider applies Poison.

PvP is not a current requirement.

## Current foundation

- [x] Cards
- [x] Deck
- [x] Card collections / hand
- [x] Draw pile and discard pile inside Combat
- [x] Mana / card cost
- [x] `RestoreManaEffect` — immediate mana recovery, capped at the Player's maximum
- [x] Effects
- [x] Target resolution
- [x] Play Requirements
- [x] Atomic card resolution before mutation
- [x] `CombatantInterface`
- [x] Player
- [x] Enemy
- [x] Multiple Enemies
- [x] Combat turn lifecycle
- [x] Automatic Enemy turns
- [x] Dead Combatants are skipped
- [x] `VICTORY` / `DEFEAT`
- [x] Burn
- [x] Poison
- [x] Regeneration
- [x] Stun — one non-stacking action block; turn-start statuses still process
- [x] Armor — temporary absorption pool with Card support and bypassing damage rules
- [x] Basic Enemy fixed-damage attack (Goblin)
- [x] Polymorphic Enemy turns (`Enemy::takeTurn()`)
- [x] First status-inflicting Enemy (Spider applies Poison)
- [x] Initiative: d20 roll + Combatant modifier, stable turn order
- [x] PHPUnit coverage for core Combat flow

## Combat mechanics

### Initiative — DONE (core)

Combat order is determined once at Combat start, independently of constructor order.

- [x] Each Combatant rolls initiative when Combat begins (`1k20`).
- [x] Combatants provide an intrinsic initiative modifier.
- [x] Sort Combatants by descending final initiative.
- [x] Equal totals preserve the original participant order (stable tie-breaking).
- [x] Dice rolling is injectable and deterministic in tests.
- [x] Integration tests cover Player-first, Enemy-first, turn order, and lethal opening attacks.

Implemented formula:

```text
d20 roll
+ Combatant initiative modifier
= final initiative
```

### Situational initiative modifiers — LATER

- [ ] Support encounter-specific initiative bonuses or penalties without permanently changing the Combatant.

Examples:

- ambush / surprise,
- enemies jumping out of bushes,
- temporary slow,
- temporary initiative bonus.

Guaranteed first actions or surprise rounds should be treated as separate gameplay decisions, not automatically represented with arbitrary huge modifier values.

Do not design a large encounter modifier framework before one is actually needed.

### Armor — DONE (core)

Armor is a temporary defensive pool shared by Player and Enemies, not a persistent stat or Status.

- [x] Starts at 0; `addArmor()` accumulates Armor granted by Cards through `AddArmorEffect`.
- [x] Ordinary `takeDamage()` consumes Armor first (1 point absorbs 1 damage); any excess reduces HP.
- [x] Armor never becomes negative; negative Armor grants are rejected.
- [x] Armor remains available against subsequent opponents' attacks until the owner's next turn begins.
- [x] Owner's turn-start Status effects resolve **before** `resetArmor()`, including during a turn skipped by Stun.
- [x] The Player's own Card can grant Armor using the existing Effect and targeting model.
- [x] `takeDamage($amount, bypassArmor: true)` lets a damage source bypass Armor without consuming it.
- [x] Poison bypasses Armor and damages HP using its current decreasing-stack behavior.
- [x] Burn bypasses Armor and damages HP. When the target still has Armor at the start-of-turn tick, Burn deals **50% more damage**, truncated to an integer. It does not consume Armor.
- [x] PHPUnit coverage includes absorption, bypassing, initiative ordering, Stun, status timing, lethal status damage, and Card integration.

Current Turn start order: process owner Statuses → reset owner's Armor → check combat outcome → handle skipped actions / normal action.

Future Items may grant Armor, but Item ownership and triggers are **not implemented**. Reconsider a dedicated damage-resolution pipeline only when a concrete mechanic (such as Fatigue or Damage Boost) needs it.

### Stun — DONE

- [x] `StunStatus` blocks one action opportunity and then expires.
- [x] Stun is binary: reapplying an active Stun does not stack or extend it.
- [x] A stunned Combatant still processes Poison, Burn, and Regeneration at turn start.
- [x] A stunned Player skips drawing Cards and restoring Mana for the blocked turn.
- [x] Stun applied to the active Player during card play ends that turn only after all card effects resolve and the played Card leaves the Hand.
- [x] Stun works for both Player and Enemy without special-casing specific Enemy types.
- [x] PHPUnit tests cover action blocking, reapplication, self-Stun, turn-start Statuses, and combat-ending interactions.

Stun is consumed when it actually prevents an action, rather than automatically expiring during `processStatuses()`. A self-Stun on the active Player uses the current turn; their next turn is available.

### Fatigue

Original idea:

> The next attack deals 50% damage.

- [ ] Add Fatigue or equivalent debuff.
- [ ] Decide exact rounding rules.
- [ ] Consume it after the relevant attack.
- [ ] Define whether it modifies only direct attacks or all outgoing damage.

### Damage Boost

Original idea:

> The next attack deals 50% more damage.

- [ ] Add a temporary outgoing damage boost.
- [ ] Consume it after the relevant attack.
- [ ] Define interaction/order with Fatigue and other modifiers.

Fatigue and Damage Boost will likely require damage to know more about its source than current `DamageEffect` does.

Do not build the modifier architecture before implementing a concrete mechanic that needs it.

### Mana / Stamina Boost

Original idea:

> Temporarily or immediately increase the resource available for playing Cards.

Possible variants:

- [x] restore additional mana immediately (`RestoreManaEffect`),
- [ ] increase mana for the current turn,
- [ ] temporarily increase maximum mana,
- [ ] persistent max-mana upgrade.

Immediate restoration is implemented and covered by Card-play tests, including recovery below and up to the maximum.

Do not implement all variants at once.

### Card-play limit debuff

Original idea:

> A debuff such as numbness limits the Player to e.g. 3 Cards per turn.

- [ ] Track Cards played during the current Player turn.
- [ ] Add a limit mechanic only when implementing the debuff.
- [ ] Reset turn-specific counters when a new Player turn begins.

Avoid introducing a generic action-point system unless more mechanics require one.

## Statuses

### Poison

- [x] Poison stacks.
- [x] Current Poison damage equals current stacks.
- [x] Poison decreases after processing each owner turn.
- [x] Reapplying Poison increases its stacks/duration.
- [x] Poison damage bypasses Armor without consuming it.

Current model example:

```text
Poison 5
turn 1 -> 5 damage
turn 2 -> 4 damage
turn 3 -> 3 damage
turn 4 -> 2 damage
turn 5 -> 1 damage
```

### Burn

- [x] Deals fixed base damage at the start of each owner's turn for a configured duration (unlike decreasing Poison).
- [x] Stacking currently extends duration while keeping the original base damage.
- [x] Bypasses Armor and deals 50% bonus damage (integer truncation) when the owner has Armor at the moment Burn resolves.
- [x] Does not consume Armor; the owner's remaining Armor expires after turn-start Status processing.

Future balancing of the 50% modifier is an open gameplay question, not missing core functionality.

### Regeneration

- [x] Heals at the start of the owner's turn.
- [x] Cannot heal above maximum health.

### Future Status ideas

- [ ] Fatigue
- [ ] Damage Boost
- [ ] Card-play limit debuff
- [ ] Other future mechanics only when there is a concrete gameplay reason.

## Cards

### Temporary Cards

Original idea:

> Create a Card that exists only for the current turn.

- [ ] Add a mechanic that creates Temporary Cards.
- [ ] Decide whether they are added directly to Hand.
- [ ] Unused Temporary Cards should probably disappear at turn end.
- [ ] Decide whether played Temporary Cards go to discard or disappear immediately.
- [ ] Decide whether Temporary Cards can ever enter the persistent Deck.

This feature should be implemented after card-zone lifecycle rules are clearer.

## Enemies and AI

### Current — DONE (basic polymorphic actions)

- [x] Enemy participates as a Combatant.
- [x] Enemy has health and Statuses.
- [x] Enemy can receive normal Effects.
- [x] `Combat` delegates Enemy turns to `Enemy::takeTurn()`.
- [x] Goblin performs a basic fixed-damage attack automatically.
- [x] Spider applies `PoisonStatus(1)` using the existing `ApplyStatusEffect`.
- [x] PHPUnit tests cover Goblin, Spider, and generic turn flow with `TestEnemy`.

The current approach uses simple Enemy subclasses rather than a separate action/AI framework. Enemies do not play Cards.

### Further Enemy actions — LATER

Possible future examples:

```text
Pyromancer
-> Apply Burn

Healer
-> Heal an ally
```

- [ ] Add further distinct Enemy abilities when gameplay needs them.
- [ ] Decide ally targeting when a healing or buffing Enemy is introduced.
- [ ] Consider action composition only when multiple concrete behaviors reveal duplication.

Do not create a large AI hierarchy or make Enemies play Cards without a concrete reason.

### Later AI

- [ ] Enemy with multiple possible actions.
- [ ] Action-selection logic.
- [ ] Predictable patterns / alternating actions.
- [ ] Conditional decisions.
- [ ] Enemy intents visible to the Player.
- [ ] Boss behavior.

Start with deterministic/simple behavior before adding intelligent decision-making.

## Persistent Deck and Run — LATER

A major future step is moving from one isolated Combat to a roguelike Run.

### Persistent Deck

- [ ] Define Deck ownership outside Combat.
- [ ] Persistent Deck survives between Combats.
- [ ] Combat creates temporary draw/discard/hand zones from the persistent Deck.
- [ ] Define cleanup at the end of Combat.

### Run

Possible future model:

```text
Run
├── Player
├── Deck
├── Gold
├── Items / Trinkets
└── current Combat / encounter
```

- [ ] Multiple Combats in one Run.
- [ ] Player death ends the Run.
- [ ] Carry persistent state between Combats.

Do not introduce `Run` until multiple Combats and rewards actually need an owner.

## Combat rewards and drops — LATER

Original ideas:

- after Combat, choose one Card from several,
- add the selected Card to the Deck,
- receive Gold,
- receive item/trinket drops.

Planned mechanics:

- [ ] Generate Card reward choices after victory.
- [ ] Choose one Card from multiple candidates.
- [ ] Add chosen Card to the persistent Deck.
- [ ] Gold reward.
- [ ] Item / Trinket drops.
- [ ] Possibly different reward tables for normal, elite, and boss encounters.

Reward mechanics depend on a persistent Run/Deck model and should follow that work.

## Items / Trinkets — LATER

Items/Trinkets should provide persistent passive modifiers.

Original examples:

- Poison applied by the Player gets +1 stack.
- Poison deals +1 damage.
- Initiative bonus.
- Other persistent Combat modifiers.

Potential ideas:

- [ ] Item / Trinket ownership.
- [ ] Passive modifier system.
- [ ] Poison stack modifier.
- [ ] Poison damage modifier.
- [ ] Initiative modifier.
- [ ] Starting mana modifier.
- [ ] Other Card / Status / Combat modifiers.

Do not build a generic modifier/event system before concrete Items exist.

First implement the underlying mechanics that Items will modify.

## Ideas / not committed

This section is for ideas worth preserving without treating them as accepted requirements.

- **IDEA:** elite enemies.
- **IDEA:** bosses with deterministic or multi-phase patterns.
- **IDEA:** visible Enemy intent.
- **IDEA:** surprise / ambush encounters that modify initiative.
- **IDEA:** Card upgrades.
- **IDEA:** character classes / Player variants.
- **IDEA:** companions or summons as future Combatants.
- **IDEA:** special non-combat encounters.
- **IDEA:** shops / merchants.
- **IMPLEMENTED (Dec 2026):** Core damage-source-specific Armor interactions: Poison bypasses Armor and Burn bypasses Armor with a +50% bonus against armored targets. Future variations remain optional design ideas; see **Combat mechanics → Armor** and **Statuses → Burn**.

Move an idea into a planned section only when we decide to actually build it.

## Suggested near-term order

This is guidance, not a hard commitment:

1. Fatigue and Damage Boost (decide whether a damage-resolution pipeline is warranted).
2. Further Mana/Stamina modifiers (temporary/max mana boosts).
3. Card-play limit debuff.
4. Temporary Cards.
5. Persistent Deck / multiple Combats.
6. Rewards, Gold, drops.
7. Items / Trinkets.
8. Further Enemy abilities and more advanced AI/bosses.

Core initiative, distinct Enemy behaviors, Stun, and temporary Armor with Poison/Burn interactions are complete. Situational initiative modifiers and advanced Enemy AI remain later enhancements.

Reorder this list when implementation teaches us something new.
