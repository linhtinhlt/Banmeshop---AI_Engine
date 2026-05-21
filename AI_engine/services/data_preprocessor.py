import pandas as pd

def preprocess_inventory(df: pd.DataFrame) -> pd.DataFrame:
    if df is None or df.empty:
        return pd.DataFrame(columns=["product_id", "week", "demand_qty", "profit"])

    df = df.copy()

    # 1. DATE FORMAT
    df["day_date"] = pd.to_datetime(df["day_date"], errors="coerce")
    df = df.dropna(subset=["day_date"])

    # 2. CREATE WEEK
    df["week_start"] = df["day_date"] - pd.to_timedelta(df["day_date"].dt.weekday, unit="D")
    df["week"] = df["week_start"].dt.strftime("week_%Y-%m-%d")

    # 3. CLEAN DATA
    df["demand_qty"] = df.get("demand_qty", 0)
    df["demand_qty"] = df["demand_qty"].fillna(0)
    df["profit"] = df.get("profit", 0)
    df["profit"] = df["profit"].fillna(0)

    # 4. GROUP BY WEEK
    df_week = (
        df.groupby(["product_id", "week"], as_index=False)
        .agg({"demand_qty": "sum", "profit": "sum"})
    )

    # 5. FILL FULL GRID
    all_products = df["product_id"].dropna().unique()
    all_weeks = sorted(df["week"].dropna().unique())
    full_index = pd.MultiIndex.from_product(
        [all_products, all_weeks], names=["product_id", "week"]
    )
    df_week = (
        df_week.set_index(["product_id", "week"])
        .reindex(full_index, fill_value=0)
        .reset_index()
    )

    # 6. SORT & TIME FEATURES
    df_week = df_week.sort_values(["product_id", "week"])
    df_week["week_date"] = pd.to_datetime(df_week["week"].str.replace("week_", ""))
    df_week["month"] = df_week["week_date"].dt.month
    df_week["quarter"] = df_week["week_date"].dt.quarter

    return df_week.reset_index(drop=True)