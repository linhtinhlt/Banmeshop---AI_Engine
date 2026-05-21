# export_dataset_info.py

import pandas as pd
from database import engine


OUTPUT_FILE = (
    "logs/simulation_groups/"
    "dataset_info.xlsx"
)


TRAIN_WEEKS = 90


# ====================================
# RAW DATE RANGE (REAL)
# ====================================
date_query = """
SELECT

    MIN(DATE(created_at)) as min_date,

    MAX(DATE(created_at)) as max_date

FROM warehouseout_details

WHERE doc_type='wo'
"""

date_info = pd.read_sql(
    date_query,
    engine
)

real_start = str(
    date_info.iloc[0]["min_date"]
)

real_end = str(
    date_info.iloc[0]["max_date"]
)


# ====================================
# WEEK DATA
# ====================================
week_query = """
SELECT 
    DATE(created_at) as day_date
FROM warehouseout_details
WHERE doc_type='wo'
"""

df = pd.read_sql(
    week_query,
    engine
)

df["day_date"] = pd.to_datetime(
    df["day_date"]
)

df["week"] = (

    df["day_date"]

    - pd.to_timedelta(
        df["day_date"].dt.weekday,
        unit="D"
    )

).dt.strftime(
    "week_%Y-%m-%d"
)


weeks = sorted(
    df["week"].unique()
)


# ====================================
# EXPERIMENT RANGE
# ====================================
test_end_idx = (
    len(weeks) - 1
)

exp_start = weeks[0].replace(
    "week_",
    ""
)

exp_end = weeks[
    test_end_idx
].replace(
    "week_",
    ""
)


total_weeks = len(
    weeks
)

test_weeks = (
    total_weeks
    - TRAIN_WEEKS
)


# ====================================
# SKU
# ====================================
sku_query = """
SELECT COUNT(DISTINCT product_id) as sku
FROM warehouseout_details
WHERE doc_type='wo'
"""

sku = int(

    pd.read_sql(
        sku_query,
        engine
    ).iloc[0]["sku"]
)


# ====================================
# EXPORT
# ====================================
result = pd.DataFrame([{

    "Ngày dữ liệu thực bắt đầu":
        real_start,

    "Ngày dữ liệu thực kết thúc":
        real_end,

    "Tuần thực nghiệm bắt đầu":
        exp_start,

    "Tuần thực nghiệm kết thúc":
        exp_end,

    "Tổng số tuần":
        total_weeks,

    "Số SKU":
        sku,

    "Train":
        TRAIN_WEEKS,

    "Test":
        test_weeks

}])


print(result)

result.to_excel(
    OUTPUT_FILE,
    index=False,
    engine="openpyxl"
)

print(f"💾 {OUTPUT_FILE}")