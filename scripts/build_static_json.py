#!/usr/bin/env python3
"""
RP Beyond Limits — Generate static JSON data files
==================================================

Reads:   /home/z/my-project/upload/Global RP Directory.xlsx
Writes (into /home/z/my-project/download/rp-beyond-limits/assets/data/):
  - directory.json     — all 762 directory entries (lightweight fields)
  - trials.json        — all 275 clinical trials
  - trial_sites.json   — all 927 trial sites
  - trial_details.json — map of NCT -> [sites] for detail page
  - filters.json       — pre-aggregated countries/categories/regions with counts
  - stats.json         — overall stats for the homepage

These JSON files are used by the frontend as a **fallback** when the PHP API
returns `db_not_ready`. This means the directory works out-of-the-box on
Hostinger even before database setup is completed.

When the user imports the workbook via the CMS, the API takes over and serves
fresh data from MySQL — the frontend code is identical for both paths.

Run:
    python3 /home/z/my-project/scripts/build_static_json.py
"""
from __future__ import annotations

import json
import re
import hashlib
from datetime import datetime, date
from pathlib import Path
import openpyxl

UPLOAD_XLSX = Path("/home/z/my-project/upload/Global RP Directory.xlsx")
OUT_DIR = Path("/home/z/my-project/download/rp-beyond-limits/assets/data")
OUT_DIR.mkdir(parents=True, exist_ok=True)


def slugify(s: str, maxlen: int = 80) -> str:
    if not s:
        return ""
    s = re.sub(r"[^\w\s-]", "", s.lower(), flags=re.UNICODE)
    s = re.sub(r"[\s_-]+", "-", s).strip("-")
    return s[:maxlen]


def normalize_country(c: str) -> str:
    if not c:
        return ""
    aliases = {
        "usa": "United States",
        "u.s.a.": "United States",
        "uk": "United Kingdom",
        "u.k.": "United Kingdom",
        "great britain": "United Kingdom",
        "u.a.e.": "United Arab Emirates",
        "uae": "United Arab Emirates",
    }
    key = c.strip().lower()
    return aliases.get(key, c.strip())


def normalize_url(u: str) -> str:
    if not u:
        return ""
    u = u.strip()
    if u.startswith(("http://", "https://")):
        return u.rstrip("/")
    if u.startswith("//"):
        return "https:" + u.rstrip("/")
    if u and "." in u and " " not in u:
        return "https://" + u.rstrip("/")
    return u


def normalize_phone(p: str) -> str:
    if not p:
        return ""
    return re.sub(r"[^\d+]", "", str(p))


def normalize_email(e: str) -> str:
    if not e:
        return ""
    return e.strip().lower()


def load_workbook():
    print(f"[JSON] Loading workbook: {UPLOAD_XLSX}")
    wb = openpyxl.load_workbook(UPLOAD_XLSX, data_only=True)
    print(f"[JSON] Worksheets: {wb.sheetnames}")
    return wb


def sheet_to_dicts(ws):
    headers = []
    for cell in ws[1]:
        v = cell.value
        headers.append(str(v).strip() if v is not None else "")
    rows = []
    for row in ws.iter_rows(min_row=2, values_only=True):
        if all(v is None or (isinstance(v, str) and not v.strip()) for v in row):
            continue
        row_dict = {}
        for i, v in enumerate(row):
            h = headers[i] if i < len(headers) else f"col_{i}"
            row_dict[h] = v
        rows.append(row_dict)
    return headers, rows


# ---------------------------------------------------------- generate directory.json

