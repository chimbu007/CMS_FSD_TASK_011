<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Patient {
    private $db;
    private $table = 'patients';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    // Fetch patients belonging ONLY to the logged-in user
    public function allByUser($userId) {
        $stmt = $this->db->prepare("SELECT * FROM " . $this->table . " WHERE user_id = :user_id ORDER BY id DESC");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    // Find specific patient belonging ONLY to the logged-in user
    public function findByUser($id, $userId) {
        $stmt = $this->db->prepare("SELECT * FROM " . $this->table . " WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        return $stmt->fetch();
    }

    // Create new patient record for the logged-in user
    public function create($data) {
        $query = "INSERT INTO " . $this->table . " (user_id, name, age, gender, phone, address) VALUES (:user_id, :name, :age, :gender, :phone, :address)";
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([
            ':user_id' => $data['user_id'],
            ':name' => $data['name'],
            ':age' => $data['age'],
            ':gender' => $data['gender'],
            ':phone' => $data['phone'] ?? null,
            ':address' => $data['address'] ?? null
        ]);
        if ($result) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    // Update patient record belonging ONLY to the logged-in user
    public function updateByUser($id, $userId, $data) {
        $fields = [];
        $params = [':id' => $id, ':user_id' => $userId];

        if (isset($data['name'])) {
            $fields[] = "name = :name";
            $params[':name'] = $data['name'];
        }
        if (isset($data['age'])) {
            $fields[] = "age = :age";
            $params[':age'] = $data['age'];
        }
        if (isset($data['gender'])) {
            $fields[] = "gender = :gender";
            $params[':gender'] = $data['gender'];
        }
        if (array_key_exists('phone', $data)) {
            $fields[] = "phone = :phone";
            $params[':phone'] = $data['phone'];
        }
        if (array_key_exists('address', $data)) {
            $fields[] = "address = :address";
            $params[':address'] = $data['address'];
        }

        if (empty($fields)) {
            return false;
        }

        $query = "UPDATE " . $this->table . " SET " . implode(", ", $fields) . " WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }

    // Delete patient record belonging ONLY to the logged-in user
    public function deleteByUser($id, $userId) {
        $stmt = $this->db->prepare("DELETE FROM " . $this->table . " WHERE id = :id AND user_id = :user_id");
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }
}
