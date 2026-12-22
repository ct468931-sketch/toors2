"""Download artwork images from Wikimedia Commons into assets/img/<slug>.jpg.

Usage:  python setup/download_images.py [--width 1600] [--force]
All paintings are public domain; Commons file pages are recorded in the DB as the source.
"""
import argparse
import json
import pathlib
import time
import urllib.parse
import urllib.request

UA = "ArtGalleryLocal/1.0 (local study project; python-urllib)"
ROOT = pathlib.Path(__file__).resolve().parent.parent
DATA = ROOT / "data" / "artworks.json"
OUT = ROOT / "assets" / "img"
API = "https://commons.wikimedia.org/w/api.php"


def fetch(url, timeout=60):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    for attempt in range(5):
        try:
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.read()
        except urllib.error.HTTPError as e:
            if e.code == 429 and attempt < 4:
                wait = 10 * (attempt + 1)
                print(f"   429, waiting {wait}s")
                time.sleep(wait)
                continue
            raise


def thumb_url(title, width):
    q = urllib.parse.urlencode({
        "action": "query", "format": "json", "prop": "imageinfo",
        "iiprop": "url", "iiurlwidth": width, "titles": "File:" + title,
    })
    data = json.loads(fetch(f"{API}?{q}"))
    page = next(iter(data["query"]["pages"].values()))
    info = page.get("imageinfo")
    if not info:
        raise RuntimeError("file not found on Commons")
    return info[0].get("thumburl") or info[0]["url"]


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--width", type=int, default=1600)
    ap.add_argument("--force", action="store_true")
    args = ap.parse_args()

    OUT.mkdir(parents=True, exist_ok=True)
    works = json.loads(DATA.read_text(encoding="utf-8"))
    failed = []
    for w in works:
        dest = OUT / f"{w['slug']}.jpg"
        if dest.exists() and dest.stat().st_size > 10_000 and not args.force:
            print(f"skip  {dest.name}")
            continue
        try:
            url = thumb_url(w["image"], args.width)
            time.sleep(1.5)
            body = fetch(url, timeout=120)
            dest.write_bytes(body)
            print(f"ok    {dest.name}  {len(body) // 1024} KB")
        except Exception as e:  # keep going; report at the end
            print(f"FAIL  {w['slug']}: {e}")
            failed.append(w["slug"])
        time.sleep(3)
    if failed:
        print("\nFailed:", ", ".join(failed), "\nRe-run the script to retry.")
        raise SystemExit(1)
    print("\nAll images downloaded.")


if __name__ == "__main__":
    main()
