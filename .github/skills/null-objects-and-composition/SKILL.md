---
name: null-objects-and-composition
description: How to remove scattered null checks and fragile inheritance in the Le Nkang Laravel app by using null objects ("active nothings") and by replacing inheritance with composition (name what varies, define a role, inject players). Use this skill whenever you see the nullsafe operator, `?? 'Invité'`, `optional()`, `if ($x === null)` or `@if ($x)` repeated around the same concept (guest visitor, announcement without photos, announcement without reviews, missing contact), when someone adds an `if`/`match` on a type or flag to change behaviour, when a subclass exists only to tweak one small part of its parent, when a new requirement would combine two subclasses (sorted AND compact, favorites AND recent), when traits are proposed to share code between sibling classes, or when the user asks "how do I avoid this null check?", "should this be a subclass?", "strategy pattern?", "how do I inject this behaviour?". Use it even if the user never says "null object", "composition" or "polymorphism".
---

# Null objects and composition

Idea (from Sandi Metz's talk "Nothing is Something"): every `if` that checks what kind of thing you hold is a type check, and in an object-oriented design you should be sending messages, not asking questions. Two techniques remove most of those questions:

1. **Null object**: when "nothing" keeps leaking into your code as `null`, give nothing a name and a class that answers the same messages.
2. **Composition**: when subclasses fail because two variations must combine, find what varies, name it, define a role, and inject the players.

Both come from the same habit: look for the **hidden concept** that the code currently expresses only by the absence of an object or by a conditional. Nothing is always something.

This skill complements `domain-organization` (where classes live) and `value-objects` (constrained primitives). If the hidden concept is just a validated number or string, that is a value object. If it is behaviour that varies, it is a role (this skill).

---

## Part 1: Null objects

### The smell

The same absence handled in several places, each with its own fallback:

```php
{{ $visitor?->name ?? 'Invité' }}
{{ optional($announcement->coverPhoto)->url ?? asset('img/placeholder.svg') }}
@if ($announcement->reviews->isEmpty()) ... @else ... @endif
```

Each check is a type check on `null`. Change the fallback (say "Invité" becomes "Visiteur") and you edit every place: shotgun surgery. Worse, `?->` and `optional()` only hide the problem, they do not own any behaviour.

Likely Le Nkang spots: the unauthenticated visitor (`Auth::user()` is `null`), an announcement with no photos (the gallery placeholder), no reviews yet (rating summary, average, distribution), no price tiers ("Sur demande"), no contact channel.

### The move

1. **Write the code you wish you had.** Send the message you want (`$visitor->displayName()`) and decide what a "nothing" must answer.
2. **Name it.** Name the concept, not "Null": `Guest`, `NoReviews`, `OnRequestPrice`. Sandi's phrase is "active nothing".
3. **Give both players the same API.** Extract an interface when two or more players exist, so type hints can say `Visitor` instead of `?User`.
4. **Put the one remaining conditional at the boundary.** Somebody has to decide between real and nothing. Do it in exactly one place (a factory method, an action, an accessor, a service provider binding), never in views or callers.

```php
namespace App\Contracts\Visitors;

interface Visitor
{
    public function displayName(): string;
    public function canFavorite(): bool;
}
```

```php
namespace App\Support\Visitors;

final class Guest implements Visitor
{
    public function displayName(): string { return 'Invité'; }
    public function canFavorite(): bool { return false; }
}
```

```php
// the single conditional, at the edge of the app
$visitor = $request->user() ?? new Guest();
```

From then on, views and actions call `$visitor->displayName()` and never ask whether it is `null`.

### Laravel gives you some for free

- `belongsTo`, `hasOne` and `hasOneThrough` support `->withDefault()`, which is a built-in null object: `$this->belongsTo(User::class)->withDefault(['name' => 'Invité'])`. Prefer it when a default model with a few attributes is enough.
- Collections are already null objects for lists. Do not check `null` before looping; return an empty collection and let `isEmpty()`, `map()` and `@forelse` do their job.
- Route model binding plus `findOrFail` already handles "no such announcement" with a 404.

### When not to use a null object

- Absence is an **error**, not a case. A missing announcement slug must 404, not render a polite blank announcement. A null object that hides a bug is worse than a `null` that crashes.
- The caller must behave **differently** and say so (redirect to login, return a 403). That is a real branch, so keep it explicit.
- There is a single use of the fallback. One `??` in one place is fine. Extract when the same absence is handled in two or more places or when the fallback carries behaviour.

### Wrap third-party or unreliable returns at the boundary

If a lookup (API, package, legacy query) can return `null` or objects of different shapes, wrap it in your own class and do the substitution there. Sandi's "inner face / outer face": your code talks to your wrapper, and only the wrapper knows the messy return.

---

## Part 2: Composition over inheritance

### The smell

- A subclass that overrides one or two small methods of a large parent.
- A second requirement that wants the behaviour of **two** subclasses at once. Options then are duplicate code, subclass one and copy the other, or reach for a trait. All three are the signal to stop.
- Flags and `match`/`if` on a type or mode inside one class to switch behaviour.
- Sibling classes sharing code through a trait just to avoid duplication. Traits are a form of inheritance. They fit cross-cutting concerns (`HasFactory`, logging, `Notifiable`), not "this part varies and that part varies".

Inheritance is for **specialization**, not for sharing code. When what you specialize is tiny compared with what you inherit, the first new requirement that crosses two variations breaks it. Eloquent models, `FormRequest` and similar framework extension points are legitimate inheritance. Do not fight them.

### Ask the right question

"Is a `RandomHouse` a `House`?" feels true, and the names are what fooled you. Instead of trusting names, compare the classes and ask what actually differs.

**Technique: make them more alike.** Edit the variants step by step until the only difference left is one small piece. Then imagine a spreadsheet where each row is a class and each column is a thing that differs, and give each column a heading. That heading is the **role**.

### The move

1. **Isolate the thing that varies** into its own method first (a small refactor, no behaviour change).
2. **Name the concept** (the column heading): `Ordering`, `Layout`, `ContactChannel`. If it is hard to name, it usually is "order" or "format" or "policy". Hard names are the work, not a distraction.
3. **Define the role** as an interface (one method is common).
4. **Write the players**, including the boring one. "Do nothing" is a player too (an identity ordering that returns the list unchanged). It is a null object in disguise.
5. **Inject** the players through the constructor and have the original class call them. Bind defaults in the container.
6. **Delete the subclasses.** Combinations now cost zero extra classes.

```php
namespace App\Contracts\Announcements;

interface Ordering
{
    /** @param Collection<int, Announcement> $announcements */
    public function apply(Collection $announcements): Collection;
}
```

```php
namespace App\Support\Announcements;

final class NewestFirst implements Ordering
{
    public function apply(Collection $announcements): Collection
    {
        return $announcements->sortByDesc('created_at')->values();
    }
}

final class AsIs implements Ordering  // the active nothing
{
    public function apply(Collection $announcements): Collection { return $announcements; }
}
```

```php
final class AnnouncementList
{
    public function __construct(
        private Ordering $ordering = new AsIs(),
        private Layout $layout = new CardLayout(),
    ) {}
}
```

Now "newest first AND compact" is `new AnnouncementList(new NewestFirst(), new CompactLayout())`. No new class.

Le Nkang candidates: listing order (newest, most viewed, random) crossed with presentation (card grid, compact row), contact channel (WhatsApp link, `tel:` link, message), rate display (hourly, nightly, on request), city or neighbourhood filters crossed with sort.

### Do not over-apply

- With a single variation and no sign of a second, a subclass or a simple method is fine. Sandi says she might well solve the first two requirements with inheritance. **The day a requirement crosses two variations, move to composition.** Do not build roles speculatively.
- If a plain `match` on an enum in one place is clear and the cases will not grow, leave it. Introduce roles when the same `match` appears in several places or the arms are growing logic.
- Do not inject what never varies. A role needs at least two real players (counting the "nothing" one).

---

## Where code goes

Follow `domain-organization`: group behaviour by domain, keep Laravel defaults elsewhere. Proposed homes, confirm with the user if unsure:

```
app/
  Contracts/<Domain>/<Role>.php        role interfaces: Announcements\Ordering, Visitors\Visitor
  Support/<Domain>/<Player>.php        players: NewestFirst, AsIs, Guest
```

Name players for what they are in the domain, never `NullVisitor`, `DefaultOrdering` or `OrderingImpl`. Interface names are the role (`Ordering`, `Layout`), no `Interface` suffix. When two domains plausibly own a role, say so and ask rather than guessing. Actions stay thin: inject roles into the action's constructor and keep `handle()` as the entry point.

Tests: one unit test per player (`tests/Unit/Support/<Domain>/...`), plus one test that the consumer works with **any** player, using a tiny anonymous class or a second real player. Test methods are camelCase prefixed with `test`, as Pint enforces. Run `vendor/bin/pint` on changed files.

## Workflow

1. Spot the smell: repeated absence handling, a type/flag conditional, a subclass that only tweaks one part, or a requirement that crosses two subclasses.
2. Decide which technique applies (null object, composition, or neither) and say why in one or two sentences. If neither is justified, say so.
3. Name the hidden concept in the domain vocabulary (class names in English, UI text in French, "favorite" not "like").
4. Define the role (interface) and write the players, including the "nothing" player.
5. Push the one unavoidable conditional to the boundary; remove every other check.
6. Inject through constructors and bind defaults.
7. Add tests and run Pint.

## Quick checks before finishing

1. Is there exactly one place that decides between real and nothing, and no `?->`, `optional()` or `isEmpty()` guard left for this concept?
2. Does the null object avoid hiding a case that should be an error or a redirect?
3. Is every subclass that only tweaked one part gone, with the varying piece named as a role?
4. Do all players of a role share the same interface, including the do-nothing one?
5. Did you avoid traits as a shortcut for sharing code between variants?
6. Did you wait for a real second variation instead of building roles in advance?
7. Are the names domain concepts rather than technical suffixes?
