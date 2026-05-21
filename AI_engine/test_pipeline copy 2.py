import pandas as pd
import os

from datetime import (
    datetime,
    timedelta
)

from database import (
    get_inventory_data,
    get_opening_stock_map,
    get_opening_stock
)

from services.data_preprocessor import (
    preprocess_inventory
)

from services.demand_service import (
    DemandService
)

from services.segmentation import (
    classify_abc_xyz
)

from services.train_lstm_func import (
    train_lstm
)

from services.order_service import (
    OrderService
)

from services.holiday_service import (
    is_tet_week
)

from build_best_model_map import (
    main as build_best_model_map
)


# ======================================
# DATE
# ======================================
def get_week_start(
    date_str
):

    d = datetime.strptime(
        date_str,
        "%Y-%m-%d"
    )

    monday = (
        d -
        timedelta(
            days=d.weekday()
        )
    )

    return monday.strftime(
        "%Y-%m-%d %H:%M:%S"
    )


# ======================================
# SAVE LOG
# ======================================
def save_week_log(
    df,
    week
):

    os.makedirs(
        "logs/replenishment_history",
        exist_ok=True
    )

    file_path = (
        f"logs/replenishment_history/"
        f"{week}.csv"
    )

    df.to_csv(

        file_path,

        index=False,

        encoding="utf-8-sig"
    )

    print(
        f"💾 Saved: "
        f"{file_path}"
    )


# ======================================
# MAIN
# ======================================
def run_pipeline():

    print(
        "🚀 START LOG PIPELINE"
    )

    raw_df = (
        get_inventory_data()
    )

    df = (
        preprocess_inventory(
            raw_df
        )
    )

    if df.empty:

        print(
            "❌ No data"
        )

        return

    weeks = sorted(
        df["week"].unique()
    )

    start_idx = 90
    end_idx = min(
        108,
        len(weeks) - 1
    )

    for i in range(
        start_idx,
        end_idx + 1
    ):

        test_week = (
            weeks[i]
        )

        print(
            "\n" +
            "=" * 30
        )

        print(
            f"📦 {test_week}"
        )

        holiday_flag = (
            is_tet_week(
                test_week
            )
        )

        # ======================
        # TRAIN DATA
        # ======================
        train_df = (

            df[
                df["week"] <
                test_week
            ]

            .copy()
        )

        train_df = (

            train_df[
                ~train_df[
                    "week"
                ].apply(
                    is_tet_week
                )
            ]
        )

        if train_df.empty:
            continue

        # ======================
        # CLASSIFICATION
        # ======================
        classification_df = (

            classify_abc_xyz(
                train_df
            )
        )

        # ======================
        # TRAIN MODEL
        # ======================
        if not holiday_flag:

            train_lstm(

                train_df,

                classification_df
            )

            build_best_model_map(

                train_df,

                classification_df
            )

        # ======================
        # FORECAST
        # ======================
        if holiday_flag:

            forecast_df = (
                pd.DataFrame({

                    "product_id":

                        classification_df[
                            "product_id"
                        ],

                    "forecast":
                        0
                })
            )

        else:

            service = (
                DemandService()
            )

            forecast_df = (
                pd.DataFrame(

                    service.forecast_all(

                        train_df,

                        classification_df
                    )
                )
            )

        if forecast_df.empty:
            continue

        forecast_map = dict(

            zip(

                forecast_df[
                    "product_id"
                ],

                forecast_df[
                    "forecast"
                ]
            )
        )

        # ======================
        # STOCK
        # ======================
        week_date = (
            test_week.replace(
                "week_",
                ""
            )
        )

        stock_map = (

            get_opening_stock_map(

                get_week_start(
                    week_date
                )
            )
        )

        # ======================
        # ORDER
        # ======================
        service = (
            OrderService()
        )

        order_rows = []

        for _, row in (
            classification_df
            .iterrows()
        ):

            pid = row[
                "product_id"
            ]

            group = row[
                "Group"
            ]

            forecast = (
                forecast_map.get(
                    pid,
                    0
                )
            )

            opening_stock = (

                get_opening_stock(

                    pid,

                    stock_map
                )
            )

            order = (

                service
                .suggest_order(

                    train_df,

                    pid,

                    forecast,

                    group,

                    opening_stock
                )
            )

            order_rows.append(
                order
            )

        order_df = (
            pd.DataFrame(
                order_rows
            )
        )

        # ======================
        # MERGE
        # ======================
        full_df = (
            classification_df
            .copy()
        )

        full_df[
            "forecast"
        ] = (

            full_df[
                "product_id"
            ]

            .map(
                forecast_map
            )

            .fillna(0)
        )

        full_df[
            "opening_stock"
        ] = (

            full_df[
                "product_id"
            ]

            .apply(

                lambda pid:

                get_opening_stock(

                    pid,

                    stock_map
                )
            )
        )

        full_df = (
            full_df.merge(

                order_df[[
                    "product_id",
                    "safety_stock",
                    "target_level"
                ]],

                on="product_id",

                how="left"
            )
        )

        full_df[
            "week"
        ] = test_week

        # ======================
        # SAVE LOG ONLY
        # ======================
        save_week_log(

            full_df,

            test_week
        )

    print(
        "\n✅ DONE"
    )


if __name__ == "__main__":
    run_pipeline()