<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/../models/Ticket.php';

/**
 * Customer support business logic:
 * - Automatic priority detection from keywords and issue type
 * - Automatic closure after 7 days without customer reply
 * - Post-closure rating invitation emails (for support or product)
 */
class TicketService
{
    private const URGENT_KEYWORDS = [
        'urgent', 'urgence', 'immediat', 'immédiat', 'asap', 'allergi', 'reaction', 'réaction',
        'danger', 'intoxication', 'critique', 'critical', 'emergency', 'brulure', 'brûlure',
        'gonflement', 'swelling', 'pirat', 'fraude', 'fraud', 'bloqué', 'bloque',
    ];

    private const HIGH_KEYWORDS = [
        'remboursement', 'rembourser', 'refund', 'annul', 'cancel', 'casse', 'cassé',
        'broken', 'damaged', 'endommag', 'defectueux', 'défectueux', 'defective',
        'perdu', 'lost', 'manquant', 'missing', 'retard', 'delay', 'pas recu', 'pas reçu',
        'non recu', 'non reçu', 'not arrived', 'never arrived', 'wrong', 'erreur', 'error',
        'reclamation', 'réclamation', 'complaint', 'double debit', 'double débit', 'facture',
    ];

    private const LOW_KEYWORDS = [
        'suggestion', 'feedback', 'curiosite', 'curiosité', 'renseignement',
        'horaire', 'opening hours', 'general question',
    ];

    public static function classifyPriority($issueType, $subject, $message)
    {
        $haystack = self::normalize($subject . ' ' . $message);

        if ($issueType === 'urgent_incident' || self::containsAny($haystack, self::URGENT_KEYWORDS)) {
            return 'urgent';
        }

        if (in_array($issueType, ['refund_payment', 'product_quality', 'order_delivery'], true)
            || self::containsAny($haystack, self::HIGH_KEYWORDS)) {
            return 'high';
        }

        if ($issueType === 'general' && self::containsAny($haystack, self::LOW_KEYWORDS)) {
            return 'low';
        }

        return 'normal';
    }

    /**
     * Closes a ticket (manually or automatically), issues a review token if not yet reviewed,
     * and emails the customer to rate either support or the concerned product.
     */
    public static function closeAndInviteReview(PDO $db, $ticketId, $autoClosed = false)
    {
        $stmt = $db->prepare(
            'SELECT t.*, p.name AS product_name
             FROM tickets t
             LEFT JOIN products p ON p.id = t.product_id
             WHERE t.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $ticketId]);
        $ticket = $stmt->fetch();
        if (!$ticket) {
            return ['sent' => false, 'link' => ''];
        }

        $revChk = $db->prepare('SELECT id FROM ticket_reviews WHERE ticket_id = ? LIMIT 1');
        $revChk->execute([(int) $ticketId]);
        $alreadyReviewed = (bool) $revChk->fetch();

        $rawToken = null;
        $tokenHash = $ticket['review_token'] ?? null;
        if (!$alreadyReviewed) {
            $rawToken  = bin2hex(random_bytes(24));
            $tokenHash = hash('sha256', $rawToken);
        }

        $now = date('Y-m-d H:i:s');
        $db->prepare(
            "UPDATE tickets
             SET status = 'closed',
                 closed_at = COALESCE(closed_at, ?),
                 auto_closed = CASE WHEN ? = 1 THEN 1 ELSE auto_closed END,
                 review_token = COALESCE(?, review_token)
             WHERE id = ?"
        )->execute([$now, $autoClosed ? 1 : 0, $tokenHash, (int) $ticketId]);

        if ($autoClosed) {
            $db->prepare(
                "INSERT INTO ticket_replies (ticket_id, message, author_role, created_at)
                 VALUES (?, ?, 'admin', ?)"
            )->execute([
                (int) $ticketId,
                'This ticket was automatically closed after 7 days without a customer reply. You can still share your feedback using the review link sent to your email.',
                $now,
            ]);
        }

        if ($alreadyReviewed || !$rawToken) {
            return ['sent' => false, 'link' => ''];
        }

        $link  = baseUrl() . '/index.php?action=ticket-review&token=' . $rawToken;
        $about = !empty($ticket['product_name'])
            ? 'our support team or the product "' . $ticket['product_name'] . '"'
            : 'our support team';

        $intro = $autoClosed
            ? 'Hello ' . $ticket['customer_name'] . ', your support ticket #' . $ticketId . ' ("' . $ticket['subject'] . '") has been automatically closed after 7 days without a reply.'
            : 'Hello ' . $ticket['customer_name'] . ', your support ticket #' . $ticketId . ' ("' . $ticket['subject'] . '") has been closed.';

        $html = Mailer::template(
            'Share your feedback on ticket #' . $ticketId,
            $intro . ' We would love to hear how we did — please take 30 seconds to rate ' . $about . '.',
            'Rate my experience',
            $link
        );

        $sent = Mailer::send($ticket['customer_email'], "Par'Axis — Rate your support experience (#{$ticketId})", $html);
        return ['sent' => $sent, 'link' => $link];
    }

    /**
     * Finds answered tickets with no customer response for at least 7 days and closes them.
     */
    public static function autoCloseStaleTickets(PDO $db)
    {
        $rows = $db->query(
            "SELECT t.id
             FROM tickets t
             WHERE t.status = 'answered'
               AND COALESCE(
                     t.answered_at,
                     (SELECT MAX(tr.created_at) FROM ticket_replies tr WHERE tr.ticket_id = t.id AND tr.author_role = 'admin'),
                     t.created_at
                   ) <= DATE_SUB(NOW(), INTERVAL 7 DAY)
               AND NOT EXISTS (
                     SELECT 1 FROM ticket_replies cr
                     WHERE cr.ticket_id = t.id
                       AND cr.author_role = 'customer'
                       AND cr.created_at > COALESCE(
                             t.answered_at,
                             (SELECT MAX(ar.created_at) FROM ticket_replies ar WHERE ar.ticket_id = t.id AND ar.author_role = 'admin'),
                             t.created_at
                           )
                   )"
        )->fetchAll();

        $closed = 0;
        foreach ($rows as $row) {
            self::closeAndInviteReview($db, (int) $row['id'], true);
            $closed++;
        }
        return $closed;
    }

    private static function containsAny($haystack, array $keywords)
    {
        foreach ($keywords as $kw) {
            $needle = self::normalize($kw);
            if ($needle !== '' && strpos($haystack, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    private static function normalize($text)
    {
        $lower = mb_strtolower((string) $text, 'UTF-8');
        return strtr($lower, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae',
        ]);
    }
}