def build_directory_json(wb):
    ws = wb["Directory"]
    headers, rows = sheet_to_dicts(ws)
    entries = []
    slug_seq = 0
    seen_ids = set()

    for row in rows:
        record_id = str(row.get("Record ID", "") or "").strip()
        if not record_id or record_id in seen_ids:
            continue
        seen_ids.add(record_id)

        org = str(row.get("Organization / provider", "") or "").strip()
        if not org:
            continue

        slug_seq += 1
        slug = slugify(org) + "-" + str(slug_seq)

        country = str(row.get("Country / territory", "") or "").strip()
        country_norm = normalize_country(country)
        city = str(row.get("City", "") or "").strip()
        state = str(row.get("State / province", "") or "").strip()
        region = str(row.get("Region", "") or "").strip()
        parent_org = str(row.get("Parent organization", "") or "").strip()
        branch = str(row.get("Branch / location", "") or "").strip()
        provider_group = str(row.get("Provider group", "") or "").strip()
        source_cat = str(row.get("Source category", "") or "").strip()
        provider_type = str(row.get("Provider type", "") or "").strip()
        maps_cat = str(row.get("Maps category", "") or "").strip()
        rp_rel = str(row.get("RP relevance", "") or "").strip()
        services = str(row.get("Services", "") or "").strip()
        pub_email = str(row.get("Public email", "") or "").strip()
        pub_phone = str(row.get("Public phone", "") or "").strip()
        pub_whatsapp = str(row.get("Public WhatsApp", "") or "").strip()
        pub_addr = str(row.get("Public address", "") or "").strip()
        postcode = str(row.get("Postcode", "") or "").strip()
        website = str(row.get("Website", "") or "").strip()
        appt_url = str(row.get("Appointment / contact page", "") or "").strip()
        maps_url = str(row.get("Google Maps URL", "") or "").strip()
        hours = str(row.get("Hours", "") or "").strip()
        access = str(row.get("Accessibility", "") or "").strip()
        service_area = str(row.get("Service area", "") or "").strip()
        profile_status = str(row.get("Profile status", "") or "").strip()
        rating_val = row.get("Rating", None)
        review_count = row.get("Review count", None)
        discovery_src = str(row.get("Discovery source", "") or "").strip()
        verification_src = str(row.get("Verification source", "") or "").strip()
        primary_src_url = str(row.get("Primary source URL", "") or "").strip()
        evidence_status = str(row.get("Evidence status", "") or "").strip()
        confidence = str(row.get("Confidence", "") or "").strip()
        checked_date = row.get("Checked date", None)
        evidence_notes = str(row.get("Evidence notes", "") or "").strip()
        dept_contacts = str(row.get("Department contacts", "") or "").strip()
        record_origin = str(row.get("Record origin", "") or "").strip()

        # Default publication_status: published unless explicitly marked otherwise
        pub_status = "published"
        if profile_status and profile_status.lower() in ("draft", "pending", "internal", "review"):
            pub_status = "draft"
        if record_origin and "internal" in record_origin.lower():
            pub_status = "draft"
        if not evidence_status:
            pub_status = "draft"

        # Only published entries are exposed via the public static JSON
        if pub_status != "published":
            continue

        # Convert checked_date
        if isinstance(checked_date, (datetime, date)):
            checked_date_str = checked_date.isoformat() if hasattr(checked_date, 'isoformat') else str(checked_date)
        else:
            checked_date_str = str(checked_date) if checked_date else ""

        # Normalize fields
        org_norm = re.sub(r"[\s\.,&/'\-]+", " ", org.lower()).strip()
        email_norm = normalize_email(pub_email)
        phone_norm = normalize_phone(pub_phone)
        website_norm = normalize_url(website)

        entries.append({
            "id": slug_seq,
            "record_id": record_id,
            "slug": slug,
            "region": region,
            "country": country,
            "country_normalized": country_norm,
            "state_province": state,
            "city": city,
            "parent_organization": parent_org,
            "branch_location": branch,
            "organization_name": org,
            "organization_name_normalized": org_norm,
            "provider_group": provider_group,
            "source_category": source_cat,
            "provider_type": provider_type,
            "maps_category": maps_cat,
            "rp_relevance": rp_rel,
            "services": services,
            "public_email": pub_email,
            "public_email_normalized": email_norm,
            "public_phone": pub_phone,
            "public_phone_normalized": phone_norm,
            "public_whatsapp": pub_whatsapp,
            "public_address": pub_addr,
            "postcode": postcode,
            "website": website_norm,
            "appointment_url": appt_url,
            "google_maps_url": maps_url,
            "hours": hours,
            "accessibility": access,
            "service_area": service_area,
            "profile_status": profile_status,
            "rating": rating_val,
            "review_count": review_count,
            "discovery_source": discovery_src,
            "verification_source": verification_src,
            "primary_source_url": primary_src_url,
            "evidence_status": evidence_status,
            "confidence": confidence,
            "checked_date": checked_date_str,
            "evidence_notes": evidence_notes,
            "department_contacts": dept_contacts,
            "record_origin": record_origin,
        })

    out_path = OUT_DIR / "directory.json"
    out_path.write_text(json.dumps({"items": entries, "total": len(entries)}, ensure_ascii=False))
    print(f"[JSON] Wrote {out_path} ({out_path.stat().st_size} bytes, {len(entries)} entries)")
    return entries


