"""Rebuild the WordPress theme exported from hotpeppers.us at this commit."""
import hashlib
import json
import zipfile
from pathlib import Path

here = Path(__file__).resolve().parent
manifest = json.loads((here / "theme-files.json").read_text(encoding="utf-8"))
output = Path.cwd() / "hpr-theme-live.zip"
files = {}
for name, expected in manifest.items():
    source = here / "theme-overrides" / name
    if not source.is_file():
        source = here.parent / name
    data = source.read_bytes()
    if source.suffix.lower() in {".php", ".css", ".html", ".js", ".json", ".txt", ".md", ".svg", ".py"}:
        data = data.replace(b"\r\n", b"\n")
    if hashlib.sha256(data).hexdigest() != expected:
        raise SystemExit(f"Unexpected contents for {name}. Use the matching Git revision.")
    files[name] = data

with zipfile.ZipFile(output, "x", compression=zipfile.ZIP_DEFLATED) as archive:
    for name, data in files.items():
        archive.writestr("hpr-theme/" + name, data)
print(output)
