import pandas as pd
from datetime import datetime, timedelta

from database import (
    get_inventory_data,
    get_actual_by_range,
    get_opening_stock_map,
    get_opening_stock,
    engine
)

from services.data_preprocessor import preprocess_inventory
from services.demand_service import DemandService
from services.segmentation import classify_abc_xyz
from services.db_service import save_replenishment, save_classification
from services.train_lstm_func import train_lstm
from services.order_service import OrderService
from services.holiday_service import is_tet_week 
from build_best_model_map import main as build_best_model_map


# =========================================
# WEEK RANGE
# =========================================
def get_week_range(week_str):
    d = datetime.strptime(week_str, "%Y-%m-%d")
    start = d.replace(hour=0, minute=0, second=0)
    end = start + timedelta(days=6, hours=23, minutes=59, seconds=59)
    return (
        start.strftime("%Y-%m-%d %H:%M:%S"),
        end.strftime("%Y-%m-%d %H:%M:%S")
    )

def get_week_start(date_str):
    d = datetime.strptime(date_str, "%Y-%m-%d")
    monday = d - timedelta(days=d.weekday())
    return monday.strftime("%Y-%m-%d %H:%M:%S")

# =========================================
# MAIN PIPELINE (100% DATABASE FLOW)
# =========================================
def run_pipeline():
    print("🚀 RUN PIPELINE MULTI WEEK (100% DATABASE & TET AWARENESS)")

    # 1. LẤY DỮ LIỆU GỐC TỪ DATABASE
    raw_inventory_data = get_inventory_data()
    df = preprocess_inventory(raw_inventory_data)

    if df.empty:
        print("❌ Data rỗng từ Database")
        return

    weeks = sorted(df["week"].unique())

    # Điều chỉnh start_idx phù hợp với chu kỳ dữ liệu của bạn
    start_idx = 90
    end_idx = min(108, len(weeks) - 1)

    # =========================================
    # LOOP QUA TỪNG TUẦN
    # =========================================
    for i in range(start_idx, end_idx + 1):
        test_week = weeks[i]
        
        # KIỂM TRA LỄ TẾT
        holiday_flag = is_tet_week(test_week)

        print("\n" + "="*30)
        print(f"👉 TEST WEEK: {test_week} {'[🏮 TET HOLIDAY]' if holiday_flag else ''}")

        # Lọc train_df: Dữ liệu quá khứ không bao gồm các tuần Tết để AI học chính xác
        train_df = df[df["week"] < test_week].copy()
        train_df = train_df[~train_df["week"].apply(is_tet_week)]

        if train_df.empty:
            continue

        # =========================================
        # CLASSIFICATION & SAVE TO DB
        # =========================================
        classification_df = classify_abc_xyz(train_df)
        save_classification(classification_df) # Lưu vào bảng product_classifications

    
        # =========================================
        # TRAIN LSTM EVERY WEEK
        # =========================================
        if not holiday_flag:

            print("📦 Load best models from Database...")
            print("🧠 Incremental LSTM training...")

            train_lstm(
                train_df,
                classification_df
            )
            print("📊 Build best models...")

            build_best_model_map(
                train_df,
                classification_df
            )

        else:

            print("🏮 Tet week -> Skip LSTM training")

        # =========================================
        # FORECAST LOGIC
        # =========================================
        if holiday_flag:
            print("🏮 TUẦN TẾT: Tự động đặt Forecast = 0")
            forecast_df = pd.DataFrame({
                "product_id": classification_df["product_id"],
                "forecast": 0.0,
                "sale_flag": 0
            })
        else:
            # DemandService sẽ tự động dùng ModelLoader để lấy best_model từ DB
            service = DemandService()
            forecast_df = pd.DataFrame(
                service.forecast_all(train_df, classification_df)
            )

        if forecast_df.empty:
            continue

        forecast_map = dict(zip(forecast_df["product_id"], forecast_df["forecast"]))

        # =========================================
        # STOCK SNAPSHOT (Lấy tồn kho thực tế từ DB)
        # =========================================
        week_date = test_week.replace("week_", "")
        stock_map = get_opening_stock_map(get_week_start(week_date))

        # =========================================
        # ORDER & SAFETY STOCK LOGIC
        # =========================================
        order_service = OrderService()
        order_rows = []

        for _, row in classification_df.iterrows():
            pid = row["product_id"]
            group = row["Group"]
            forecast = forecast_map.get(pid, 0)
            opening_stock = get_opening_stock(pid, stock_map)

            # OrderService tính toán Target Level (Forecast + Safety Stock)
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
        # MERGE & SAVE TO REPLENISHMENT_DECISIONS
        # =========================================
        full_df = classification_df.copy()
        
        # Ánh xạ kết quả dự báo và tồn kho
        full_df["forecast"] = full_df["product_id"].map(forecast_map).fillna(0)
        full_df["opening_stock"] = full_df["product_id"].apply(lambda pid: get_opening_stock(pid, stock_map))

        # Gộp thông tin đặt hàng (Target Level, Safety Stock)
        full_df = full_df.merge(
            order_df[["product_id", "safety_stock", "target_level"]],
            on="product_id",
            how="left"
        )
        
        # Đảm bảo các giá trị không bị rỗng
        full_df["safety_stock"] = full_df["safety_stock"].fillna(0)
        full_df["target_level"] = full_df["target_level"].fillna(full_df["forecast"])

        # LƯU KẾT QUẢ CUỐI CÙNG VÀO DATABASE
        save_replenishment(full_df, test_week, engine)
        print(f"✅ Đã lưu kết quả dự báo tuần {test_week} vào Database.")

    print("\n" + "="*30)
    print("✅ PIPELINE COMPLETED - ALL DATA SYNCED WITH DATABASE")

if __name__ == "__main__":
    run_pipeline()