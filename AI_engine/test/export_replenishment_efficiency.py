import pandas as pd
import numpy as np
import os
from glob import glob

from database import engine


INPUT_FOLDER = (
    "logs/simulation_groups"
)

OUTPUT_FILE = (
    "logs/simulation_groups/"
    "replenishment_compare.xlsx"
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


def get_stock_map(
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


def get_real_order_map():

    query = """
    SELECT

        product_id,

        CONCAT(

            'week_',

            DATE_FORMAT(

                DATE_SUB(

                    DATE(created_at),

                    INTERVAL WEEKDAY(created_at) DAY

                ),

                '%%Y-%%m-%%d'

            )

        ) as week,

        SUM(quantity) as order_qty

    FROM inventory_details

    WHERE doc_type = 'wi'

    GROUP BY

        product_id,
        week
    """

    df = pd.read_sql(
        query,
        engine
    )

    return {

        (
            row["product_id"],
            row["week"]
        ):

        int(
            row["order_qty"]
        )

        for _, row in df.iterrows()
    }


def process_group(

    csv_file,

    real_order_map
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

    weeks = sorted(
        df["Tuần"].unique()
    )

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

            get_stock_map(
                monday
            )
        )

    real_opening_list = []
    real_order_list = []

    for _, row in df.iterrows():

        week = row[
            "Tuần"
        ]

        pid = row[
            "Mã_SP"
        ]

        real_opening = int(

            stock_by_week[
                week
            ].get(
                pid,
                0
            )
        )

        real_order = int(

            real_order_map.get(
                (
                    pid,
                    week
                ),
                0
            )
        )

        real_opening_list.append(
            real_opening
        )

        real_order_list.append(
            real_order
        )

    df[
        "Real_Tồn_Đầu"
    ] = real_opening_list

    df[
        "Real_Nhập"
    ] = real_order_list

    df[
        "Real_Hàng_Cũ_Dùng"
    ] = np.minimum(

        df[
            "Real_Tồn_Đầu"
        ],

        df[
            "Bán_Thực_Tế"
        ]
    )

    df[
        "Real_Hàng_Mới_Dùng"
    ] = np.minimum(

        df[
            "Real_Nhập"
        ],

        np.maximum(

            0,

            df[
                "Bán_Thực_Tế"
            ]

            -

            df[
                "Real_Hàng_Cũ_Dùng"
            ]
        )
    )

    df[
        "Real_Efficiency_%"
    ] = np.where(

        df[
            "Real_Nhập"
        ] > 0,

        df[
            "Real_Hàng_Mới_Dùng"
        ]

        /

        df[
            "Real_Nhập"
        ]

        * 100,

        0
    )

    df[
        "AI_Hàng_Cũ_Dùng"
    ] = np.minimum(

        df[
            "AI_Tồn_Đầu"
        ],

        df[
            "AI_Đáp_Ứng"
        ]
    )

    df[
        "AI_Hàng_Mới_Dùng"
    ] = np.minimum(

        df[
            "AI_Nhập_Thêm"
        ],

        np.maximum(

            0,

            df[
                "AI_Đáp_Ứng"
            ]

            -

            df[
                "AI_Hàng_Cũ_Dùng"
            ]
        )
    )

    df[
        "AI_Efficiency_%"
    ] = np.where(

        df[
            "AI_Nhập_Thêm"
        ] > 0,

        df[
            "AI_Hàng_Mới_Dùng"
        ]

        /

        df[
            "AI_Nhập_Thêm"
        ]

        * 100,

        0
    )

    weekly = (

        df.groupby(

            "Tuần",

            as_index=False

        )

        .agg({

            "Mã_SP":
                "nunique",

            "Real_Nhập":
                "sum",

            "Real_Hàng_Mới_Dùng":
                "sum",

            "AI_Nhập_Thêm":
                "sum",

            "AI_Hàng_Mới_Dùng":
                "sum"
        })
    )

    weekly[
        "Real_Efficiency_%"
    ] = np.where(

        weekly[
            "Real_Nhập"
        ] > 0,

        weekly[
            "Real_Hàng_Mới_Dùng"
        ]

        /

        weekly[
            "Real_Nhập"
        ]

        * 100,

        0
    )

    weekly[
        "AI_Efficiency_%"
    ] = np.where(

        weekly[
            "AI_Nhập_Thêm"
        ] > 0,

        weekly[
            "AI_Hàng_Mới_Dùng"
        ]

        /

        weekly[
            "AI_Nhập_Thêm"
        ]

        * 100,

        0
    )

    weekly[
        "Improve_%"
    ] = (

        weekly[
            "AI_Efficiency_%"
        ]

        -

        weekly[
            "Real_Efficiency_%"
        ]
    )

    weekly = weekly.round(2)

    total_row = {

        "Tuần": "TỔNG",

        "Mã_SP":
            weekly[
                "Mã_SP"
            ].max(),

        "Real_Nhập":
            weekly[
                "Real_Nhập"
            ].sum(),

        "Real_Hàng_Mới_Dùng":
            weekly[
                "Real_Hàng_Mới_Dùng"
            ].sum(),

        "AI_Nhập_Thêm":
            weekly[
                "AI_Nhập_Thêm"
            ].sum(),

        "AI_Hàng_Mới_Dùng":
            weekly[
                "AI_Hàng_Mới_Dùng"
            ].sum(),

        "Real_Efficiency_%":

            round(

                (

                    weekly[
                        "Real_Hàng_Mới_Dùng"
                    ].sum()

                    /

                    max(

                        weekly[
                            "Real_Nhập"
                        ].sum(),

                        1
                    )
                )

                * 100,

                2
            ),

        "AI_Efficiency_%":

            round(

                (

                    weekly[
                        "AI_Hàng_Mới_Dùng"
                    ].sum()

                    /

                    max(

                        weekly[
                            "AI_Nhập_Thêm"
                        ].sum(),

                        1
                    )
                )

                * 100,

                2
            ),

        "Improve_%": 0
    }

    total_row[
        "Improve_%"
    ] = round(

        total_row[
            "AI_Efficiency_%"
        ]

        -

        total_row[
            "Real_Efficiency_%"
        ],

        2
    )

    weekly = pd.concat(

        [

            weekly,

            pd.DataFrame(
                [total_row]
            )
        ],

        ignore_index=True
    )

    summary_row = {

        "Nhóm": group_name,

        "SKU":
            total_row["Mã_SP"],

        "Nhập thực tế":
            total_row["Real_Nhập"],

        "Tiêu thụ mới thực tế":
            total_row["Real_Hàng_Mới_Dùng"],

        "Nhập AI":
            total_row["AI_Nhập_Thêm"],

        "Tiêu thụ mới AI":
            total_row["AI_Hàng_Mới_Dùng"],

        "Hiệu quả thực tế (%)":
            total_row["Real_Efficiency_%"],

        "Hiệu quả AI (%)":
            total_row["AI_Efficiency_%"],

        "Chênh lệch (%)":
            total_row["Improve_%"]
    }

    weekly.columns = [

        "Tuần",

        "SKU",

        "Nhập thực tế",

        "Tiêu thụ mới thực tế",

        "Nhập AI",

        "Tiêu thụ mới AI",

        "Hiệu quả thực tế (%)",

        "Hiệu quả AI (%)",

        "Chênh lệch (%)"
    ]

    return (

        group_name,

        weekly,

        summary_row
    )


def export_excel():

    files = glob(

        f"{INPUT_FOLDER}/simulation_*.csv"
    )

    real_order_map = (
        get_real_order_map()
    )

    summary_rows = []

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

            result = process_group(

                matched[0],

                real_order_map
            )

            if not result:
                continue

            group_name, weekly_df, summary_row = result

            summary_rows.append(
                summary_row
            )

            weekly_df.to_excel(

                writer,

                sheet_name=group_name,

                index=False
            )

        summary_df = pd.DataFrame(
            summary_rows
        )

        avg_row = {

            "Nhóm": "TRUNG BÌNH",

            "SKU":
                round(
                    summary_df["SKU"].mean(),
                    0
                ),

            "Nhập thực tế":
                round(
                    summary_df["Nhập thực tế"].mean(),
                    2
                ),

            "Tiêu thụ mới thực tế":
                round(
                    summary_df["Tiêu thụ mới thực tế"].mean(),
                    2
                ),

            "Nhập AI":
                round(
                    summary_df["Nhập AI"].mean(),
                    2
                ),

            "Tiêu thụ mới AI":
                round(
                    summary_df["Tiêu thụ mới AI"].mean(),
                    2
                ),

            "Hiệu quả thực tế (%)":
                round(
                    summary_df[
                        "Hiệu quả thực tế (%)"
                    ].mean(),
                    2
                ),

            "Hiệu quả AI (%)":
                round(
                    summary_df[
                        "Hiệu quả AI (%)"
                    ].mean(),
                    2
                ),

            "Chênh lệch (%)":
                round(
                    summary_df[
                        "Chênh lệch (%)"
                    ].mean(),
                    2
                )
        }

        summary_df = pd.concat(

            [
                summary_df,

                pd.DataFrame(
                    [avg_row]
                )
            ],

            ignore_index=True
        )

        summary_df.to_excel(

            writer,

            sheet_name="SUMMARY",

            index=False
        )

    print(
        f"\n✅ {OUTPUT_FILE}"
    )


if __name__ == "__main__":
    export_excel()