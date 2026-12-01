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
python3 dev/scripts/build_catalogue.py          # → dev/data/catalogue.json + dev/data/img/ + theme scene images
cd dev
docker compose exec -T cli wp eval-file /import/dev/scripts/setup.php
docker compose exec -T cli wp eval-file /import/dev/scripts/import.php   # idempotent by SKU
docker compose exec -T cli wp eval-file /import/dev/scripts/setup.php    # again, for category thumbnails
```

`build_catalogue.py` is where product names, categories, prices and descriptions live. It crops the jewellery tiles out of the priced brochure, squares every product photo (pads studio shots, centre-crops scene shots) and trims the spec captions off the hero photos.

## Staging: https://memoriesoflife.dev6.calvinseng.com (SpinupWP)

Set up like Jarbarlar, on the same dev6 server (172.105.125.227). Code goes up through git. The database and uploads go up **once**; after that, staging is where content gets edited.

Already done locally:
- the git repo, with remote `git@github.com:calvinseng/memories-of-life.git`;
- the SSH alias `memoriesoflife` in `~/.ssh/config`, using `~/.ssh/memoriesoflife_ed25519`;
- the deploy key `~/.ssh/memoriesoflife_deploy_ed25519` for GitHub Actions;
- `dev/.staging.env`.

**One-time setup**
1. Create a private, empty GitHub repo `calvinseng/memories-of-life`, then `git push -u origin main`.
2. In SpinupWP, create a plain WordPress site for `memoriesoflife.dev6.calvinseng.com` with HTTPS and site user `memoriesoflife`. Don't use SpinupWP's Git option.
3. Add both `memoriesoflife_ed25519.pub` and `memoriesoflife_deploy_ed25519.pub` to the site user's `~/.ssh/authorized_keys`.
4. Add these repo secrets:
   - `SSH_HOST` = `172.105.125.227`
   - `SSH_USER` = `memoriesoflife`
   - `SSH_KEY` = the contents of `~/.ssh/memoriesoflife_deploy_ed25519`
   - `SSH_KNOWN_HOSTS` = the output of `ssh-keyscan 172.105.125.227`
   - `SITE_PATH` = `/sites/memoriesoflife.dev6.calvinseng.com/files`
5. Push the code:
   - `dev/scripts/push-forme.sh` copies the Forme parent theme and forme-blocks;
   - run the **Deploy to staging** workflow, or push to `main`.
6. Move the data:
   - run `dev/scripts/export-for-server.sh` locally;
   - then `ssh memoriesoflife 'bash ~/mol-import/server-import.sh /sites/memoriesoflife.dev6.calvinseng.com/files'`.

   The import script:
   - backs up the staging database;
   - installs WooCommerce 11.3.1;
   - imports the data and switches URLs to https;
   - hides the site from search engines;
   - prints a new random `admin` password.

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
| Checkout | Classic checkout restyled for the dark theme. PayNow / bank transfer and pay-at-showroom are on. Delivery is S$15, free over S$300, or self-collect. The paid rate is hidden once free delivery applies. |
| Pages | Our Story, Contact |

Checked in the browser on desktop (1440px) and mobile (375px), with no sideways scroll. Placed test order #762: the note (“Please fill with ashes…”) came through on the order, and free delivery applied.

## Before going live — needs the client

1. **Prices for the 113 “price on request” items**, or confirmation that they should stay enquiry-only.
2. **Product names.** Many urn names are drafts made from codes and photos (e.g. WMDZ-107 → “White Marble Di Zang Urn”, SUW-107 → “Heart Sutra White Marble Urn”, the Keepsake Urn names). They need to be checked.
3. **Showroom address, email and opening hours** go in Appearance → Memories Of Life. Without an address the site says “visits by appointment”.
4. **Delivery rates.** S$15, and free over S$300, are placeholders.
5. **Payments.** Add a card / PayNow gateway (Stripe, HitPay, etc.), and add real PayNow/bank details to the bank-transfer instructions.
6. **Photos.** Several onyx urns only exist as advert-style images with text and sky backgrounds. Clean studio shots would lift those pages most. There are no photos yet of columbarium marble plaques; that product uses a porcelain plaque image for now.
7. **Not included yet:** the stainless steel Tear Drop (TDSS), whose price is blanked out in the brochure; the art-glass jewellery catalogue (no prices); and the Leaning Heart Rose Gold (PD1530) and Heartfelt Gold (PD1050) pendants, which have no grid tile to crop.
8. Copy on the home and Our Story pages is written from the company blurb and brochures. The client should read it over.
