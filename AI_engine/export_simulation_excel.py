# export_simulation_excel.py

import pandas as pd
import numpy as np
import os
from glob import glob


INPUT_FOLDER = "logs/simulation_groups"
OUTPUT_FILE = "logs/simulation_groups/simulation_summary.xlsx"


GROUP_ORDER = [
    "AX",
    "AY",
    "AZ",
    "BX",
    "BY",
    "CX",
    "CY"
]


def safe_stats(series):

    s = pd.to_numeric(
        series,
        errors="coerce"
    )

    s = s[
        s > 0
    ]

    if len(s) == 0:

        return (
            0,
            0,
            0
        )

    return (

        round(
            s.mean(),
            2
        ),

        round(
            s.min(),
            2
        ),

        round(
            s.max(),
            2
        )
    )


def process_group(csv_file):

    df = pd.read_csv(
        csv_file
    )

    if df.empty:
        return None

    group_name = (
        os.path.basename(
            csv_file
        )
        .replace(
            "simulation_",
            ""
        )
        .replace(
            ".csv",
            ""
        )
    )

    # =====================
    # TỔNG HỢP THEO TUẦN
    # =====================

    weekly = (
        df.groupby(
            "Tuần",
            as_index=False
        )
        .agg({

            "Mã_SP": "nunique",

            "Bán_Thực_Tế": "sum",

            "AI_Đáp_Ứng": "sum",

            "AI_Doanh_Thu": "sum",

            "AI_Lợi_Nhuận": "sum",

            "Thực_Tế_Doanh_Thu": "sum",

            "Thực_Tế_Lợi_Nhuận": "sum"
        })
    )

    weekly.rename(
        columns={
            "Mã_SP": "Số_mã"
        },
        inplace=True
    )

    # =====================
    # SERVICE
    # =====================

    weekly["Service_%"] = np.where(

        weekly["Bán_Thực_Tế"] > 0,

        weekly["AI_Đáp_Ứng"]
        /
        weekly["Bán_Thực_Tế"]
        * 100,

        np.nan
    )

    # =====================
    # REVENUE RATE
    # =====================

    weekly["Revenue_Rate_%"] = np.where(

        weekly["Thực_Tế_Doanh_Thu"] > 0,

        weekly["AI_Doanh_Thu"]
        /
        weekly["Thực_Tế_Doanh_Thu"]
        * 100,

        np.nan
    )

    # =====================
    # PROFIT RATE
    # =====================

    weekly["Profit_Rate_%"] = np.where(

        weekly["Thực_Tế_Lợi_Nhuận"] > 0,

        weekly["AI_Lợi_Nhuận"]
        /
        weekly["Thực_Tế_Lợi_Nhuận"]
        * 100,

        np.nan
    )

    # =====================
    # THỐNG KÊ
    # =====================

    service_avg, service_min, service_max = (
        safe_stats(
            weekly["Service_%"]
        )
    )

    rev_rate_avg, rev_rate_min, rev_rate_max = (
        safe_stats(
            weekly["Revenue_Rate_%"]
        )
    )

    profit_rate_avg, profit_rate_min, profit_rate_max = (
        safe_stats(
            weekly["Profit_Rate_%"]
        )
    )

    # =====================
    # BẢNG 1
    # =====================

    service_row = {

        "Nhóm": group_name,

        "Số_tuần": len(
            weekly
        ),

        "Số_mã": int(
            weekly[
                "Số_mã"
            ].max()
        ),

        "TB_%": service_avg,

        "Thấp_nhất_%": service_min,

        "Cao_nhất_%": service_max
    }

    # =====================
    # BẢNG 2
    # =====================

    revenue_row = {

        "Nhóm": group_name,

        "DT_Thực_Tế_TB": round(
            weekly[
                "Thực_Tế_Doanh_Thu"
            ].mean(),
            0
        ),

        "DT_AI_TB": round(
            weekly[
                "AI_Doanh_Thu"
            ].mean(),
            0
        ),

        "Rate_TB_%":
            rev_rate_avg,

        "Rate_Thấp_nhất_%":
            rev_rate_min,

        "Rate_Cao_nhất_%":
            rev_rate_max
    }

    # =====================
    # BẢNG 3
    # =====================

    profit_row = {

        "Nhóm": group_name,

        "LN_Thực_Tế_TB": round(
            weekly[
                "Thực_Tế_Lợi_Nhuận"
            ].mean(),
            0
        ),

        "LN_AI_TB": round(
            weekly[
                "AI_Lợi_Nhuận"
            ].mean(),
            0
        ),

        "Rate_TB_%":
            profit_rate_avg,

        "Rate_Thấp_nhất_%":
            profit_rate_min,

        "Rate_Cao_nhất_%":
            profit_rate_max
    }

    return (
        service_row,
        revenue_row,
        profit_row
    )


def sort_table(df):

    df["sort"] = (
        df["Nhóm"]
        .apply(
            lambda x:
            GROUP_ORDER.index(
                x
            )
        )
    )

    df = (
        df
        .sort_values(
            "sort"
        )
        .drop(
            columns=["sort"]
        )
    )

    return df


def export_excel():

    files = glob(
        f"{INPUT_FOLDER}/simulation_*.csv"
    )

    service_rows = []
    revenue_rows = []
    profit_rows = []

    for file in files:

        result = process_group(
            file
        )

        if result:

            s, r, p = result

            service_rows.append(
                s
            )

            revenue_rows.append(
                r
            )

            profit_rows.append(
                p
            )

    service_df = sort_table(
        pd.DataFrame(
            service_rows
        )
    )

    revenue_df = sort_table(
        pd.DataFrame(
            revenue_rows
        )
    )

    profit_df = sort_table(
        pd.DataFrame(
            profit_rows
        )
    )

    with pd.ExcelWriter(
        OUTPUT_FILE,
        engine="openpyxl"
    ) as writer:

        service_df.to_excel(
            writer,
            sheet_name="Service_Level",
            index=False
        )

        revenue_df.to_excel(
            writer,
            sheet_name="Revenue_AI",
            index=False
        )

        profit_df.to_excel(
            writer,
            sheet_name="Profit_AI",
            index=False
        )

    print(
        f"\n💾 Xuất xong: {OUTPUT_FILE}"
    )


if __name__ == "__main__":
    export_excel()