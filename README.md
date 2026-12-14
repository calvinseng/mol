# Memories Of Life — storefront (Forme child theme)

A WooCommerce storefront for Memories Of Life Pte Ltd, built on the **Forme** framework (`forme-theme` and `forme-blocks` from `../forme-refactor`), set up the same way as Jarbarlar. Everything specific to Memories Of Life is in **`mol-child/`**.

## Run it locally

```bash
cd dev && docker compose up -d
```

- Site: http://localhost:8893 (wp-admin: `admin` / `admin`, local only)
- Contact details (phone, WhatsApp, email, address, hours, Instagram): **Appearance → Memories Of Life**
- Theme files are bind-mounted, so edits show on refresh.

### Rebuilding the catalogue

```bash
pdftoppm -r 300 -f 2 -l 5 -jpeg "photos/Keepsake jewellery & urn catalogue /Keepsake Jewellery Brochure (with pricing).pdf" dev/data/brochure
B="photos/Plaque & urn brochure/MOL Brochure Plaque & Urn Engraving_2024SJ.pdf"
pdftoppm -r 300 -jpeg -f 7 -l 7 "$B" dev/data/brochure-plaque; pdftoppm -r 300 -jpeg -f 29 -l 37 "$B" dev/data/brochure-plaque
python3 dev/scripts/build_catalogue.py          # → dev/data/catalogue.json + dev/data/img/ + theme scene images
# Keepsake jewellery photos are the supplier originals from loveurns.com (dev/data/loveurns.json → dev/data/img/lu-*.jpg);
# to apply only those images: wp eval-file dev/scripts/jewel-images.php
cd dev
docker compose exec -T cli wp eval-file /import/dev/scripts/setup.php
docker compose exec -T cli wp eval-file /import/dev/scripts/import.php   # idempotent by SKU
docker compose exec -T cli wp eval-file /import/dev/scripts/setup.php    # again, for category thumbnails
```

`build_catalogue.py` is where product names, categories, prices and descriptions live. It crops the jewellery tiles out of the priced brochure, squares every product photo (pads studio shots, centre-crops scene shots) and trims the spec captions off the hero photos.

## Staging: https://mol.dev6.calvinseng.com (SpinupWP)

Set up like Jarbarlar, on the same dev6 server (172.105.125.227). Code goes up through git. The database and uploads go up **once**; after that, staging is where content gets edited.

Already done locally:
- the git repo, with remote `git@github.com:calvinseng/mol.git`;
- the SSH alias `mol` in `~/.ssh/config`, using the same Mac key as Jarbarlar (`~/.ssh/jarbarlar_ed25519`);
- the deploy key `~/.ssh/memoriesoflife_deploy_ed25519` for GitHub Actions;
- `dev/.staging.env`.

**One-time setup** (done on 1 Dec 2026 except step 4, the GitHub secrets)
1. GitHub repo: `calvinseng/mol`.
2. SpinupWP site `mol.dev6.calvinseng.com` (plain WordPress, HTTPS). The site user is assumed to be `mol`; if it's different, change `User` in the `mol` entry of `~/.ssh/config` and the `SSH_USER` secret.
3. ✅ The deploy key `memoriesoflife_deploy_ed25519.pub` is in `mol`'s `~/.ssh/authorized_keys`.
4. Add these repo secrets:
   - `SSH_HOST` = `172.105.125.227`
   - `SSH_USER` = `mol`
   - `SSH_KEY` = the contents of `~/.ssh/memoriesoflife_deploy_ed25519`
   - `SSH_KNOWN_HOSTS` = the output of `ssh-keyscan 172.105.125.227`
   - `SITE_PATH` = `/sites/mol.dev6.calvinseng.com/files`
5. Push the code:
   - `dev/scripts/push-forme.sh` copies the Forme parent theme and forme-blocks;
   - run the **Deploy to staging** workflow, or push to `main`.
6. Move the data:
   - run `dev/scripts/export-for-server.sh` locally;
   - then `ssh mol 'bash ~/mol-import/server-import.sh /sites/mol.dev6.calvinseng.com/files'`.

   The import script:
   - backs up the staging database;
   - installs WooCommerce 11.3.1;
   - imports the data and switches URLs to https;
   - hides the site from search engines;
   - prints a new random `admin` password.

**Adding or changing products on staging** without touching anything else edited there: build locally, then copy `catalogue.json`, `import.php` and the needed images to `~/mol-catalogue/` on the server and run
`MOL_IMPORT_DIR=$HOME/mol-catalogue MOL_ONLY=SKU1,SKU2 wp eval-file $HOME/mol-catalogue/import.php`. Only the listed SKUs are created or overwritten (category descriptions are also refreshed).

