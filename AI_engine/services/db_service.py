from sqlalchemy import create_engine, text
from datetime import datetime

# Kết nối database
DB_URL = "mysql+pymysql://root:@localhost:3306/khoaluan"
engine = create_engine(DB_URL)

def save_replenishment(df, week, engine):
    # Chuyển đổi định dạng tuần thành date
    week_date = datetime.strptime(
        week.replace("week_", ""), "%Y-%m-%d"
    ).date()

    # Query đã lược bỏ final_order_qty để chuyển sang cơ chế Snapshot
    query = text("""
        INSERT INTO replenishment_decisions (
            product_id, product_group, forecast_week_start_date, forecast,
            safety_stock, target_level, opening_stock, created_at
        )
        VALUES (
            :product_id, :product_group, :week, :forecast,
            :safety_stock, :target_level, :opening_stock, :created_at
        )
        ON DUPLICATE KEY UPDATE
            product_group = VALUES(product_group),
            forecast = VALUES(forecast),
            safety_stock = VALUES(safety_stock),
            target_level = VALUES(target_level),
            opening_stock = VALUES(opening_stock),
            created_at = VALUES(created_at)
    """)

    # Danh sách các cột mục tiêu cần thiết từ AI Service
    required_cols = ["product_id", "forecast", "safety_stock", "target_level", "opening_stock"]
    for col in required_cols:
        if col not in df.columns:
            df[col] = 0

    data = []
    for _, row in df.iterrows():
        # Đảm bảo các giá trị số được định dạng đúng trước khi lưu
        data.append({
            "product_id": int(row["product_id"]),
            "product_group": row.get("product_group") or row.get("group"),
            "week": week_date,
            "forecast": int(row.get("forecast", 0) or 0),
            "safety_stock": int(row.get("safety_stock", 0) or 0),
            "target_level": int(row.get("target_level", 0) or 0),
            "opening_stock": int(row.get("opening_stock", 0) or 0),
            "created_at": datetime.now()
        })

    if not data:
        print("Không có dữ liệu dự báo nào để lưu trong tuần này.")
        return

    with engine.begin() as conn:
        conn.execute(query, data)

    print(f"✅ Đã cập nhật mục tiêu dự báo cho {len(data)} SKU (Cơ chế Snapshot ready)")


def save_classification(df_classification):
    if df_classification.empty:
        print("❌ Không có dữ liệu classification")
        return

    try:
        with engine.begin() as conn:
            data = []
            for _, row in df_classification.iterrows():
                data.append({
                    "product_id": int(row["product_id"]),
                    "abc_class": row["ABC"],
                    "xyz_class": row["XYZ"]
                })

            query = text("""
                INSERT INTO product_classifications (
                    product_id, abc_class, xyz_class, updated_at
                )
                VALUES (
                    :product_id, :abc_class, :xyz_class, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    abc_class = VALUES(abc_class),
                    xyz_class = VALUES(xyz_class),
                    updated_at = NOW()
            """)
            conn.execute(query, data)
        print(f"✅ Saved {len(data)} classification records")

    except Exception as e:
        print("❌ Lỗi khi save classifications:", e)