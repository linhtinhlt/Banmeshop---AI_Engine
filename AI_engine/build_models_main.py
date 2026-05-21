from database import get_inventory_data
from services.data_preprocessor import preprocess_inventory
from services.segmentation import classify_abc_xyz

from build_best_model_map import main


def run():

    print("🚀 BUILD BEST MODELS FROM DATABASE")

    # 1. lấy raw từ DB
    raw_df = get_inventory_data()

    if raw_df.empty:
        print("❌ Không có dữ liệu DB")
        return

    # 2. preprocess
    df = preprocess_inventory(
        raw_df
    )

    if df.empty:
        print("❌ Data sau preprocess rỗng")
        return

    # 3. chia nhóm ABC XYZ
    class_df = classify_abc_xyz(
        df
    )

    if class_df.empty:
        print("❌ Classification rỗng")
        return

    print(
        f"📦 Total products: {len(class_df)}"
    )

    # 4. build + save DB
    main(
        df,
        class_df
    )

    print("✅ DONE")


if __name__ == "__main__":
    run()