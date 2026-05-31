import pandas as pd

from database import engine


def analyze_9groups():

    print("🔥 ANALYZE SKU COVERAGE")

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

        AND w.doc_type='wo'

        AND w.created_at >=
            r.forecast_week_start_date

        AND w.created_at <
            DATE_ADD(
                r.forecast_week_start_date,
                INTERVAL 7 DAY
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

        print("❌ no data")
        return

    df["Group"] = (
        df["Group"]
        .fillna("NO")
        .astype(str)
        .str.upper()
    )

    groups = [

        "AX","AY","AZ",

        "BX","BY","BZ",

        "CX","CY","CZ"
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

        for group in groups:

            sub = (

                week_df[
                    week_df["Group"]
                    == group
                ]
            )

            if sub.empty:
                continue

            pred = (
                sub["forecast"] > 0
            ).astype(int)

            actual = (
                sub["demand_qty"] > 0
            ).astype(int)

            forecast_sku = pred.sum()

            actual_sku = actual.sum()

            matched_sku = (
                (pred == 1)
                &
                (actual == 1)
            ).sum()

            missed_sku = (
                (pred == 0)
                &
                (actual == 1)
            ).sum()

            over_sku = (
                (pred == 1)
                &
                (actual == 0)
            ).sum()

            accuracy = (

                (pred == actual)

                .sum()

                /

                len(sub)

                * 100
            )

            rows.append({

                "week":
                week,

                "group":
                group,

                "forecast_sku":
                int(
                    forecast_sku
                ),

                "actual_sku":
                int(
                    actual_sku
                ),

                "matched_sku":
                int(
                    matched_sku
                ),

                "missed_sku":
                int(
                    missed_sku
                ),

                "over_sku":
                int(
                    over_sku
                ),

                "total_sku":
                len(sub),

                "accuracy":

                round(
                    accuracy,
                    2
                )
            })

    out = pd.DataFrame(
        rows
    )

    output = (
        "logs/9group_sku_coverage.csv"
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