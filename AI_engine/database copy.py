from sqlalchemy import create_engine
import pandas as pd

DB_URL = "mysql+pymysql://root:@localhost:3306/khoaluan"
engine = create_engine(DB_URL)


# =========================================
# 🔥 DATA TRAIN (DÙNG CHO MODEL)
# =========================================
def get_inventory_data():

    query = """
    SELECT 
        w.product_id,
        DATE(w.created_at) as day_date,
        SUM(w.quantity) as demand_qty,
        SUM(ABS(w.benefit) * w.quantity) as profit
    FROM warehouseout_details w
    INNER JOIN products p ON w.product_id = p.id
    GROUP BY w.product_id, DATE(w.created_at)
    ORDER BY w.product_id, day_date
    """

    return pd.read_sql(query, engine)


# =========================================
# 🔥 ACTUAL CHUẨN (GIỐNG PHP)
# =========================================
def get_actual_by_range(start, end):

    query = f"""
    SELECT 
        product_id,
        SUM(quantity) as demand_qty
    FROM warehouseout_details
    WHERE doc_type = 'wo'
      AND created_at BETWEEN '{start}' AND '{end}'
    GROUP BY product_id
    """

    return pd.read_sql(query, engine)


# =========================================
# 🔥 STOCK SNAPSHOT
# =========================================
def get_stock_snapshot(datetime_str):

    query = f"""
    SELECT i.product_id, i.quantity
    FROM inventories i
    JOIN (
        SELECT product_id, MAX(created_at) as max_date
        FROM inventories
        WHERE created_at <= '{datetime_str}'
        GROUP BY product_id
    ) latest
    ON i.product_id = latest.product_id
    AND i.created_at = latest.max_date
    """

    return pd.read_sql(query, engine)


def get_opening_stock_map(datetime_str):
    df = get_stock_snapshot(datetime_str)
    return dict(zip(df["product_id"], df["quantity"])) if not df.empty else {}


def get_opening_stock(product_id, stock_map):
    return stock_map.get(product_id, 0)

# =========================================
# 🔥 BUSINESS KPI
# DỮ LIỆU GIÁ + LỢI NHUẬN THEO NGÀY
# =========================================
def get_sales_business_data():

    query = """
    SELECT

        product_id,

        DATE(created_at) as day_date,

        SUM(quantity) as demand_qty,

        AVG(price) as price,

        SUM(benefit) as benefit

    FROM warehouseout_details

    WHERE doc_type = 'wo'

    GROUP BY

        product_id,

        DATE(created_at)

    ORDER BY

        product_id,

        day_date
    """

    return pd.read_sql(
        query,
        engine
    )