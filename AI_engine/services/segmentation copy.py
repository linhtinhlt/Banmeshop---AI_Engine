# ABC-XYZ classification
import pandas as pd


def classify_abc_xyz(df: pd.DataFrame) -> pd.DataFrame:
    """
    ABC: theo profit
    XYZ: theo tần suất bán (sale ratio)
    """

    # =============================
    # CHECK DATA
    # =============================
    if df.empty:
        return pd.DataFrame(columns=["product_id", "ABC", "XYZ", "Group"])

    df = df.copy()

    # ⚠️ phải có week
    if "week" not in df.columns:
        raise ValueError("❌ Thiếu cột 'week' - cần preprocess trước")
    all_weeks = sorted(df["week"].unique())
    window = min(52, len(all_weeks))
    recent_weeks = all_weeks[-window:]
    df = df[
        df["week"].isin(recent_weeks)
    ].copy()
    df["profit"] = df["profit"].fillna(0)
    df["demand_qty"] = df["demand_qty"].fillna(0)

    # =============================
    # ABC (theo PROFIT)
    # =============================
    abc_df = (
        df.groupby("product_id")["profit"]
        .sum()
        .reset_index()
        .rename(columns={"profit": "total_profit"})
    )

    positive = abc_df[abc_df["total_profit"] > 0].copy()
    zero = abc_df[abc_df["total_profit"] <= 0].copy()

    # Sort giảm dần
    positive = positive.sort_values("total_profit", ascending=False)

    total_profit_sum = positive["total_profit"].sum()

    if total_profit_sum > 0:
        positive["cum_pct"] = (
            positive["total_profit"].cumsum() / total_profit_sum
        )
    else:
        positive["cum_pct"] = 0

    def classify_abc(x):
        if x <= 0.80:
            return "A"
        elif x <= 0.95:
            return "B"
        else:
            return "C"

    positive["ABC"] = positive["cum_pct"].apply(classify_abc)
    zero["ABC"] = "C"

    abc_df = pd.concat([positive, zero], ignore_index=True)

    # =============================
    # XYZ (theo SALE RATIO)
    # =============================

    # ⚠️ đảm bảo week đã tồn tại
    if "week" not in df.columns:
        raise ValueError("❌ Thiếu cột 'week' - cần preprocess trước")

    all_weeks = sorted(df["week"].unique())
    total_weeks = len(all_weeks)

    xyz_list = []

    for pid in df["product_id"].unique():

        group = df[df["product_id"] == pid]

        # fill missing tuần = 0 demand
        sales_series = (
            group.set_index("week")["demand_qty"]
            .reindex(all_weeks, fill_value=0)
        )

        weeks_with_sale = (sales_series > 0).sum()

        sale_ratio = (
            weeks_with_sale / total_weeks
            if total_weeks > 0 else 0
        )

        if sale_ratio >= 0.6:
            xyz = "X"
        elif sale_ratio >= 0.4:
            xyz = "Y"
        else:
            xyz = "Z"

        xyz_list.append({
            "product_id": pid,
            "XYZ": xyz
        })

    xyz_df = pd.DataFrame(xyz_list)

    # =============================
    # MERGE
    # =============================
    result = (
        abc_df[["product_id", "ABC"]]
        .merge(xyz_df, on="product_id", how="left")
    )

    result["XYZ"] = result["XYZ"].fillna("Z")
    result["Group"] = result["ABC"] + result["XYZ"]

    return result