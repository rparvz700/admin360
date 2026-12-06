"""Generate native .xlsx template for backdated vehicle maintenance data collection.

Usage:
    python scripts/generate_maintenance_template.py
Output:
    storage/app/templates/backdated_maintenance_import_template.xlsx
"""

from pathlib import Path
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.utils import get_column_letter


OUTPUT_PATH = Path(__file__).resolve().parent.parent / "storage" / "app" / "templates" / "backdated_maintenance_import_template.xlsx"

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
    ws.column_dimensions["B"].width = 40
    ws.column_dimensions["C"].width = 65

    ws["A1"] = "Backdated Vehicle Maintenance Import Template — Guide"
    ws["A1"].font = TITLE_FONT
    ws.row_dimensions[1].height = 28

    rows = [
        ("", "", ""),
        ("How to Fill This Workbook", "", ""),
        ("1. Maintenances Sheet", "One row per maintenance visit", "Assign a unique maintenance_ref (e.g. MNT-001). Dark blue = REQUIRED, light blue = OPTIONAL."),
        ("2. Maintenance Parts Sheet", "One row per part used/replaced", "Link each part row to its parent visit using the exact same maintenance_ref. Omit if labor-only."),
        ("3. Example Data", "Sample rows included", "Replace or delete sample rows (MNT-001..MNT-003) before importing."),
        ("", "", ""),
        ("Allowed Enum Values", "Valid Values", "Notes"),
        ("maintenance_type", "routine, breakdown, accident, inspection", "Required. Lowercase."),
        ("status", "completed, scheduled, in_progress, cancelled", "Required. Use 'completed' for backdated records."),
        ("action_type (Parts)", "replace_brand_new, replace_recondition, repair, service, replace", "Optional (defaults to replace_brand_new)."),
        ("", "", ""),
        ("Date & Cost Rules", "Format", "Notes"),
        ("Datetime fields", "YYYY-MM-DD HH:MM", "Example: 2025-08-14 10:00. End datetimes must be after start_datetime."),
        ("Date-only fields", "YYYY-MM-DD", "Example: 2026-02-14."),
        ("Costs (BDT)", "Numeric (no currency symbol)", "part_cost is UNIT cost. parts_cost and total_service_cost are auto-calculated on import."),
    ]

    for r_idx, row in enumerate(rows, start=2):
        for c_idx, val in enumerate(row, start=1):
            cell = ws.cell(row=r_idx, column=c_idx, value=val)
            if row[0] in ("How to Fill This Workbook", "Allowed Enum Values", "Date & Cost Rules"):
                cell.font = SECTION_FONT
                cell.fill = SECTION_FILL


def build_maintenances_sheet(wb):
    ws = wb.create_sheet("Maintenances")
    headers = [
        ("maintenance_ref*", True, 16),
        ("vehicle_registration_no*", True, 22),
        ("vendor_code", True, 16),
        ("vendor_name*", True, 24),
        ("maintenance_type*", True, 18),
        ("status*", True, 14),
        ("start_datetime*", True, 20),
        ("estimated_end_datetime", False, 22),
        ("actual_end_datetime", False, 20),
        ("service_description*", True, 38),
        ("meter_reading_at_service", False, 22),
        ("labor_cost", False, 14),
        ("next_service_due_date", False, 20),
        ("next_service_due_km", False, 18),
        ("performed_by", False, 20),
        ("remarks", False, 28),
    ]
    style_headers(ws, headers)

    examples = [
        [
            "MNT-001", "DM-GHA-11-1234", "VEN-0001", "Rahim Motors Workshop",
            "routine", "completed", "2025-08-14 10:00", "2025-08-14 16:00", "2025-08-14 15:30",
            "50,000 KM periodic servicing, engine oil & filter change",
            50240, 2500, "2026-02-14", 55240, "Kamal Hossain", "Bill Ref: INV-2025-0814",
        ],
        [
            "MNT-002", "DM-CHA-13-5678", "VEN-0003", "Dhaka Auto Care",
            "breakdown", "completed", "2025-09-03 09:15", "2025-09-04 17:00", "2025-09-04 14:00",
            "Alternator failure on highway; replaced battery and alternator belt",
            84120, 3500, None, None, "Tariqul Islam", "Emergency roadside recovery included",
        ],
        [
            "MNT-003", "DM-GA-22-9012", "VEN-0001", "Rahim Motors Workshop",
            "inspection", "completed", "2025-10-11 11:00", "2025-10-11 13:00", "2025-10-11 12:45",
            "Pre-fitness annual suspension & brake inspection (labor only)",
            31500, 1200, "2026-10-11", None, "Kamal Hossain", "Passed all checks; no parts replaced",
        ],
    ]
    write_rows(ws, examples)

    dv_type = DataValidation(type="list", formula1='"routine,breakdown,accident,inspection"', allow_blank=False)
    dv_status = DataValidation(type="list", formula1='"completed,scheduled,in_progress,cancelled"', allow_blank=False)
    ws.add_data_validation(dv_type)
    ws.add_data_validation(dv_status)
    dv_type.add("E2:E500")
    dv_status.add("F2:F500")


def build_parts_sheet(wb):
    ws = wb.create_sheet("Maintenance Parts")
    headers = [
        ("maintenance_ref*", True, 16),
        ("part_code", True, 14),
        ("part_name*", True, 28),
        ("action_type", False, 22),
        ("quantity", False, 12),
        ("part_cost", False, 14),
        ("warranty_period_months", False, 22),
        ("next_replacement_due_date", False, 24),
        ("next_replacement_due_km", False, 22),
        ("remarks", False, 28),
    ]
    style_headers(ws, headers)

    examples = [
        ["MNT-001", "OIL-0001", "Engine Oil (5W-30 Synthetic)", "replace_brand_new", 4, 1150, 0, "2026-02-14", 55240, "4 Liters"],
        ["MNT-001", "ENG-0002", "Oil Filter", "replace_brand_new", 1, 650, 0, "2026-02-14", 55240, "OEM Genuine"],
        ["MNT-002", "BAT-0001", "12V Car Battery (65Ah)", "replace_brand_new", 1, 9500, 18, "2027-03-03", None, "18-month warranty card attached"],
        ["MNT-002", "ENG-0005", "Alternator Belt", "replace_brand_new", 1, 1400, 6, None, 124120, None],
    ]
    write_rows(ws, examples)

    dv_action = DataValidation(
        type="list",
        formula1='"replace_brand_new,replace_recondition,repair,service,replace"',
        allow_blank=True,
    )
    ws.add_data_validation(dv_action)
    dv_action.add("D2:D1000")


def main():
    OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    wb = Workbook()
    build_instructions_sheet(wb)
    build_maintenances_sheet(wb)
    build_parts_sheet(wb)
    wb.save(OUTPUT_PATH)
    print(f"Generated: {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
