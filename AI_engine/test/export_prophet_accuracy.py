# export_prophet_accuracy.py

import pandas as pd
import numpy as np

from prophet import Prophet

from database import engine


OUTPUT_FILE = (
    "logs/simulation_groups/"
    "forecast_prophet.xlsx"
)

GROUP_ORDER = [
    "AY",
    "BY",
    "CY"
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

        r.forecast_week_start_date,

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
        r.forecast_week_start_date,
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
def calc_mae(actual, pred):

    return np.mean(
        np.abs(actual - pred)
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
            np.abs(actual - pred)
        )
        / denom
        * 100
    )


# ==================================
# ROLLING PROPHET
# ==================================
def rolling_prophet_forecast(df):

    preds = []

    actuals = []

    values = df.copy()

    for i in range(8, len(values)):

        train = values.iloc[:i]

        test = values.iloc[i]

        try:

            prophet_train = pd.DataFrame({

                "ds":
                    train["ds"],

                "y":
                    train["y"]
            })

            model = Prophet(

                yearly_seasonality=False,

                weekly_seasonality=True,

                daily_seasonality=False,

                seasonality_mode="additive"
            )

            model.fit(
                prophet_train
            )

            future = pd.DataFrame({

                "ds": [
                    test["ds"]
                ]
            })

            forecast = model.predict(
                future
            )

            pred = float(
                forecast[
                    "yhat"
                ].iloc[0]
            )

            pred = max(
                0,
                pred
            )

        except:

            pred = np.mean(
                train["y"].tail(4)
            )

        preds.append(pred)

        actuals.append(
            test["y"]
        )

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

            "forecast_week_start_date",

            as_index=False

        )

        .agg({

            "actual_qty": "sum"
        })
    )

    weekly = (
        weekly
        .sort_values(
            "forecast_week_start_date"
        )
        .reset_index(drop=True)
    )

    weekly.rename(
        columns={
            "forecast_week_start_date": "ds",
            "actual_qty": "y"
        },
        inplace=True
    )

    weekly["ds"] = pd.to_datetime(
        weekly["ds"]
    )

    weekly["y"] = (
        weekly["y"]
        .astype(float)
    )

    if len(weekly) < 12:

        return None

    actual, pred = (

        rolling_prophet_forecast(
            weekly
        )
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

    return {

        "Nhóm":
            group_name,

        "Mô hình":
            "Prophet",

        "MAE":
            round(mae, 2),

        "RMSE":
            round(rmse, 2),

        "MAPE (%)":
            round(mape, 2),

        "WAPE (%)":
            round(wape, 2)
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
