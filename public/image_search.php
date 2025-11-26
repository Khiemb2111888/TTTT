<?php
// Kiểm tra nếu có ảnh được gửi lên
if (isset($_FILES['image'])) {
    $image = $_FILES['image'];

    // Kiểm tra lỗi tải file
    if ($image['error'] === UPLOAD_ERR_OK) {
        $imagePath = '/path/to/save/' . $image['name'];
        move_uploaded_file($image['tmp_name'], $imagePath); // Lưu ảnh vào thư mục mong muốn

        // Gọi mô hình Python hoặc sử dụng thư viện để phân tích ảnh và dự đoán nhãn
        // Ví dụ sử dụng Python (gọi từ PHP)
        $command = escapeshellcmd("python3 /path/to/predict.py --image $imagePath");
        $output = shell_exec($command);  // Lấy kết quả từ Python
        $predictedClass = trim($output);  // Loại bỏ các ký tự thừa

        // Kiểm tra đầu ra
        if (!$predictedClass) {
            echo json_encode(['status' => 'error', 'message' => 'Không có nhãn sản phẩm']);
        } else {
            echo json_encode(['status' => 'success', 'product' => $predictedClass]);
        }


        // Trả lại kết quả cho frontend

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi tải ảnh']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Không có ảnh']);
}
