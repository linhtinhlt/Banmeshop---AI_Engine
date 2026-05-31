# export_tsb_vs_avg.py

import pandas as pd
import numpy as np

from database import engine


OUTPUT_FILE = (
    "logs/simulation_groups/"
    "tsb_vs_moving_average.xlsx"
)

GROUP_ORDER = [
    "AZ",
    "BZ",
    "CZ"
]


# ==================================
# LOAD DATA
# ==================================
def get_data():

    query = """
    SELECT

        r.product_id,

        CONCAT(
            pc.abc_class,
            pc.xyz_class
        ) as product_group,

        CONCAT(
            'week_',
            DATE_FORMAT(
                r.forecast_week_start_date,
                '%%Y-%%m-%%d'
            )
        ) as week,

        COALESCE(
            SUM(w.quantity),
            0
        ) as actual_qty

    FROM replenishment_decisions r

    LEFT JOIN product_classifications pc
        ON r.product_id = pc.product_id

    LEFT JOIN warehouseout_details w
        ON w.product_id = r.product_id
        AND w.doc_type='wo'
        AND YEARWEEK(
            w.created_at,
            1
        ) = YEARWEEK(
            r.forecast_week_start_date,
            1
        )

    GROUP BY

        r.product_id,
        week,
        pc.abc_class,
        pc.xyz_class

    ORDER BY

        r.product_id,
        week
    """

    df = pd.read_sql(
        query,
        engine
    )

    df["product_group"] = (

        df["product_group"]

        .fillna("NO")

        .str.upper()
    )

    return df


# ==================================
# METRICS
# ==================================
def calc_wape(actual, pred):

    denom = np.sum(
        np.abs(actual)
    )

    if denom == 0:
        return 0

    return (
        np.sum(
            np.abs(actual - pred)
        )
        / denom
        * 100
    )


# ==================================
# MOVING AVERAGE
# ==================================
def moving_average_forecast(
    series,
    window=4
):

    preds = []

    actuals = []

    values = series.tolist()

    for i in range(window, len(values)):

        train = values[i-window:i]

        pred = np.mean(train)

        preds.append(pred)

        actuals.append(values[i])

    return (

        np.array(actuals),

        np.array(preds)
    )


# ==================================
# TSB
# ==================================
def tsb_forecast(

    series,

    alpha_demand=0.3,

    alpha_prob=0.2
):

    demand = 0
    prob = 0

    preds = []

    actuals = []

    values = series.tolist()

    for i in range(1, len(values)):

        x = values[i - 1]

        occurrence = 1 if x > 0 else 0

        if i == 1:

            demand = x
            prob = occurrence

        else:

            demand = (

                alpha_demand * x

                +

                (1 - alpha_demand)
                * demand
            )

            prob = (

                alpha_prob * occurrence

                +

                (1 - alpha_prob)
                * prob
            )

        pred = demand * prob

        preds.append(
            max(0, pred)
        )

        actuals.append(values[i])

    return (

        np.array(actuals),

        np.array(preds)
    )


# ==================================
# PROCESS GROUP
# ==================================
def process_group(
    group_name,
    group_df
):

    weekly = (

        group_df

        .groupby(

            "week",

            as_index=False

        )

        .agg({

            "actual_qty": "sum"
        })
    )

    weekly = (
        weekly
        .sort_values("week")
        .reset_index(drop=True)
    )

    series = (
        weekly["actual_qty"]
        .astype(float)
    )

    if len(series) < 8:

        return None

    # ====================
    # MOVING AVG
    # ====================
    ma_actual, ma_pred = (

        moving_average_forecast(
            series
        )
    )

    ma_wape = calc_wape(
        ma_actual,
        ma_pred
    )

    # ====================
    # TSB
    # ====================
    tsb_actual, tsb_pred = (

        tsb_forecast(
            series
        )
    )

    tsb_wape = calc_wape(
        tsb_actual,
        tsb_pred
    )

    improve = (
        ma_wape - tsb_wape
    )

    return {

        "Nhóm":
            group_name,

        "Moving Average WAPE (%)":
            round(ma_wape, 2),

        "TSB WAPE (%)":
            round(tsb_wape, 2),

        "Cải thiện (%)":
            round(improve, 2)
    }


# ==================================
# EXPORT
# ==================================
def export_excel():

    df = get_data()

    rows = []

    for group in GROUP_ORDER:

        group_df = (

            df[
                df[
                    "product_group"
                ] == group
            ]
        )

        if group_df.empty:
            continue

        print(
            f"📊 {group}"
        )

        result = process_group(

            group,

            group_df
        )

        if result:

            rows.append(
                result
            )

    result_df = pd.DataFrame(
        rows
    )

    result_df.to_excel(

        OUTPUT_FILE,

        index=False,

        engine="openpyxl"
    )

    print(
        f"\n💾 Xuất xong:"
        f" {OUTPUT_FILE}"
    )


if __name__ == "__main__":

    export_excel()
