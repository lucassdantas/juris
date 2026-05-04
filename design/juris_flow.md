---
name: Juris Flow
colors:
  surface: '#f7f9fb'
  surface-dim: '#d8dadc'
  surface-bright: '#f7f9fb'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f2f4f6'
  surface-container: '#eceef0'
  surface-container-high: '#e6e8ea'
  surface-container-highest: '#e0e3e5'
  on-surface: '#191c1e'
  on-surface-variant: '#45464d'
  inverse-surface: '#2d3133'
  inverse-on-surface: '#eff1f3'
  outline: '#76777d'
  outline-variant: '#c6c6cd'
  surface-tint: '#565e74'
  primary: '#000000'
  on-primary: '#ffffff'
  primary-container: '#131b2e'
  on-primary-container: '#7c839b'
  inverse-primary: '#bec6e0'
  secondary: '#505f76'
  on-secondary: '#ffffff'
  secondary-container: '#d0e1fb'
  on-secondary-container: '#54647a'
  tertiary: '#000000'
  on-tertiary: '#ffffff'
  tertiary-container: '#271901'
  on-tertiary-container: '#98805d'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#dae2fd'
  primary-fixed-dim: '#bec6e0'
  on-primary-fixed: '#131b2e'
  on-primary-fixed-variant: '#3f465c'
  secondary-fixed: '#d3e4fe'
  secondary-fixed-dim: '#b7c8e1'
  on-secondary-fixed: '#0b1c30'
  on-secondary-fixed-variant: '#38485d'
  tertiary-fixed: '#fcdeb5'
  tertiary-fixed-dim: '#dec29a'
  on-tertiary-fixed: '#271901'
  on-tertiary-fixed-variant: '#574425'
  background: '#f7f9fb'
  on-background: '#191c1e'
  surface-variant: '#e0e3e5'
typography:
  h1:
    fontFamily: Inter
    fontSize: 30px
    fontWeight: '600'
    lineHeight: 38px
    letterSpacing: -0.02em
  h2:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.01em
  h3:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
    letterSpacing: 0em
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
    letterSpacing: 0em
  label-caps:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.05em
  code:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '500'
    lineHeight: 18px
    letterSpacing: 0em
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  unit: 4px
  container-padding: 32px
  gutter: 24px
  sidebar-width: 260px
  stack-sm: 8px
  stack-md: 16px
  stack-lg: 24px
---

## Brand & Style

This design system is built for the Brazilian legal sector, where precision and reliability are paramount. The brand personality is authoritative yet approachable, stripping away the traditional "heavy" ornament of law for a high-performance, productivity-first interface. 

The style blends **Minimalism** with **Modern Corporate** sensibilities. It draws inspiration from Notion and Linear, utilizing significant white space, purposeful typography, and a refined grid to reduce the cognitive load of complex case files. The emotional response should be one of "controlled efficiency"—moving the lawyer from a state of overwhelm to a state of focus.

## Colors

The palette is anchored by **Deep Navy (#0F172A)**, used exclusively for primary actions and key navigation elements to signal stability and authority. The structural foundation relies on a spectrum of soft grays and whites to create a layered "canvas" effect.

Urgency is communicated through a high-signal semantic system:
- **Critical/Expired:** High-contrast Red (#DC2626) for immediate attention.
- **Near Deadline:** Deep Amber (#D97706) for cautionary awareness.
- **On Track:** Emerald Green (#10B981) for completed milestones or active cases in good standing.

Backgrounds use a "Base and Surface" approach: the main content area is pure white, while sidebars and secondary panels use a soft slate tint to provide visual separation without heavy borders.

## Typography

The typography system utilizes **Inter** for its exceptional legibility in data-heavy environments. 

- **Hierarchy:** We use tight tracking and semi-bold weights for headlines to maintain a modern, "app-like" feel. 
- **Body Text:** Standard case information and descriptions use 14px and 16px sizes with generous line heights to ensure long-form legal documents are readable.
- **Micro-copy:** Metadata, such as "Processo Nº" or timestamps, utilizes the `label-caps` style to differentiate structural data from user-generated content.

## Layout & Spacing

This design system employs a **Fluid Grid** with fixed-width sidebars. The layout philosophy is centered on "Information Density Control."

- **Sidebar:** A fixed 260px left-hand navigation allows for quick context switching between "Dashboard," "Cases," and "Deadlines."
- **Content Area:** A fluid center container with a maximum readable width of 1200px for document views.
- **Rhythm:** An 8px linear scale is used for all padding and margins to maintain mathematical harmony. Components like table rows use compact 12px vertical padding to maximize the amount of visible data on a single screen.

## Elevation & Depth

To maintain a minimalist aesthetic, depth is achieved through **Tonal Layering** and **Low-Contrast Outlines** rather than heavy shadows.

- **Level 0 (Base):** The main application background (#F8FAFC).
- **Level 1 (Surface):** White cards and content containers (#FFFFFF) with a 1px border in #E2E8F0.
- **Level 2 (Popovers):** Modals and dropdowns use a soft, diffused ambient shadow (0px 4px 12px rgba(15, 23, 42, 0.08)) to indicate they are floating above the workspace.
- **Interaction:** Hover states are indicated by a subtle shift to a light gray tint rather than an increase in shadow.

## Shapes

The design system utilizes **Soft (0.25rem)** roundedness for standard UI elements like inputs and buttons. This provides a professional, geometric look that is friendlier than sharp corners but more serious than fully rounded elements.

- **Standard Elements:** 4px radius (buttons, input fields).
- **Large Containers:** 8px radius (cards, modal windows).
- **Status Pills:** 9999px (full rounding) to distinguish badges and indicators from clickable buttons.

## Components

### Sidebar Navigation
The sidebar uses a transparent background for inactive items. Active states are indicated by a subtle light blue-gray background and a 2px vertical Navy bar on the left edge. Icons should be stroke-based (2pt weight) for clarity.

### Table Status Indicators
Case statuses (e.g., "In Progress," "Archived," "Awaiting Judge") use a dot-and-label system. The dot provides the semantic color (success/neutral/warning), while the label is in `body-sm` weight 500.

### Urgency Badges
Used in task lists and calendars:
- **Expired:** Red background, white text, bold weight.
- **Today/Tomorrow:** Amber background, dark amber text.
- **Future:** Light gray background, slate text.

### Buttons
- **Primary:** Deep Navy (#0F172A) with white text. No gradient.
- **Secondary:** Ghost style (transparent with a 1px #E2E8F0 border).
- **Tertiary/Ghost:** No border, Navy text, appears only on hover.

### Input Fields
Inputs use a white background, 1px slate border, and 12px horizontal padding. The focus state is a 1px Navy border with a 2px soft blue outer ring. Labels are always positioned above the field in `label-caps` style.

### Case Cards
Minimalist containers for case summaries. They feature a `h3` title, a subtle 1px border, and a footer area containing the most recent "Last Action" update in `body-sm` gray text.