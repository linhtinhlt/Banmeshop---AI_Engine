import pandas as pd
import numpy as np
from database import engine


OUTPUT_FILE = (
    "logs/simulation_groups/"
    "forecast_accuracy.xlsx"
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


# ==================================
# LOAD REAL FORECAST DATA
# ==================================
def get_forecast_data():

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

        r.forecast,

        COALESCE(
            SUM(w.quantity),
            0
        ) as actual_qty

    FROM replenishment_decisions r

    LEFT JOIN
        product_classifications pc
        ON r.product_id = pc.product_id

    LEFT JOIN
        warehouseout_details w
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

        r.forecast_week_start_date,

        pc.abc_class,

        pc.xyz_class,

        r.forecast

    ORDER BY

        r.product_id,

        r.forecast_week_start_date
    """

    df = pd.read_sql(
        query,
        engine
    )

    df["product_group"] = (

        df[
            "product_group"
        ]

        .fillna("NO")

        .str.upper()
    )

    df = df[
        df[
            "product_group"
        ].isin(
            GROUP_ORDER
        )
    ].copy()

    return df


# ==================================
# METRICS
# ==================================
def calc_mae(actual, pred):

    return np.mean(
        np.abs(
            actual - pred
        )
    )


def calc_rmse(actual, pred):

    return np.sqrt(

        np.mean(

            (actual - pred) ** 2
        )
    )


def calc_mape(actual, pred):

    mask = actual > 0

    if mask.sum() == 0:
        return 0

    actual = actual[mask]
    pred = pred[mask]

    return (

        np.mean(

            np.abs(

                (actual - pred)

                / actual
            )
        )

        * 100
    )


def calc_wape(actual, pred):

    denom = np.sum(
        np.abs(actual)
    )

    if denom == 0:
        return 0

    return (

        np.sum(

            np.abs(
                actual - pred
            )
        )

        /

        denom

        * 100
    )


# ==================================
# MODEL LABEL
# ==================================
def get_model_label(group):

    if group.endswith("X"):

        return "LSTM"

    return (
        "Hybrid "
        "(Dynamic)"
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

            "forecast": "sum",

            "actual_qty": "sum"
        })
    )

    actual = (

        weekly[
            "actual_qty"
        ]

        .values

        .astype(float)
    )

    pred = (

        weekly[
            "forecast"
        ]

        .values

        .astype(float)
    )

    mae = calc_mae(
        actual,
        pred
    )

    rmse = calc_rmse(
        actual,
        pred
    )

    mape = calc_mape(
        actual,
        pred
    )

    wape = calc_wape(
        actual,
        pred
    )

    if mape < 20:

        grade = (
            "Rất tốt"
        )

    elif mape < 35:

        grade = (
            "Tốt"
        )

    elif mape < 50:

        grade = (
            "Khá"
        )

    else:

        grade = (
            "Biến động cao"
        )

    return {

        "Nhóm":
        group_name,

        "Mô hình áp dụng":
        get_model_label(
            group_name
        ),

        "MAE":
        round(
            mae,
            2
        ),

        "RMSE":
        round(
            rmse,
            2
        ),

        "MAPE (%)":
        round(
            mape,
            2
        ),

        "WAPE (%)":
        round(
            wape,
            2
        ),

        "Đánh giá":
        grade
    }


# ==================================
# EXPORT
# ==================================
def export_excel():

    df = get_forecast_data()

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

        result = process_group(

            group,

            group_df
        )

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