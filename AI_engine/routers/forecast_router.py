# API route
from fastapi import APIRouter
import pandas as pd

from services.demand_service import DemandService
from services.order_service import OrderService

router = APIRouter()

demand_service = DemandService()
order_service = OrderService()


@router.post("/forecast-full")
def forecast_full(data: list):

    # =============================
    # LOAD DATA
    # =============================
    df = pd.DataFrame(data)

    if df.empty:
        return {"error": "Data rỗng"}

    required_cols = ["product_id", "week", "demand_qty"]

    for col in required_cols:
        if col not in df.columns:
            return {"error": f"Thiếu cột {col}"}

    results = []

    # =============================
    # LOOP PRODUCT
    # =============================
    for pid in df["product_id"].unique():

        product_df = df[df["product_id"] == pid].copy()

        # =============================
        # FORECAST
        # =============================
        forecast_data = demand_service.forecast_product(df, pid)

        # =============================
        # CURRENT STOCK (fallback = 0)
        # =============================
        current_stock = 0

        # =============================
        # ORDER SUGGESTION
        # =============================
        order = order_service.suggest_order(
            df=df,
            product_id=pid,
            forecast=forecast_data["forecast"],
            group=forecast_data["group"],
            current_stock=current_stock
        )

        # =============================
        # MERGE RESULT
        # =============================
        results.append({
            "product_id": pid,
            "group": forecast_data["group"],
            "model": forecast_data["model"],
            "forecast": forecast_data["forecast"],
            "forecast_raw": forecast_data["forecast_raw"],
            "safety_stock": order["safety_stock"],
            "target_level": order["target_level"],
            "order_qty": order["order_qty"]
        })

    return results