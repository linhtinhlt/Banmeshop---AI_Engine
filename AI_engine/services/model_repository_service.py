import pandas as pd
from sqlalchemy import text
from database import engine

class ModelRepositoryService:

    def save(
        self,
        df
    ):

        if df.empty:
            return

        query = text("""

            INSERT INTO
            product_forecast_models (

                product_id,

                product_group,

                best_model,

                metric_name,

                metric_score,

                trained_at,

                is_active,

                created_at,

                updated_at
            )

            VALUES (

                :product_id,

                :product_group,

                :best_model,

                :metric_name,

                :metric_score,

                NOW(),

                1,

                NOW(),

                NOW()
            )

            ON DUPLICATE KEY UPDATE

                product_group =
                VALUES(
                    product_group
                ),

                best_model =
                VALUES(
                    best_model
                ),

                metric_name =
                VALUES(
                    metric_name
                ),

                metric_score =
                VALUES(
                    metric_score
                ),

                trained_at =
                NOW(),

                updated_at =
                NOW()
        """)

        rows = (
            df.to_dict(
                "records"
            )
        )

        with engine.begin() as conn:

            conn.execute(
                query,
                rows
            )

        print(
            f"saved {len(rows)} models"
        )