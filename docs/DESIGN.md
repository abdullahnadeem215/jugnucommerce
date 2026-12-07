# Smart Commerce design system

## Principles

- **Warm, confident, useful:** plum anchors the identity, sun-yellow adds a firefly-like accent, and cream keeps the storefront comfortable.
- **Truth before promotion:** product details, stock, order statuses, delivery threshold, and brand names are rendered from the existing store data or known checkout behavior. The storefront does not invent testimonials, ratings, discounts, or newsletter features.
- **Make the next step obvious:** primary actions are plum or sun, summaries stay close to checkout decisions, and the navigation remains available while browsing.
- **Accessible by default:** semantic landmarks, one page heading, explicit form labels, visible keyboard focus, touch-sized controls, live status regions, reduced-motion handling, and responsive layouts are part of the shared UI.

## Tokens

Tokens are defined in `public/assets/css/tokens.css` and exposed as custom properties.

| Group | Core tokens |
| --- | --- |
| Brand | `--plum: #6b0f6f`, `--deep-plum: #4a0a4d`, `--sun: #ffc400`, `--cream: #fff6e0`, `--charcoal: #1e1e1e`, `--chili: #d62828`, `--white: #fff` |
| Semantic | `--success`, `--warning`, `--danger`, `--info` |
| Type | Poppins with system-ui fallbacks; `--font-sans` |
| Layout | `--content: 75rem`, `--narrow: 64rem`, `--space-1` through `--space-24` |
| Shape | `--radius-md`, `--radius-xl`, `--radius-2xl`, `--radius-3xl`, `--radius-full` |
| Elevation | `--shadow-sm`, `--shadow-md`, `--shadow-lg`, `--shadow-glow` |
| Motion | `--duration-fast: 150ms`, `--duration-normal: 250ms`, `--duration-slow: 400ms`, `--ease-out` |

Primary text combinations were calculated using relative luminance:

| Foreground / background | Contrast | Result |
| --- | ---: | --- |
| Plum / cream | 10.15:1 | WCAG AAA |
| Charcoal / cream | 15.49:1 | WCAG AAA |
| Deep plum / sun | 9.12:1 | WCAG AAA |
| White / plum | 10.92:1 | WCAG AAA |

Do not use sun-yellow as text on cream. Keep small supporting text at a readable contrast and do not rely on color alone for status.

## CSS architecture

CSS is plain CSS with ordered layers: `reset`, `tokens`, `base`, `components`, `pages`, and `utilities`. Shared controls live under `public/assets/css/components/`; layout and shell styles are in `layout.css`; page-specific styles live under `pages/`; Jugnu has its own `jugnu.css`. The shared legacy styles are retained in `styles.css` and use the compatibility token aliases in `tokens.css`.

The layout uses mobile-first adjustments with key widths around 480px, 768px, 1024px, and 1280px. Product rails use horizontal scroll snapping on touch layouts. The filter panel becomes a collapsible control on narrow screens, and Jugnu becomes a full-screen sheet with a swipe-down close handle.

## Component inventory

- **Buttons:** plum primary, sun accent, outlined secondary, ghost and danger variants; hover, pressed, focus, disabled, and `aria-busy` spinner treatments.
- **Forms:** labeled inputs, selects, textareas, quantity controls, checkout payment choices, helper and invalid states.
- **Cards:** responsive product/category cards, order and review surfaces, order summaries, and admin stat cards.
- **Navigation:** announcement strip, sticky header, search, responsive category menu, breadcrumbs, cart count, skip link, and multi-column footer.
- **Feedback:** polite toasts, loading skeletons, empty and error states with retry, checkout progress, order timeline, and Jugnu typing/error states.
- **Data:** product detail tabs, spec list, filter chips, pagination, status pills, and responsive admin tables.
- **Icons:** one local SVG symbol sprite in `public/assets/img/icons.svg`, with consistent stroke styling.
- **Style guide:** `public/styleguide.html` previews tokens, measured contrast, typography, controls, forms, feedback, cards, and tabs.

## Accessibility decisions

- Main content is focusable after the skip link; all interactive controls use native buttons, links, or labeled form fields.
- The mobile category menu exposes `aria-expanded` and closes with Escape or navigation.
- Product information tabs support arrow-key switching and expose selected state and controlled panels.
- Checkout validates delivery details before advancing and labels each progress step.
- Jugnu is a labeled modal dialog with a live message log, focus trap, Escape handling, Enter-to-send, Shift+Enter line breaks, and a character count. Its open state is session-scoped; messages remain server-managed.
- Reduced-motion preferences disable animations and smooth scrolling.

## Integration boundaries

The interface continues to use the existing PHP routes and REST endpoints. No client-only wishlist, promo-code, newsletter submission, or card-payment claim is added because the backend does not provide those operations. The card option remains clearly labeled as a mock authorization. Product reviews only show when the API returns them; no sample testimonials or fabricated ratings are shown.

## Verification checklist

- Check home, listing, product detail, cart, checkout, auth, orders, profile, admin, and not-found states at 360px, 768px, and 1280px.
- Verify keyboard navigation and visible focus, menu and tab behavior, checkout step progression, and Jugnu open/close and send states.
- Check browser console/network errors, especially CSS and SVG sprite requests, before publishing.
