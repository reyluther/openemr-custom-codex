#!/usr/bin/env python3
"""Build the qsystem3 search catalog from pdftotext -bbox-layout XHTML."""

import json
import re
import sys
import xml.etree.ElementTree as ET

if len(sys.argv) != 3:
    raise SystemExit("Usage: build_annexb_catalog.py annex-b-bbox.html output.json")

namespace = {"x": "http://www.w3.org/1999/xhtml"}
root = ET.parse(sys.argv[1]).getroot()
procedures = []
code_pattern = re.compile(r"^(?=.*\d)[A-Z0-9]{4,8}\*{0,2}$")
rate_pattern = re.compile(r"^(?:\d[\d,]*\.\d{2}|-)$")

for page in root.findall(".//x:page", namespace):
    lines = []
    for line in page.findall(".//x:line", namespace):
        text = " ".join((word.text or "") for word in line.findall("x:word", namespace)).strip()
        if text:
            lines.append({"text": text, "x": float(line.attrib["xMin"]), "y": float(line.attrib["yMin"])})
    codes = [line for line in lines if 65 <= line["x"] < 110 and 68 < line["y"] < 790 and code_pattern.fullmatch(line["text"])]
    codes.sort(key=lambda line: line["y"])
    for index, code in enumerate(codes):
        lower = 68 if index == 0 else (codes[index - 1]["y"] + code["y"]) / 2
        upper = 790 if index + 1 == len(codes) else (code["y"] + codes[index + 1]["y"]) / 2
        description_lines = [line for line in lines if 110 <= line["x"] < 365 and lower < line["y"] < upper]
        description_lines.sort(key=lambda line: (line["y"], line["x"]))
        description = " ".join(line["text"] for line in description_lines)
        description = re.sub(r"\s+", " ", description).strip()
        description = re.sub(r"\s+Rates appicable.*$", "", description, flags=re.IGNORECASE)
        rates = [line["text"] for line in sorted(lines, key=lambda line: line["x"])
                 if line["x"] >= 365 and abs(line["y"] - code["y"]) < 1 and rate_pattern.fullmatch(line["text"])]
        if description and len(rates) == 3:
            procedures.append({
                "rvs_code": code["text"], "description": description,
                "case_rate": rates[0], "health_facility_fee": rates[1], "professional_fee": rates[2],
            })

if len(procedures) < 1500:
    raise RuntimeError(f"Too few Annex B records were parsed: {len(procedures)}")

payload = {
    "source": "AnnexB-ListofProcedureCaseRates.pdf",
    "temporary_second_case_rate_rule": "same_as_case_rate",
    "procedures": procedures,
}
with open(sys.argv[2], "w", encoding="utf-8") as output:
    json.dump(payload, output, ensure_ascii=False, indent=2)
    output.write("\n")
print(f"Wrote {len(procedures)} procedures.")
