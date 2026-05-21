# FastAPI entry point
from fastapi import FastAPI
from routers.forecast_router import router

from database import get_stock_map, get_current_stock
from datetime import datetime, timedelta

app = FastAPI()

app.include_router(router)


# =====================================================
# 🔥 FUNCTION TÍNH ĐẦU TUẦN (2H SÁNG CHỦ NHẬT)
# =====================================================
def get_week_start(date_str):
    """
    Input:  YYYY-MM-DD
    Output: YYYY-MM-DD HH:MM:SS (02:00 Chủ Nhật)
    """
    d = datetime.strptime(date_str, "%Y-%m-%d")

    # tìm chủ nhật gần nhất phía trước
    days_to_sunday = (d.weekday() + 1) % 7
    sunday = d - timedelta(days=days_to_sunday)

    sunday = sunday.replace(hour=2, minute=0, second=0)

    return sunday.strftime("%Y-%m-%d %H:%M:%S")