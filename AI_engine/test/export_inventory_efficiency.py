import pandas as pd
import os
from glob import glob

from database import engine


INPUT_FOLDER = (
    "logs/simulation_groups"
)

OUTPUT_FILE = (
    "logs/simulation_groups/"
    "inventory_efficiency.xlsx"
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


# =====================================
# REAL STOCK
# =====================================
def get_real_stock_map(
    monday_str
):

    query = f"""
    SELECT

        i.product_id,

        (

            i.quantity -

            COALESCE(

                SUM(

                    d.quantity *
                    d.operation

                ),

                0

            )

        ) as stock_monday

    FROM inventories i

    LEFT JOIN inventory_details d

        ON d.product_id =
            i.product_id

        AND d.created_at >=
            '{monday_str}'

    GROUP BY

        i.product_id,
        i.quantity
    """

    stock_df = pd.read_sql(
        query,
        engine
    )

    return dict(

        zip(

            stock_df["product_id"],

            stock_df["stock_monday"]
        )
    )


# =====================================
# PROCESS GROUP
# =====================================
def process_group(
    csv_file
):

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

    real_stock_list = []

    weeks = sorted(
        df["Tuần"].unique()
    )

    # query 1 lần / tuần
    stock_by_week = {}

    for week in weeks:

        monday = (

            week
            .replace(
                "week_",
                ""
            )

            + " 00:00:00"
        )

        stock_by_week[
            week
        ] = (

            get_real_stock_map(
                monday
            )
        )

    # map
    for _, row in (
        df.iterrows()
    ):

        week = row[
            "Tuần"
        ]

        pid = row[
            "Mã_SP"
        ]

        real_stock = int(

            stock_by_week[
                week
            ].get(
                pid,
                0
            )
        )

        real_stock_list.append(
            real_stock
        )

    df[
        "Real_Opening"
    ] = real_stock_list

    # ======================
    # AVG
    # ======================
    df[
        "Actual_Avg"
    ] = df[
        "Real_Opening"
    ]

    df[
        "AI_Avg"
    ] = (

        df[
            "AI_Tồn_Đầu"
        ]

        +

        df[
            "AI_Tồn_Cuối"
        ]

    ) / 2

    # ======================
    # WEEKLY
    # ======================
    weekly = (

        df.groupby(

            "Tuần",

            as_index=False

        )

        .agg({

            "Actual_Avg":
                "sum",

            "AI_Avg":
                "sum",

            "Bán_Thực_Tế":
                "sum",

            "AI_Đáp_Ứng":
                "sum"
        })
    )

    actual_avg = float(

        weekly[
            "Actual_Avg"
        ].mean()
    )

    ai_avg = float(

        weekly[
            "AI_Avg"
        ].mean()
    )

    reduction = 0

    if actual_avg > 0:

        reduction = (

            (
                actual_avg
                -
                ai_avg
            )

            /

            actual_avg

            * 100
        )

    actual_turnover = 0
    ai_turnover = 0

    if actual_avg > 0:

        actual_turnover = (

            weekly[
                "Bán_Thực_Tế"
            ].mean()

            /

            actual_avg
        )

    if ai_avg > 0:

        ai_turnover = (

            weekly[
                "AI_Đáp_Ứng"
            ].mean()

            /

            ai_avg
        )

    actual_doi = 0
    ai_doi = 0

    if actual_turnover > 0:

        actual_doi = (
            7 /
            actual_turnover
        )

    if ai_turnover > 0:

        ai_doi = (
            7 /
            ai_turnover
        )

    return {

        "Nhóm":
            group_name,

        "Tồn bình quân thực tế":
            round(
                actual_avg,
                2
            ),

        "Tồn bình quân AI":
            round(
                ai_avg,
                2
            ),

        "Tỷ lệ giảm tồn (%)":
            round(
                reduction,
                2
            ),

        "Vòng quay tồn thực tế":
            round(
                actual_turnover,
                2
            ),

        "Vòng quay tồn AI":
            round(
                ai_turnover,
                2
            ),

        "Số ngày tồn thực tế":
            round(
                actual_doi,
                2
            ),

        "Số ngày tồn AI":
            round(
                ai_doi,
                2
            )
    }


# =====================================
# EXPORT
# =====================================
def export_excel():

    files = glob(

        f"{INPUT_FOLDER}/simulation_*.csv"
    )

    rows = []

    for file in files:

        print(
            f"📊 {file}"
        )

        result = process_group(
            file
        )

        if result:

            rows.append(
                result
            )

    result_df = pd.DataFrame(
        rows
    )

    result_df["sort"] = (

        result_df["Nhóm"]

        .apply(
            lambda x:
            GROUP_ORDER.index(x)
        )
    )

    result_df = (

        result_df

        .sort_values(
            "sort"
        )

        .drop(
            columns=["sort"]
        )
    )

    result_df.to_excel(

        OUTPUT_FILE,

        index=False,

        engine="openpyxl"
    )

    print(
        f"\n💾 {OUTPUT_FILE}"
    )


if __name__ == "__main__":
    export_excel()