**After that:** pushing changes in `mol-child/` to `main` deploys them. Don't re-run the data import once the client edits on staging, because it replaces the whole database. Re-run `push-forme.sh` whenever forme changes.

## Design

- **Type follows the logo.** Cinzel for headings (the Trajan-style wordmark), Montserrat with wide tracking for labels and buttons (the “~ THE MEMORIAL SPECIALIST ~” strapline), and EB Garamond for reading text.
- **Colour:** the logo's charcoal (`#231F20`), ivory text, and the swoosh's teal (`#00B1C5`) and sky blue (`#AAD5F2`) as accents.
- **Classic touches:** arched image frames, a wave rule echoing the strapline's tildes, Roman-numeral steps, and the brand mark as a faint watermark.
- `mol-child/assets/img/logo.svg` is the logo with the black box removed and the white set to `currentColor`. `mark.svg` is the swoosh only, and `favicon.svg` is the swoosh on charcoal.

## What's built

| Area | Notes |
|---|---|
| Home | Hero, trust strip, six collection tiles, “Selected pieces” rail, keepsake jewellery story, shop by faith, services (columbarium plaques / Italian porcelain plaques / inland ash scattering), quote, how-we-help steps, contact band |
| Catalogue | 163 products. **50 have prices** (keepsake jewellery from the brochure, 10 onyx/marble urns from the “With Price” photos, and inland ash scattering at S$680). The other 113 show **“Price on request”** with an **Enquire** button that opens WhatsApp with the product name, ref and link. |
| Categories | Cremation Urns (Marble & Onyx · Italian Designer · Contemporary), Keepsake Urns, Keepsake Jewellery (Pendants · Bracelet Charms · Stainless Steel · For Gentlemen), Memorial Plaques, Memorial Services |
| Shop by faith | Product tags Buddhist & Taoist / Christian & Catholic / Free Thinker, each with an archive page |
| Product page | Gallery with zoom/lightbox, ref no., price or enquiry block, an optional **“Notes for our team”** field (saved on the order line), reassurance list, accordions for details, personalisation or filling, and delivery |
| Cart | Slide-out cart with quantity steppers; search covers names and refs (e.g. “PD1201” goes straight to the product) |
| Checkout | Classic checkout restyled for the dark theme. PayNow (UEN 201916068R) and pay-at-showroom are on. Delivery by Lalamove or Speedy (charge confirmed after ordering), or collect from the showroom. |
| Services | Menu and category in the client's order: Exhumation, Sea Burial, Inland Ash Scattering, Opening Ceremony Plaque, Commemorative Plaque, Monk Prayer Services, Removal of Niches. All enquiry-only except ash scattering. Service pages have their own enquiry text, reassurances and “Speak with us” section. |
| Plaques | Menu: Columbarium Marble, Italian Porcelain (with Polistampa shapes, PURA and design templates), **PURA ultra-thin photoceramic**, and the two commission plaques |
| Art glass jewellery | Browsed on **GoldenFlower** (goldenflower.com.sg/en/): linked from the Keepsake Jewellery menu, the home jewellery section, and a band on every keepsake jewellery page |
| Pages | Our Story, Contact |

Checked in the browser on desktop (1440px) and mobile (375px), with no sideways scroll. Placed test order #762: the note (“Please fill with ashes…”) came through on the order, and free delivery applied.

## Before going live — needs the client

