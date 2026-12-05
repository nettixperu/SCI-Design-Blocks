#!/usr/bin/env python3
"""Ensure SCI auto-fit grids have a scoped WebKit compatibility rule."""

import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BLOCK = re.compile(r"<!--\s*wp:group\s+(\{.*?\})\s*-->", re.DOTALL)
SOURCES = [ROOT / "sci-design-blocks.php", *sorted((ROOT / "patterns").glob("*.html"))]
count = 0
for source in SOURCES:
    content = source.read_text(encoding="utf-8")
    for match in BLOCK.finditer(content):
        attrs = json.loads(match.group(1))
        layout = attrs.get("layout", {})
        if layout.get("type") != "grid":
            continue
        count += 1
        classes = attrs.get("className", "").split()
        if layout.get("autoFit") is not True or "sci-auto-fit-grid" not in classes:
            raise SystemExit(f"{source.relative_to(ROOT)}: Core auto-fit Grid must carry the scoped SCI compatibility class.")
        wrapper = re.match(r"\s*<div class=\"([^\"]*)\"", content[match.end() :])
        if not wrapper or "sci-auto-fit-grid" not in wrapper.group(1).split():
            raise SystemExit(f"{source.relative_to(ROOT)}: rendered Group wrapper must carry the SCI compatibility class.")
compatibility = (ROOT / "includes/grid-layout-compatibility.php").read_text(encoding="utf-8")
if "container-type:normal" not in compatibility or "sci-auto-fit-grid" not in compatibility:
    raise SystemExit("Scoped container-type override is missing.")
if "wp_add_inline_style" not in compatibility or "wp_enqueue_style" not in compatibility:
    raise SystemExit("The compatibility rule must reuse WordPress style enqueue APIs.")
if any(token in compatibility for token in ("is_singular(", "get_queried_object(", "post_content")):
    raise SystemExit("The compatibility rule must not depend on page content; synced patterns and templates must also work.")
for name in ("sci-service-cards.html", "sci-pricing-market-selector.html"):
    content = (ROOT / "patterns" / name).read_text(encoding="utf-8")
    if "sci-center-orphan-grid" not in content:
        raise SystemExit(f"{name}: tablet orphan-centering class is missing.")
if "sci-center-orphan-grid.is-layout-grid>:last-child:nth-child(odd)" not in compatibility:
    raise SystemExit("Tablet orphan-centering rule is missing or unscoped.")
if "@media (min-width:782px) and (max-width:900px)" not in compatibility:
    raise SystemExit("Tablet orphan-centering range is missing.")
if count != 10:
    raise SystemExit(f"Expected 10 SCI Core Grids; checked {count}.")
print(f"Safari grid workaround PASS: {count} SCI Core auto-fit grids use scoped containment override.")
