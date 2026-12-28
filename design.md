# Design System Specification (`design.md`)

> Generated directly from measured visual/DOM evidence (`antislop-pixel`). Unmeasured values are omitted rather than guessed.

## 1. Source & Canvas
- **Mode:** Link capture
- **Source:** `Materio Academy dashboard visual reference`
- **Viewport:** 1520x848 CSS px @ dsf 1.0 (full 1520x1815 CSS px)

## 2. CSS Tokens (`:root`)
Ready-to-use custom properties derived strictly from the measured evidence below (unmeasured categories are omitted):

```css
:root {
  --color-bg: #f4f5fa;
  --color-surface-1: #433c50;
  --color-surface-2: #8c57ff;
  --color-surface-3: color(srgb 0.927843 0.894588 1);
  --color-surface-4: #ff4c51;
  --color-surface-5: color(srgb 0.262353 0.234118 0.315294);
  --color-text: #6d6777;
  --color-text-2: color(srgb 0.262353 0.234118 0.315294);
  --color-text-3: #433c50;
  --color-text-4: #8c57ff;
  --color-border: color(srgb 0.901647 0.897882 0.908706);
  --color-border-2: #8c57ff;
  --color-border-3: #6d6777;
  --color-accent: #8c57ff;
  --font-body: Inter, -apple-system, blinkmacsystemfont, "Segoe UI", Oxygen, Ubuntu, Cantarell, "Fira Sans", "Droid Sans", "Helvetica Neue", sans-serif;
  --text-body: 15px;
  --leading-body: 20.625px;
  --radius-sm: 4px;
  --radius-md: 4.005px;
  --radius-lg: 6px;
  --radius-xl: 8px;
  --radius-pill: 50%;
  --space-gap-1: 4.8px;
  --space-gap-2: 8px;
  --space-gap-3: 9px;
  --space-gap-4: 12px;
  --space-gap-5: 16px;
  --shadow-1: rgba(0, 0, 0, 0) 0px 0px 0px 9999px inset;
  --shadow-2: rgba(46, 38, 61, 0.2) 0px 4px 10px 0px;
  --shadow-3: rgba(140, 87, 255, 0.4) 0px 2px 4px 0px;
}
```

## 3. Color Palette (Measured)
| Token / Hex | Role / Occurrence | Value |
|---|---|---|
| Surface / Fill | observed (36) | `#433c50` |
| Surface / Fill | observed (22) | `#8c57ff` |
| Surface / Fill | observed (14) | `color(srgb 0.927843 0.894588 1)` |
| Surface / Fill | observed (11) | `#ff4c51` |
| Surface / Fill | observed (10) | `color(srgb 0.262353 0.234118 0.315294)` |
| Surface / Fill | observed (9) | `#ffffff` |
| Surface / Fill | observed (9) | `color(srgb 0.926588 0.928471 0.932235)` |
| Surface / Fill | observed (8) | `#eae9ec` |
| Surface / Fill | observed (7) | `#16b1ff` |
| Surface / Fill | observed (5) | `#aba8b1` |
| Surface / Fill | observed (5) | `#8a8d93` |
| Surface / Fill | observed (5) | `#f6f7fb` |
| Ink / Text | observed (83) | `#6d6777` |
| Ink / Text | observed (78) | `color(srgb 0.262353 0.234118 0.315294)` |
| Ink / Text | observed (34) | `#433c50` |
| Ink / Text | observed (9) | `#8c57ff` |
| Ink / Text | observed (7) | `#ffffff` |
| Ink / Text | observed (6) | `#aba8b1` |
| Ink / Text | observed (1) | `#16b1ff` |
| Ink / Text | observed (1) | `#ffb400` |
| Border | observed (45) | `color(srgb 0.901647 0.897882 0.908706)` |
| Border | observed (8) | `#8c57ff` |
| Border | observed (6) | `#6d6777` |
| Border | observed (5) | `#f6f7fb` |
| Border | observed (4) | `color(srgb 0.926588 0.928471 0.932235)` |
| Border | observed (2) | `#ffffff` |

## 4. Typography
**Loaded / Detected Fonts:** `Inter (400 normal)`, `Inter (500 normal)`, `Inter (600 normal)`

| Element | Font Size | Weight | Line Height | Letter Spacing | Count |
|---|---|---|---|---|---|
| `<div>` | `15px` | `400` | `20.625px` | `0.15px` | 36 |
| `<h6>` | `15px` | `500` | `22px` | `0.15px` | 17 |
| `<p>` | `15px` | `400` | `20.625px` | `0.15px` | 16 |
| `<span>` | `15px` | `400` | `20.625px` | `0.15px` | 15 |
| `<small>` | `13px` | `400` | `17.875px` | `0.15px` | 14 |
| `<label>` | `13px` | `400` | `17.875px` | `0.15px` | 14 |
| `<h5>` | `18px` | `500` | `28px` | `0.15px` | 13 |
| `<p>` | `15px` | `500` | `20.625px` | `0.15px` | 8 |
| `<a>` | `15px` | `500` | `20.625px` | `0.15px` | 8 |
| `<label>` | `15px` | `500` | `20.625px` | `0.15px` | 7 |
| `<text>` | `13px` | `400` | `17.875px` | `0.15px` | 6 |
| `<span>` | `15px` | `500` | `20.625px` | `0.15px` | 6 |
| `<span>` | `12px` | `400` | `normal` | `0.4px` | 5 |
| `<tspan>` | `13px` | `400` | `17.875px` | `0.15px` | 5 |

## 5. Layout, Radii, Elevation & Rhythm
- **Border Radii:** `0px 800px 800px 0px` (35x), `6px` (29x), `8px` (26x), `800px` (25x), `50%` (19x), `4px` (6x), `6px 6px 0px 0px` (5x), `4.005px` (5x)
- **Flex/Grid Gaps:** `normal 10px` (5x), `16px` (5x), `12px` (5x), `8px` (2x), `4.8px` (1x), `9px` (1x)
- **Box Shadows:**
  - (30x) `rgba(0, 0, 0, 0) 0px 0px 0px 9999px inset`
  - (6x) `rgba(46, 38, 61, 0.2) 0px 4px 10px 0px`
  - (2x) `rgba(140, 87, 255, 0.4) 0px 2px 4px 0px`
  - (1x) `rgba(46, 38, 61, 0.18) 0px 3px 6px 0px`
  - (1x) `rgba(46, 38, 61, 0.16) 0px 2px 4px 0px`
  - (1x) `rgb(255, 76, 81) 0px 1px 20px 1px`

## 6. Application Direction
Reading this as: a user learning dashboard for WP Academy learners, using the measured education-dashboard visual language and real course progress and account records. Dials: ENERGY 2 / RHYTHM 2 / MOTION 1.

- **Palette:** retain the measured cool-gray canvas, white surfaces, and violet state accent. Use the measured dark ink for filled actions because white on the sampled violet is 4.27:1 and fails normal-text AA.
- **Layout:** keep primary learning destinations in a desktop sidebar and move that navigation into a keyboard-operable dialog on narrow screens.
- **Typography:** use the measured Inter stack with system fallbacks so the dashboard remains readable without adding a remote font dependency.
- **Spacing:** use measured 12px and 16px gaps for related controls, with larger whitespace between dashboard regions.
- **Cards:** reserve cards for enrolled courses, where the learner chooses what to continue. Keep real account totals in an open summary strip and omit demo charts and sample activity.
- **Motion:** use hover and pressed feedback only, with no looping animation.
