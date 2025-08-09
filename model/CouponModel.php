<?php

require_once 'BaseModel.php';

class CouponModel extends BaseModel
{
    protected $table = 'coupons';

    public function createCoupon($code, $discount, $discount_type, $expiry_date, $usage_limit)
    {
        $query = "INSERT INTO coupons (code, discount, discount_type, expiry_date, is_active, used_count, usage_limit, created_at) 
                  VALUES (:code, :discount, :discount_type, :expiry_date, 1, 0, :usage_limit, NOW())";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':code', $code, PDO::PARAM_STR);
        $stmt->bindParam(':discount', $discount, PDO::PARAM_INT);
        $stmt->bindParam(':discount_type', $discount_type, PDO::PARAM_STR);
        $stmt->bindParam(':expiry_date', $expiry_date, PDO::PARAM_STR);
        $stmt->bindParam(':usage_limit', $usage_limit, PDO::PARAM_INT);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return false; 
            }
            throw $e;  
        }
    }

    public function updateCoupon($id, $code, $discount, $discount_type, $expiry_date, $usage_limit)
    {
        $query = "UPDATE coupons 
                  SET code = :code, discount = :discount, discount_type = :discount_type, 
                      expiry_date = :expiry_date, usage_limit = :usage_limit, updated_at = NOW() 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':code', $code, PDO::PARAM_STR);
        $stmt->bindParam(':discount', $discount, PDO::PARAM_INT);
        $stmt->bindParam(':discount_type', $discount_type, PDO::PARAM_STR);
        $stmt->bindParam(':expiry_date', $expiry_date, PDO::PARAM_STR);
        $stmt->bindParam(':usage_limit', $usage_limit, PDO::PARAM_INT);

        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getCouponById($id)
    {
        $query = "SELECT * FROM coupons WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getCouponByCode($code)
    {
        $query = "SELECT * FROM coupons WHERE code = :code AND expiry_date > NOW() AND is_active = 1 LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':code', $code, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getCoupon($code)
    {
        return $this->getCouponByCode($code);
    }

    public function getAllCoupons()
    {
        $query = "SELECT * FROM coupons ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveCoupons()
    {
        $query = "SELECT * FROM coupons WHERE is_active = 1 AND expiry_date > NOW() ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteCoupon($id)
    {
        $query = "DELETE FROM coupons WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function toggleActive($id)
    {
        $query = "UPDATE coupons SET is_active = NOT is_active, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function incrementUsage($id)
    {
        $query = "UPDATE coupons SET used_count = used_count + 1, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function validateCoupon($code, $cart_total)
    {
        $coupon = $this->getCouponByCode($code);
        if (!$coupon) {
            return ['valid' => false, 'message' => 'Mã giảm giá không tồn tại'];
        }

        if ($coupon['expiry_date'] < date('Y-m-d')) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn'];
        }

        if ($coupon['used_count'] >= $coupon['usage_limit']) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng'];
        }

        if (!$coupon['is_active']) {
            return ['valid' => false, 'message' => 'Mã giảm giá không khả dụng'];
        }

        $discount_amount = 0;
        if ($coupon['discount_type'] === 'percentage') {
            $discount_amount = ($cart_total * $coupon['discount']) / 100;
        } else {
            $discount_amount = $coupon['discount'];
        }

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount_amount' => $discount_amount,
            'final_total' => $cart_total - $discount_amount
        ];
    }

    public function getCouponStats()
    {
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN expiry_date < NOW() THEN 1 ELSE 0 END) as expired,
                    SUM(used_count) as total_usage
                  FROM coupons";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
