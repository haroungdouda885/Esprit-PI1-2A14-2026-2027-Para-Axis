<?php

require_once __DIR__ . '/Model.php';

/** Entity QuizAttempt — represents one row of the `quiz_attempts` table. */
class QuizAttempt extends Model
{
    private $id = 0;
    private $quizId = 0;
    private $userId = null;
    private $playerName = '';
    private $score = 0;
    private $totalQuestions = 0;
    private $percentage = 0.0;
    private $badgeLabel = 'Beginner';
    private $timeSpent = 0;
    private $createdAt = '';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getQuizId() { return $this->quizId; }
    public function getUserId() { return $this->userId; }
    public function getPlayerName() { return $this->playerName; }
    public function getScore() { return $this->score; }
    public function getTotalQuestions() { return $this->totalQuestions; }
    public function getPercentage() { return $this->percentage; }
    public function getBadgeLabel() { return $this->badgeLabel; }
    public function getTimeSpent() { return $this->timeSpent; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setQuizId($quizId) { $this->quizId = $quizId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setPlayerName($playerName) { $this->playerName = $playerName; }
    public function setScore($score) { $this->score = $score; }
    public function setTotalQuestions($totalQuestions) { $this->totalQuestions = $totalQuestions; }
    public function setPercentage($percentage) { $this->percentage = $percentage; }
    public function setBadgeLabel($badgeLabel) { $this->badgeLabel = $badgeLabel; }
    public function setTimeSpent($timeSpent) { $this->timeSpent = $timeSpent; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public static function fromArray($row)
    {
        $a = new self();
        $a->setId((int) ($row['id'] ?? 0));
        $a->setQuizId((int) ($row['quiz_id'] ?? 0));
        $a->setUserId(isset($row['user_id']) ? (int) $row['user_id'] : null);
        $a->setPlayerName((string) ($row['player_name'] ?? ''));
        $a->setScore((int) ($row['score'] ?? 0));
        $a->setTotalQuestions((int) ($row['total_questions'] ?? 0));
        $a->setPercentage((float) ($row['percentage'] ?? 0.0));
        $a->setBadgeLabel((string) ($row['badge_label'] ?? 'Beginner'));
        $a->setTimeSpent((int) ($row['time_spent'] ?? 0));
        $a->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $a;
    }

    public function toArray()
    {
        return [
            'id'              => $this->id,
            'quiz_id'         => $this->quizId,
            'user_id'         => $this->userId,
            'player_name'     => $this->playerName,
            'score'           => $this->score,
            'total_questions' => $this->totalQuestions,
            'percentage'      => $this->percentage,
            'badge_label'     => $this->badgeLabel,
            'time_spent'      => $this->timeSpent,
            'created_at'      => $this->createdAt,
        ];
    }
}
