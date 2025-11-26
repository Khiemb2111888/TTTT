<?php

namespace LVTN;

use PDO;

class User
{
    private ?PDO $db;
    private $user_id;
    private $username;
    private $password;
    private $email;
    private $phone;
    private $gender;
    private $dob;
    private $avatar;
    private $role;
    private $created_at;
    private $updated_at;
    private $address;

    // Constructor nhận đối tượng PDO để thao tác với cơ sở dữ liệu
    public function __construct(?PDO $pdo)
    {
        $this->db = $pdo;
    }

    public function addUser($username, $password, $email, $phone, $gender = null, $dob = null, $avatar = null, $role = 'customer', $address = null): string
    {
        // Tạo user_id với dạng 'ND' + chuỗi ngẫu nhiên
        $userId = 'ND' . uniqid();

        // Mã hóa mật khẩu trước khi lưu vào cơ sở dữ liệu
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Chuẩn bị câu lệnh SQL để thêm người dùng vào bảng
        $query = "INSERT INTO user (user_id, username, password, email, phone, gender, dob, avatar, role, address) 
                  VALUES (:user_id, :username, :password, :email, :phone, :gender, :dob, :avatar, :role, :address)";

        // Thực hiện câu lệnh SQL
        $stmt = $this->db->prepare($query);

        // Bind các tham số vào câu lệnh SQL
        $stmt->bindParam(':user_id', $userId); // Thêm user_id vào bindParam
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':dob', $dob);
        $stmt->bindParam(':avatar', $avatar);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':address', $address);

        // Thực thi câu lệnh và kiểm tra xem có thành công không
        if ($stmt->execute()) {
            // Nếu thành công, trả về user_id đã tạo
            return $userId;
        } else {
            // Nếu có lỗi, trả về chuỗi rỗng hoặc false
            return '';
        }
    }



    public function updateUser($user_id, $username, $password, $email, $phone, $gender, $dob, $avatar, $role, $address): bool
    {
        // Lấy thông tin hiện tại của người dùng
        $stmt = $this->db->prepare("SELECT * FROM user WHERE user_id = :user_id LIMIT 1");
        $stmt->bindParam(':user_id', $user_id, \PDO::PARAM_STR);
        $stmt->execute();
        $existingUser = $stmt->fetch(\PDO::FETCH_OBJ);

        if (!$existingUser) return false; // Không tìm thấy user

        // Nếu có mật khẩu mới thì mã hóa, ngược lại giữ nguyên
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        } else {
            $hashedPassword = $existingUser->password;
        }

        // Với các trường khác, nếu null hoặc rỗng thì giữ lại giá trị cũ
        $username = $username ?? $existingUser->username;
        $email = $email ?? $existingUser->email;
        $phone = $phone ?? $existingUser->phone;
        $gender = $gender ?? $existingUser->gender;
        $dob = $dob ?? $existingUser->dob;
        $avatar = $avatar ?? $existingUser->avatar;
        $role = $role ?? $existingUser->role;
        $address = $address ?? $existingUser->address;

        $query = "UPDATE user SET 
                username = :username,
                password = :password,
                email = :email,
                phone = :phone,
                gender = :gender,
                dob = :dob,
                avatar = :avatar,
                role = :role,
                address = :address,
                updated_at = CURRENT_TIMESTAMP
              WHERE user_id = :user_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':dob', $dob);
        $stmt->bindParam(':avatar', $avatar);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':user_id', $user_id);

        return $stmt->execute();
    }


    // Xóa người dùng theo ID
    public function deleteUser($user_id): bool
    {
        $query = "UPDATE user SET deleted_at = NOW() WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute(['user_id' => $user_id]);
    }

    // Lấy ID vừa được insert vào cơ sở dữ liệu


    // Lấy tất cả người dùng
    public function getAllUsers()
    {
        $stmt = $this->db->prepare("SELECT * FROM user ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }


    // Lấy thông tin người dùng theo ID
    public function getUserById($user_id)
    {
        $stmt = $this->db->prepare('SELECT * FROM user WHERE user_id = :user_id LIMIT 1');
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_STR);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_OBJ);
        return $user ? $user : null;
    }

    // Lấy thông tin người dùng theo số điện thoại
    public function getUserByPhone($phone)
    {
        $stmt = $this->db->prepare("SELECT * FROM user WHERE phone = :phone");
        $stmt->execute([':phone' => $phone]);
        return $stmt->fetchObject();
    }

    public function getUserIdByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM user WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    public function validate(array $data): array
    {
        $errors = [];
        if (empty($data['username'])) {
            $errors['username'] = 'Tên là bắt buộc.';
        } elseif (strlen($data['username']) < 3) {
            $errors['username'] = 'Tên phải có ít nhất 3 ký tự.';
        }

        if (empty($data['email'])) {
            $errors['email'] = 'Email là bắt buộc.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ.';
        }

        if (empty($data['password'])) {
            $errors['password'] = 'Mật khẩu là bắt buộc.';
        } elseif (strlen($data['password']) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }

        return $errors;
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM user WHERE email = :email');
        $statement->execute(['email' => $email]);
        return $statement->fetchColumn() > 0;
    }
    public function findByEmailOrUsername($emailOrUsername)
    {
        // Chuẩn bị câu lệnh SQL để tìm kiếm người dùng bằng email hoặc username
        $stmt = $this->db->prepare("SELECT * FROM user WHERE email = :emailOrUsername OR username = :emailOrUsername LIMIT 1");

        // Bind tham số vào câu lệnh SQL
        $stmt->bindParam(':emailOrUsername', $emailOrUsername);

        // Thực thi câu lệnh
        $stmt->execute();

        // Lấy kết quả và trả về đối tượng User nếu tìm thấy
        $row = $stmt->fetch(PDO::FETCH_OBJ);

        // Nếu không tìm thấy người dùng, trả về null
        return $row ? $row : null;
    }

    public function userName(string $username): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM user WHERE username = :username');
        $statement->execute(['username' => $username]);
        return $statement->fetchColumn() > 0;
    }

    // Lấy địa chỉ người dùng theo ID
    public function getUserAddress($userId): ?string
    {
        $stmt = $this->db->prepare("SELECT address FROM user WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_OBJ);
        return $result ? $result->address : null;
    }

    // Tách quận/huyện từ địa chỉ người dùng
    public function getDistrictFromAddress(string $address): string
    {
        // Giả sử địa chỉ có cấu trúc: "Địa chỉ cụ thể, xã/phường, quận/huyện, tỉnh/tp"
        $addressParts = explode(',', $address); // Tách địa chỉ thành các phần

        // Nếu địa chỉ có ít nhất 3 phần (xã/phường, quận/huyện, tỉnh/tp)
        if (count($addressParts) >= 3) {
            // Trả về quận/huyện và tỉnh/tp
            $district = trim($addressParts[count($addressParts) - 2]); // Quận/huyện
            $province = trim($addressParts[count($addressParts) - 1]); // Tỉnh/tp

            // Kết hợp quận/huyện và tỉnh/tp để tránh trường hợp huyện trùng tên
            return $district . ', ' . $province;
        }

        // Nếu địa chỉ không đủ 3 phần, trả về một chuỗi rỗng
        return '';
    }

    public function updateCommission($orderId): bool
    {
        // Lấy thông tin đơn hàng từ bảng `orders` để tính hoa hồng
        $stmt = $this->db->prepare("SELECT total_price, customer_id FROM orders WHERE order_id = :order_id");
        $stmt->execute(['order_id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_OBJ);

        // Kiểm tra xem đơn hàng có tồn tại không
        if (!$order) {
            echo "Không tìm thấy đơn hàng!";
            return false;
        }

        // Lấy thông tin nhân viên từ bảng staff để tính hoa hồng
        $stmt = $this->db->prepare("SELECT * FROM staff WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]); // Lấy thông tin nhân viên từ session
        $staff = $stmt->fetch(PDO::FETCH_OBJ);

        // Kiểm tra xem nhân viên có tồn tại không
        if (!$staff) {
            echo "Không tìm thấy thông tin nhân viên!";
            return false;
        }

        // Tính hoa hồng (ví dụ là 1% tổng giá trị đơn hàng hoặc ít nhất 10,000 VNĐ)
        $commission = max($order->total_price * 0.05, 10000);  // Hoa hồng tối thiểu là 10,000 VNĐ

        // Debugging: In ra giá trị hoa hồng tính được
        echo "Hoa hồng cần cập nhật: " . $commission . " VND<br>";

        // Cập nhật hoa hồng vào bảng `staff` cho nhân viên
        $stmt = $this->db->prepare("UPDATE staff SET commission = commission + :commission WHERE user_id = :user_id");
        $result = $stmt->execute([
            'commission' => $commission,
            'user_id' => $_SESSION['user_id']  // Cập nhật hoa hồng cho nhân viên dựa trên session user_id
        ]);

        // Kiểm tra kết quả của truy vấn
        if (!$result) {
            echo "Lỗi khi cập nhật hoa hồng!";
            return false;
        }

        return true;
    }

    public function getStaffIdByUserId(string $userId): ?string
    {
        $stmt = $this->db->prepare("SELECT staff_id FROM staff WHERE user_id = :user_id LIMIT 1");
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_OBJ);

        return $result ? $result->staff_id : null;
    }

    public function restore($id)
    {
        $stmt = $this->db->prepare("UPDATE user SET deleted_at = NULL WHERE user_id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
