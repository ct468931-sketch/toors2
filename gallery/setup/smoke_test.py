"""End-to-end smoke test against the running site (default http://localhost/gallery).

Registers a throwaway user, logs in, toggles a favorite, hits search, and checks every page returns 200.
Usage: python setup/smoke_test.py [base_url]
"""
import http.cookiejar
import json
import re
import sys
import time
import urllib.parse
import urllib.request

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost/gallery").rstrip("/")
jar = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
fails = []


def req(path, data=None, headers=None):
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    r = urllib.request.Request(BASE + path, data=body, headers=headers or {})
    try:
        with opener.open(r, timeout=20) as res:
            return res.status, res.geturl(), res.read().decode("utf-8")
    except urllib.error.HTTPError as e:
        return e.code, e.geturl(), e.read().decode("utf-8", "replace")


def check(name, cond, extra=""):
    print(("PASS " if cond else "FAIL ") + name + (f"  ({extra})" if extra and not cond else ""))
    if not cond:
        fails.append(name)


def csrf_from(html):
    m = re.search(r'name="csrf-token" content="([0-9a-f]{64})"', html)
    return m.group(1) if m else ""


# Public pages
for p in ["/", "/schools.php", "/school.php?slug=impressionism", "/artists.php", "/artist.php?slug=monet",
          "/collection.php", "/artwork.php?slug=woman-with-a-parasol", "/search.php?q=%E8%8E%AB%E5%A5%88",
          "/login.php", "/register.php"]:
    s, _, html = req(p)
    check(f"GET {p} -> 200", s == 200 and 'id="page"' in html, f"status {s}")

s, _, html = req("/")
check("home shows Woman with a Parasol", "撑阳伞的女人" in html and "woman-with-a-parasol.jpg" in html)
s, _, _ = req("/artwork.php?slug=does-not-exist")
check("unknown artwork -> 404", s == 404, f"status {s}")
s, _, html = req("/artwork.php?slug=%27%20OR%201%3D1--")
check("SQL-ish slug -> 404", s == 404, f"status {s}")

# Search API
s, _, body = req("/api/search.php?q=" + urllib.parse.quote("莫奈"))
d = json.loads(body)
check("api search 莫奈 returns Monet works", d["ok"] and len(d["results"]) >= 3 and all("莫奈" in r["artist"] for r in d["results"][:3]))
s, _, body = req("/api/search.php?q=" + urllib.parse.quote("baroque"))
check("api search baroque (EN school name)", len(json.loads(body)["results"]) >= 4)
s, _, body = req("/api/search.php?q=%25")
check("api search '%' treated literally", json.loads(body)["results"] == [])
s, _, body = req("/api/search.php?q=" + urllib.parse.quote("卢浮宫"))
check("api search museum 卢浮宫", len(json.loads(body)["results"]) >= 2)

# Favorite without login
s, _, html = req("/")
token = csrf_from(html)
s, _, body = req("/api/favorite.php", {"artwork_id": 1}, {"X-CSRF-Token": token})
check("favorite while logged out -> 401", s == 401, f"status {s}")

# Register
user = "test_" + str(int(time.time()))[-7:]
pw = "Monet1875!"
s, _, html = req("/register.php")
token = csrf_from(html)
s, _, html = req("/register.php", {"csrf": "bad", "username": user, "email": user + "@example.com", "password": pw, "password2": pw})
check("register with bad CSRF rejected", "页面已过期" in html)
s, _, html = req("/register.php", {"csrf": token, "username": "ab", "email": "x", "password": "short", "password2": "nope"})
check("register validation errors shown", "3–20 位" in html and "有效的邮箱" in html and "两次输入" in html)
s, url, html = req("/register.php", {"csrf": token, "username": user, "email": user + "@example.com", "password": pw, "password2": pw})
check("register ok -> profile", url.endswith("/profile.php") and user in html, url)

s, _, body = req("/api/check.php?field=username&value=" + user)
check("check api: username now taken", json.loads(body)["available"] is False)

# Favorite toggle
s, _, html = req("/artwork.php?slug=starry-night")
token = csrf_from(html)
art_id = re.search(r'data-artwork="(\d+)"', html).group(1)
s, _, body = req("/api/favorite.php", {"artwork_id": art_id}, {"X-CSRF-Token": "x" * 64})
check("favorite with bad CSRF -> 403", s == 403, f"status {s}")
s, _, body = req("/api/favorite.php", {"artwork_id": art_id}, {"X-CSRF-Token": token})
check("favorite on", json.loads(body).get("favorited") is True, body)
s, _, html = req("/profile.php")
check("profile lists favorite", "星月夜" in html)
s, _, body = req("/api/favorite.php", {"artwork_id": art_id}, {"X-CSRF-Token": token})
check("favorite off", json.loads(body).get("favorited") is False, body)

