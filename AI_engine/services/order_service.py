import math
import numpy as np


class OrderService:

    # ==========================
    # Service level theo nhóm
    # ==========================
    SERVICE_LEVEL = {

        # A: lợi nhuận cao
        "AX": 2.05,
        "AY": 1.88,
        "AZ": 2.05,

        # B: trung bình
        "BX": 2.05,
        "BY": 1.88,
       

        # C: thấp
        "CX": 2.05,
        "CY": 1.88,
       
    }

    def calculate_safety_stock(
        self,
        df,
        product_id,
        group
    ):
        """
        Tính tồn kho an toàn.
        Forecast theo tuần.
        Lead time thực tế = 1 ngày = 1/7 tuần.
        """

        group = str(
            group
        ).upper()

        # ==========================
        # Nhóm Z không giữ safety stock
        # ==========================
        if group.endswith(
            "Z"
        ):
            return 0

        # ==========================
        # Lấy lịch sử demand
        # ==========================
        history = df[
            df["product_id"] == product_id
        ][
            "demand_qty"
        ].values

        if len(
            history
        ) < 4:
            return 0

        # ==========================
        # 12 tuần gần nhất
        # ==========================
        recent_history = history[-12:]

        sigma = np.std(
            recent_history
        )

        # ==========================
        # Service level theo nhóm
        # ==========================
        z_score = self.SERVICE_LEVEL.get(
            group,
            1.65
        )

        # ==========================
        # Lead time = 1 ngày
        # 1/7 tuần
        # ==========================
        lead_time = 1 / 7

        # ==========================
        # Safety Stock
        # ==========================
        ss = (
            z_score
            * sigma
            * math.sqrt(
                lead_time
            )
        )

        return int(
            math.ceil(
                ss
            )
        )

    def suggest_order(
        self,
        df,
        product_id,
        forecast,
        group,
        opening_stock=0
    ):

        if forecast is None:
            forecast = 0

        group = str(
            group
        ).upper()

        if len(
            group
        ) < 2:
            group = "ZZ"

        opening_stock = int(
            opening_stock or 0
        )

        # ==========================
        # BZ CZ không đặt tồn
        # ==========================
        if group in [
            "BZ",
            "CZ"
        ]:

            signal = int(
                forecast
            )

            return {
                "product_id": product_id,
                "group": group,
                "forecast": signal,
                "safety_stock": 0,
                "opening_stock": opening_stock,
                "target_level": 0,
                "order_qty": 0
            }

        # ==========================
        # Safety Stock
        # ==========================
        safety_stock = self.calculate_safety_stock(
            df,
            product_id,
            group
        )

        # ==========================
        # Forecast
        # ==========================
        forecast_qty = int(
            math.ceil(
                float(
                    forecast
                )
            )
        )

        # ==========================
        # Target
        # ==========================
        target = (
            forecast_qty
            + safety_stock
        )

        # ==========================
        # Order
        # ==========================
        order = max(
            0,
            target
            - opening_stock
        )

        final_order = int(
            math.ceil(
                order
            )
        )

        return {
            "product_id": product_id,
            "group": group,
            "forecast": forecast_qty,
            "safety_stock": safety_stock,
            "opening_stock": opening_stock,
            "target_level": target,
            "order_qty": final_order
        }