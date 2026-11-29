# SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
# SPDX-License-Identifier: GPL-3.0-or-later
"""Sammelt prüfbare Fakten zu Moodle-Plugins.

Quellen: offizielle Plugin-API (download.moodle.org/api/1.3/pluglist.php), öffentliches
Quell-Repository (git clone --depth 1), Kerninventar Moodle 5.3.
Vorbereitung: pluglist.json von https://download.moodle.org/api/1.3/pluglist.php nach .cache/ laden.
Aufruf: python3 -I plugin_evidence.py mod_attendance block_xp ... > evidence.json
"""
import concurrent.futures as cf
import datetime as dt
import json
import os
import re
import subprocess
import sys
from pathlib import Path

CACHE = Path(os.environ.get("P2_CACHE", Path(__file__).resolve().parent.parent / ".cache"))
PLUGLIST = CACHE / "pluglist.json"
CLONES = CACHE / "clones"
CORE = CACHE / "core-plugins-5.3.txt"
CDN = re.compile(r"(fonts\.googleapis|fonts\.gstatic|cdnjs\.cloudflare|cdn\.jsdelivr|unpkg\.com|ajax\.googleapis|code\.jquery|google-analytics|googletagmanager|bootstrapcdn|use\.fontawesome|kit\.fontawesome|maxcdn)", re.I)
INLINE = re.compile(r"<script(?![^>]*\bsrc=)[^>]*>", re.I)

_pl = json.loads(PLUGLIST.read_text())
API_DATE = dt.datetime.fromtimestamp(_pl["timestamp"], dt.UTC).date().isoformat()
BY = {p["component"]: p for p in _pl["plugins"]}
CORESET = set(CORE.read_text().split()) if CORE.exists() else set()


def git_url(src):
    if not src:
        return None
    m = re.match(r"https?://(github\.com|gitlab\.com|codeberg\.org|bitbucket\.org)/([^/\s]+)/([^/\s#?]+)", src.strip())
    if not m:
        return None
    return f"https://{m[1]}/{m[2]}/{m[3].removesuffix('.git')}.git"


def scan(path):
    r = {"files_php": 0, "gpl_header_php": 0, "privacy_provider": None, "phpunit_tests": 0, "behat_features": 0,
         "thirdpartylibs": [], "cdn_refs": [], "inline_script_templates": 0, "license_file": None, "requires": None,
         "uses_atto": False, "github_actions_ci": False, "amd": (path / "amd").exists(), "last_commit": None}
    for lf in ("LICENSE", "LICENSE.txt", "LICENSE.md", "COPYING", "COPYING.txt"):
        if (path / lf).exists():
            txt = (path / lf).read_text(errors="ignore")[:3000]
            r["license_file"] = "GPL-3.0" if "GNU GENERAL PUBLIC LICENSE" in txt and "Version 3" in txt else txt.splitlines()[0][:80] if txt else lf
            break
    pp = path / "classes" / "privacy" / "provider.php"
    if pp.exists():
        t = pp.read_text(errors="ignore")
        impl = " ".join(re.findall(r"\bimplements\b([^{]*)\{", t))
        r["privacy_provider"] = "null_provider" if "null_provider" in impl else "metadata"
    else:
        r["privacy_provider"] = "fehlt"
    v = path / "version.php"
    if v.exists():
        m = re.search(r"->requires\s*=\s*([0-9.]+)", v.read_text(errors="ignore"))
        r["requires"] = m[1] if m else None
    tp = path / "thirdpartylibs.xml"
    if tp.exists():
        t = tp.read_text(errors="ignore")
        r["thirdpartylibs"] = [f"{a.strip()} ({b.strip()})" for a, b in re.findall(r"<name>(.*?)</name>.*?<license>(.*?)</license>", t, re.S)]
    r["github_actions_ci"] = (path / ".github" / "workflows").exists()
    for f in path.rglob("*"):
        if not f.is_file() or ".git" in f.parts or f.stat().st_size > 2_000_000:
            continue
        sfx = f.suffix
        own = not any(x in f.parts for x in ("vendor", "extlib", "thirdparty", "lib", "node_modules", "simplesamlphp"))
        if sfx == ".php" and own:
            r["files_php"] += 1
            head = f.read_text(errors="ignore")[:1500]
            if "GNU General Public License" in head or "GPL-3.0" in head or "gnu.org/copyleft/gpl" in head or "GPL v3" in head:
                r["gpl_header_php"] += 1
            if "/tests/" in str(f) and f.name.endswith("_test.php"):
                r["phpunit_tests"] += 1
            if "atto" in head.lower() and "editor_atto" in head:
                r["uses_atto"] = True
        elif sfx == ".feature":
            r["behat_features"] += 1
        if sfx in (".php", ".mustache", ".js", ".css", ".scss", ".html") and "/build/" not in str(f) and "vendor" not in f.parts:
            t = f.read_text(errors="ignore")
            for m in CDN.findall(t):
                if len(r["cdn_refs"]) < 8 and m.lower() not in r["cdn_refs"]:
                    r["cdn_refs"].append(m.lower())
            if sfx == ".mustache" and INLINE.search(t):
                r["inline_script_templates"] += 1
    try:
        r["last_commit"] = subprocess.run(["git", "-C", str(path), "log", "-1", "--format=%cI"], capture_output=True, text=True, timeout=20).stdout.strip() or None
    except Exception:
        pass
    return r


