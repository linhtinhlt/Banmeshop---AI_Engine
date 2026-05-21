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


def get_week_movement_map():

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

        COALESCE(

            SUM(

                quantity * operation

            ),

            0

        ) as movement

    FROM inventory_details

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
            row["movement"]
        )

        for _, row in df.iterrows()
    }


def process_group(

    csv_file,

    movement_map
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
    real_ending_list = []
    real_replenishment_list = []

    for _, row in df.iterrows():

        week = row[
            "Tuần"
        ]

        pid = row[
            "Mã_SP"
        ]

        demand = int(
            row[
                "Bán_Thực_Tế"
            ]
        )

        opening_stock = int(

            stock_by_week[
                week
            ].get(
                pid,
                0
            )
        )

        movement = int(

            movement_map.get(
                (
                    pid,
                    week
                ),
                0
            )
        )

        ending_stock = (

            opening_stock
            +
            movement
        )

        replenishment = max(

            0,

            ending_stock
            +
            demand
            -
            opening_stock
        )

        real_opening_list.append(
            opening_stock
        )

        real_ending_list.append(
            ending_stock
        )

        real_replenishment_list.append(
            replenishment
        )

    df[
        "Real_Tồn_Đầu"
    ] = real_opening_list

    df[
        "Real_Tồn_Cuối"
    ] = real_ending_list

    df[
        "Real_Bổ_Sung"
    ] = real_replenishment_list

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
            "Real_Bổ_Sung"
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
            "Real_Bổ_Sung"
        ] > 0,

        df[
            "Real_Hàng_Mới_Dùng"
        ]

        /

        df[
            "Real_Bổ_Sung"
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

            "Real_Bổ_Sung":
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
            "Real_Bổ_Sung"
        ] > 0,

        weekly[
            "Real_Hàng_Mới_Dùng"
        ]

        /

        weekly[
            "Real_Bổ_Sung"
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

        "Real_Bổ_Sung":
            weekly[
                "Real_Bổ_Sung"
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
                            "Real_Bổ_Sung"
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

    weekly.columns = [

        "Tuần",

        "SKU",

        "Bổ sung thực tế",

        "Tiêu thụ hàng mới thực tế",

        "Nhập AI",

        "Tiêu thụ hàng mới AI",

        "Hiệu quả thực tế (%)",

        "Hiệu quả AI (%)",

        "Chênh lệch AI (%)"
    ]

    return (

        group_name,

        weekly
    )


def export_excel():

    files = glob(

        f"{INPUT_FOLDER}/simulation_*.csv"
    )

    movement_map = (
        get_week_movement_map()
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

            result = process_group(

                matched[0],

                movement_map
            )

            if not result:
                continue
            group_name, weekly_df = result
            weekly_df.to_excel(
                writer,

                sheet_name=group_name,

                index=False
            )

    print(
        f"\n✅ {OUTPUT_FILE}"
    )


if __name__ == "__main__":
    export_excel()