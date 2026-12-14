---
name: Islamic Academic Modern
colors:
  surface: '#e8fff3'
  surface-dim: '#c9dfd4'
  surface-bright: '#e8fff3'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#e3f9ed'
  surface-container: '#ddf3e8'
  surface-container-high: '#d7ede2'
  surface-container-highest: '#d2e8dc'
  on-surface: '#0c1f18'
  on-surface-variant: '#404943'
  inverse-surface: '#21342d'
  inverse-on-surface: '#e0f6eb'
  outline: '#707973'
  outline-variant: '#bfc9c1'
  surface-tint: '#296a4e'
  primary: '#00452e'
  on-primary: '#ffffff'
  primary-container: '#1b5e43'
  on-primary-container: '#93d5b3'
  inverse-primary: '#93d4b2'
  secondary: '#7e5700'
  on-secondary: '#ffffff'
  secondary-container: '#fdbb3a'
  on-secondary-container: '#6e4c00'
  tertiary: '#1b4336'
  on-tertiary: '#ffffff'
  tertiary-container: '#335a4d'
  on-tertiary-container: '#a6d0bf'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#aef1cd'
  primary-fixed-dim: '#93d4b2'
  on-primary-fixed: '#002114'
  on-primary-fixed-variant: '#075137'
  secondary-fixed: '#ffdeab'
  secondary-fixed-dim: '#fdbb3a'
  on-secondary-fixed: '#271900'
  on-secondary-fixed-variant: '#5f4100'
  tertiary-fixed: '#c1ecda'
  tertiary-fixed-dim: '#a6d0be'
  on-tertiary-fixed: '#002117'
  on-tertiary-fixed-variant: '#274e41'
  background: '#e8fff3'
  on-background: '#0c1f18'
  surface-variant: '#d2e8dc'
  primary-900: '#0F382C'
  primary-700: '#1B5E43'
  primary-600: '#237A57'
  primary-100: '#E1EFE8'
  primary-50: '#F2F8F5'
  accent-gold-700: '#996800'
  accent-gold-500: '#D99B16'
  accent-gold-100: '#FDF3D6'
  surface-pure: '#FFFFFF'
  surface-muted: '#F8FAF9'
  surface-border: '#E2E8E5'
  text-dominant: '#1E2925'
  text-muted: '#5F736A'
  success-600: '#1A7F48'
  success-50: '#EDF9F1'
  warning-600: '#B26200'
  warning-50: '#FFF8EB'
  critical-600: '#BA2525'
  critical-50: '#FDF2F2'
  info-600: '#1E658F'
  info-50: '#F0F7FC'
typography:
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 26px
    fontWeight: '700'
    lineHeight: 34px
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
  subheading:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '500'
    lineHeight: 24px
  body-default:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 22px
  body-strong:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 22px
  caption:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
  label-code:
    fontFamily: JetBrains Mono
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 16px
  micro:
    fontFamily: Plus Jakarta Sans
    fontSize: 10px
    fontWeight: '600'
    lineHeight: 14px
    letterSpacing: 0.05em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 1rem
  margin: 2rem
  margin-mobile: 1rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
---

## Brand & Style

This design system embodies an **Islamic Academic Modern** philosophy: tranquil (*sejuk*), scholarly (*ilmiah*), disciplined, and profoundly trustworthy. It unites the traditional ethos and reverent adab of the Nusantara pesantren with the clean, utilitarian precision of contemporary administrative interfaces.

Rather than relying on literal, heavy decorative arabesques, the visual language conveys identity through architectural restraint, refined typography, and purposeful emerald-tinted surfaces. The product addresses two primary groups: santri seeking immediate, clear, and grounded answers on mobile devices, and pesantren administrators (*pengurus*, *lurah*, *bendahara*) managing policy documents, student verifications, and financial records on desktop and tablet workspaces.

The emotional signature is composed, courteous (*tabayyun*), and transparent. Interface density is balanced to minimize cognitive load, while grounded truth verification and strict role separation form the core functional tenets.

## Colors

The palette is rooted in botanical tones and architectural dignity:

- **Deep Emerald Pesantren (`primary-700` / `#1B5E43` & `primary-900` / `#0F382C`):** Drives primary actions, navigational structures, and anchor brand signifiers. Light tints (`primary-50` and `primary-100`) serve as calm surfaces for user message bubbles and cited references.
- **Sands of Al Barokah (`accent-gold-500` / `#D99B16` & `accent-gold-700` / `#996800`):** Acts as a scholarly, warm accent. It is deliberately applied to pending states, non-threatening tuition notices, and simulation reminders, avoiding alarming red patterns for everyday administrative tasks.
- **Surfaces & Neutrals:** Built upon `#FFFFFF` and `#F8FAF9` with hairlines in `#E2E8E5`. Primary typography uses `#1E2925` to achieve high legibility (contrast ratio above 11:1), while metadata rests quietly in `#5F736A`.
- **Semantic Suite:** Delivers clear, unambiguous state awareness via soft container fills paired with darkened status text and icons.

## Typography

The typographic hierarchy prioritizes comfort across both conversational interfaces and dense operational screens:

- **Plus Jakarta Sans:** Selected as the primary voice across headlines, body copy, and UI controls. Its open apertures and clean geometric curves remain legible across varied mobile displays.
- **JetBrains Mono:** Dedicated to academic markers, financial tokens, and structural credentials—such as NIS (Nomor Induk Santri), invoice references, policy document version codes (`SOP-v2.1`), and citation indices.
- **Scale Rules:** Headings maintain a balanced scale with dedicated mobile constraints for large stats. Body text operates at `14px / 22px` to provide breathing room for lengthy textual rulings, while micro labels apply a subtle positive letter-spacing (`0.05em`) for uppercase status tags.

