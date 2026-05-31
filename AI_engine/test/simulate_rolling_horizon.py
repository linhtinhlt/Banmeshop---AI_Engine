import pandas as pd
import numpy as np
import os
import glob

from database import engine


# ==========================================
# LOAD LOG
# ==========================================
def load_log_data():

    files = sorted(
        glob.glob(
            "logs/replenishment_history/*.csv"
        )
    )

    all_df = []

    for file in files:

        df = pd.read_csv(
            file
        )

        all_df.append(
            df
        )

    if not all_df:

        return pd.DataFrame()

    return pd.concat(

        all_df,

        ignore_index=True
    )


# ==========================================
# REAL SALES
# ==========================================
def get_real_sales():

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

            SUM(quantity),

            0

        ) as actual_demand,

        COALESCE(

            SUM(
                price * quantity
            ),

            0

        ) as total_revenue,

        COALESCE(

            SUM(
                ABS(benefit)
            ),

            0

        ) as total_benefit

    FROM warehouseout_details

    WHERE doc_type='wo'

    GROUP BY

        product_id,
        week

    ORDER BY

        product_id,
        week
    """

    return pd.read_sql(

        query,

        engine
    )


# ==========================================
# FIRST STOCK
# ==========================================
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


# ==========================================
# MAIN
# ==========================================
def run_simulation():

    print(
        "🚀 START..."
    )

    log_df = (
        load_log_data()
    )

    if log_df.empty:

        print(
            "❌ No log"
        )

        return

    sales_df = (
        get_real_sales()
    )

    df = log_df.merge(

        sales_df,

        on=[
            "product_id",
            "week"
        ],

        how="left"
    )

    df["actual_demand"] = (
        df["actual_demand"]
        .fillna(0)
    )

    df["total_revenue"] = (
        df["total_revenue"]
        .fillna(0)
    )

    df["total_benefit"] = (
        df["total_benefit"]
        .fillna(0)
    )

    df["unit_price"] = np.where(

        df["actual_demand"] > 0,

        df["total_revenue"] /
        df["actual_demand"],

        0
    )

    df["unit_profit"] = np.where(

        df["actual_demand"] > 0,

        df["total_benefit"] /
        df["actual_demand"],

        0
    )

    df["unit_cost"] = (

        df["unit_price"] -
        df["unit_profit"]
    )

    weeks = sorted(
        df["week"].unique()
    )

    first_date = (

        weeks[0]
        .replace(
            "week_",
            ""
        )

        + " 00:00:00"
    )

    initial_stock_map = (

        get_real_stock_map(
            first_date
        )
    )

    ai_stock_tracker = {}

    results = []

    for week in weeks:

        print(
            f"📦 {week}"
        )

        week_df = (

            df[
                df["week"] == week
            ]
            .copy()
        )

        for _, row in (
            week_df.iterrows()
        ):

            pid = row[
                "product_id"
            ]

            grp = row[
                "Group"
            ]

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

            if pid not in ai_stock_tracker:

                ai_opening = int(

                    initial_stock_map
                    .get(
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

            u_price = float(
                row["unit_price"]
            )

            u_cost = float(
                row["unit_cost"]
            )

            u_profit = float(
                row["unit_profit"]
            )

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
                        u_cost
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
                        u_cost
                    ),

                "AI_Doanh_Thu":
                    round(
                        ai_served *
                        u_price
                    ),

                "AI_Lợi_Nhuận":
                    round(
                        ai_served *
                        u_profit
                    ),

                "Thực_Tế_Doanh_Thu":
                    round(
                        demand *
                        u_price
                    ),

                "Thực_Tế_Lợi_Nhuận":
                    round(
                        demand *
                        u_profit
                    )
            })

    result_df = pd.DataFrame(
        results
    )

    os.makedirs(

        "logs/simulation_groups",

        exist_ok=True
    )

    groups = [

        "AX", "BX", "CX",
        "AY", "BY", "CY",
        "AZ"
    ]

    for grp in groups:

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