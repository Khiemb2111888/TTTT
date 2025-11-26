import argparse
import tensorflow as tf
import numpy as np
import cv2

# Đặt chế độ không hiển thị thông báo tiến trình
import os
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'  # Tắt thông báo không cần thiết từ TensorFlow

# Đường dẫn mô hình đã huấn luyện
model_path = "D:/nlcs/Da/public/fashion_mnist_resnet50_30label.h5"
model = tf.keras.models.load_model(model_path)

# Danh sách nhãn tiếng Việt
fashion_mnist_labels_vi = [
    "Áo thun cổ tròn", "Áo thun cổ tim", "Túi xách da", "Áo sơ mi tay dài", "Áo len cổ lọ",
    "Áo len cổ tròn", "Váy xòe", "Quần jean dáng ôm", "Quần jean ống rộng",
    "Quần short nam", "Giày sneaker", "Giày cao gót",
    "Dép lê", "Áo sơ mi tay ngắn", "Túi xách vải bố", "Bốt cao cổ nữ",
    "Bốt cổ thấp nam", "Mũ lưỡi trai", "Mũ len", "Áo khoác gió", "Áo khoác da",
    "Áo hoodie", "Quần thể thao nam", "Quần thể thao nữ", "Váy maxi", "Đầm dài", "Váy ngắn", "Váy hai dây", "Boots", "Áo dài",
]

# Hàm tiền xử lý ảnh
def preprocess_image(image_path):
    img = cv2.imread(image_path)
    img = cv2.resize(img, (64, 64))  # Resize ảnh về 64x64
    img = img.astype("float32") / 255.0  # Chuẩn hóa ảnh
    img = np.expand_dims(img, axis=0)  # Thêm batch dimension
    return img

# Hàm dự đoán ảnh sản phẩm
def predict_product(image_path):
    img_array = preprocess_image(image_path)
    prediction = model.predict(img_array)
    predicted_class = np.argmax(prediction)
    return fashion_mnist_labels_vi[predicted_class]

# Nhận ảnh từ tham số dòng lệnh
if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument('--image', required=True, help="Đường dẫn đến ảnh sản phẩm")
    args = parser.parse_args()

    result = predict_product(args.image)

    # Trả về kết quả dự đoán dưới dạng chuỗi (string)
    print(result)  # Chỉ in ra nhãn sản phẩm, không in thông tin khác
