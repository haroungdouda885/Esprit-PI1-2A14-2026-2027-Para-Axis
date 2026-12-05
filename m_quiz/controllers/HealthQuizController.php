<?php

require_once __DIR__ . '/Controller.php';

require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Quiz.php';
require_once __DIR__ . '/../models/QuizAttempt.php';
require_once __DIR__ . '/../models/QuizQuestion.php';

/** Front office of the Health quiz module. */
class HealthQuizController extends Controller
{
    protected $page   = 'quiz';
    protected $title  = "Health quiz | Par'Axis";
    protected $layout = 'FrontOffice';

    public function index()
    {
        $user = currentUser();
        $rows = $this->db->query(
            'SELECT q.*, p.id AS p_id, p.name AS p_name, p.emoji AS p_emoji,
                    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count
             FROM quizzes q LEFT JOIN products p ON p.id = q.product_id
             WHERE q.active = 1 ORDER BY q.id ASC'
        )->fetchAll();

        $quizzes = [];
        foreach ($rows as $row) {
            $q                   = Quiz::fromArray($row)->toArray();
            $q['question_count'] = (int) ($row['question_count'] ?? 0);
            $q['product']        = $row['p_id'] ? ['id' => (int) $row['p_id'], 'name' => $row['p_name'], 'emoji' => $row['p_emoji']] : null;
            $q['attempts_used']  = $this->attemptsUsed($q['id'], $user);
            $q['personal_best']  = $this->personalBest($q['id'], $user);
            $quizzes[]           = $q;
        }

        // Global top performers across all active quizzes
        $leaderboard = $this->db->query(
            "SELECT qa.*, q.title AS quiz_title, q.emoji AS quiz_emoji
             FROM quiz_attempts qa
             JOIN quizzes q ON q.id = qa.quiz_id
             WHERE q.active = 1
             ORDER BY qa.percentage DESC, qa.score DESC, qa.time_spent ASC, qa.id ASC
             LIMIT 8"
        )->fetchAll();

        $this->render('FrontOffice/quiz', [
            'quizzes'     => $quizzes,
            'leaderboard' => $leaderboard,
            'user'        => $user,
            'flash'       => takeFlash(),
        ]);
    }

