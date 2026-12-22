"""Search Wikimedia Commons for candidate file titles and show their pixel size.

Usage: python setup/find_images.py "query one" "query two" ...
"""
import sys
import time

from commons import image_info, search_files

if __name__ == "__main__":
    queries = []
    for a in sys.argv[1:]:
        if a.startswith("@"):  # @file: one query per line
            with open(a[1:], encoding="utf-8") as f:
                queries += [line.strip() for line in f if line.strip()]
        else:
            queries.append(a)
    for q in queries:
        print("##", q, flush=True)
        titles = search_files(q, limit=6)
        info = image_info(titles) if titles else {}
        for t in titles:
            i = info.get(t)
            dims = f"{i['width']}x{i['height']}" if i else "?"
            print(f"    {dims:>12}  {t}", flush=True)
        time.sleep(3)
