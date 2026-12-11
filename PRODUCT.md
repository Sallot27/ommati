# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

A mobile-first PWA added to the iPhone home screen, that must also work as a full website on a desktop browser.

## Users

- **Primary: the owner's aunt (عمة).** An elderly Arabic-speaking woman, weaker eyesight, low confidence with technology, using an iPhone (installed home-screen app). She opens it several times a day for the same rituals: morning/evening adhkar, the Quran (reading and memorising), prayer times.
- **Secondary: family members**, who sign in with their own name to keep their own progress (name-only login, one shared app).
- The owner (her nephew) administers it: uploads books (admin panel / Telegram bot), writes her a message, sets reminder times.

## Product Purpose

A daily worship companion that gathers, in one calm place, what she does every day: adhkar with counters, the Quran (Madinah mushaf pages and full-surah reading, with tafsir and recitation), memorisation with spaced review, a daily ayah and hadith with how to act on them, prayer times (all six incl. sunrise) and qibla, reminders, a library of religious books and audio lectures. Success: she uses it every day without help, and nothing in it is ever doubtful.

## Positioning

Made for one person's daily routine, not a generic Islamic super-app: her name, her language (feminine address), her pace; every religious text sourced and verified (KFGQPC mushaf text and fonts, HadeethEnc, tafsir from quran.com sources), and only scholars of Ahl al-Sunnah.

## Operating Context

- Used one-handed on an iPhone, often between other tasks (calls interrupt adhkar), in bright daylight and at night.
- Daily rhythm: morning adhkar → Quran / memorisation portion → prayers through the day → evening adhkar → sleep adhkar. Push reminders drive these.
- Desktop use: reading, the library, listening to lectures, admin.

## Capabilities and Constraints

- Laravel 13 + Blade + Tailwind v4 + Alpine.js, deployed on Laravel Cloud; PWA with service worker and Web Push.
- Name-only accounts; per-person progress (memorised ayat, khatma plan, bookmarks, book positions, listening position).
- Mushaf page view uses KFGQPC QCF4 glyph fonts (and V4 tajweed colour fonts) loaded from jsDelivr; surah text uses KFGQPC Uthmanic Hafs v22 (bundled).
- iPhone home-screen widgets are not possible for a web app; the chosen route is a Scriptable widget reading a JSON endpoint.
- Lectures come from midad.com (server-side fetch currently failing from Laravel Cloud; open issue).

## Brand Commitments

- App name: «رفيق الطاعة» (configurable in admin).
- Arabic, RTL, feminine second person in all copy addressed to the user («ادخلي، أكملي، حفظتِ»).
- Visual direction chosen by the owner: a warm manuscript feel (paper, ink, gold).

## Evidence on Hand

- Real content only: `resources/data/quran.json` (KFGQPC v22), `adhkar.json` (Hisn al-Muslim), `quotes.json` (from تدبر وعمل), `names.json` (99 names with evidence), `config/waqf.php`, `config/tajweed.php`.
- No testimonials, ratings or usage figures exist; do not invent any.

## Product Principles

1. No religious text from memory: every ayah, hadith, dhikr, tafsir and quote comes from a named, verified source.
2. Ahl al-Sunnah scholars only, for quotes and lectures.
3. Simple for an elderly reader: large type, large targets, plain words, no technical terms, one thing at a time.
4. Free, charitable, no ads, no tracking of her.
5. Never lose her progress: counters, positions and bookmarks survive interruptions.

## Accessibility & Inclusion

- Body text ≥ 18px with user-adjustable size that also reaches the readers (including the mushaf); touch targets ≥ 48px.
- WCAG 2.2 AA contrast in light and dark; reduced-motion respected.
- Plain Arabic; numbers in Arabic-Indic digits with correct grammatical agreement.
