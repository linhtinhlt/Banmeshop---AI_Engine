import pandas as pd

from database import (
    engine,
    get_sales_business_data
)


def to_monday_week(series):

    dt = pd.to_datetime(series)

    monday = (
        dt
        - pd.to_timedelta(
            dt.dt.weekday,
            unit="D"
        )
    )

    return (
        "week_"
        + monday.dt.strftime(
            "%Y-%m-%d"
        )
    )


def analyze_9groups():

    print("🔥 ANALYZE 9 GROUPS")

    # =====================================
    # FORECAST FROM DATABASE
    # =====================================
    print("📦 LOAD FORECAST FROM DB...")

    query = """
    SELECT

        r.product_id,

        CONCAT(
            pc.abc_class,
            pc.xyz_class
        ) as `Group`,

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
        ) as demand_qty

    FROM replenishment_decisions r

    LEFT JOIN product_classifications pc
        ON r.product_id = pc.product_id

    LEFT JOIN warehouseout_details w
        ON w.product_id = r.product_id

        AND w.doc_type = 'wo'

        AND YEARWEEK(
            w.created_at,
            1
        ) = YEARWEEK(
            r.forecast_week_start_date,
            1
        )

    GROUP BY

        r.product_id,
        r.forecast_week_start_date
    """

    df = pd.read_sql(
        query,
        engine
    )

    if df.empty:

        print("❌ no forecast in db")
        return

    df = df.fillna(0)

    df["Group"] = (

        df["Group"]

        .fillna(
            "NO_GROUP"
        )

        .astype(str)

        .str.upper()
    )

    # =====================================
    # BUSINESS
    # =====================================
    print("💰 LOAD BUSINESS...")

    biz_df = (
        get_sales_business_data()
    )

    biz_df["week"] = to_monday_week(
        biz_df["day_date"]
    )

    biz_df = (

        biz_df

        .groupby([
            "product_id",
            "week"
        ])

        .agg({

            "price": "mean",

            "benefit": "sum"

        })

        .reset_index()
    )

    # =====================================
    # MERGE
    # =====================================
    df = df.merge(

        biz_df,

        on=[
            "product_id",
            "week"
        ],

        how="left"
    )

    print(

        "merged:",

        df["price"]
        .notna()
        .sum(),

        "/",

        len(df)
    )

    df["price"] = (
        df["price"]
        .fillna(0)
        .astype(float)
    )

    df["benefit"] = (
        df["benefit"]
        .fillna(0)
        .astype(float)
    )

    # =====================================
    # KPI
    # =====================================
    df["forecast"] = (
        df["forecast"]
        .astype(float)
    )

    df["demand"] = (
        df["demand_qty"]
        .astype(float)
    )

    df["profit_per_unit"] = (

        df["benefit"]

        /

        (

            df["demand"]
            + 1e-6
        )
    )

    df["served_qty"] = (

        df[[

            "forecast",

            "demand"

        ]]

        .min(axis=1)
    )

    df["real_profit"] = (
        df["benefit"]
    )

    df["served_profit"] = (

        df["served_qty"]

        * df["profit_per_unit"]
    )

    # =====================================
    # OUTPUT
    # =====================================
    groups = [

        "AX", "AY", "AZ",

        "BX", "BY", "BZ",

        "CX", "CY", "CZ"
    ]

    rows = []

    for week in sorted(
        df["week"].unique()
    ):

        week_df = (
            df[
                df["week"] == week
            ]
        )

        total_profit = (
            week_df[
                "real_profit"
            ].sum()
        )

        for group in groups:

            sub = (

                week_df[
                    week_df["Group"]
                    == group
                ]
            )

            if sub.empty:
                continue

            # =====================================
            # BZ CZ
            # =====================================
            if group in [

                "BZ",
                "CZ"
            ]:

                pred = (
                    sub["forecast"]
                    > 0
                ).astype(int)

                actual = (
                    sub["demand"]
                    > 0
                ).astype(int)

                total_sku = len(sub)

                correct = (
                    pred == actual
                ).sum()

                accuracy = (

                    correct

                    /

                    (

                        total_sku
                        + 1e-6
                    )

                    * 100
                )

                real_profit = (
                    sub[
                        "real_profit"
                    ].sum()
                )

                rows.append({

                    "week": week,
                    "group": group,

                    "forecast_qty": None,
                    "actual_qty": None,
                    "served_qty": None,
                    "real_profit": None,
                    "served_profit": None,
                    "profit_capture": None,

                    "profit_contribution":

                    round(

                        real_profit

                        /

                        (

                            total_profit
                            + 1e-6
                        )

                        * 100,

                        2
                    ),

                    "total_sku": total_sku,
                    "correct": correct,

                    "accuracy":

                    round(
                        accuracy,
                        2
                    )
                })

                continue

            # =====================================
            # NORMAL GROUP
            # =====================================
            demand = sub["demand"].sum()

            forecast = sub[
                "forecast"
            ].sum()

            served = sub[
                "served_qty"
            ].sum()

            real_profit = (
                sub[
                    "real_profit"
                ].sum()
            )

            served_profit = (
                sub[
                    "served_profit"
                ].sum()
            )

            rows.append({

                "week": week,
                "group": group,

                "forecast_qty":

                round(
                    forecast,
                    2
                ),

                "actual_qty":

                round(
                    demand,
                    2
                ),

                "served_qty":

                round(
                    served,
                    2
                ),

                "real_profit":

                round(
                    real_profit,
                    0
                ),

                "served_profit":

                round(
                    served_profit,
                    0
                ),

                "profit_capture":

                round(

                    served_profit

                    /

                    (

                        real_profit
                        + 1e-6
                    )

                    * 100,

                    2
                ),

                "profit_contribution":

                round(

                    real_profit

                    /

                    (

                        total_profit
                        + 1e-6
                    )

                    * 100,

                    2
                ),

                "total_sku": None,
                "correct": None,
                "accuracy": None
            })

    out = pd.DataFrame(
        rows
    )

    output = (
        "logs/9group_business_kpi.csv"
    )

    out.to_csv(

        output,

        index=False
    )

    print("💾", output)

    print(
        "\n✅ DONE"
    )


if __name__ == "__main__":
    analyze_9groups()