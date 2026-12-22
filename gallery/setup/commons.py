"""Shared helpers for talking to the Wikimedia Commons API (with 429/SSL retry)."""
import json
import ssl
import time
import urllib.error
import urllib.parse
import urllib.request

UA = "ArtGalleryLocal/1.0 (local study project; python-urllib)"
API = "https://commons.wikimedia.org/w/api.php"


def fetch(url, timeout=60, tries=6):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    for attempt in range(tries):
        try:
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.read()
        except urllib.error.HTTPError as e:
            if e.code in (429, 500, 502, 503, 504) and attempt < tries - 1:
                wait = 8 * (attempt + 1)
                print(f"   HTTP {e.code}, retry in {wait}s", flush=True)
                time.sleep(wait)
                continue
            raise
        except (urllib.error.URLError, ssl.SSLError, ConnectionError, TimeoutError) as e:
            if attempt < tries - 1:
                wait = 5 * (attempt + 1)
                print(f"   network error ({e}), retry in {wait}s", flush=True)
                time.sleep(wait)
                continue
            raise


def api(params):
    params = dict(params, format="json")
    return json.loads(fetch(API + "?" + urllib.parse.urlencode(params)))


def search_files(q, limit=5):
    data = api({"action": "query", "list": "search", "srnamespace": 6, "srlimit": limit, "srsearch": q})
    return [s["title"][len("File:"):] for s in data["query"]["search"]]


def image_info(titles, width=None, height=None):
    """Return {title: info|None} for up to 50 file titles (without the 'File:' prefix).

    info = {"width", "height", "url", "thumburl"}; follows Commons redirects/normalisation.
    """
    out = {}
    for i in range(0, len(titles), 50):
        chunk = titles[i:i + 50]
        params = {"action": "query", "prop": "imageinfo", "iiprop": "url|size",
                  "titles": "|".join("File:" + t for t in chunk), "redirects": 1}
        if width:
            params["iiurlwidth"] = width
        if height:
            params["iiurlheight"] = height
        data = api(params)
        q = data.get("query", {})
        alias = {}
        for n in q.get("normalized", []) + q.get("redirects", []):
            alias[n["to"]] = alias.get(n["from"], n["from"])
        for page in q.get("pages", {}).values():
            title = page["title"]
            orig = alias.get(title, title)
            orig = orig[len("File:"):] if orig.startswith("File:") else orig
            info = (page.get("imageinfo") or [None])[0]
            out[orig] = None if "missing" in page or not info else {
                "width": info.get("width"), "height": info.get("height"),
                "url": info.get("url"), "thumburl": info.get("thumburl"),
            }
        for t in chunk:
            out.setdefault(t, None)
        time.sleep(1)
    return out
