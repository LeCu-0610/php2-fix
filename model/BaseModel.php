<?php
require_once "Database.php";

/**
 * Base Model Class
 * Provides common functionality for all models
 */
abstract class BaseModel
{
    protected $conn;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $hidden = [];
    protected $timestamps = true;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get all records from the table
     */
    public function all($columns = '*')
    {
        try {
            $query = "SELECT {$columns} FROM {$this->table}";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error in all(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find a record by ID
     */
    public function find($id)
    {
        try {
            $query = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error in find(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find records by specific conditions
     */
    public function where($conditions = [], $columns = '*')
    {
        try {
            $query = "SELECT {$columns} FROM {$this->table}";
            
            if (!empty($conditions)) {
                $whereClauses = [];
                foreach ($conditions as $column => $value) {
                    $whereClauses[] = "{$column} = :{$column}";
                }
                $query .= " WHERE " . implode(" AND ", $whereClauses);
            }

            $stmt = $this->conn->prepare($query);
            
            foreach ($conditions as $column => $value) {
                $stmt->bindValue(":{$column}", $value);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->logError("Error in where(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find first record by conditions
     */
    public function first($conditions = [])
    {
        $results = $this->where($conditions);
        return !empty($results) ? $results[0] : false;
    }

    /**
     * Create a new record
     */
    public function create($data)
    {
        try {
            // Filter data based on fillable fields
            $filteredData = $this->filterFillable($data);
            
            // Add timestamps if enabled
            if ($this->timestamps) {
                $filteredData['created_at'] = date('Y-m-d H:i:s');
                $filteredData['updated_at'] = date('Y-m-d H:i:s');
            }

            $columns = implode(', ', array_keys($filteredData));
            $placeholders = ':' . implode(', :', array_keys($filteredData));
            
            $query = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
            $stmt = $this->conn->prepare($query);
            
            foreach ($filteredData as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            
            if ($stmt->execute()) {
                $id = $this->conn->lastInsertId();
                return $this->find($id);
            }
            
            return false;
        } catch (PDOException $e) {
            $this->logError("Error in create(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update a record by ID
     */
    public function update($id, $data)
    {
        try {
            // Filter data based on fillable fields
            $filteredData = $this->filterFillable($data);
            
            // Add updated_at timestamp if enabled
            if ($this->timestamps) {
                $filteredData['updated_at'] = date('Y-m-d H:i:s');
            }

            $setClauses = [];
            foreach ($filteredData as $column => $value) {
                $setClauses[] = "{$column} = :{$column}";
            }
            
            $query = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE {$this->primaryKey} = :id";
            $stmt = $this->conn->prepare($query);
            
            foreach ($filteredData as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            $stmt->bindParam(':id', $id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->logError("Error in update(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a record by ID
     */
    public function delete($id)
    {
        try {
            $query = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            return $stmt->execute();
        } catch (PDOException $e) {
            $this->logError("Error in delete(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Count records
     */
    public function count($conditions = [])
    {
        try {
            $query = "SELECT COUNT(*) as count FROM {$this->table}";
            
            if (!empty($conditions)) {
                $whereClauses = [];
                foreach ($conditions as $column => $value) {
                    $whereClauses[] = "{$column} = :{$column}";
                }
                $query .= " WHERE " . implode(" AND ", $whereClauses);
            }

            $stmt = $this->conn->prepare($query);
            
            foreach ($conditions as $column => $value) {
                $stmt->bindValue(":{$column}", $value);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['count'];
        } catch (PDOException $e) {
            $this->logError("Error in count(): " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Execute raw SQL query
     */
    protected function query($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->logError("Error in query(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate data against rules
     */
    protected function validate($data, $rules)
    {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $ruleArray = explode('|', $rule);
            $value = isset($data[$field]) ? $data[$field] : null;
            
            foreach ($ruleArray as $singleRule) {
                $error = $this->validateField($field, $value, $singleRule);
                if ($error) {
                    $errors[$field][] = $error;
                }
            }
        }
        
        return $errors;
    }

    /**
     * Validate a single field
     */
    private function validateField($field, $value, $rule)
    {
        $ruleParts = explode(':', $rule);
        $ruleName = $ruleParts[0];
        $ruleValue = isset($ruleParts[1]) ? $ruleParts[1] : null;
        
        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    return "The {$field} field is required.";
                }
                break;
                
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "The {$field} field must be a valid email address.";
                }
                break;
                
            case 'min':
                if (!empty($value) && strlen($value) < $ruleValue) {
                    return "The {$field} field must be at least {$ruleValue} characters.";
                }
                break;
                
            case 'max':
                if (!empty($value) && strlen($value) > $ruleValue) {
                    return "The {$field} field must not exceed {$ruleValue} characters.";
                }
                break;
                
            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    return "The {$field} field must be numeric.";
                }
                break;
                
            case 'unique':
                if (!empty($value) && $this->isUnique($field, $value)) {
                    return "The {$field} has already been taken.";
                }
                break;
        }
        
        return null;
    }

    /**
     * Check if a value is unique in the table
     */
    private function isUnique($field, $value, $excludeId = null)
    {
        $query = "SELECT COUNT(*) as count FROM {$this->table} WHERE {$field} = :{$field}";
        $params = [":$field" => $value];
        
        if ($excludeId) {
            $query .= " AND {$this->primaryKey} != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (int) $result['count'] > 0;
    }

    /**
     * Filter data based on fillable fields
     */
    private function filterFillable($data)
    {
        if (empty($this->fillable)) {
            return $data;
        }
        
        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * Remove hidden fields from data
     */
    protected function hideFields($data)
    {
        if (empty($this->hidden)) {
            return $data;
        }
        
        if (isset($data[0])) {
            // Multiple records
            return array_map(function($record) {
                return array_diff_key($record, array_flip($this->hidden));
            }, $data);
        } else {
            // Single record
            return array_diff_key($data, array_flip($this->hidden));
        }
    }

    /**
     * Log errors
     */
    protected function logError($message)
    {
        error_log("[" . date('Y-m-d H:i:s') . "] " . get_class($this) . ": " . $message);
    }

    /**
     * Begin database transaction
     */
    protected function beginTransaction()
    {
        return $this->conn->beginTransaction();
    }

    /**
     * Commit database transaction
     */
    protected function commit()
    {
        return $this->conn->commit();
    }

    /**
     * Rollback database transaction
     */
    protected function rollback()
    {
        return $this->conn->rollback();
    }

    /**
     * Get the database connection
     */
    protected function getConnection()
    {
        return $this->conn;
    }
}
?>
