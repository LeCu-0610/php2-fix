<?php

require_once 'BaseModel.php';

class RatingModel extends BaseModel
{
    protected $table = 'ratings';

    // Kiểm tra xem người dùng đã đánh giá sản phẩm chưa
    public function hasRated($productId, $userId)
    {
        $query = "SELECT COUNT(*) FROM ratings WHERE product_id = :product_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    public function addRating($productId, $userId, $rating, $comment = null)
    {
        $query = "INSERT INTO ratings (product_id, user_id, rating, comment, created_at) 
                  VALUES (:product_id, :user_id, :rating, :comment, NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':rating', $rating, PDO::PARAM_INT);
        $stmt->bindParam(':comment', $comment, PDO::PARAM_STR);

        return $stmt->execute();
    }

    public function getRatingsByProduct($productId)
    {
        $query = "SELECT r.*, u.name AS user_name, u.avatar 
                  FROM ratings r 
                  LEFT JOIN users u ON r.user_id = u.id 
                  WHERE r.product_id = :product_id 
                  ORDER BY r.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result !== false ? $result : [];
    }

    public function getAverageRating($productId)
    {
        $query = "SELECT AVG(rating) as average, COUNT(*) as total 
                  FROM ratings 
                  WHERE product_id = :product_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'average' => $result['average'] !== NULL ? round($result['average'], 1) : 0,
            'total' => $result['total'] ?? 0
        ];
    }

    public function getRatingById($id)
    {
        $query = "SELECT * FROM ratings WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateRating($id, $rating, $comment = null)
    {
        $query = "UPDATE ratings SET rating = :rating, comment = :comment, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':rating', $rating, PDO::PARAM_INT);
        $stmt->bindParam(':comment', $comment, PDO::PARAM_STR);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deleteRating($id)
    {
        $query = "DELETE FROM ratings WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getUserRatings($userId, $limit = 10)
    {
        $query = "SELECT r.*, p.name as product_name, p.image 
                  FROM ratings r 
                  JOIN products p ON r.product_id = p.id 
                  WHERE r.user_id = :user_id 
                  ORDER BY r.created_at DESC 
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRatingStats($productId)
    {
        $query = "SELECT 
                    rating,
                    COUNT(*) as count
                  FROM ratings 
                  WHERE product_id = :product_id 
                  GROUP BY rating 
                  ORDER BY rating DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
