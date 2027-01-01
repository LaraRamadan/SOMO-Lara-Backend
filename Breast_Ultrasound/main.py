
from fastapi import FastAPI, UploadFile, File, HTTPException
from ultralytics import YOLO
from PIL import Image
import io

app = FastAPI(title="Breast Ultrasound Detection API")

# Load trained model
model = YOLO("best.pt")

CLASS_NAMES = {
    0: "benign",
    1: "malignant"
}

@app.get("/")
def home():
    return {"message": "Breast Ultrasound API is running"}

@app.post("/predict")
async def predict(file: UploadFile = File(...)):

    if not file.content_type or not file.content_type.startswith("image/"):
        raise HTTPException(
            status_code=400,
            detail="Please upload a valid image."
        )

    try:
        image_bytes = await file.read()
        image = Image.open(io.BytesIO(image_bytes)).convert("RGB")

        results = model.predict(
            source=image,
            imgsz=640,
            conf=0.25,
            verbose=False
        )

        predictions = []

        for result in results:
            for box in result.boxes:
                class_id = int(box.cls.item())

                predictions.append({
                    "class_id": class_id,
                    "class_name": CLASS_NAMES[class_id],
                    "confidence": float(box.conf.item()),
                    "bounding_box": [
                        float(x) for x in box.xyxy[0].tolist()
                    ]
                })

        return {
            "success": True,
            "predictions": predictions
        }

    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))
