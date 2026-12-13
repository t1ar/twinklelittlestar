# Design System: Twinkle Little Star

## 1. Visual Theme & Atmosphere
A nocturnal, stargazing-inspired community forum — calm, focused, and atmospheric without sacrificing scannability. The interface feels like a quiet observatory at midnight: deep ink-navy skies, subtle twinkling stars drifting in the background, and warm starlight-gold accents that guide attention to votes, active tabs, and primary actions.

- **Density:** Daily App Balanced (5/10) — comfortable reading rhythm for posts and nested comment threads, with crisp separation between feed items.
- **Variance:** Offset Asymmetric (5/10) — structured 3-column Reddit-style app shell (collapsible 256px left navigation sidebar + centered `max-w-6xl` feed + sticky contextual right rail) that collapses cleanly to a slide-over drawer and single-column feed on mobile.
- **Motion:** Fluid CSS (5/10) — hardware-accelerated ambient starlight twinkle in the background, tactile micro-interactions on vote arrows and buttons, zero distracting bounce.

---

## 2. Color Palette & Roles

### Primary Mode: Dark Mode — Midnight Sky (Default)
- **Midnight Sky** (`#060914`) — Primary canvas background
- **Observatory Navy** (`#0A0D19`) — Elevated cards, navigation bar, dropdowns, and modal surfaces
- **Deep Slate Surface** (`#111629`) — Hover states, nested comment surfaces, and input backgrounds
- **Starlight Silver** (`#C7D2E0`) — Primary body text and post titles
- **Dusk Muted** (`#8A96A8`) — Secondary text, timestamps, community slugs, and metadata
- **Hairline Gold Border** (`rgba(212, 176, 106, 0.16)`) — 1px structural borders, card dividers, and input outlines
- **Starlight Gold** (`#E8C97F`) — Single primary accent (saturation < 80%) for primary CTAs, active navigation, upvote active state, and focus rings
- **Warm Amber** (`#D4B06A`) — Subtle secondary gold for hover highlights and active badges
- **Crimson Signal** (`#E06C75`) — Destructive actions (ban, delete, error validation)

### Alternative Mode: Light Mode — Daylight Paper
Replaces the current `grayscale(100%)` filter hack with a clean, high-legibility light theme (twinkling stars hidden):
- **Daylight Canvas** (`#F8F7F4`) — Warm off-white primary background
- **Pure Surface** (`#FFFFFF`) — Cards, navigation bar, dropdowns, and modal surfaces
- **Subtle Hover Fill** (`#F1EFEA`) — Hover states, nested comment backgrounds, and input fills
- **Charcoal Ink** (`#18181B`) — Primary body text and post titles
- **Muted Slate** (`#64748B`) — Secondary text, timestamps, and metadata
- **Whisper Border** (`rgba(24, 24, 27, 0.10)`) — 1px structural dividers and card outlines
- **Burnished Gold** (`#B4862C`) — Single primary accent darkened for strong contrast on light surfaces (CTAs, active tabs, upvote active state)
- **Crimson Signal** (`#DC2626`) — Destructive actions and inline validation errors

---

## 3. Typography Rules
- **Brand Wordmark:** `Borel` — Reserved exclusively for the "Twinkle" logo mark (tight line-height `0.72` with balanced vertical padding).
- **Display & UI Headings:** `DM Sans` (or `Geist`) — Tight tracking (`-0.02em`), medium-to-semibold weight (`500`–`600`), hierarchy driven by weight and contrast rather than oversized text.
- **Body Copy:** `DM Sans` — Relaxed leading (`1.6`), `65ch` max-width on post bodies and comments for comfortable reading. Minimum `14px` (`0.875rem`) for UI text, `16px` (`1rem`) for post content.
- **Mono / Metadata:** `JetBrains Mono` (or `Geist Mono`) — Used for vote scores, timestamps, member counts, and moderation logs (`tabular-nums`).
- **Banned:** `Inter`, generic serifs (`Times New Roman`, `Georgia`, `Garamond`), and decorative fonts on body text.

---

## 4. Component Stylings
- **Buttons:**
  - *Primary:* Solid Starlight Gold (`#E8C97F`) fill with Midnight Sky (`#060914`) dark ink text, `0.5rem` (`8px`) radius, tactile `-1px` translate on `:active`. No neon outer glow.
  - *Secondary / Ghost:* Transparent fill with Hairline Gold Border (`rgba(212, 176, 106, 0.22)`), shifting to `rgba(232, 201, 127, 0.12)` on hover.
- **Post & Community Cards:**
  - Rounded corners (`0.75rem` / `12px`), Observatory Navy (`#0A0D19`) fill, 1px Hairline Gold Border, subtle background-tinted shadow (`0 6px 18px rgba(0, 0, 0, 0.35)`).
  - Compact feed density: clear visual hierarchy between community tag, title, body preview/image, and vote/comment action bar.
- **Vote Controls:**
  - Horizontal or compact vertical pill with `44px` minimum tap target on mobile. Active upvote highlights in Starlight Gold (`#E8C97F`); active downvote highlights in Dusk Muted (`#8A96A8`) or soft slate.
- **Inputs & Forms:**
  - Label above input, Deep Slate Surface (`#111629`) fill, 1px Hairline Gold Border, focus ring in Starlight Gold (`#E8C97F`). Inline error text below in Crimson Signal (`#E06C75`) or Warm Amber (`#F0D79A`).
- **Loaders & Empty States:**
  - Skeletal shimmer bars matching card/comment dimensions (no circular spinners). Empty states use a minimal star/constellation line illustration and one clear action button.

---

## 5. Layout & Responsive Principles
- **App Shell:** Sticky top navigation bar (`64px` height) with sidebar toggle, search, notification bell, and user menu; 3-column desktop shell with a collapsible `256px` left navigation sidebar (Home, Explore, Recent Communities, Your Communities, Popular Communities), centered `max-w-6xl` (`1152px`) main content (`1fr` feed + `270px`/`300px` contextual right rail showing Recent Posts on Home and Community Info + Join/Members/Online on Community & Post views).
- **Viewport Safety:** Full-height auth and landing containers use `min-h-[100dvh]` (never `h-screen`).
- **Mobile Collapse (< 768px):** Multi-column feed + sidebar collapses cleanly to a single column with zero horizontal overflow. All interactive buttons and nav items maintain a `44px` minimum touch target.

---

## 6. Motion & Ambient Starlight
- **Background Starfield (`.sky-star`):** Randomly positioned 1px–3px circular stars in Midnight Sky mode, animated exclusively via `opacity` (`0.16` to `0.92`) with staggered durations (`2.5s`–`5.5s` `ease-in-out infinite`) and `pointer-events: none`.
- **UI Transitions:** Crisp `150ms–220ms` transitions using `transform` and `opacity` only (e.g., dropdown fade-in, accordion expand). Never animate `top`, `left`, `width`, or `height` on interactive cards.

---

## 7. Anti-Patterns (Banned)
- No pure black (`#000000`) backgrounds
- No `Inter` font or generic serif fonts
- No CSS `filter: grayscale(100%)` hacks for alternate themes
- No purple/blue AI neon glows or oversaturated gradients
- No 3-column equal-width generic card grids
- No emojis in UI chrome (use crisp SVG icons instead)
- No fabricated metrics or placeholder "99.9%" stats
- No overlapping text over images without a dedicated dark scrim
