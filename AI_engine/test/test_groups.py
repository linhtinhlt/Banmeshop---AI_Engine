import pandas as pd

# =========================
# FILE INPUT
# =========================
INPUT_FILE = "logs/final_simulation.csv"

# =========================
# ĐỌC FILE
# =========================
df = pd.read_csv(INPUT_FILE)

# =========================
# CHUẨN NHÓM
# =========================
GROUP_ORDER = [
    "AX", "AY", "AZ",
    "BX", "BY", "BZ",
    "CX", "CY", "CZ"
]

# =========================
# SKU THEO TUẦN
# =========================
weekly_group = (

    df.groupby(
        ["Tuần", "Nhóm"]
    )["Mã_SP"]

    .nunique()

    .reset_index(name="SKU")
)

# =========================
# SKU TRUNG BÌNH
# =========================
summary = (

    weekly_group.groupby("Nhóm")

    .agg({

        "SKU": [
            "mean",
            "max",
            "min"
        ]
    })
)

summary.columns = [

    "SKU TB/Tuần",

    "SKU Max",

    "SKU Min"
]

summary = summary.reset_index()

# =========================
# ROUND
# =========================
summary["SKU TB/Tuần"] = (

    summary["SKU TB/Tuần"]

    .round(2)
)

# =========================
# TỶ LỆ %
# =========================
total_avg = summary["SKU TB/Tuần"].sum()

summary["Tỷ lệ (%)"] = (

    summary["SKU TB/Tuần"]

    / total_avg

    * 100
).round(2)

# =========================
# SẮP XẾP
# =========================
summary["Sort"] = summary["Nhóm"].apply(

    lambda x: GROUP_ORDER.index(x)
)

summary = summary.sort_values(
    "Sort"
).drop(columns="Sort")

# =========================
# EXPORT EXCEL
# =========================
OUTPUT_FILE = (
    "logs/abc_xyz_summary.xlsx"
)

with pd.ExcelWriter(
    OUTPUT_FILE,
    engine="openpyxl"
) as writer:

    summary.to_excel(
        writer,
        sheet_name="ABC_XYZ",
        index=False
    )

print(summary)

print(
    f"\n✅ Xuất file: {OUTPUT_FILE}"
)