    public function show()
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT * FROM quizzes WHERE id = ? AND active = 1 LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->redirect('quiz');
        }
        $quiz = Quiz::fromArray($row)->toArray();
        $user = currentUser();

        $qStmt = $this->db->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC');
        $qStmt->execute([$quiz['id']]);
        $questions = array_map(fn($r) => QuizQuestion::fromArray($r)->toArray(), $qStmt->fetchAll());

        $attemptsUsed = $this->attemptsUsed($quiz['id'], $user);
        $maxAttempts  = (int) ($quiz['max_attempts'] ?? 0);
        $limitReached = !isAdmin() && $maxAttempts > 0 && $attemptsUsed >= $maxAttempts;
        $personalBest = $this->personalBest($quiz['id'], $user);
        $leaderboard  = $this->quizLeaderboard($quiz['id']);

        if (!$limitReached && !isAdmin()) {
            $_SESSION['quiz_start'][$quiz['id']] = time();
        }

        $this->title = $quiz['title'] . " | Par'Axis";

        $this->render('FrontOffice/quiz-play', [
            'quiz'         => $quiz,
            'questions'    => $questions,
            'user'         => $user,
            'attemptsUsed' => $attemptsUsed,
            'maxAttempts'  => $maxAttempts,
            'limitReached' => $limitReached,
            'personalBest' => $personalBest,
            'leaderboard'  => $leaderboard,
        ]);
    }

    public function submit()
    {
        $quizId = (int) ($_POST['quiz_id'] ?? 0);
        if ($this->isPost()) {
            $this->checkCsrf($quizId ? 'quiz-play' : 'quiz', $quizId ? ['id' => $quizId] : []);
        }

        $stmt = $this->db->prepare('SELECT * FROM quizzes WHERE id = ? AND active = 1 LIMIT 1');
        $stmt->execute([$quizId]);
        $row = $stmt->fetch();
        if (!$this->isPost() || !$row) {
            $row ? $this->redirect('quiz-play', ['id' => $quizId]) : $this->redirect('quiz');
        }
        $quiz = Quiz::fromArray($row)->toArray();
        $user = currentUser();

        $attemptsUsed = $this->attemptsUsed($quizId, $user);
        $maxAttempts  = (int) ($quiz['max_attempts'] ?? 0);
        if ($maxAttempts > 0 && $attemptsUsed >= $maxAttempts) {
            flash('Attempt limit reached (' . $maxAttempts . '/' . $maxAttempts . ') for this quiz.', true);
            $this->redirect('quiz-play', ['id' => $quizId]);
        }

        $qStmt = $this->db->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC');
        $qStmt->execute([$quizId]);
        $qRows = $qStmt->fetchAll();

        $answers           = $_POST['answers'] ?? [];
        $score             = 0;
        $results           = [];
        $wrongQuestions    = [];
        $recProductIds     = [];
        $recArticleIds     = [];

        foreach ($qRows as $qr) {
            $q     = QuizQuestion::fromArray($qr)->toArray();
            $given = $answers[$q['id']] ?? '';
            $ok    = $given === $q['correct_option'];
            if ($ok) {
                $score++;
            } else {
                $wrongQuestions[] = $q['question'];
                if (!empty($q['product_id'])) {
                    $recProductIds[(int) $q['product_id']][] = $q['question'];
                } elseif (!empty($quiz['product_id'])) {
                    $recProductIds[(int) $quiz['product_id']][] = $q['question'];
                }
                if (!empty($q['article_id'])) {
                    $recArticleIds[(int) $q['article_id']][] = $q['question'];
                }
            }
            $results[] = [
                'question' => $q['question'],
                'ok'       => $ok,
                'timedOut' => $given === '',
                'answer'   => $q['option_' . $q['correct_option']],
            ];
        }

        $totalQuestions = count($results);
        $percentage     = $totalQuestions > 0 ? round($score / $totalQuestions * 100, 2) : 0.0;
        $badge          = Quiz::badgeForScore($score, $totalQuestions);

        // Compute elapsed time
        $startedAt = (int) ($_SESSION['quiz_start'][$quizId] ?? 0);
        unset($_SESSION['quiz_start'][$quizId]);
        $serverElapsed = $startedAt > 0 ? max(1, time() - $startedAt) : 0;
        $clientElapsed = max(0, (int) ($_POST['time_spent'] ?? 0));
        $timeSpent     = $clientElapsed > 0 ? min($clientElapsed, max($clientElapsed, $serverElapsed + 5)) : $serverElapsed;

        $playerName = $user ? ($user['name'] ?? 'Customer') : trim((string) ($_POST['player_name'] ?? ''));
        if ($playerName === '') {
            $playerName = 'Guest';
        }
        $playerName = mb_substr($playerName, 0, 100);

        $prevBest = $this->personalBest($quizId, $user);

        $this->db->prepare(
            'INSERT INTO quiz_attempts (quiz_id, user_id, player_name, score, total_questions, percentage, badge_label, time_spent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $quizId,
            $user ? (int) $user['id'] : null,
            $playerName,
            $score,
            $totalQuestions,
            $percentage,
            $badge['label'],
            $timeSpent,
            date('Y-m-d H:i:s'),
        ]);

        if (!$user) {
            $_SESSION['quiz_attempts'][$quizId][] = [
                'score'           => $score,
                'total_questions' => $totalQuestions,
                'percentage'      => $percentage,
                'badge_label'     => $badge['label'],
                'time_spent'      => $timeSpent,
            ];
        }

        $isNewBest    = !$prevBest || $percentage > (float) $prevBest['percentage'] || ($percentage == (float) $prevBest['percentage'] && $score > (int) $prevBest['score']);
        $personalBest = $this->personalBest($quizId, $user);
        $leaderboard  = $this->quizLeaderboard($quizId);

        // Build product & article recommendations for wrong answers
        $recProducts = [];
        if ($recProductIds) {
            $ids = array_keys($recProductIds);
            $ph  = implode(',', array_fill(0, count($ids), '?'));
            $ps  = $this->db->prepare("SELECT * FROM products WHERE id IN ($ph)");
            $ps->execute($ids);
            foreach ($ps->fetchAll() as $pRow) {
                $p             = Product::fromArray($pRow)->toArray();
                $p['reasons']  = $recProductIds[$p['id']] ?? [];
                $recProducts[] = $p;
            }
        }

        $recArticles = [];
        if ($recArticleIds) {
            $ids = array_keys($recArticleIds);
            $ph  = implode(',', array_fill(0, count($ids), '?'));
            $as  = $this->db->prepare("SELECT * FROM articles WHERE id IN ($ph) AND published = 1");
            $as->execute($ids);
            foreach ($as->fetchAll() as $aRow) {
                $a             = Article::fromArray($aRow)->toArray();
                $a['reasons']  = $recArticleIds[$a['id']] ?? [];
                $recArticles[] = $a;
            }
        } elseif ($wrongQuestions) {
            // Keyword fallback when wrong questions didn't specify a specific article
            $like = '%' . addcslashes(mb_strtolower($quiz['category'] ?? ''), '%_\\') . '%';
            $as   = $this->db->prepare('SELECT * FROM articles WHERE published = 1 AND (LOWER(title) LIKE ? OR LOWER(content) LIKE ?) ORDER BY views DESC LIMIT 2');
            $as->execute([$like, $like]);
            foreach ($as->fetchAll() as $aRow) {
                $a             = Article::fromArray($aRow)->toArray();
                $a['reasons']  = array_slice($wrongQuestions, 0, 2);
                $recArticles[] = $a;
            }
        }

        $product = null;
        if (!empty($quiz['product_id'])) {
            $pStmt = $this->db->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            $pStmt->execute([(int) $quiz['product_id']]);
            if ($pRow = $pStmt->fetch()) {
                $product = Product::fromArray($pRow)->toArray();
            }
        }

        $this->title = $quiz['title'] . " | Par'Axis";
        $this->render('FrontOffice/quiz-result', [
            'quiz'         => $quiz,
            'score'        => $score,
            'total'        => $totalQuestions,
            'percentage'   => $percentage,
            'badge'        => $badge,
            'timeSpent'    => $timeSpent,
            'results'      => $results,
            'product'      => $product,
            'recProducts'  => $recProducts,
            'recArticles'  => $recArticles,
            'personalBest' => $personalBest,
            'isNewBest'    => $isNewBest,
            'attemptsUsed' => $attemptsUsed + 1,
            'maxAttempts'  => $maxAttempts,
            'leaderboard'  => $leaderboard,
        ]);
    }

    private function attemptsUsed($quizId, $user)
    {
        if ($user) {
            $s = $this->db->prepare('SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?');
            $s->execute([(int) $quizId, (int) $user['id']]);
            return (int) $s->fetchColumn();
        }
        return count($_SESSION['quiz_attempts'][$quizId] ?? []);
    }

    private function personalBest($quizId, $user)
    {
        if ($user) {
            $s = $this->db->prepare(
                'SELECT * FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?
                 ORDER BY percentage DESC, score DESC, time_spent ASC, id ASC LIMIT 1'
            );
            $s->execute([(int) $quizId, (int) $user['id']]);
            $row = $s->fetch();
            return $row ? QuizAttempt::fromArray($row)->toArray() : null;
        }
        $list = $_SESSION['quiz_attempts'][$quizId] ?? [];
        if (!$list) {
            return null;
        }
        usort($list, fn($a, $b) => ($b['percentage'] <=> $a['percentage']) ?: ($b['score'] <=> $a['score']) ?: ($a['time_spent'] <=> $b['time_spent']));
        return $list[0];
    }

    private function quizLeaderboard($quizId)
    {
        $stmt = $this->db->prepare(
            'SELECT player_name, user_id, score, total_questions, percentage, badge_label, time_spent
             FROM quiz_attempts
             WHERE quiz_id = ?
             ORDER BY percentage DESC, score DESC, time_spent ASC, id ASC
             LIMIT 100'
        );
        $stmt->execute([(int) $quizId]);
        $seen = [];
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $key = !empty($r['user_id']) ? 'u_' . (int) $r['user_id'] : 'g_' . mb_strtolower((string) $r['player_name']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $r['badge'] = Quiz::badgeForScore((int) $r['score'], (int) $r['total_questions']);
            $rows[]     = $r;
            if (count($rows) >= 10) {
                break;
            }
        }
        return $rows;
    }
}
