<?php

require_once "BaseModel.php";

class FavoriteModel extends BaseModel
{
    protected $table = 'favorites';

    public function getAllFavorites($user_id)
    {
        $query = "SELECT f.*, p.name as product_name, p.price, p.image 
                  FROM favorites f 
                  JOIN products p ON f.product_id = p.id 
                  WHERE f.user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFavoriteById($user_id, $session_id)
    {
        $query = "SELECT * FROM favorites WHERE user_id = :user_id AND session_id = :session_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':session_id', $session_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addFavorite($user_id, $product_id)
    {
        // Check if already exists
        $query = "SELECT * FROM favorites WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return false;
        }
        
        $query = "INSERT INTO favorites (user_id, product_id, created_at) VALUES (:user_id, :product_id, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':product_id', $product_id);
        return $stmt->execute();
    }

    public function deleteFavorite($id)
    {
        $query = "DELETE FROM favorites WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function clearAll()
    {
        $user_id = $_SESSION['users']['id'] ?? null;
        if (!$user_id) {
            return false;
        }
        
        $query = "DELETE FROM favorites WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    public function isFavorite($user_id, $product_id)
    {
        $query = "SELECT * FROM favorites WHERE user_id = :user_id AND product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getFavoriteCount($user_id)
    {
        $query = "SELECT COUNT(*) as count FROM favorites WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }
}
