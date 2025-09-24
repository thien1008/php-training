<?php
require_once 'configs/database.php';

abstract class BaseModel {
    // Kết nối database
    protected static $_connection;

    public function __construct() {
        if (!isset(self::$_connection)) {
            self::$_connection = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
            if (self::$_connection->connect_errno) {
                die("Kết nối thất bại: " . self::$_connection->connect_error);
            }
            // Đặt charset để đảm bảo mã hóa
            self::$_connection->set_charset("utf8mb4");
        }
    }

    /**
     * Thực thi query
     */
    protected function query(string $sql) {
        // Giải phóng tất cả kết quả cũ
        while (self::$_connection->more_results()) {
            self::$_connection->next_result();
            if ($result = self::$_connection->store_result()) {
                $result->free();
            }
        }

        // Ghi log truy vấn để debug
        error_log("Executing query: " . $sql);

        // Thực hiện truy vấn
        $result = self::$_connection->query($sql); // Dòng 32
        if ($result === false) {
            error_log("Query error: " . self::$_connection->error);
            throw new mysqli_sql_exception("Query failed: " . self::$_connection->error);
        }
        return $result;
    }

    /**
     * Giải phóng kết quả truy vấn
     */
    protected function freeResult($result) {
        if ($result instanceof mysqli_result) {
            $result->free();
        }
    }

    /**
     * SELECT statement
     */
    protected function select(string $sql): array {
        $result = $this->query($sql);
        $rows = [];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $this->freeResult($result); // Giải phóng kết quả
        }
        return $rows;
    }

    /**
     * INSERT statement
     */
    protected function insert(string $sql) {
        $result = $this->query($sql);
        if ($result === true) {
            return self::$_connection->insert_id; // Trả về ID của bản ghi vừa chèn
        }
        return $result;
    }

    /**
     * UPDATE statement
     */
    protected function update(string $sql) {
        $result = $this->query($sql);
        return self::$_connection->affected_rows; // Trả về số hàng bị ảnh hưởng
    }

    /**
     * DELETE statement
     */
    protected function delete(string $sql) {
        $result = $this->query($sql);
        return self::$_connection->affected_rows; // Trả về số hàng bị ảnh hưởng
    }

    /**
     * Đóng kết nối (tùy chọn, gọi khi cần)
     */
    public function __destruct() {
        if (self::$_connection) {
            // Giải phóng tất cả kết quả còn lại
            while (self::$_connection->more_results()) {
                self::$_connection->next_result();
                if ($result = self::$_connection->store_result()) {
                    $result->free();
                }
            }
        }
    }
}