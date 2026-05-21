import pandas as pd
import numpy as np
import os
from glob import glob


INPUT_FOLDER = "logs/simulation_groups"

OUTPUT_FILE = (
    "logs/simulation_groups/"
    "weekly_group_detail.xlsx"
)


GROUP_ORDER = [
    "AX",
    "AY",
    "AZ",
    "BX",
    "BY",
    "CX",
    "CY"
]


def process_group(csv_file):

    df = pd.read_csv(csv_file)

    if df.empty:
        return None, None, None

    group_name = (
        os.path.basename(csv_file)
        .replace("simulation_", "")
        .replace(".csv", "")
    )

    # ====================
    # GOM THEO TUẦN
    # ====================
    weekly = (
        df.groupby(
            "Tuần",
            as_index=False
        )
        .agg({

            "Mã_SP": "nunique",

            "AI_Tồn_Đầu": "sum",

            "AI_Nhập_Thêm": "sum",

            "Bán_Thực_Tế": "sum",

            "AI_Đáp_Ứng": "sum",

            "Thực_Tế_Doanh_Thu": "sum",

            "AI_Doanh_Thu": "sum",

            "Thực_Tế_Lợi_Nhuận": "sum",

            "AI_Lợi_Nhuận": "sum"
        })
    )

    # ====================
    # CUNG CẤP
    # ====================
    weekly["AI_Cung_Cấp"] = (

        weekly["AI_Tồn_Đầu"]

        +

        weekly["AI_Nhập_Thêm"]
    )

    # ====================
    # TỒN CUỐI THỰC
    # ====================
    weekly["AI_Tồn_Cuối"] = (

        weekly["AI_Cung_Cấp"]

        -

        weekly["AI_Đáp_Ứng"]
    )

    weekly["AI_Tồn_Cuối"] = (

        weekly["AI_Tồn_Cuối"]

        .clip(lower=0)
    )

    # ====================
    # SERVICE
    # ====================
    weekly["Service (%)"] = np.where(

        weekly["Bán_Thực_Tế"] > 0,

        weekly["AI_Đáp_Ứng"]

        /

        weekly["Bán_Thực_Tế"]

        * 100,

        0
    )

    weekly["Service (%)"] = (

        weekly["Service (%)"]

        .round(2)
    )

    # ====================
    # REVENUE RATE
    # ====================
    weekly["DT Rate (%)"] = np.where(

        weekly["Thực_Tế_Doanh_Thu"] > 0,

        weekly["AI_Doanh_Thu"]

        /

        weekly["Thực_Tế_Doanh_Thu"]

        * 100,

        0
    )

    weekly["DT Rate (%)"] = (

        weekly["DT Rate (%)"]

        .round(2)
    )

    # ====================
    # PROFIT RATE
    # ====================
    weekly["LN Rate (%)"] = np.where(

        weekly["Thực_Tế_Lợi_Nhuận"] > 0,

        weekly["AI_Lợi_Nhuận"]

        /

        weekly["Thực_Tế_Lợi_Nhuận"]

        * 100,

        0
    )

    weekly["LN Rate (%)"] = (

        weekly["LN Rate (%)"]

        .round(2)
    )

    # ====================
    # SERVICE TABLE
    # ====================
    service_df = weekly[[

        "Tuần",

        "Mã_SP",

        "AI_Tồn_Đầu",

        "AI_Nhập_Thêm",

        "AI_Cung_Cấp",

        "Bán_Thực_Tế",

        "AI_Đáp_Ứng",

        "AI_Tồn_Cuối",

        "Service (%)"

    ]].copy()

    service_df.columns = [

        "Tuần",

        "SKU",

        "Tồn đầu",

        "Nhập AI",

        "Cung cấp",

        "Nhu cầu",

        "Đáp ứng",

        "Tồn cuối",

        "Service (%)"
    ]

    service_total = {

        "Tuần": "TỔNG",

        "SKU":
            service_df["SKU"].max(),

        "Tồn đầu":
            service_df["Tồn đầu"].sum(),

        "Nhập AI":
            service_df["Nhập AI"].sum(),

        "Cung cấp":
            service_df["Cung cấp"].sum(),

        "Nhu cầu":
            service_df["Nhu cầu"].sum(),

        "Đáp ứng":
            service_df["Đáp ứng"].sum(),

        "Tồn cuối":
            service_df["Tồn cuối"].sum(),

        "Service (%)":
            round(

                service_df[
                    "Đáp ứng"
                ].sum()

                /

                max(
                    service_df[
                        "Nhu cầu"
                    ].sum(),
                    1
                )

                * 100,

                2
            )
    }

    service_df = pd.concat(

        [
            service_df,

            pd.DataFrame(
                [service_total]
            )
        ],

        ignore_index=True
    )

    # ====================
    # FINANCE TABLE
    # ====================
    finance_df = weekly[[

        "Tuần",

        "Thực_Tế_Doanh_Thu",

        "AI_Doanh_Thu",

        "DT Rate (%)",

        "Thực_Tế_Lợi_Nhuận",

        "AI_Lợi_Nhuận",

        "LN Rate (%)"

    ]].copy()

    finance_df.columns = [

        "Tuần",

        "DT thực tế",

        "DT AI",

        "DT Rate (%)",

        "LN thực tế",

        "LN AI",

        "LN Rate (%)"
    ]

    return (

        group_name,

        service_df,

        finance_df
    )


def export_excel():

    files = glob(
        f"{INPUT_FOLDER}/simulation_*.csv"
    )

    with pd.ExcelWriter(
        OUTPUT_FILE,
        engine="openpyxl"
    ) as writer:

        for group in GROUP_ORDER:

            matched = [

                f for f in files

                if group in f
            ]

            if not matched:
                continue

            group_name, service_df, finance_df = (
                process_group(
                    matched[0]
                )
            )

            if service_df is None:
                continue

            service_df.to_excel(
                writer,
                sheet_name=f"{group_name}_Service",
                index=False
            )

            finance_df.to_excel(
                writer,
                sheet_name=f"{group_name}_Finance",
                index=False
            )

            print(
                f"💾 {group_name}"
            )

    print(
        f"\n✅ Xuất xong: {OUTPUT_FILE}"
    )


if __name__ == "__main__":
    export_excel()