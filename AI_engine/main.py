from datetime import datetime, timedelta
import pandas as pd

from database import (
    get_inventory_data,
    get_opening_stock_map,
    get_opening_stock,
    engine
)

from services.data_preprocessor import preprocess_inventory
from services.demand_service import DemandService
from services.segmentation import classify_abc_xyz
from services.db_service import save_replenishment, save_classification
from services.order_service import OrderService
from services.holiday_service import is_tet_week


# =========================================
# GET NEXT WEEK
# =========================================
def get_next_week():
    today = datetime.today()

    # lấy thứ 2 tuần kế tiếp
    next_monday = today + timedelta(days=(7 - today.weekday()))

    return "week_" + next_monday.strftime("%Y-%m-%d")


# =========================================
# MAIN PRODUCTION PIPELINE
# =========================================
def run_pipeline():

    print(" RUN AI PRODUCTION PIPELINE")

    # 1. LOAD DATA
    raw_inventory_data = get_inventory_data()
    df = preprocess_inventory(raw_inventory_data)

    if df.empty:
        print(" khong co du lieu")
        return

    # =========================================
    # WEEK THỰC TẾ
    # =========================================
    test_week = get_next_week()

    print(f" Forecast week: {test_week}")

    holiday_flag = is_tet_week(test_week)

    # =========================================
    # TRAIN DATA = toàn bộ lịch sử
    # =========================================
    train_df = df.copy()

    # bỏ tuần tết khi train
    train_df = train_df[
        ~train_df["week"].apply(is_tet_week)
    ]

    # =========================================
    # CLASSIFICATION
    # =========================================
    classification_df = classify_abc_xyz(train_df)

    save_classification(classification_df)

    # =========================================
    # FORECAST
    # =========================================
    if holiday_flag:

        print(" week Tet -> Forecast = 0")

        forecast_df = pd.DataFrame({
            "product_id": classification_df["product_id"],
            "forecast": 0.0
        })

    else:

        service = DemandService()

        forecast_df = pd.DataFrame(
            service.forecast_all(
                train_df,
                classification_df
            )
        )

    forecast_map = dict(
        zip(
            forecast_df["product_id"],
            forecast_df["forecast"]
        )
    )

    # =========================================
    # STOCK SNAPSHOT
    # =========================================
    stock_map = get_opening_stock_map(
        datetime.today().strftime("%Y-%m-%d")
    )

    # =========================================
    # ORDER LOGIC
    # =========================================
    order_service = OrderService()

    order_rows = []

    for _, row in classification_df.iterrows():

        pid = row["product_id"]
        group = row["Group"]

        forecast = forecast_map.get(pid, 0)

        opening_stock = get_opening_stock(
            pid,
            stock_map
        )

        order = order_service.suggest_order(
            train_df,
            pid,
            forecast,
            group,
            opening_stock
        )

        order_rows.append(order)

    order_df = pd.DataFrame(order_rows)

    # =========================================
    # FINAL MERGE
    # =========================================
    full_df = classification_df.copy()

    full_df["forecast"] = full_df["product_id"].map(
        forecast_map
    ).fillna(0)

    full_df["opening_stock"] = full_df["product_id"].apply(
        lambda pid: get_opening_stock(pid, stock_map)
    )

    full_df = full_df.merge(
        order_df[
            [
                "product_id",
                "safety_stock",
                "target_level"
            ]
        ],
        on="product_id",
        how="left"
    )

    # =========================================
    # SAVE DB
    # =========================================
    save_replenishment(
        full_df,
        test_week,
        engine
    )

    print(" AI COMPLETED")


if __name__ == "__main__":
    run_pipeline()