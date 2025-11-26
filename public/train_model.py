import tensorflow as tf
import numpy as np
import os
import cv2
import matplotlib.pyplot as plt

# 📌 Định nghĩa đường dẫn dữ liệu & dự án
data_path = "D:/nlcs/archive"  # Đường dẫn chứa dữ liệu huấn luyện
project_path = "D:/nlcs/Da/public"  # Đường dẫn lưu mô hình sau khi huấn luyện

# 📌 Danh sách nhãn chi tiết
fashion_mnist_labels_vi = [
    "Áo thun cổ tròn", "Áo thun cổ tim", "Áo sơ mi tay ngắn", "Áo sơ mi tay dài", "Áo len cổ lọ",
    "Áo len cổ tròn", "Váy xòe", "Quần jean dáng ôm", "Quần jean ống rộng",
    "Quần short nam",  "Giày sneaker", "Giày cao gót",
    "Dép lê", "Túi xách da", "Túi xách vải bố", "Bốt cao cổ nữ",
    "Bốt cổ thấp nam", "Mũ lưỡi trai", "Mũ len", "Áo khoác gió", "Áo khoác da",
    "Áo hoodie",  "Quần thể thao nam", "Quần thể thao nữ", "Váy maxi"
]
num_classes = len(fashion_mnist_labels_vi)

# 📌 Đọc dữ liệu huấn luyện
def read_idx(file_path):
    with open(file_path, 'rb') as f:
        magic_number = int.from_bytes(f.read(4), byteorder='big')
        num_items = int.from_bytes(f.read(4), byteorder='big')

        if magic_number == 2051:
            rows = int.from_bytes(f.read(4), byteorder='big')
            cols = int.from_bytes(f.read(4), byteorder='big')
            data = np.frombuffer(f.read(), dtype=np.uint8).reshape((num_items, rows, cols, 1))
        elif magic_number == 2049:
            data = np.frombuffer(f.read(), dtype=np.uint8)
        else:
            raise ValueError("Tệp IDX không hợp lệ!")
    return data

# 📌 Đọc ảnh và nhãn
image_path = os.path.join(data_path, "train-images-idx3-ubyte")
label_path = os.path.join(data_path, "train-labels-idx1-ubyte")

train_images = read_idx(image_path)
train_labels = read_idx(label_path)

# 📌 Tiền xử lý dữ liệu
train_images_rgb = np.repeat(train_images, 3, axis=-1)
train_images_resized = tf.image.resize(train_images_rgb, (32, 32)) / 255.0

# 📌 Thêm Data Augmentation
data_augmentation = tf.keras.Sequential([
    tf.keras.layers.RandomFlip("horizontal"),
    tf.keras.layers.RandomRotation(0.1),
    tf.keras.layers.RandomZoom(0.1)
])
train_images_augmented = data_augmentation(train_images_resized)

# 📌 Xây dựng mô hình ResNet50
base_model = tf.keras.applications.ResNet50(weights='imagenet', include_top=False, input_shape=(32, 32, 3))
base_model.trainable = True

model = tf.keras.Sequential([
    base_model,
    tf.keras.layers.GlobalAveragePooling2D(),
    tf.keras.layers.Dense(512, activation='relu'),
    tf.keras.layers.Dropout(0.5),
    tf.keras.layers.Dense(256, activation='relu'),
    tf.keras.layers.Dropout(0.5),
    tf.keras.layers.Dense(num_classes, activation='softmax')
])

# 📌 Biên dịch mô hình với Learning Rate Decay
lr_schedule = tf.keras.optimizers.schedules.ExponentialDecay(0.0001, decay_steps=10000, decay_rate=0.9)
optimizer = tf.keras.optimizers.Adam(learning_rate=lr_schedule)

model.compile(optimizer=optimizer, loss='sparse_categorical_crossentropy', metrics=['accuracy'])

# 📌 Huấn luyện mô hình
early_stopping = tf.keras.callbacks.EarlyStopping(monitor='val_loss', patience=5, restore_best_weights=True)
model.fit(train_images_augmented, train_labels, epochs=15, batch_size=32, validation_split=0.2, callbacks=[early_stopping])

# 📌 Lưu mô hình
model.save(os.path.join(project_path, "fashion_mnist_resnet50_30labels.h5"))
print("✅ Mô hình đã được huấn luyện và lưu thành công!")
