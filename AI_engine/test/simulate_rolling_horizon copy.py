import pandas as pd
import numpy as np
import os

from database import engine
from database import get_inventory_data

from services.data_preprocessor import (
    preprocess_inventory
)

from services.segmentation import (
    classify_abc_xyz
)


TARGET_GROUPS = [
    "AX", "BX", "CX",
    "AY", "BY", "CY",
    "AZ"
]


# ======================================
# TRAIN DATA FOR CLASSIFICATION
# ======================================
def get_train_history():

    raw_df = get_inventory_data()

    train_df = preprocess_inventory(
        raw_df
    )

    return train_df


# ======================================
# SIMULATION DATA
# ======================================
def get_simulation_data():

    query = """
    SELECT

        r.product_id,

        CONCAT(
            'week_',
            DATE_FORMAT(
                r.forecast_week_start_date,
                '%%Y-%%m-%%d'
            )
        ) as week,

        r.forecast_week_start_date
            as week_date,

        r.forecast,

        r.target_level,

        COALESCE(
            SUM(
                w.quantity
            ),
            0
        ) as actual_demand,

        SUM(
            w.price *
            w.quantity
        ) as total_revenue,

        SUM(
            ABS(
                w.benefit
            )
        ) as total_benefit

    FROM replenishment_decisions r

    LEFT JOIN
        warehouseout_details w

        ON w.product_id =
            r.product_id

        AND w.doc_type =
            'wo'

        AND YEARWEEK(
            w.created_at,
            1
        ) = YEARWEEK(
            r.forecast_week_start_date,
            1
        )

    GROUP BY

        r.product_id,
        r.forecast_week_start_date,
        r.forecast,
        r.target_level

    ORDER BY

        r.forecast_week_start_date,
        r.product_id
    """

    df = pd.read_sql(
        query,
        engine
    )

    df["unit_price"] = np.where(

        df["actual_demand"] > 0,

        df["total_revenue"] /
        df["actual_demand"],

        np.nan
    )

    df["unit_profit"] = np.where(

        df["actual_demand"] > 0,

        abs(
            df["total_benefit"]
        ) /
        df["actual_demand"],

        np.nan
    )

    df["unit_price"] = (

        df.groupby(
            "product_id"
        )["unit_price"]

        .ffill()
        .bfill()
    )

    df["unit_profit"] = (

        df.groupby(
            "product_id"
        )["unit_profit"]

        .ffill()
        .bfill()
    )

    df["unit_cost"] = (

        df["unit_price"] -
        df["unit_profit"]
    )

    return df


# ======================================
# REAL STOCK
# ======================================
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

    LEFT JOIN
        inventory_details d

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

            stock_df[
                "product_id"
            ],

            stock_df[
                "stock_monday"
            ]
        )
    )


# ======================================
# MAIN
# ======================================
def run_simulation():

    print(
        "🚀 START ROLLING"
    )

    history_df = (
        get_train_history()
    )

    sim_df = (
        get_simulation_data()
    )

    if sim_df.empty:

        print(
            "❌ No data"
        )

        return

    weeks = sorted(
        sim_df["week"].unique()
    )

    weeks = weeks[
        90:107
    ]

    if len(weeks) == 0:

        return

    start_date = (

        sim_df[
            sim_df["week"] == weeks[0]
        ]

        ["week_date"]

        .iloc[0]
    )

    monday_str = (

        start_date
        .strftime(
            "%Y-%m-%d 00:00:00"
        )
    )

    initial_stock_map = (

        get_real_stock_map(
            monday_str
        )
    )

    ai_stock_tracker = {}

    results = []

    for week in weeks:

        print(
            f"📦 {week}"
        )

        # =====================
        # ROLLING CLASSIFY
        # =====================
        train_df = (

            history_df[
                history_df["week"] < week
            ]

            .copy()
        )

        if train_df.empty:
            continue

        classification_df = (
            classify_abc_xyz(
                train_df
            )
        )

        group_map = dict(

            zip(

                classification_df[
                    "product_id"
                ],

                classification_df[
                    "Group"
                ]
            )
        )

        week_df = (

            sim_df[
                sim_df["week"] == week
            ]

            .copy()
        )

        for _, row in (
            week_df.iterrows()
        ):

            pid = int(
                row[
                    "product_id"
                ]
            )

            grp = group_map.get(
                pid,
                "NO"
            )

            if grp not in TARGET_GROUPS:
                continue

            demand = int(
                row[
                    "actual_demand"
                ]
            )

            target = int(
                row[
                    "target_level"
                ]
                if pd.notna(
                    row[
                        "target_level"
                    ]
                )
                else 0
            )

            u_price = float(
                row[
                    "unit_price"
                ]
                if pd.notna(
                    row[
                        "unit_price"
                    ]
                )
                else 0
            )

            u_cost = float(
                row[
                    "unit_cost"
                ]
                if pd.notna(
                    row[
                        "unit_cost"
                    ]
                )
                else 0
            )

            u_profit = float(
                row[
                    "unit_profit"
                ]
                if pd.notna(
                    row[
                        "unit_profit"
                    ]
                )
                else 0
            )

            if pid not in ai_stock_tracker:

                ai_opening = int(
                    initial_stock_map.get(
                        pid,
                        0
                    )
                )

            else:

                ai_opening = (
                    ai_stock_tracker[
                        pid
                    ]
                )

            ai_order = max(
                0,
                target -
                ai_opening
            )

            ai_supply = (
                ai_opening +
                ai_order
            )

            ai_served = min(
                ai_supply,
                demand
            )

            ai_ending = (
                ai_supply -
                ai_served
            )

            ai_stock_tracker[
                pid
            ] = ai_ending

            results.append({

                "Tuần": week,
                "Mã_SP": pid,
                "Nhóm": grp,

                "AI_Tồn_Đầu":
                    ai_opening,

                "AI_Nhập_Thêm":
                    ai_order,

                "AI_Tiền_Nhập":
                    round(
                        ai_order *
                        u_cost,
                        0
                    ),

                "Bán_Thực_Tế":
                    demand,

                "AI_Đáp_Ứng":
                    ai_served,

                "AI_Tồn_Cuối":
                    ai_ending,

                "AI_Tiền_Tồn_Cuối":
                    round(
                        ai_ending *
                        u_cost,
                        0
                    ),

                "AI_Doanh_Thu":
                    round(
                        ai_served *
                        u_price,
                        0
                    ),

                "AI_Lợi_Nhuận":
                    round(
                        ai_served *
                        u_profit,
                        0
                    ),

                "Thực_Tế_Doanh_Thu":
                    round(
                        demand *
                        u_price,
                        0
                    ),

                "Thực_Tế_Lợi_Nhuận":
                    round(
                        demand *
                        u_profit,
                        0
                    )
            })

    result_df = pd.DataFrame(
        results
    )

    os.makedirs(
        "logs/simulation_groups",
        exist_ok=True
    )

    for grp in TARGET_GROUPS:

        grp_df = result_df[
            result_df["Nhóm"] == grp
        ]

        if grp_df.empty:
            continue

        file_path = (
            f"logs/simulation_groups/"
            f"simulation_{grp}.csv"
        )

        grp_df.to_csv(

            file_path,

            index=False,

            encoding="utf-8-sig"
        )

        print(
            f"💾 {file_path}"
        )

    print(
        "\n✅ DONE"
    )


if __name__ == "__main__":
    run_simulation()