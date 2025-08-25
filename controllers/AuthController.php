<?php
// controllers/AuthController.php
require_once '../config/config.php';
require_once '../models/User.php';

class AuthController {
    private $db;
    private $user;

    public function __construct($db) {
        $this->db = $db;
        $this->user = new User($db);
    }

    public function login() {
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data->username) || empty($data->password)) {
            sendResponse(400, null, "Username and password are required");
        }

        $user = $this->user->findByUsername($data->username);

        if ($user && password_verify($data->password, $user['password_hash'])) {
            $token = generateJWT($user['id'], $user['username']);
            
            sendResponse(200, [
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'total_score' => $user['total_score'],
                    'games_played' => $user['games_played']
                ],
                'token' => $token
            ], "Login successful");
        } else {
            sendResponse(401, null, "Invalid credentials");
        }
    }

    public function register() {
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data->username) || empty($data->email) || empty($data->password)) {
            sendResponse(400, null, "Username, email and password are required");
        }

        // Check if user already exists
        if ($this->user->findByUsername($data->username)) {
            sendResponse(409, null, "Username already exists");
        }

        if ($this->user->findByEmail($data->email)) {
            sendResponse(409, null, "Email already exists");
        }

        $this->user->username = $data->username;
        $this->user->email = $data->email;
        $this->user->password_hash = password_hash($data->password, PASSWORD_DEFAULT);

        if ($this->user->create()) {
            $newUser = $this->user->findByUsername($data->username);
            $token = generateJWT($newUser['id'], $newUser['username']);
            
            sendResponse(201, [
                'user' => [
                    'id' => $newUser['id'],
                    'username' => $newUser['username'],
                    'email' => $newUser['email'],
                    'total_score' => 0,
                    'games_played' => 0
                ],
                'token' => $token
            ], "Registration successful");
        } else {
            sendResponse(500, null, "Failed to create user");
        }
    }

    public function logout() {
        sendResponse(200, null, "Logged out successfully");
    }
}?>