# ---------------------------------------------------------- generate trials.json

def build_trials_json(wb):
    ws = wb["Clinical Trials"]
    headers, rows = sheet_to_dicts(ws)
    trials = []
    for row in rows:
        nct_id = str(row.get("NCT ID", "") or "").strip()
        if not nct_id:
            continue
        # Build full detail
        trials.append({
            "nct_id": nct_id,
            "overall_status": str(row.get("Overall status", "") or "").strip(),
            "study_title": str(row.get("Study title", "") or "").strip(),
            "study_type": str(row.get("Study type", "") or "").strip(),
            "phase": str(row.get("Phase", "") or "").strip(),
            "lead_sponsor": str(row.get("Lead sponsor", "") or "").strip(),
            "conditions": str(row.get("Conditions", "") or "").strip(),
            "interventions": str(row.get("Interventions", "") or "").strip(),
            "central_contact": str(row.get("Central contact", "") or "").strip(),
            "public_email": str(row.get("Public email", "") or "").strip(),
            "public_phone": str(row.get("Public phone", "") or "").strip(),
            "minimum_age": str(row.get("Minimum age", "") or "").strip(),
            "maximum_age": str(row.get("Maximum age", "") or "").strip(),
            "sex": str(row.get("Sex", "") or "").strip(),
            "registry_update": (str(row.get("Registry update").isoformat()) if hasattr(row.get("Registry update"), 'isoformat') else str(row.get("Registry update", "") or "")).strip() if row.get("Registry update") else "",
            "registry_url": str(row.get("Registry URL", "") or "").strip(),
            "checked_date": (str(row.get("Checked date").isoformat()) if hasattr(row.get("Checked date"), 'isoformat') else str(row.get("Checked date", "") or "")).strip() if row.get("Checked date") else "",
            "eligibility_text": str(row.get("Eligibility text", "") or "").strip(),
        })

    out_path = OUT_DIR / "trials.json"
    out_path.write_text(json.dumps({"items": trials, "total": len(trials)}, ensure_ascii=False))
    print(f"[JSON] Wrote {out_path} ({out_path.stat().st_size} bytes, {len(trials)} trials)")
    return trials


# ---------------------------------------------------------- generate trial_sites.json

def build_trial_sites_json(wb):
    ws = wb["Trial Site Contacts"]
    headers, rows = sheet_to_dicts(ws)
    sites = []
    for row in rows:
        nct_id = str(row.get("NCT ID", "") or "").strip()
        if not nct_id:
            continue
        country = str(row.get("Country / territory", "") or "").strip()
        sites.append({
            "nct_id": nct_id,
            "region": str(row.get("Region", "") or "").strip(),
            "country": country,
            "country_normalized": normalize_country(country),
            "facility": str(row.get("Facility", "") or "").strip(),
            "city": str(row.get("City", "") or "").strip(),
            "state_province": str(row.get("State / province", "") or "").strip(),
            "postcode": str(row.get("Postcode", "") or "").strip(),
            "site_status": str(row.get("Site status", "") or "").strip(),
            "contact_name": str(row.get("Contact name", "") or "").strip(),
            "contact_email": str(row.get("Contact email", "") or "").strip(),
            "contact_phone": str(row.get("Contact phone", "") or "").strip(),
        })

    out_path = OUT_DIR / "trial_sites.json"
    out_path.write_text(json.dumps({"items": sites, "total": len(sites)}, ensure_ascii=False))
    print(f"[JSON] Wrote {out_path} ({out_path.stat().st_size} bytes, {len(sites)} sites)")

    # Also write trial_details.json — map of NCT -> [sites] for quick lookup
    by_nct = {}
    for s in sites:
        by_nct.setdefault(s["nct_id"], []).append(s)
    out_path2 = OUT_DIR / "trial_details.json"
    out_path2.write_text(json.dumps({"items": by_nct}, ensure_ascii=False))
    print(f"[JSON] Wrote {out_path2} ({out_path2.stat().st_size} bytes, {len(by_nct)} NCT IDs)")
    return sites


