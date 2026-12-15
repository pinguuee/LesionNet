from pathlib import Path

import timm
import torch
import torch.nn as nn
from PIL import Image
from torchvision import transforms


CLASS_NAMES = ["Non-cancerous", "Pre-cancerous", "Cancerous"]
IMAGE_SIZE = 300
Image.MAX_IMAGE_PIXELS = 25_000_000


class CNNBiLSTM(nn.Module):
    def __init__(self) -> None:
        super().__init__()
        self.cnn_features = timm.create_model(
            "efficientnet_b0",
            pretrained=False,
            num_classes=0,
        )
        self.bilstm = nn.LSTM(
            input_size=1280,
            hidden_size=128,
            num_layers=1,
            batch_first=True,
            bidirectional=True,
        )
        self.dropout = nn.Dropout(0.3)
        self.fc = nn.Linear(256, len(CLASS_NAMES))

    def forward(self, image: torch.Tensor) -> torch.Tensor:
        features = self.cnn_features.forward_features(image)
        batch_size, channels, height, width = features.shape
        sequence = (
            features.permute(0, 2, 3, 1)
            .contiguous()
            .view(batch_size, height * width, channels)
        )
        lstm_output, _ = self.bilstm(sequence)
        return self.fc(self.dropout(lstm_output.mean(dim=1)))


class SkinLesionClassifier:
    def __init__(self, checkpoint_path: Path) -> None:
        if not checkpoint_path.is_file():
            raise FileNotFoundError(f"Model checkpoint not found: {checkpoint_path}")

        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
        self.model = CNNBiLSTM().to(self.device)
        state_dict = torch.load(
            checkpoint_path,
            map_location=self.device,
            weights_only=True,
        )
        self.model.load_state_dict(state_dict, strict=True)
        self.model.eval()
        self.preprocessing = transforms.Compose(
            [
                transforms.Resize((IMAGE_SIZE, IMAGE_SIZE)),
                transforms.ToTensor(),
                transforms.Normalize(
                    mean=[0.485, 0.456, 0.406],
                    std=[0.229, 0.224, 0.225],
                ),
            ]
        )

    def predict(self, image: Image.Image) -> dict[str, object]:
        input_tensor = self.preprocessing(image.convert("RGB")).unsqueeze(0)

        with torch.inference_mode():
            probabilities = torch.softmax(
                self.model(input_tensor.to(self.device)),
                dim=1,
            )[0]

        scores = probabilities.cpu().tolist()
        predicted_index = int(probabilities.argmax().item())

        return {
            "label": CLASS_NAMES[predicted_index],
            "confidence": scores[predicted_index],
            "probabilities": dict(zip(CLASS_NAMES, scores, strict=True)),
        }
