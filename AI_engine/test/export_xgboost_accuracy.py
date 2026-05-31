# export_xgboost_accuracy.py

import pandas as pd
import numpy as np

from xgboost import XGBRegressor

from database import engine


OUTPUT_FILE = (
    "logs/simulation_groups/"
    "forecast_xgboost.xlsx"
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
# FEATURE ENGINEERING
# ==================================
def create_features(series):

    df = pd.DataFrame({
        "y": series
    })

    df["lag_1"] = df["y"].shift(1)

    df["lag_2"] = df["y"].shift(2)

    df["lag_3"] = df["y"].shift(3)

    df["rolling_mean_4"] = (
        df["y"]
        .rolling(4)
        .mean()
        .shift(1)
    )

    df = df.dropna()

    return df


# ==================================
# ROLLING XGBOOST
# ==================================
def rolling_xgboost_forecast(series):

    feature_df = create_features(
        series
    )

    preds = []

    actuals = []

    for i in range(8, len(feature_df)):

        train = feature_df.iloc[:i]

        test = feature_df.iloc[i:i+1]

        X_train = train.drop(
            columns=["y"]
        )

        y_train = train["y"]

        X_test = test.drop(
            columns=["y"]
        )

        y_test = float(
            test["y"].iloc[0]
        )

        try:

            model = XGBRegressor(

                n_estimators=100,

                max_depth=3,

                learning_rate=0.05,

                objective="reg:squarederror",

                random_state=42
            )

            model.fit(
                X_train,
                y_train
            )

            pred = float(
                model.predict(X_test)[0]
            )

            pred = max(
                0,
                pred
            )

        except:

            pred = float(
                y_train.tail(4).mean()
            )

        preds.append(pred)

        actuals.append(y_test)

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

    if len(series) < 12:

        return None

    actual, pred = (

        rolling_xgboost_forecast(
            series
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
            "XGBoost",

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
