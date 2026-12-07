# Sanjeev Kumar Malik — Website Redesign (Pure HTML5, CSS3 & Vanilla ES6+ JS)

Complete static frontend rebuild of `https://demo.sanjeevkumarmalik.in/` using pure **HTML5**, **CSS3**, and **Vanilla JavaScript (ES6+)** with zero frontend frameworks, preserving all 22 public pages, section order, verbatim content, SEO metadata, structured data (`application/ld+json`), and interactive features.

## Technology Stack

- **HTML5**: Pre-rendered semantic HTML for all 22 pages (zero client-side SEO flash).
- **CSS3**: Modular design system (`css/variables.css`, `css/reset.css`, `css/global.css`, `css/header.css`, `css/footer.css`, `css/components.css`, `css/pages.css`, `css/responsive.css`) with `prefers-reduced-motion` support and responsive breakpoints (`1920px` down to `360px`).
- **Vanilla JavaScript (ES6+ Modules)**: `js/main.js`, `js/navigation.js`, `js/components.js`, `js/animations.js`, `js/interactions.js`, `js/forms.js`.
- **Fonts & Icons**: Google Fonts (`Plus Jakarta Sans` & `JetBrains Mono`) and lightweight inline SVG Lucide icons.

## URL Structure & Routing Strategy

To preserve the **exact public URL slugs** from the reference `sitemap.xml` on standard static servers (including `python -m http.server`) without a PHP/Node router, every non-root route is structured as `<slug>/index.html`:

- `/` → `index.html`
- `/about-sanjeev-kumar-malik` → `about-sanjeev-kumar-malik/index.html`
- `/services` → `services/index.html`
- `/services/wordpress-web-development` → `services/wordpress-web-development/index.html`
- `/services/ecommerce-website-development` → `services/ecommerce-website-development/index.html`
- `/services/custom-web-application-development` → `services/custom-web-application-development/index.html`
- `/services/website-redesign-speed-optimization` → `services/website-redesign-speed-optimization/index.html`
- `/services/landing-page-design-development` → `services/landing-page-design-development/index.html`
- `/services/ui-ux-design-services` → `services/ui-ux-design-services/index.html`
- `/services/web-development-for-startups-smes` → `services/web-development-for-startups-smes/index.html`
- `/blogs` → `blogs/index.html`
- `/blogs/<article-slug>` (all 10 published articles) → `blogs/<article-slug>/index.html`
- `/contact-us` → `contact-us/index.html`

> **Note:** On the reference site, individual service pages had canonical URLs omitting the `/services/` prefix (e.g., `/wordpress-web-development`) and their breadcrumbs linked back to themselves instead of `/services`. Both were corrected in the rebuild so canonicals and breadcrumbs align with the actual `/services/...` routes. The PHP admin login route (`/admin/login.php`) discovered in blog footers on the reference site is excluded from this static frontend rebuild.

## Local Development Server

Run any static HTTP server from the project root (ES modules require HTTP rather than `file://`):

```bash
python -m http.server 8080
```

Then open `http://localhost:8080/` in your browser.

## Static Forms Behavior

Because this is a pure static frontend with no backend mail server configured, forms (`#founderBookingForm`, `#autoPopupForm`, `.service-form`, `#mainContactForm`, `.blog-sidebar-form`) perform client-side validation, display a confirmation banner, and generate a pre-filled WhatsApp handoff link (`https://wa.me/919718604362?...`) so enquiries can be sent directly to Sanjeev Kumar Malik without falsely claiming server-side email delivery.

## Phase 1 Discovery & Audit Reports

All Phase 1 discovery deliverables are stored in `content/`:

- `content/PAGE_INVENTORY.md`
- `content/SECTION_AUDIT.md`
- `content/CONTENT_INVENTORY.md`
- `content/FUNCTIONALITY_AUDIT.md`
- `content/ASSET_INVENTORY.md`

## Verification Summary

- **Content & Structure Parity**: Verified all 22 pages against reference HTML (`H_MATCH=True` on all 22 pages).
- **HTTP & SEO Audit**: All 22 routes, 23 static assets, 22 unique internal links, `sitemap.xml`, `robots.txt`, single `<h1>` per page, `alt` attributes, meta descriptions, canonicals, and JSON-LD blocks verified with `0` errors.
- **Headless Chrome CDP QA**: Tested across 9 viewports (`1920`, `1440`, `1280`, `1024`, `768`, `430`, `390`, `375`, `360`) on 8 core/service/blog routes with `0` horizontal overflows, `0` broken images, `0` console/page errors, and verified FAQ toggles, booking modal open/close, mobile drawer & services accordion, blog category filtering, contact form validation/submission, E-commerce UPI demo button, and About manifesto copy button.