1. **Prices for the 113 “price on request” items**, or confirmation that they should stay enquiry-only.
2. **Product names.** Many urn names are drafts made from codes and photos (e.g. WMDZ-107 → “White Marble Di Zang Urn”, SUW-107 → “Heart Sutra White Marble Urn”, the Keepsake Urn names). They need to be checked.
3. **Email and opening hours** go in Appearance → Memories Of Life. The showroom address (24 Boon Lay Way, #01-71 Trade Hub 21, Singapore 609969) is set, with a Get directions link on the Contact page.
4. **Delivery** is by Lalamove or Speedy, with the charge confirmed after the order (checkout shows no amount); collection from the showroom is the other option. `dev/scripts/store-settings.php` holds the address, PayNow and delivery settings and is safe to re-run on staging.
5. **Payments.** PayNow to UEN 201916068R (manual, via the bank-transfer method) and pay-at-showroom. A card gateway (Stripe, HitPay, etc.) could be added later.
6. **Photos.** Several onyx urns only exist as advert-style images with text and sky backgrounds. Clean studio shots would lift those pages most. There are no photos yet of columbarium marble plaques; that product uses a porcelain plaque image for now.
7. **Not included yet:** the stainless steel Tear Drop (TDSS), whose price is blanked out in the brochure; the art-glass jewellery catalogue (no prices); and the Leaning Heart Rose Gold (PD1530) and Heartfelt Gold (PD1050) pendants, which have no grid tile to crop.
8. **Urn Verse** (added 10 Dec): 9 new urns — Psalm 23 (English and Chinese) and Heart Sutra, in white marble, pink onyx, jade green onyx and black — plus new photos on SUW-107. Stones are named from the photos (the black urn's material is unconfirmed); prices are on request. **Marble finishes** are on the Columbarium Marble Plaque page with the brochure's stone list. Not used yet from Drive: *Premium Urns 1–5*, *Material color*, *SUW-107 Urn* and the demo videos.
9. **Images held back on purpose.** Plaque design samples and a niche photo that show what may be real people's names and dates (Wong Fot Keng / Kong Kin Wah, the Chinese couple design, Dr Gloria Loke / Dr Gordon Ku) — only use with the family's consent. The easel memorial-board pictures are third-party stock (one carries a Zazzle watermark).
10. **Service photos** (exhumation, sea burial, monk prayer, niches, commission plaques) are cropped from the low-resolution brochure and look soft at full size. Original photos would help. Service descriptions are written from the brochure and need the client's check.
11. Copy on the home and Our Story pages is written from the company blurb and brochures. The client should read it over.

### 11 Dec 2026 — client feedback
- **Prices hidden site-wide** (Adeline: "take out all pricing"). Prices stay stored in WooCommerce but are blanked by `mol_prices_on()` in `inc/helpers.php`; every product shows WhatsApp / call enquiry only, and the cart, account and price sorting are hidden. To bring prices back, add `define( 'MOL_SHOW_PRICES', true );` to wp-config.php.
- **Trust strip** under the hero replaced with a single serif statement (`[mol_pillars]` → `.mol-creed`), as the icon list looked templated.
- **Columbarium plaques by faith**: MP-BT, MP-CC, MP-FT, using the sample plaques from the Plaque & Urn brochure (pp. 24–28), which Adeline confirmed are the ones to use. Also under Memorial Plaques → By faith in the menu.

### 13 Dec 2026 — colour theme and landing pages
- **Colour theme** switched from dark to warm ivory, charcoal and antique gold (client reference). The tokens are at the top of `mol.css`; `--mol-teal` / `--mol-sky` now hold the golds.
- **New pages** (`inc/pages.php`, created by `dev/scripts/landing-pages.php`, safe to re-run on staging):
  - `/memorial-hub/` — The Memorial Hub showroom: intro, what you can see, virtual tour (when set), address / hours / parking / map, appointment form (sends a WhatsApp message; nothing stored), Google reviews. Suitable as the Google Ads landing page.
  - `/family-guidance/` — Family Guidance Centre: six "where are you now?" needs, a comparison table, and an after-cremation checklist.
  - `/inland-ash-scattering/` — full IAS landing page with the keepsake message and the Tree of Life / Golden Flowers keepsakes. The IAS product page links to it.
  - `/porcelain-photos/` — shapes and sizes (brochure pp. 29–30), gold rims, PURA, how to order.
- **Home**: Memorial Hub band after the collections, and a Google reviews section. Top bar links to the Hub; the nav has a Memorial Hub menu (replacing Our Story, which moved inside it).
- **Settings** (Appearance → Memories Of Life): parking, virtual tour link, Google reviews link, and reviews to show (one per line: `Name | stars | text`).
- **Showroom photos**: JPGs in `mol-child/assets/img/hub/` (sorted by name). The first is used on the home Hub band and the Hub welcome; the rest fill the Hub gallery once there are two or more. `hub-wall.jpg` is the "Memories" wall band.
- **Showroom clips**: `mol-child/assets/video/hub-NN.mp4` with a `hub-NN.jpg` poster; captions live in `mol_hub_videos()`. They play muted while on screen; tap to pause.
- **Google reviews**: pulled from the Places API (New) using `MOL_PLACES_KEY` in wp-config.php (not in git) and the Place ID setting; cached 12 hours.
- **Still needed from the client**: opening hours, parking details to confirm, the open-book "Remembrance — Chapters of Life" plaque photos (originals), and product photos for the Tree of Life keepsake urn K1100 and pendant PD1470.
