#!/usr/bin/env python3
"""Builds dev/data/catalogue.json and web-sized product images in dev/data/img/
from the client's photo folders and the keepsake price brochure.

Run from the project root:  python3 dev/scripts/build_catalogue.py
Needs dev/data/brochure-{2..5}.jpg (pdftoppm -r 300 -f 2 -l 5 of the priced brochure).
"""
import json
import os
import re
import sys

from PIL import Image, ImageFilter, ImageOps

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
PHOTOS = os.path.join(ROOT, 'photos')
OUT = os.path.join(ROOT, 'dev', 'data')
IMG = os.path.join(OUT, 'img')
SITE_IMG = os.path.join(ROOT, 'mol-child', 'assets', 'img')
os.makedirs(IMG, exist_ok=True)

_index = []
for dp, _, fs in os.walk(PHOTOS):
    for f in fs:
        _index.append((dp, f))


def find(folder, name):
    """Photo path by folder fragment + file name (folders have trailing spaces)."""
    for dp, f in _index:
        if f == name and folder in dp:
            return os.path.join(dp, f)
    sys.exit(f'missing photo: {folder} / {name}')


def slug(s):
    return re.sub(r'[^a-z0-9]+', '-', s.lower()).strip('-')


def squared(im):
    """Studio shots (plain light corners) are padded to a square; scene shots are centre-cropped."""
    w, h = im.size
    if w == h:
        return im
    px = [im.getpixel(p) for p in ((2, 2), (w - 3, 2), (2, h - 3), (w - 3, h - 3))]
    studio = all(min(c) > 225 for c in px) and max(max(c) for c in px) - min(min(c) for c in px) < 30
    side = max(w, h) if studio else min(w, h)
    if studio:
        bg = tuple(sum(c[i] for c in px) // 4 for i in range(3))
        sq = Image.new('RGB', (side, side), bg)
        sq.paste(im, ((side - w) // 2, (side - h) // 2))
        return sq
    return im.crop(((w - side) // 2, (h - side) // 2, (w - side) // 2 + side, (h - side) // 2 + side))


def save(im, name, max_side=1400):
    im = squared(ImageOps.exif_transpose(im).convert('RGB'))
    im.thumbnail((max_side, max_side), Image.LANCZOS)
    path = os.path.join(IMG, name + '.jpg')
    im.save(path, 'JPEG', quality=84, optimize=True, progressive=True)
    return name + '.jpg'


def padded(im, colour):
    w, h = im.size
    side = max(w, h)
    sq = Image.new('RGB', (side, side), colour)
    sq.paste(im, ((side - w) // 2, (side - h) // 2))
    return sq


PANEL = (238, 234, 228)


def soft_square(folder, name, key):
    """Fit a landscape shot whole into a square, filling the rest with a blurred copy (for bokeh studio shots)."""
    im = ImageOps.exif_transpose(Image.open(find(folder, name))).convert('RGB')
    im.thumbnail((1400, 1400), Image.LANCZOS)
    w, h = im.size
    side = max(w, h)
    bg = im.resize((side, side), Image.LANCZOS).filter(ImageFilter.GaussianBlur(side // 25))
    bg.paste(im, ((side - w) // 2, (side - h) // 2))
    return save(bg, key)


def photo(folder, name, key):
    return save(Image.open(find(folder, name)), key)


# ── Brochure crops (keepsake jewellery, priced) ──────────────────────────────
# Tile boxes measured on a 2000px-wide render; brochure-N.jpg is 5767px wide.
K = Image.open(os.path.join(OUT, 'brochure-2.jpg')).size[0] / 2000
COLS_23 = [(1020, 1218), (1245, 1443), (1472, 1668), (1690, 1890)]
ROWS_23 = [357, 690, 1028]
COLS_4 = [(1022, 1222), (1247, 1442), (1470, 1665), (1695, 1890)]
ROWS_4 = [373, 703, 1033]


def tile(page, col, row, top, bottom):
    cols, rows = (COLS_4, ROWS_4) if page == 4 else (COLS_23, ROWS_23)
    x0, x1 = cols[col]
    y0 = rows[row]
    im = Image.open(os.path.join(OUT, f'brochure-{page}.jpg'))
    box = tuple(int(v * K) for v in (x0 + 6, y0 + top, x1 - 6, y0 + bottom))
    c = im.crop(box)
    # Square it on the tile's own background colour.
    w, h = c.size
    side = max(w, h)
    bg = c.getpixel((4, 4))
    sq = Image.new('RGB', (side, side), bg)
    sq.paste(c, ((side - w) // 2, (side - h) // 2))
    return sq


def spot(page, x0, y0, x1, y1):
    im = Image.open(os.path.join(OUT, f'brochure-{page}.jpg'))
    c = im.crop(tuple(int(v * K) for v in (x0, y0, x1, y1)))
    w, h = c.size
    side = max(w, h)
    sq = Image.new('RGB', (side, side), c.getpixel((3, 3)))
    sq.paste(c, ((side - w) // 2, (side - h) // 2))
    return sq


products = []


def add(sku, name, cats, desc, imgs, price='', tags=(), featured=False, short=''):
    products.append({
        'sku': sku, 'name': name, 'cats': list(cats), 'tags': list(tags),
        'price': price, 'desc': desc, 'short': short, 'images': imgs, 'featured': featured,
    })


# Descriptions — kept factual; specs (sizes, capacities) to be confirmed by the client.
D_PENDANT = ('<p>A keepsake pendant with a small sealed chamber that holds a portion of ashes, '
             'a lock of hair or a pinch of soil from a place that mattered. Worn close to the heart, '
             'every day.</p><p>Comes on a fine chain with a filling kit. Our team can fill and seal '
             'the pendant for you at no extra charge — just ask when you order.</p>')
D_CHARM = ('<p>A keepsake charm for our snake-chain bracelet, with a tiny sealed chamber for ashes or hair. '
           'Wear one alone, or add a charm for each person you hold dear.</p>'
           '<p>The bracelet (AC1001) is sold separately.</p>')
D_STEEL = ('<p>Stainless steel keepsake pendant with a screw-sealed chamber for a small portion of ashes. '
           'Durable and easy to wear every day.</p>')
D_GENTS = ('<p>Braided leather keepsake bracelet with a brushed metal cylinder that holds a small portion of ashes. '
           'Understated, made to be worn every day.</p>')
D_ONYX = ('<p>Carved from a single block of natural {stone}. No two stones are alike, so the veining and shade of '
          'your urn will be its own.</p><p>Names, dates, photos and religious motifs can be engraved or added — '
          'speak to our team about personalisation and lead times.</p>')
D_ITALY = ('<p>Designed and finished in Italy. Each urn is decorated by hand, so small variations in the detailing '
           'are part of its character.</p><p>Ask us about sizes, availability and lead times.</p>')
D_MODERN = ('<p>A full-size cremation urn with a hand-finished surface and a secure, threaded lid. '
            'Designed to be kept at home or placed in a columbarium niche.</p>'
            '<p>Ask us about sizes and matching keepsakes.</p>')
D_KEEP = ('<p>A small keepsake urn for a portion of ashes — so the family can share, or so a loved one can stay '
          'close at home. Often paired with a full-size urn of the same design.</p>')
D_TEALIGHT = ('<p>A keepsake urn with a tealight holder in its lid. Light a candle on anniversaries and quiet '
              'evenings; the small sealed chamber below holds a portion of ashes.</p>')

JEWEL = 'Keepsake Jewellery'

# Page 2 + 3 pendants: (sku, name, price, page, col, row)
pend = [
    ('PD1000', 'Leaning Heart Pendant — Silver', 439, 2, 0, 0),
    ('PD1001', 'Leaning Heart Pendant — Gold', 539, 2, 1, 0),
    ('PD1003', 'Pride Rainbow Heart Pendant', 399, 2, 2, 0),
    ('PD1020', 'Teardrop Pendant — Silver', 439, 2, 3, 0),
    ('PD1021', 'Teardrop Pendant — Gold', 539, 2, 0, 1),
    ('PD1022', 'Teardrop Pendant — Rhodium', 439, 2, 1, 1),
    ('PD1030', 'Angelic Star Pendant — Silver', 439, 2, 2, 1),
    ('PD1031', 'Angelic Star Pendant — Gold', 539, 2, 3, 1),
    ('PD1040', 'Omega Pendant — Rhodium', 439, 2, 0, 2),
    ('PD1041', 'Omega Pendant — Gold', 539, 2, 1, 2),
    ('PD1070', 'Bloom Pendant — Rhodium', 439, 2, 2, 2),
    ('PD1071', 'Bloom Pendant — Gold', 539, 2, 3, 2),
    ('PD1080', 'Hope Pendant', 439, 3, 0, 0),
    ('PD1110', 'Drop Pendant', 439, 3, 1, 0),
    ('PD1180', 'Baby Feet Pendant — Pink Crystal', 439, 3, 2, 0),
    ('PD1181', 'Baby Feet Pendant — Blue Crystal', 439, 3, 3, 0),
    ('PD1190', 'Flying Dove Pendant', 439, 3, 0, 1),
    ('PD1200', 'Wings of Hope Pendant — Lavender', 439, 3, 1, 1),
    ('PD1201', 'Wings of Hope Pendant — Blue', 439, 3, 2, 1),
    ('PD1202', 'Wings of Hope Pendant — Pearl', 439, 3, 3, 1),
    ('PD1160', 'Butterfly Pendant — Gold', 539, 3, 0, 2),
    ('PD1290', 'Mother of Pearl Pendant', 539, 3, 1, 2),
    ('PD1501', 'Infinity Pendant — Silver', 439, 3, 2, 2),
    ('PD1531', 'Teardrop Crystal Pendant', 439, 3, 3, 2),
]
feat_pend = {'PD1201', 'PD1290', 'PD1001', 'PD1501'}
for sku, name, price, page, c, r in pend:
    img = save(tile(page, c, r, 62, 238), 'jewel-' + sku.lower(), 900)
    add(sku, name, [JEWEL, 'Pendants'], D_PENDANT, [img], price, featured=sku in feat_pend,
        short='Keepsake pendant with a sealed chamber for ashes or hair. Chain included.')

charms = [
    ('BD2000', 'Love Heart Charm', 330, 0, 0),
    ('BD2002', 'Spell Your Love Charm', 330, 1, 0),
    ('BD2003', 'Love Heart Crystal Charm', 388, 2, 0),
    ('BD2014', 'Entwined Hearts Charm', 330, 3, 0),
    ('BD2030', 'Angelic Star Charm — Silver', 330, 0, 1),
    ('BD2040', 'Bloom Charm', 330, 1, 1),
    ('BD2090', 'Wings of Hope Charm — Purple', 330, 2, 1),
    ('BD2091', 'Wings of Hope Charm — Blue', 330, 3, 1),
    ('BD2092', 'Wings of Hope Charm — Pearl', 330, 0, 2),
    ('BD2122', 'Mother of Pearl Charm', 388, 1, 2),
    ('BD2121', 'Tree of Life Charm', 388, 2, 2),
]
for sku, name, price, c, r in charms:
    img = save(tile(4, c, r, 70, 228), 'jewel-' + sku.lower(), 900)
    add(sku, name, [JEWEL, 'Bracelet Charms'], D_CHARM, [img], price, featured=sku == 'BD2121',
        short='Keepsake bracelet charm with a sealed chamber. Bracelet sold separately.')
img = save(tile(4, 3, 2, 70, 228), 'jewel-ac1001', 900)
add('AC1001', 'Snake-Chain Keepsake Bracelet', [JEWEL, 'Bracelet Charms'],
    '<p>Sterling-finish snake-chain bracelet with an extension chain, made to carry our keepsake charms.</p>',
    [img], 80, short='The bracelet for our keepsake charms.')

steel = [
    ('TDSSG', 'Stainless Steel Teardrop Pendant — Gold', 188, (285, 795, 415, 995)),
    ('HSSG', 'Stainless Steel Heart Pendant — Gold', 188, (1205, 505, 1355, 700)),
    ('LDSS', 'Stainless Steel Love Drop Pendant', 138, (1515, 655, 1645, 945)),
]
for sku, name, price, box in steel:
    img = save(spot(5, *box), 'jewel-' + sku.lower(), 900)
    add(sku, name, [JEWEL, 'Stainless Steel'], D_STEEL, [img], price,
        short='Stainless steel keepsake pendant with a screw-sealed chamber.')

for sku, name, f in [
    ('GB-TAN', "Gentlemen's Leather Keepsake Bracelet — Tan", 'IMG_3508.JPG'),
    ('GB-BRN', "Gentlemen's Leather Keepsake Bracelet — Brown", 'IMG_3509.JPG'),
    ('GB-BRZ', "Gentlemen's Leather Keepsake Bracelet — Black & Bronze", 'IMG_3510.JPG'),
    ('GB-SLV', "Gentlemen's Leather Keepsake Bracelet — Black & Silver", 'IMG_3511.JPG'),
]:
    add(sku, name, [JEWEL, 'For Gentlemen'], D_GENTS, [photo('Keepsake jewellery', f, 'gents-' + sku.lower())],
        short='Braided leather bracelet with a keepsake cylinder.')

# ── Marble & onyx urns ──────────────────────────────────────────────────────
URNS = 'Cremation Urns'
MO = 'Marble & Onyx Urns'
FT, BT, CC = 'Free Thinker', 'Buddhist & Taoist', 'Christian & Catholic'
FTS, BTS, CCS = 'Free thinker series', 'Buddhist and Taoism series', 'Christian & Catholic'

onyx = [
    # sku, name, price, stone, [(folder, file)], tags, featured
    ('GL4-107', 'Orange Onyx Urn', 680, 'orange onyx', [(FTS, 'Orange Onyx Urn_GL4-107 v watermark wo Price.jpg')], [FT], True),
    ('GLC-107', 'Orange Onyx Urn — Classic', 780, 'orange onyx', [(FTS, 'Orange Onyx Urn_GLC-107 v watermark wo Price.jpg')], [FT], False),
    ('MRG-113', 'White Marble Urn', 400, 'white marble', [(FTS, 'MRG113 wo Price.jpg')], [FT], False),
    ('OMRG-113', 'Sandstone Marble Urn', 380, 'marble', [(FTS, 'OMRG113 wo Price.jpg')], [FT], False),
    ('OR4', 'Jade Green Onyx Cylinder Urn', 680, 'jade green onyx', [(FTS, 'OR4 v watermark wo Price.jpg')], [FT], False),
    ('ORG-109', 'Jade Green Onyx Urn', 780, 'jade green onyx', [(FTS, 'ORG 109 v watermark wo Price.jpg')], [FT], True),
    ('WO4-107', 'White Onyx Urn', 680, 'white onyx', [(FTS, 'WO4-107 v watermark wo Price.jpg')], [FT], True),
    ('WOC-107', 'White Onyx Urn — Classic', 780, 'white onyx', [(FTS, 'WOC-107 v watermark wo Price.jpg')], [FT], False),
    ('WOC-GY', 'White Onyx Guan Yin Urn', 980, 'white onyx', [(BTS, 'WOC-GY wo Price.jpg')], [BT], True),
    ('WODG-GY', 'White Onyx Guan Yin Sutra Urn', 980, 'white onyx', [(BTS, 'WODG-GY wo Price.jpg')], [BT], False),
    # Price on request
    ('MRC-108', 'White Marble Urn — Gold Buddha', '', 'white marble', [(BTS, 'MRC-108 Gold Buddha wo Price.JPG'), (BTS, 'MRC-108 wo Price.jpg')], [BT], False),
    ('LOTUS-107', 'Lotus White Marble Urn', '', 'white marble', [(BTS, 'Lotus 107.JPG'), (BTS, 'Lotus_MRC 107_wo price.jpg'), (BTS, 'Lotus urn engraving sample.JPG')], [BT], False),
    ('LOTUS-102', 'Lotus White Marble Cylinder Urn', '', 'white marble', [(BTS, 'Lotus 102.JPG'), (BTS, 'Lotus_MRC 102 wo price.jpg')], [BT], False),
    ('SUW-107', 'Heart Sutra White Marble Urn', '', 'white marble', [(BTS, 'SUW-107 .JPG'), (BTS, 'SUW-107 (1).JPG'), (BTS, 'SUW-107 (5).JPG')], [BT], False),
    ('WMDZ-107', 'White Marble Di Zang Urn', '', 'white marble', [(BTS, 'WMDZ-107 .JPG')], [BT], False),
    ('ORGY-107', 'Jade Green Onyx Guan Yin Urn', '', 'jade green onyx', [(BTS, 'ORGY-107 (1).JPG'), (BTS, 'ORGY-107 (2).JPG')], [BT], False),
    ('ORDZ-107', 'Jade Green Onyx Di Zang Urn', '', 'jade green onyx', [(BTS, 'ORDZ-107 (1).JPG'), (BTS, 'ORDZ-107 (2).JPG')], [BT], False),
    ('ORDG-DZ', 'Jade Green Onyx Di Zang Sutra Urn', '', 'jade green onyx', [(BTS, 'ORDG-DZ (1).JPG'), (BTS, 'ORDG-DZ (2).JPG'), (BTS, 'ORDG-DZ (3).JPG')], [BT], False),
    ('OR4-168', 'Jade Green Onyx Sutra Urn', '', 'jade green onyx', [(BTS, 'OR4-168.JPG'), (BTS, 'OR4-168 (2).JPG'), (BTS, 'OR4-168 (3).JPG')], [BT], False),
    ('ODG-107', 'Jade Green Onyx Dome Urn', '', 'jade green onyx', [(BTS, 'ODG-107.JPG'), (BTS, 'ODG-107 (2).JPG')], [BT, FT], False),
    ('MRG-520-DM', 'Divine Mercy Marble Urn', '', 'white marble', [(CCS, 'MRG 520 Divine Mercy.JPG')], [CC], True),
    ('MRG-520-RS', 'Rosary Marble Urn', '', 'white marble', [(CCS, 'MRG 520 Rosary.JPG')], [CC], False),
    ('MRG-520-CR', 'Marble Urn with Cross Engraving', '', 'white marble', [(CCS, 'MRG 520 with cross engraving.JPG'), (CCS, 'MRG 520.JPG')], [CC], False),
    ('CRUCIFIX', 'Crucifix Marble Urn', '', 'white marble', [(CCS, 'IMG_0041.JPG')], [CC], False),
    ('GO-107', 'Honey Onyx Urn', '', 'honey onyx', [(CCS, 'GO-107.JPG')], [CC, FT], False),
    ('GO-109', 'Honey Onyx Urn — Rounded', '', 'honey onyx', [(CCS, 'GO-109.JPG')], [CC, FT], False),
    ('PO4-107', 'Pink Onyx Urn', '', 'pink onyx', [(CCS, 'PO4-107.JPG')], [CC, FT], False),
    ('POC-107', 'Pink Onyx Urn — Classic', '', 'pink onyx', [(CCS, 'POC-107.JPG')], [CC, FT], False),
    ('MR4', 'White Marble Cylinder Urn', '', 'white marble', [(CCS, 'MR4.JPG')], [CC, FT], False),
    ('MR5', 'Grey Marble Cylinder Urn', '', 'grey marble', [(CCS, 'MR5.JPG')], [CC, FT], False),
    ('MRC-102', 'White Marble Lidded Urn', '', 'white marble', [(CCS, 'MRC-102.JPG')], [CC, FT], False),
    ('MRC-107', 'White Marble Classic Urn', '', 'white marble', [(CCS, 'MRC-107.JPG')], [CC, FT], False),
    ('MRG-128', 'Remembrance Marble Urn', '', 'marble', [(CCS, 'MRG 128.JPG')], [CC, FT], False),
    ('FRDG', 'Furong Jade Urn', '', 'Furong jade', [(CCS, 'FRDG.JPG')], [CC, BT, FT], False),
    ('MF1', 'White Marble Block Urn', '', 'white marble', [(CCS, 'MF1.JPG'), (CCS, 'MF 1.JPG')], [CC, FT], False),
    ('ROSE', 'Rose Motif Marble Urn', '', 'white marble', [(CCS, 'IMG_0008.JPG'), (CCS, 'IMG_0010(1).JPG')], [CC, FT], False),
]
for sku, name, price, stone, files, tags, feat in onyx:
    imgs = [photo(fo, fi, 'urn-' + slug(sku) + ('' if i == 0 else f'-{i + 1}')) for i, (fo, fi) in enumerate(files)]
    add(sku, name, [URNS, MO], D_ONYX.format(stone=stone), imgs, price, tags, feat,
        short=f'Hand-carved natural {stone}. Engraving available.')

# ── Urn Verse collection (studio shots, Dec 2026) ──────────────────────────
UV = 'URN VERSE'
V_PS = ('Psalm 23 in English — “The Lord is my shepherd” — engraved in gold around the urn, with a cross set in '
        'sparkling crystals on the lid.')
V_PSC = ('Psalm 23 in Chinese engraved in gold around the urn, with a gold cross and lilies on the lid and a '
         'praying-child motif on the side.')
V_HS = ('The Heart Sutra engraved in gold around the urn, with a lotus panel on the side and the 卍 symbol set in '
        'sparkling crystals on the lid.')
D_VERSE = ('<p>From our <strong>Urn Verse</strong> collection. {verse}</p>'
           '<p>{stone_line} Names, dates and a portrait can be added; we send the artwork for your approval before '
           'engraving.</p>')
verse = [
    # sku, name, stone line, verse, tags, photos (first = hero), featured
    ('UV-WPS', 'Psalm 23 Urn — White Marble', 'Natural white marble, so no two urns are alike.', V_PS, [CC],
     ['DSC04485.JPG', 'DSC04486.JPG', 'DSC04487.JPG'], True),
    ('UV-WPC', 'Psalm 23 Chinese Urn — White Marble', 'Natural white marble, so no two urns are alike.', V_PSC, [CC],
     ['DSC04500.JPG', 'DSC04503.JPG', 'DSC04504.JPG'], False),
    ('UV-PPS', 'Psalm 23 Urn — Pink Onyx', 'Natural pink onyx, so no two urns are alike.', V_PS, [CC],
     ['DSC04529.JPG', 'DSC04530.JPG', 'DSC04532.JPG'], False),
    ('UV-PPC', 'Psalm 23 Chinese Urn — Pink Onyx', 'Natural pink onyx, so no two urns are alike.', V_PSC, [CC],
     ['DSC04508.JPG', 'DSC04510.JPG', 'DSC04511.JPG', 'DSC04514.JPG'], True),
    ('UV-PHS', 'Heart Sutra Urn — Pink Onyx', 'Natural pink onyx, so no two urns are alike.', V_HS, [BT],
     ['DSC04516.JPG', 'DSC04518.JPG', 'DSC04519.JPG', 'DSC04520.JPG'], False),
    ('UV-GPS', 'Psalm 23 Urn — Jade Green Onyx', 'Natural jade green onyx, so no two urns are alike.', V_PS, [CC],
     ['DSC04547.JPG', 'DSC04548.JPG', 'DSC04550.JPG'], False),
    ('UV-GPC', 'Psalm 23 Chinese Urn — Jade Green Onyx', 'Natural jade green onyx, so no two urns are alike.', V_PSC, [CC],
     ['DSC04534.JPG', 'DSC04542.JPG', 'DSC04545.JPG'], False),
    ('UV-GHS', 'Heart Sutra Urn — Jade Green Onyx', 'Natural jade green onyx, so no two urns are alike.', V_HS, [BT],
     ['DSC04552.JPG', 'DSC04555.JPG', 'DSC04556.JPG'], True),
    ('UV-BHS', 'Heart Sutra Urn — Black', 'Polished black stone with gold engraving.', V_HS, [BT],
     ['DSC04559.JPG', 'DSC04566.JPG', 'DSC04562.JPG', 'DSC04563.JPG'], True),
]
for sku, name, stone_line, v, tags, files, feat in verse:
    imgs = [soft_square(UV, f, 'uv-' + slug(sku) + ('' if i == 0 else f'-{i + 1}')) for i, f in enumerate(files)]
    add(sku, name, [URNS, MO], D_VERSE.format(verse=v, stone_line=stone_line), imgs, '', tags, feat,
        short='From the Urn Verse collection — engraved in gold. Engraving of names available.')
# The white Heart Sutra urn in the shoot is SUW-107: lead with the new studio shots.
suw = products[[p['sku'] for p in products].index('SUW-107')]
suw['images'] = [soft_square(UV, f, 'uv-suw-107' + ('' if i == 0 else f'-{i + 1}'))
                 for i, f in enumerate(['DSC04492.JPG', 'DSC04494.JPG', 'DSC04495.JPG', 'DSC04496.JPG'])] + suw['images']
suw['desc'] = D_VERSE.format(verse=V_HS, stone_line='Natural white marble, so no two urns are alike.')

# ── Italian designer urns ───────────────────────────────────────────────────
IT = 'Italian Designer Urns'
ITF = 'Italy Modern Urn Designs'
MUS = 'Modern Urn Series'
italy = [
    ('CLA-01', 'Classica Urn — Platinum White', [(ITF, 'Classica CLA 01.jpg')]),
    ('CLA-02', 'Classica Urn — Carrara Gold', [(ITF, 'Classica CLA 02.jpg')]),
    ('CLA-06', 'Classica Urn — Painted Leaves', [(ITF, 'Classica CLA 06.jpg')]),
    ('CLA-10', 'Classica Urn — Floral Gold', [(ITF, 'Classica CLA 10.jpg')]),
    ('MOO-01', 'Moon Urn — Platinum Line', [(ITF, 'Moon Moo01.jpg')]),
    ('MOO-02', 'Moon Urn — Arabesque', [(ITF, 'MOON MOO 02.jpg')]),
    ('MOO-03', 'Moon Urn — Gold Leaf', [(ITF, 'MOON MOO 03.jpg')]),
    ('MOO-07', 'Moon Urn — Beige Florals', [(ITF, 'MOON MOO 07.jpg')]),
    ('MOO-09', 'Moon Urn — Woven Clover', [(ITF, 'MOON MOO 09.jpg')]),
    ('MOO-11', 'Moon Urn — Rose Marble', [(ITF, 'MOON MOO 11.jpg')]),
    ('SFE-05', 'Sphere Urn — Gold Veins', [(ITF, 'Sphere Urn SFE 05.jpg')]),
    ('SFE-06', 'Sphere Urn — Pearl Lace', [(ITF, 'Sphere urn SFE 06.jpg')]),
    ('SFE-08', 'Sphere Urn — Blush Stone', [(ITF, 'Sphere urn SFE 08.jpg')]),
    ('SFE-13', 'Sphere Urn — Golden Wheat', [(ITF, 'Sphere Urn SFE 13.jpg')]),
    ('SFE-11', 'Forever Bloom Sphere Urn', [(ITF, 'SFE11.jpg'), (ITF, 'Forever Bloom SFE11.JPG')]),
    ('SFE-10', 'Botanica Sphere Urn — Orchid', [(MUS, 'PHOTO-2026-06-30-09-47-41(1).jpg')]),
    ('SG-605', 'Botanica Sphere Urn — Calla Lily', [(MUS, 'PHOTO-2026-06-30-09-47-41(2).jpg')]),
    ('SG-611', 'Botanica Sphere Urn — Lavender', [(MUS, 'PHOTO-2026-06-30-09-47-41(3).jpg')]),
    ('CA160', 'Bianco Teardrop Urn', [(ITF, 'CA160.JPG'), (MUS, 'CA160  (3).JPG')]),
    ('PRINCESS', 'Princess Rose Urn', [(MUS, 'Princess Urn.jpg'), (MUS, 'Princess Urn Display.jpg')]),
]
feat_it = {'SFE-10', 'MOO-03', 'CLA-06'}
for sku, name, files in italy:
    imgs = [photo(fo, fi, 'italy-' + slug(sku) + ('' if i == 0 else f'-{i + 1}')) for i, (fo, fi) in enumerate(files)]
    add(sku, name, [URNS, IT], D_ITALY, imgs, '', [FT], sku in feat_it, short='Hand-decorated Italian urn.')

# ── Contemporary urns ───────────────────────────────────────────────────────
CT = 'Contemporary Urns'
modern = [
    ('A1050', 'Tulip Urn — Saffron', 'A1050.JPG'), ('A1053', 'Tulip Urn — Rose', 'A1053.JPG'),
    ('A1055', 'Tulip Urn — Pearl White', 'A1055.JPG'), ('A1150', 'Football Urn — Classic', 'A1150.JPG'),
    ('A1151', 'Football Urn — Silver', 'A1151.JPG'), ('A1152', 'Football Urn — Gold', 'A1152.JPG'),
    ('A218', 'Polished Silver Urn', 'A218.JPG'), ('A270', 'Flying Doves Urn — Midnight', 'A270.JPG'),
    ('A271', 'Blue Blossom Urn with Crystal', 'A271.JPG'), ('A281', 'Pink Blossom Birds Urn', 'A281.JPG'),
    ('A297', 'Pearl White Urn', 'A297.JPG'), ('A298', 'Lavender Urn', 'A298.JPG'),
    ('A523', 'Midnight Urn with Crystal', 'A523.JPG'), ('A542', 'Silver Leaf Urn — Midnight', 'A542.JPG'),
    ('A550', 'Lovebird Urn — Silver', 'A550.JPG'), ('A551', 'Lovebird Urn — Gold', 'A551.JPG'),
    ('A560', 'Soulbird Urn — Hammered Silver', 'A560.JPG'), ('A561', 'Soulbird Urn — Midnight', 'A561.JPG'),
    ('A572', 'Flying Doves Urn — Blue', 'A572.JPG'), ('A581', 'Teardrop Urn — Gold Leaf', 'A581.JPG'),
    ('A582', 'Teardrop Urn — Silver Leaf', 'A582.JPG'), ('M230-A', 'Mother of Pearl Urn', 'M230-A.JPG'),
    ('M522-A', 'Simplicity Pearl Urn', 'M522-A (2).JPG'), ('A-LEAF-T', 'Gold Leaf Urn — Teal', 'IMG_0086.JPG'),
]
feat_m = {'A270', 'A1055', 'A581', 'M230-A'}
for sku, name, f in modern:
    imgs = [photo(MUS, f, 'modern-' + slug(sku))]
    if sku == 'M230-A':
        imgs.append(photo(MUS, 'M230-A (2).JPG', 'modern-m230-a-2'))
    if sku == 'M522-A':
        imgs.append(photo(MUS, 'M522-A.JPG', 'modern-m522-a-2'))
    add(sku, name, [URNS, CT], D_MODERN, imgs, '', [FT], sku in feat_m, short='Contemporary full-size cremation urn.')

# ── Keepsake urns ───────────────────────────────────────────────────────────
KU = 'Keepsake Urns'
KUF = 'Keepsake urns collection'
keep = [
    ('K-0017', 'Blue Blossom Keepsake Egg', 'IMG_0017.JPG', D_KEEP), ('K-0019', 'Crimson Heart Keepsake', 'IMG_0019.JPG', D_KEEP),
    ('K-0020', 'Blue Blossom Heart Keepsake', 'IMG_0020.JPG', D_KEEP), ('K-0021', 'Flying Doves Heart Keepsake', 'IMG_0021.JPG', D_KEEP),
    ('K-0026', 'Silver Star Keepsake', 'IMG_0026.JPG', D_KEEP), ('K-0031', 'Rainbow Heart Keepsake', 'IMG_0031.JPG', D_KEEP),
    ('K-0032', 'Pastel Rainbow Heart Keepsake', 'IMG_0032.JPG', D_KEEP), ('K-0033', 'Blush Heart Keepsake', 'IMG_0033.JPG', D_KEEP),
    ('K-0034', 'Sky Heart Keepsake', 'IMG_0034.JPG', D_KEEP), ('K-0040', 'Gold Heart Keepsake', 'IMG_0040.JPG', D_KEEP),
    ('K-0041', 'Silver Heart Keepsake', 'IMG_0041.JPG', D_KEEP), ('K-0038', 'Silver Cross Keepsake', 'IMG_0038.JPG', D_KEEP),
    ('K-0039', 'Gold Cross Keepsake', 'IMG_0039.JPG', D_KEEP), ('K-3538', 'Golden Butterfly Keepsake', 'IMG_3538.JPG', D_KEEP),
    ('K-0027', 'Lavender Butterfly Keepsake', 'IMG_0027.JPG', D_KEEP), ('K-0028', 'Blue Butterfly Keepsake', 'IMG_0028.JPG', D_KEEP),
    ('K-0030', 'Pearl Butterfly Keepsake', 'IMG_0030.JPG', D_KEEP), ('K-0025', 'Soulbird Keepsake', 'IMG_0025.JPG', D_KEEP),
    ('K-0023', 'Lovebird Keepsake — Bronze', 'IMG_0023.JPG', D_KEEP), ('K-3540', 'Rose & Slate Heart Keepsake', 'IMG_3540.JPG', D_KEEP),
    ('K-3541', 'Olive & Gold Heart Keepsake', 'IMG_3541.JPG', D_KEEP), ('K-2999', 'Rose Teardrop Keepsake', 'IMG_2999.JPG', D_KEEP),
    ('K-3543', 'Sage Teardrop Keepsake', 'IMG_3543.JPG', D_KEEP), ('K-3544', 'Terracotta Teardrop Keepsake', 'IMG_3544.JPG', D_KEEP),
    ('K-3399', 'Tulip Keepsake — Coral', 'IMG_3399.JPG', D_KEEP), ('K-3400', 'Tulip Keepsake — White', 'IMG_3400.JPG', D_KEEP),
    ('K-3401', 'Tulip Keepsake — Plum', 'IMG_3401.JPG', D_KEEP), ('K-3402', 'Tulip Keepsake — Rose', 'IMG_3402.JPG', D_KEEP),
    ('K-0010', 'Pearl Shell Keepsake', 'IMG_0010.JPG', D_KEEP), ('K-0015', 'Mother of Pearl Keepsake', 'IMG_0015.JPG', D_KEEP),
    ('K-0018', 'Midnight Keepsake with Crystal', 'IMG_0018.JPG', D_KEEP), ('K-7180', 'Pearl White Keepsake', 'IMG_7180.JPG', D_KEEP),
    ('K-0036', 'Tealight Keepsake — Blush', 'IMG_0036.JPG', D_TEALIGHT), ('K-0037', 'Tealight Keepsake — Sky', 'IMG_0037(1).JPG', D_TEALIGHT),
    ('K-0044', 'Tealight Keepsake — Mother of Pearl', 'IMG_0044.JPG', D_TEALIGHT), ('K-0045', 'Tealight Keepsake — Blossom Birds', 'IMG_0045.JPG', D_TEALIGHT),
    ('K-0046', 'Tealight Keepsake — Blue Blossom', 'IMG_0046.JPG', D_TEALIGHT),
]
feat_k = {'K-0021', 'K-3538', 'K-0044'}
for sku, name, f, d in keep:
    add(sku, name, [KU], d, [photo(KUF, f, 'keep-' + slug(sku))], '', [], sku in feat_k, short='Keepsake urn for a portion of ashes.')

# ── Plaques & services ──────────────────────────────────────────────────────
PL = 'Memorial Plaques'
plq = [photo('Italian memorial plaques', f, f'plaque-{i + 1}') for i, f in enumerate([
    'PHOTO-2024-09-28-11-06-21(3).jpg', 'PHOTO-2024-09-28-11-06-21(1).jpg', 'PHOTO-2024-09-28-11-06-21(2).jpg',
    'PHOTO-2024-09-28-11-06-21(4).jpg', 'PHOTO-2024-09-28-11-06-21(5).jpg', 'PHOTO-2024-09-28-11-06-21.jpg'])]
add('IMP', 'Italian Porcelain Memorial Plaque', [PL],
    '<p>A fully customised memorial plaque, fired onto porcelain in Italy. Choose a simple, elegant layout with one '
    'portrait, a verse and one of our Italian background designs — or a life-story design that brings together '
    'photographs, favourite quotes, scripture and tributes from family.</p>'
    '<p>Suitable for government columbaria, churches and the home. Our designers prepare the artwork from a short '
    'questionnaire and your photographs, and send a proof for approval before production.</p>'
    '<p><em>High-temperature firing means colours in the finished plaque can differ slightly from the on-screen artwork.</em></p>',
    plq, '', [], True, short='Custom porcelain photo plaque made in Italy, designed from your photographs.')

MF = 'Marble Material finishes'
STONES = ('Carrara, Bianco P, Pink Rosa, Thasso White, Royal Rosa Tea, Zhang Pu Green, Solid Black Granite, '
          'Red Granite, Blue Pearl Granite and Gold Star Granite')
add('MP', 'Columbarium Marble Plaque', [PL],
    '<p>Marble plaques for columbarium niches, made to the specifications of each columbarium in Singapore. '
    'Includes engraved names in English and Chinese, dates, religious symbols and a porcelain photo.</p>'
    f'<p><strong>Choose your stone:</strong> {STONES}. Lettering can be engraved in black, silver, gold or colour.</p>'
    '<p>Tell us the columbarium and niche, and we will advise on size, layout and installation. Stone samples can be '
    'seen at our showroom.</p>',
    [photo(MF, 'DSC04351.JPG', 'plaque-stones-1'),
     save(padded(Image.open(find('Plaque & urn brochure', 'page2-materials.jpg')).convert('RGB'), (22, 20, 21)), 'plaque-stones-chart', 1600),
     photo(MF, 'DSC04348.JPG', 'plaque-stones-2'), photo(MF, 'DSC04369.JPG', 'plaque-stones-3'),
     photo(MF, 'DSC04346.JPG', 'plaque-stones-4'),
     photo('Italian memorial plaques', 'PHOTO-2024-09-28-11-06-21(2).jpg', 'plaque-marble')], '', [], False,
    short='Engraved marble or granite niche plaque with porcelain photo — ten stones to choose from.')

SV = 'Memorial Services'
ias = [photo('Inland Ash Scattering', f, k) for f, k in [
    ('IAS pic.jpg', 'ias-1'), ('7.jpg', 'ias-2'), ('6.jpg', 'ias-3'), ('Inland ashes being transferred.jpg', 'ias-4'), ('9.jpg', 'ias-5')]]
add('IAS', 'Inland Ash Scattering', [SV],
    '<p>A complete, unhurried inland ash scattering package at the Garden of Peace (Choa Chu Kang) or the Garden of Serenity (Mandai). The NEA scattering fee '
    'is included.</p><ul>'
    '<li>A service staff meets your family at the funeral wake to make the inland scattering application.</li>'
    '<li>We collect the cremated remains and have them pulverised on your behalf, so your family does not need to wait '
    'at the Mandai ash collection centre (the process takes about 30–45 minutes).</li>'
    '<li>The ashes are transferred into the canister for scattering.</li>'
    '<li>If the scattering appointment is not on the same day, we store the canister for you at no charge.</li>'
    '<li>We transport the canister to the Garden of Peace or the Garden of Serenity.</li>'
    '<li>Our staff meet your family there and guide you through the scattering.</li></ul>'
    '<p>Memories Of Life is an authorised NEA contractor for columbarium and burial services.</p>',
    ias, 680, [], True, short='Full-service package incl. NEA scattering fee, ash collection, storage and on-site guidance.')

# ── Plaque & urn brochure crops (dev/data/brochure-plaque-NN.jpg: pdftoppm -r 300, pages 7 and 29–37) ──
def bcrop(page, box, pad=None):
    """Crop a brochure page by fractional box; pad=None centre-crops to square, else pads with that colour."""
    im = Image.open(os.path.join(OUT, f'brochure-plaque-{page:02d}.jpg')).convert('RGB')
    w, h = im.size
    c = im.crop((int(w * box[0]), int(h * box[1]), int(w * box[2]), int(h * box[3])))
    return padded(c, pad) if pad else c


POL = 'Polistampa Italy'
italy = [save(bcrop(31, (0, 0, 1, 1), PANEL), 'italy-pura'),
         save(bcrop(30, (0, 0, 1, 1), PANEL), 'italy-shapes'),
         save(bcrop(32, (0, 0, 1, 1), PANEL), 'italy-templates')] + [
    save(padded(Image.open(find(POL, f)).convert('RGB'), PANEL), k) for f, k in [
        ('design-lopez.jpg', 'italy-design-1'), ('design-susie.jpg', 'italy-design-2'), ('design-toh.jpg', 'italy-design-3')]]
products[[p['sku'] for p in products].index('IMP')]['images'] += italy

add('PURA', 'PURA Ultra-Thin Photoceramic', [PL],
    '<p>PURA is a photoceramic made of pure porcelain only 1&nbsp;mm thick, with high-quality photo rendering.</p>'
    '<p>It is applied directly to marble or granite, with no recess cut into the stone and no frame needed, and becomes '
    'a single body with the stone. It is suitable for ground application and does not fear trampling or the passage '
    'of machinery.</p>'
    '<p>Available in oval, rectangular, heart and other shapes. Send us your photograph and we will prepare a proof '
    'for your approval.</p>',
    [save(padded(Image.open(find(POL, 'Pura Photo Ceramic.jpg')).convert('RGB'), PANEL), 'pura-1'),
     save(padded(Image.open(find(POL, 'Pura.jpg')).convert('RGB'), PANEL), 'pura-2'), italy[1]],
    '', [], False, short='Pure porcelain photo, 1 mm thin — applied straight onto marble or granite.')

# Columbarium plaque samples by faith (brochure pp. 24–28; names and photos on them are samples).
PL_NOTE = ('<p>The plaques shown are samples. Choose from ten marble and granite stones, single or double plaques, '
           'and gold, silver or black lettering; we prepare the layout for your approval before engraving.</p>')
add('MP-BT', 'Buddhist & Taoist Columbarium Plaque', [PL],
    '<p>Traditional Chinese layout: the ancestral hometown at the top corners, the name and title in the centre, '
    'dates of birth and passing in both the Gregorian and lunar calendars, and a porcelain portrait.</p>' + PL_NOTE,
    [save(bcrop(24, (.365, .582, .567, .924), PANEL), 'plq-bt-1'), save(bcrop(24, (.584, .637, .970, .927), PANEL), 'plq-bt-2'),
     save(bcrop(25, (.400, .570, .573, .930), PANEL), 'plq-bt-3'), save(bcrop(25, (.575, .643, .967, .939), PANEL), 'plq-bt-4')],
    '', [BT], True, short='Traditional Chinese layout with hometown, lunar dates and porcelain portrait.')
add('MP-CC', 'Christian & Catholic Columbarium Plaque', [PL],
    '<p>A cross, “In Loving Memory Of”, names in English and Chinese, the dates of birth and of being called home, '
    'a favourite verse of scripture, and a porcelain portrait.</p>' + PL_NOTE,
    [save(bcrop(28, (.068, .419, .713, .825), PANEL), 'plq-cc-1'), save(bcrop(28, (.068, .480, .350, .830), PANEL), 'plq-cc-2'),
     save(bcrop(28, (.363, .419, .713, .800), PANEL), 'plq-cc-3')],
    '', [CC], True, short='Cross, scripture verse, English and Chinese names, porcelain portrait.')
add('MP-FT', 'Free Thinker Columbarium Plaque', [PL],
    '<p>A personal layout without religious symbols: names in English and Chinese, dates, a few words from the family, '
    'and a porcelain portrait — or a gentle motif, such as the moon and angel for a child.</p>' + PL_NOTE,
    [save(bcrop(26, (.481, .448, .927, .924), PANEL), 'plq-ft-1'), save(bcrop(27, (.525, .448, .970, .950), PANEL), 'plq-ft-2')],
    '', [FT], True, short='Personal layout with names, dates, a message from the family and a portrait.')

# Commission plaques sit under both Memorial Plaques and Memorial Services.
add('OCP', 'Opening Ceremony Plaque', [SV, PL],
    '<p>We take on commission projects such as engraved opening ceremony plaques, in English and Chinese, with symbols '
    'and logos.</p><p>Tell us the wording, the size you have in mind and where the plaque will be mounted, and we will '
    'propose a stone, a layout and a timeline, with a proof for approval before engraving.</p>',
    [save(bcrop(35, (.337, .653, .663, 1.0), PANEL), 'ocp-1'), save(bcrop(35, (0, .123, .663, .647)), 'ocp-2')],
    '', [], False, short='Engraved plaques for openings and unveilings, in English and Chinese, with logos.')
add('CMP', 'Commemorative Plaque', [SV, PL],
    '<p>Engraved stone plaques to mark an anniversary, a dedication, a donation or a milestone — for temples, churches, '
    'associations, schools and companies. English and Chinese text, symbols and logos can all be engraved.</p>'
    '<p>Share your wording and where the plaque will be mounted, and we will propose a stone and layout.</p>',
    [save(bcrop(35, (0, .653, .336, 1.0), PANEL), 'cmp-1'), save(bcrop(35, (.665, .653, 1, 1.0), PANEL), 'cmp-2')],
    '', [], False, short='Engraved stone plaques for anniversaries, dedications and milestones.')

SERVICE_NOTE = '<p>Every family’s situation is different, so we quote after a short conversation. Call or WhatsApp us and we will explain the steps and costs.</p>'
add('EXH', 'Exhumation', [SV],
    '<p>Our team arranges the exhumation of a grave and guides your family through each step — from the first site '
    'visit to the final resting place of the remains, whether that is a columbarium niche, a scattering at sea or '
    'inland, or an urn kept at home.</p>' + SERVICE_NOTE,
    [save(bcrop(37, (.087, .145, .476, .468)), 'exh-1')], '', [], False,
    short='Grave exhumation, with guidance on every step afterwards.')
add('SEA', 'Sea Burial', [SV],
    '<p>Scattering of ashes at sea, at Singapore’s designated sea burial site. We help with the arrangements and '
    'transport, and guide your family through a simple, dignified farewell.</p>'
    '<p>A biodegradable urn can be used to return the ashes to the sea.</p>' + SERVICE_NOTE,
    [save(bcrop(37, (.087, .733, .476, .973)), 'sea-1')], '', [], False,
    short='Ashes returned to the sea at the designated site, with our team beside you.')
add('MNK', 'Monk Prayer Services', [SV],
    '<p>Prayer services led by monks for funerals, exhumations, niche placements, ash scatterings and days of '
    'remembrance. We arrange the prayers to suit your family’s traditions.</p>' + SERVICE_NOTE,
    [save(bcrop(37, (.5, .145, .915, .468)), 'mnk-1')], '', [], False,
    short='Monk-led prayers for funerals, placements and remembrance days.')
add('NIC', 'Removal of Niches', [SV],
    '<p>Removal of urns from columbarium niches, for example when moving to another columbarium, for a scattering '
    'at sea or inland, or to bring a loved one home. We handle the removal with care and can arrange the next '
    'resting place, a new plaque or a new urn.</p>' + SERVICE_NOTE,
    [save(bcrop(7, (.018, .504, .212, .803)), 'nic-1')], '', [], False, short='Careful removal of urns from columbarium niches, and what comes next.')

# Services in the client's order (menu_order follows list position).
SV_ORDER = ['EXH', 'SEA', 'IAS', 'OCP', 'CMP', 'MNK', 'NIC']
products = [p for p in products if p['sku'] not in SV_ORDER] + sorted(
    (p for p in products if p['sku'] in SV_ORDER), key=lambda p: SV_ORDER.index(p['sku']))

# Keepsake jewellery: the supplier's own product photos (loveurns.com, fetched into dev/data/img as lu-*.jpg)
# replace the low-res brochure crops wherever the SKU matches.
LU = os.path.join(OUT, 'loveurns.json')
if os.path.exists(LU):
    lu = json.load(open(LU))
    for p in products:
        if p['sku'] in lu:
            p['images'] = lu[p['sku']]['images']

with open(os.path.join(OUT, 'catalogue.json'), 'w') as fh:
    json.dump(products, fh, indent=1, ensure_ascii=False)

# ── Site imagery (hero, sections) ───────────────────────────────────────────
os.makedirs(SITE_IMG, exist_ok=True)
site = [
    (MUS, 'PHOTO-2026-06-30-09-47-41(1).jpg', 'hero-orchid'),
    (MUS, 'Princess Urn Display.jpg', 'scene-princess'),
    (MUS, 'PHOTO-2026-06-30-09-47-41(2).jpg', 'scene-calla'),
    (MUS, 'PHOTO-2026-06-30-09-47-41(3).jpg', 'scene-lavender'),
    ('Christian & Catholic', 'Onyx series.JPG', 'scene-onyx'),
    ('Keepsake jewellery', 'IMG_9572.JPG', 'scene-jewellery'),
    ('Keepsake Brochure', 'Tree Of Life 生命之树 （Inland scattering).jpg', 'scene-treeoflife'),
    ('GOS @ Mandai', '7.jpg', 'scene-garden'),
    ('Italian memorial plaques', 'PHOTO-2024-09-28-11-06-21(3).jpg', 'scene-plaque'),
    (BTS, 'Lotus urn engraving sample.JPG', 'scene-engraving'),
    ('Art Glass Jewellery Catalogue', 'Art Glass Colours.JPG', 'scene-artglass'),
]
# Trim the spec captions printed on the supplier photos.
CROP = {'hero-orchid': (0, 0, .8, .8), 'scene-calla': (.12, 0, .92, .8), 'scene-lavender': (.12, 0, .92, .8),
        'scene-artglass': (.08, .155, .92, .93)}
for fo, fi, key in site:
    im = ImageOps.exif_transpose(Image.open(find(fo, fi))).convert('RGB')
    if key in CROP:
        w, h = im.size
        x0, y0, x1, y1 = CROP[key]
        im = im.crop((int(w * x0), int(h * y0), int(w * x1), int(h * y1)))
    im.thumbnail((2000, 2000), Image.LANCZOS)
    im.save(os.path.join(SITE_IMG, key + '.jpg'), 'JPEG', quality=82, optimize=True, progressive=True)

# Images for the landing pages (Memorial Hub, IAS, Porcelain Photos).
def site_save(im, key, side=1600):
    im = ImageOps.exif_transpose(im).convert('RGB')
    im.thumbnail((side, side), Image.LANCZOS)
    im.save(os.path.join(SITE_IMG, key + '.jpg'), 'JPEG', quality=82, optimize=True, progressive=True)


for fi, key in [('5.jpg', 'ias-garden'), ('8.jpg', 'ias-stones'), ('6.jpg', 'ias-walk')]:
    site_save(Image.open(find('GOS @ Mandai', fi)), key)
for page, box, key in [(29, (.055, .175, .315, .635), 'pp-oval'), (29, (.680, .175, .935, .635), 'pp-rect'),
                       (30, (.040, .180, .385, .640), 'pp-heart'), (30, (.645, .180, .935, .690), 'pp-bohemia'),
                       (29, (.080, .705, .300, .915), 'pp-rim-oval'), (29, (.700, .705, .910, .915), 'pp-rim-rect')]:
    site_save(padded(bcrop(page, box), (247, 243, 236)), key, 1000)
# Tree of Life brochure: the top banner and the hand photo only (the lower panel prints prices).
tol = Image.open(os.path.join(SITE_IMG, 'scene-treeoflife.jpg')).convert('RGB')
w, h = tol.size
site_save(tol.crop((0, 0, w, int(h * .436))), 'tol-banner')
site_save(tol.crop((int(w * .68), int(h * .44), w, int(h * .772))), 'tol-hand')

print(len(products), 'products;', sum(1 for p in products if p['price']), 'priced')
