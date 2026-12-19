import numpy as np
import pandas as pd
from sklearn.base import BaseEstimator, TransformerMixin
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import FunctionTransformer, OneHotEncoder, RobustScaler


class IQRClipper(BaseEstimator, TransformerMixin):
    def __init__(self, factor=1.5):
        self.factor = factor
    def fit(self, X, y=None):
        if hasattr(X, "columns"):
            self.feature_names_in_ = np.asarray(X.columns, dtype=object)
        x_arr = np.asarray(X, dtype=float)
        self.n_features_in_ = x_arr.shape[1]
        q1 = np.nanpercentile(x_arr, 25, axis=0)
        q3 = np.nanpercentile(x_arr, 75, axis=0)
        iqr = q3 - q1
        self.lower_ = q1 - self.factor * iqr
        self.upper_ = q3 + self.factor * iqr
        return self
    def transform(self, X):
        x_arr = np.asarray(X, dtype=float)
        return np.clip(x_arr, self.lower_, self.upper_)
    def get_feature_names_out(self, input_features=None):
        if input_features is not None:
            return np.asarray(input_features, dtype=object)
        return getattr(self, "feature_names_in_", np.array([], dtype=object))
def add_features(df: pd.DataFrame) -> pd.DataFrame:
    df_out = df.copy()
    if {"hypertension", "heart_disease"}.issubset(df_out.columns):
        df_out["cardio_metabolic_risk"] = (
            df_out["hypertension"].fillna(0) + df_out["heart_disease"].fillna(0)
        )
    return df_out
def clean_text_cols(df: pd.DataFrame) -> pd.DataFrame:
    df_out = pd.DataFrame(df).copy()
    for col in df_out.columns:
        if df_out[col].dtype in ["object", "category", "string"]:
            mask = df_out[col].notna()
            df_out.loc[mask, col] = (
                df_out.loc[mask, col].astype(str).str.strip().str.lower()
            )
    return df_out
numeric_pipeline = Pipeline(
    steps=[
        ("imputer", SimpleImputer(strategy="median").set_output(transform="pandas")),
        ("clipper", IQRClipper(factor=3.0)),
        ("scaler", RobustScaler()),
    ]
)
categorical_pipeline = Pipeline(
    steps=[
        ("clean_text", FunctionTransformer(clean_text_cols, validate=False,feature_names_out="one-to-one")),
        ("imputer", SimpleImputer(strategy="most_frequent")),
        (
            "encoder",
            OneHotEncoder(
                drop="first", handle_unknown="ignore", sparse_output=False
            ),
        ),
    ]
)
def select_datatypes(df: pd.DataFrame, target_col: str | None = None):
    numeric_var = []
    categoric_var = []
    for col in df.columns:
        if col == target_col:
            continue
        dtype = df[col].dtype
        if dtype in ["object", "category", "string", "bool"]:
            categoric_var.append(col)
        elif pd.api.types.is_integer_dtype(dtype) and df[col].nunique() <= 10:
            categoric_var.append(col)
        else:
            numeric_var.append(col)
    return numeric_var, categoric_var
def create_preprocessor(df: pd.DataFrame, target_col: str = "diabetes") -> ColumnTransformer:
    df_with_feat = add_features(df)
    numeric_var, categoric_var = select_datatypes(df_with_feat, target_col=target_col)

    return ColumnTransformer(
        transformers=[
            ("num", numeric_pipeline, numeric_var),
            ("cat", categorical_pipeline, categoric_var),
        ],
        remainder="drop",
    )