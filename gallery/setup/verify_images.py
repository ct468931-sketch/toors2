"""Check that every artwork's `image` exists on Commons and that its aspect ratio
matches the painting's `size` ("H × W cm"), which catches crops, details and framed photos.

Usage: python setup/verify_images.py data/artworks.json [data/parts/x.json ...]
Exit code 1 if anything is MISSING or the ratio differs by more than 12%.
"""
import json
import pathlib
import re
import sys

from commons import image_info

TOL = 0.12


def load_works(path):
    data = json.loads(pathlib.Path(path).read_text(encoding="utf-8"))
    return data if isinstance(data, list) else data.get("artworks", [])


def painting_ratio(size):
    """'100 × 81 cm' -> width/height = 0.81. Returns None if not parseable."""
    nums = re.findall(r"(\d+(?:\.\d+)?)", size.replace(",", ""))
    if "×" not in size and "x" not in size.lower() or len(nums) < 2:
        return None
    h, w = float(nums[0]), float(nums[1])
    return w / h if h else None


def main(paths):
    works = [w for p in paths for w in load_works(p)]
    info = image_info([w["image"] for w in works])
    bad = 0
    for w in works:
        i = info.get(w["image"])
        if not i:
            print(f"MISSING   {w['slug']}: {w['image']}")
            bad += 1
            continue
        img_r = i["width"] / i["height"]
        pr = painting_ratio(w.get("size", ""))
        if pr is None:
            print(f"OK?       {w['slug']}: {i['width']}x{i['height']} (size not parseable: {w.get('size')})")
            continue
        diff = abs(img_r - pr) / pr
        tag = "OK" if diff <= TOL else "RATIO"
        if tag != "OK":
            bad += 1
        print(f"{tag:<9} {w['slug']}: image {i['width']}x{i['height']} ratio {img_r:.2f} vs painting {pr:.2f} ({diff:.0%})")
    print(f"\n{len(works)} works, {bad} problem(s)")
    return 1 if bad else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:] or ["data/artworks.json"]))
