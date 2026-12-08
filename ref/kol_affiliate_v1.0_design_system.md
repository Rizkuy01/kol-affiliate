---
name: "Cyan Mist — KOL & Affiliate V1.0"
description: "Crisp cyan-and-white operational design system for KOL & Affiliate Management System V1.0."
---

## Overview

Cyan Mist is built for internal KOL & Affiliate operations teams who need to move fast across talent databases, product shipments, content deliverables, and Finance requests without spreadsheet fatigue. The aesthetic pairs pristine white work surfaces with crisp, confident cyan accents—evoking clarity, precision, and calm operational control.

The system follows a **Corporate / Modern** visual language with generous negative space, restrained tonal layering, and high-legibility tabular data. Every surface is designed to keep active status, deadlines, and next actions scannable at a glance on both desktop workstations and mobile devices.

## Colors

The palette anchors on a deep, accessible cyan primary (`#00647C`) paired with vibrant cyan containers (`#007F9D` and `#C3E8F8`) against crisp white (`#FFFFFF`) and ice-tinted (`#F6FAFD`) surfaces. Semantic status tokens (`success`, `warning`, `error`) are reserved strictly for operational states (shipments, content reviews, and payment terms) and never used decoratively.

- **Primary & Containers:** Deep cyan for primary actions and active navigation; ice-cyan (`#C3E8F8`) for selected pills, active filters, and subtle highlights.
- **Surfaces:** Pure white (`#FFFFFF`) for primary cards and tables resting on an ice-white canvas (`#F6FAFD`), creating clean separation without heavy borders.
- **Neutrals:** Slate-tinted charcoal (`#171C1E`) for primary text and cool gray (`#3E484D`) for secondary metadata.

```yaml
colors:
  primary: "#00647C"
  on-primary: "#FFFFFF"
  primary-container: "#007F9D"
  on-primary-container: "#FAFDFF"
  primary-soft: "#DDF4FF"
  on-primary-soft: "#003543"
  secondary: "#406370"
  on-secondary: "#FFFFFF"
  secondary-container: "#C3E8F8"
  on-secondary-container: "#133542"
  tertiary: "#894E00"
  on-tertiary: "#FFFFFF"
  tertiary-container: "#FFDCBF"
  on-tertiary-container: "#4B2800"
  success: "#0F766E"
  on-success: "#FFFFFF"
  success-container: "#CCFBF1"
  on-success-container: "#115E59"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF3C7"
  on-warning-container: "#78350F"
  error: "#BA1A1A"
  on-error: "#FFFFFF"
  error-container: "#FFDAD6"
  on-error-container: "#93000A"
  background: "#F6FAFD"
  on-background: "#171C1E"
  surface: "#F6FAFD"
  surface-dim: "#D6DBDD"
  surface-bright: "#FFFFFF"
  surface-container-lowest: "#FFFFFF"
  surface-container-low: "#F0F4F7"
  surface-container: "#EAEEF1"
  surface-container-high: "#E5E9EB"
  surface-container-highest: "#DFE3E6"
  on-surface: "#171C1E"
  surface-variant: "#D9E4EA"
  on-surface-variant: "#3E484D"
  outline: "#6E797E"
  outline-variant: "#BDC8CE"
  inverse-surface: "#2C3133"
  inverse-on-surface: "#EDF1F4"
  inverse-primary: "#6CD3F7"
```

## Typography

A technical three-font pairing balances geometric clarity in headings with effortless scanability in dense tables and metadata:

- **Headlines (`Red Hat Text`):** Geometric sans-serif for page titles, section headers, and KPI figures.
- **Body & UI (`Instrument Sans`):** Neo-grotesque sans-serif with open counters for table cells, form labels, and operational notes.
- **Monospace (`Red Hat Mono`):** Used for tracking numbers (resi/AWB), collaboration IDs, currency figures, and timestamps with `tabular-nums`.

```yaml
typography:
  display-lg:
    fontFamily: "Red Hat Text"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Red Hat Text"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Red Hat Text"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Red Hat Text"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.15px
  headline-sm:
    fontFamily: "Red Hat Text"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  title-sm:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.3px
  mono-md:
    fontFamily: "Red Hat Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop screens use a persistent 240px left navigation rail paired with a fluid main workspace (max-width `1360px` centered) and a 12-column CSS Grid with `24px` gutters. On mobile (`390px`), navigation collapses into a clean top app bar with a slide-over menu trigger, multi-column grids collapse to a single column, and data tables transform into structured summary cards.

All spacing adheres strictly to a `4px` / `8px` rhythmic grid. Keep internal component padding (`8px`–`16px`) distinct from page section gaps (`24px`–`32px`).

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 40px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies on **Tonal Layers** and **Low-Contrast Outlines** rather than heavy drop shadows. Primary white cards (`surface-container-lowest`) sit cleanly on the ice-white canvas (`surface`), bounded by subtle `1px` `outline-variant` hairlines (`#BDC8CE` at low visual weight). Floating popovers, drawers, and active detail panels use a soft, cyan-tinted ambient shadow (`0 8px 24px -4px rgba(0, 100, 124, 0.08)`).

## Shapes

Corners are crisp and approachable—moderately rounded to soften dense operational tables without feeling overly playful. Nested elements step down in radius (`outer - padding`).

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Motion is crisp, purposeful, and never decorative. Interactive controls respond immediately (`100ms`), while drawers and detail panels enter with a smooth deceleration curve (`220ms`). Respect `prefers-reduced-motion` and animate only `transform`, `opacity`, and color properties.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Direct, operational, and calm. Write for busy KOL & Affiliate coordinators—clear status labels, zero marketing fluff.
- **Capitalisation:** Sentence case for headings, form labels, and table headers; Title Case for proper entity names and primary navigation items (`Dashboard`, `Talent`, `Campaign`, `Collaboration`, `Products`, `Shipment`, `Content & Deliverables`, `Finance`, `Reports`, `Settings`).
- **Terminology:** Use consistent domain terms from the V1.0 spec: *Talent* (KOL / Affiliate), *Collaboration*, *Barter Value*, *Resi / AWB*, *Deliverables*, *Finance Request*.
- **Action labels:** Verb-first phrases naming the outcome (`Tambah Talent`, `Buat Collaboration`, `Catat Pengiriman`, `Ajukan ke Finance`, `Export CSV`).
- **Numbers & dates:** Indonesian locale formatting for currency (`Rp 2.500.000`) and dates (`8 Des 2026`), always styled with `tabular-nums`.

## Components

HTML mockups in this folder are visual references, not canonical component
implementations. A reusable component library or sticker sheets have not yet
been created. When implementation begins, use the tokens and interaction
guidance in this document and keep shared components consistent across both
desktop and mobile layouts.