# ---------------------------------------------------------- generate filters.json

def build_filters_json(entries, trials, sites):
    # Country counts (from directory entries)
    country_counts = {}
    for e in entries:
        c = e["country"]
        if c:
            country_counts[c] = country_counts.get(c, 0) + 1

    # Category counts (from source_category)
    category_counts = {}
    for e in entries:
        c = e["source_category"]
        if c:
            category_counts[c] = category_counts.get(c, 0) + 1

    # Provider group counts
    provider_group_counts = {}
    for e in entries:
        c = e["provider_group"]
        if c:
            provider_group_counts[c] = provider_group_counts.get(c, 0) + 1

    # Provider type counts
    provider_type_counts = {}
    for e in entries:
        c = e["provider_type"]
        if c:
            provider_type_counts[c] = provider_type_counts.get(c, 0) + 1

    # Region counts
    region_counts = {}
    for e in entries:
        c = e["region"]
        if c:
            region_counts[c] = region_counts.get(c, 0) + 1

    # City counts (top 100)
    city_counts = {}
    for e in entries:
        c = e["city"]
        if c:
            city_counts[c] = city_counts.get(c, 0) + 1
    cities_sorted = sorted(
        [{"name": k, "n": v} for k, v in city_counts.items()],
        key=lambda x: -x["n"]
    )[:100]

    # Trial status counts
    trial_status_counts = {}
    for t in trials:
        s = t["overall_status"]
        if s:
            trial_status_counts[s] = trial_status_counts.get(s, 0) + 1

    filters = {
        "countries": sorted([{"name": k, "n": v} for k, v in country_counts.items()], key=lambda x: x["name"]),
        "categories": sorted([{"name": k, "n": v} for k, v in category_counts.items()], key=lambda x: x["name"]),
        "provider_groups": sorted([{"name": k, "n": v} for k, v in provider_group_counts.items()], key=lambda x: x["name"]),
        "provider_types": sorted([{"name": k, "n": v} for k, v in provider_type_counts.items()], key=lambda x: x["name"]),
        "regions": sorted([{"name": k, "n": v} for k, v in region_counts.items()], key=lambda x: x["name"]),
        "cities": cities_sorted,
        "trial_statuses": sorted([{"name": k, "n": v} for k, v in trial_status_counts.items()], key=lambda x: x["name"]),
    }

    out_path = OUT_DIR / "filters.json"
    out_path.write_text(json.dumps(filters, ensure_ascii=False))
    print(f"[JSON] Wrote {out_path} ({out_path.stat().st_size} bytes)")
    return filters


# ---------------------------------------------------------- generate stats.json

def build_stats_json(entries, trials, sites, filters):
    countries_with_records = len({e["country"] for e in entries if e["country"]})
    stats = {
        "directory_count": len(entries),
        "countries_count": countries_with_records,
        "clinical_trials_count": len(trials),
        "trial_sites_count": len(sites),
        "regions": [{"name": r["name"], "count": r["n"]} for r in filters["regions"]],
        "generated_at": datetime.now().isoformat(timespec="seconds"),
        "source": "Global RP Directory.xlsx",
    }
    out_path = OUT_DIR / "stats.json"
    out_path.write_text(json.dumps(stats, ensure_ascii=False, indent=2))
    print(f"[JSON] Wrote {out_path} ({out_path.stat().st_size} bytes)")
    return stats


# ---------------------------------------------------------- main

def main():
    wb = load_workbook()
    entries = build_directory_json(wb)
    trials = build_trials_json(wb)
    sites = build_trial_sites_json(wb)
    filters = build_filters_json(entries, trials, sites)
    stats = build_stats_json(entries, trials, sites, filters)
    print()
    print(f"[JSON] DONE. Generated {len(entries)} directory entries, "
          f"{len(trials)} trials, {len(sites)} trial sites")
    print(f"[JSON] Total output size: {sum(p.stat().st_size for p in OUT_DIR.glob('*.json'))} bytes")


if __name__ == "__main__":
    main()
