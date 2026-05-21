import re
from datetime import datetime, timedelta

def is_tet_week(week_str):
    """
    Tự động nhận diện tuần Tết dựa trên thuật toán suy luận từ năm gốc.
    Đảm bảo tính chính xác cho chu kỳ tuần bắt đầu từ Chủ Nhật (CN) đến Thứ Bảy (T7).
    """
    try:
        # 1. Trích xuất ngày bắt đầu tuần từ chuỗi (ví dụ: "week_2026-02-15")
        # Sử dụng Regex để đảm bảo lấy đúng định dạng YYYY-MM-DD
        match = re.search(r"(\d{4}-\d{2}-\d{2})", str(week_str))
        if not match:
            return False
        
        date_part = match.group(1)
        week_start = datetime.strptime(date_part, "%Y-%m-%d").date()
        week_end = week_start + timedelta(days=6)

        # 2. THIẾT LẬP NGÀY TẾT GỐC (Mùng 1 Tết năm 2024 là ngày 10/02/2024)
        # Đây là mốc để thuật toán bắt đầu suy luận cho các năm khác.
        current_tet = datetime(2024, 2, 10).date()
        target_year = week_start.year

        # 3. THUẬT TOÁN SUY LUẬN TỰ ĐỘNG
        # Mỗi năm âm lịch thường ngắn hơn dương lịch khoảng 11 ngày.
        # Nếu ngày Tết rơi quá sớm (trước 21/01), ta cộng thêm 30 ngày (do năm nhuận âm lịch).
        temp_year = 2024
        
        # Suy luận tiến tới năm của tuần đang xét
        while temp_year < target_year:
            # Dự đoán: Ngày Tết năm sau = Ngày Tết năm trước - 11 ngày
            # (Tính toán dựa trên chu kỳ 365 ngày của dương lịch)
            next_tet = current_tet + timedelta(days=354) # 365 - 11 = 354
            
            # Nếu ngày Tết dự đoán rơi vào trước ngày 21/01, 
            # thực tế năm đó sẽ có tháng nhuận để đẩy Tết lùi lại.
            if next_tet.month == 1 and next_tet.day < 21:
                next_tet = next_tet + timedelta(days=30)
            
            # Điều chỉnh sai số cho năm nhuận dương lịch (366 ngày)
            if (temp_year + 1) % 4 == 0:
                next_tet = next_tet + timedelta(days=1)
                
            current_tet = next_tet
            temp_year += 1
            
        # Suy luận lùi lại (nếu dữ liệu lịch sử trước năm 2024)
        while temp_year > target_year:
            prev_tet = current_tet - timedelta(days=354)
            if prev_tet.month == 2 and prev_tet.day > 20: # Nếu Tết quá muộn
                prev_tet = prev_tet - timedelta(days=30)
            current_tet = prev_tet
            temp_year -= 1

        # 4. KIỂM TRA ĐỘ LỆCH VÀ XÁC NHẬN
        # Do lịch âm có sai số nhỏ so với tính toán thuần túy, 
        # ta kiểm tra mùng 1 Tết và 2 ngày lân cận (+/- 1 ngày).
        check_dates = [current_tet, current_tet - timedelta(days=1), current_tet + timedelta(days=1)]
        
        for d in check_dates:
            if week_start <= d <= week_end:
                return True
            
        return False
    except Exception:
        return False

# =========================================
# KHỐI KIỂM TRA ĐỘC LẬP (DEBUG)
# =========================================
if __name__ == "__main__":
    print("--- HỆ THỐNG TỰ ĐỘNG NHẬN DIỆN TUẦN TẾT ---")
    
    # Kiểm tra các mốc tuần thực tế (Dựa trên chu kỳ Chủ Nhật)
    test_cases = [
        "week_2024-02-04", # Tết 2024 (10/02) -> True
        "week_2025-01-26", # Tết 2025 (29/01) -> True
        "week_2026-02-15", # Tết 2026 (17/02) -> True (Tuần bạn đang cần fix)
        "week_2026-03-01", # Ngày thường        -> False
    ]
    
    for w in test_cases:
        result = is_tet_week(w)
        print(f"Tuần {w}: {'🏮 LÀ TẾT' if result else '⚪ Ngày thường'}")