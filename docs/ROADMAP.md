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

### Armor — NEXT (design discussion; not implemented)

Working gameplay direction (discussed, subject to refinement):

- [ ] Armor starts at 0 and is a temporary pool that absorbs incoming damage before HP (1 Armor absorbs 1 damage).
- [ ] Armor is consumed as it absorbs damage; damage exceeding the remaining Armor reduces HP.
- [ ] Cards can grant Armor; future Items may grant Armor in an appropriate turn event.
- [ ] Unspent Armor expires at the start of its owner's next turn, rather than immediately at the end of the turn in which it was gained.
- [ ] Define exact turn-start ordering of Armor expiration versus Status processing (including Stun).
- [ ] Define which damage sources interact with Armor and how; do not assume all calls to `takeDamage()` should consume Armor.

Tentative interaction ideas (NOT finalized):

- **Poison:** should probably bypass Armor and damage HP directly, representing poison already in the bloodstream.
- **Burn:** could interact differently with Armor, possibly causing extra damage to armored targets because heated armor increases the harm. Exact rule, numbers, and balance are undecided.
- Different damage effects may need different mitigation / bypass behavior. Decide from concrete gameplay examples rather than introducing a generic damage-type framework immediately.
- Revisit the intended **Burn timing and duration semantics** while designing these interactions; see the Burn section. Do not equate this open design question with a confirmed implementation bug.

Armor is expected to help reveal whether a real damage-resolution pipeline is needed. Avoid building it before a concrete mechanic demonstrates the requirement.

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

- [x] Current implementation deals fixed damage for a configured number of owner turns.
- [x] Stacking currently extends duration while keeping the original Burn damage.
- [ ] **Design review (not yet decided):** reconsider how Burn should work over time and whether it should interact with Armor (including a possible increased effect against armored targets).

Current code processes Burn at owner turn start and decrements its duration. The proposed rework concerns intended gameplay behavior; the new rules are not agreed on yet.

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
- **IDEA / discussion checkpoint (Dec 2026):** Damage-source-specific Armor interactions, especially Poison bypassing protection and Burn potentially becoming stronger against Armor. Tentative only; revisit after discussing design ideas with a collaborator. See **Combat mechanics → Armor** and **Statuses → Burn**.

Move an idea into a planned section only when we decide to actually build it.

## Suggested near-term order

This is guidance, not a hard commitment:

1. Armor / damage-resolution work.
2. Fatigue and Damage Boost.
3. Further Mana/Stamina modifiers (temporary/max mana boosts).
4. Card-play limit debuff.
5. Temporary Cards.
6. Persistent Deck / multiple Combats.
7. Rewards, Gold, drops.
8. Items / Trinkets.
9. Further Enemy abilities and more advanced AI/bosses.

Core initiative and the first distinct Enemy behaviors (Goblin attack / Spider Poison) are complete. Situational initiative modifiers and advanced Enemy AI remain later enhancements.

Reorder this list when implementation teaches us something new.