def evidence(comp):
    p = BY.get(comp)
    core_dir = None
    typ, _, nm = comp.partition("_")
    for cand in (f"mod/{nm}", f"blocks/{nm}", f"admin/tool/{nm}", f"course/format/{nm}", f"auth/{nm}", f"enrol/{nm}", f"report/{nm}", f"question/type/{nm}", f"local/{nm}", f"theme/{nm}", f"filter/{nm}"):
        if cand in CORESET and cand.split("/")[0].startswith({"mod": "mod", "block": "blocks", "tool": "admin", "format": "course", "auth": "auth", "enrol": "enrol", "report": "report", "qtype": "question", "local": "local", "theme": "theme", "filter": "filter"}.get(typ, "x")):
            core_dir = cand
    out = {"component": comp, "quelle_api": f"download.moodle.org/api/1.3/pluglist.php, Stand {API_DATE}", "im_kern_5_3": core_dir}
    if not p:
        out["im_verzeichnis"] = False
        return out
    rel = sorted({s["release"] for v in p["versions"] for s in v["supportedmoodles"]}, key=lambda r: [int(x) for x in r.split(".")])
    latest = max(p["versions"], key=lambda v: int(v["version"])) if p["versions"] else {}
    out.update({
        "im_verzeichnis": True, "name": p["name"], "kostenpflichtig": bool(p.get("isPaid")),
        "quelle": p.get("source"), "doku": p.get("doc"), "bugtracker": p.get("bugs"),
        "letztes_release": dt.datetime.fromtimestamp(p["timelastreleased"], dt.UTC).date().isoformat() if p.get("timelastreleased") else None,
        "letzte_version": latest.get("release"), "maturity": {50: "alpha", 100: "beta", 150: "RC", 200: "stable"}.get(latest.get("maturity"), latest.get("maturity")),
        "unterstuetzt": rel, "unterstuetzt_5x": [r for r in rel if r in ("5.0", "5.1", "5.2", "5.3")],
    })
    url = git_url(p.get("source"))
    if url and (core_dir or "github.com/moodle/moodle.git" in url):
        out["code"] = "Kernbestandteil, kein Klon"
        url = None
    if url:
        dest = CLONES / comp
        if not dest.exists():
            subprocess.run(["git", "clone", "-q", "--depth", "1", url, str(dest)], capture_output=True, timeout=180)
        if dest.exists():
            out["repo"] = url
            out["code"] = scan(dest)
        else:
            out["repo"] = url
            out["code"] = "Klon fehlgeschlagen"
    elif "code" not in out:
        out["code"] = "kein öffentliches Git-Repository angegeben"
    return out


if __name__ == "__main__":
    comps = [c for a in sys.argv[1:] for c in a.split(",") if c]
    CLONES.mkdir(parents=True, exist_ok=True)
    with cf.ThreadPoolExecutor(6) as ex:
        res = list(ex.map(evidence, comps))
    print(json.dumps(res, ensure_ascii=False, indent=1))
