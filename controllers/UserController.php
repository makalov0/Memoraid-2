<?class UserController {
    private $db;
    private $user;

    public function __construct($db) {
        $this->db = $db;
        $this->user = new User($db);
    }

    public function getProfile() {
        $currentUser = requireAuth();
        $profile = $this->user->getProfile($currentUser['user_id']);
        
        if ($profile) {
            unset($profile['password_hash']); // Remove sensitive data
            sendResponse(200, $profile, "Profile retrieved successfully");
        } else {
            sendResponse(404, null, "User not found");
        }
    }

    public function getScores() {
        $currentUser = requireAuth();
        $scoreController = new ScoreController($this->db);
        
        return $scoreController->getUserScores($currentUser['user_id']);
    }
}
?>