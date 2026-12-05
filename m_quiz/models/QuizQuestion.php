<?php

require_once __DIR__ . '/Model.php';

/** Entity QuizQuestion — represents one row of the `quiz_questions` table. */
class QuizQuestion extends Model
{
    public const OPTIONS = ['a', 'b', 'c'];

    private $id = 0;
    private $quizId = 0;
    private $productId = null;
    private $articleId = null;
    private $question = '';
    private $optionA = '';
    private $optionB = '';
    private $optionC = '';
    private $correctOption = 'a';

    public function __construct()
    {
    }

    public function getId() { return $this->id; }
    public function getQuizId() { return $this->quizId; }
    public function getProductId() { return $this->productId; }
    public function getArticleId() { return $this->articleId; }
    public function getQuestion() { return $this->question; }
    public function getOptionA() { return $this->optionA; }
    public function getOptionB() { return $this->optionB; }
    public function getOptionC() { return $this->optionC; }
    public function getCorrectOption() { return $this->correctOption; }

    public function setId($id) { $this->id = $id; }
    public function setQuizId($quizId) { $this->quizId = $quizId; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function setArticleId($articleId) { $this->articleId = $articleId; }
    public function setQuestion($question) { $this->question = $question; }
    public function setOptionA($optionA) { $this->optionA = $optionA; }
    public function setOptionB($optionB) { $this->optionB = $optionB; }
    public function setOptionC($optionC) { $this->optionC = $optionC; }
    public function setCorrectOption($correctOption) { $this->correctOption = $correctOption; }

    public static function fromArray($row)
    {
        $qq = new self();
        $qq->setId((int) ($row['id'] ?? 0));
        $qq->setQuizId((int) ($row['quiz_id'] ?? 0));
        $qq->setProductId(isset($row['product_id']) ? (int) $row['product_id'] : null);
        $qq->setArticleId(isset($row['article_id']) ? (int) $row['article_id'] : null);
        $qq->setQuestion((string) ($row['question'] ?? ''));
        $qq->setOptionA((string) ($row['option_a'] ?? ''));
        $qq->setOptionB((string) ($row['option_b'] ?? ''));
        $qq->setOptionC((string) ($row['option_c'] ?? ''));
        $qq->setCorrectOption((string) ($row['correct_option'] ?? 'a'));
        return $qq;
    }

    public function toArray()
    {
        return [
            'id'             => $this->id,
            'quiz_id'        => $this->quizId,
            'product_id'     => $this->productId,
            'article_id'     => $this->articleId,
            'question'       => $this->question,
            'option_a'       => $this->optionA,
            'option_b'       => $this->optionB,
            'option_c'       => $this->optionC,
            'correct_option' => $this->correctOption,
        ];
    }
}
