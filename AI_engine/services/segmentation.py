# ABC-XYZ classification
import pandas as pd


ABC_WINDOW = 52 
XYZ_WINDOW = 12  


def classify_abc_xyz(df: pd.DataFrame) -> pd.DataFrame:
    """
    ABC:
        - Dựa trên profit contribution
        - Rolling window = 26 weeks

    XYZ:
        - Dựa trên sale frequency
        - Rolling window = 26 weeks

    Output:
        product_id | ABC | XYZ | Group
    """

    # =====================================
    # CHECK DATA
    # =====================================
    if df.empty:
        return pd.DataFrame(
            columns=["product_id", "ABC", "XYZ", "Group"]
        )

    if "week" not in df.columns:
        raise ValueError("❌ Missing column 'week'")

    df = df.copy()

    df["profit"] = df["profit"].fillna(0)
    df["demand_qty"] = df["demand_qty"].fillna(0)

    all_weeks = sorted(df["week"].unique())

    # =====================================
    # ABC → 26 WEEKS
    # =====================================
    abc_window = min(ABC_WINDOW, len(all_weeks))
    abc_weeks = all_weeks[-abc_window:]

    abc_source = (
        df[df["week"].isin(abc_weeks)]
        .copy()
    )

    abc_df = (
        abc_source.groupby("product_id")["profit"]
        .sum()
        .reset_index()
        .rename(columns={
            "profit": "total_profit"
        })
    )

    positive = abc_df[
        abc_df["total_profit"] > 0
    ].copy()

    negative_or_zero = abc_df[
        abc_df["total_profit"] <= 0
    ].copy()

    positive = positive.sort_values(
        by="total_profit",
        ascending=False
    )

    total_profit = positive["total_profit"].sum()

    if total_profit > 0:
        positive["cum_pct"] = (
            positive["total_profit"].cumsum()
            / total_profit
        )
    else:
        positive["cum_pct"] = 0

    def classify_abc(cum_pct):

        if cum_pct <= 0.80:
            return "A"

        elif cum_pct <= 0.95:
            return "B"

        return "C"

    positive["ABC"] = (
        positive["cum_pct"]
        .apply(classify_abc)
    )

    negative_or_zero["ABC"] = "C"

    abc_result = pd.concat(
        [positive, negative_or_zero],
        ignore_index=True
    )

    # =====================================
    # XYZ → 12 WEEKS
    # =====================================
    xyz_window = min(XYZ_WINDOW, len(all_weeks))
    xyz_weeks = all_weeks[-xyz_window:]

    xyz_source = (
        df[df["week"].isin(xyz_weeks)]
        .copy()
    )

    total_xyz_weeks = len(xyz_weeks)

    xyz_rows = []

    for product_id in xyz_source["product_id"].unique():

        product_data = xyz_source[
            xyz_source["product_id"] == product_id
        ]

        weekly_sales = (
            product_data
            .set_index("week")["demand_qty"]
            .reindex(
                xyz_weeks,
                fill_value=0
            )
        )

        weeks_with_sales = (
            weekly_sales > 0
        ).sum()

        sale_ratio = (
            weeks_with_sales / total_xyz_weeks
            if total_xyz_weeks > 0
            else 0
        )

        if sale_ratio >= 0.60:
            xyz = "X"

        elif sale_ratio >= 0.40:
            xyz = "Y"

        else:
            xyz = "Z"

        xyz_rows.append({
            "product_id": product_id,
            "XYZ": xyz,
            "sale_ratio": round(
                sale_ratio,
                4
            )
        })

    xyz_result = pd.DataFrame(
        xyz_rows
    )

    # =====================================
    # MERGE
    # =====================================
    result = (
        abc_result[
            ["product_id", "ABC"]
        ]
        .merge(
            xyz_result[
                ["product_id", "XYZ"]
            ],
            on="product_id",
            how="left"
        )
    )

    result["XYZ"] = (
        result["XYZ"]
        .fillna("Z")
    )

    result["Group"] = (
        result["ABC"]
        + result["XYZ"]
    )

    return result