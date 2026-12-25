#!/usr/bin/env python3
"""
Converts the events CSV from the AG (old website export) into an SQL file
that fills the `seminars` table (see db/init.sql).

Usage (from the project root):
    python3 db/import_events.py path/to/events.csv db/events_import.sql
    docker compose exec -T db mariadb -uapp -papp --default-character-set=utf8mb4 seminars < db/events_import.sql

Only the Python standard library is needed. The script can be run again:
the generated SQL first deletes the previously imported rows (legacy_id IS NOT NULL)
and then inserts them again. Seminars created by hand (legacy_id IS NULL) are not touched.

Decisions (see the report printed at the end):
  * The CSV is Windows-1252 encoded, separated by ';' and has multi-line fields.
  * 'Veranstaltungsart' is empty in the export, so the type is derived from the title:
      RMK / RMKS / Colloquium / Kolloquium -> Rhein-Main-Colloquium
      Oberseminar / OS                -> Oberseminar
      multi-day event, Workshop, School, Doktorandentreffen -> Workshop
      everything else (only a talk title) -> --default-type (default: Oberseminar)
  * HTML in 'Beschreibung' is turned into plain text (so nothing can be injected).
  * Speaker lines "Name, Institution, URL" become "Name (Institution)"; URLs are dropped.
  * City comes from the place (Darmstadt / Frankfurt / Mainz, otherwise Other).
  * Cancelled events ("Entfällt ...") are imported as hidden.
"""
import argparse
import csv
import html
import io
import re
import sys
from datetime import datetime, timedelta

DEFAULT_TYPE_HELP = "type for events that only have a talk title (default: Oberseminar)"


def clean_text(s):
    """Collapse whitespace, keep it on one line."""
    return re.sub(r"\s+", " ", s).strip()


def html_to_text(s):
    s = re.sub(r"(?i)<\s*br\s*/?\s*>", "\n", s)
    s = re.sub(r"(?i)</\s*(div|p|li|pre|h[1-6]|tr)\s*>", "\n", s)
    s = re.sub(r"(?i)<\s*li[^>]*>", "- ", s)
    s = re.sub(r"<[^>]+>", "", s)
    s = html.unescape(s).replace("\xa0", " ")
    lines = [re.sub(r"[ \t]+", " ", ln).strip() for ln in s.splitlines()]
    text = "\n".join(lines)
    text = re.sub(r"\n{3,}", "\n\n", text).strip()
    return text


def parse_speakers(raw):
    people = []
    for line in html_to_text(raw).splitlines():
        line = line.strip()
        if not line or line.lower() in ("tba", "tbd"):
            continue
        parts = [p.strip() for p in line.split(",")]
        parts = [p for p in parts if p and not re.match(r"https?://", p)]
        if not parts:
            continue
        name, inst = parts[0], ", ".join(parts[1:])
        people.append(f"{name} ({inst})" if inst else name)
    return "; ".join(people)


def parse_date_range(s):
    """'12.03.2020' -> (d, d); '16.-20.03.2026' / '28.03.-01.04.2022' -> (start, end)."""
    s = s.strip()
    m = re.fullmatch(r"(\d\d)\.(\d\d)\.(\d{4})", s)
    if m:
        d = datetime(int(m[3]), int(m[2]), int(m[1]))
        return d, d
    m = re.fullmatch(r"(\d\d)\.-(\d\d)\.(\d\d)\.(\d{4})", s)
    if m:
        y, mo = int(m[4]), int(m[3])
        return datetime(y, mo, int(m[1])), datetime(y, mo, int(m[2]))
    m = re.fullmatch(r"(\d\d)\.(\d\d)\.-(\d\d)\.(\d\d)\.(\d{4})", s)
    if m:
        y = int(m[5])
        return datetime(y, int(m[2]), int(m[1])), datetime(y, int(m[4]), int(m[3]))
    raise ValueError(f"unknown date format: {s!r}")


def parse_times(s):
    """'15:00-18:00 Uhr' -> ((15,0),(18,0)); '16:15 Uhr' -> ((16,15),None); otherwise (None,None)."""
    m = re.fullmatch(r"\s*(\d\d):(\d\d)(?:-(\d\d):(\d\d))?\s*Uhr\s*", s)
    if not m:
        return None, None
    start = (int(m[1]), int(m[2]))
    end = (int(m[3]), int(m[4])) if m[3] else None
    return start, end


def derive_city(ort):
    o = ort.lower()
    for city in ("darmstadt", "frankfurt", "mainz"):
        if city in o:
            return city.capitalize()
    if "wird noch bekannt" in o or not o.strip():
        return None
    return "Other"


