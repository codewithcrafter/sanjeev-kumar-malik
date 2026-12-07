# ASSET_INVENTORY.md — Media, Typography, Icons & Scripts

## Images (Downloaded from `https://demo.sanjeevkumarmalik.in/assets/images/`)

| Filename | Original Path | Size (Bytes) | Usage |
|---|---|---|---|
| `Sanjeev-Kumar-Malik.webp` | `/assets/images/Sanjeev-Kumar-Malik.webp` | 61,220 | Homepage Hero portrait, About page Hero portrait, Contact page Founder card, OG/Twitter image |
| `WordPress-Web-Development-1.webp` | `/assets/images/WordPress-Web-Development-1.webp` | 156,174 | Homepage WordPress service card, Blog articles (WordPress SEO & Custom Plugins) |
| `Ecommerce-Website-Development.webp` | `/assets/images/Ecommerce-Website-Development.webp` | 117,472 | Homepage E-commerce card, Blog articles (Checkout Flow & Multi-Currency) |
| `Custom-Web-Application-Development.webp` | `/assets/images/Custom-Web-Application-Development.webp` | 130,760 | Homepage Custom Web Apps card, Blog articles (Security Hardening & Trust UX) |
| `Website-Redesign-Services.webp` | `/assets/images/Website-Redesign-Services.webp` | 106,572 | Homepage Website Redesign card, Blog article (WCAG 2.2 Accessibility) |
| `Landing-Page-Design.webp` | `/assets/images/Landing-Page-Design.webp` | 117,750 | Homepage Landing Page card, Blog article (Dark Mode Design) |
| `Web-Development.webp` | `/assets/images/Web-Development.webp` | 34,716 | Homepage UI/UX card, Blog articles (Micro-interactions & Headless WordPress) + fallback |

## Fonts
- `Plus Jakarta Sans` (weights 400, 500, 600, 700, 800) via Google Fonts
- `JetBrains Mono` (weights 400, 500, 600) via Google Fonts

## Icons & Graphics
- Favicon: Inline SVG circle (`#2563EB`) with centered white `'S'`
- UI Icons: Inline SVG (phone, envelope, chevron, hamburger, stars, copy, share X/LinkedIn/link, WhatsApp) + semantic emoji badges in cards/mega-menu (to be paired/enhanced cleanly with Lucide-style SVGs per project requirements).

## Reference Stylesheets & Scripts (Inspected, Replaced by Fresh Architecture)
- `/assets/css/style.css?v=6.7` (164,105 bytes, 7,523 lines) — replaced by modular `css/` system (`variables.css`, `reset.css`, `global.css`, `header.css`, `footer.css`, `components.css`, `pages.css`, `responsive.css`).
- `/assets/js/app.js?v=6.7` (35,025 bytes, 857 lines) — replaced by modular ES6+ `js/` system (`main.js`, `navigation.js`, `animations.js`, `interactions.js`, `forms.js`, `components.js`).