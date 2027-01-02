#!/usr/bin/env python3
"""Builds the icons of the installed app (frontend/web/app-icon-*.png) from brick-mask.png.

    python3 tools/icons/app-icon.py dark      # live: white brick on dark
    python3 tools/icons/app-icon.py yellow    # alternative: the same with one yellow face

Android composes the splash screen from the icon and "background_color" in site.webmanifest,
so that colour must equal BACKGROUND, or a square shows around the brick. The margin keeps the
brick inside the circle that phones may cut the icon to.
"""
import sys
from pathlib import Path

from PIL import Image, ImageDraw

BACKGROUND = '#212529'
BRICK = '#fffdf2'
FACE = {'dark': None, 'yellow': '#FFD700'}
WIDTH = 0.66  # brick width / icon width
LEFT_FACE = ((20, 160), (259.5, 249), (259.5, 450), (20, 355))  # in brick-mask.png

ROOT = Path(__file__).resolve().parents[2]


def build(size, face):
    mask = Image.open(Path(__file__).with_name('brick-mask.png')).convert('L')
    box = mask.point(lambda v: 255 if v > 60 else 0).getbbox()
    brick = mask.crop(box)
    canvas = size * 4
    width = int(canvas * WIDTH)
    ratio = width / brick.width
    height = int(brick.height * ratio)
    colour = Image.new('RGB', (width, height), BRICK)
    if face:
        ImageDraw.Draw(colour).polygon([((x - box[0]) * ratio, (y - box[1]) * ratio) for x, y in LEFT_FACE], fill=face)
    icon = Image.new('RGB', (canvas, canvas), BACKGROUND)
    icon.paste(colour, ((canvas - width) // 2, (canvas - height) // 2), brick.resize((width, height), Image.LANCZOS))
    icon.resize((size, size), Image.LANCZOS).save(ROOT / f'frontend/web/app-icon-{size}.png', optimize=True)


if len(sys.argv) != 2 or sys.argv[1] not in FACE:
    sys.exit(__doc__)
for px in (192, 512):
    build(px, FACE[sys.argv[1]])
