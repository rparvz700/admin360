"""Generate native .xlsx template for Asset master data collection.

Usage:
    python scripts/generate_asset_template.py
Output:
    storage/app/templates/asset_import_template.xlsx
"""

from pathlib import Path
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.utils import get_column_letter


OUTPUT_PATH = Path(__file__).resolve().parent.parent / "storage" / "app" / "templates" / "asset_import_template.xlsx"

REQUIRED_FILL = PatternFill("solid", fgColor="1F4E78")
OPTIONAL_FILL = PatternFill("solid", fgColor="2F75B5")
SECTION_FILL = PatternFill("solid", fgColor="D9E1F2")
EXAMPLE_FILL = PatternFill("solid", fgColor="F9FAFB")
HEADER_FONT = Font(name="Calibri", size=11, bold=True, color="FFFFFF")
TITLE_FONT = Font(name="Calibri", size=14, bold=True, color="1F4E78")
SECTION_FONT = Font(name="Calibri", size=11, bold=True, color="1F4E78")
THIN_BORDER = Border(
    left=Side(style="thin", color="D9D9D9"),
    right=Side(style="thin", color="D9D9D9"),
    top=Side(style="thin", color="D9D9D9"),
    bottom=Side(style="thin", color="D9D9D9"),
)


def style_headers(ws, headers):
    ws.row_dimensions[1].height = 30
    ws.freeze_panes = "A2"
    for idx, (name, required, width) in enumerate(headers, start=1):
        cell = ws.cell(row=1, column=idx, value=name)
        cell.font = HEADER_FONT
        cell.fill = REQUIRED_FILL if required else OPTIONAL_FILL
        cell.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
        cell.border = THIN_BORDER
        ws.column_dimensions[get_column_letter(idx)].width = width


def write_rows(ws, rows, start_row=2):
    for r_offset, row_data in enumerate(rows):
        row_num = start_row + r_offset
        ws.row_dimensions[row_num].height = 24
        for c_idx, val in enumerate(row_data, start=1):
            cell = ws.cell(row=row_num, column=c_idx, value=val)
            cell.fill = EXAMPLE_FILL
            cell.border = THIN_BORDER
            cell.alignment = Alignment(vertical="center", wrap_text=True)


def build_instructions_sheet(wb):
    ws = wb.active
    ws.title = "Instructions"
    ws.column_dimensions["A"].width = 28
    ws.column_dimensions["B"].width = 36
    ws.column_dimensions["C"].width = 65

    ws["A1"] = "Asset Master Import Template — Guide"
    ws["A1"].font = TITLE_FONT
    ws.row_dimensions[1].height = 28

    rows = [
        ("", "", ""),
        ("How to Fill This Workbook", "", ""),
        ("1. Assets Sheet", "One row per asset", "Dark blue = REQUIRED (asset_tag, asset_name, category_name, status). Light blue = OPTIONAL."),
        ("2. Asset Attributes Sheet", "Dynamic category attributes", "Optional. Link custom attributes to an asset using its exact asset_tag."),
        ("3. Parent-Child Assets", "Order parent rows first", "If an asset uses parent_asset_tag, ensure the parent appears above it (or already exists in DB)."),
        ("4. Example Data", "Sample rows included", "Replace or delete the 3 sample rows before importing."),
        ("", "", ""),
        ("Allowed Values & Formats", "Valid Values / Format", "Notes"),
        ("status", "active, inactive", "Required. Lowercase."),
        ("purchase_date / warranty_expiry", "YYYY-MM-DD", "Example: 2024-03-15."),
        ("site_code + floor_label", "Building code + Floor label", "Used together to resolve floor_id in properties_floors."),
    ]

    for r_idx, row in enumerate(rows, start=2):
        for c_idx, val in enumerate(row, start=1):
            cell = ws.cell(row=r_idx, column=c_idx, value=val)
            if row[0] in ("How to Fill This Workbook", "Allowed Values & Formats"):
                cell.font = SECTION_FONT
                cell.fill = SECTION_FILL


def build_assets_sheet(wb):
    ws = wb.create_sheet("Assets")
    headers = [
        ("asset_tag*", True, 18),
        ("asset_name*", True, 30),
        ("category_name*", True, 22),
        ("brand", False, 16),
        ("model", False, 18),
        ("serial_number", False, 20),
        ("purchase_date", False, 16),
        ("warranty_expiry", False, 16),
        ("site_code", False, 14),
        ("floor_label", False, 16),
        ("location_within_floor", False, 24),
        ("parent_asset_tag", False, 18),
        ("status*", True, 12),
        ("project_name", False, 24),
    ]
    style_headers(ws, headers)

    examples = [
        [
            "AST-AC-0001", "2 Ton Split Inverter AC - Server Room", "HVAC / Air Conditioner",
            "Gree", "GS-24LM", "SN-GR-9928172", "2024-03-15", "2027-03-15",
            "DHK-HQ", "3rd Floor", "Server Room", None, "active", "Head Office Operations",
        ],
        [
            "AST-GEN-0001", "150 kVA Diesel Generator", "Power & Generator",
            "Caterpillar", "DE150E0", "CAT-2023-4410", "2023-11-10", "2026-11-10",
            "DHK-HQ", "Ground Floor", "Generator Shed", None, "active", "Head Office Operations",
        ],
        [
            "AST-ATS-0001", "Automatic Transfer Switch (ATS) Panel", "Power & Generator",
            "ABB", "ATS-250A", "ABB-ATS-8821", "2023-11-10", "2025-11-10",
            "DHK-HQ", "Ground Floor", "Electrical Sub-Station", "AST-GEN-0001", "active", "Head Office Operations",
        ],
    ]
    write_rows(ws, examples)

    dv_status = DataValidation(type="list", formula1='"active,inactive"', allow_blank=False)
    ws.add_data_validation(dv_status)
    dv_status.add("M2:M1000")


def build_attributes_sheet(wb):
    ws = wb.create_sheet("Asset Attributes")
    headers = [
        ("asset_tag*", True, 20),
        ("attribute_name*", True, 28),
        ("value*", True, 30),
    ]
    style_headers(ws, headers)

    examples = [
        ["AST-AC-0001", "Cooling Capacity (BTU)", "24000"],
        ["AST-AC-0001", "Inverter Type", "1"],
        ["AST-GEN-0001", "Capacity (kVA)", "150"],
    ]
    write_rows(ws, examples)


def main():
    OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    wb = Workbook()
    build_instructions_sheet(wb)
    build_assets_sheet(wb)
    build_attributes_sheet(wb)
    wb.save(OUTPUT_PATH)
    print(f"Generated: {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
