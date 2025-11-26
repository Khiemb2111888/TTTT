<?php

namespace LVTN;

use PDO;

class Expense
{
    private ?PDO $db;

    public function __construct(?PDO $db)
    {
        $this->db = $db;
    }

    // Tạo chi phí mới
    public function create(
        string $expenseId,
        string $expenseType,
        float $amount,
        string $staffId,
        ?string $description = null,
        ?string $variantId = null,
        ?string $recipientId = null
    ): bool {
        $stmt = $this->db->prepare("
        INSERT INTO expenses (
            expense_id, expense_type, amount, description, variant_id, staff_id, recipient_id
        ) VALUES (
            :expense_id, :expense_type, :amount, :description, :variant_id, :staff_id, :recipient_id
        )
    ");

        return $stmt->execute([
            ':expense_id'    => $expenseId,
            ':expense_type'  => $expenseType,
            ':amount'        => $amount,
            ':description'   => $description,
            ':variant_id'    => $variantId,
            ':staff_id'      => $staffId,
            ':recipient_id'  => $recipientId
        ]);
    }

    // Cập nhật chi phí
    public function update(
        string $expenseId,
        string $expenseType,
        float $amount,
        string $staffId, // bắt buộc
        ?string $description = null,
        ?string $variantId = null,
        ?string $recipientId = null
    ): bool {
        $stmt = $this->db->prepare("
        UPDATE expenses 
        SET expense_type = :expense_type,
            amount = :amount,
            description = :description,
            variant_id = :variant_id,
            staff_id = :staff_id,
            recipient_id = :recipient_id
        WHERE expense_id = :expense_id
    ");

        return $stmt->execute([
            ':expense_id'    => $expenseId,
            ':expense_type'  => $expenseType,
            ':amount'        => $amount,
            ':description'   => $description,
            ':variant_id'    => $variantId,
            ':staff_id'      => $staffId,
            ':recipient_id'  => $recipientId
        ]);
    }


    // Xoá chi phí
    public function delete(string $expenseId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM expenses WHERE expense_id = :expense_id");
        return $stmt->execute([':expense_id' => $expenseId]);
    }

    // Lấy chi phí theo ID
    public function getById(string $expenseId): ?object
    {
        $stmt = $this->db->prepare("SELECT * FROM expenses WHERE expense_id = :expense_id");
        $stmt->execute([':expense_id' => $expenseId]);
        return $stmt->fetch(PDO::FETCH_OBJ) ?: null;
    }

    // Lấy tất cả chi phí
    public function getAll(): array
    {
        $stmt = $this->db->prepare("SELECT * FROM expenses ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Tổng số tiền chi tiêu
    public function getTotalAmount(): float
    {
        $stmt = $this->db->prepare("SELECT SUM(amount) as total FROM expenses");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        return $row?->total ?? 0.0;
    }

    public function getTotalExpenseByDate($date)
    {
        $stmt = $this->db->prepare("
        SELECT 
            HOUR(created_at) AS time_unit, 
            expense_type, 
            SUM(amount) AS total
        FROM expenses
        WHERE DATE(created_at) = :date
        GROUP BY time_unit, expense_type
        ORDER BY time_unit
    ");
        $stmt->execute(['date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getTotalExpenseByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT 
            DAY(created_at) AS time_unit,
            expense_type, 
            SUM(amount) AS total
        FROM expenses
        WHERE MONTH(created_at) = :month AND YEAR(created_at) = :year
        GROUP BY time_unit, expense_type
        ORDER BY time_unit
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalExpenseByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT 
            MONTH(created_at) AS time_unit, 
            expense_type, 
            SUM(amount) AS total
        FROM expenses
        WHERE YEAR(created_at) = :year
        GROUP BY time_unit, expense_type
        ORDER BY time_unit
    ");
        $stmt->execute(['year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    public function getExpensesByDate($date)
    {
        $stmt = $this->db->prepare("SELECT * FROM expenses WHERE DATE(created_at) = ?");
        $stmt->execute([$date]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }



    public function getExpensesByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT * FROM expenses 
        WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?
        ORDER BY created_at DESC
    ");
        $stmt->execute([$month, $year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getExpensesByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT * FROM expenses 
        WHERE YEAR(created_at) = ?
        ORDER BY created_at DESC
    ");
        $stmt->execute([$year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
    public function getAllImportDatesByVariant($variantId)
    {
        $stmt = $this->db->prepare("
        SELECT description, created_at, staff_id
        FROM expenses
        WHERE variant_id = :variant_id AND expense_type = 'Nhập hàng'
        ORDER BY created_at ASC
    ");
        $stmt->execute([':variant_id' => $variantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_OBJ);

        $results = [];

        foreach ($rows as $row) {
            $quantity = 0;
            $price = 0;

            // Tách số lượng (SL 10)
            if (preg_match('/SL\s+(\d+)/i', $row->description, $matches)) {
                $quantity = (int)$matches[1];
            }

            // Tách giá (giá 120000)
            if (preg_match('/giá\s+(\d+)/i', $row->description, $matches)) {
                $price = (int)$matches[1];
            }

            $results[] = [
                'date' => $row->created_at,
                'quantity' => $quantity,
                'price' => $price,
                'description' => $row->description,
                'staff_id' => $row->staff_id
            ];
        }

        return $results;
    }

    public function getAllNhapHang()
    {
        $stmt = $this->db->prepare("SELECT * FROM expenses WHERE expense_type = 'Nhập hàng' ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
    private function matchPayrollDescription(string $description, string $staffId, string $month): bool
    {
        // Cho phép có thêm ghi chú sau mô tả lương
        if (preg_match('/Lương tháng (\d{2})\/(\d{4}) cho nhân viên (\w+)/u', $description, $matches)) {
            $descMonth = $matches[2] . '-' . $matches[1]; // yyyy-mm
            $descStaff = $matches[3];

            return ($descMonth === $month) && ($descStaff === $staffId);
        }

        return false;
    }


    public function hasPayrollForMonth(string $staffId, string $month): bool
    {
        $stmt = $this->db->prepare("
        SELECT description 
        FROM expenses 
        WHERE expense_type = 'Lương' 
          AND recipient_id = :staff_id
    ");
        $stmt->execute([':staff_id' => $staffId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($rows as $desc) {
            if ($this->matchPayrollDescription($desc, $staffId, $month)) {
                return true;
            }
        }

        return false;
    }


    public function getTotalOtherExpensesByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(amount)
        FROM expense
        WHERE recipient_id IS NOT NULL
        AND MONTH(created_at) = :month AND YEAR(created_at) = :year
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return (int) $stmt->fetchColumn();
    }
}