def derive_location(ort, limit=200):
    s = re.sub(r"https?://\S+", "", ort)
    s = clean_text(s).strip(" ,")
    s = re.sub(r"(,\s*){2,}", ", ", s)
    if len(s) > limit:
        s = s[: limit - 1].rsplit(" ", 1)[0].rstrip(" ,") + "…"
    return s


def derive_type(title, multi_day, default_type):
    t = title.lower()
    if re.match(r"\s*rmks?\b", t) or "colloquium" in t or "kolloquium" in t:
        return "Rhein-Main-Colloquium", False
    if "oberseminar" in t or re.search(r"\bos\b", t):
        return "Oberseminar", False
    if multi_day or re.search(r"workshop|school|doktorandentreffen|tagung", t):
        return "Workshop", False
    return default_type, True


def q(v):
    """SQL literal for MariaDB."""
    if v is None:
        return "NULL"
    if isinstance(v, int):
        return str(v)
    s = str(v).replace("\\", "\\\\").replace("'", "''").replace("\x00", "")
    s = s.replace("\n", "\\n").replace("\r", "")
    return "'" + s + "'"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("csv_file")
    ap.add_argument("sql_file")
    ap.add_argument("--default-type", default="Oberseminar", help=DEFAULT_TYPE_HELP)
    args = ap.parse_args()

    raw = open(args.csv_file, "rb").read()
    try:
        text = raw.decode("utf-8")
    except UnicodeDecodeError:
        text = raw.decode("cp1252")
    rows = list(csv.reader(io.StringIO(text, newline=""), delimiter=";"))
    header = rows[0]
    records = [dict(zip(header, r)) for r in rows[1:] if any(c.strip() for c in r)]

    out, stats = [], {"default_type": 0, "no_time": 0, "hidden": 0, "no_speaker": 0, "trunc_title": 0}
    types = {}
    for r in records:
        start_d, end_d = parse_date_range(r["Datum"])
        multi_day = end_d != start_d
        st, en = parse_times(r["Zeit"])
        if st is None:
            stats["no_time"] += 1
        starts = start_d + timedelta(hours=(st or (0, 0))[0], minutes=(st or (0, 0))[1])
        ends = None
        if multi_day:
            e = en or (23, 59)
            ends = end_d + timedelta(hours=e[0], minutes=e[1])
        elif en:
            ends = start_d + timedelta(hours=en[0], minutes=en[1])
            if ends <= starts:
                ends = None

        title = clean_text(r["Titel"])
        if len(title) > 255:
            title = title[:254] + "…"
            stats["trunc_title"] += 1
        subtitle = clean_text(r["Untertitel"])[:255] or None
        speaker = parse_speakers(r["ReferentInnen"])
        if not speaker:
            stats["no_speaker"] += 1
        stype, used_default = derive_type(title, multi_day, args.default_type)
        stats["default_type"] += used_default
        types[stype] = types.get(stype, 0) + 1
        city = derive_city(r["Ort"])
        location = derive_location(r["Ort"]) or "To be announced"
        room = clean_text(r["Raum"])
        room = None if room in ("", "-") else room[:100]
        abstract = html_to_text(r["Beschreibung"]) or None
        hidden = 1 if re.search(r"entf[aä]llt", title, re.I) else 0
        stats["hidden"] += hidden
        out.append((int(r["Veranstaltungsnummer"]), stype, title, subtitle, speaker,
                    starts.strftime("%Y-%m-%d %H:%M:%S"),
                    ends.strftime("%Y-%m-%d %H:%M:%S") if ends else None,
                    city, location, room, abstract, hidden))

    cols = ("legacy_id, type, title, subtitle, speaker, starts_at, ends_at, "
            "city, location, room, abstract, hidden")
    with open(args.sql_file, "w", encoding="utf-8") as f:
        f.write("-- Generated by db/import_events.py from the AG's events CSV. Do not edit by hand.\n")
        f.write("SET NAMES utf8mb4;\n")
        f.write("DELETE FROM seminars WHERE legacy_id IS NOT NULL;\n")
        for i in range(0, len(out), 50):
            chunk = out[i:i + 50]
            f.write(f"INSERT INTO seminars ({cols}) VALUES\n")
            f.write(",\n".join("(" + ", ".join(q(v) for v in row) + ")" for row in chunk))
            f.write(";\n")

    print(f"{len(out)} events written to {args.sql_file}")
    print("types:", types)
    print(f"type guessed from default ({args.default_type}): {stats['default_type']}")
    print(f"no time given (set to 00:00): {stats['no_time']}")
    print(f"no speaker (empty text):      {stats['no_speaker']}")
    print(f"imported as hidden (cancelled): {stats['hidden']}")
    print(f"titles shortened to 255:      {stats['trunc_title']}")


if __name__ == "__main__":
    sys.exit(main())
