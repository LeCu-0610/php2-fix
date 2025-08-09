<?php

require_once "BaseModel.php";

class AddressModel extends BaseModel
{
    protected $table = 'address';

    public function getAllAddress($user_id)
    {
        $query = "SELECT * FROM address WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAddressesByUserId($user_id)
    {
        return $this->getAllAddress($user_id);
    }

    public function getAddressById($id)
    {
        $query = "SELECT * FROM address WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addAddress($user_id, $full_name, $phone, $address)
    {
        $query = "INSERT INTO address (user_id, full_name, phone, address, created_at) VALUES (:user_id, :full_name, :phone, :address, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        return $stmt->execute();
    }

    public function updateAddress($id, $full_name, $phone, $address)
    {
        $query = "UPDATE address SET full_name = :full_name, phone = :phone, address = :address, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function delete($id)
    {
        $query = "DELETE FROM address WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function getDefaultAddress($user_id)
    {
        $query = "SELECT * FROM address WHERE user_id = :user_id AND is_default = 1 LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function setDefaultAddress($id, $user_id)
    {
        // Remove default from all addresses
        $query = "UPDATE address SET is_default = 0 WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();

        // Set new default
        $query = "UPDATE address SET is_default = 1 WHERE id = :id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }
}
