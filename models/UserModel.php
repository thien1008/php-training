<?php

require_once 'BaseModel.php';

class UserModel extends BaseModel {

    public function findUserById($id) {
        $sql = 'SELECT * FROM users WHERE id = '.$id;
        $user = $this->select($sql);

        return $user;
    }

    public function findUser($keyword) {
        $sql = 'SELECT * FROM users WHERE user_name LIKE %'.$keyword.'%'. ' OR user_email LIKE %'.$keyword.'%';
        $user = $this->select($sql);

        return $user;
    }

    /**
     * Authentication user
     * @param $userName
     * @param $password
     * @return array
     */
//     public function auth($userName, $password) { 
//         $md5Password = md5($password);
//         $sql = 'SELECT * FROM users WHERE name = "' . $userName . '" AND password = "'.$md5Password.'"';
// //admin" OR "1"="1

//         $user = $this->select($sql);
//         return $user;
//     }
public function auth($userName, $password) {
    $md5Password = md5($password);

    $stmt = self::$_connection->prepare(
        "SELECT * FROM users WHERE name = ? AND password = ?"
    );
    $stmt->bind_param("ss", $userName, $md5Password);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}
    /**
     * Delete user by id
     * @param $id
     * @return mixed
     */
    // public function deleteUserById($id) {
    //     $sql = 'DELETE FROM users WHERE id = '.$id;
    //     return $this->delete($sql);

    // }
public function deleteUserById($id) {
    $stmt = self::$_connection->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}

    /**
     * Update user
     * @param $input
     * @return mixed
     */
    public function updateUser($input) {
        $sql = 'UPDATE users SET 
                 name = "' . mysqli_real_escape_string(self::$_connection, $input['name']) .'", 
                 password="'. md5($input['password']) .'"
                WHERE id = ' . $input['id'];

        $user = $this->update($sql);

        return $user;
    }

    /**
     * Insert user
     * @param $input
     * @return mixed
     */
    public function insertUser($input) {
        $sql = "INSERT INTO `mydb`.`users` (`name`, `password`) VALUES (" .
                "'" . $input['name'] . "', '".md5($input['password'])."')";

        $user = $this->insert($sql);

        return $user;
    }

    /**
     * Search users
     * @param array $params
     * @return array
     */
    // public function getUsers($params = []) {
    //     // Keyword
    //     if (!empty($params['keyword'])) {
    //         // Keep this line to use Sql Injection
    //         // Don't change
    //         // Example keyword: abcef%";TRUNCATE banks;##
    //         $sql = 'SELECT * FROM users WHERE name LIKE "%' . $params['keyword'] .'%"';
    //         // Instead of multi_query, use select to handle single query and avoid sync issues
    //         $users = $this->select($sql);
    //     } else {
    //         $sql = 'SELECT * FROM users';
    //         $users = $this->select($sql);
    //     }

    //     return $users;
    // }
    public function getUsers($params = []) {
    if (!empty($params['keyword'])) {
        $keyword = "%{$params['keyword']}%";

        $stmt = self::$_connection->prepare("SELECT * FROM users WHERE name LIKE ?");
        $stmt->bind_param("s", $keyword);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $sql = 'SELECT * FROM users';
        return $this->select($sql);
    }
}

}