## Layout & Spacing

The layout is structured around an 8-point spatial rhythm with micro increments of 2px and 4px for tight badge padding and indicators:

- **Grid Systems:**
  - **Desktop (1440px / 1200px max canvas):** Fixed 260px admin sidebar combined with a 60/40 split workspace (60% chat inquiries, 40% document feeds and live verification panels). Overview metrics utilize a 4-column layout.
  - **Tablet (768px - 1024px):** Sidebar condenses to a 64px icon-only rail. The metric grid converts into a 2x2 arrangement.
  - **Mobile (<768px):** Single-column fluid viewport locked to `100dvh` to protect chat threads from mobile keyboard displacement. Includes a sticky 56px header and a sticky 68px input anchor.
- **Spacing Token Deployment:**
  - `space-xs` (4px) for inline text-icon pairings.
  - `space-sm` (8px) for badge internals and chip clusters.
  - `space-md` (16px) for card padding, message gaps, and input insets.
  - `space-lg` (24px) for dashboard module dividers and form groupings.
  - `space-xl` (32px) for page section boundaries and modal view margins.

## Elevation & Depth

Visual hierarchy uses organic tonal depth instead of neutral grey drops. Every shadow incorporates the primary brand shade (`#0F382C` / `rgba(15, 56, 44, ...)`), reflecting a gentle, leaf-dappled courtyard atmosphere:

- **Level 0 (Flat):** Main background surfaces (`#F8FAF9`) and structural dividers (`#E2E8E5`, 1px hairline).
- **Level 1 (`shadow-sm`):** `0 1px 2px 0 rgba(15, 56, 44, 0.05)`. Applied to resting input fields, data rows, and the AI assistant message cards to separate them subtly from the muted canvas.
- **Level 2 (`shadow-md`):** `0 4px 6px -1px rgba(15, 56, 44, 0.08), 0 2px 4px -2px rgba(15, 56, 44, 0.04)`. Applied to interactive dashboard cards, metric tiles, and floating summary modules.
- **Level 3 (`shadow-lg`):** `0 12px 24px -4px rgba(15, 56, 44, 0.12)`. Applied to modal overlays, document preview sheets, and active simulation flyovers.
- **Focus Rings:** Accessible double rings using an inner white offset with `outline: 2px solid #1B5E43; outline-offset: 2px;`.

## Shapes

The design system employs a refined medium curvature (roundedness tier `2`), avoiding aggressive sharp corners while retaining institutional structure:

- **Radius SM (4px):** Monospace tags, inline NIS badges, and metadata chips.
- **Radius MD (8px):** Primary/secondary buttons, text inputs, form selectors, and table frames.
- **Radius LG (12px):** Metric panels, document cards, and citation reference containers.
- **Radius XL (16px):** Conversational chat bubbles (asymmetrical styling per role) and elevated modal containers.
- **Radius Full (9999px):** User avatars, prompt recommendation pills, and status tags.

## Components

### Buttons
- **Primary:** Filled `#1B5E43` with `#FFFFFF` text. Hover transitions to `#237A57`. Minimum touch target is 44px on mobile.
- **Secondary / Subtle:** Outlined in `#E2E8E5` with `#1E2925` text and a subtle hover fill of `#F2F8F5`.
- **Send Action:** Circular or rounded 8px icon button in `#1B5E43` anchored inside the sticky input tray.

### Chat Message Bubbles
- **AIKA Assistant:** Surface pure (`#FFFFFF`), 16px corner radius (with an anchored top-left tip), `shadow-sm`, and an optional 1px hairline border in `#E2E8E5`. Contains structured answers and automated citation attachments.
- **Santri / User:** Soft emerald fill (`#F2F8F5`), 16px radius (anchored top-right tip), subtle border in `#0F382C` at 10% opacity, with `#1E2925` text.
- **System / Alert Bubble:** Accent gold wash (`#FDF3D6`), bordered with `#D99B16` at 30% opacity, accompanied by a small warning or simulation marker.

### CitationCard
A mandatory verification component attached beneath AI answers. Framed in `#E1EFE8` with `#FFFFFF` or `#F2F8F5` fill, showing a document icon, legal or SOP title, specific chapter/verse/page, and a validity date in `JetBrains Mono`. Ensures grounded transparency for every ruling or guideline.

### StatusBadge
Pill-shaped (`radius-full`) badges paired with a colored indicator dot:
- **Lunas / Verified:** Background `#EDF9F1`, text `#1A7F48`.
- **Belum Bayar / Perlu Validasi:** Background `#FFF8EB`, text `#B26200`.
- **Menunggak / Kadaluwarsa:** Background `#FDF2F2`, text `#BA2525`.
- **Eskalasi / Info:** Background `#F0F7FC`, text `#1E658F`.

### Form Fields & Inputs
Background `#FFFFFF`, border 1px solid `#E2E8E5`, corner radius 8px (`radius-md`). Active state engages a dual focus ring: `outline: 2px solid #1B5E43; outline-offset: 2px;`. Placeholders use `#5F736A` at 60% opacity.

### RoleProtectedContainer
A security boundary card that wraps restricted financial and administrative views (e.g., Bendahara features). When unauthorized, it displays a blurred background with a centered lock icon, a role requirement notice, and an escalation route rather than an abrupt error state.

### SimulationBanner
A prominent, non-obtrusive amber bar placed at the top of demo sessions. Styled in `#FDF3D6` with `#996800` text and a `JetBrains Mono` tag reading `[MODE SIMULASI]`, ensuring operators know no actual messages or ledger modifications will be dispatched.