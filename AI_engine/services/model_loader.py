from sqlalchemy import text
from database import engine

class ModelLoader:
    def get_best_model(self, product_id):
        query = text("""
            SELECT best_model
            FROM product_forecast_models
            WHERE product_id = :pid
            AND is_active = 1
            LIMIT 1
        """)

        with engine.begin() as conn:
            row = conn.execute(
                query,
                {"pid": product_id}
            ).fetchone()

        if row is None:
            return None

        return row[0]