# Comments
def capi(data, tok=None):
    s, _, body = req("/api/comments.php", data, {"X-CSRF-Token": tok or token})
    return s, json.loads(body)

s, _, body = req(f"/api/comments.php?artwork_id={art_id}")
d = json.loads(body)
check("comments list (GET) ok", s == 200 and d["ok"])
base_count = d["count"]
s, d = capi({"action": "create", "artwork_id": art_id, "body": "x"})
check("comment too short -> 422", s == 422, f"{s} {d}")
s, d = capi({"action": "create", "artwork_id": art_id, "body": "长" * 501})
check("comment too long -> 422", s == 422, f"{s} {d}")
s, d = capi({"action": "create", "artwork_id": art_id, "body": "星空像在燃烧"}, "y" * 64)
check("comment bad CSRF -> 403", s == 403, f"{s}")
xss = '<script>alert(1)</script> 漩涡般的星空 <img src=x onerror=alert(2)>'
s, d = capi({"action": "create", "artwork_id": art_id, "body": xss})
check("comment create ok", s == 200 and d.get("ok") and d["count"] == base_count + 1, f"{s} {d}")
check("comment HTML escaped", "<script>" not in d.get("html", "") and "&lt;script&gt;" in d.get("html", ""))
cid = re.search(r'data-id="(\d+)"', d.get("html", "")).group(1)
s, d = capi({"action": "create", "artwork_id": art_id, "body": "第二条评论，马上又发"})
check("comment cooldown -> 429", s == 429, f"{s} {d}")
s, _, html = req("/artwork.php?slug=starry-night")
check("artwork page renders comment + delete btn", "漩涡般的星空" in html and "comment-delete" in html and "<script>alert" not in html)
s, d = capi({"action": "like", "comment_id": cid})
check("comment like on", d.get("liked") is True and d.get("likes") == 1, f"{d}")
s, d = capi({"action": "like", "comment_id": cid})
check("comment like off", d.get("liked") is False and d.get("likes") == 0, f"{d}")
s, _, body = req(f"/api/comments.php?artwork_id={art_id}&sort=hot")
check("comments hot sort ok", json.loads(body)["ok"])

# second user can't delete first user's comment
jar_a = list(jar)
user_b = user + "b"
s, _, _ = req("/logout.php", {"csrf": token})
s, _, html = req("/register.php")
tb = csrf_from(html)
s, url, html = req("/register.php", {"csrf": tb, "username": user_b, "email": user_b + "@example.com", "password": pw, "password2": pw})
s, _, html = req("/artwork.php?slug=starry-night")
tb = csrf_from(html)
check("other user sees no delete btn", "漩涡般的星空" in html and "comment-delete" not in html)
s, d = capi({"action": "delete", "comment_id": cid}, tb)
check("other user delete -> 404", s == 404, f"{s} {d}")
s, d = capi({"action": "like", "comment_id": cid}, tb)
check("other user can like", d.get("likes") == 1, f"{d}")
s, _, _ = req("/logout.php", {"csrf": tb})

# back to user A to delete own comment
s, _, html = req("/login.php")
t2 = csrf_from(html)
s, url, html = req("/login.php", {"csrf": t2, "account": user, "password": pw})
s, _, html = req("/artwork.php?slug=starry-night")
token = csrf_from(html)
s, d = capi({"action": "delete", "comment_id": cid})
check("owner delete ok", s == 200 and d.get("ok") and d["count"] == base_count, f"{s} {d}")
s, _, body = req(f"/api/comments.php?artwork_id={art_id}")
check("comment gone after delete", "漩涡般的星空" not in json.loads(body)["html"])

# Logout then login
s, _, _ = req("/logout.php", {"csrf": token})
s, url, _ = req("/profile.php")
check("after logout, profile redirects to login", "/login.php" in url, url)
s, _, html = req("/login.php")
token = csrf_from(html)
s, _, html = req("/login.php", {"csrf": token, "account": user, "password": "wrongpass1"})
check("login wrong password rejected", "不正确" in html)
s, url, html = req("/login.php?next=" + urllib.parse.quote("//evil.example.com"), {"csrf": token, "account": user + "@example.com", "password": pw, "next": "//evil.example.com"})
check("login by email ok, open redirect blocked", url.startswith(BASE) and "evil" not in url, url)

print("\n%d failure(s)" % len(fails) if fails else "\nAll checks passed.")
print("test user:", user)
sys.exit(1 if fails else 0)
