---
world: halaqa-notebook
mode: operate
seed: seed:26c0df54b7393279
replaces: iznik-tile (previous lapis/turquoise/saffron look)
---

# Design: «كراسة الحلقة» (the halaqa notebook)

The app is her daily notebook from the Quran circle: a warm paper page, ink, a teacher's green pen and a touch of gold. The world lends **type, palette, density and one signature move**; navigation and controls stay the standard ones she already knows.

## Signature move: «سطر اليوم» (today's line)

Every day is a page headed with its Hijri date, like a dated page in the halaqa notebook. Each daily act (adhkar, wird, hifz, prayers) is a **ruled line**: text sits on a faint baseline rule; when done, a green-ink ✓ is "written" into the margin (a short stroke animation) and the line's note fills in ("أتممتِ ٧ آيات"). The week is kept in the margin as a row of seven small squares, inked when the day's line is done — the teacher's attendance grid. The move appears on: Today (home), Hifz (the ledger of surahs), Khatma, Adhkar categories. Nowhere else.

## Shell

- **Phone (< 1024px):** sticky top bar (title, back, one action); bottom tab bar with 5 labelled tabs: اليوم · القرآن · الحفظ · الأذكار · المزيد. Readers (mushaf, surah) are full-screen with their own bottom bar.
- **Desktop (≥ 1024px):** right-side rail (RTL start) 248px with the same 5 items + secondary links; content column max 1120px; Today becomes two columns (today's lines | prayer timetable + continue reading). The mushaf shows two facing pages when width ≥ 1280px.

## Colour (OKLCH-derived, AA verified)

| Token | Light | Dark | Job |
|---|---|---|---|
| `--bg` | #fbf6ed | #17130e | page paper |
| `--surface` | #fffdf8 | #201b15 | raised card |
| `--surface-2` | #f4eee3 | #2a241d | quiet/sunken |
| `--text` | #291f17 | #f4eee3 | ink |
| `--text-muted` | #726757 | #b0a696 | secondary (≥4.79:1) |
| `--text-faint` | #8f8573 | #8f8573 | placeholders, large only |
| `--border` | #e5ddd0 | #38322a | rules, hairlines |
| `--border-strong` | #8f8573 | #797065 | input edges (≥3:1) |
| `--accent` | #185d45 | #76b89b | the teacher's green: primary action, ✓, active tab |
| `--accent-hover` | #0f4532 | #a0d5bd | |
| `--accent-soft` | #e6f1e9 | #112d21 | selected/done tint |
| `--on-accent` | #fffdf8 | #17130e | text on accent (7.7:1) |
| `--gold` | #ab7d2b | #c9a060 | ornament only (headpiece, khatam, rules) |
| `--gold-text` | #6c4800 | #e3c28e | gold words (7.6:1) |
| `--gold-soft` | #fcecd4 | #342611 | waqf chips, highlights |
| `--danger` | #ae3e30 | #ec8878 | errors only (rubric red) |
| `--danger-soft` | #fff0eb | #3b1c17 | |
| `--focus` | #8c5f00 | #e3c28e | 2px focus ring |

Rules: one accent (green) per viewport for action; gold never carries an action; red only for errors; tajweed colours are content (glyph colours), defined in `config/tajweed.php`, recoloured to this palette's calm range; waqf marks use gold.

## Type

- **Headings / dates / numbers of the page:** Markazi Text (600/700). Warm naskh text face.
- **Body / UI:** Noto Sans Arabic (400/500/600). Base 18px, line-height 1.7; user scale 16–25px also scales the readers.
- **Quran:** KFGQPC Uthmanic Hafs v22 (surah text) and QCF4 page glyphs (mushaf). In Figma comps Amiri Quran stands in.
- Scale: 13 caption · 15 small · 18 body · 21 lead · 26 h3 · 32 h2 · 40 h1 (Markazi). Arabic-Indic digits everywhere for the user.

## Space, shape, depth

- 4pt grid: 4, 8, 12, 16, 20, 24, 32, 40, 56.
- Radii: 6 (chips inside), 12 (inputs, buttons), 16 (cards), 24 (sheets top), full (pills, tab indicator).
- Depth: paper lies flat — cards use a 1px `--border` and no shadow; only floating bars and sheets cast a soft shadow (0 8px 24px rgb(41 31 23 / .10)).
- Targets ≥ 48px; primary buttons 52px.

## Components

Button (primary green / secondary paper / quiet text / danger), Ruled line (today's line: icon, title, note, ✓ margin, states: pending · done · active), Week squares, Prayer timetable (6 rows: الفجر الشروق الظهر العصر المغرب العشاء; next prayer row inked with countdown), Card, Segmented control, Chip, Tab bar / Side rail item, Sheet, Toast (role=status), Waqf chip, Ayah number, Dhikr counter card (count ring + undo), Reader bottom bar, Choice sheet («صفحات المصحف» / «السورة كاملة» + remember).

## Motion (emil-design-eng)

- Ease-out for entering (cubic-bezier(.23,1,.32,1)), 160–240ms; sheets 280ms; no animation on keyboard/high-frequency actions.
- Press: buttons scale .97 on :active; counters scale .98 + haptic.
- The ✓ ink stroke draws in 320ms (stroke-dashoffset) once, when a line is completed.
- `prefers-reduced-motion`: keep opacity fades, drop movement.

## Bans

No side-stripe accent borders on rounded cards; no gradient text; no glassmorphism; no mosque silhouettes or generic "Islamic pattern" wallpaper; the khatam star only as a small mark (ayah/surah numbers), never as a background.
