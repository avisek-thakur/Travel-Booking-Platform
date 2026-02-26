<?php
include '../conn.php';
class User
{
    private $conn;
    private $userId;
    private $firstName;
    private $password;
    private $email;
    private $phone;
    private $dateOfBirth;
    private $role;
    private $token;

    private $verified;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    private function uuidv4()
    {
        $data = random_bytes(16);

        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

   function getUserWithId($userId)
{
    try {
        // We exclude 'password' for security. 
        // Always list columns explicitly instead of using *
        $sql = "SELECT userID, firstName, lastName, email, dateOfBirth, phone, role FROM user WHERE userID = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $userId);

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                return ["success" => false, "error" => "User not found"];
            }

            $user = $result->fetch_assoc();
            return ["success" => true, "data" => $user];
        }
        
        return ["success" => false, "error" => "Query execution failed"];

    } catch (Throwable $th) {
        error_log("Error in getUserWithId: " . $th->getMessage());
        return ["success" => false, "error" => "An internal error occurred"];
    }
}

    function searchUserWithEmail($email)
    {
        try {
            $stmt = $this->conn->prepare('SELECT * FROM user WHERE email = ?');
            $stmt->bind_param('s', $email);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_array(MYSQLI_NUM)) {
                    foreach ($row as $r) {
                        print "$r \n";
                    }
                }
                // echo $stmt->affected_rows;
                //   $stmt->bind_result(array($name));

                /* fetch values */
                // while ($stmt->fetch()) {
                //     echo($name);
                // }

            }
        } catch (Throwable $th) {
            echo $th->getMessage();
        }
    }

public function authenticateUser($email, $password)
{
    try {
        $stmt = $this->conn->prepare('SELECT u.userID, u.email, u.password, u.role, uv.token, uv.verified 
            FROM user u
            LEFT JOIN user_verification uv ON u.userID = uv.userId
            WHERE u.email = ?');
        $stmt->bind_param('s', $email);

        if ($stmt->execute()) {
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $hashedPassword = "";
                $stmt->bind_result($this->userId, $this->email, $hashedPassword, $this->role, $this->token, $this->verified);
                while ($stmt->fetch()) {
                    if (password_verify($password, $hashedPassword)) {

                        if ($this->token === null && $this->verified === null) {
                            $this->verified = 0;
                            $this->token    = strval(random_int(100000, 999999));

                            $insert = $this->conn->prepare(
                                'INSERT INTO user_verification (userId, token, verified, verifiedAt) VALUES (?, ?, 0, NULL)'
                            );
                            $insert->bind_param('ss', $this->userId, $this->token);
                            $insert->execute();
                        }

                        return [
                            'userId'   => $this->userId,
                            'email'    => $this->email,
                            'role'     => $this->role,
                            'token'    => $this->token,
                            'verified' => $this->verified
                        ];
                    }
                }
            }
        }
        return false;
    } catch (\Throwable $th) {
        echo $th->getMessage();
        return false;
    }
}

   public function logInUser($email, $password)
    {
        try {
            $stmt = $this->conn->prepare('SELECT userID, email, password,role FROM user WHERE email = ?');
            $stmt->bind_param('s', $email);

            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $hashedPassword = "";
                    $stmt->bind_result($this->userId, $this->email, $hashedPassword, $this->role);
                    while ($stmt->fetch()) {
                        if (password_verify($password, $hashedPassword)) {
                            return [
                                'userId' => $this->userId,
                                'email'  => $this->email,
                                'role' => $this->role
                            ];
                        }
                    }
                }
            }
            return false;
        } catch (\Throwable $th) {
            echo $th->getMessage();
            return false;
        }
    }


    function newUser($userData)
    {
        if (isset($userData)) {


            $uuid = $this->uuidv4();
            $stmt = $this->conn->prepare("INSERT INTO user(userID,firstName,lastName,email,password,dateOfBirth,phone,role) VALUES(?,?,?,?,?,?,?,?)");
            $stmt->bind_param(
                "ssssssss",
                $uuid,
                $userData['firstName'],
                $userData['lastName'],
                $userData['email'],
                $userData['password'],
                $userData['dateOfBirth'],
                $userData['phone'],
                $userData['role']
            );
            if ($stmt->execute()) {
                return ["success" => true, "userId" => $uuid];
            } else {
                return ["success" => false, "error" => $stmt->error];
            }
        } else {
            return ["success" => false, "error" => "Error"];
        }
    }



function getAllUser() {
    $stmt = $this->conn->prepare("SELECT * FROM USER");

    if (!$stmt->execute()) {
        return ["success" => false, "error" => $stmt->error];
    }

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return ["success" => false, "error" => "No users found"];
    }

    // Fetch all rows as associative array
    $userData = $result->fetch_all(MYSQLI_ASSOC);

    return ["success" => true, "data" => $userData];
}

function updateUser($data)
    {
        if (isset($data['userID'])) {
            $stmt = $this->conn->prepare("UPDATE user SET firstName=?, lastName=?, email=?, password=?, dateOfBirth=?, phone=?, role=? WHERE userID=?");
            
            $stmt->bind_param(
                "ssssssss",
                $data['firstName'],
                $data['lastName'],
                $data['email'],
                $data['password'],
                $data['dateOfBirth'],
                $data['phone'],
                $data['role'],
                $data['userID'] // The unique identifier for the WHERE clause
            );

            if ($stmt->execute()) {
                return ["success" => true, "message" => "User updated successfully"];
            } else {
                return ["success" => false, "error" => $stmt->error];
            }
        } else {
            return ["success" => false, "error" => "Missing userID"];
        }
    }


function updateUserRole($data)
    {
        if (isset($data['userID'])) {
            $stmt = $this->conn->prepare("UPDATE user SET role=? WHERE userID=?");
            
            $stmt->bind_param(
                "ss",
                $data['role'],
                $data['userID'] // The unique identifier for the WHERE clause
            );

            if ($stmt->execute()) {
                return ["success" => true, "message" => "User updated successfully"];
            } else {
                return ["success" => false, "error" => $stmt->error];
            }
        } else {
            return ["success" => false, "error" => "Missing userID"];
        }
    }

    function deleteUser($userId)
    {
        if (isset($userId)) {
            $stmt = $this->conn->prepare("DELETE FROM user WHERE userID = ?");
            $stmt->bind_param("s", $userId);

            if ($stmt->execute()) {
                // Check if a row was actually deleted
                if ($stmt->affected_rows > 0) {
                    return ["success" => true, "message" => "User deleted successfully"];
                } else {
                    return ["success" => false, "error" => "No user found with that ID"];
                }
            } else {
                return ["success" => false, "error" => $stmt->error];
            }
        } else {
            return ["success" => false, "error" => "Invalid ID"];
        }
    }
}


