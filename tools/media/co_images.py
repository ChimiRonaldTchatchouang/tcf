#!/usr/bin/env python3
"""Dessine les illustrations des questions 1 à 4 de la CO (SVG), puis les exporte en WebP.

Usage : python3 tools/media/co_images.py [--only s01-q01,s02-q03] [--sheet /tmp/planche.png]
Prérequis : pip install pillow ; Chromium de Playwright (node render.cjs).
Chaque scène suit la description de content/ (document.image.description) ; tout est dessiné ici.
"""

from __future__ import annotations

import argparse
import subprocess
import sys
import tempfile
from pathlib import Path

from scenes import SCENES

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "backend" / "public" / "media" / "images" / "co"


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--only", help="identifiants courts séparés par des virgules (s01-q01)")
    ap.add_argument("--sheet", help="planche contact PNG pour relecture")
    ap.add_argument("--no-webp", action="store_true")
    args = ap.parse_args()
    keys = args.only.split(",") if args.only else sorted(SCENES)
    from PIL import Image

    with tempfile.TemporaryDirectory() as tmp:
        svg_dir, png_dir = Path(tmp, "svg"), Path(tmp, "png")
        svg_dir.mkdir()
        png_dir.mkdir()
        for key in keys:
            (svg_dir / f"{key}.svg").write_text(SCENES[key]())
        subprocess.run(["node", str(Path(__file__).with_name("render.cjs")), str(svg_dir), str(png_dir)], check=True)
        if not args.no_webp:
            OUT.mkdir(parents=True, exist_ok=True)
            for key in keys:
                Image.open(png_dir / f"{key}.png").convert("RGB").save(OUT / f"tcf-co-{key}.webp", "WEBP", quality=82, method=6)
        if args.sheet:
            cols = 4
            rows = (len(keys) + cols - 1) // cols
            sheet = Image.new("RGB", (cols * 400, rows * 280), "white")
            for i, key in enumerate(keys):
                im = Image.open(png_dir / f"{key}.png").convert("RGB").resize((400, 280))
                sheet.paste(im, ((i % cols) * 400, (i // cols) * 280))
            sheet.save(args.sheet)
    print(f"{len(keys)} illustrations")
    return 0


if __name__ == "__main__":
    sys.exit(main())
