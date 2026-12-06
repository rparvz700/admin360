"""Generate native .xlsx template for Vendor master data collection.

Usage:
    python scripts/generate_vendor_template.py
Output:
    storage/app/templates/vendor_import_template.xlsx
"""

from pathlib import Path
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.utils import get_column_letter


OUTPUT_PATH = Path(__file__).resolve().parent.parent / "storage" / "app" / "templates" / "vendor_import_template.xlsx"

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
    ws.column_dimensions["A"].width = 24
    ws.column_dimensions["B"].width = 44
    ws.column_dimensions["C"].width = 65

    ws["A1"] = "Vendor Master Import Template — Guide"
    ws["A1"].font = TITLE_FONT
    ws.row_dimensions[1].height = 28

    rows = [
        ("", "", ""),
        ("How to Fill This Workbook", "", ""),
        ("1. Vendors Sheet", "One row per vendor", "Dark blue headers are REQUIRED (name, phone). Light blue headers are OPTIONAL."),
        ("2. vendor_code", "Leave blank to auto-generate", "System auto-generates VEN-0001, VEN-0002, etc. Provide only if migrating legacy codes."),
        ("3. categories", "Comma-separated category names", "Must match existing VendorCategory names (e.g. 'Vehicle Workshop, Parts Supplier')."),
        ("4. Example Data", "Sample rows included", "Replace or delete the 3 sample rows before importing."),
        ("", "", ""),
        ("Allowed Values", "Valid Options", "Notes"),
        ("services_offered", "oil_change, tyre_service, engine_repair, body_work, property_maintenance, electrical_work, cleaning_security, it_support", "Comma-separated keys from this list (optional)."),
        ("rating", "0.0 to 5.0", "Optional numeric rating."),
        ("is_active", "1, 0", "Defaults to 1 (Active) if left blank."),
    ]

    for r_idx, row in enumerate(rows, start=2):
        for c_idx, val in enumerate(row, start=1):
            cell = ws.cell(row=r_idx, column=c_idx, value=val)
            if row[0] in ("How to Fill This Workbook", "Allowed Values"):
                cell.font = SECTION_FONT
                cell.fill = SECTION_FILL


def build_vendors_sheet(wb):
    ws = wb.create_sheet("Vendors")
    headers = [
        ("vendor_code", False, 15),
        ("name*", True, 26),
        ("categories", False, 28),
        ("contact_person", False, 20),
        ("phone*", True, 16),
        ("email", False, 24),
        ("address", False, 32),
        ("bank_name", False, 20),
        ("bank_account_no", False, 20),
        ("routing_number", False, 16),
        ("tin_vat_no", False, 18),
        ("services_offered", False, 30),
        ("rating", False, 10),
        ("is_active", False, 12),
    ]
    style_headers(ws, headers)

    examples = [
        [
            "VEN-0001", "Rahim Motors Workshop", "Vehicle Workshop, Parts Supplier",
            "Md. Karim Hossain", "01712345678", "accounts@rahimmotors.com",
            "24 Tejgaon Industrial Area, Dhaka 1208", "Dutch-Bangla Bank",
            "1201100045821", "090271234", "123456789012",
            "oil_change, engine_repair, tyre_service", 4.5, 1,
        ],
        [
            None, "Dhaka Auto Care", "Vehicle Workshop",
            "Tariqul Islam", "01819223344", "billing@dhakaautocare.bd",
            "Plot 12, Pragati Sarani, Badda, Dhaka", "BRAC Bank",
            "1501204455667", "060261726", "987654321098",
            "engine_repair, body_work", 4.2, 1,
        ],
        [
            None, "Apex Facilities & Electricals", "Facilities Maintenance",
            "Nusrat Jahan", "01911556677", "support@apexfacilities.com",
            "House 8, Road 4, Dhanmondi, Dhaka", "City Bank",
            "2103344556677", "225261728", "456789123456",
            "property_maintenance, electrical_work", 4.8, 1,
        ],
    ]
    write_rows(ws, examples)

    dv_active = DataValidation(type="list", formula1='"1,0"', allow_blank=True)
    ws.add_data_validation(dv_active)
    dv_active.add("N2:N500")


def main():
    OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    wb = Workbook()
    build_instructions_sheet(wb)
    build_vendors_sheet(wb)
    wb.save(OUTPUT_PATH)
    print(f"Generated: {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
