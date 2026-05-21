from services.model_selection_service import ModelSelectionService
from services.model_repository_service import ModelRepositoryService
import pandas as pd

def main(df, class_df):
    """
    Nhận dữ liệu trực tiếp từ Pipeline để tìm và lưu Best Model vào DB
    """
    if df.empty or class_df.empty:
        print("⚠️ Dữ liệu rỗng, bỏ qua build model")
        return

    # 1. Chạy đánh giá chọn model tốt nhất
    selector = ModelSelectionService()
    final_best_models = selector.evaluate_and_save(df, class_df)

    # 2. Lưu trực tiếp vào Database bảng product_forecast_models
    repo = ModelRepositoryService()
    repo.save(final_best_models)
    
    print(f"✅ Đã cập nhật {len(final_best_models)} mô hình vào Database!")